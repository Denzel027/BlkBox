<?php
require_once __DIR__ . '/../../app/helpers/admin_ui.php';

$cat = catalog();
$avail = count(array_filter($cat, fn($p) => isav($p[7])));
$frames = array_column(q('SELECT * FROM public.fn_get_frame_types()'), 'name', 'frame_type_id');
$sizes = array_column(q('SELECT * FROM public.fn_get_size_options()'), 'label');
$presets = array_unique(array_merge($sizes, ['4x6', '5x7', '6x8', '8x8', '8x10', '10x10', '11x14', '12x12', '12x18', '16x20', '16x24', '18x24', '20x30', '24x36']));
natsort($presets);
$used = [];
$selected = null;
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);
foreach ($cat as $product) {
  $used[$product[1]][] = $product[5];
  if ((int)$product[0] === $editId) $selected = $product;
}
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
          <span class="p-ac mt-2 mt-lg-0 col-12 col-lg-2"><a class="bx" href="products.php?edit=<?= (int)$p[0] ?>#m-edit" data-open="m-edit" data-edit="<?= h($edit) ?>" aria-haspopup="dialog">Edit product</a></span>
        </div>
      <?php endforeach; ?>
    </div>

<dialog id="m-add">
  <form method="post" action="product_action.php" data-post>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="add">
    <div class="dh"><h2>Add product</h2><button class="x" type="button" data-close aria-label="Close">×</button></div>
    <label>Frame type<select name="frame_type_id" id="addFrame" required>
      <?php foreach ($frames as $fid => $name): ?>
        <option value="<?= (int)$fid ?>"><?= h($name) ?></option>
      <?php endforeach; ?>
    </select></label>
    <label>Print size (inches)
      <select name="size_id" id="addSize" required>
        <option value="" disabled selected>Choose a size</option>
        <?php foreach ($presets as $preset): ?>
          <option value="<?= h($preset) ?>"><?= h(dims($preset)) ?></option>
        <?php endforeach; ?>
        <option value="new">Custom size</option>
      </select>
    </label>
    <div id="newSize" hidden>
      <div class="row gx-2">
        <label class="col-6">Width (inches)<input type="number" name="width" min="1" max="999" step="1" placeholder="18" disabled required></label>
        <label class="col-6">Height (inches)<input type="number" name="height" min="1" max="999" step="1" placeholder="24" disabled required></label>
      </div>
      <p class="dp">Use whole inches. Existing products can be changed with Edit product.</p>
    </div>
    <label>Price (USD)<input name="price" type="text" inputmode="decimal" placeholder="49.95" required></label>
    <label>Availability<select name="available"><option value="1">Available</option><option value="0">Unavailable</option></select></label>
    <p class="derr" role="alert" hidden></p>
    <div class="dfoot"><button class="bx" type="button" data-close>Close</button><button class="bx prim" type="submit">Add product</button></div>
  </form>
</dialog>

<dialog id="m-edit" <?= $selected ? 'open' : '' ?>>
  <form method="post" action="product_action.php" data-post>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="edit">
    <input type="hidden" name="id" id="editId" value="<?= (int)($selected[0] ?? 0) ?>">
    <div class="dh"><h2>Edit product</h2><button class="x" type="button" data-close aria-label="Close">×</button></div>
    <p class="dp">Update the price or sales availability.</p>
    <p class="pname" id="editName"><?= $selected ? h($selected[2] . ' · ' . dims($selected[5])) : '' ?></p>
    <label>Price (USD)<input name="price" id="editPrice" value="<?= h($selected[6] ?? '') ?>" type="text" inputmode="decimal" required></label>
    <label>Availability<select name="available" id="editAv"><option value="1">Available</option><option value="0" <?= $selected && !isav($selected[7]) ? 'selected' : '' ?>>Unavailable</option></select></label>
    <p class="dp">Unavailable products stay in the catalog and are hidden from sale.</p>
    <label>Confirm admin password<input name="password" type="password" autocomplete="current-password" required></label>
    <p class="derr" role="alert" hidden></p>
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
<script>window.BX = <?= json_encode(['used' => $used, 'start' => in_array($f, ['available', 'unavailable'], true) ? $f : 'all']) ?>;</script>
<?php admin_foot();
