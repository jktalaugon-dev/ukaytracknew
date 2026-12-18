<?php
require __DIR__ . '/includes/bootstrap.php';
require_login(array('admin'));
$pdo = db();
$cats = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetchAll();
$errors = array();
$v = array('bale_code' => '', 'source_name' => '', 'purchase_date' => date('Y-m-d'), 'total_cost' => '');
$pieces = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($v as $k => $_) {
        $v[$k] = trim(isset($_POST[$k]) ? $_POST[$k] : '');
    }
    if (!preg_match('/^[A-Za-z0-9_\-]{1,30}$/', $v['bale_code'])) {
        $errors[] = 'Bale code must be 1 to 30 letters, numbers, dashes, or underscores.';
    }
    if (mb_strlen($v['source_name']) > 100) {
        $errors[] = 'Source must be 100 characters or fewer.';
    }
    $d = DateTime::createFromFormat('Y-m-d', $v['purchase_date']);
    if (!$d || $d->format('Y-m-d') !== $v['purchase_date']) {
        $errors[] = 'Enter a valid purchase date.';
    }
    $cost = to_cents($v['total_cost']);
    if ($cost === null) {
        $errors[] = 'Total cost must be a number that is not negative, like 4500.00.';
    }
    $posted = (isset($_POST['pieces']) && is_array($_POST['pieces'])) ? $_POST['pieces'] : array();
    foreach ($cats as $c) {
        $cid = (int)$c['category_id'];
        $raw = isset($posted[$cid]) ? trim((string)$posted[$cid]) : '';
        if ($raw === '') {
            $raw = '0';
        }
        if (!preg_match('/^\d{1,6}$/', $raw)) {
            $errors[] = 'Pieces for ' . $c['category_name'] . ' must be a whole number.';
            $pieces[$cid] = 0;
        } else {
            $pieces[$cid] = (int)$raw;
        }
    }
    if (!$errors && array_sum($pieces) < 1) {
        $errors[] = 'Enter how many pieces of at least one category came in this bale.';
    }
    if (!$errors) {
        $dup = $pdo->prepare('SELECT 1 FROM bales WHERE bale_code = ?');
        $dup->execute(array($v['bale_code']));
        if ($dup->fetchColumn()) {
            $errors[] = 'This bale code is already in use. Enter a different code.';
        }
    }
    if (!$errors) {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO bales (bale_code, source_name, purchase_date, total_cost) VALUES (?,?,?,?)')
            ->execute(array($v['bale_code'], $v['source_name'], $v['purchase_date'], dec($cost)));
        $bid = (int)$pdo->lastInsertId();
        $ins = $pdo->prepare('INSERT INTO bale_contents (bale_id, category_id, pieces) VALUES (?,?,?)');
        foreach ($pieces as $cid => $n) {
            if ($n > 0) {
                $ins->execute(array($bid, $cid, $n));
            }
        }
        $pdo->commit();
        flash('ok', 'Bale ' . $v['bale_code'] . ' was saved with ' . array_sum($pieces) . ' pieces. Add racks from it and the counts are filled in for you.', 'Bale saved');
        header('Location: bales.php');
        exit;
    }
}
$rows = $pdo->query("SELECT b.*,
    (SELECT COALESCE(SUM(bc.pieces), 0) FROM bale_contents bc WHERE bc.bale_id = b.bale_id) AS pieces_total,
    (SELECT COALESCE(SUM(r.quantity), 0) FROM racks r WHERE r.bale_id = b.bale_id AND r.status = 'active') AS pieces_left,
    (SELECT COALESCE(SUM(si.subtotal * s.total_amount / NULLIF(s.subtotal_amount, 0)), 0)
       FROM sale_items si JOIN sales s ON s.sale_id = si.sale_id JOIN racks r ON r.rack_id = si.rack_id WHERE r.bale_id = b.bale_id) AS sales_total,
    (SELECT COALESCE(SUM(ri.amount), 0) FROM refund_items ri JOIN racks r ON r.rack_id = ri.rack_id WHERE r.bale_id = b.bale_id) AS refunded
    FROM bales b ORDER BY b.purchase_date DESC, b.bale_id DESC")->fetchAll();
$contents = $pdo->query("SELECT b.bale_code, c.category_name, bc.pieces,
    (SELECT COALESCE(SUM(r.initial_quantity), 0) FROM racks r WHERE r.bale_id = bc.bale_id AND r.category_id = bc.category_id) AS racked
    FROM bale_contents bc JOIN bales b ON b.bale_id = bc.bale_id JOIN categories c ON c.category_id = bc.category_id
    ORDER BY b.bale_id DESC, c.category_name")->fetchAll();
page_start('Bales', 'bales.php');
?>
<h1>Bales</h1>
<?php foreach ($errors as $e) { echo '<p class="note err" role="alert">' . h($e) . '</p>'; } ?>
<form method="post" class="form">
  <?php echo csrf_field(); ?>
  <div class="grid2">
    <label>Bale code <input name="bale_code" value="<?php echo h($v['bale_code']); ?>" required></label>
    <label>Source <input name="source_name" value="<?php echo h($v['source_name']); ?>" placeholder="Supplier or shipment"></label>
    <label>Purchase date <input type="date" name="purchase_date" value="<?php echo h($v['purchase_date']); ?>" required></label>
    <label>Total cost (₱) <input name="total_cost" value="<?php echo h($v['total_cost']); ?>" inputmode="decimal" required></label>
  </div>
  <h2 class="tight-h">Pieces per category</h2>
  <p class="muted">Enter how many pieces of each category came in the bale. When you add racks later, you will see how many are left to put on racks.</p>
  <div class="catgrid">
    <?php foreach ($cats as $c) { $cid = (int)$c['category_id']; ?>
      <label><?php echo h($c['category_name']); ?>
        <input type="number" data-stepper name="pieces[<?php echo $cid; ?>]" min="0" max="999999" step="1" value="<?php echo isset($pieces[$cid]) ? (int)$pieces[$cid] : 0; ?>">
      </label>
    <?php } ?>
  </div>
  <div class="actions"><button class="btn primary" type="submit">Save bale</button></div>
</form>

<h2>Bale records</h2>
<?php if (!$rows) { ?>
  <p class="muted">No bales yet. Save the first one above, then add racks from it.</p>
<?php } else { ?>
<div class="scroll"><table>
  <thead><tr><th>Bale</th><th>Date</th><th>Source</th><th class="num">Cost</th><th class="num">Pieces in bale</th><th class="num">Pieces left</th><th class="num">Sales so far</th><th class="num">Net</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r) {
      $sold = cents_of($r['sales_total']) - cents_of($r['refunded']);
      $net = $sold - cents_of($r['total_cost']); ?>
    <tr>
      <td><?php echo h($r['bale_code']); ?></td>
      <td><?php echo h(date('M j, Y', strtotime($r['purchase_date']))); ?></td>
      <td><?php echo h($r['source_name']); ?></td>
      <td class="num"><?php echo h(peso(cents_of($r['total_cost']))); ?></td>
      <td class="num"><?php echo (int)$r['pieces_total']; ?></td>
      <td class="num"><?php echo (int)$r['pieces_left']; ?></td>
      <td class="num"><?php echo h(peso($sold)); ?></td>
      <td class="num <?php echo $net < 0 ? 'neg' : ''; ?>"><?php echo ($net < 0 ? '-' : '') . h(peso(abs($net))); ?></td>
    </tr>
  <?php } ?>
  </tbody>
</table></div>
<p class="muted">Sales so far is what customers paid after discounts, minus refunds. A negative net means the bale has not paid for itself yet.</p>

<?php if ($contents) { ?>
<h2>What is in each bale</h2>
<div class="scroll"><table>
  <thead><tr><th>Bale</th><th>Category</th><th class="num">Pieces in bale</th><th class="num">Already on racks</th><th class="num">Left to put on racks</th></tr></thead>
  <tbody>
  <?php foreach ($contents as $c) { $left = max(0, (int)$c['pieces'] - (int)$c['racked']); ?>
    <tr>
      <td><?php echo h($c['bale_code']); ?></td>
      <td><?php echo h($c['category_name']); ?></td>
      <td class="num"><?php echo (int)$c['pieces']; ?></td>
      <td class="num"><?php echo (int)$c['racked']; ?></td>
      <td class="num <?php echo $left > 0 ? '' : 'muted'; ?>"><?php echo $left; ?></td>
    </tr>
  <?php } ?>
  </tbody>
</table></div>
<?php } } ?>
<?php page_end(); ?>
