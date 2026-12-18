<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login(array('admin', 'cashier'));
$pdo = db();

function refund_no($id) {
    return 'RF' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
}

// What the customer really paid for one line, after the sale discount.
function line_net($lineSub, $saleSub, $saleTotal) {
    if ($saleSub <= 0) {
        return 0;
    }
    return (int)round($lineSub * $saleTotal / $saleSub);
}

// Money returned for k pieces of a line. The last pieces return whatever is left, so refunds never add up to more than was paid.
function refund_amount($net, $qty, $already, $alreadyAmt, $k) {
    $remaining = $qty - $already;
    if ($k >= $remaining) {
        return max(0, $net - $alreadyAmt);
    }
    return (int)round($net * $k / $qty);
}

function load_lines($pdo, $saleId) {
    $st = $pdo->prepare('SELECT si.sale_item_id, si.rack_id, si.unit_price, si.quantity, si.subtotal, r.rack_code, r.rack_name,
        COALESCE((SELECT SUM(ri.quantity) FROM refund_items ri WHERE ri.sale_item_id = si.sale_item_id), 0) AS rq,
        COALESCE((SELECT SUM(ri.amount) FROM refund_items ri WHERE ri.sale_item_id = si.sale_item_id), 0) AS ramt
        FROM sale_items si JOIN racks r ON r.rack_id = si.rack_id WHERE si.sale_id = ? ORDER BY si.sale_item_id');
    $st->execute(array($saleId));
    return $st->fetchAll();
}

$errors = array();
$note = '';
$saleId = (int)(isset($_GET['sale']) ? $_GET['sale'] : 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $saleId = (int)(isset($_POST['sale_id']) ? $_POST['sale_id'] : 0);
    $note = trim(isset($_POST['note']) ? $_POST['note'] : '');
    $qtys = (isset($_POST['qty']) && is_array($_POST['qty'])) ? $_POST['qty'] : array();
    $disps = (isset($_POST['disp']) && is_array($_POST['disp'])) ? $_POST['disp'] : array();
    if ($note === '' || mb_strlen($note) > 255) {
        $errors[] = 'Write the reason for the refund (up to 255 characters).';
    }
    if (!$errors) {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT * FROM sales WHERE sale_id = ? FOR UPDATE');
        $st->execute(array($saleId));
        $sale = $st->fetch();
        if (!$sale) {
            $pdo->rollBack();
            $errors[] = 'That receipt does not exist. Pick a receipt first.';
        } else {
            $saleSub = cents_of($sale['subtotal_amount']);
            $saleTotal = cents_of($sale['total_amount']);
            $pick = array();
            $total = 0;
            foreach (load_lines($pdo, $saleId) as $ln) {
                $lid = (int)$ln['sale_item_id'];
                $k = isset($qtys[$lid]) ? (int)$qtys[$lid] : 0;
                if ($k <= 0) {
                    continue;
                }
                $remaining = (int)$ln['quantity'] - (int)$ln['rq'];
                if ($k > $remaining) {
                    $errors[] = 'Rack ' . $ln['rack_code'] . ': only ' . $remaining . ' pieces can still be refunded.';
                    continue;
                }
                $net = line_net(cents_of($ln['subtotal']), $saleSub, $saleTotal);
                $amt = refund_amount($net, (int)$ln['quantity'], (int)$ln['rq'], cents_of($ln['ramt']), $k);
                $restock = !(isset($disps[$lid]) && $disps[$lid] === 'damaged');
                $pick[] = array('line' => $ln, 'k' => $k, 'amt' => $amt, 'restock' => $restock);
                $total += $amt;
            }
            if (!$errors && !$pick) {
                $errors[] = 'Choose at least one piece to refund.';
            }
            if ($errors) {
                $pdo->rollBack();
            } else {
                $now = now_sql();
                $pdo->prepare('INSERT INTO refunds (sale_id, user_id, refund_date, total_refund, note) VALUES (?,?,?,?,?)')
                    ->execute(array($saleId, $user['id'], $now, dec($total), $note));
                $refundId = (int)$pdo->lastInsertId();
                $insItem = $pdo->prepare('INSERT INTO refund_items (refund_id, sale_item_id, rack_id, quantity, amount, restocked) VALUES (?,?,?,?,?,?)');
                $addBack = $pdo->prepare('UPDATE racks SET quantity = quantity + ? WHERE rack_id = ?');
                $log = $pdo->prepare('INSERT INTO stock_logs (rack_id, user_id, change_type, quantity_change, note, log_date) VALUES (?,?,?,?,?,?)');
                foreach ($pick as $p) {
                    $ln = $p['line'];
                    $insItem->execute(array($refundId, $ln['sale_item_id'], $ln['rack_id'], $p['k'], dec($p['amt']), $p['restock'] ? 1 : 0));
                    if ($p['restock']) {
                        $addBack->execute(array($p['k'], $ln['rack_id']));
                        $log->execute(array($ln['rack_id'], $user['id'], 'in', $p['k'], 'Refund ' . refund_no($refundId) . ' on receipt ' . $sale['receipt_no'] . ': back on the rack', $now));
                    } else {
                        $log->execute(array($ln['rack_id'], $user['id'], 'adjust', 0, 'Refund ' . refund_no($refundId) . ' on receipt ' . $sale['receipt_no'] . ': ' . $p['k'] . ' damaged, not restocked', $now));
                    }
                }
                $pdo->commit();
                flash('ok', 'Give the customer ' . peso($total) . ' back. Refund ' . refund_no($refundId) . ' is saved.', 'Refund saved');
                header('Location: refund_slip.php?id=' . $refundId);
                exit;
            }
        }
    }
}

$sale = null;
$lines = array();
if ($saleId > 0) {
    $st = $pdo->prepare('SELECT s.*, u.full_name FROM sales s JOIN users u ON u.user_id = s.user_id WHERE s.sale_id = ?');
    $st->execute(array($saleId));
    $sale = $st->fetch();
    if ($sale) {
        $lines = load_lines($pdo, $saleId);
    } elseif ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $errors[] = 'That receipt does not exist. Pick a receipt first.';
    }
}
$history = $pdo->query('SELECT f.refund_id, f.refund_date, f.total_refund, s.receipt_no, u.full_name
                        FROM refunds f JOIN sales s ON s.sale_id = f.sale_id JOIN users u ON u.user_id = f.user_id
                        ORDER BY f.refund_id DESC LIMIT 30')->fetchAll();
page_start('Refunds', 'refunds.php');
?>
<h1>Refunds</h1>
<?php foreach ($errors as $e) { echo '<p class="note err" role="alert">' . h($e) . '</p>'; } ?>

<div class="form">
  <label for="rcpt">Which receipt is being refunded?
    <input id="rcpt" data-lookup="receipt" data-pick="go" placeholder="Type the receipt number, like 000012"
           value="<?php echo $sale ? h($sale['receipt_no']) : ''; ?>">
  </label>
</div>

<?php if ($sale) {
    $saleSub = cents_of($sale['subtotal_amount']);
    $saleTotal = cents_of($sale['total_amount']);
    $anyLeft = false; ?>
<h2>Receipt <?php echo h($sale['receipt_no']); ?></h2>
<p class="muted"><?php echo h(date('M j, Y g:i A', strtotime($sale['sale_date']))); ?>, cashier <?php echo h($sale['full_name']); ?>.
  Paid <?php echo h(peso($saleTotal)); ?><?php echo cents_of($sale['discount_amount']) > 0 ? ' after a discount of ' . h(peso(cents_of($sale['discount_amount']))) : ''; ?>.</p>
<form method="post" id="refundForm">
  <?php echo csrf_field(); ?>
  <input type="hidden" name="sale_id" value="<?php echo (int)$sale['sale_id']; ?>">
  <div class="scroll"><table>
    <thead><tr><th>Rack</th><th class="num">Paid per piece</th><th class="num">Sold</th><th class="num">Refunded</th><th>Pieces to refund</th><th>What happens to the pieces</th></tr></thead>
    <tbody>
    <?php foreach ($lines as $ln) {
        $lid = (int)$ln['sale_item_id'];
        $qty = (int)$ln['quantity'];
        $rq = (int)$ln['rq'];
        $remaining = $qty - $rq;
        $net = line_net(cents_of($ln['subtotal']), $saleSub, $saleTotal);
        if ($remaining > 0) { $anyLeft = true; } ?>
      <tr data-net="<?php echo $net; ?>" data-qty="<?php echo $qty; ?>" data-rq="<?php echo $rq; ?>" data-ramt="<?php echo cents_of($ln['ramt']); ?>">
        <td><?php echo h($ln['rack_code']); ?> <span class="muted"><?php echo h($ln['rack_name']); ?></span></td>
        <td class="num"><?php echo h(peso((int)round($net / max(1, $qty)))); ?></td>
        <td class="num"><?php echo $qty; ?></td>
        <td class="num"><?php echo $rq; ?></td>
        <td>
          <?php if ($remaining > 0) { ?>
            <input class="rq" data-stepper type="number" name="qty[<?php echo $lid; ?>]" min="0" max="<?php echo $remaining; ?>" step="1" value="0" aria-label="Pieces to refund from rack <?php echo h($ln['rack_code']); ?>">
          <?php } else { ?>
            <span class="muted">Fully refunded</span>
          <?php } ?>
        </td>
        <td>
          <?php if ($remaining > 0) { ?>
            <select name="disp[<?php echo $lid; ?>]" aria-label="What happens to the pieces from rack <?php echo h($ln['rack_code']); ?>">
              <option value="rack">Put back on the rack</option>
              <option value="damaged">Damaged, do not restock</option>
            </select>
          <?php } ?>
        </td>
      </tr>
    <?php } ?>
    </tbody>
  </table></div>
  <?php if ($anyLeft) { ?>
  <div class="form grid2">
    <label class="wide">Reason for the refund <input name="note" value="<?php echo h($note); ?>" required></label>
    <div class="sum wide refundsum"><span>Money to give back</span><output id="refundTotal">₱0.00</output></div>
    <div class="actions"><button id="refundBtn" class="btn primary" type="submit" disabled>Save refund</button></div>
  </div>
  <?php } else { ?>
    <p class="muted">Every piece on this receipt has already been refunded.</p>
  <?php } ?>
</form>
<?php } ?>

<h2>Recent refunds</h2>
<?php if (!$history) { ?>
  <p class="muted">No refunds yet. Type a receipt number above to start one.</p>
<?php } else { ?>
<div class="scroll"><table>
  <thead><tr><th>Refund</th><th>Receipt</th><th>Date</th><th>By</th><th class="num">Returned</th></tr></thead>
  <tbody>
  <?php foreach ($history as $f) { ?>
    <tr>
      <td><a href="refund_slip.php?id=<?php echo (int)$f['refund_id']; ?>"><?php echo h(refund_no($f['refund_id'])); ?></a></td>
      <td><?php echo h($f['receipt_no']); ?></td>
      <td><?php echo h(date('M j, g:i A', strtotime($f['refund_date']))); ?></td>
      <td><?php echo h($f['full_name']); ?></td>
      <td class="num"><?php echo h(peso(cents_of($f['total_refund']))); ?></td>
    </tr>
  <?php } ?>
  </tbody>
</table></div>
<?php } ?>
<?php page_end($sale ? 'assets/refund.js' : ''); ?>
