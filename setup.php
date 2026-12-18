<?php
require __DIR__ . '/includes/bootstrap.php';
$count = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($count > 0) {
    header('Location: login.php');
    exit;
}
$errors = array();
$v = array('username' => '', 'full_name' => '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $v['username'] = trim(isset($_POST['username']) ? $_POST['username'] : '');
    $v['full_name'] = trim(isset($_POST['full_name']) ? $_POST['full_name'] : '');
    $pw = isset($_POST['password']) ? $_POST['password'] : '';
    $pw2 = isset($_POST['password2']) ? $_POST['password2'] : '';
    if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $v['username'])) {
        $errors[] = 'Username must be 3 to 30 letters, numbers, dots, or underscores.';
    }
    if ($v['full_name'] === '' || strlen($v['full_name']) > 100) {
        $errors[] = 'Enter the owner\'s full name.';
    }
    if (strlen($pw) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($pw !== $pw2) {
        $errors[] = 'The two passwords do not match.';
    }
    if (!$errors) {
        $st = db()->prepare('INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, ?, ?, ?, 1)');
        $st->execute(array($v['username'], password_hash($pw, PASSWORD_DEFAULT), $v['full_name'], 'admin'));
        flash('ok', 'Owner account created. Log in to start.', 'Account created');
        header('Location: login.php');
        exit;
    }
}
page_start('Set up');
?>
<div class="narrow">
  <h1>Create the owner account</h1>
  <p class="muted">This is the first run. The owner can add cashier accounts after logging in.</p>
  <?php foreach ($errors as $e) { echo '<p class="note err" role="alert">' . h($e) . '</p>'; } ?>
  <form method="post" class="stack" autocomplete="off">
    <?php echo csrf_field(); ?>
    <label>Full name
      <input name="full_name" value="<?php echo h($v['full_name']); ?>" required>
    </label>
    <label>Username
      <input name="username" value="<?php echo h($v['username']); ?>" required>
    </label>
    <label>Password
      <input name="password" type="password" minlength="8" required>
    </label>
    <label>Repeat password
      <input name="password2" type="password" minlength="8" required>
    </label>
    <div><button class="btn primary" type="submit">Create account</button></div>
  </form>
</div>
<?php page_end(); ?>
