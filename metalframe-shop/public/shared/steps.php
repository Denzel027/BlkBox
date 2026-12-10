<?php
$steps = [
    ['title' => 'Choose your panel', 'text' => 'Explore Regular and Premium Metal Panels to find your fit.'],
    ['title' => 'Choose your size', 'text' => 'Select an available print size and review the price.'],
    ['title' => 'Add your image', 'text' => 'Upload your favorite image and review your selection.'],
];
?>
<section class="steps text-center py-5">
  <div class="container-xxl px-4 px-xl-5">
    <p class="eyebrow text-dark-gold">Simple by Design</p>
    <h2 class="font-display display-5 mb-4">Make it yours.</h2>
    <div class="row g-4">
      <?php foreach ($steps as $index => $step): ?>
        <div class="col-12 col-md-4">
          <p class="fs-4 fw-semibold mb-1 text-dark-gold"><?= sprintf('%02d', $index + 1) ?></p>
          <h3 class="font-display fs-1"><?= $step['title'] ?></h3>
          <p class="fs-5 text-muted mb-0"><?= $step['text'] ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
