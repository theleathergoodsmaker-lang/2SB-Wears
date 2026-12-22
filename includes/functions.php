<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

function e(mixed $v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function slugify(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'item-' . substr(sha1((string)microtime(true)), 0, 8);
}

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string {
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void {
    $ok = isset($_POST['_csrf'], $_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], (string)$_POST['_csrf']);
    if (!$ok) {
        http_response_code(419);
        exit('Invalid CSRF token.');
    }
}

function flash(string $type, string $msg): void {
    $_SESSION['_flash'][] = ['type' => $type, 'msg' => $msg];
}

function flashes(): array {
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($f) ? $f : [];
}

function old(string $key, mixed $default = ''): mixed {
    return $_POST[$key] ?? $default;
}

function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }

function now_iso(): string { return date('Y-m-d H:i:s'); }

function setting(string $key, mixed $default = null): mixed {
    static $cache = null;
    if ($cache === null) {
        try {
            $rows = db_all('SELECT `key`, `value` FROM settings');
            $cache = [];
            foreach ($rows as $r) $cache[$r['key']] = $r['value'];
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}

function set_setting(string $key, mixed $value): void {
    db_exec('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)', [$key, (string)$value]);
}

function site_name(): string { return (string)setting('site_name', APP_NAME); }

function base_url(): string { return rtrim((string)setting('site_url', BASE_URL), '/'); }

function page_url(string $path = ''): string {
    $base = base_url();
    $path = '/' . ltrim($path, '/');
    return $path === '/' ? $base . '/' : $base . $path;
}

function uploads_url(string $path = ''): string {
    if ($path === '' || $path === null) return '';
    if (preg_match('#^https?://#i', $path)) return $path;
    return rtrim((string)setting('site_url', BASE_URL), '/') . '/uploads/' . ltrim($path, '/');
}

function ensure_upload_dir(string $sub = ''): string {
    $dir = UPLOAD_PATH . ($sub ? '/' . trim($sub, '/\\') : '');
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    return $dir;
}

function safe_filename(string $name): string {
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $base = slugify(pathinfo($name, PATHINFO_FILENAME));
    if ($base === '') $base = 'file';
    return $base . '-' . substr(sha1($name . microtime(true)), 0, 8) . ($ext ? '.' . $ext : '');
}

function save_upload(string $field, string $subdir = 'images', string $prefix = ''): ?string {
    if (empty($_FILES[$field]['name'])) return null;
    $up = upload_image($_FILES[$field], $subdir);
    return $up ? (string)$up['path'] : null;
}

function upload_image(array $file, string $subdir = 'images', array $allowed = ['jpg','jpeg','png','webp','gif','avif']): ?array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed.');
    $tmp = $file['tmp_name'];
    $orig = (string)$file['name'];
    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) throw new RuntimeException('Invalid image type.');
    $info = @getimagesize($tmp);
    if ($info === false && $ext !== 'avif') throw new RuntimeException('Invalid image file.');
    if (($file['size'] ?? 0) > 6 * 1024 * 1024) throw new RuntimeException('Image too large (max 6MB).');
    $dir = ensure_upload_dir($subdir);
    $name = safe_filename($orig);
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($tmp, $dest)) throw new RuntimeException('Could not save upload.');
    $rel = trim($subdir, '/\\') . '/' . $name;
    $w = $info[0] ?? null; $h = $info[1] ?? null;
    try {
        db_insert('INSERT INTO media (filename, original_name, path, mime, size, width, height, created_at) VALUES (?,?,?,?,?,?,?,?)', [
            $name, $orig, $rel, (string)($info['mime'] ?? mime_content_type($dest) ?: 'application/octet-stream'), (int)$file['size'], $w, $h, now_iso()
        ]);
    } catch (Throwable $e) { /* media table may not exist during install */ }
    return ['path' => $rel, 'name' => $name, 'width' => $w, 'height' => $h];
}

function upload_video(array $file, string $subdir = 'videos', array $allowed = ['mp4','webm','ogv','ogg','mov']): ?array {
    $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) return null;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) throw new RuntimeException('Video is too large for the server limit (upload_max_filesize: ' . ini_get('upload_max_filesize') . ', post_max_size: ' . ini_get('post_max_size') . '). Please upload a smaller video.');
    if ($err !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed (error code ' . $err . ').');
    $orig = (string)$file['name'];
    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) throw new RuntimeException('Invalid video type. Allowed: ' . implode(', ', $allowed) . '.');
    if (($file['size'] ?? 0) > 100 * 1024 * 1024) throw new RuntimeException('Video too large (max 100MB).');
    $dir = ensure_upload_dir($subdir);
    $name = safe_filename($orig);
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) throw new RuntimeException('Could not save upload.');
    return ['path' => trim($subdir, '/\\') . '/' . $name, 'name' => $name, 'size' => (int)$file['size']];
}

function delete_upload(?string $rel): void {
    if (!$rel) return;
    $rel = str_replace(['..', '\\'], ['', '/'], $rel);
    $full = UPLOAD_PATH . '/' . ltrim($rel, '/');
    if (is_file($full)) @unlink($full);
}

function str_limit(string $s, int $n = 160): string {
    $s = trim(preg_replace('/\s+/', ' ', strip_tags($s)) ?? '');
    if (mb_strlen($s) <= $n) return $s;
    return rtrim(mb_substr($s, 0, $n - 1)) . '…';
}

function seo_title(?string $seo, ?string $fallback): string {
    $t = trim((string)$seo);
    return $t !== '' ? $t : trim((string)$fallback);
}

function meta_desc(?string $seo, ?string $fallback, int $n = 160): string {
    $d = trim((string)$seo);
    if ($d === '') $d = str_limit((string)$fallback, $n);
    return $d;
}

function boolish(mixed $v): int { return ($v === '1' || $v === 1 || $v === true || $v === 'on') ? 1 : 0; }

function current_url(): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    return $scheme . '://' . $host . $uri;
}

function log_activity(string $action, string $entityType, $entityId = null, string $summary = ''): void {
    try {
        $uid = $_SESSION['admin_id'] ?? null;
        db_insert('INSERT INTO activity_log (user_id, action, entity_type, entity_id, summary, created_at) VALUES (?,?,?,?,?,?)', [
            $uid, $action, $entityType, $entityId ? (string)$entityId : null, $summary, now_iso()
        ]);
    } catch (Throwable $e) { /* ignore */ }
}

function status_badge(string $status): string {
    $map = ['published'=>'green','draft'=>'gray','scheduled'=>'amber','new'=>'blue','in_progress'=>'amber','closed'=>'gray','active'=>'green','inactive'=>'gray'];
    $cls = $map[$status] ?? 'gray';
    return '<span class="badge badge-' . e($cls) . '">' . e(ucfirst(str_replace('_',' ',$status))) . '</span>';
}

/* ---------- category hierarchy ---------- */

/**
 * Full category tree (main categories with nested subcategories).
 * Returns active categories only by default.
 */
function category_tree(bool $activeOnly = true): array {
    try {
        $rows = db_all("SELECT id,parent_id,name,slug,description,image,sort_order,status FROM categories ORDER BY sort_order ASC, name ASC");
    } catch (Throwable $e) { return []; }
    if ($activeOnly) {
        $rows = array_values(array_filter($rows, fn($r) => ($r['status'] ?? '') === 'active'));
    }
    $byParent = [];
    foreach ($rows as $r) { $byParent[(int)($r['parent_id'] ?? 0)][] = $r; }
    $build = function (int $pid) use (&$build, $byParent): array {
        $out = [];
        foreach ($byParent[$pid] ?? [] as $r) {
            $r['children'] = $build((int)$r['id']);
            $out[] = $r;
        }
        return $out;
    };
    return $build(0);
}

/**
 * Flat list of every category keyed by id, with depth and full path.
 * Example: [12 => ['name'=>'Leather Jackets','depth'=>1,'path'=>'Motorcycle Jackets ? Leather Jackets']]
 */
function category_flat_options(): array {
    $tree = category_tree(false);
    $out = [];
    $walk = function (array $nodes, int $depth, string $prefix) use (&$walk, &$out) {
        foreach ($nodes as $n) {
            $path = $prefix === '' ? (string)$n['name'] : $prefix . ' ? ' . $n['name'];
            $out[(int)$n['id']] = [
                'name' => (string)$n['name'],
                'slug' => (string)$n['slug'],
                'depth' => $depth,
                'path' => $path,
                'parent_id' => (int)($n['parent_id'] ?? 0),
            ];
            $walk($n['children'], $depth + 1, $path);
        }
    };
    $walk($tree, 0, '');
    return $out;
}

/** All ids of a category and everything below it. */
function category_descendant_ids(int $id): array {
    try { $rows = db_all('SELECT id,parent_id FROM categories'); } catch (Throwable $e) { return [$id]; }
    $children = [];
    foreach ($rows as $r) { $children[(int)($r['parent_id'] ?? 0)][] = (int)$r['id']; }
    $ids = [$id];
    $stack = [$id];
    while ($stack) {
        $cur = array_pop($stack);
        foreach ($children[$cur] ?? [] as $c) {
            if (!in_array($c, $ids, true)) { $ids[] = $c; $stack[] = $c; }
        }
    }
    return $ids;
}

/** Ancestor chain for a category, root first, ending with the category itself. */
function category_ancestors(int $id): array {
    try { $rows = db_all('SELECT id,parent_id,name,slug FROM categories'); } catch (Throwable $e) { return []; }
    $byId = [];
    foreach ($rows as $r) { $byId[(int)$r['id']] = $r; }
    $chain = [];
    $cur = $id;
    $guard = 0;
    while ($cur && isset($byId[$cur]) && $guard++ < 20) {
        $chain[] = $byId[$cur];
        $cur = (int)($byId[$cur]['parent_id'] ?? 0);
    }
    return array_reverse($chain);
}

function category_url(string $slug): string {
    return base_url() . '/category/' . rawurlencode($slug) . '/';
}

function product_url(string $slug): string {
    return base_url() . '/product/' . rawurlencode($slug) . '/';
}

function get_menu_tree(): array {
    try {
        $rows = db_all("SELECT * FROM menu_items WHERE is_active=1 ORDER BY sort_order ASC, id ASC");
    } catch (Throwable $e) { return []; }
    $byId = [];
    foreach ($rows as $r) { $r['children'] = []; $byId[(int)$r['id']] = $r; }
    $roots = [];
    foreach ($byId as $id => $r) {
        $pid = (int)($r['parent_id'] ?? 0);
        if ($pid && isset($byId[$pid])) continue;
        $children = [];
        foreach ($byId as $c) { if ((int)($c['parent_id'] ?? 0) === $id) $children[] = $c; }
        $r['children'] = $children;

        // Auto-populate Categories dropdown from DB categories so admin changes reflect on frontend.
        $label = strtolower(trim((string)$r['label']));
        $url = strtolower(trim((string)$r['url']));
        if ($label === 'categories' || $label === 'shop' || strpos($url, 'shop/') !== false) {
            try {
                $cats = db_all("SELECT name, slug FROM categories WHERE status='active' AND parent_id IS NULL ORDER BY sort_order ASC, name ASC");
                if ($cats) {
                    $r['children'] = [];
                    foreach ($cats as $cat) {
                        $r['children'][] = [
                            'label' => $cat['name'],
                            'url' => '/category/' . rawurlencode((string)$cat['slug']) . '/',
                            'open_new_tab' => 0,
                            'children' => [],
                        ];
                    }
                }
            } catch (Throwable $e) { /* keep manual children */ }
        }

        $roots[] = $r;
    }
    return $roots;
}

function menu_url(string $url): string {
    $url = trim($url);
    if ($url === '') return base_url().'/';
    if (preg_match('#^https?://#i', $url)) return $url;
    return base_url() . '/' . ltrim($url, '/');
}


/* ---------- site search ---------- */
function search_normalize(string $s): string {
    $s = mb_strtolower(trim($s));
    $s = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $s) ?? '';
    $s = preg_replace('/\s+/u', ' ', $s) ?? '';
    return trim($s);
}

function search_products(string $q, int $limit = 0): array {
    $norm = search_normalize($q);
    if ($norm === '') return [];
    $tokens = array_values(array_filter(explode(' ', $norm), fn($t) => mb_strlen($t) >= 2));
    $rows = db_all("SELECT p.id, p.name, p.slug, p.category_id, p.short_description, p.description, p.focus_keyword, p.moq,
        c.name AS category_name, c.slug AS category_slug,
        (SELECT image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS thumb,
        (SELECT alt_text FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS thumb_alt
        FROM products p LEFT JOIN categories c ON c.id=p.category_id
        WHERE p.status='published'");
    $out = [];
    foreach ($rows as $r) {
        $name = mb_strtolower((string)$r['name']);
        $kw = mb_strtolower((string)$r['focus_keyword']);
        $cat = mb_strtolower((string)$r['category_name']);
        $desc = mb_strtolower(strip_tags((string)($r['short_description'] ?: $r['description'])));
        $words = preg_split('/\s+/', $name) ?: [];
        $score = 0.0;

        if ($name === $norm) $score += 120;
        if ($name !== '' && mb_strpos($name, $norm) !== false) $score += 60;
        if ($kw !== '' && mb_strpos($kw, $norm) !== false) $score += 46;
        if ($cat !== '' && mb_strpos($cat, $norm) !== false) $score += 30;
        if ($desc !== '' && mb_strpos($desc, $norm) !== false) $score += 16;

        foreach ($tokens as $t) {
            $tl = mb_strlen($t);
            if ($tl < 3) continue;
            if (mb_strpos($name, $t) !== false) $score += 20;
            if ($kw !== '' && mb_strpos($kw, $t) !== false) $score += 15;
            if ($cat !== '' && mb_strpos($cat, $t) !== false) $score += 9;
            if ($desc !== '' && mb_strpos($desc, $t) !== false) $score += 5;
            foreach ($words as $w) {
                if (mb_strlen($w) < 4) continue;
                $lev = levenshtein($t, $w);
                if ($lev === 0) continue;
                if ($lev <= 2) $score += 16 - ($lev * 4);
                elseif ($lev === 3 && $tl >= 6) $score += 2;
            }
            similar_text($t, $name, $pct);
            if ($pct >= 62) $score += ($pct - 55) * 0.7;
        }

        if ($score >= 8) {
            $r['score'] = round($score, 2);
            $out[] = $r;
        }
    }
    usort($out, function ($a, $b) {
        if ($b['score'] == $a['score']) return strcmp((string)$a['name'], (string)$b['name']);
        return $b['score'] <=> $a['score'];
    });
    return $limit > 0 ? array_slice($out, 0, $limit) : $out;
}
function search_categories(string $q, int $limit = 6): array {
    $norm = search_normalize($q);
    if ($norm === '') return [];
    $hyphen = str_replace(' ', '-', $norm);
    $tokens = array_values(array_filter(explode(' ', $norm), fn($t) => mb_strlen($t) >= 2));
    $rows = db_all("SELECT c.id, c.name, c.slug,
        (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.status='published') AS cnt
        FROM categories c");
    $out = [];
    foreach ($rows as $r) {
        $name = mb_strtolower((string)$r['name']);
        $slug = mb_strtolower((string)$r['slug']);
        $words = preg_split('/\s+/', $name) ?: [];
        $score = 0.0;
        if ($name === $norm) $score += 100;
        elseif (mb_strpos($name, $norm) !== false) $score += 60;
        if ($hyphen !== '' && mb_strpos($slug, $hyphen) !== false) $score += 50;
        foreach ($tokens as $t) {
            if (mb_strpos($name, $t) !== false) $score += 18;
            if (mb_strpos($slug, $t) !== false) $score += 12;
            foreach ($words as $w) {
                if (mb_strlen($w) < 4) continue;
                $lev = levenshtein($t, $w);
                if ($lev > 0 && $lev <= 2) $score += 14 - ($lev * 4);
            }
            similar_text($t, $name, $pct);
            if ($pct >= 62) $score += ($pct - 55) * 0.6;
        }
        if ($score >= 18) {
            $r['score'] = round($score, 2);
            $r['cnt'] = (int)$r['cnt'];
            $out[] = $r;
        }
    }
    usort($out, function ($a, $b) {
        if ($b['score'] == $a['score']) return $b['cnt'] <=> $a['cnt'];
        return $b['score'] <=> $a['score'];
    });
    return $limit > 0 ? array_slice($out, 0, $limit) : $out;
}

function search_popular_products(int $limit = 4): array {
    return db_all("SELECT p.id, p.name, p.slug, p.moq, p.category_id,
        c.name AS category_name, c.slug AS category_slug,
        (SELECT image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS thumb,
        (SELECT alt_text FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS thumb_alt
        FROM products p LEFT JOIN categories c ON c.id=p.category_id
        WHERE p.status='published'
        ORDER BY p.is_featured DESC, p.sort_order ASC, p.id DESC
        LIMIT " . max(1, $limit));
}