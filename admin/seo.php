<?php
declare(strict_types=1);
$active = 'seo';
$pageTitle = 'SEO Tools';
$pageSub = 'Audits, warnings and technical SEO utilities.';
require_once __DIR__ . '/_layout_top.php';

$missingMetaProducts = db_all("SELECT id,name,slug FROM products WHERE status='published' AND (meta_description IS NULL OR meta_description='') ORDER BY id DESC LIMIT 50");
$missingMetaBlogs = db_all("SELECT id,title,slug FROM blogs WHERE status='published' AND (meta_description IS NULL OR meta_description='') ORDER BY id DESC LIMIT 50");
$missingMetaCats = db_all("SELECT id,name,slug FROM categories WHERE meta_description IS NULL OR meta_description='' ORDER BY id DESC LIMIT 50");
$missingAlt = db_all("SELECT pi.id,pi.product_id,pi.image_path,p.name FROM product_images pi JOIN products p ON p.id=pi.product_id WHERE pi.alt_text IS NULL OR pi.alt_text='' ORDER BY pi.id DESC LIMIT 100");

$dupTitles = db_all("SELECT seo_title, COUNT(*) c FROM (SELECT seo_title FROM products WHERE seo_title<>'' UNION ALL SELECT seo_title FROM blogs WHERE seo_title<>'' UNION ALL SELECT seo_title FROM categories WHERE seo_title<>'' UNION ALL SELECT seo_title FROM pages WHERE seo_title<>'') t GROUP BY seo_title HAVING c>1 LIMIT 50");
$dupMeta = db_all("SELECT meta_description, COUNT(*) c FROM (SELECT meta_description FROM products WHERE meta_description<>'' UNION ALL SELECT meta_description FROM blogs WHERE meta_description<>'' UNION ALL SELECT meta_description FROM categories WHERE meta_description<>'' UNION ALL SELECT meta_description FROM pages WHERE meta_description<>'') t GROUP BY meta_description HAVING c>1 LIMIT 50");

// Broken internal link scan (basic): check product/blog content for local links
$broken = [];
$pagesToScan = db_all("SELECT 'product' AS type,id,slug,description AS content FROM products WHERE status='published'");
$pagesToScan = array_merge($pagesToScan, db_all("SELECT 'blog' AS type,id,slug,content FROM blogs WHERE status='published'"));
foreach ($pagesToScan as $p) {
    $content = (string)($p['content'] ?? '');
    if (!preg_match_all('/href=["\']([^"\']+)["\']/i', $content, $m)) continue;
    foreach ($m[1] as $href) {
        if (strpos($href, '#') === 0 || strpos($href, 'mailto:') === 0 || strpos($href, 'tel:') === 0) continue;
        if (preg_match('#^https?://#i', $href) && strpos($href, base_url()) !== 0) continue; // external
        $path = parse_url($href, PHP_URL_PATH);
        if (!$path || $path === '/') continue;
        $local = ROOT_PATH . $path;
        $local2 = ROOT_PATH . '/index.php'; // fallback
        $ok = file_exists($local) || is_dir($local);
        // also accept known dynamic routes
        if (!$ok && preg_match('#/(product|blog|category|page)\.php#', $path)) $ok = file_exists(ROOT_PATH . $path);
        if (!$ok) $broken[] = ['type'=>$p['type'],'id'=>$p['id'],'slug'=>$p['slug'],'url'=>$href];
        if (count($broken) >= 50) break 2;
    }
}

$totalIssues = count($missingMetaProducts)+count($missingMetaBlogs)+count($missingMetaCats)+count($missingAlt)+count($dupTitles)+count($dupMeta)+count($broken);
?>
<div class="grid-cards">
  <div class="card card-pad"><div class="stat-label">Missing Meta (Products)</div><div class="stat-value"><?= count($missingMetaProducts) ?></div></div>
  <div class="card card-pad"><div class="stat-label">Missing ALT Text</div><div class="stat-value"><?= count($missingAlt) ?></div></div>
  <div class="card card-pad"><div class="stat-label">Duplicate SEO Fields</div><div class="stat-value"><?= count($dupTitles)+count($dupMeta) ?></div></div>
  <div class="card card-pad"><div class="stat-label">Broken Internal Links</div><div class="stat-value"><?= count($broken) ?></div></div>
</div>

<div class="panel"><div class="panel-head"><div><h2>Technical SEO</h2><p>Generated files and controls.</p></div></div>
<div class="panel-body">
  <div class="actions">
    <a class="btn btn-outline" href="<?= e(base_url()) ?>/sitemap.xml" target="_blank">Open sitemap.xml</a>
    <a class="btn btn-outline" href="<?= e(base_url()) ?>/robots.txt" target="_blank">Open robots.txt</a>
    <a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/settings/">Edit robots.txt / defaults</a>
    <a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/redirects/">Manage redirects</a>
  </div>
  <p class="muted mt-16 mb-0" style="font-size:12px;">Sitemap and robots.txt are generated dynamically from CMS data. Canonical/OG/schema/index controls are available on each product, category, blog and page.</p>
</div></div>

<div class="split">
  <div>
    <div class="panel"><div class="panel-head"><div><h2>Missing Meta Descriptions</h2></div></div>
      <div class="panel-body" style="padding-top:12px;">
        <strong style="font-size:12px;">Products</strong>
        <ul class="seo-list"><?php if(!$missingMetaProducts): ?><li>None</li><?php endif; ?><?php foreach($missingMetaProducts as $r): ?><li><a href="<?= e(ADMIN_URL) ?>/product-edit/?id=<?= (int)$r['id'] ?>"><?= e($r['name']) ?></a></li><?php endforeach; ?></ul>
        <strong style="font-size:12px;display:block;margin-top:12px;">Blogs</strong>
        <ul class="seo-list"><?php if(!$missingMetaBlogs): ?><li>None</li><?php endif; ?><?php foreach($missingMetaBlogs as $r): ?><li><a href="<?= e(ADMIN_URL) ?>/blog-edit/?id=<?= (int)$r['id'] ?>"><?= e($r['title']) ?></a></li><?php endforeach; ?></ul>
        <strong style="font-size:12px;display:block;margin-top:12px;">Categories</strong>
        <ul class="seo-list"><?php if(!$missingMetaCats): ?><li>None</li><?php endif; ?><?php foreach($missingMetaCats as $r): ?><li><a href="<?= e(ADMIN_URL) ?>/category-edit/?id=<?= (int)$r['id'] ?>"><?= e($r['name']) ?></a></li><?php endforeach; ?></ul>
      </div>
    </div>
  </div>
  <div>
    <div class="panel"><div class="panel-head"><div><h2>Missing ALT Text</h2></div></div>
      <div class="panel-body" style="padding-top:12px;">
        <ul class="seo-list"><?php if(!$missingAlt): ?><li>None</li><?php endif; ?><?php foreach($missingAlt as $r): ?><li><a href="<?= e(ADMIN_URL) ?>/product-edit/?id=<?= (int)$r['product_id'] ?>"><?= e($r['name']) ?></a> — <span class="muted"><?= e(basename($r['image_path'])) ?></span></li><?php endforeach; ?></ul>
      </div>
    </div>
    <div class="panel"><div class="panel-head"><div><h2>Duplicates / Broken Links</h2></div></div>
      <div class="panel-body" style="padding-top:12px;">
        <strong style="font-size:12px;">Duplicate SEO titles</strong>
        <ul class="seo-list"><?php if(!$dupTitles): ?><li>None</li><?php endif; ?><?php foreach($dupTitles as $d): ?><li><?= e(str_limit((string)$d['seo_title'],70)) ?> (<?= (int)$d['c'] ?>)</li><?php endforeach; ?></ul>
        <strong style="font-size:12px;display:block;margin-top:12px;">Duplicate meta descriptions</strong>
        <ul class="seo-list"><?php if(!$dupMeta): ?><li>None</li><?php endif; ?><?php foreach($dupMeta as $d): ?><li><?= e(str_limit((string)$d['meta_description'],70)) ?> (<?= (int)$d['c'] ?>)</li><?php endforeach; ?></ul>
        <strong style="font-size:12px;display:block;margin-top:12px;">Broken internal links</strong>
        <ul class="seo-list"><?php if(!$broken): ?><li>None detected</li><?php endif; ?><?php foreach($broken as $b): ?><li><?= e($b['type']) ?> #<?= (int)$b['id'] ?> (<?= e($b['slug']) ?>) → <?= e($b['url']) ?></li><?php endforeach; ?></ul>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
