<?php
require_once __DIR__ . '/../../app/helpers/admin_ui.php';

$cat = catalog();
$avail = count(array_filter($cat, fn($p) => isav($p[7])));
$frames = []; $sizes = []; $have = [];
foreach ($cat as $p) { $frames[$p[1]] = $p[2]; $sizes[$p[4]] = $p[5]; $have[$p[1] . '-' . $p[4]] = true; }
foreach (q('SELECT * FROM public.fn_get_frame_types()') ?? [] as $r) { $v = array_values($r); $frames[$v[0]] = $v[1]; }
foreach (q('SELECT * FROM public.fn_get_size_options()') ?? [] as $r) { $v = array_values($r); $sizes[$v[0]] = $v[1]; }
$free = [];
foreach ($frames as $fid => $fname) foreach ($sizes as $sid => $slabel) if (empty($have[$fid . '-' . $sid])) $free[$fid][] = [$sid, dims($slabel)];
$words = [1 => 'one', 2 => 'two', 3 => 'three', 4 => 'four', 5 => 'five', 6 => 'six', 7 => 'seven', 8 => 'eight', 9 => 'nine', 10 => 'ten', 11 => 'eleven', 12 => 'twelve'];
$combos = count($frames) * count($sizes);
$f = $_GET['f'] ?? 'all';

admin_head('products');
if (!empty($_SESSION['inventory_saved'])) {
  unset($_SESSION['inventory_saved']);
  echo '<p role="status" class="alert alert-success">Product saved. The storefront now reflects the change.</p>';
}
?>
    <div class="ptabs d-flex"><a class="bx tint d-none d-lg-inline-flex" href="products.php">Products</a>
      <button class="bx prim ms-lg-auto flex-grow-1 flex-lg-grow-0" type="button" data-open="m-add">+ Add product</button></div>
    <div class="tiles3 row row-cols-2 row-cols-sm-3 g-2">
      <div class="col"><div class="tile h-100 tot"><b><?= count($cat) ?></b><span>Products</span></div></div>
      <div class="col"><div class="tile h-100 shipped"><b><?= $avail ?></b><span>Available</span></div></div>
      <div class="col"><div class="tile h-100 pending"><b><?= count($cat) - $avail ?></b><span>Unavailable</span></div></div>
    </div>
    <div class="searchrow d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between">
      <div class="search"><?= icon('search') ?><input id="q" type="search" placeholder="Search by product ID, frame or size" aria-label="Search products" autocomplete="off"></div>
      <div class="fbtns flex-wrap"><button class="bx" type="button" data-f="all">All products</button><button class="bx" type="button" data-f="available">Available</button><button class="bx" type="button" data-f="unavailable">Unavailable</button></div>
    </div>
    <p class="matching" id="count"></p>
    <div class="tbl">
      <div class="phead row g-0 d-none d-lg-flex"><span class="col-lg-1">Product ID</span><span class="col-lg-3">Frame type</span><span class="col-lg-2">Size</span><span class="col-lg-2">Price</span><span class="col-lg-2 text-center">Status</span><span class="col-lg-2">Action</span></div>
      <?php foreach ($cat as $p): $ok = isav($p[7]); $sz = dims($p[5]);
        $edit = json_encode(['id' => $p[0], 'name' => $p[2] . ' · ' . $sz, 'price' => (float) $p[6], 'available' => $ok ? 1 : 0]); ?>
        <div class="prow py-3 py-lg-1 row g-0 align-items-center" data-prow data-id="<?= (int) $p[0] ?>" data-av="<?= $ok ? 'available' : 'unavailable' ?>" data-s="<?= h(strtolower($p[0] . ' ' . $p[2] . ' ' . $p[3] . ' ' . $sz . ' ' . str_replace(' × ', 'x', $sz))) ?>">
          <span class="d-none d-lg-block col-lg-1"><?= (int) $p[0] ?></span>
          <span class="p-fr d-none d-lg-block col-lg-3"><b><?= h($p[2]) ?></b><small><?= h($p[3]) ?></small></span>
          <span class="d-none d-lg-block col-lg-2"><?= h($sz) ?></span>
          <span class="p-m1 d-lg-none col-8"><?= h($p[2] . ' · ' . $sz) ?></span><b class="p-pr col-4 col-lg-2 text-end text-lg-start"><?= h(money($p[6])) ?></b><span class="p-m2 d-lg-none col-12">ID <?= (int) $p[0] ?> · <?= h($p[3]) ?></span>
          <span class="c-st col-12 col-lg-2 d-flex justify-content-between justify-content-lg-center align-items-center"><em class="d-lg-none">Status</em><span class="pill <?= $ok ? 'shipped' : 'pending' ?>"><?= $ok ? 'Available' : 'Unavailable' ?></span></span>
          <span class="p-ac mt-2 mt-lg-0 col-12 col-lg-2"><button class="bx" type="button" data-open="m-edit" data-edit="<?= htmlspecialchars($edit, ENT_QUOTES) ?>">Edit product</button></span>
        </div>
      <?php endforeach; ?>
    </div>

<dialog id="m-add">
  <form data-post>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="add">
    <div class="dh"><h2>Add product</h2><button class="x" type="button" data-close aria-label="Close">×</button></div>
    <p class="dp">Create a product using an existing frame type and size option.</p>
    <label>Frame type<select name="frame_type_id" id="addFrame" <?= $free ? '' : 'disabled' ?>>
      <?php if ($free): foreach ($free as $fid => $x): ?><option value="<?= (int) $fid ?>"><?= h($frames[$fid]) ?></option><?php endforeach; else: ?><option><?= h(implode(' or ', $frames)) ?></option><?php endif; ?></select></label>
    <label>Size option<select name="size_id" id="addSize" <?= $free ? '' : 'disabled' ?>>
      <?php if (!$free): ?><option><?= h(implode(', ', array_map('dims', $sizes))) ?></option><?php endif; ?></select></label>
    <label>Price<input name="price" type="number" min="0" step="1" placeholder="Enter a non-negative price" required <?= $free ? '' : 'disabled' ?>></label>
    <label>Availability<select name="available" <?= $free ? '' : 'disabled' ?>><option value="1">Available</option><option value="0">Unavailable</option></select></label>
    <?php if (!$free): ?><p class="warn">All <?= $words[$combos] ?? $combos ?> frame and size combinations already exist. Add a frame type or size option first.</p><?php endif; ?>
    <p class="derr" hidden></p>
    <div class="dfoot"><button class="bx" type="button" data-close>Close</button><button class="bx prim" type="submit" <?= $free ? '' : 'disabled' ?>>Add product</button></div>
  </form>
</dialog>

<dialog id="m-edit">
  <form data-post>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="edit">
    <input type="hidden" name="id" id="editId"><input type="hidden" name="price" id="editPrice">
    <div class="dh"><h2>Edit product</h2><button class="x" type="button" data-close aria-label="Close">×</button></div>
    <p class="dp">Update the price or sales availability.</p>
    <p class="pname" id="editName"></p>
    <span class="lbl">Price</span>
    <div class="stepper"><button class="bx" type="button" data-step="-10">−$10</button><output id="editShow"></output><button class="bx" type="button" data-step="10">+$10</button></div>
    <label>Availability<select name="available" id="editAv"><option value="1">Available</option><option value="0">Unavailable</option></select></label>
    <div class="two"><button class="bx" type="button" data-set="1">Set available</button><button class="bx" type="button" data-set="0">Set unavailable</button></div>
    <p class="dp">Unavailable products stay in the catalog and are hidden from sale.</p>
    <p class="derr" hidden></p>
    <div class="dfoot"><button class="bx" type="button" data-close>Cancel</button><button class="bx prim" type="submit">Save product</button></div>
  </form>
</dialog>

<dialog id="m-find">
  <div class="dh"><h2>Find products</h2><button class="x" type="button" data-close aria-label="Close">×</button></div>
  <p class="dp">Search by product ID, frame type or size.</p>
  <div class="stack">
    <button class="bx tint" type="button" id="findId" data-act="id" hidden></button>
    <button class="bx" type="button" data-act="available">Show available</button>
    <button class="bx" type="button" data-act="unavailable">Show unavailable</button>
    <button class="bx" type="button" data-act="clear">Clear filter</button>
  </div>
</dialog>
<script>window.BX = <?= json_encode(['free' => $free, 'start' => in_array($f, ['available', 'unavailable'], true) ? $f : 'all']) ?>;</script>
<?php admin_foot();
