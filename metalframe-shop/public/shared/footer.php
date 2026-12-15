<?php if (!empty($accountPage)): ?>
<footer class="d-print-none site-footer py-4">
  <div class="container-xxl px-4 px-xl-5">
    <div class="d-flex flex-column flex-sm-row justify-content-between gap-2">
      <p>&copy; <?= date('Y') ?> BLKBOX PRINT LLC</p>
      <div class="d-flex gap-3"><a href="help.php">Help</a><a href="about.php#contact">Contact us</a></div>
    </div>
  </div>
</footer>
<?php else: ?>
<footer class="d-print-none site-footer py-5">
  <div class="container-xxl px-4 px-xl-5">
    <div class="row g-4 g-xl-5">
      <div class="col-12 col-lg-4">
        <p class="font-display footer-title">Blkbox Print LLC</p>
        <p class="mb-0">Turning your favorite images into stunning metal prints. Quality, durability, and exceptional visual results.</p>
      </div>

      <div class="col-12 col-lg-8">
        <div class="row row-cols-1 row-cols-sm-3 g-4">
          <div class="col d-flex flex-column gap-2">
            <h3>Quick Links</h3>
            <ul>
              <li><a href="index.php">Home</a></li>
              <li><a href="product.php">Our Products</a></li>
              <li><a href="gallery.php">Gallery</a></li>
              <li><a href="about.php">About Us</a></li>
              <li><a href="help.php">Help</a></li>
            </ul>
          </div>
          <div class="col d-flex flex-column gap-2">
            <h3>Contact Us</h3>
            <ul>
              <li><a href="tel:+12064276353">+1 (206) 427-6353</a></li>
              <li><a href="https://www.blkboxprint.com">blkboxprint.com</a></li>
            </ul>
          </div>
          <div class="col d-flex flex-column gap-2">
            <h3>Follow Us</h3>
            <ul>
              <li>Instagram</li>
              <li><a href="https://www.instagram.com/blkbox_print">@blkbox_print</a></li>
              <li>Threads</li>
              <li><a href="https://www.threads.net/@blkbox_print">@blkbox_print</a></li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between gap-2 mt-4 mt-lg-5 pt-4">
      <p>&copy; <?= date('Y') ?> BLKBOX PRINT LLC. All Rights Reserved.</p>
      <p class="text-gold">Quality Prints. Lasting Impressions.</p>
    </div>
  </div>
</footer>
<?php endif; ?>

<?php require __DIR__ . '/back-to-top.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
