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
foreach ($rows as $row) {
  $panel = (int) $row['frame_type_id'];
  $size = $row['size_label'];
  [$w, $h] = explode('x', $size);
  $panels[$panel] ??= ['frame' => $row['frame_name'], 'material' => $row['material'], 'from' => money($row['price'])];
  $sizes[$size] ??= ['label' => str_replace('x', ' × ', $size), 'w' => (int) $w, 'h' => (int) $h, 'products' => []];
  $sizes[$size]['products'][$panel] = ['id' => (int) $row['product_id'], 'price' => money($row['price'])];
}
uasort($sizes, fn($a, $b) => $a['w'] * $a['h'] <=> $b['w'] * $b['h']);

if ($rows) {
  $selectedPanel = (int) $rows[0]['frame_type_id'];
  $selectedSize = $rows[0]['size_label'];
  $selected = $sizes[$selectedSize];
  $divisor = $selected['w'];
  for ($rest = $selected['h']; $rest; [$divisor, $rest] = [$rest, $divisor % $rest]);
}
$descriptions = [
  'Regular' => 'Beautiful results at an affordable price.',
  'Premium' => 'Thicker material and enhanced durability.',
];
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

  <?php if (!$rows): ?>
    <section class="bg-surface py-5">
      <div class="container-xxl px-4 px-xl-5">
        <p class="fs-5 text-muted mb-3" role="status">Our prints are unavailable right now. Please check back soon.</p>
        <button type="button" class="btn btn-dark" disabled>Add to Cart</button>
      </div>
    </section>
  <?php else: ?>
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
                      data-name="<?= h($p['frame']) ?> Metal Panel" <?= $key === $selectedPanel ? 'checked' : '' ?>>
                    <label class="btn btn-choice d-flex flex-wrap gap-1 gap-sm-2 w-100 text-start p-2 p-sm-3" for="panel-<?= $key ?>"><?= h($p['frame']) ?> Metal Panels</label>
                  </div>
                <?php endforeach; ?>
              </div>

              <p class="step-label">02 / Select Panel Size</p>
              <div class="row g-2 g-sm-3">
                <?php foreach ($sizes as $key => $size): ?>
                  <?php $product = $size['products'][$selectedPanel] ?? null; ?>
                  <div class="col-6" <?= $product ? '' : 'hidden' ?>>
                    <input type="radio" class="btn-check" name="size" id="size-<?= h($key) ?>" value="<?= h($key) ?>"
                      data-label="<?= h($size['label']) ?>" data-w="<?= $size['w'] ?>" data-h="<?= $size['h'] ?>"
                      data-products="<?= h(json_encode($size['products'])) ?>"
                      <?= $product ? '' : 'disabled' ?> <?= $key === $selectedSize ? 'checked' : '' ?>>
                    <label class="btn btn-choice d-flex flex-wrap gap-1 gap-sm-2 w-100 text-start p-2 p-sm-3" for="size-<?= h($key) ?>">
                      <span class="text-nowrap"><?= h($size['label']) ?></span><span>·</span><span class="size-price text-nowrap"><?= $product['price'] ?? '' ?></span>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>

              <p class="step-label mt-4">03 / Upload &amp; crop image</p>
              <div class="bg-paper border rounded p-3 p-sm-4">
                <h3 class="font-display fs-4 mb-2">Your image, your way.</h3>
                <p class="text-18 text-muted">Add your own image, then drag and zoom to adjust the crop.</p>
                <?php if (is_logged_in()): ?>
                  <label class="btn btn-light btn-18 border mb-0">Upload image<input type="file" id="fileInput" class="visually-hidden" accept="image/jpeg,image/png,image/webp"></label>
                <?php else: ?>
                  <a class="btn btn-light btn-18 border" href="login.php">Log in to upload your image</a>
                <?php endif; ?>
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
                <strong id="cropRatio"><?= h($selected['label']) ?> in · <?= $selected['w'] / $divisor ?>:<?= $selected['h'] / $divisor ?> ratio</strong>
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
                <p class="fs-5 fw-semibold mb-2"><span id="selName"><?= h($panels[$selectedPanel]['frame']) ?> Metal Panel</span><br><span id="selSize"><?= h($selected['label']) ?></span></p>
                <span class="price fs-2 text-dark-gold" id="selPrice"><?= $selected['products'][$selectedPanel]['price'] ?></span>
              </div>
              <p class="fs-6 text-muted mb-0">Price per print, based on the supplied price list.</p>
            </div>

            <?php if (is_logged_in()): ?>
              <button type="button" class="btn btn-dark btn-18 w-100 mb-3" id="addToCart" data-csrf="<?= h(csrf_token()) ?>">Add to Cart</button>
            <button type="button" class="btn btn-gold btn-18 w-100" id="orderBtn">Checkout</button>
            <?php else: ?>
              <a class="btn btn-dark btn-18 w-100 mb-3" href="login.php">Log in to add to cart</a>
            <?php endif; ?>
            <p class="fs-6 text-muted mt-3 mb-0" id="cartNote" aria-live="polite"><?= is_logged_in() ? 'Apply your crop first. Checkout buys only this print.' : 'Log in first, then upload and crop your image.' ?></p>
          </div>
        </div>

      </div>
    </section>
  <?php endif; ?>

  <?php if ($rows): ?>
    <section class="py-5">
      <div class="container-xxl px-4 px-xl-5">
        <p class="eyebrow text-dark-gold">Find Your Fit</p>
        <h2 class="font-display display-3"><?= count($panels) === 2 ? 'Two finishes. ' : '' ?>One lasting impression.</h2>
        <p class="fs-4 text-muted mb-4">Choose the metal print that fits your needs.</p>

        <div class="row g-4">
          <?php foreach ($panels as $p): ?>
            <div class="col-12 col-md-6">
              <div class="card border-0 h-100 rounded-4 p-3 p-sm-4 p-xl-5">
                <h3 class="font-display h4"><?= h($p['frame']) ?> Metal Panels</h3>
                <p class="text-muted"><?= h($descriptions[$p['frame']] ?? $p['material']) ?></p>
                <p class="price fs-2 text-dark-gold mb-0"><?= $p['from'] ?>+</p>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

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

  <?php if ($rows): ?>
    <script src="assets/js/configurator.js"></script>
  <?php endif; ?>

</main>

<?php include 'shared/footer.php'; ?>