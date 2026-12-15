<?php
require_once __DIR__ . '/../../app/helpers/admin_ui.php';

$search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
[$events, $page, $next, $last] = admin_page(15, fn($offset) => q(
    'SELECT * FROM public.fn_audit_history(?, ?)', [$search, $offset]
));
$link = fn($number) => 'audit.php?' . http_build_query(['q' => $search, 'page' => $number]);

admin_head('audit');
?>
<section id="audit" aria-label="Recorded changes">
  <form class="d-flex flex-wrap gap-2 mt-4" method="get" role="search">
    <div class="search">
      <?= icon('search') ?>
      <input id="q" name="q" type="search" value="<?= h($search) ?>" maxlength="100" placeholder="Search #order, user, table or action" aria-label="Search audit log">
    </div>
    <button class="bx prim" type="submit">Search</button>
    <?php if ($search !== ''): ?><a class="bx" href="audit.php">Clear</a><?php endif; ?>
  </form>
  <?php if (!$events): ?>
    <p class="empty">No recorded changes match this page. Try an order number like #1000001 or clear the search.</p>
  <?php else: ?>
    <div class="audit-scroll">
      <table>
        <thead><tr class="d-none d-md-table-row"><th>When</th><th>Changed by</th><th>Record</th><th>Action</th><th>What changed</th></tr></thead>
        <tbody>
        <?php foreach ($events as $event):
          $time = new DateTimeImmutable($event['changed_at']);
          $time = $time->setTimezone(new DateTimeZone(SHOP_TIMEZONE));
          $order = $event['order_ref'];
        ?>
          <tr class="d-block d-md-table-row py-2">
            <td class="d-block d-md-table-cell py-1 py-md-3 text-nowrap"><?= $time->format('M j, Y') ?> <br class="d-none d-md-block"><small><?= $time->format('g:i:s A T') ?></small></td>
            <td class="d-block d-md-table-cell py-1 py-md-3 text-break">
              <span class="d-md-none">By </span><strong><?= h($event['actor']) ?></strong>
              <?php if ($event['actor'] !== $event['database_login']): ?> <br class="d-none d-md-block"><small><?= h($event['database_login']) ?></small><?php endif; ?>
            </td>
            <td class="d-block d-md-table-cell py-1 py-md-3">
              <?php if ($order): ?>
                <a class="text-decoration-underline text-nowrap" href="orders.php?q=%23<?= (int)$order ?>">Order #<?= (int)$order ?></a>
                <br class="d-none d-md-block"><small><?= $event['table_name'] === 'payment' ? 'Payment' : 'Fulfillment' ?></small>
              <?php else: ?>
                <?= h(ucfirst(str_replace('_', ' ', $event['table_name']))) ?> #<?= h($event['record_id']) ?>
              <?php endif; ?>
            </td>
            <td class="d-none d-md-table-cell"><?= h(ucfirst(strtolower($event['operation']))) ?></td>
            <td class="d-block d-md-table-cell py-1 py-md-3 text-break"><span class="d-md-none fw-semibold"><?= h(ucfirst(strtolower($event['operation']))) ?> · </span><?= h($event['change_text']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  <?php admin_pager($page, $next, $last, $link); ?>
</section>
<?php admin_foot();
