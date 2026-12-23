<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$slug = trim((string)($_GET['slug'] ?? ''));

/* Legacy DB pages that duplicate a dedicated static route: 301 to the canonical page. */
$staticRoutes = [
    'home' => '/',
    'categories' => '/categories/',
    'shop' => '/categories/',
    'about' => '/about/',
    'our-process' => '/our-process/',
    'manufacturing' => '/manufacturing/',
    'oem-private-label' => '/oem-private-label/',
    'bulk-orders' => '/bulk-orders/',
    'buyers-guide' => '/buyers-guide/',
    'partnerships' => '/partnerships/',
    'request-a-quote' => '/request-a-quote/',
    'contact' => '/contact/',
    'privacy-policy' => '/privacy-policy/',
    'terms-and-conditions' => '/terms-and-conditions/',
    'html-sitemap' => '/html-sitemap/',
    'blog' => '/blog/',
];
if ($slug !== '' && isset($staticRoutes[$slug])) {
    header('Location: ' . rtrim(base_url(), '/') . $staticRoutes[$slug], true, 301);
    exit;
}

$page = db_one('SELECT * FROM pages WHERE slug=? LIMIT 1', [$slug]);
if (!$page) { http_response_code(404); $pageTitle='Page not found'; $metaTitle='Not found – '.site_name(); $metaDesc=''; require __DIR__.'/includes/site_top.php'; echo '<div class="page-hero"><div class="container"><h1>Page not found</h1></div></div>'; require __DIR__.'/includes/site_bottom.php'; exit; }
function img_src(string $path): string { if($path==='') return ''; if(preg_match('#^https?://#i',$path)) return $path; if(strpos($path,'images/')===0) return base_url().'/'.ltrim($path,'/'); return uploads_url($path); }
$pageTitle = $page['title'];
$metaTitle = seo_title($page['seo_title'], $page['title'].' – '.site_name());
$metaDesc = meta_desc($page['meta_description'], $page['content']);
$canonical = $page['canonical_url'] ?: (base_url().'/page/'.rawurlencode($page['slug']).'/');
$ogImage = !empty($page['og_image']) ? img_src($page['og_image']) : (!empty($page['featured_image']) ? img_src($page['featured_image']) : base_url().'/images/hero.jpg');
$robotsMeta = ($page['index_status']==='noindex'?'noindex,nofollow':'index,follow');
$activeNav = $page['slug'];
$schema = null;
if (!empty($page['schema_json'])) $schema = json_decode((string)$page['schema_json'], true);
$breadcrumb = ['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>base_url().'/'],['@type'=>'ListItem','position'=>2,'name'=>$page['title'],'item'=>$canonical]]];
$extraHead = '<script type="application/ld+json">'.json_encode($breadcrumb, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>';
if ($schema) $extraHead .= '<script type="application/ld+json">'.json_encode($schema, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>';
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container">
  <div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / <?= e($page['title']) ?></div>
  <div class="eyebrow"><?= e(site_name()) ?></div>
  <h1><?= e($page['title']) ?></h1>
</div></section>
<section class="page-wrap"><div class="container" style="max-width:980px;">
  <article class="prose">
    <?php if(!empty($page['featured_image'])): ?><img src="<?= e(img_src($page['featured_image'])) ?>" alt="<?= e($page['title']) ?>" style="width:100%;max-height:460px;object-fit:cover;border-radius:12px;margin-bottom:18px;"><?php endif; ?>
    <?= $page['content'] ?: '<p>Content coming soon.</p>' ?>
  </article>
</div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
