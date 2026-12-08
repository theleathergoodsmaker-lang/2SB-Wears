<?php
declare(strict_types=1);
$active = 'pages';
$pageTitle = 'Website Pages';
$pageSub = 'Manage existing website pages and page SEO.';
require_once __DIR__ . '/_layout_top.php';
$rows = db_all('SELECT id,name,slug,title,meta_description,index_status,updated_at FROM pages ORDER BY id ASC');
?>
<div class="panel">
  <div class="panel-head"><div><h2>Pages</h2><p>Core website pages. Edit content and SEO.</p></div><a class="btn btn-primary" href="<?= e(ADMIN_URL) ?>/page-edit/">+ Add Page</a></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Name</th><th>Slug</th><th>SEO Title</th><th>Meta Description</th><th>Index</th><th>Updated</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach($rows as $r): ?>
      <tr>
        <td><strong><?= e($r['name']) ?></strong></td>
        <td class="muted"><?= e($r['slug']) ?></td>
        <td><?= e($r['title']) ?></td>
        <td class="muted"><?= e(str_limit((string)$r['meta_description'], 70)) ?></td>
        <td><?= status_badge($r['index_status']==='index'?'active':'inactive') ?></td>
        <td class="muted"><?= e(date('M j, Y', strtotime($r['updated_at']))) ?></td>
        <td><a class="btn btn-outline btn-sm" href="<?= e(ADMIN_URL) ?>/page-edit/?id=<?= (int)$r['id'] ?>">Edit</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
