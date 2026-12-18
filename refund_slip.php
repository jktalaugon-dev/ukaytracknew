<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login(array('admin', 'cashier'));
$pdo = db();
$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$st = $pdo->prepare('SELECT f.*, s.receipt_no, u.full_name FROM refunds f
                     JOIN sales s ON s.sale_id = f.sale_id JOIN users u ON u.user_id = f.user_id WHERE f.refund_id = ?');
$st->execute(array($id));
$f = $st->fetch();
if (!$f) {
    flash('err', 'That refund does not exist.');
    header('Location: refunds.php');
    exit;
}
$st = $pdo->prepare('SELECT ri.quantity, ri.amount, ri.restocked, r.rack_code, r.rack_name
                     FROM refund_items ri JOIN racks r ON r.rack_id = ri.rack_id WHERE ri.refund_id = ? ORDER BY ri.refund_item_id');
$st->execute(array($id));
$items = $st->fetchAll();
$no = 'RF' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
page_start('Refund ' . $no, 'refunds.php');
?>
<div class="receipt-wrap">
  <article class="receipt" aria-label="Refund slip">
    <h1><?php echo h(cfg('store_name')); ?></h1>
    <p class="meta"><strong>REFUND SLIP</strong><br>
      Refund no. <?php echo h($no); ?><br>
      Receipt no. <?php echo h($f['receipt_no']); ?><br>
      <?php echo h(date('M j, Y g:i A', strtotime($f['refund_date']))); ?><br>
      By: <?php echo h($f['full_name']); ?></p>
    <hr>
    <table>
      <tbody>
      <?php foreach ($items as $i) { ?>
        <tr>
          <td><?php echo h($i['rack_code']); ?> <?php echo h($i['rack_name']); ?><br><?php echo (int)$i['quantity']; ?> piece<?php echo (int)$i['quantity'] === 1 ? '' : 's'; ?>, <?php echo $i['restocked'] ? 'back on the rack' : 'damaged'; ?></td>
          <td class="num"><?php echo h(peso(cents_of($i['amount']))); ?></td>
        </tr>
      <?php } ?>
      </tbody>
    </table>
    <hr>
    <p class="row"><span>Money returned</span><strong><?php echo h(peso(cents_of($f['total_refund']))); ?></strong></p>
    <p class="meta">Reason: <?php echo h($f['note']); ?></p>
  </article>
  <p class="actions no-print">
    <button class="btn primary" type="button" onclick="window.print()">Print refund slip</button>
    <a class="btn" href="refunds.php">Back to refunds</a>
  </p>
</div>
<?php page_end(); ?>
