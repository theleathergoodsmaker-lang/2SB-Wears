<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: application/xml; charset=UTF-8');
$base = base_url();
$urls = [];
$urls[] = ['loc'=>$base.'/', 'changefreq'=>'weekly', 'priority'=>'1.0'];

try {
    $cats = db_all("SELECT slug, updated_at FROM categories WHERE status='active' AND index_status='index' ORDER BY id DESC");
    foreach ($cats as $c) $urls[] = ['loc'=>$base.'/category.php?slug='.rawurlencode($c['slug']), 'lastmod'=>substr((string)$c['updated_at'],0,10), 'changefreq'=>'weekly', 'priority'=>'0.8'];
    $products = db_all("SELECT slug, updated_at FROM products WHERE status='published' AND index_status='index' ORDER BY id DESC");
    foreach ($products as $p) $urls[] = ['loc'=>$base.'/product.php?slug='.rawurlencode($p['slug']), 'lastmod'=>substr((string)$p['updated_at'],0,10), 'changefreq'=>'weekly', 'priority'=>'0.8'];
    $blogs = db_all("SELECT slug, updated_at FROM blogs WHERE status='published' AND index_status='index' ORDER BY id DESC");
    foreach ($blogs as $b) $urls[] = ['loc'=>$base.'/blog-post.php?slug='.rawurlencode($b['slug']), 'lastmod'=>substr((string)$b['updated_at'],0,10), 'changefreq'=>'weekly', 'priority'=>'0.7'];
    $pages = db_all("SELECT slug, updated_at FROM pages WHERE index_status='index' ORDER BY id DESC");
    foreach ($pages as $pg) {
        if ($pg['slug'] === 'home') continue;
        $loc = ($pg['slug'] === 'contact') ? $base.'/contact.php' : $base.'/page.php?slug='.rawurlencode($pg['slug']);
        $urls[] = ['loc'=>$loc, 'lastmod'=>substr((string)$pg['updated_at'],0,10), 'changefreq'=>'monthly', 'priority'=>'0.6'];
    }
    $blogIndex = db_one("SELECT 1 FROM blogs WHERE status='published' LIMIT 1");
    if ($blogIndex) $urls[] = ['loc'=>$base.'/blog.php', 'changefreq'=>'weekly', 'priority'=>'0.6'];
    // key public pages
    foreach (['/shop.php','/about.php','/our-process.php','/manufacturing.php','/oem-private-label.php','/bulk-orders.php','/partnerships.php','/request-a-quote.php','/contact.php','/privacy-policy.php','/terms-and-conditions.php','/html-sitemap.php'] as $p) {
      $urls[] = ['loc'=>$base.$p, 'changefreq'=>'monthly', 'priority'=>($p==='/shop.php'? '0.9':'0.7')];
    }
} catch (Throwable $e) { /* fallback home only */ }

echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1) . "</loc>\n";
    if (!empty($u['lastmod'])) echo '    <lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1) . "</lastmod>\n";
    if (!empty($u['changefreq'])) echo '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
    if (!empty($u['priority'])) echo '    <priority>' . $u['priority'] . "</priority>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";
