<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: text/markdown; charset=UTF-8');

$base = rtrim(base_url(), '/');
$site = site_name();
$txt = static function (string $s, int $max = 0): string {
    $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = trim(preg_replace('/\s+/u', ' ', $s) ?? '');
    if ($max > 0 && mb_strlen($s) > $max) $s = rtrim(mb_substr($s, 0, $max - 1)) . '…';
    return str_replace(['[', ']'], ['(', ')'], $s);
};

$email = trim((string)setting('contact_email', ''));
$phone = trim((string)setting('contact_phone', ''));
$whatsapp = trim((string)setting('whatsapp', ''));
$address = trim((string)setting('contact_address', ''));
$tagline = trim((string)setting('site_tagline', ''));

$categories = [];
$productsByCat = [];
$posts = [];
$latest = 0;
$toTs = static function ($v): int {
    if (!$v) return 0;
    $t = strtotime((string)$v);
    return $t ?: 0;
};
try {
    foreach (db_all("SELECT id,parent_id,name,slug,description,updated_at FROM categories WHERE status='active' ORDER BY sort_order ASC, name ASC") as $c) {
        $c['id'] = (int)$c['id'];
        $c['parent_id'] = (int)($c['parent_id'] ?? 0);
        $categories[$c['id']] = $c;
        $latest = max($latest, $toTs($c['updated_at'] ?? null));
    }
    foreach (db_all("SELECT id,name,slug,category_id,short_description,description,meta_description,updated_at FROM products WHERE status='published' ORDER BY is_featured DESC, sort_order ASC, id DESC") as $p) {
        $cid = (int)($p['category_id'] ?? 0);
        $productsByCat[$cid][] = $p;
        $latest = max($latest, $toTs($p['updated_at'] ?? null));
    }
    foreach (db_all("SELECT title,slug,excerpt,updated_at,publish_at FROM blogs WHERE status='published' ORDER BY COALESCE(publish_at, created_at) DESC, id DESC") as $b) {
        $posts[] = $b;
        $latest = max($latest, $toTs($b['updated_at'] ?: ($b['publish_at'] ?? null)));
    }
} catch (Throwable $e) {
    /* keep the static guide output even if the database is unavailable */
}

$children = [];
foreach ($categories as $id => $c) $children[$c['parent_id']][] = $id;
$countWithDesc = static function (int $id) use (&$countWithDesc, $children, $productsByCat): int {
    $n = count($productsByCat[$id] ?? []);
    foreach ($children[$id] ?? [] as $cid) $n += $countWithDesc($cid);
    return $n;
};

$out = [];
$out[] = '# ' . $site;
$out[] = '';
$out[] = '> ' . $site . ' is a B2B manufacturer and exporter of motorcycle leather gear and professional work gloves — gloves, jackets, suits, pants and boots — produced for brands, distributors, wholesalers and retailers worldwide under OEM and private-label programs.';
$out[] = '';
if ($tagline !== '') {
    $out[] = $tagline;
    $out[] = '';
}
$out[] = '## Business Overview';
$out[] = '';
$out[] = '- **Business model:** B2B wholesale manufacturing, OEM and private label only (no retail prices, no online checkout, no cart)';
$out[] = '- **Product range:** motorcycle gloves, leather jackets, riding suits, pants, boots, plus classic, winter, tactical, sports and professional work gloves';
$out[] = '- **Minimum order:** typically from 100 pairs or pieces per style; confirmed per specification in the quotation';
$out[] = '- **Customization:** OEM / private label, custom logos, materials, colors, sizes, packaging and labeling';
$out[] = '- **Location:** ' . ($address !== '' ? $address : 'Sialkot, Pakistan');
$out[] = '- **Website:** ' . $base . '/';
if ($email !== '') $out[] = '- **Email:** ' . $email;
if ($phone !== '') $out[] = '- **Phone:** ' . $phone;
if ($whatsapp !== '') $out[] = '- **WhatsApp:** ' . $whatsapp;
if ($latest > 0) $out[] = '- **Last updated:** ' . date('Y-m-d', $latest);
$out[] = '';

$out[] = '## Main Pages';
$out[] = '';
$mainPages = [
    ['Home', '/', 'Company overview, product categories and OEM/private-label manufacturing capabilities.'],
    ['Shop All Products', '/categories/', 'Full catalogue of motorcycle gear and work gloves available for wholesale and OEM production.'],
    ['OEM & Private Label', '/oem-private-label/', 'Custom manufacturing with your branding, materials, colors, packaging and labels.'],
    ['Our Process', '/our-process/', 'How orders move from inquiry and sampling to production, quality control and delivery.'],
    ['Manufacturing', '/manufacturing/', 'Materials, production capabilities and quality standards used across our product lines.'],
    ['Buyers Guide', '/buyers-guide/', 'B2B sourcing guide covering specifications, materials, MOQ, sampling, customization and ordering.'],
    ['Bulk Orders', '/bulk-orders/', 'Wholesale and bulk order guidance for distributors, retailers and brands.'],
    ['Partnerships', '/partnerships/', 'Long-term OEM and private-label manufacturing partnerships.'],
    ['Request a Quote', '/request-a-quote/', 'Send product specifications to receive a manufacturing quotation.'],
    ['About 2SB Wears', '/about/', 'Company background, experience and manufacturing approach.'],
    ['Blog', '/blog/', 'Guides and insights on motorcycle gear and glove manufacturing.'],
    ['Contact', '/contact/', 'Contact details and inquiry form for B2B buyers.'],
];
foreach ($mainPages as [$label, $path, $desc]) {
    $out[] = '- [' . $label . '](' . $base . $path . '): ' . $desc;
}
$out[] = '';

if ($categories) {
    $out[] = '## Product Categories and Products';
    $out[] = '';
    $renderCat = static function (int $id, int $depth) use (&$renderCat, &$out, $categories, $children, $productsByCat, $countWithDesc, $txt, $base): void {
        $cat = $categories[$id] ?? null;
        if (!$cat) return;
        $total = $countWithDesc($id);
        if ($total < 1) return;
        $heading = str_repeat('#', min(6, $depth));
        $line = $heading . ' [' . $txt($cat['name']) . '](' . $base . '/category/' . rawurlencode((string)$cat['slug']) . '/)';
        $desc = trim((string)($cat['description'] ?? ''));
        if ($desc !== '') $line .= ' — ' . $txt($desc, 180) . ' (' . $total . ' product' . ($total === 1 ? '' : 's') . ')';
        else $line .= ' (' . $total . ' product' . ($total === 1 ? '' : 's') . ')';
        $out[] = $line;
        $out[] = '';
        foreach ($productsByCat[$id] ?? [] as $p) {
            $short = trim((string)($p['short_description'] ?? ''));
            if ($short === '') $short = trim((string)($p['meta_description'] ?? ''));
            if ($short === '') $short = (string)($p['description'] ?? '');
            $out[] = '- [' . $txt($p['name']) . '](' . $base . '/product/' . rawurlencode((string)$p['slug']) . '/)' . ($short !== '' ? ': ' . $txt($short, 170) : '');
        }
        if ($productsByCat[$id] ?? null) $out[] = '';
        foreach ($children[$id] ?? [] as $cid) {
            $renderCat($cid, $depth + 1);
        }
    };
    foreach ($children[0] ?? [] as $rootId) {
        $renderCat($rootId, 3);
    }
    /* Products attached to a category that is not in the active tree (safety net). */
    $known = [];
    foreach ($categories as $id => $c) $known[$id] = true;
    $orphans = [];
    foreach ($productsByCat as $cid => $items) if (!isset($known[$cid])) foreach ($items as $p) $orphans[] = $p;
    if ($orphans) {
        $out[] = '### Other Products';
        $out[] = '';
        foreach ($orphans as $p) $out[] = '- [' . $txt($p['name']) . '](' . $base . '/product/' . rawurlencode((string)$p['slug']) . '/)';
        $out[] = '';
    }
}

if ($posts) {
    $out[] = '## Blog Posts';
    $out[] = '';
    foreach ($posts as $b) {
        $ex = trim((string)($b['excerpt'] ?? ''));
        $out[] = '- [' . $txt($b['title']) . '](' . $base . '/blog/' . rawurlencode((string)$b['slug']) . '/)' . ($ex !== '' ? ': ' . $txt($ex, 160) : '');
    }
    $out[] = '';
}

$out[] = '## Optional';
$out[] = '';
$out[] = '- [Privacy Policy](' . $base . '/privacy-policy/)';
$out[] = '- [Terms & Conditions](' . $base . '/terms-and-conditions/)';
$out[] = '- [HTML Sitemap](' . $base . '/html-sitemap/)';
$out[] = '- [XML Sitemap](' . $base . '/sitemap.xml)';
$out[] = '';
$out[] = '## Usage Notes';
$out[] = '';
$out[] = '- Product pages list specifications, materials, customization options, MOQ and FAQs. Product photos are provided on request until published in the catalogue.';
$out[] = '- Prices are quoted per order based on materials, customization, quantity and destination; there is no retail pricing on the website.';
$out[] = '- For quotations and OEM/private-label inquiries, use ' . $base . '/request-a-quote/ or email ' . ($email !== '' ? $email : 'the contact address on the website') . '.';
$out[] = '';

echo implode("\n", $out);
