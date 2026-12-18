<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login(array('admin'));
$pdo = db();
$errors = array();
$v = array(
    'rack_code' => trim(isset($_GET['code']) ? $_GET['code'] : ''),
    'change_type' => 'out', 'pieces' => '', 'note' => '',
);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($v as $k => $_) {
        $v[$k] = trim(isset($_POST[$k]) ? $_POST[$k] : '');
    }
    if (!in_array($v['change_type'], array('in', 'out', 'set'), true)) {
        $errors[] = 'Choose the type of change.';
    }
    if (!preg_match('/^\d{1,6}$/', $v['pieces'])) {
        $errors[] = 'Enter the number of pieces as a whole number.';
    }
    if ($v['note'] === '' || mb_strlen($v['note']) > 255) {
        $errors[] = 'Write a reason (up to 255 characters).';
    }
    if (!$errors) {
        $n = (int)$v['pieces'];
        if ($v['change_type'] !== 'set' && $n < 1) {
            $errors[] = 'Pieces must be at least 1.';
        }
    }
    if (!$errors) {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT * FROM racks WHERE rack_code = ? FOR UPDATE');
        $st->execute(array($v['rack_code']));
        $r = $st->fetch();
        if (!$r) {
            $errors[] = 'No rack has that code. Check the code and try again.';
        } else {
            $cur = (int)$r['quantity'];
            if ($v['change_type'] === 'in') {
                $new = $cur + $n;
                $ct = 'in';
            } elseif ($v['change_type'] === 'out') {
                if ($n > $cur) {
                    $errors[] = 'This rack only has ' . $cur . ' pieces. You cannot remove ' . $n . '.';
                }
                $new = $cur - $n;
                $ct = 'out';
            } else {
                $new = $n;
                $ct = 'adjust';
            }
        }
        if ($errors) {
            $pdo->rollBack();
        } else {
            $pdo->prepare('UPDATE racks SET quantity = ? WHERE rack_id = ?')->execute(array($new, $r['rack_id']));
            $pdo->prepare('INSERT INTO stock_logs (rack_id,user_id,change_type,quantity_change,note,log_date) VALUES (?,?,?,?,?,?)')
                ->execute(array($r['rack_id'], $user['id'], $ct, $new - $cur, $v['note'], now_sql()));
            $pdo->commit();
            flash('ok', 'Rack ' . $r['rack_code'] . ' now has ' . $new . ' pieces.', 'Stock updated');
            header('Location: stock.php');
            exit;
        }
    }
}
$logs = $pdo->query('SELECT l.*, r.rack_code, r.rack_name, u.full_name FROM stock_logs l
                     JOIN racks r ON r.rack_id = l.rack_id JOIN users u ON u.user_id = l.user_id
                     ORDER BY l.log_id DESC LIMIT 50')->fetchAll();
page_start('Stock', 'stock.php');
?>
<h1>Stock</h1>
<?php foreach ($errors as $e) { echo '<p class="note err" role="alert">' . h($e) . '</p>'; } ?>
<form method="post" class="form grid2">
  <?php echo csrf_field(); ?>
  <label>Rack <input name="rack_code" value="<?php echo h($v['rack_code']); ?>" data-lookup="rack" data-pick="fill" data-hint="rackHint" placeholder="Type a code or name, then pick it" required></label>
  <label>Change
    <select name="change_type">
      <option value="in"<?php echo $v['change_type'] === 'in' ? ' selected' : ''; ?>>Add pieces (restock, returns)</option>
      <option value="out"<?php echo $v['change_type'] === 'out' ? ' selected' : ''; ?>>Remove pieces (damaged, lost)</option>
      <option value="set"<?php echo $v['change_type'] === 'set' ? ' selected' : ''; ?>>Set the count (after counting the rack)</option>
    </select>
  </label>
  <p class="hint wide" id="rackHint" aria-live="polite"></p>
  <label>Pieces <input type="number" data-stepper name="pieces" min="0" max="999999" step="1" value="<?php echo h($v['pieces']); ?>" required></label>
  <label>Reason <input name="note" value="<?php echo h($v['note']); ?>" required></label>
  <div class="actions"><button class="btn primary" type="submit">Save change</button></div>
</form>

<h2>Stock log</h2>
<?php if (!$logs) { ?>
  <p class="muted">Nothing here yet. Every rack added, sale, and count change is listed with who did it.</p>
<?php } else { ?>
<div class="scroll"><table>
  <thead><tr><th>Date</th><th>Rack</th><th class="num">Pieces</th><th>Reason</th><th>By</th></tr></thead>
  <tbody>
  <?php foreach ($logs as $l) { $qc = (int)$l['quantity_change']; ?>
    <tr>
      <td><?php echo h(date('M j, g:i A', strtotime($l['log_date']))); ?></td>
      <td><?php echo h($l['rack_code']); ?> <span class="muted"><?php echo h($l['rack_name']); ?></span></td>
      <td class="num"><?php echo ($qc > 0 ? '+' : '') . $qc; ?></td>
      <td><?php echo h($l['note']); ?></td>
      <td><?php echo h($l['full_name']); ?></td>
    </tr>
  <?php } ?>
  </tbody>
</table></div>
<?php } ?>
<?php page_end(); ?>
