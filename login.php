<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) {
    header('Location: ' . home_for(current_user()['role']));
    exit;
}
$count = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($count === 0) {
    header('Location: setup.php');
    exit;
}
$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim(isset($_POST['username']) ? $_POST['username'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    if ($username === '' || $password === '') {
        $error = 'Enter your username and password.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE username = ? AND is_active = 1');
        $st->execute(array($username));
        $u = $st->fetch();
        if ($u && password_verify($password, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = array(
                'id' => (int)$u['user_id'], 'username' => $u['username'],
                'full_name' => $u['full_name'], 'role' => $u['role'],
            );
            header('Location: ' . home_for($u['role']));
            exit;
        }
        usleep(400000);
        $error = 'Wrong username or password. Check both and try again.';
    }
}
page_start('Log in');
?>
<div class="narrow">
  <h1>Log in</h1>
  <?php if ($error !== '') { echo '<p class="note err" role="alert" data-title="Login failed">' . h($error) . '</p>'; } ?>
  <form method="post" class="stack" autocomplete="off">
    <?php echo csrf_field(); ?>
    <label>Username
      <input name="username" value="<?php echo h($username); ?>" autofocus required>
    </label>
    <label>Password
      <input name="password" type="password" required>
    </label>
    <div><button class="btn primary" type="submit">Log in</button></div>
  </form>
</div>
<?php page_end(); ?>
