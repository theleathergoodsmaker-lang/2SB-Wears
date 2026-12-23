<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'HTML Sitemap';
$metaTitle = 'HTML Sitemap – 2SB Wears';
$metaDesc = 'Browse all public pages, product categories, products and blog posts on 2SB Wears.';
$canonical = base_url().'/html-sitemap/';
$base = rtrim(base_url(), '/');

$catCounts = [];
foreach (db_all("SELECT category_id, COUNT(*) AS c FROM products WHERE status='published' GROUP BY category_id") as $r) {
    $catCounts[(int)$r['category_id']] = (int)$r['c'];
}
$cats = [];
foreach (db_all("SELECT id, name, slug FROM categories WHERE status='active' ORDER BY sort_order ASC, name ASC") as $c) {
    $total = 0;
    foreach (category_descendant_ids((int)$c['id']) as $cid) $total += $catCounts[$cid] ?? 0;
    if ($total > 0) $cats[] = $c + ['total' => $total];
}
$products = db_all("SELECT name, slug FROM products WHERE status='published' ORDER BY name ASC");
$posts = db_all("SELECT title, slug FROM blogs WHERE status='published' ORDER BY COALESCE(publish_at, created_at) DESC, id DESC");
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container"><div class="breadcrumb"><a href="<?= e($base) ?>/">Home</a> / HTML Sitemap</div><h1>HTML Sitemap</h1><p>All public pages on 2SB Wears.</p></div></section>
<section class="page-wrap"><div class="container" style="max-width:980px;"><div class="prose">
<h2>Main Pages</h2>
<ul>
  <li><a href="<?= e($base) ?>/">Home</a></li>
  <li><a href="<?= e($base) ?>/categories/">Shop All Products</a></li>
  <li><a href="<?= e($base) ?>/about/">About Us</a></li>
  <li><a href="<?= e($base) ?>/our-process/">Our Process</a></li>
  <li><a href="<?= e($base) ?>/manufacturing/">Manufacturing</a></li>
  <li><a href="<?= e($base) ?>/oem-private-label/">OEM / Private Label</a></li>
  <li><a href="<?= e($base) ?>/bulk-orders/">Bulk Orders</a></li>
  <li><a href="<?= e($base) ?>/buyers-guide/">Buyers Guide</a></li>
  <li><a href="<?= e($base) ?>/partnerships/">Partnerships</a></li>
  <li><a href="<?= e($base) ?>/request-a-quote/">Request a Quote</a></li>
  <li><a href="<?= e($base) ?>/contact/">Contact</a></li>
  <li><a href="<?= e($base) ?>/blog/">Blog</a></li>
  <li><a href="<?= e($base) ?>/privacy-policy/">Privacy Policy</a></li>
  <li><a href="<?= e($base) ?>/terms-and-conditions/">Terms &amp; Conditions</a></li>
</ul>
<h2>Product Categories</h2>
<?php if ($cats): ?><ul><?php foreach ($cats as $c): ?><li><a href="<?= e($base) ?>/category/<?= e(rawurlencode((string)$c['slug'])) ?>/"><?= e($c['name']) ?></a> (<?= (int)$c['total'] ?> product<?= (int)$c['total'] === 1 ? '' : 's' ?>)</li><?php endforeach; ?></ul><?php else: ?><p>Categories are being updated.</p><?php endif; ?>
<h2>Products</h2>
<?php if ($products): ?><ul><?php foreach ($products as $p): ?><li><a href="<?= e($base) ?>/product/<?= e(rawurlencode((string)$p['slug'])) ?>/"><?= e($p['name']) ?></a></li><?php endforeach; ?></ul><?php else: ?><p>No products published yet.</p><?php endif; ?>
<h2>Blog Posts</h2>
<?php if (!$posts): ?><p>No blog posts published yet.</p><?php else: ?><ul><?php foreach ($posts as $p): ?><li><a href="<?= e($base) ?>/blog/<?= e(rawurlencode((string)$p['slug'])) ?>/"><?= e($p['title']) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
</div></div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
