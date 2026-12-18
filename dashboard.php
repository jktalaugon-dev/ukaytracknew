<?php
require __DIR__ . '/includes/bootstrap.php';
require_login(array('admin'));
$pdo = db();
$stock = $pdo->query("SELECT COUNT(*) AS racks, COALESCE(SUM(quantity), 0) AS pieces FROM racks WHERE status = 'active'")->fetch();
$st = $pdo->prepare('SELECT COUNT(*) AS n, COALESCE(SUM(total_amount), 0) AS t FROM sales WHERE sale_date >= ? AND sale_date < ?');
$st->execute(array(date('Y-m-d 00:00:00'), date('Y-m-d 00:00:00', strtotime('+1 day'))));
$today = $st->fetch();
$st = $pdo->prepare('SELECT COALESCE(SUM(total_refund), 0) FROM refunds WHERE refund_date >= ? AND refund_date < ?');
$st->execute(array(date('Y-m-d 00:00:00'), date('Y-m-d 00:00:00', strtotime('+1 day'))));
$todayRefunds = cents_of($st->fetchColumn());
$todayNet = cents_of($today['t']) - $todayRefunds;
$limit = (int)cfg('low_stock_default');
$low = array();
foreach (low_stock_rows() as $r) {
    if ((int)$r['pieces'] < $limit) {
        $low[] = $r;
    }
}
$recent = $pdo->query('SELECT s.sale_id, s.receipt_no, s.sale_date, s.total_amount, u.full_name
                       FROM sales s JOIN users u ON u.user_id = s.user_id
                       ORDER BY s.sale_id DESC LIMIT 8')->fetchAll();
page_start('Dashboard', 'dashboard.php');
?>
<h1>Dashboard</h1>
<div class="kpis">
  <div class="card kpi"><span class="kpi-ic"><?php echo icon('racks'); ?></span><div><p class="kpi-v"><?php echo (int)$stock['pieces']; ?></p><p class="kpi-l">Pieces for sale</p><p class="kpi-s">on <?php echo (int)$stock['racks']; ?> racks</p></div></div>
  <div class="card kpi"><span class="kpi-ic"><?php echo icon('sales'); ?></span><div><p class="kpi-v"><?php echo h(peso($todayNet)); ?></p><p class="kpi-l">Sales today, after refunds</p><p class="kpi-s"><?php echo (int)$today['n']; ?> receipts<?php echo $todayRefunds > 0 ? ', ' . h(peso($todayRefunds)) . ' refunded' : ''; ?></p></div></div>
  <div class="card kpi"><span class="kpi-ic"><?php echo icon('alert'); ?></span><div><p class="kpi-v"><?php echo count($low); ?></p><p class="kpi-l">Categories low on stock</p><p class="kpi-s">fewer than <?php echo $limit; ?> pieces</p></div></div>
</div>

<h2>Recent sales</h2>
<?php if (!$recent) { ?>
  <p class="muted">No sales yet. Open the <a href="pos.php">POS</a> to record the first one.</p>
<?php } else { ?>
<div class="scroll"><table>
  <thead><tr><th>Receipt</th><th>Date</th><th>Cashier</th><th class="num">Total</th></tr></thead>
  <tbody>
  <?php foreach ($recent as $r) { ?>
    <tr>
      <td><a href="receipt.php?id=<?php echo (int)$r['sale_id']; ?>"><?php echo h($r['receipt_no']); ?></a></td>
      <td><?php echo h(date('M j, g:i A', strtotime($r['sale_date']))); ?></td>
      <td><?php echo h($r['full_name']); ?></td>
      <td class="num"><?php echo h(peso(cents_of($r['total_amount']))); ?></td>
    </tr>
  <?php } ?>
  </tbody>
</table></div>
<?php } ?>

<?php if ($low) { ?>
<h2>Running low</h2>
<div class="scroll"><table>
  <thead><tr><th>Category</th><th class="num">Pieces left</th></tr></thead>
  <tbody>
  <?php foreach ($low as $r) { ?>
    <tr><td><?php echo h($r['category_name']); ?></td><td class="num"><?php echo (int)$r['pieces']; ?></td></tr>
  <?php } ?>
  </tbody>
</table></div>
<p><a href="lowstock.php">See the full low-stock report</a></p>
<?php } ?>
<?php page_end(); ?>
