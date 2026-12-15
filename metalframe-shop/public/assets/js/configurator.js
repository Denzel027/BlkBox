(function () {
  function get(id) { return document.getElementById(id); }
  function pick(name) { return document.querySelector('input[name=' + name + ']:checked'); }

  var canvas = get('cropCanvas'), result = get('resultCanvas'), zoom = get('zoom');
  if (!canvas) return;
  var ctx = canvas.getContext('2d'), W = canvas.width, H = canvas.height;
  var sizes = document.querySelectorAll('input[name=size]');
  var NOTE = 'Choose an image and apply the crop before continuing.';
  var file = get('fileInput'), add = get('addToCart');
  var img = new Image();
  var f = {}, x, y, base, scale, last, applied = false;
  canvas.style.touchAction = 'none';


  function show(url) {
    get('previewExample').hidden = !!url;
    get('printFrame').innerHTML = url ? '<img src="' + url + '" alt="">' : '';
  }


  function product(size) { return JSON.parse(size.dataset.products)[pick('panel').value]; }


  function draw() {
    var gold = getComputedStyle(canvas).getPropertyValue('--gold').trim() || '#fb0';
    ctx.clearRect(0, 0, W, H);
    if (img.naturalWidth) {
      x = Math.min(f.x, Math.max(f.x + f.w - img.width * scale, x));
      y = Math.min(f.y, Math.max(f.y + f.h - img.height * scale, y));
      ctx.drawImage(img, x, y, img.width * scale, img.height * scale);
      ctx.fillStyle = 'rgba(25,26,23,0.66)';
      ctx.beginPath();
      ctx.rect(0, 0, W, H);
      ctx.rect(f.x, f.y, f.w, f.h);
      ctx.fill('evenodd');
    }
    ctx.fillStyle = 'rgba(255,255,255,0.6)';
    for (var i = 1; i < 3; i++) {
      ctx.fillRect(f.x + f.w * i / 3, f.y, 1, f.h);
      ctx.fillRect(f.x, f.y + f.h * i / 3, f.w, 1);
    }
    ctx.strokeStyle = ctx.fillStyle = gold;
    ctx.lineWidth = 2;
    ctx.strokeRect(f.x + 1, f.y + 1, f.w - 2, f.h - 2);
    for (i = 0; i < 4; i++) ctx.fillRect(f.x + (i % 2) * f.w - 4, f.y + (i >> 1) * f.h - 4, 8, 8);
  }


  function invalidateCrop() {
    applied = false;
    show(img.src);
    get('cartNote').className = 'mt-3';
    get('cartNote').textContent = NOTE;
  }

  function reset() {
    if (img.naturalWidth) {
      base = scale = Math.max(f.w / img.width, f.h / img.height);
      x = f.x + (f.w - img.width * scale) / 2;
      y = f.y + (f.h - img.height * scale) / 2;
      zoom.value = 100;
      get('zoomValue').textContent = '100%';
    }
    invalidateCrop();
    draw();
  }


  function update() {
    var oldWidth = f.w, oldHeight = f.h;
    sizes.forEach(function (s) {
      var option = product(s);
      s.disabled = s.parentElement.hidden = !option;
      s.nextElementSibling.lastElementChild.textContent = option ? option.price : '';
    });
    if (pick('size').disabled) [].find.call(sizes, function (s) { return !s.disabled; }).checked = true;

    var option = product(pick('size')), s = pick('size').dataset, box = get('previewBox');
    var g = (function r(a, b) { return b ? r(b, a % b) : a; })(s.w, s.h);
    var ppi = Math.min(box.clientWidth / box.dataset.w, box.clientHeight / box.dataset.h);
    get('selName').textContent = pick('panel').dataset.name;
    get('selSize').textContent = s.label;
    get('selPrice').textContent = option.price;
    get('cropRatio').textContent = s.label + ' in · ' + s.w / g + ':' + s.h / g + ' ratio';
    get('printFrame').style.width = Math.round(s.w * ppi) + 'px';
    get('printFrame').style.height = Math.round(s.h * ppi) + 'px';

    f.h = Math.min(H - 40, (W - 40) * s.h / s.w);
    f.w = f.h * s.w / s.h;
    f.x = (W - f.w) / 2;
    f.y = (H - f.h) / 2;
    if (f.w !== oldWidth || f.h !== oldHeight) reset(); else draw();
  }

  document.querySelectorAll('input[name=panel], input[name=size]').forEach(function (r) { r.onchange = update; });


  if (file) file.onchange = function () {
    if (!this.files[0]) return;
    applied = false;
    zoom.disabled = get('resetCrop').disabled = get('applyCrop').disabled = true;
    show('');
    if (img.src) URL.revokeObjectURL(img.src);
    img.src = URL.createObjectURL(this.files[0]);
  };
  img.onerror = function () {
    get('cartNote').textContent = 'Choose a readable JPG, PNG or WebP photo.';
  };
  img.onload = function () {
    zoom.disabled = get('resetCrop').disabled = get('applyCrop').disabled = false;
    reset();
  };


  canvas.onpointerdown = function (e) {
    last = e;
    canvas.setPointerCapture(e.pointerId);
  };
  canvas.onpointermove = function (e) {
    if (!last) return;
    if (!img.naturalWidth) return;
    x += (e.clientX - last.clientX) * W / canvas.clientWidth;
    y += (e.clientY - last.clientY) * H / canvas.clientHeight;
    last = e;
    if (applied) invalidateCrop();
    draw();
  };
  canvas.onlostpointercapture = function () { last = null; };


  zoom.oninput = function () {
    var next = base * zoom.value / 100, cx = f.x + f.w / 2, cy = f.y + f.h / 2;
    x = cx - (cx - x) * next / scale;
    y = cy - (cy - y) * next / scale;
    scale = next;
    if (applied) invalidateCrop();
    get('zoomValue').textContent = zoom.value + '%';
    draw();
  };

  get('resetCrop').onclick = reset;
  get('applyCrop').onclick = function () {
    result.width = Math.round(f.w / scale);
    result.height = Math.round(f.h / scale);
    result.getContext('2d').drawImage(img, (f.x - x) / scale, (f.y - y) / scale,
      f.w / scale, f.h / scale, 0, 0, result.width, result.height);
    show(result.toDataURL('image/jpeg', 0.92));
    applied = true;
    get('cartNote').className = 'mt-3';
    get('cartNote').textContent = 'Crop applied. Checkout buys just this print. Your other cart items stay saved.';
  };

  var order = get('orderBtn');
  function submitPrint(checkout) {
    var note = get('cartNote');
    if (!applied) { note.className = 'alert alert-warning mt-3'; note.textContent = NOTE; return; }
    var productId = product(pick('size')).id;
    note.className = 'mt-3';
    note.textContent = 'Saving your print…';
    order.disabled = add.disabled = true;
    result.toBlob(function (blob) {
      if (!blob || blob.size > 8 * 1024 * 1024) {
        note.textContent = 'Your image is too large. The limit is 8 MB.';
        order.disabled = add.disabled = false;
        return;
      }
      var data = new FormData();
      data.append('action', 'add');
      data.append('csrf', add.dataset.csrf);
      data.append('product_id', productId);
      data.append('qty', 1);
      data.append('photo', blob, 'print.jpg');
      fetch('cart.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'fetch' },
        body: data
      })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (d.login) { window.location = 'login.php'; return; }
          if (d.ok && checkout) { window.location = 'checkout.php?item=' + d.item; return; }
          note.className = 'alert mt-3 ' + (d.ok ? 'alert-success' : 'alert-warning');
          note.textContent = d.ok
            ? 'Added to cart: ' + get('selName').textContent + ' · ' + get('selSize').textContent + '. (' + d.count + ' in cart)'
            : d.message;
          var badge = get('cartCount');
          if (badge) { badge.textContent = d.count; badge.hidden = !d.count; }
        })
        .catch(function () { note.textContent = 'Connection interrupted. Check your cart before trying again.'; })
        .finally(function () { order.disabled = add.disabled = false; });
    }, 'image/jpeg', 0.92);
  }
  if (add) add.onclick = function () { submitPrint(false); };
  if (order) order.onclick = function () { submitPrint(true); };

  window.addEventListener('resize', update);
  update();
})();