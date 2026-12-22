<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

function suggest_img(string $path): string {
    if ($path === '') return '';
    if (preg_match('#^https?://#i', $path)) return $path;
    if (file_exists(UPLOAD_PATH . '/' . ltrim($path, '/'))) return uploads_url($path);
    if (file_exists(ROOT_PATH . '/' . ltrim($path, '/'))) return base_url() . '/' . ltrim($path, '/');
    return uploads_url($path);
}

function suggest_product(array $r): array {
    return [
        'name' => (string)$r['name'],
        'url' => product_url((string)$r['slug']),
        'category' => (string)($r['category_name'] ?? ''),
        'categoryUrl' => !empty($r['category_slug']) ? category_url((string)$r['category_slug']) : '',
        'img' => suggest_img((string)($r['thumb'] ?? '')),
        'alt' => (string)($r['thumb_alt'] ?: $r['name']),
        'moq' => (string)($r['moq'] ?? ''),
    ];
}

$q = trim((string)($_GET['q'] ?? ''));
$all = base_url() . '/categories/' . ($q !== '' ? '?q=' . rawurlencode($q) : '');

if ($q === '') {
    // Empty focus state: show popular products so the search box visibly works.
    $popular = [];
    foreach (search_popular_products(4) as $r) {
        $popular[] = suggest_product($r);
    }
    echo json_encode(['q' => '', 'items' => [], 'cats' => [], 'popular' => $popular, 'total' => 0, 'all' => $all], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (mb_strlen($q) < 2) {
    echo json_encode(['q' => $q, 'items' => [], 'cats' => [], 'popular' => [], 'total' => 0, 'all' => $all], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$results = search_products($q, 0);
$total = count($results);
$items = [];
foreach (array_slice($results, 0, 8) as $r) {
    $items[] = suggest_product($r);
}

$cats = [];
foreach (search_categories($q, 4) as $c) {
    $cats[] = [
        'name' => (string)$c['name'],
        'url' => category_url((string)$c['slug']),
        'count' => (int)$c['cnt'],
    ];
}

// When nothing matches, keep the dropdown useful with related products instead of a dead end.
$popular = [];
if ($total === 0) {
    foreach (search_popular_products(4) as $r) {
        $popular[] = suggest_product($r);
    }
}

echo json_encode([
    'q' => $q,
    'items' => $items,
    'cats' => $cats,
    'popular' => $popular,
    'total' => $total,
    'all' => $all,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
