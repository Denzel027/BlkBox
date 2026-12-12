<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$_SESSION['review_csrf'] = $_SESSION['review_csrf'] ?? bin2hex(random_bytes(32));
$title = 'Gallery';

$prints = [
    ['image' => 'gallery-landscape.png',  'name' => 'Landscape',  'text' => 'Color that takes you there.'],
    ['image' => 'gallery-ocean.png',      'name' => 'Ocean',      'text' => 'Every shade. Every detail.'],
    ['image' => 'gallery-wildlife.png',   'name' => 'Wildlife',   'text' => 'A closer look at the extraordinary.'],
    ['image' => 'gallery-automotive.png', 'name' => 'Automotive', 'text' => 'Bold from every angle.'],
];

include 'shared/header.php';
?>

<main>

<section class="bg-ink intro py-5">
  <div class="container-xxl px-4 px-xl-5">
    <p class="eyebrow text-gold">The Print Gallery</p>
    <h1 class="font-display display-2 text-on-dark">Our Gallery</h1>
    <p class="fs-5 text-light-gray mb-0">A closer look at what quality metal printing can bring to life.</p>
  </div>
</section>

<section class="py-5">
  <div class="container-xxl px-4 px-xl-5">

    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-baseline mb-4">
      <h2 class="font-display display-3 mb-0">Made to stand out.</h2>
      <span class="eyebrow text-dark-gold">04 / Selected Prints</span>
    </div>

    <div class="row g-4">
      <?php foreach ($prints as $print): ?>
        <div class="col-12 col-md-6">
          <div class="card border-0 h-100 rounded-4 overflow-hidden">
            <img src="assets/img/<?= $print['image'] ?>" alt="<?= $print['name'] ?>" class="gallery-photo" loading="lazy">
            <div class="card-body p-4">
              <h3 class="font-display h4"><?= $print['name'] ?></h3>
              <p class="text-muted mb-0"><?= $print['text'] ?></p>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

  </div>
</section>

<section class="reviews py-5">
  <div class="container-xxl px-4 px-xl-5">

    <h2 class="font-display reviews-title mb-2">Product Reviews</h2>
    <p class="text-18 text-muted mb-4">No reviews yet.</p>

    <div class="row g-4 g-xl-5 pt-4 border-top">
      <div class="col-12 col-lg-4">
        <h2 class="font-display h1 mb-2">Leave a review</h2>
        <p class="text-muted mb-0">Tell us what you thought of your metal print.</p>
      </div>
      <div class="col-12 col-lg-8">
        <form class="review-form" data-csrf="<?= htmlspecialchars($_SESSION['review_csrf']) ?>" novalidate>
          <label for="reviewText" class="form-label fw-semibold">Your review</label>
          <textarea id="reviewText" name="review" class="form-control mb-3" rows="4" maxlength="1000" required></textarea>
          <button type="submit" class="btn btn-dark btn-18">Submit review</button>
          <p role="status" class="small text-muted mt-3 mb-0" hidden></p>
        </form>
      </div>
    </div>

  </div>
</section>

<section class="callout py-5">
  <div class="container-xxl px-4 px-xl-5">
    <div class="row align-items-center g-4">
      <div class="col-12 col-md">
        <h2 class="font-display display-3">Imagine your image here.</h2>
        <p class="fs-4 text-muted mb-0">Explore our panels and make your own lasting impression.</p>
      </div>
      <div class="col-12 col-md-auto d-grid d-md-block">
        <a href="product.php" class="btn btn-dark">Explore Our Prints</a>
      </div>
    </div>
  </div>
</section>

</main>

<?php include 'shared/footer.php'; ?>