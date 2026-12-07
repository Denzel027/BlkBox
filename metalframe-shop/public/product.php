<?php
$title = 'Products';

$regular = ['8 × 10' => '$25', '12 × 18' => 'N/A', '16 × 20' => '$100', '16 × 24' => 'N/A'];
$premium = ['8 × 10' => '$40', '12 × 18' => '$80', '16 × 20' => 'N/A', '16 × 24' => '$180'];

include 'shared/header.php';
?>

<section class="bg-ink py-5">
  <div class="container py-lg-4">
    <p class="eyebrow text-gold">The Collection</p>
    <h1 class="font-display display-4 fw-bold text-white">Our Products</h1>
    <p class="fs-5 text-light-gray mb-0">Choose your preferred metal panel and explore available sizes.</p>
  </div>
</section>

<section class="bg-white py-5">
  <div class="container py-lg-4">
    <div class="row g-5">

      <div class="col-lg-6">
        <p class="text-muted mt-3 mb-1">A little inspiration for your next print.</p>
        <p class="small text-muted">Example image shown. Upload your own image to personalize your print.</p>
      </div>

      <div class="col-lg-6">
        <h2 class="font-display fw-bold mb-4">Create your metal print</h2>

        <p class="fw-semibold">01 / Select Panel Frame</p>
        <div class="row g-2 mb-4">
          <div class="col-6">
            <input type="radio" class="btn-check" name="panel" id="regular" checked>
            <label class="btn btn-choice w-100 text-start" for="regular">Regular Metal Panels</label>
          </div>
          <div class="col-6">
            <input type="radio" class="btn-check" name="panel" id="premium">
            <label class="btn btn-choice w-100 text-start" for="premium">Premium Metal Panels</label>
          </div>
        </div>

        <p class="fw-semibold">02 / Select Panel Size</p>
        <div class="row g-2">
          <?php foreach ($regular as $size => $price): ?>
            <div class="col-6">
              <input type="radio" class="btn-check" name="size" id="size-<?= $size ?>" <?= $price === 'N/A' ? 'disabled' : '' ?>>
              <label class="btn btn-choice w-100 text-start" for="size-<?= $size ?>"><?= $size ?> · <?= $price ?></label>
            </div>
          <?php endforeach; ?>
        </div>
        <p class="small text-muted mt-2 mb-4">Unavailable sizes are not selectable.</p>

        <p class="fw-semibold">03 / Upload &amp; crop image</p>
        <div class="bg-paper border rounded p-4 mb-4">
          <h3 class="font-display h5">Your image, your way.</h3>
          <p class="small text-muted">Example upload shown. Add your own image or adjust the crop below.</p>
          <input type="file" class="form-control mb-4" accept="image/*">

          <h3 class="font-display h5">Crop your image</h3>
          <p class="small text-muted">Drag the image to reposition it. Use zoom to get the perfect frame.</p>

          <div class="bg-gold-soft rounded d-flex justify-content-between small px-3 py-2 mb-3">
            <strong>8 × 10 in · 4:5 ratio</strong>
            <span>Locked to print size</span>
          </div>

          <div class="bg-dark rounded mb-3" style="height: 344px;"></div>

          <label for="zoom" class="form-label d-flex justify-content-between fw-semibold small">
            <span>Zoom</span>
            <span class="text-muted">100%</span>
          </label>
          <input type="range" class="form-range mb-2" id="zoom" min="100" max="300" value="100">
          <p class="small text-muted">Only the area inside the gold frame will be printed.</p>

          <div class="row g-2">
            <div class="col-6"><button type="button" class="btn btn-light border w-100">Reset</button></div>
            <div class="col-6"><button type="button" class="btn btn-gold w-100">Apply crop</button></div>
          </div>
        </div>

        <div class="bg-paper rounded p-4 mb-3">
          <p class="eyebrow text-dark-gold mb-2">Your Selection</p>
          <div class="d-flex justify-content-between">
            <p class="fs-5 fw-semibold mb-2">Regular Metal Panel<br>8 × 10</p>
            <span class="font-display fs-2 fw-bold">$25</span>
          </div>
          <p class="small text-muted mb-0">Price per print, based on the supplied price list.</p>
        </div>

        <button type="button" class="btn btn-secondary w-100" disabled>Order print — $25</button>
        <p class="small text-muted mt-2">Apply your crop to continue.</p>
      </div>

    </div>
  </div>
</section>

<section class="py-5">
  <div class="container py-lg-4">
    <p class="eyebrow text-dark-gold">Find Your Fit</p>
    <h2 class="font-display fw-bold">Two finishes. One lasting impression.</h2>
    <p class="fs-5 text-muted mb-5">Choose the metal print that fits your needs.</p>

    <div class="row g-4">
      <div class="col-md-6">
        <div class="card border-0 h-100 p-4">
          <h3 class="font-display h4">Regular Metal Panels</h3>
          <p class="text-muted">Beautiful results at an affordable price.</p>
          <p class="font-display fs-2 fw-bold">$25+</p>
          <ul class="list-group list-group-flush">
            <?php foreach ($regular as $size => $price): ?>
              <li class="list-group-item d-flex justify-content-between px-0">
                <span><?= $size ?> in</span>
                <span><?= $price ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>

      <div class="col-md-6">
        <div class="card border-0 h-100 p-4">
          <h3 class="font-display h4">Premium Metal Panels</h3>
          <p class="text-muted">Thicker material and enhanced durability.</p>
          <p class="font-display fs-2 fw-bold">$40+</p>
          <ul class="list-group list-group-flush">
            <?php foreach ($premium as $size => $price): ?>
              <li class="list-group-item d-flex justify-content-between px-0">
                <span><?= $size ?> in</span>
                <span><?= $price ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="bg-gold-soft py-5">
  <div class="container py-lg-4">
    <div class="row align-items-center g-4">
      <div class="col-lg-9">
        <h2 class="font-display fw-bold">See the possibilities.</h2>
        <p class="fs-5 text-muted mb-0">A closer look at what quality metal printing can bring to life.</p>
      </div>
      <div class="col-lg-3 text-lg-end">
        <a href="gallery.php" class="btn btn-dark">View the Gallery</a>
      </div>
    </div>
  </div>
</section>

<?php include 'shared/footer.php'; ?>