<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login(array('admin'));
$pdo = db();
$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$rack = null;
if ($id > 0) {
    $st = $pdo->prepare('SELECT * FROM racks WHERE rack_id = ?');
    $st->execute(array($id));
    $rack = $st->fetch();
    if (!$rack) {
        flash('err', 'That rack does not exist.');
        header('Location: racks.php');
        exit;
    }
}
$cats = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetchAll();
$bales = $pdo->query('SELECT bale_id, bale_code FROM bales ORDER BY bale_id DESC')->fetchAll();

$v = array(
    'rack_code' => $rack ? $rack['rack_code'] : '',
    'rack_name' => $rack ? $rack['rack_name'] : '',
    'category_id' => $rack ? (int)$rack['category_id'] : 0,
    'bale_id' => $rack ? (int)$rack['bale_id'] : 0,
    'price_per_piece' => $rack ? number_format((float)$rack['price_per_piece'], 2, '.', '') : '',
    'quantity' => '',
);
$errors = array();

// Pieces still to put on racks, per bale and category (from the bale contents).
$leftMap = array();
$lm = $pdo->query('SELECT bc.bale_id, bc.category_id, bc.pieces - COALESCE((SELECT SUM(r.initial_quantity) FROM racks r WHERE r.bale_id = bc.bale_id AND r.category_id = bc.category_id), 0) AS left_pieces FROM bale_contents bc')->fetchAll();
foreach ($lm as $row) {
    $leftMap[$row['bale_id'] . '-' . $row['category_id']] = max(0, (int)$row['left_pieces']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($v as $k => $_) {
        $v[$k] = trim(isset($_POST[$k]) ? $_POST[$k] : '');
    }
    if (!preg_match('/^[A-Za-z0-9_\-]{1,30}$/', $v['rack_code'])) {
        $errors[] = 'Rack code must be 1 to 30 letters, numbers, dashes, or underscores.';
    }
    if ($v['rack_name'] === '' || mb_strlen($v['rack_name']) > 100) {
        $errors[] = 'Enter a rack name (up to 100 characters), like "Denim jeans, mixed sizes".';
    }
    $catOk = false;
    foreach ($cats as $c) {
        if ((int)$c['category_id'] === (int)$v['category_id']) {
            $catOk = true;
        }
    }
    if (!$catOk) {
        $errors[] = 'Choose a category.';
    }
    $baleId = (int)$v['bale_id'];
    if ($baleId > 0) {
        $chk = $pdo->prepare('SELECT 1 FROM bales WHERE bale_id = ?');
        $chk->execute(array($baleId));
        if (!$chk->fetchColumn()) {
            $errors[] = 'That bale does not exist.';
        }
    }
    $price = to_cents($v['price_per_piece']);
    if ($price === null || $price <= 0) {
        $errors[] = 'Price per piece must be a number greater than zero, like 50.00.';
    }
    $qty = 0;
    if (!$rack) {
        if (!preg_match('/^\d{1,6}$/', $v['quantity']) || (int)$v['quantity'] < 1) {
            $errors[] = 'Enter how many pieces are on the rack (a whole number, at least 1).';
        } else {
            $qty = (int)$v['quantity'];
        }
    }
    if (!$errors && !$rack && $baleId > 0) {
        $key = $baleId . '-' . (int)$v['category_id'];
        if (isset($leftMap[$key]) && $qty > $leftMap[$key]) {
            $errors[] = 'This bale only has ' . $leftMap[$key] . ' pieces of that category left to put on racks. Lower the number of pieces.';
        }
    }
    if (!$errors) {
        $dup = $pdo->prepare('SELECT 1 FROM racks WHERE rack_code = ? AND rack_id <> ?');
        $dup->execute(array($v['rack_code'], $id));
        if ($dup->fetchColumn()) {
            $errors[] = 'This rack code is already in use. Enter a different code.';
        }
    }
    if (!$errors) {
        $baleVal = $baleId > 0 ? $baleId : null;
        if ($rack) {
            $st = $pdo->prepare('UPDATE racks SET rack_code=?, rack_name=?, category_id=?, bale_id=?, price_per_piece=? WHERE rack_id=?');
            $st->execute(array($v['rack_code'], $v['rack_name'], (int)$v['category_id'], $baleVal, dec($price), $id));
            flash('ok', 'Rack ' . $v['rack_code'] . ' was saved.', 'Rack saved');
        } else {
            $pdo->beginTransaction();
            $st = $pdo->prepare("INSERT INTO racks (rack_code, rack_name, category_id, bale_id, price_per_piece, quantity, initial_quantity, status) VALUES (?,?,?,?,?,?,?, 'active')");
            $st->execute(array($v['rack_code'], $v['rack_name'], (int)$v['category_id'], $baleVal, dec($price), $qty, $qty));
            $rid = (int)$pdo->lastInsertId();
            $lg = $pdo->prepare("INSERT INTO stock_logs (rack_id, user_id, change_type, quantity_change, note, log_date) VALUES (?,?, 'in', ?, 'Rack added', ?)");
            $lg->execute(array($rid, $user['id'], $qty, now_sql()));
            $pdo->commit();
            flash('ok', 'Rack ' . $v['rack_code'] . ' was added with ' . $qty . ' pieces.', 'Rack added');
        }
        header('Location: racks.php');
        exit;
    }
}
page_start($rack ? 'Edit rack' : 'Add rack', 'racks.php');
?>
<h1><?php echo $rack ? 'Edit rack' : 'Add rack'; ?></h1>
<?php foreach ($errors as $e) { echo '<p class="note err" role="alert">' . h($e) . '</p>'; } ?>
<form method="post" class="form grid2" id="rackForm" data-left="<?php echo h(json_encode($leftMap)); ?>" data-new="<?php echo $rack ? '0' : '1'; ?>">
  <?php echo csrf_field(); ?>
  <label>Rack code <input name="rack_code" value="<?php echo h($v['rack_code']); ?>" placeholder="R-01" required autofocus></label>
  <label>Rack name <input name="rack_name" value="<?php echo h($v['rack_name']); ?>" placeholder="Denim jeans, mixed sizes" required></label>
  <label>Category
    <select name="category_id" required>
      <option value="">Choose</option>
      <?php foreach ($cats as $c) { ?>
        <option value="<?php echo (int)$c['category_id']; ?>"<?php echo (int)$v['category_id'] === (int)$c['category_id'] ? ' selected' : ''; ?>><?php echo h($c['category_name']); ?></option>
      <?php } ?>
    </select>
  </label>
  <label>Bale
    <select name="bale_id">
      <option value="0">None</option>
      <?php foreach ($bales as $b) { ?>
        <option value="<?php echo (int)$b['bale_id']; ?>"<?php echo (int)$v['bale_id'] === (int)$b['bale_id'] ? ' selected' : ''; ?>><?php echo h($b['bale_code']); ?></option>
      <?php } ?>
    </select>
  </label>
  <label>Price per piece (₱) <input name="price_per_piece" value="<?php echo h($v['price_per_piece']); ?>" inputmode="decimal" required></label>
  <?php if ($rack) { ?>
    <div><span class="muted">Pieces on the rack</span><br><strong><?php echo (int)$rack['quantity']; ?></strong> <a href="stock.php?code=<?php echo urlencode($rack['rack_code']); ?>">Change count</a></div>
  <?php } else { ?>
    <label>Pieces on the rack <input type="number" data-stepper name="quantity" min="1" max="999999" step="1" value="<?php echo h($v['quantity']); ?>" required></label>
  <?php } ?>
  <?php if (!$rack) { ?><p class="hint wide" id="baleHint" aria-live="polite"></p><?php } ?>
  <div class="actions">
    <button class="btn primary" type="submit">Save rack</button>
    <a class="btn" href="racks.php">Cancel</a>
  </div>
</form>

<?php if ($rack) { ?>
<hr>
<form method="post" action="rack_status.php" onsubmit="return confirm('<?php echo $rack['status'] === 'archived' ? 'Restore this rack?' : 'Archive this rack? It will no longer appear in the POS.'; ?>');">
  <?php echo csrf_field(); ?>
  <input type="hidden" name="id" value="<?php echo (int)$rack['rack_id']; ?>">
  <input type="hidden" name="action" value="<?php echo $rack['status'] === 'archived' ? 'restore' : 'archive'; ?>">
  <p class="muted">Status: <?php echo $rack['status'] === 'archived' ? 'Archived' : 'Active'; ?>. Archiving hides the rack from the POS but keeps its sales history.</p>
  <button class="btn" type="submit"><?php echo $rack['status'] === 'archived' ? 'Restore rack' : 'Archive rack'; ?></button>
</form>
<?php } ?>
<?php page_end($rack ? '' : 'assets/rack_form.js'); ?>
