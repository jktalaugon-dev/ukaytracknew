<?php
require __DIR__ . '/includes/bootstrap.php';
require_login(array('admin'));
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim(isset($_POST['category_name']) ? $_POST['category_name'] : '');
    $cid = (int)(isset($_POST['category_id']) ? $_POST['category_id'] : 0);
    if ($name === '' || mb_strlen($name) > 60) {
        flash('err', 'Enter a category name (up to 60 characters).');
    } else {
        $dup = $pdo->prepare('SELECT 1 FROM categories WHERE category_name = ? AND category_id <> ?');
        $dup->execute(array($name, $cid));
        if ($dup->fetchColumn()) {
            flash('err', 'That category already exists.');
        } elseif ($cid > 0) {
            $pdo->prepare('UPDATE categories SET category_name = ? WHERE category_id = ?')->execute(array($name, $cid));
            flash('ok', 'The category was renamed.', 'Category saved');
        } else {
            $pdo->prepare('INSERT INTO categories (category_name) VALUES (?)')->execute(array($name));
            flash('ok', 'The category was added.', 'Category added');
        }
    }
    header('Location: categories.php');
    exit;
}
$rows = $pdo->query("SELECT c.category_id, c.category_name, COUNT(r.rack_id) AS racks,
                     COALESCE(SUM(r.quantity), 0) AS pieces
                     FROM categories c LEFT JOIN racks r ON r.category_id = c.category_id AND r.status = 'active'
                     GROUP BY c.category_id, c.category_name ORDER BY c.category_name")->fetchAll();
page_start('Categories', 'racks.php');
?>
<div class="head"><h1>Categories</h1><p><a href="racks.php">Back to racks</a></p></div>
<form method="post" class="inline">
  <?php echo csrf_field(); ?>
  <label>New category <input name="category_name" required></label>
  <button class="btn primary" type="submit">Add category</button>
</form>
<div class="scroll"><table>
  <thead><tr><th>Name</th><th class="num">Racks</th><th class="num">Pieces</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r) { ?>
    <tr>
      <td>
        <form method="post" class="inline tight">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="category_id" value="<?php echo (int)$r['category_id']; ?>">
          <input name="category_name" value="<?php echo h($r['category_name']); ?>" aria-label="Category name" required>
          <button class="btn" type="submit">Rename</button>
        </form>
      </td>
      <td class="num"><?php echo (int)$r['racks']; ?></td>
      <td class="num"><?php echo (int)$r['pieces']; ?></td>
    </tr>
  <?php } ?>
  </tbody>
</table></div>
<?php page_end(); ?>
