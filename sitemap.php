<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: application/xml; charset=UTF-8');

$base = rtrim(base_url(), '/');
$urls = [];
$seen = [];

$toTs = static function ($value): int {
    if (!$value) return 0;
    if (is_numeric($value)) return (int)$value;
    $t = strtotime((string)$value);
    return $t ?: 0;
};

$add = static function (string $loc, array $opts = []) use (&$urls, &$seen, $toTs): void {
    $loc = trim($loc);
    if ($loc === '' || isset($seen[$loc])) return;
    $seen[$loc] = true;
    $u = ['loc' => $loc];
    $ts = $toTs($opts['lastmod'] ?? null);
    if ($ts > 0) $u['lastmod'] = date('Y-m-d', $ts);
    if (!empty($opts['changefreq'])) $u['changefreq'] = (string)$opts['changefreq'];
    if (!empty($opts['priority'])) $u['priority'] = (string)$opts['priority'];
    if (!empty($opts['images']) && is_array($opts['images'])) $u['images'] = $opts['images'];
    $urls[] = $u;
};

/* Static pages served by dedicated routes, with their source file for accurate lastmod. */
$staticPages = [
    '/categories/' => ['file' => 'shop.php', 'changefreq' => 'weekly', 'priority' => '0.9'],
    '/oem-private-label/' => ['file' => 'oem-private-label.php', 'changefreq' => 'monthly', 'priority' => '0.8'],
    '/request-a-quote/' => ['file' => 'request-a-quote.php', 'changefreq' => 'monthly', 'priority' => '0.8'],
    '/about/' => ['file' => 'about.php', 'changefreq' => 'monthly', 'priority' => '0.7'],
    '/our-process/' => ['file' => 'our-process.php', 'changefreq' => 'monthly', 'priority' => '0.7'],
    '/manufacturing/' => ['file' => 'manufacturing.php', 'changefreq' => 'monthly', 'priority' => '0.7'],
    '/bulk-orders/' => ['file' => 'bulk-orders.php', 'changefreq' => 'monthly', 'priority' => '0.7'],
    '/buyers-guide/' => ['file' => 'buyers-guide.php', 'changefreq' => 'monthly', 'priority' => '0.7'],
    '/partnerships/' => ['file' => 'partnerships.php', 'changefreq' => 'monthly', 'priority' => '0.6'],
    '/contact/' => ['file' => 'contact.php', 'changefreq' => 'monthly', 'priority' => '0.6'],
    '/privacy-policy/' => ['file' => 'privacy-policy.php', 'changefreq' => 'yearly', 'priority' => '0.3'],
    '/terms-and-conditions/' => ['file' => 'terms-and-conditions.php', 'changefreq' => 'yearly', 'priority' => '0.3'],
    '/html-sitemap/' => ['file' => 'html-sitemap.php', 'changefreq' => 'monthly', 'priority' => '0.3'],
];

/* DB page slugs that already have dedicated static routes (avoid duplicate URLs in the sitemap). */
$staticSlugs = ['home', 'categories', 'shop', 'about', 'our-process', 'manufacturing', 'oem-private-label', 'bulk-orders', 'buyers-guide', 'partnerships', 'request-a-quote', 'contact', 'privacy-policy', 'terms-and-conditions', 'html-sitemap', 'blog'];

/* Latest content update for the homepage lastmod. */
$latest = 0;
try {
    $maxValues = [
        db_scalar("SELECT MAX(updated_at) FROM products WHERE status='published' AND index_status='index'"),
        db_scalar("SELECT MAX(updated_at) FROM categories WHERE status='active' AND index_status='index'"),
        db_scalar("SELECT MAX(updated_at) FROM blogs WHERE status='published' AND index_status='index'"),
        db_scalar("SELECT MAX(updated_at) FROM pages WHERE index_status='index'"),
    ];
    foreach ($maxValues as $v) $latest = max($latest, $toTs($v));
} catch (Throwable $e) { /* keep going with static URLs */ }

$add($base . '/', ['lastmod' => $latest ?: null, 'changefreq' => 'weekly', 'priority' => '1.0']);

try {
    /* Categories: active, indexable and containing at least one published product (directly or in subcategories). */
    $catRows = db_all("SELECT id, slug, updated_at FROM categories WHERE status='active' AND index_status='index' ORDER BY sort_order ASC, name ASC");
    $catById = [];
    foreach (db_all("SELECT id, updated_at FROM categories") as $c) $catById[(int)$c['id']] = $c;

    $pubCountByCat = [];
    $pubLatestByCat = [];
    foreach (db_all("SELECT category_id, COUNT(*) AS c, MAX(updated_at) AS m FROM products WHERE status='published' GROUP BY category_id") as $r) {
        $pubCountByCat[(int)$r['category_id']] = (int)$r['c'];
        $pubLatestByCat[(int)$r['category_id']] = $toTs($r['m']);
    }

    foreach ($catRows as $c) {
        $ids = category_descendant_ids((int)$c['id']);
        $count = 0;
        $catLatest = $toTs($c['updated_at'] ?? null);
        foreach ($ids as $cid) {
            $count += $pubCountByCat[$cid] ?? 0;
            $catLatest = max($catLatest, $pubLatestByCat[$cid] ?? 0, $toTs($catById[$cid]['updated_at'] ?? null));
        }
        if ($count < 1) continue;
        $add($base . '/category/' . rawurlencode((string)$c['slug']) . '/', [
            'lastmod' => $catLatest ?: null,
            'changefreq' => 'weekly',
            'priority' => '0.8',
        ]);
    }

    /* Product images (used automatically once product images are uploaded). */
    $imagesByProduct = [];
    foreach (db_all("SELECT product_id, image_path, alt_text FROM product_images ORDER BY product_id ASC, is_primary DESC, sort_order ASC, id ASC") as $im) {
        $pid = (int)$im['product_id'];
        if (count($imagesByProduct[$pid] ?? []) >= 5) continue;
        $raw = trim((string)($im['image_path'] ?? ''));
        if ($raw === '') continue;
        if (preg_match('#^https?://#i', $raw)) {
            $loc = $raw;
        } elseif (strpos($raw, 'images/') === 0) {
            $loc = $base . '/' . ltrim($raw, '/');
        } else {
            $loc = $base . '/uploads/' . ltrim($raw, '/');
        }
        $alt = trim((string)($im['alt_text'] ?? ''));
        $imagesByProduct[$pid][] = ['loc' => $loc, 'title' => $alt];
    }

    /* Published, indexable products. */
    foreach (db_all("SELECT id, slug, updated_at FROM products WHERE status='published' AND index_status='index' ORDER BY is_featured DESC, sort_order ASC, id DESC") as $p) {
        $pid = (int)$p['id'];
        $add($base . '/product/' . rawurlencode((string)$p['slug']) . '/', [
            'lastmod' => $p['updated_at'] ?? null,
            'changefreq' => 'weekly',
            'priority' => '0.8',
            'images' => $imagesByProduct[$pid] ?? [],
        ]);
    }

    /* Published blog posts with clean URLs, plus the blog index when posts exist. */
    $blogs = db_all("SELECT slug, updated_at, publish_at FROM blogs WHERE status='published' AND index_status='index' ORDER BY publish_at DESC, id DESC");
    if ($blogs) {
        $blogLatest = 0;
        foreach ($blogs as $b) {
            $bLatest = $toTs($b['updated_at'] ?: $b['publish_at']);
            $blogLatest = max($blogLatest, $bLatest);
            $add($base . '/blog/' . rawurlencode((string)$b['slug']) . '/', [
                'lastmod' => $bLatest ?: null,
                'changefreq' => 'monthly',
                'priority' => '0.7',
            ]);
        }
        $add($base . '/blog/', ['lastmod' => $blogLatest ?: null, 'changefreq' => 'weekly', 'priority' => '0.6']);
    }

    /* Custom DB pages not already served by static routes, using clean /page/<slug>/ URLs. */
    foreach (db_all("SELECT slug, updated_at FROM pages WHERE index_status='index' ORDER BY id ASC") as $pg) {
        $slug = trim((string)($pg['slug'] ?? ''));
        if ($slug === '' || in_array($slug, $staticSlugs, true)) continue;
        $add($base . '/page/' . rawurlencode($slug) . '/', [
            'lastmod' => $pg['updated_at'] ?? null,
            'changefreq' => 'monthly',
            'priority' => '0.5',
        ]);
    }
} catch (Throwable $e) { /* static pages below still output */ }

foreach ($staticPages as $path => $meta) {
    $mtime = @filemtime(ROOT_PATH . '/' . $meta['file']);
    $add($base . $path, [
        'lastmod' => $mtime ?: null,
        'changefreq' => $meta['changefreq'],
        'priority' => $meta['priority'],
    ]);
}

echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
foreach ($urls as $u) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
    if (!empty($u['lastmod'])) echo '    <lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</lastmod>\n";
    if (!empty($u['changefreq'])) echo '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
    if (!empty($u['priority'])) echo '    <priority>' . $u['priority'] . "</priority>\n";
    if (!empty($u['images'])) {
        foreach ($u['images'] as $im) {
            echo "    <image:image>\n";
            echo '      <image:loc>' . htmlspecialchars($im['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</image:loc>\n";
            if (!empty($im['title'])) echo '      <image:title>' . htmlspecialchars($im['title'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</image:title>\n";
            echo "    </image:image>\n";
        }
    }
    echo "  </url>\n";
}
echo "</urlset>\n";
