(function () {
  var root = document.documentElement;

  /* Theme*/
  function setTheme(t) {
    root.dataset.theme = t;
    try { localStorage.setItem('bx-theme', t); } catch (e) {}
    document.querySelectorAll('[data-theme-set]').forEach(function (b) {
      b.setAttribute('aria-pressed', b.dataset.themeSet === t);
    });
  }
  setTheme(root.dataset.theme || 'light');
  document.querySelectorAll('[data-theme-set]').forEach(function (b) {
    b.addEventListener('click', function () { setTheme(b.dataset.themeSet); });
  });

  /* Settings popover */
  var panel = document.getElementById('settings'), opener = null;
  function closePanel() {
    panel.hidden = true;
    if (opener) { opener.setAttribute('aria-expanded', 'false'); opener = null; }
  }
  document.querySelectorAll('[data-panel]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      if (opener === btn) { closePanel(); return; }
      closePanel();
      opener = btn; btn.setAttribute('aria-expanded', 'true'); panel.hidden = false;
      var r = btn.getBoundingClientRect(), w = panel.offsetWidth, h = panel.offsetHeight, left, top;
      if (btn.classList.contains('rail-link')) { left = r.right + 16; top = r.top + r.height / 2 - h / 2; }
      else { left = r.right - w; top = r.bottom + 10; }
      panel.style.left = Math.max(12, Math.min(left, innerWidth - w - 12)) + 'px';
      panel.style.top = Math.max(12, Math.min(top, innerHeight - h - 12)) + 'px';
    });
  });
  document.addEventListener('click', function (e) { if (!panel.hidden && !panel.contains(e.target)) closePanel(); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !panel.hidden) { var o = opener; closePanel(); if (o) o.focus(); }
  });

  /* Status filter on Recent orders */
  var sf = document.getElementById('statusFilter');
  if (sf) sf.addEventListener('change', function () {
    document.querySelectorAll('.order').forEach(function (li) {
      li.hidden = !!sf.value && li.dataset.status !== sf.value;
    });
  });

  /* Revenue chart */
  var BX = window.BX || { series: [], today: '' }, S = BX.series, map = {};
  S.forEach(function (p) { map[p[0]] = p[1]; });
  var $ = function (id) { return document.getElementById(id); };
  var pad = function (n) { return String(n).padStart(2, '0'); };
  var fmt = function (d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); };
  var money = function (v) { return '$' + Math.round(v).toLocaleString('en-US'); };
  var today = new Date(BX.today + 'T00:00:00');
  var LABEL = { '1D': 'Revenue today', '1W': 'Revenue this week', '1M': 'Revenue this month',
                '3M': 'Revenue, last 3 months', '1Y': 'Revenue, last year', 'ALL': 'Revenue, all time' };
  var pts = [], xy = [];

  function daily(k) {
    var from;
    if (k === 'ALL') from = new Date((S.length ? S[0][0] : fmt(today)) + 'T00:00:00');
    else if (k === '1M') from = new Date(today.getFullYear(), today.getMonth(), 1);
    else { from = new Date(today); from.setDate(from.getDate() - { '1D': 1, '1W': 7, '3M': 90, '1Y': 365 }[k] + 1); }
    var out = [];
    for (var d = new Date(from); d <= today; d.setDate(d.getDate() + 1)) { var key = fmt(d); out.push([key, map[key] || 0]); }
    return out;
  }
  function bucket(a, max) {
    if (a.length <= max) return a;
    var size = Math.ceil(a.length / max), o = [];
    for (var i = 0; i < a.length; i += size) {
      var c = a.slice(i, i + size);
      o.push([c[0][0], c.reduce(function (s, x) { return s + x[1]; }, 0)]);
    }
    return o;
  }
  function mark(i) {
    var x = xy[i][0] / 450 * 100, y = xy[i][1] / 120 * 100, tip = $('tip');
    $('dot').style.left = x + '%'; $('dot').style.top = y + '%';
    $('vline').style.left = x + '%'; $('vline').style.top = y + '%';
    tip.style.left = x + '%'; tip.style.top = y + '%';
    tip.style.transform = 'translate(-' + Math.min(92, Math.max(8, x)) + '%,calc(-100% - 16px))';
    tip.textContent = money(pts[i][1]);
  }
  function draw(k) {
    var d = daily(k), total = d.reduce(function (s, x) { return s + x[1]; }, 0);
    pts = bucket(d, 30);
    if (pts.length === 1) pts = [pts[0], pts[0]];
    $('revTotal').textContent = money(total); $('revLabel').textContent = LABEL[k];
    var v = pts.map(function (p) { return p[1]; }), mn = Math.min.apply(null, v), mx = Math.max.apply(null, v), n = pts.length;
    xy = pts.map(function (p, i) { return [i / (n - 1) * 450, mx === mn ? 70 : 86 - (p[1] - mn) / (mx - mn) * 56]; });
    var l = 'M' + xy.map(function (p) { return p[0].toFixed(1) + ' ' + p[1].toFixed(1); }).join(' L');
    $('line').setAttribute('d', l); $('area').setAttribute('d', l + ' L450 120 L0 120 Z');
    mark(n - 1);
  }
  document.querySelectorAll('[data-range]').forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('[data-range]').forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
      draw(b.dataset.range);
    });
  });
  var plot = $('plot');
  plot.addEventListener('pointermove', function (e) {
    var r = plot.getBoundingClientRect();
    mark(Math.max(0, Math.min(pts.length - 1, Math.round((e.clientX - r.left) / r.width * (pts.length - 1)))));
  });
  plot.addEventListener('pointerleave', function () { mark(pts.length - 1); });
  draw('1M');
})();
