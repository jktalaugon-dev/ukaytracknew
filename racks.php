<?php
require __DIR__ . '/includes/bootstrap.php';
require_login(array('admin'));
$pdo = db();
$q = trim(isset($_GET['q']) ? $_GET['q'] : '');
$cat = (int)(isset($_GET['category']) ? $_GET['category'] : 0);
$status = isset($_GET['status']) ? $_GET['status'] : 'active';
if (!in_array($status, array('active', 'soldout', 'archived', 'all'), true)) {
    $status = 'active';
}
$page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
$per = 50;

$where = array();
$args = array();
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(r.rack_code LIKE ? OR r.rack_name LIKE ?)';
    $args[] = $like;
    $args[] = $like;
}
if ($cat > 0) {
    $where[] = 'r.category_id = ?';
    $args[] = $cat;
}
if ($status === 'active') {
    $where[] = "r.status = 'active' AND r.quantity > 0";
} elseif ($status === 'soldout') {
    $where[] = "r.status = 'active' AND r.quantity = 0";
} elseif ($status === 'archived') {
    $where[] = "r.status = 'archived'";
}
$w = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$st = $pdo->prepare("SELECT COUNT(*) FROM racks r $w");
$st->execute($args);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$off = ($page - 1) * $per;

$st = $pdo->prepare("SELECT r.*, c.category_name FROM racks r JOIN categories c ON c.category_id = r.category_id
                     $w ORDER BY r.rack_code ASC LIMIT $per OFFSET $off");
$st->execute($args);
$rows = $st->fetchAll();
$cats = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetchAll();

function qs($over) {
    $base = array('q' => isset($_GET['q']) ? $_GET['q'] : '', 'category' => isset($_GET['category']) ? $_GET['category'] : '',
                  'status' => isset($_GET['status']) ? $_GET['status'] : '', 'page' => 1);
    return '?' . http_build_query(array_merge($base, $over));
}
page_start('Racks', 'racks.php');
?>
<div class="head">
  <h1>Racks</h1>
  <p><a href="categories.php">Categories</a> <a class="btn primary" href="rack_form.php">Add rack</a></p>
</div>
<form method="get" class="filters">
  <label>Search <input name="q" value="<?php echo h($q); ?>" placeholder="Rack code or name" data-lookup="rack" data-pick="go"></label>
  <label>Category
    <select name="category">
      <option value="0">All</option>
      <?php foreach ($cats as $c) { ?>
        <option value="<?php echo (int)$c['category_id']; ?>"<?php echo $cat === (int)$c['category_id'] ? ' selected' : ''; ?>><?php echo h($c['category_name']); ?></option>
      <?php } ?>
    </select>
  </label>
  <label>Show
    <select name="status">
      <?php foreach (array('active' => 'In stock', 'soldout' => 'Sold out', 'archived' => 'Archived', 'all' => 'All') as $k => $l) { ?>
        <option value="<?php echo h($k); ?>"<?php echo $status === $k ? ' selected' : ''; ?>><?php echo h($l); ?></option>
      <?php } ?>
    </select>
  </label>
  <button class="btn" type="submit">Filter</button>
</form>

<?php if (!$rows) { ?>
  <p class="muted"><?php echo ($total === 0 && $q === '' && $cat === 0 && $status === 'active') ? 'No racks yet. Add your first rack to start.' : 'No racks match. Try a different search or filter.'; ?></p>
<?php } else { ?>
<p class="muted"><?php echo $total; ?> rack<?php echo $total === 1 ? '' : 's'; ?></p>
<div class="scroll"><table>
  <thead><tr><th>Rack</th><th>Name</th><th>Category</th><th class="num">Price per piece</th><th class="num">Pieces left</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r) {
      $state = $r['status'] === 'archived' ? 'Archived' : ((int)$r['quantity'] === 0 ? 'Sold out' : 'In stock'); ?>
    <tr>
      <td><?php echo h($r['rack_code']); ?></td>
      <td><?php echo h($r['rack_name']); ?></td>
      <td><?php echo h($r['category_name']); ?></td>
      <td class="num"><?php echo h(peso(cents_of($r['price_per_piece']))); ?></td>
      <td class="num"><?php echo (int)$r['quantity']; ?></td>
      <td class="<?php echo $state === 'In stock' ? '' : 'muted'; ?>"><?php echo h($state); ?></td>
      <td><a href="rack_form.php?id=<?php echo (int)$r['rack_id']; ?>">Edit</a></td>
    </tr>
  <?php } ?>
  </tbody>
</table></div>
<?php if ($pages > 1) { ?>
<p class="pager">
  <?php if ($page > 1) { echo '<a href="' . h(qs(array('page' => $page - 1))) . '">Previous</a> '; } ?>
  Page <?php echo $page; ?> of <?php echo $pages; ?>
  <?php if ($page < $pages) { echo ' <a href="' . h(qs(array('page' => $page + 1))) . '">Next</a>'; } ?>
</p>
<?php } } ?>
<?php page_end(); ?>
