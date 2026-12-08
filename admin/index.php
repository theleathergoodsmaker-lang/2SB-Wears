<?php
declare(strict_types=1);
$active = 'dashboard';
$pageTitle = 'Dashboard';
$pageSub = 'Overview of your website content, inquiries and SEO status.';
require_once __DIR__ . '/_layout_top.php';

$counts = [
  'products' => (int)db_scalar('SELECT COUNT(*) FROM products'),
  'categories' => (int)db_scalar('SELECT COUNT(*) FROM categories'),
  'blogs' => (int)db_scalar('SELECT COUNT(*) FROM blogs'),
  'inquiries' => (int)db_scalar('SELECT COUNT(*) FROM inquiries'),
  'published_products' => (int)db_scalar("SELECT COUNT(*) FROM products WHERE status='published'"),
  'draft_products' => (int)db_scalar("SELECT COUNT(*) FROM products WHERE status='draft'"),
  'published_blogs' => (int)db_scalar("SELECT COUNT(*) FROM blogs WHERE status='published'"),
  'draft_blogs' => (int)db_scalar("SELECT COUNT(*) FROM blogs WHERE status='draft'"),
  'scheduled' => (int)db_scalar("SELECT COUNT(*) FROM products WHERE status='scheduled'") + (int)db_scalar("SELECT COUNT(*) FROM blogs WHERE status='scheduled'"),
  'new_inquiries' => (int)db_scalar("SELECT COUNT(*) FROM inquiries WHERE status='new'"),
];
$recent = db_all('SELECT * FROM activity_log ORDER BY id DESC LIMIT 8');
$recentInquiries = db_all('SELECT id,name,type,status,created_at FROM inquiries ORDER BY id DESC LIMIT 5');

$seoIssues = [];
$missingMeta = (int)db_scalar("SELECT COUNT(*) FROM products WHERE status='published' AND (meta_description IS NULL OR meta_description='')");
$missingMeta += (int)db_scalar("SELECT COUNT(*) FROM blogs WHERE status='published' AND (meta_description IS NULL OR meta_description='')");
$missingMeta += (int)db_scalar("SELECT COUNT(*) FROM categories WHERE (meta_description IS NULL OR meta_description='')");
$missingAlt = (int)db_scalar("SELECT COUNT(*) FROM product_images WHERE alt_text IS NULL OR alt_text=''");
$noindexCount = (int)db_scalar("SELECT COUNT(*) FROM products WHERE index_status='noindex'") + (int)db_scalar("SELECT COUNT(*) FROM blogs WHERE index_status='noindex'");
if ($missingMeta > 0) $seoIssues[] = $missingMeta . ' item(s) missing meta description';
if ($missingAlt > 0) $seoIssues[] = $missingAlt . ' product image(s) missing ALT text';
if ($noindexCount > 0) $seoIssues[] = $noindexCount . ' content item(s) set to noindex';
if (!$seoIssues) $seoIssues[] = 'No major SEO warnings detected.';
?>
<div class="grid-cards">
  <div class="card card-pad"><div class="stat-label">Products</div><div class="stat-value"><?= $counts['products'] ?></div><div class="stat-meta"><?= $counts['published_products'] ?> published, <?= $counts['draft_products'] ?> draft</div></div>
  <div class="card card-pad"><div class="stat-label">Categories</div><div class="stat-value"><?= $counts['categories'] ?></div><div class="stat-meta">Active product categories</div></div>
  <div class="card card-pad"><div class="stat-label">Blog Posts</div><div class="stat-value"><?= $counts['blogs'] ?></div><div class="stat-meta"><?= $counts['published_blogs'] ?> published, <?= $counts['draft_blogs'] ?> draft</div></div>
  <div class="card card-pad"><div class="stat-label">Inquiries</div><div class="stat-value"><?= $counts['inquiries'] ?></div><div class="stat-meta"><?= $counts['new_inquiries'] ?> new / awaiting review</div></div>
</div>

<div class="split">
  <div>
    <div class="panel">
      <div class="panel-head">
        <div><h2>Quick Actions</h2><p>Create and manage website content.</p></div>
      </div>
      <div class="panel-body">
        <div class="actions">
          <a class="btn btn-primary" href="<?= e(ADMIN_URL) ?>/product-edit/">+ Add Product</a>
          <a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/category-edit/">+ Add Category</a>
          <a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/blog-edit/">+ Add Blog Post</a>
          <a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/page-edit/?slug=home">Edit Home SEO</a>
          <a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/settings/">Site Settings</a>
        </div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <div><h2>Recent Activity</h2><p>Latest admin actions.</p></div>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>When</th><th>Action</th><th>Entity</th><th>Summary</th></tr></thead>
          <tbody>
          <?php if (!$recent): ?>
            <tr><td colspan="4" class="muted">No activity yet.</td></tr>
          <?php else: foreach ($recent as $r): ?>
            <tr>
              <td><?= e(date('M j, Y H:i', strtotime($r['created_at']))) ?></td>
              <td><?= e($r['action']) ?></td>
              <td><?= e($r['entity_type']) ?><?= $r['entity_id'] ? ' #'.e($r['entity_id']) : '' ?></td>
              <td><?= e($r['summary']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div>
    <div class="panel">
      <div class="panel-head"><div><h2>SEO Status</h2><p>Quick health overview.</p></div></div>
      <div class="panel-body">
        <ul class="seo-list" style="margin-top:0;">
          <?php foreach ($seoIssues as $issue): ?><li><?= e($issue) ?></li><?php endforeach; ?>
        </ul>
        <div class="mt-16">
          <div class="muted" style="font-size:12px;margin-bottom:6px;">Scheduled content: <strong><?= $counts['scheduled'] ?></strong></div>
          <a class="btn btn-outline btn-sm" href="<?= e(ADMIN_URL) ?>/seo/">Open SEO tools</a>
        </div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><div><h2>Recent Inquiries</h2><p>Latest B2B leads.</p></div></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Name</th><th>Type</th><th>Status</th></tr></thead>
          <tbody>
          <?php if (!$recentInquiries): ?>
            <tr><td colspan="3" class="muted">No inquiries yet.</td></tr>
          <?php else: foreach ($recentInquiries as $iq): ?>
            <tr>
              <td><a href="<?= e(ADMIN_URL) ?>/inquiry-view/?id=<?= (int)$iq['id'] ?>"><?= e($iq['name']) ?></a></td>
              <td><?= e($iq['type']) ?></td>
              <td><?= status_badge($iq['status']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
