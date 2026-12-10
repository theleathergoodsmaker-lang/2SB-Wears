<?php
declare(strict_types=1);
$active = 'categories';
$pageTitle = 'Categories';
$pageSub = 'Manage product categories, hierarchy and category SEO.';
require_once __DIR__ . '/_layout_top.php';

if (is_post() && ($_POST['action'] ?? '') === 'delete') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);
    $row = db_one('SELECT name FROM categories WHERE id=?', [$id]);
    if ($row) {
        db_exec('DELETE FROM categories WHERE id=?', [$id]);
        log_activity('delete','category',$id,'Deleted category: '.$row['name']);
        flash('success','Category deleted.');
    }
    redirect(ADMIN_URL . '/categories/');
}

$q = trim((string)($_GET['q'] ?? ''));
$params = [];
$where = '';
if ($q !== '') { $where = 'WHERE c.name LIKE ? OR c.slug LIKE ?'; $params[] = "%$q%"; $params[] = "%$q%"; }
$rows = db_all("SELECT c.*, p.name AS parent_name,
  (SELECT COUNT(*) FROM products pr WHERE pr.category_id=c.id) AS product_count,
  (SELECT COUNT(*) FROM categories sc WHERE sc.parent_id=c.id) AS sub_count
  FROM categories c LEFT JOIN categories p ON p.id=c.parent_id
  $where ORDER BY c.sort_order ASC, c.name ASC", $params);

// Show main categories first, each followed by its subcategories.
$byParent = [];
foreach ($rows as $r) { $byParent[(int)($r['parent_id'] ?? 0)][] = $r; }
$ordered = [];
$walk = function (int $pid, int $depth) use (&$walk, &$ordered, $byParent) {
    foreach ($byParent[$pid] ?? [] as $r) { $r['_depth'] = $depth; $ordered[] = $r; $walk((int)$r['id'], $depth + 1); }
};
$walk(0, 0);
$seen = [];
foreach ($ordered as $r) { $seen[(int)$r['id']] = true; }
foreach ($rows as $r) { if (!isset($seen[(int)$r['id']])) { $r['_depth'] = 0; $ordered[] = $r; } }
$rows = $ordered;
?>
<div class="panel">
  <div class="panel-head">
    <div><h2>All Categories</h2><p><?= count($rows) ?> categories</p></div>
    <a class="btn btn-primary" href="<?= e(ADMIN_URL) ?>/category-edit/">+ Add Category</a>
  </div>
  <div class="panel-body" style="padding-bottom:0;">
    <form class="filters" method="get">
      <input type="text" name="q" placeholder="Search categories..." value="<?= e($q) ?>">
      <button class="btn btn-outline" type="submit">Search</button>
      <?php if ($q!==''): ?><a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/categories/">Clear</a><?php endif; ?>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Image</th><th>Name</th><th>Slug</th><th>Parent</th><th>Products</th><th>Index</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="8" class="muted">No categories found.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php if (!empty($r['image'])): ?><img class="thumb" src="<?= e(uploads_url($r['image'])) ?>" alt=""><?php else: ?><span class="muted">—</span><?php endif; ?></td>
          <td><strong><?= $r['_depth'] ? '&#8627; ' : '' ?><?= e($r['name']) ?></strong><?php if ((int)$r['_depth'] === 0): ?><span class="badge badge-green" style="margin-left:8px;">Main</span><?php else: ?><span class="badge badge-gray" style="margin-left:8px;">Sub</span><?php endif; ?><?php if ((int)$r['sub_count'] > 0): ?><div class="muted" style="font-size:11px;"><?= (int)$r['sub_count'] ?> subcategor<?= ((int)$r['sub_count'] === 1 ? 'y' : 'ies') ?></div><?php endif; ?></td>
          <td class="muted"><?= e($r['slug']) ?></td>
          <td><?= e($r['parent_name'] ?: '—') ?></td>
          <td><?= (int)$r['product_count'] ?></td>
          <td><?= status_badge($r['index_status'] === 'index' ? 'active' : 'inactive') ?></td>
          <td><?= status_badge($r['status']) ?></td>
          <td>
            <div class="actions">
              <a class="btn btn-outline btn-sm" href="<?= e(ADMIN_URL) ?>/category-edit/?id=<?= (int)$r['id'] ?>">Edit</a>
              <form method="post" onsubmit="return confirm('Delete this category?');" style="display:inline">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
