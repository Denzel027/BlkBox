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

  /* Popups */
  var price = 0;
  function showPrice() { $('#editShow').textContent = '$' + price.toLocaleString('en-US'); $('#editPrice').value = price; }
  $$('[data-open]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (b.dataset.edit) {
        var p = JSON.parse(b.dataset.edit);
        $('#editId').value = p.id; $('#editName').textContent = p.name; $('#editAv').value = p.available; price = p.price; showPrice();
      }
      document.getElementById(b.dataset.open).showModal();
    });
  });
  $$('dialog').forEach(function (d) {
    d.addEventListener('click', function (e) {
      var r = d.getBoundingClientRect();
      if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) d.close();
    });
  });
  $$('[data-close]').forEach(function (b) { b.onclick = function () { b.closest('dialog').close(); }; });
  $$('[data-step]').forEach(function (b) { b.onclick = function () { price = Math.max(0, price + +b.dataset.step); showPrice(); }; });
  $$('[data-set]').forEach(function (b) { b.onclick = function () { $('#editAv').value = b.dataset.set; }; });
  $$('[data-focus]').forEach(function (b) { b.onclick = function () { var i = document.getElementById(b.dataset.focus); if (i) i.focus(); }; });

  /* Save product / Add product */
  $$('form[data-post]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var err = $('.derr', f); err.hidden = true;
      fetch('product_action.php', { method: 'POST', body: new FormData(f) })
        .then(function (r) { if (r.redirected) { location.assign('../login.php'); return {ok:false, msg:'Sign in again.'}; } return r.json(); })
        .then(function (j) { if (j.ok) location.reload(); else { err.textContent = j.msg; err.hidden = false; } })
        .catch(function () { err.textContent = 'Could not save. Try again.'; err.hidden = false; });
    });
  });

  /* Add product: sizes that are still free for the chosen frame type */
  var BX = window.BX || {}, af = $('#addFrame'), as = $('#addSize');
  if (af && BX.free && Object.keys(BX.free).length) {
    var fill = function () {
      as.innerHTML = '';
      (BX.free[af.value] || []).forEach(function (s) { var o = document.createElement('option'); o.value = s[0]; o.textContent = s[1]; as.appendChild(o); });
    };
    af.onchange = fill; fill();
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
