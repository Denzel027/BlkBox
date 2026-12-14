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

    document.querySelectorAll('.account-form').forEach(function (form) {
      var password = form.querySelector('#password');
      var confirm = form.querySelector('#confirmPassword');
      if (confirm) {
        function checkMatch() {
          confirm.setCustomValidity(confirm.value && confirm.value !== password.value ? 'Passwords must match.' : '');
        }
        confirm.addEventListener('input', checkMatch);
        password.addEventListener('input', checkMatch);
      }
      if (form.hasAttribute('data-live')) {
        var dialog = document.getElementById('termsDialog');
        var accepted = form.querySelector('#terms');
        if (dialog && accepted) {
          form.addEventListener('submit', function (event) {
            if (accepted.value === '1') return;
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