<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login(array('cashier'));
page_start('Home');
?>
<h1>Hello, <?php echo h($u['full_name']); ?></h1>
<ul class="plainlist big">
  <li><a href="pos.php">Open the POS</a><span class="muted">Sell items and print receipts.</span></li>
  <li><a href="lowstock.php">Low-stock list</a><span class="muted">See which categories are running low on pieces.</span></li>
</ul>
<?php page_end(); ?>
