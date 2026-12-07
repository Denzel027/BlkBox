<?php
$title = 'Gallery';

$prints = [
    ['image' => 'gallery-landscape.jpg',  'name' => 'Landscape',  'text' => 'Color that takes you there.'],
    ['image' => 'gallery-ocean.jpg',      'name' => 'Ocean',      'text' => 'Every shade. Every detail.'],
    ['image' => 'gallery-wildlife.jpg',   'name' => 'Wildlife',   'text' => 'A closer look at the extraordinary.'],
    ['image' => 'gallery-automotive.jpg', 'name' => 'Automotive', 'text' => 'Bold from every angle.'],
];

include 'shared/header.php';
?>

<section class="bg-ink py-5">
  <div class="container py-lg-4">
    <p class="eyebrow text-gold">The Print Gallery</p>
    <h1 class="font-display display-4 fw-bold text-white">Our Gallery</h1>
    <p class="fs-5 text-light-gray mb-0">A closer look at what quality metal printing can bring to life.</p>
  </div>
</section>

<section class="py-5">
  <div class="container py-lg-4">

    <div class="d-flex justify-content-between align-items-baseline mb-4">
      <h2 class="font-display fw-bold mb-0">Made to stand out.</h2>
      <span class="eyebrow text-dark-gold">04 / Selected Prints</span>
    </div>

    <div class="row g-4">
      <?php foreach ($prints as $print): ?>
        <div class="col-md-6">
          <div class="card border-0 h-100">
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

<section class="bg-gold-soft py-5">
  <div class="container py-lg-4">
    <div class="row align-items-center g-4">
      <div class="col-lg-9">
        <h2 class="font-display fw-bold">Imagine your image here.</h2>
        <p class="fs-5 text-muted mb-0">Explore our panels and make your own lasting impression.</p>
      </div>
      <div class="col-lg-3 text-lg-end">
        <a href="product.php" class="btn btn-dark">Explore Our Prints</a>
      </div>
    </div>
  </div>
</section>

<?php include 'shared/footer.php'; ?>