<?php
$title = 'Home';
include 'shared/header.php';
?>

<main>

<section class="hero position-relative overflow-hidden pt-4 pb-5 pt-xl-5">
  <div class="hero-backdrop d-none d-lg-block position-absolute top-0 start-0 w-100 h-100 overflow-hidden" aria-hidden="true"></div>
  <div class="hero-backdrop hero-backdrop-portrait d-lg-none position-absolute top-0 start-0 w-100 h-100 overflow-hidden" aria-hidden="true"></div>
  <div class="container-xxl px-4 px-xl-5">
    <div class="row align-items-lg-center g-4">

      <div class="col-12 col-lg-5 pe-lg-4">
        <p class="eyebrow text-gold">Premium Metal Printing</p>
        <h1 class="font-display display-2 text-on-dark">Turn Your<br class="d-none d-lg-block"> Memories<br>Into Metal.</h1>
        <p class="text-18 text-light-gray my-4 me-lg-3">
          Transform your favorite images into stunning, durable metal prints
          designed to make every detail stand out.
        </p>
        <div class="d-grid d-md-flex flex-md-wrap gap-3">
          <a href="product.php" class="btn btn-gold">Explore Our Prints</a>
          <a href="product.php" class="btn btn-light">Check Prices</a>
        </div>
      </div>

      <div class="col-12 col-lg-7">
        <div class="row g-2 align-items-start">
          <div class="col-6">
            <img src="assets/img/image2.jpg" alt="Memories in bloom" class="photo d-block w-100 object-fit-cover rounded">
          </div>
          <div class="col-6 mt-4 mt-xl-5">
            <img src="assets/img/image1.jpg" alt="Adventure in metal" class="photo d-block w-100 object-fit-cover rounded">
          </div>
        </div>
      </div>

    </div>

    <div class="row gx-0 gy-2 quality-strip mt-4 mt-lg-5 pt-3 pt-md-4 small text-light-gray">
      <div class="col-12 col-md-4">Rich detail. Vivid color.</div>
      <div class="col-12 col-md-4">Made for your favorite images.</div>
      <div class="col-12 col-md-4">Quality Prints. Lasting Impressions.</div>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container-xxl px-4 px-xl-5">
    <p class="eyebrow text-dark-gold">The Collection</p>
    <h2 class="font-display display-3">Discover the Difference.</h2>
    <p class="fs-4 text-muted mb-4">Choose the metal print that fits your needs.</p>

    <div class="row g-4">
      <div class="col-12 col-md-6">
        <div class="card border-0 h-100 rounded-4 overflow-hidden">
          <img src="assets/img/image3.jpg" alt="Regular Metal Panels" class="card-img-top">
          <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
              <h3 class="font-display h4">Regular Metal Panels</h3>
              <span class="price fs-2 text-dark-gold">$25+</span>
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
              <span class="price fs-2 text-dark-gold">$40+</span>
            </div>
            <p class="text-muted">Thicker material and enhanced durability.</p>
            <a href="product.php" class="btn btn-dark">Explore Premium</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="bg-surface py-5">
  <div class="container-xxl px-4 px-xl-5">
    <div class="row align-items-center g-4 g-xl-5">
      <div class="col-12 col-md-6">
        <img src="assets/img/image1.jpg" alt="A statement for your space" class="photo rounded">
      </div>
      <div class="col-12 col-md-6">
        <p class="eyebrow text-dark-gold">Beyond the Ordinary</p>
        <h2 class="font-display display-3">Your images.<br>A whole new dimension.</h2>
        <p class="fs-4 text-muted my-4">
          Turning your favorite images into stunning metal prints.
          Quality, durability, and exceptional visual results.
        </p>
        <p class="fs-4 text-muted mb-4">
          From meaningful portraits to bold creative work,
          give the images you love a place to stand out.
        </p>
        <a href="gallery.php" class="btn btn-light">View the Gallery</a>
      </div>
    </div>
  </div>
</section>

<?php include 'shared/steps.php'; ?>

<section class="callout py-5">
  <div class="container-xxl px-4 px-xl-5">
    <div class="row align-items-center g-4">
      <div class="col-12 col-md">
        <h2 class="font-display display-3">Make your next lasting impression.</h2>
        <p class="fs-4 text-muted mb-0">Your favorite image deserves more than a screen.</p>
      </div>
      <div class="col-12 col-md-auto d-grid d-md-block">
        <a href="product.php" class="btn btn-dark">Explore Our Prints</a>
      </div>
    </div>
  </div>
</section>

</main>

<?php include 'shared/footer.php'; ?>
