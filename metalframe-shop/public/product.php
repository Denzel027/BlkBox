<?php
require_once __DIR__ . '/../app/helpers/cart.php';
start_session();
$title = 'Products';

$rows = catalog();
usort($rows, function ($a, $b) {
  return $a['price'] <=> $b['price'];
});

$panels = [];
$sizes = [];
$prices = [];
$ids = [];
foreach ($rows as $row) {
  $key = strtolower($row['frame_name']);
  $label = str_replace('x', ' × ', $row['size_label']);
  [$w, $h] = explode('x', $row['size_label']);
  $panels[$key] = ['label' => $row['frame_name'] . ' Metal Panels', 'name' => $row['frame_name'] . ' Metal Panel'];
  $sizes[$label] = ['w' => (int) $w, 'h' => (int) $h];
  $prices[$key][$label] = $row['price'];
  $ids[$key][$label] = $row['product_id'];
}
$money = fn($n) => $n === null ? 'N/A' : '$' . $n;
$from  = fn($key) => min(array_filter($prices[$key], fn($p) => $p !== null));
include 'shared/header.php';
?>

<main>

  <section class="bg-ink intro py-5">
    <div class="container-xxl px-4 px-xl-5">
      <p class="eyebrow text-gold">The Collection</p>
      <h1 class="font-display display-2 text-on-dark">Our Products</h1>
      <p class="fs-5 text-light-gray mb-0">Choose your preferred metal panel and explore available sizes.</p>
    </div>
  </section>

  <section class="bg-surface py-5">
    <div class="container-xxl px-4 px-xl-5">

      <div class="row g-4 g-xl-5">
        <div class="col-12 col-lg-6">
          <div id="previewBox" class="photo preview-box rounded-4" data-w="<?= max(array_column($sizes, 'w')) ?>" data-h="<?= max(array_column($sizes, 'h')) ?>" role="img" aria-label="Preview of your uploaded image">
            <img src="assets/img/image1.jpg" alt="" class="preview-example" id="previewExample">
            <div id="printFrame" class="print-frame"></div>
          </div>
          <p class="text-18 text-muted mt-3 mb-1">A little inspiration for your next print.</p>
          <p class="fs-6 text-muted">Upload your own image to personalize your print.</p>
        </div>

        <div class="col-12 col-lg-6">
          <div class="pt-xl-5">
            <h2 class="font-display display-5 mb-4">Create your metal print</h2>

            <p class="step-label">01 / Select Panel Frame</p>
            <div class="row g-2 g-sm-3 mb-4">
              <?php foreach ($panels as $key => $p): ?>
                <div class="col-12 col-lg-6">
                  <input type="radio" class="btn-check" name="panel" id="panel-<?= $key ?>" value="<?= $key ?>"
                    data-name="<?= $p['name'] ?>" <?= $key === 'regular' ? 'checked' : '' ?>>
                  <label class="btn btn-choice d-flex flex-wrap gap-1 gap-sm-2 w-100 text-start p-2 p-sm-3" for="panel-<?= $key ?>"><?= $p['label'] ?></label>
                </div>
              <?php endforeach; ?>
            </div>

            <p class="step-label">02 / Select Panel Size</p>
            <div class="row g-2 g-sm-3">
              <?php foreach ($sizes as $label => $dim): ?>
                <?php $id = 'size-' . $dim['w'] . '-' . $dim['h']; ?>
                <div class="col-6">
                  <input type="radio" class="btn-check" name="size" id="<?= $id ?>" value="<?= $dim['w'] ?>x<?= $dim['h'] ?>"
                    data-label="<?= $label ?>" data-w="<?= $dim['w'] ?>" data-h="<?= $dim['h'] ?>"
                    data-regular="<?= $prices['regular'][$label] ?? '' ?>"
                    data-premium="<?= $prices['premium'][$label] ?? '' ?>"
                    data-regular-id="<?= $ids['regular'][$label] ?? '' ?>"
                    data-premium-id="<?= $ids['premium'][$label] ?? '' ?>"
                    <?= $prices['regular'][$label] === null ? 'disabled' : '' ?>
                    <?= $label === '8 × 10' ? 'checked' : '' ?>>
                  <label class="btn btn-choice d-flex flex-wrap gap-1 gap-sm-2 w-100 text-start p-2 p-sm-3" for="<?= $id ?>">
                    <span class="text-nowrap"><?= $label ?></span><span>·</span><span class="size-price text-nowrap"><?= $money($prices['regular'][$label]) ?></span>
                  </label>
                </div>
              <?php endforeach; ?>
            </div>
            <p class="text-18 text-muted mt-3 mb-4">Unavailable sizes are not selectable.</p>

            <p class="step-label">03 / Upload &amp; crop image</p>
            <div class="bg-paper border rounded p-3 p-sm-4">
              <h3 class="font-display fs-4 mb-2">Your image, your way.</h3>
              <p class="text-18 text-muted">Add your own image, then drag and zoom to adjust the crop.</p>
              <label class="btn btn-light btn-18 border mb-0">Upload image<input type="file" id="fileInput" class="visually-hidden" accept="image/*"></label>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-4 g-xl-5 mt-1">
        <div class="col-12 col-lg-6">
          <div class="bg-paper border rounded p-3 p-sm-4">
            <h3 class="font-display fs-4 mb-1">Crop your image</h3>
            <p class="text-18 text-muted">Drag the image to reposition it. Use zoom to get the perfect frame.</p>

            <div class="bg-gold-soft rounded d-flex flex-wrap gap-2 justify-content-between fs-6 px-3 py-2 mb-3">
              <strong id="cropRatio">8 × 10 in · 4:5 ratio</strong>
              <span>Locked to print size</span>
            </div>

            <div class="crop-preview rounded mb-3">
              <canvas id="cropCanvas" width="518" height="344"></canvas>
            </div>

            <div class="d-flex justify-content-between fw-semibold mb-1">
              <label for="zoom" class="text-18">Zoom</label>
              <span id="zoomValue" class="fs-6 text-muted">100%</span>
            </div>
            <div class="d-flex align-items-center gap-3 mb-3">
              <span class="font-display fs-4" aria-hidden="true">−</span>
              <input type="range" class="form-range" id="zoom" min="100" max="300" value="100" disabled>
              <span class="font-display fs-4" aria-hidden="true">+</span>
            </div>
            <p class="fs-6 text-muted">Only the area inside the crop frame will be printed.</p>

            <div class="row g-3">
              <div class="col-6"><button type="button" class="btn btn-light btn-18 border w-100 px-2" id="resetCrop" disabled>Reset</button></div>
              <div class="col-6"><button type="button" class="btn btn-gold btn-18 w-100 px-2" id="applyCrop" disabled>Apply crop</button></div>
            </div>

            <canvas id="resultCanvas" class="d-none" width="0" height="0"></canvas>
          </div>
        </div>

        <div class="col-12 col-lg-6">
          <div class="bg-paper rounded p-4 mb-4" aria-live="polite">
            <p class="eyebrow text-dark-gold mb-2">Your Selection</p>
            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-start">
              <p class="fs-5 fw-semibold mb-2"><span id="selName">Regular Metal Panel</span><br><span id="selSize">8 × 10</span></p>
              <span class="price fs-2 text-dark-gold" id="selPrice">$<?= $prices['regular']['8 × 10'] ?></span>
            </div>
            <p class="fs-6 text-muted mb-0">Price per print, based on the supplied price list.</p>
          </div>

          <button type="button" class="btn btn-dark btn-18 w-100 mb-3" id="addToCart" data-csrf="<?= (csrf_token()) ?>">Add to Cart</button>
          <button type="button" class="btn btn-muted btn-18 w-100" id="orderBtn">Order</button>
          <p class="fs-6 text-muted mt-3 mb-0" id="cartNote" aria-live="polite">Apply your crop to add this print to your cart.</p>
        </div>
      </div>

    </div>
  </section>

  <section class="py-5">
    <div class="container-xxl px-4 px-xl-5">
      <p class="eyebrow text-dark-gold">Find Your Fit</p>
      <h2 class="font-display display-3">Two finishes. One lasting impression.</h2>
      <p class="fs-4 text-muted mb-4">Choose the metal print that fits your needs.</p>

      <div class="row g-4">
        <div class="col-12 col-md-6">
          <div class="card border-0 h-100 rounded-4 p-3 p-sm-4 p-xl-5">
            <h3 class="font-display h4">Regular Metal Panels</h3>
            <p class="text-muted">Beautiful results at an affordable price.</p>
            <p class="price fs-2 text-dark-gold mb-0">$<?= $from('regular') ?>+</p>
          </div>
        </div>

        <div class="col-12 col-md-6">
          <div class="card border-0 h-100 rounded-4 p-3 p-sm-4 p-xl-5">
            <h3 class="font-display h4">Premium Metal Panels</h3>
            <p class="text-muted">Thicker material and enhanced durability.</p>
            <p class="price fs-2 text-dark-gold mb-0">$<?= $from('premium') ?>+</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="callout py-5">
    <div class="container-xxl px-4 px-xl-5">
      <div class="row align-items-center g-4">
        <div class="col-12 col-md">
          <h2 class="font-display display-3">See the possibilities.</h2>
          <p class="fs-4 text-muted mb-0">A closer look at what quality metal printing can bring to life.</p>
        </div>
        <div class="col-12 col-md-auto d-grid d-md-block">
          <a href="gallery.php" class="btn btn-dark">View the Gallery</a>
        </div>
      </div>
    </div>
  </section>

  <script src="assets/js/configurator.js"></script>

</main>

<?php include 'shared/footer.php'; ?>