<?php if (!empty($accountPage)): ?>
<footer class="site-footer account-footer">
  <div class="container">
    <p>&copy; <?= date('Y') ?> BLKBOX PRINT LLC</p>
    <a href="about.php#contact">Contact us</a>
  </div>
</footer>
<?php else: ?>
<footer class="site-footer">
  <div class="container">
    <div class="footer-details">
      <div class="footer-about">
        <p class="font-display footer-title">Blkbox Print LLC</p>
        <p class="mb-0">Turning your favorite images into stunning metal prints. Quality, durability, and exceptional visual results.</p>
      </div>

      <div class="footer-links">
        <div>
          <h3>Quick Links</h3>
          <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="product.php">Our Products</a></li>
            <li><a href="gallery.php">Gallery</a></li>
            <li><a href="about.php">About Us</a></li>
          </ul>
        </div>
        <div>
          <h3>Contact Us</h3>
          <ul>
            <li><a href="tel:+12064276353">+1 (206) 427-6353</a></li>
            <li><a href="https://www.blkboxprint.com">blkboxprint.com</a></li>
          </ul>
        </div>
        <div>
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

    <div class="footer-bottom">
      <p>&copy; <?= date('Y') ?> BLKBOX PRINT LLC. All Rights Reserved.</p>
      <p class="text-gold">Quality Prints. Lasting Impressions.</p>
    </div>
  </div>
</footer>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
