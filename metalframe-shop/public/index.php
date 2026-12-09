<?php
$title = 'Home';
include 'shared/header.php';
?>

<main>

<section class="hero section">
  <div class="container">
    <div class="row align-items-center g-0">

      <div class="col-12 col-lg-5 hero-copy">
        <p class="eyebrow eyebrow-20 text-gold">Premium Metal Printing</p>
        <h1 class="font-display title text-on-dark">Turn Your<br class="d-none d-lg-block"> Memories<br>Into Metal.</h1>
        <p class="text-18 text-light-gray my-4 me-lg-3">
          Transform your favorite images into stunning, durable metal prints
          designed to make every detail stand out.
        </p>
        <div class="hero-actions">
          <a href="product.php" class="btn btn-gold">Explore Our Prints</a>
          <a href="product.php" class="btn btn-light">Check Prices</a>
        </div>
      </div>

      <div class="col-12 col-lg-7">
        <div class="hero-photos d-flex align-items-start">
          <img src="assets/img/image2.jpg" alt="Memories in bloom" class="rounded">
          <img src="assets/img/image1.jpg" alt="Adventure in metal" class="rounded">
        </div>
      </div>

    </div>

    <div class="row g-0 quality-strip mt-5 pt-4 small text-light-gray">
      <div class="col-12 col-md-4">Rich detail. Vivid color.</div>
      <div class="col-12 col-md-4">Made for your favorite images.</div>
      <div class="col-12 col-md-4">Quality Prints. Lasting Impressions.</div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <p class="eyebrow eyebrow-24 text-dark-gold">The Collection</p>
    <h2 class="font-display h-64">Discover the Difference.</h2>
    <p class="text-24 text-muted mb-4">Choose the metal print that fits your needs.</p>

    <div class="row g-4">
      <div class="col-12 col-md-6">
        <div class="card border-0 h-100 rounded-4 overflow-hidden">
          <img src="assets/img/image3.jpg" alt="Regular Metal Panels" class="card-img-top">
          <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
              <h3 class="font-display h4">Regular Metal Panels</h3>
              <span class="price text-dark-gold">$25+</span>
            </div>
            <p class="text-muted">Beautiful results at an affordable price.</p>
            <a href="product.php" class="btn btn-dark">Explore Regular</a>
          </div>
        </div>
      </div>

      <div class="col-12 col-md-6">
        <div class="card border-0 h-100 rounded-4 overflow-hidden">
          <img src="assets/img/image4.jpg" alt="Premium Metal Panels" class="card-img-top">
          <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
              <h3 class="font-display h4">Premium Metal Panels</h3>
              <span class="price text-dark-gold">$40+</span>
            </div>
            <p class="text-muted">Thicker material and enhanced durability.</p>
            <a href="product.php" class="btn btn-dark">Explore Premium</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="bg-surface section">
  <div class="container">
    <div class="row align-items-center gx-64">
      <div class="col-12 col-md-6">
        <img src="assets/img/image1.jpg" alt="A statement for your space" class="photo rounded">
      </div>
      <div class="col-12 col-md-6">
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

<?php include 'shared/steps.php'; ?>

<section class="callout section">
  <div class="container">
    <div class="row align-items-center g-4">
      <div class="col-12 col-md-9">
        <h2 class="font-display h-64">Make your next lasting impression.</h2>
        <p class="text-24 text-muted mb-0">Your favorite image deserves more than a screen.</p>
      </div>
      <div class="col-12 col-md-3 text-md-end">
        <a href="product.php" class="btn btn-dark">Explore Our Prints</a>
      </div>
    </div>
  </div>
</section>

</main>

<?php include 'shared/footer.php'; ?>
