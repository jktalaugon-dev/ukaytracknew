<?php
require __DIR__ . '/includes/bootstrap.php';
require_login(array('admin'));
$pdo = db();
$from = isset($_GET['from']) ? $_GET['from'] : date('Y-m-d', strtotime('-29 days'));
$to = isset($_GET['to']) ? $_GET['to'] : date('Y-m-d');
$err = '';
$valid = function ($d) {
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
};
if (!$valid($from) || !$valid($to)) {
    $err = 'Enter valid dates.';
} elseif ($from > $to) {
    $err = 'The start date must not be later than the end date.';
}
$days = array();
$sales = array();
$sum = array('receipts' => 0, 'pieces' => 0, 'sales' => 0, 'disc' => 0, 'refunds' => 0);
if ($err === '') {
    $a = $from . ' 00:00:00';
    $b = date('Y-m-d 00:00:00', strtotime($to . ' +1 day'));
    $rows = array();
    $st = $pdo->prepare('SELECT DATE(sale_date) AS d, COUNT(*) AS receipts, COALESCE(SUM(total_amount), 0) AS sales, COALESCE(SUM(discount_amount), 0) AS disc
                         FROM sales WHERE sale_date >= ? AND sale_date < ? GROUP BY DATE(sale_date)');
    $st->execute(array($a, $b));
    foreach ($st->fetchAll() as $r) {
        $rows[$r['d']] = array('receipts' => (int)$r['receipts'], 'pieces' => 0, 'sales' => cents_of($r['sales']), 'disc' => cents_of($r['disc']), 'refunds' => 0);
    }
    $st = $pdo->prepare('SELECT DATE(s.sale_date) AS d, SUM(si.quantity) AS pcs FROM sale_items si JOIN sales s ON s.sale_id = si.sale_id
                         WHERE s.sale_date >= ? AND s.sale_date < ? GROUP BY DATE(s.sale_date)');
    $st->execute(array($a, $b));
    foreach ($st->fetchAll() as $r) {
        if (isset($rows[$r['d']])) {
            $rows[$r['d']]['pieces'] = (int)$r['pcs'];
        }
    }
    $st = $pdo->prepare('SELECT DATE(refund_date) AS d, COALESCE(SUM(total_refund), 0) AS refunds FROM refunds
                         WHERE refund_date >= ? AND refund_date < ? GROUP BY DATE(refund_date)');
    $st->execute(array($a, $b));
    foreach ($st->fetchAll() as $r) {
        if (!isset($rows[$r['d']])) {
            $rows[$r['d']] = array('receipts' => 0, 'pieces' => 0, 'sales' => 0, 'disc' => 0, 'refunds' => 0);
        }
        $rows[$r['d']]['refunds'] = cents_of($r['refunds']);
    }
    krsort($rows);
    $days = $rows;
    foreach ($days as $d) {
        foreach ($sum as $k => $_) {
            $sum[$k] += $d[$k];
        }
    }
    $st = $pdo->prepare('SELECT s.sale_id, s.receipt_no, s.sale_date, s.total_amount, u.full_name,
                         (SELECT COALESCE(SUM(f.total_refund), 0) FROM refunds f WHERE f.sale_id = s.sale_id) AS refunded
                         FROM sales s JOIN users u ON u.user_id = s.user_id
                         WHERE s.sale_date >= ? AND s.sale_date < ? ORDER BY s.sale_id DESC LIMIT 200');
    $st->execute(array($a, $b));
    $sales = $st->fetchAll();
}
page_start('Sales', 'reports.php');
?>
<h1>Sales</h1>
<form method="get" class="filters">
  <label>From <input type="date" name="from" value="<?php echo h($from); ?>" required></label>
  <label>To <input type="date" name="to" value="<?php echo h($to); ?>" required></label>
  <button class="btn" type="submit">Show</button>
</form>
<?php if ($err !== '') { echo '<p class="note err" role="alert">' . h($err) . '</p>'; } else { ?>
  <?php if (!$days) { ?>
    <p class="muted">No sales in this range. Try a wider date range.</p>
  <?php } else { ?>
  <h2>By day</h2>
  <div class="scroll"><table>
    <thead><tr><th>Date</th><th class="num">Receipts</th><th class="num">Pieces sold</th><th class="num">Sales</th><th class="num">Discounts</th><th class="num">Refunds</th><th class="num">Net</th></tr></thead>
    <tbody>
    <?php foreach ($days as $date => $d) { ?>
      <tr>
        <td><?php echo h(date('D, M j, Y', strtotime($date))); ?></td>
        <td class="num"><?php echo (int)$d['receipts']; ?></td>
        <td class="num"><?php echo (int)$d['pieces']; ?></td>
        <td class="num"><?php echo h(peso($d['sales'])); ?></td>
        <td class="num"><?php echo h(peso($d['disc'])); ?></td>
        <td class="num"><?php echo h(peso($d['refunds'])); ?></td>
        <td class="num"><?php echo h(peso($d['sales'] - $d['refunds'])); ?></td>
      </tr>
    <?php } ?>
    </tbody>
    <tfoot><tr><th>Total</th><th class="num"><?php echo $sum['receipts']; ?></th><th class="num"><?php echo $sum['pieces']; ?></th><th class="num"><?php echo h(peso($sum['sales'])); ?></th><th class="num"><?php echo h(peso($sum['disc'])); ?></th><th class="num"><?php echo h(peso($sum['refunds'])); ?></th><th class="num"><?php echo h(peso($sum['sales'] - $sum['refunds'])); ?></th></tr></tfoot>
  </table></div>
  <p class="muted">Sales is what customers paid after discounts. Net is sales minus money given back in refunds.</p>

  <h2>Receipts</h2>
  <div class="scroll"><table>
    <thead><tr><th>Receipt</th><th>Date</th><th>Cashier</th><th class="num">Total</th><th class="num">Refunded</th></tr></thead>
    <tbody>
    <?php foreach ($sales as $r) { ?>
      <tr>
        <td><a href="receipt.php?id=<?php echo (int)$r['sale_id']; ?>"><?php echo h($r['receipt_no']); ?></a></td>
        <td><?php echo h(date('M j, g:i A', strtotime($r['sale_date']))); ?></td>
        <td><?php echo h($r['full_name']); ?></td>
        <td class="num"><?php echo h(peso(cents_of($r['total_amount']))); ?></td>
        <td class="num"><?php echo cents_of($r['refunded']) > 0 ? h(peso(cents_of($r['refunded']))) : '<span class="muted">-</span>'; ?></td>
      </tr>
    <?php } ?>
    </tbody>
  </table></div>
  <?php if (count($sales) === 200) { echo '<p class="muted">Showing the latest 200 receipts. Narrow the dates to see others.</p>'; } ?>
  <?php } ?>
<?php } ?>
<?php page_end(); ?>
