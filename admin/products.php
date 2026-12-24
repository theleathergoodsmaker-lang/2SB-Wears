<?php
declare(strict_types=1);
$active = 'products';
$pageTitle = 'Products';
$pageSub = 'Manage B2B products, images, specs and SEO.';
require_once __DIR__ . '/_layout_top.php';

if (is_post() && ($_POST['action'] ?? '') === 'delete') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);
    $row = db_one('SELECT name FROM products WHERE id=?', [$id]);
    if ($row) {
        $imgs = db_all('SELECT image_path FROM product_images WHERE product_id=?', [$id]);
        foreach ($imgs as $im) { if (strpos($im['image_path'], 'images/') !== 0) delete_upload($im['image_path']); }
        db_exec('DELETE FROM product_images WHERE product_id=?', [$id]);
        db_exec('DELETE FROM product_related WHERE product_id=? OR related_product_id=?', [$id,$id]);
        db_exec('DELETE FROM products WHERE id=?', [$id]);
        log_activity('delete','product',$id,'Deleted product: '.$row['name']);
        flash('success','Product deleted.');
    }
    redirect(ADMIN_URL . '/products/');
}

$q = trim((string)($_GET['q'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$where = []; $params = [];
if ($q !== '') { $where[] = '(p.name LIKE ? OR p.slug LIKE ?)'; $params[]="%$q%"; $params[]="%$q%"; }
if (in_array($status, ['draft','published','scheduled'], true)) { $where[]='p.status=?'; $params[]=$status; }
$sqlWhere = $where ? ('WHERE '.implode(' AND ',$where)) : '';
$rows = db_all("SELECT p.*, c.name AS category_name,
  (SELECT image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS thumb
  FROM products p LEFT JOIN categories c ON c.id=p.category_id $sqlWhere ORDER BY p.updated_at DESC, p.id DESC", $params);
?>
<div class="panel">
  <div class="panel-head">
    <div><h2>All Products</h2><p><?= count($rows) ?> products</p></div>
    <a class="btn btn-primary" href="<?= e(ADMIN_URL) ?>/product-edit/">+ Add Product</a>
  </div>
  <div class="panel-body" style="padding-bottom:0;">
    <form class="filters" method="get">
      <input type="text" name="q" placeholder="Search products..." value="<?= e($q) ?>">
      <select name="status"><option value="">All statuses</option><?php foreach(['published','draft','scheduled'] as $s): ?><option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
      <button class="btn btn-outline" type="submit">Filter</button>
      <?php if ($q!==''||$status!==''): ?><a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/products/">Clear</a><?php endif; ?>
    </form>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>Image</th><th>Name</th><th>Category</th><th>MOQ</th><th>Price (Internal)</th><th>Status</th><th>SEO</th><th>Updated</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="9" class="muted">No products found.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r):
        $hasT = trim((string)$r['seo_title']) !== '';
        $hasM = trim((string)$r['meta_description']) !== '';
        $hasK = trim((string)($r['focus_keyword'] ?? '')) !== '';
        $hasF = trim((string)($r['faq_json'] ?? '')) !== '';
        $seoParts = (int)$hasT + (int)$hasM + (int)$hasK + (int)$hasF;
        $seoState = $seoParts === 4 ? 'good' : ($seoParts >= 2 ? 'partial' : 'missing');
      ?>
      <tr>
        <td><?php if (!empty($r['thumb'])): ?><img class="thumb" src="<?= e(uploads_url($r['thumb'])) ?>" alt=""><?php else: ?><span class="muted">—</span><?php endif; ?></td>
        <td><strong><?= e($r['name']) ?></strong><div class="muted" style="font-size:11px;"><?= e($r['slug']) ?></div></td>
        <td><?php $catPaths = $catPaths ?? category_flat_options(); ?><?= e($catPaths[(int)($r['category_id'] ?? 0)]['path'] ?? ($r['category_name'] ?: '-')) ?></td>
        <td><?= e($r['moq'] ?: '—') ?></td>
        <td><?php if (trim((string)($r['price'] ?? '')) !== ''): ?><span class="badge badge-gray" title="Internal only — hidden from website"><?= e((string)$r['price']) ?></span><?php else: ?><span class="muted">—</span><?php endif; ?></td>
        <td><?= status_badge($r['status']) ?></td>
        <td>
          <?php if ($seoState === 'good'): ?><span class="badge badge-green" title="Title, meta, focus keyword and FAQs set">Good</span>
          <?php elseif ($seoState === 'partial'): ?><span class="badge badge-amber" title="Some SEO fields missing">Partial</span>
          <?php else: ?><span class="badge badge-gray" title="SEO fields missing">Missing</span><?php endif; ?>
          <div class="muted" style="font-size:10.5px;margin-top:3px;">Title <?= mb_strlen(trim((string)$r['seo_title'])) ?>/65 · Meta <?= mb_strlen(trim((string)$r['meta_description'])) ?>/160</div>
        </td>
        <td class="muted"><?= e(date('M j, Y', strtotime($r['updated_at']))) ?></td>
        <td><div class="actions">
          <a class="btn btn-outline btn-sm" href="<?= e(ADMIN_URL) ?>/product-edit/?id=<?= (int)$r['id'] ?>">Edit</a>
          <form method="post" style="display:inline" onsubmit="return confirm('Delete this product?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
        </div></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
