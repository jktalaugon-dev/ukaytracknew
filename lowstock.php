<?php
require __DIR__ . '/includes/bootstrap.php';
require_login(array('admin', 'cashier'));
$limit = (int)(isset($_GET['limit']) ? $_GET['limit'] : cfg('low_stock_default'));
$bad = '';
if ($limit < 1 || $limit > 999) {
    $bad = 'The limit must be a whole number from 1 to 999. Showing the default.';
    $limit = (int)cfg('low_stock_default');
}
$rows = low_stock_rows();
page_start('Low stock', 'lowstock.php');
?>
<h1>Low stock</h1>
<?php if ($bad !== '') { echo '<p class="note err" role="alert">' . h($bad) . '</p>'; } ?>
<form method="get" class="filters">
  <label>Warn when fewer than <input name="limit" value="<?php echo (int)$limit; ?>" inputmode="numeric" size="4"> pieces</label>
  <button class="btn" type="submit">Refresh</button>
</form>
<?php if (!$rows) { ?>
  <p class="muted">No categories yet.</p>
<?php } else { ?>
<div class="scroll"><table>
  <thead><tr><th>Category</th><th class="num">Racks</th><th class="num">Pieces left</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r) {
      $n = (int)$r['pieces'];
      $state = $n === 0 ? 'Out of stock' : ($n < $limit ? 'Low' : 'OK'); ?>
    <tr>
      <td><?php echo h($r['category_name']); ?></td>
      <td class="num"><?php echo (int)$r['racks']; ?></td>
      <td class="num"><?php echo $n; ?></td>
      <td class="<?php echo $state === 'OK' ? 'muted' : 'neg'; ?>"><?php echo h($state); ?></td>
    </tr>
  <?php } ?>
  </tbody>
</table></div>
<?php } ?>
<?php page_end(); ?>
