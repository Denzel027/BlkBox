(function () {
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var root = document.documentElement;

  // Check the session again when an unattended tab expires or is restored.
  setTimeout(function () { location.replace('../login.php'); }, (Number(document.body.dataset.expires) + 1) * 1000);
  window.addEventListener('pageshow', function (event) {
    if (event.persisted) location.reload();
  });

  document.querySelectorAll('button[value="Delivered"]').forEach(function (button) {
    button.form.addEventListener('submit', function (event) {
      var order = button.form.elements.order_id.value;
      if (!confirm('Has the courier confirmed delivery for order #' + order + '? This records revenue and enables a review.')) {
        event.preventDefault();
      }
    });
  });

  // Reject a mixed paste as a whole so it cannot silently become a different waybill.
  $$('input[name="tracking"]').forEach(function (field) {
    var previous = field.value;
    var hint = field.nextElementSibling;
    var instructions = hint.textContent;
    field.addEventListener('input', function () {
      if (/[^0-9]/.test(field.value)) {
        field.value = previous;
        hint.textContent = 'Digits only. Letters, spaces and hyphens are not accepted.';
      } else {
        previous = field.value;
        hint.textContent = instructions;
      }
    });
  });

  /* Theme: light by default, remembered in this browser */
  function setTheme(t) {
    root.dataset.theme = t;
    try { localStorage.setItem('bx-theme', t); } catch (e) {}
    $$('[data-theme-set]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.themeSet === t); });
  }
  setTheme(root.dataset.theme || 'light');
  $$('[data-theme-set]').forEach(function (b) { b.onclick = function () { setTheme(b.dataset.themeSet); }; });


  const chart = $('#revenueChart');
  const slider = $('#revenueDay');
  if (chart && slider) {
    const days = JSON.parse(chart.dataset.days);
    const marker = $('.chart-marker', chart);
    const usd = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });
    function inspectDay(index) {
      const day = days[index];
      const x = 400 * index / (days.length - 1);
      marker.setAttribute('x1', x);
      marker.setAttribute('x2', x);
      slider.value = index;
      const label = day.date + ' · ' + usd.format(day.amount) + ' · ' + day.orders.toLocaleString('en-US') + ' delivered';
      $('#dailySales').value = label;
      slider.setAttribute('aria-valuetext', label);
    }
    function inspectPointer(event) {
      const box = chart.getBoundingClientRect();
      const fraction = Math.max(0, Math.min(1, (event.clientX - box.left) / box.width));
      inspectDay(Math.round(fraction * (days.length - 1)));
    }
    chart.addEventListener('pointermove', inspectPointer);
    chart.addEventListener('pointerdown', inspectPointer);
    slider.addEventListener('input', function () { inspectDay(slider.valueAsNumber); });
    inspectDay(slider.valueAsNumber);
  }

  var panel = $('#settings'), opener = null;
  function closePanel() { panel.hidden = true; if (opener) { opener.setAttribute('aria-expanded', 'false'); opener = null; } }
  $$('[data-panel]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      if (opener === btn) { closePanel(); return; }
      closePanel(); opener = btn; btn.setAttribute('aria-expanded', 'true'); panel.hidden = false;
      var r = btn.getBoundingClientRect(), w = panel.offsetWidth, h = panel.offsetHeight, l, t;
      if (btn.classList.contains('rl')) { l = r.right + 16; t = r.top + r.height / 2 - h / 2; } else { l = r.right - w; t = r.bottom + 10; }
      panel.style.left = Math.max(12, Math.min(l, innerWidth - w - 12)) + 'px';
      panel.style.top = Math.max(12, Math.min(t, innerHeight - h - 12)) + 'px';
    });
  });
  document.addEventListener('click', function (e) { if (!panel.hidden && !panel.contains(e.target)) closePanel(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) { var o = opener; closePanel(); if (o) o.focus(); } });

  const editDialog = $('#m-edit');
  if (editDialog && editDialog.open && editDialog.showModal) {
    editDialog.close();
    editDialog.showModal();
    $('#editPrice').focus();
  }
  $$('[data-open]').forEach(function (button) {
    button.addEventListener('click', function (event) {
      const dialog = document.getElementById(button.dataset.open);
      if (!dialog || !dialog.showModal || event.ctrlKey || event.metaKey || event.shiftKey) return;
      if (button.dataset.edit) {
        const product = JSON.parse(button.dataset.edit);
        $('#editId').value = product.id;
        $('#editName').textContent = product.name;
        $('#editAv').value = product.available;
        $('#editPrice').value = Number(product.price).toFixed(2);
      }
      dialog.showModal();
      event.preventDefault();
      if (button.dataset.edit) $('#editPrice').select();
    });
  });
  $$('dialog').forEach(function (d) {
    d.addEventListener('click', function (e) {
      if (e.target !== d) return;
      var r = d.getBoundingClientRect();
      if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) d.close();
    });
  });
  $$('[data-close]').forEach(function (b) { b.onclick = function () { b.closest('dialog').close(); }; });
  $$('form[data-post]').forEach(function (form) {
    const error = $('.derr', form);
    const button = $('button[type=submit]', form);
    const password = form.elements.password;
    form.closest('dialog').addEventListener('close', function () {
      if (password) password.value = '';
      error.hidden = true;
    });
    form.addEventListener('submit', async function (event) {
      event.preventDefault();
      if (button.disabled) return;
      const price = form.elements.price;
      if (!/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/.test(price.value.trim()) || Number(price.value) <= 0) {
        error.textContent = 'Enter $0.01 to $99,999,999.99 using digits and up to two decimal places.';
        error.hidden = false;
        price.focus();
        return;
      }
      error.hidden = true;
      button.disabled = true;
      try {
        const data = new FormData(form);
        if (password) password.value = '';
        const response = await fetch(form.getAttribute('action'), { method: 'POST', body: data });
        if (response.redirected) return location.assign('../login.php');
        const result = await response.json();
        if (result.ok) return location.replace('products.php');
        error.textContent = result.msg;
        error.hidden = false;
        if (password && response.status === 403) password.focus();
      } catch {
        error.textContent = 'Connection interrupted. Refresh the product list before retrying.';
        error.hidden = false;
      } finally {
        button.disabled = false;
      }
    });
  });

  var BX = window.BX || {}, af = $('#addFrame'), sizes = $('#addSize');
  if (af) {
    function toggleSize() {
      const custom = sizes.value === 'new';
      $('#newSize').hidden = !custom;
      $$('#newSize input').forEach(function (input) { input.disabled = !custom; });
    }
    function fillSizes() {
      const used = BX.used[af.value] || [];
      Array.from(sizes.options).forEach(function (option) {
        if (!option.value || option.value === 'new') return;
        option.disabled = used.includes(option.value);
        option.textContent = option.value.replace('x', ' × ') + (option.disabled ? ' (already listed)' : '');
      });
      if (used.includes(sizes.value)) sizes.value = '';
      toggleSize();
    }
    af.onchange = fillSizes;
    sizes.onchange = toggleSize;
    fillSizes();
  }

  /* Product inventory: live search and availability filter */
  var rows = $$('[data-prow]'), qi = $('#q'), filt = BX.start || 'all', onlyId = null;
  if (rows.length) {
    var apply = function () {
      var t = (qi.value || '').trim().toLowerCase(), n = 0;
      rows.forEach(function (r) {
        var ok = (filt === 'all' || r.dataset.av === filt) && (onlyId ? r.dataset.id === onlyId : (!t || r.dataset.s.indexOf(t) > -1));
        r.hidden = !ok; if (ok) n++;
      });
      $('#count').innerHTML = '<b>' + n + '</b> matching product' + (n === 1 ? '' : 's');
      $$('[data-f]').forEach(function (b) { b.classList.toggle('on', b.dataset.f === filt); });
    };
    $$('[data-f]').forEach(function (b) { b.onclick = function () { filt = b.dataset.f; onlyId = null; apply(); }; });
    qi.addEventListener('input', function () { onlyId = null; apply(); });
    qi.addEventListener('click', function () {
      var v = qi.value.trim(), fb = $('#findId');
      fb.hidden = !/^\d+$/.test(v); fb.textContent = 'Find product ID ' + v;
      $('#m-find').showModal();
    });
    $$('[data-act]').forEach(function (b) {
      b.onclick = function () {
        var a = b.dataset.act;
        if (a === 'id') { onlyId = qi.value.trim(); filt = 'all'; }
        else if (a === 'clear') { onlyId = null; filt = 'all'; qi.value = ''; }
        else { onlyId = null; filt = a; }
        apply(); $('#m-find').close();
      };
    });
    apply();
  }
})();
