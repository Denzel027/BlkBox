<?php
$title = 'Help';
include 'shared/header.php';
?>
<main class="container py-5 px-4 flex-grow-1">
  <p class="eyebrow text-dark-gold">BLKBOX support</p>
  <h1 class="font-display display-3">How can we help?</h1>
  <div class="row g-4 mt-1">
    <div class="col-lg-8">
      <section class="border rounded-4 p-4 mb-3" id="checkout">
        <h2 class="h4">Change a print or fix the delivery address</h2>
        <p>Apply the crop first. Use Add to Cart to save a print, or Checkout to buy just that print. For several prints, check out from your cart.</p>
        <p>Before continuing to PayPal, edit the address directly or use Edit cart to change quantities. For a different photo, remove the print and upload a replacement. If you already submitted the address, contact the store with your order number before printing starts.</p>
        <a class="btn btn-light border" href="cart.php">Edit cart</a>
        <a class="btn btn-light border" href="product.php">Choose a print</a>
      </section>
      <section class="border rounded-4 p-4 mb-3" id="payment">
        <h2 class="h4">Payment interrupted or receipt missing?</h2>
        <p>Open My orders. Choose View receipt to print or save a PDF. If PayPal already shows a payment, open the same order and check payment status before trying again. A pending confirmation can take time.</p>
        <p>After a cancellation or decline, choose Resume payment. Use your personal sandbox buyer account. If the window won’t open, allow pop-ups for this site.</p>
        <a class="btn btn-gold" href="account.php">My orders</a>
      </section>
      <section class="border rounded-4 p-4" id="delivery">
        <h2 class="h4">Where is my print?</h2>
        <p>Awaiting production means your print is in the queue. Processing means work has started. Once the store hands it to the courier, My orders shows Shipped and the tracking number. Use that number with the courier.</p>
        <p class="mb-0">After delivery, choose Leave a review in My orders. If the status looks wrong, contact the store with your order number.</p>
      </section>
    </div>
    <aside class="col-lg-4">
      <div class="bg-ink rounded-4 p-4 text-on-dark">
        <h2 class="h4">Contact the store</h2>
        <p>Have your order number ready. Keep passwords, login codes and payment credentials private.</p>
        <a class="btn btn-gold" href="tel:+12064276353">Call +1 (206) 427-6353</a>
      </div>
      <h2 class="h5 mt-4">Trouble signing in?</h2>
      <p>Check your email and use Show to check your password in private. Admins can use a fresh authenticator code or an unused recovery code.</p>
      <a href="login.php">Return to sign in</a>
    </aside>
  </div>
</main>
<?php include 'shared/footer.php'; ?>
