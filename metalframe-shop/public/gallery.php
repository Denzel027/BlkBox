<?php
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
