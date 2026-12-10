<?php
$title = 'About';
include 'shared/header.php';
?>

<main>

<section class="bg-ink intro py-5">
  <div class="container-xxl px-4 px-xl-5">
    <p class="eyebrow text-gold">About Us</p>
    <h1 class="font-display display-2 text-on-dark">Your images. Our craft.</h1>
    <p class="fs-5 text-light-gray mb-0">
      We transform your favorite images into stunning metal prints,
      bringing photographs and creative ideas to life through quality printing.
    </p>
  </div>
</section>

<section class="py-5">
  <div class="container-xxl px-4 px-xl-5">
    <div class="row align-items-center g-4 g-xl-5">
      <div class="col-12 col-md-6">
        <img src="assets/img/image4.jpg" alt="A personal impression" class="photo rounded-4">
      </div>
      <div class="col-12 col-md-6">
        <p class="eyebrow text-dark-gold">Your Printing Partner</p>
        <h2 class="font-display display-4">Made for the images<br>that matter.</h2>
        <p class="fs-4 text-muted my-4">
          Turning your favorite images into stunning metal prints.
          Quality, durability, and exceptional visual results.
        </p>
        <p class="fs-4 text-muted mb-4">
          A favorite photograph. A meaningful gift. A space that feels like you.
          Give the images you love a lasting presence, with a metal print chosen
          for your style and your space.
        </p>
        <a href="product.php" class="btn btn-dark">Explore Our Prints</a>
      </div>
    </div>
  </div>
</section>

<section class="bg-surface py-5">
  <!-- PHP portal might be applied for shorter code -->
  <div class="container-xxl px-4 px-xl-5">
    <p class="eyebrow text-dark-gold">The BLKBOX Difference</p>
    <h2 class="font-display display-3 mb-4">Quality you can see.</h2>

    <div class="row g-4">
      <div class="col-12 col-md-4">
        <p class="small fw-semibold text-dark-gold">01</p>
        <h3 class="font-display h4">Quality</h3>
        <p class="text-muted">Printing that brings your photographs and creative ideas to life.</p>
      </div>
      <div class="col-12 col-md-4">
        <p class="small fw-semibold text-dark-gold">02</p>
        <h3 class="font-display h4">Durability</h3>
        <p class="text-muted">Regular and Premium Metal Panels, with an option for enhanced durability.</p>
      </div>
      <div class="col-12 col-md-4">
        <p class="small fw-semibold text-dark-gold">03</p>
        <h3 class="font-display h4">Visual impact</h3>
        <p class="text-muted">Beautiful color and detail that give your favorite images a place to stand out.</p>
      </div>
    </div>
  </div>
</section>

<?php include 'shared/steps.php'; ?>

<section class="callout py-5" id="contact">
  <div class="container-xxl px-4 px-xl-5">
    <div class="row align-items-center g-4 g-xl-5">
      <div class="col-12 col-md-6">
        <p class="eyebrow text-dark-gold">Let’s make an impression</p>
        <h2 class="font-display display-3">Contact Us</h2>
        <p class="fs-5 text-muted my-4">Have an image in mind? Connect with BLKBOX PRINT.</p>
        <div class="d-grid d-md-block">
          <a href="product.php" class="btn btn-dark">Explore Our Prints</a>
        </div>
      </div>

      <div class="col-12 col-md-6">
        <div class="bg-surface rounded-4 p-4">
          <h3 class="font-display h4 mb-4">Blkbox Print LLC</h3>

          <p class="small fw-semibold text-dark-gold mb-1">PHONE</p>
          <p class="text-18 fw-medium mb-4">+1 (206) 427-6353</p>

          <p class="small fw-semibold text-dark-gold mb-1">WEBSITE</p>
          <p class="fs-5 fw-medium mb-4">blkboxprint.com</p>

          <p class="small fw-semibold text-dark-gold mb-1">FOLLOW US</p>
          <p class="text-muted mb-0">
            Instagram &nbsp;@blkbox_print<br>
            Threads &nbsp;@blkbox_print
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

</main>

<?php include 'shared/footer.php'; ?>
