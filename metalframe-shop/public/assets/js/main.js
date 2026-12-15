(function () {
  var root = document.documentElement;
  var system = window.matchMedia('(prefers-color-scheme: dark)');
  var theme;
  try { theme = localStorage.getItem('blkbox-theme'); } catch (error) {}

  function applyTheme(toggle) {
    var dark = theme === 'dark' || (theme !== 'light' && system.matches);
    root.dataset.bsTheme = dark ? 'dark' : 'light';
    if (!toggle) return;
    toggle.setAttribute('aria-pressed', String(dark));
    toggle.title = dark ? 'Switch to light mode' : 'Switch to dark mode';
    toggle.querySelector('[data-moon]').classList.toggle('d-none', dark);
    toggle.querySelector('[data-sun]').classList.toggle('d-none', !dark);
  }

  applyTheme();
  document.addEventListener('DOMContentLoaded', function () {
    var toggle = document.getElementById('themeToggle');
    if (toggle) {
      applyTheme(toggle);
      toggle.onclick = function () {
        theme = root.dataset.bsTheme === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem('blkbox-theme', theme); } catch (error) {}
        applyTheme(toggle);
      };
      system.addEventListener('change', function () { applyTheme(toggle); });
    }

    document.querySelectorAll('img').forEach(function (img) {
      function hide() { img.style.display = 'none'; }
      img.addEventListener('error', hide);
      if (img.complete && !img.naturalWidth) hide();
    });

    document.querySelectorAll('.password button').forEach(function (button) {
      button.onclick = function () {
        var input = button.previousElementSibling;
        var hidden = input.type === 'password';
        input.type = hidden ? 'text' : 'password';
        button.textContent = hidden ? 'Hide' : 'Show';
        button.setAttribute('aria-pressed', String(hidden));
      };
    });

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
      const fields = Array.from(form.querySelectorAll('[required]'));
      const password = form.querySelector('#password');
      const confirm = form.querySelector('#confirmPassword');

      function message(field) {
        const value = field.name.includes('password') ? field.value : field.value.trim();
        if (field.name === 'qty' && !field.validity.valid) {
          return 'Enter a whole number from ' + field.min + ' to ' + field.max + '. Set it to 0 to remove this print.';
        }
        if (!value) {
          const label = field.labels[0]?.textContent.trim() || 'this field';
          return 'Enter your ' + label.toLowerCase() + '.';
        }
        if (field.maxLength > 0 && Array.from(value).length > field.maxLength) {
          return 'Use no more than ' + field.maxLength + ' characters.';
        }
        if (field.dataset.rule && !new RegExp(field.dataset.rule, 'u').test(value)) return field.dataset.hint;
        if (field.type === 'email' && (field.validity.typeMismatch || !/@[^@]+\.[^@]+$/.test(value))) {
          return 'Enter a valid email address, for example you@example.com.';
        }
        if (field === password && confirm) {
          if (Array.from(value).length < 8 || !/[0-9]/.test(value)) return 'Use at least 8 characters, including a number.';
          if (new TextEncoder().encode(value).length > 72) return 'Shorten your password. Some symbols use more than one byte of the 72-byte limit.';
        }
        if (field === confirm && value !== password.value) return 'Your passwords must match.';
        if (field.name === 'review' && Array.from(value).length < 10) return 'Write at least 10 characters. Spaces at either end don’t count.';
        return field.validationMessage;
      }

      function validate(field) {
        const feedback = document.getElementById(field.id + '-error');
        if (!feedback) return field.reportValidity();
        const error = message(field);
        feedback.textContent = error;
        field.classList.toggle('is-invalid', !!error);
        field.classList.toggle('border-danger', !!error);
        field.setAttribute('aria-invalid', String(!!error));
        return !error;
      }

      fields.forEach(function (field) {
        field.addEventListener('blur', function () {
          if (field.value) validate(field);
        });
        field.addEventListener('input', function () {
          if (field.getAttribute('aria-invalid') === 'true') validate(field);
          if (field === password && confirm?.value) validate(confirm);
        });
      });
      form.addEventListener('submit', function (event) {
        const invalid = fields.filter(function (field) { return !validate(field); });
        if (invalid.length) {
          event.preventDefault();
          invalid[0].focus();
        }
      });
      form.noValidate = true;
      form.querySelector('[aria-invalid="true"]')?.focus();

      if (form.hasAttribute('data-live')) {
        var dialog = document.getElementById('termsDialog');
        var accepted = form.querySelector('#terms');
        if (dialog && accepted) {
          form.addEventListener('submit', function (event) {
            if (event.defaultPrevented || accepted.value === '1') return;
            event.preventDefault();
            dialog.showModal();
          });
          document.getElementById('termsAgree').onclick = function () {
            accepted.value = '1';
            dialog.close();
            form.requestSubmit();
          };
          document.getElementById('termsCancel').onclick = function () { dialog.close(); };
          dialog.addEventListener('click', function (event) { if (event.target === dialog) dialog.close(); });
        }
        return;
      }
    });
  });
})();