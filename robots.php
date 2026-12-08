<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: text/plain; charset=UTF-8');
$content = (string)setting('robots_txt', "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /includes/\nSitemap: " . base_url() . "/sitemap.xml\n");
// ensure sitemap line points to current base if missing
if (stripos($content, 'Sitemap:') === false) {
    $content .= "\nSitemap: " . base_url() . "/sitemap.xml\n";
}
echo $content;
