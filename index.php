<?php
require __DIR__ . '/includes/bootstrap.php';
$u = current_user();
header('Location: ' . ($u ? home_for($u['role']) : 'login.php'));
exit;
