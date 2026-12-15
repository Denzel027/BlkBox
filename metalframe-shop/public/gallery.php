<?php
require_once __DIR__ . '/../app/helpers/cart.php';
start_session();
$error = '';
$body = '';
$errors = [];
$order = filter_var($_GET['order'] ?? '', FILTER_VALIDATE_INT) ?: 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = is_string($_POST['review'] ?? null) ? trim($_POST['review']) : '';
    $order = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
    if (!is_logged_in() || !csrf_valid($_POST['csrf'] ?? '')) {
        http_response_code(403);
        $error = 'Sign in again to submit your review.';
    } elseif (!$order || $order < 1) {
        $error = 'Select a delivered order from your account.';
    } elseif (mb_strlen($body) < 10 || mb_strlen($body) > 1000) {
        $errors['reviewText'] = 'Write 10 to 1,000 characters. Spaces at either end don’t count.';
    } else {
        try {
            customer_transaction(function (PDO $db) use ($order, $body) {
                $stmt = $db->prepare('CALL public.sp_submit_review(?, ?, ?)');
                $stmt->execute([$_SESSION['customer_id'], $order, $body]);
            });
            $_SESSION['review_saved'] = true;
            header('Location: gallery.php#reviews', true, 303);
            exit;
        } catch (PDOException $e) {
            $error = match ($e->getCode()) {
                '23505' => 'You have already reviewed this order.',
                '22023' => 'Choose a delivered order from your account.',
                default => 'Could not save your review. Please try again.'
            };
        }
    }
}
$reviews = Database::connection()->query('SELECT * FROM public.fn_recent_reviews()')->fetchAll();
$reviewCount = count($reviews);
$eligible = is_logged_in() ? customer_transaction(function (PDO $db) {
    $stmt = $db->prepare('SELECT * FROM public.fn_reviewable_orders(?)');
    $stmt->execute([$_SESSION['customer_id']]);
    return $stmt->fetchAll();
}) : [];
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

<section id="reviews" class="reviews py-5">
  <div class="container-xxl px-4 px-xl-5">

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
      <h2 id="reviewsTitle" class="font-display reviews-title mb-0">Product Reviews</h2>
      <?php if ($reviewCount > 1): ?>
        <div id="reviewControls" class="d-flex gap-2 d-none">
          <button type="button" class="btn btn-light px-3" data-bs-target="#reviewCarousel" data-bs-slide="prev" aria-label="Previous review">
            <span aria-hidden="true">←</span> Previous
          </button>
          <button type="button" class="btn btn-light px-3" data-bs-target="#reviewCarousel" data-bs-slide="next" aria-label="Next review">
            Next <span aria-hidden="true">→</span>
          </button>
        </div>
      <?php endif; ?>
    </div>
    <?php if (!empty($_SESSION['review_saved'])): unset($_SESSION['review_saved']); ?>
      <p class="alert alert-success" role="status">Thank you. Your review is published.</p>
    <?php endif; ?>
    <?php if ($error): ?><p class="alert alert-warning" role="alert"><?= h($error) ?></p><?php endif; ?>
    <?php if (!$reviews): ?>
      <p class="text-muted">No reviews yet.</p>
    <?php else: ?>
      <div id="reviewCarousel" class="carousel slide mb-4" role="region" aria-labelledby="reviewsTitle">
        <div class="carousel-inner" aria-live="polite">
          <?php foreach ($reviews as $index => $review): ?>
            <article class="bg-surface border rounded-4 p-4 p-md-5 mb-2">
              <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <span class="eyebrow text-dark-gold">Verified purchase</span>
                <?php if ($reviewCount > 1): ?>
                  <small class="text-muted">Review <?= $index + 1 ?> of <?= $reviewCount ?></small>
                <?php endif; ?>
              </div>
              <blockquote class="fs-5 text-break"><?= nl2br(h($review['body'])) ?></blockquote>
              <small class="text-muted"><?= h($review['posted_on']) ?></small>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
      <?php if ($reviewCount > 1): ?>
        <script>
          document.addEventListener('DOMContentLoaded', function () {
            if (!window.bootstrap?.Carousel) return;
            const carousel = document.getElementById('reviewCarousel');
            carousel.querySelectorAll('article').forEach(function (slide, index) {
              slide.classList.add('carousel-item');
              if (index === 0) slide.classList.add('active');
            });
            carousel.setAttribute('aria-roledescription', 'carousel');
            new bootstrap.Carousel(carousel, { interval: false });
            document.getElementById('reviewControls').classList.remove('d-none');
          });
        </script>
      <?php endif; ?>
    <?php endif; ?>
    <?php if (!is_logged_in()): ?>
      <a href="login.php" class="btn btn-gold">Sign in to leave a review</a>
    <?php elseif (!$eligible): ?>
      <p>You can leave one review for each delivered order.</p>
    <?php else: ?>
      <form data-validate class="row g-3 border-top pt-4" method="post" action="gallery.php#reviews">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <div class="col-12 col-md-5">
          <label class="form-label fw-semibold" for="order">Delivered order</label>
          <select class="form-select" name="order_id" id="order" required>
            <?php foreach ($eligible as $row): ?>
              <option value="<?= (int)$row['order_id'] ?>" <?= $order === $row['order_id'] ? 'selected' : '' ?>>
                #<?= (int)$row['order_id'] ?> · <?= h($row['delivered_on']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12 col-md-7">
          <label for="reviewText" class="form-label fw-semibold">Your review</label>
          <textarea <?= field_attrs('reviewText', $errors, 'form-control', 'reviewHelp') ?> name="review" rows="4" minlength="10" maxlength="1000" required><?= h($body) ?></textarea>
          <?= field_feedback('reviewText', $errors) ?>
          <p id="reviewHelp" class="small text-muted mt-1">Write 10 to 1,000 characters.</p>
          <button type="submit" class="btn btn-dark">Submit review</button>
        </div>
      </form>
    <?php endif; ?>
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
