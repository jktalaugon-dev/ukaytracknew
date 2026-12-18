<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login(array('admin', 'cashier'));
$pdo = db();
$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$st = $pdo->prepare('SELECT s.*, u.full_name FROM sales s JOIN users u ON u.user_id = s.user_id WHERE s.sale_id = ?');
$st->execute(array($id));
$s = $st->fetch();
if (!$s) {
    flash('err', 'That receipt does not exist.');
    header('Location: ' . home_for($user['role']));
    exit;
}
$st = $pdo->prepare('SELECT si.unit_price, si.quantity, si.subtotal, r.rack_code, r.rack_name
                     FROM sale_items si JOIN racks r ON r.rack_id = si.rack_id WHERE si.sale_id = ? ORDER BY si.sale_item_id');
$st->execute(array($id));
$items = $st->fetchAll();
$pieces = 0;
foreach ($items as $i) {
    $pieces += (int)$i['quantity'];
}
$st = $pdo->prepare('SELECT refund_id, refund_date, total_refund FROM refunds WHERE sale_id = ? ORDER BY refund_id');
$st->execute(array($id));
$refunds = $st->fetchAll();
$refunded = 0;
foreach ($refunds as $rf) {
    $refunded += cents_of($rf['total_refund']);
}
$discount = cents_of($s['discount_amount']);
page_start('Receipt ' . $s['receipt_no'], '');
?>
<div class="receipt-wrap">
  <article class="receipt" aria-label="Receipt">
    <h1><?php echo h(cfg('store_name')); ?></h1>
    <p class="meta">Receipt no. <?php echo h($s['receipt_no']); ?><br>
      <?php echo h(date('M j, Y g:i A', strtotime($s['sale_date']))); ?><br>
      Cashier: <?php echo h($s['full_name']); ?></p>
    <hr>
    <table>
      <tbody>
      <?php foreach ($items as $i) { ?>
        <tr>
          <td><?php echo h($i['rack_code']); ?> <?php echo h($i['rack_name']); ?><br><?php echo (int)$i['quantity']; ?> x <?php echo h(peso(cents_of($i['unit_price']))); ?></td>
          <td class="num"><?php echo h(peso(cents_of($i['subtotal']))); ?></td>
        </tr>
      <?php } ?>
      </tbody>
    </table>
    <hr>
    <p class="row"><span>Pieces</span><span><?php echo $pieces; ?></span></p>
    <?php if ($discount > 0) { ?>
      <p class="row"><span>Subtotal</span><span><?php echo h(peso(cents_of($s['subtotal_amount']))); ?></span></p>
      <p class="row"><span>Discount<?php echo $s['discount_label'] !== '' ? ' (' . h($s['discount_label']) . ')' : ''; ?></span><span>-<?php echo h(peso($discount)); ?></span></p>
    <?php } ?>
    <p class="row"><span>Total</span><strong><?php echo h(peso(cents_of($s['total_amount']))); ?></strong></p>
    <p class="row"><span>Paid</span><span><?php echo h(peso(cents_of($s['amount_paid']))); ?></span></p>
    <p class="row"><span>Change</span><span><?php echo h(peso(cents_of($s['change_amount']))); ?></span></p>
    <?php if ($refunds) { ?>
      <hr>
      <?php foreach ($refunds as $rf) { ?>
        <p class="row"><span>Refund RF<?php echo h(str_pad((string)$rf['refund_id'], 6, '0', STR_PAD_LEFT)); ?></span><span>-<?php echo h(peso(cents_of($rf['total_refund']))); ?></span></p>
      <?php } ?>
      <p class="row"><span>Net after refunds</span><strong><?php echo h(peso(cents_of($s['total_amount']) - $refunded)); ?></strong></p>
    <?php } ?>
    <hr>
    <p class="meta">Thank you for shopping with us.</p>
  </article>
  <p class="actions no-print">
    <button class="btn primary" type="button" onclick="window.print()">Print receipt</button>
    <a class="btn" href="pos.php">New sale</a>
    <a class="btn" href="refunds.php?sale=<?php echo (int)$s['sale_id']; ?>">Refund</a>
  </p>
</div>
<?php page_end(); ?>
