<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_admin();
header('Content-Type: application/json; charset=utf-8');
$rows = db_all("SELECT id, original_name, filename, path, mime, size, width, height, alt_text FROM media ORDER BY id DESC LIMIT 300");
$out = [];
foreach ($rows as $r) {
    $out[] = [
        'id' => (int)$r['id'],
        'name' => (string)$r['original_name'],
        'path' => (string)$r['path'],
        'url' => uploads_url((string)$r['path']),
        'alt' => (string)($r['alt_text'] ?? ''),
        'mime' => (string)($r['mime'] ?? ''),
    ];
}
echo json_encode(['ok'=>true,'items'=>$out]);
