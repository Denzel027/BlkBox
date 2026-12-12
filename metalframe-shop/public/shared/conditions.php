<main>

<section class="bg-ink intro py-5">
  <div class="container-xxl px-4 px-xl-5">
    <a href="create-account.php" class="btn btn-light mb-4 js-back">&larr; Back</a>
    <p class="eyebrow text-gold">Legal</p>
    <h1 class="font-display display-2 text-on-dark"><?= htmlspecialchars($legalTitle) ?></h1>
    <p class="fs-5 text-light-gray mb-0">Last updated <?= htmlspecialchars($legalUpdated) ?></p>
  </div>
</section>

<section class="py-5">
  <div class="container-xxl px-4 px-xl-5">
    <div class="row">
      <div class="col-12 col-lg-9 col-xl-8 legal-text">

        <p class="fs-5 text-muted mb-4"><?= htmlspecialchars($legalIntro) ?></p>

        <nav class="legal-contents" aria-labelledby="contentsTitle">
          <h2 class="eyebrow text-dark-gold mb-3" id="contentsTitle">Contents</h2>
          <ol>
            <?php foreach ($legalSections as $i => $section): ?>
              <li><a href="#section-<?= $i + 1 ?>"><?= $i + 1 ?>. <?= htmlspecialchars($section['heading']) ?></a></li>
            <?php endforeach; ?>
          </ol>
        </nav>

        <?php foreach ($legalSections as $i => $section): ?>
          <h2 class="font-display h2 mt-5 mb-3" id="section-<?= $i + 1 ?>"><?= $i + 1 ?>. <?= htmlspecialchars($section['heading']) ?></h2>
          <?php foreach ($section['text'] ?? [] as $paragraph): ?>
            <p class="text-muted"><?= htmlspecialchars($paragraph) ?></p>
          <?php endforeach; ?>
          <?php if (!empty($section['list'])): ?>
            <ul class="text-muted">
              <?php foreach ($section['list'] as $item): ?>
                <li class="mb-1"><?= htmlspecialchars($item) ?></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        <?php endforeach; ?>

        <hr class="my-5">
        <div class="d-flex flex-wrap gap-3 align-items-center">
          <a href="create-account.php" class="btn btn-dark btn-18 js-back">&larr; Back</a>
          <a href="#contentsTitle" class="fw-semibold">Back to contents</a>
          <a href="<?= htmlspecialchars($legalOther['href']) ?>" class="fw-semibold"><?= htmlspecialchars($legalOther['label']) ?></a>
        </div>

      </div>
    </div>
  </div>
</section>

</main>
