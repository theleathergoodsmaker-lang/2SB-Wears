<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'HTML Sitemap';
$metaTitle = 'HTML Sitemap – 2SB Wears';
$metaDesc = 'Browse all public pages, categories and blog posts on 2SB Wears.';
$canonical = base_url().'/html-sitemap/';
$cats = db_all("SELECT name,slug FROM categories WHERE status='active' ORDER BY sort_order ASC, name ASC");
$pages = db_all("SELECT name,slug FROM pages WHERE index_status='index' ORDER BY name ASC");
$posts = db_all("SELECT title,slug FROM blogs WHERE status='published' ORDER BY id DESC");
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container"><div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / HTML Sitemap</div><h1>HTML Sitemap</h1><p>All public pages on 2SB Wears.</p></div></section>
<section class="page-wrap"><div class="container" style="max-width:980px;"><div class="prose">
<h2>Main Pages</h2>
<ul>
  <li><a href="<?= e(base_url()) ?>/">Home</a></li>
  <li><a href="shop/">Shop</a></li>
  <li><a href="about/">About Us</a></li>
  <li><a href="our-process/">Our Process</a></li>
  <li><a href="manufacturing/">Manufacturing</a></li>
  <li><a href="oem-private-label/">OEM / Private Label</a></li>
  <li><a href="bulk-orders/">Bulk Orders</a></li>
  <li><a href="buyers-guide/">Buyers Guide</a></li>
  <li><a href="partnerships/">Partnerships</a></li>
  <li><a href="request-a-quote/">Request a Quote</a></li>
  <li><a href="contact/">Contact</a></li>
  <li><a href="blog/">Blog</a></li>
  <li><a href="privacy-policy/">Privacy Policy</a></li>
  <li><a href="terms-and-conditions/">Terms &amp; Conditions</a></li>
</ul>
<h2>Product Categories</h2>
<ul><?php foreach($cats as $c): ?><li><a href="category/<?= e($c['slug']) ?>/"><?= e($c['name']) ?></a></li><?php endforeach; ?></ul>
<h2>Blog Posts</h2>
<ul><?php if(!$posts): ?><li>No posts published yet.</li><?php endif; ?><?php foreach($posts as $p): ?><li><a href="blog-post.php?slug=<?= e($p['slug']) ?>"><?= e($p['title']) ?></a></li><?php endforeach; ?></ul>
</div></div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
