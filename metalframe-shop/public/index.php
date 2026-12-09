<?php
require_once __DIR__ . '/../app/core/Database.php';

try {
    Database::connection();
} catch (Throwable $e) {
    http_response_code(500);
    echo 'DB connection failed: ' . htmlspecialchars($e->getMessage());
}

$title = 'Home';

$steps = [
    ['title' => 'Choose your panel', 'text' => 'Explore Regular and Premium Metal Panels to find your fit.'],
    ['title' => 'Choose your size',  'text' => 'Select an available print size and review the price.'],
    ['title' => 'Add your image',    'text' => 'Upload your favorite image and review your selection.'],
];

include 'shared/header.php';
?>

<section class="hero section">
  <div class="container">
    <div class="row align-items-center g-0">

      <div class="col-5">
        <p class="eyebrow eyebrow-20 text-gold">Premium Metal Printing</p>
        <h1 class="font-display title text-white">Turn Your Memories Into Metal.</h1>
        <p class="fs-5 text-light-gray my-4">
          Transform your favorite images into stunning, durable metal prints
          designed to make every detail stand out.
        </p>
        <a href="product.php" class="btn btn-gold me-2">Explore Our Prints</a>
        <a href="product.php" class="btn btn-light">Check Prices</a>
      </div>

      <div class="col-7">
        <div class="hero-photos d-flex align-items-start">
          <img src="assets/img/image2.jpg" alt="Memories in bloom" class="rounded">
          <img src="assets/img/image1.jpg" alt="Adventure in metal" class="rounded">
        </div>
      </div>

    </div>

    <div class="row quality-strip mt-5 pt-4 small text-light-gray">
      <div class="col-4">Rich detail. Vivid color.</div>
      <div class="col-4">Made for your favorite images.</div>
      <div class="col-4">Quality Prints. Lasting Impressions.</div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <p class="eyebrow eyebrow-24 text-dark-gold">The Collection</p>
    <h2 class="font-display h-64">Discover the Difference.</h2>
    <p class="text-24 text-muted mb-4">Choose the metal print that fits your needs.</p>

    <div class="row g-4">
      <div class="col-6">
        <div class="card border-0 h-100">
          <img src="assets/img/image3.jpg" alt="Regular Metal Panels" class="card-img-top">
          <div class="card-body p-4">
            <div class="d-flex justify-content-between">
              <h3 class="font-display h4">Regular Metal Panels</h3>
              <span class="font-display price text-dark-gold">$25+</span>
            </div>
            <p class="text-muted">Beautiful results at an affordable price.</p>
            <a href="product.php" class="btn btn-dark">Explore Regular</a>
          </div>
        </div>
      </div>

      <div class="col-6">
        <div class="card border-0 h-100">
          <img src="assets/img/image4.jpg" alt="Premium Metal Panels" class="card-img-top">
          <div class="card-body p-4">
            <div class="d-flex justify-content-between">
              <h3 class="font-display h4">Premium Metal Panels</h3>
              <span class="font-display price text-dark-gold">$40+</span>
            </div>
            <p class="text-muted">Thicker material and enhanced durability.</p>
            <a href="product.php" class="btn btn-dark">Explore Premium</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="bg-white section">
  <div class="container">
    <div class="row align-items-center gx-64">
      <div class="col-6">
        <img src="assets/img/image1.jpg" alt="A statement for your space" class="photo rounded">
      </div>
      <div class="col-6">
        <p class="eyebrow eyebrow-20 text-dark-gold">Beyond the Ordinary</p>
        <h2 class="font-display h-64">Your images.<br>A whole new dimension.</h2>
        <p class="text-24 text-muted my-4">
          Turning your favorite images into stunning metal prints.
          Quality, durability, and exceptional visual results.
        </p>
        <p class="text-24 text-muted mb-4">
          From meaningful portraits to bold creative work,
          give the images you love a place to stand out.
        </p>
        <a href="gallery.php" class="btn btn-light">View the Gallery</a>
      </div>
    </div>
  </div>
</section>

<section class="section text-center">
  <div class="container">
    <p class="eyebrow text-dark-gold">Simple by Design</p>
    <h2 class="font-display fw-bold fs-1 mb-4">Make it yours.</h2>

    <div class="row g-4">
      <div class="col-4">
        <p class="fs-4 fw-semibold mb-1 text-dark-gold">01</p>
        <h3 class="font-display fs-1">Choose your panel</h3>
        <p class="fs-5 text-muted">Explore Regular and Premium Metal Panels to find your fit.</p>
      </div>
      <div class="col-4">
        <p class="fs-4 fw-semibold mb-1 text-dark-gold">02</p>
        <h3 class="font-display fs-1">Choose your size</h3>
        <p class="fs-5 text-muted">Select an available print size and review the price.</p>
      </div>
      <div class="col-4">
        <p class="fs-4 fw-semibold mb-1 text-dark-gold">03</p>
        <h3 class="font-display fs-1">Add your image</h3>
        <p class="fs-5 text-muted">Upload your favorite image and review your selection.</p>
      </div>
    </div>
  </div>
</section>


<section class="bg-gold-soft section">
  <div class="container">
    <div class="row align-items-center g-4">
      <div class="col-9">
        <h2 class="font-display h-64">Make your next lasting impression.</h2>
        <p class="text-24 text-muted mb-0">Your favorite image deserves more than a screen.</p>
      </div>
      <div class="col-3 text-end">
        <a href="product.php" class="btn btn-dark">Explore Our Prints</a>
      </div>
    </div>
  </div>
</section>

<?php include 'shared/footer.php'; ?>