<?php
require __DIR__ . '/includes/bootstrap.php';
require_login(array('admin'));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: racks.php');
    exit;
}
verify_csrf();
$pdo = db();
$id = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
$action = isset($_POST['action']) ? $_POST['action'] : '';
$st = $pdo->prepare('SELECT * FROM racks WHERE rack_id = ?');
$st->execute(array($id));
$r = $st->fetch();
if (!$r) {
    flash('err', 'That rack does not exist.');
} elseif ($action === 'archive' && $r['status'] === 'active') {
    $pdo->prepare("UPDATE racks SET status='archived' WHERE rack_id=?")->execute(array($id));
    flash('ok', 'Rack ' . $r['rack_code'] . ' was archived and no longer shows in the POS.', 'Rack archived');
} elseif ($action === 'restore' && $r['status'] === 'archived') {
    $pdo->prepare("UPDATE racks SET status='active' WHERE rack_id=?")->execute(array($id));
    flash('ok', 'Rack ' . $r['rack_code'] . ' is active again.', 'Rack restored');
} else {
    flash('err', 'This rack cannot be changed that way.');
}
header('Location: racks.php');
exit;
