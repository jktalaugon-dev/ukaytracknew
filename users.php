<?php
require __DIR__ . '/includes/bootstrap.php';
$me = require_login(array('admin'));
$pdo = db();
$errors = array();
$v = array('username' => '', 'full_name' => '', 'role' => 'cashier');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $act = isset($_POST['action']) ? $_POST['action'] : '';
    if ($act === 'add') {
        foreach ($v as $k => $_) {
            $v[$k] = trim(isset($_POST[$k]) ? $_POST[$k] : '');
        }
        $pw = isset($_POST['password']) ? $_POST['password'] : '';
        if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $v['username'])) {
            $errors[] = 'Username must be 3 to 30 letters, numbers, dots, or underscores.';
        }
        if ($v['full_name'] === '' || mb_strlen($v['full_name']) > 100) {
            $errors[] = 'Enter the full name.';
        }
        if (!in_array($v['role'], array('admin', 'cashier'), true)) {
            $errors[] = 'Choose a role.';
        }
        if (strlen($pw) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if (!$errors) {
            $dup = $pdo->prepare('SELECT 1 FROM users WHERE username = ?');
            $dup->execute(array($v['username']));
            if ($dup->fetchColumn()) {
                $errors[] = 'This username is already taken. Enter a different one.';
            }
        }
        if (!$errors) {
            $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?,?,?,?,1)')
                ->execute(array($v['username'], password_hash($pw, PASSWORD_DEFAULT), $v['full_name'], $v['role']));
            flash('ok', 'Account ' . $v['username'] . ' was created.', 'Account created');
            header('Location: users.php');
            exit;
        }
    } else {
        $uid = (int)(isset($_POST['user_id']) ? $_POST['user_id'] : 0);
        if ($act === 'toggle') {
            if ($uid === $me['id']) {
                flash('err', 'You cannot deactivate your own account.');
            } else {
                $pdo->prepare('UPDATE users SET is_active = 1 - is_active WHERE user_id = ?')->execute(array($uid));
                flash('ok', 'The account was updated.', 'Account updated');
            }
        } elseif ($act === 'reset') {
            $pw = isset($_POST['password']) ? $_POST['password'] : '';
            if (strlen($pw) < 8) {
                flash('err', 'New password must be at least 8 characters.');
            } else {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')->execute(array(password_hash($pw, PASSWORD_DEFAULT), $uid));
                flash('ok', 'The password was changed.', 'Password changed');
            }
        }
        header('Location: users.php');
        exit;
    }
}
$rows = $pdo->query('SELECT user_id, username, full_name, role, is_active FROM users ORDER BY role, username')->fetchAll();
page_start('Users', 'users.php');
?>
<h1>Users</h1>
<?php foreach ($errors as $e) { echo '<p class="note err" role="alert">' . h($e) . '</p>'; } ?>
<form method="post" class="form grid2">
  <?php echo csrf_field(); ?>
  <input type="hidden" name="action" value="add">
  <label>Full name <input name="full_name" value="<?php echo h($v['full_name']); ?>" required></label>
  <label>Username <input name="username" value="<?php echo h($v['username']); ?>" required></label>
  <label>Password <input name="password" type="password" minlength="8" required></label>
  <label>Role
    <select name="role">
      <option value="cashier"<?php echo $v['role'] === 'cashier' ? ' selected' : ''; ?>>Cashier</option>
      <option value="admin"<?php echo $v['role'] === 'admin' ? ' selected' : ''; ?>>Admin</option>
    </select>
  </label>
  <div class="actions"><button class="btn primary" type="submit">Add account</button></div>
</form>

<h2>Accounts</h2>
<div class="scroll"><table>
  <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>New password</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r) { ?>
    <tr>
      <td><?php echo h($r['full_name']); ?></td>
      <td><?php echo h($r['username']); ?></td>
      <td><?php echo h(ucfirst($r['role'])); ?></td>
      <td class="<?php echo $r['is_active'] ? '' : 'muted'; ?>"><?php echo $r['is_active'] ? 'Active' : 'Inactive'; ?></td>
      <td>
        <form method="post" class="inline tight">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="reset">
          <input type="hidden" name="user_id" value="<?php echo (int)$r['user_id']; ?>">
          <input name="password" type="password" minlength="8" placeholder="8+ characters" aria-label="New password for <?php echo h($r['username']); ?>">
          <button class="btn" type="submit">Change</button>
        </form>
      </td>
      <td>
        <?php if ((int)$r['user_id'] !== $me['id']) { ?>
        <form method="post">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="toggle">
          <input type="hidden" name="user_id" value="<?php echo (int)$r['user_id']; ?>">
          <button class="linklike" type="submit"><?php echo $r['is_active'] ? 'Deactivate' : 'Activate'; ?></button>
        </form>
        <?php } ?>
      </td>
    </tr>
  <?php } ?>
  </tbody>
</table></div>
<?php page_end(); ?>
