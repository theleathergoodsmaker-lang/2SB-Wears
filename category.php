<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$slug = trim((string)($_GET['slug'] ?? ''));
$cat = db_one("SELECT * FROM categories WHERE slug=? AND status='active' LIMIT 1", [$slug]);
if (!$cat) { http_response_code(404); $pageTitle='Category not found'; $metaTitle='Category not found – '.site_name(); $metaDesc=''; require __DIR__.'/includes/site_top.php'; echo '<div class="page-hero"><div class="container"><h1>Category not found</h1></div></div>'; require __DIR__.'/includes/site_bottom.php'; exit; }
$products = db_all("SELECT p.*, (SELECT image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS thumb, (SELECT alt_text FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS thumb_alt FROM products p WHERE p.category_id=? AND p.status='published' ORDER BY p.sort_order ASC, p.id DESC", [(int)$cat['id']]);
function img_src(string $path): string { if($path==='') return ''; if(preg_match('#^https?://#i',$path)) return $path; if(strpos($path,'images/')===0) return base_url().'/'.ltrim($path,'/'); return uploads_url($path); }
$pageTitle = $cat['name'];
$metaTitle = seo_title($cat['seo_title'], $cat['name'].' – '.site_name());
$metaDesc = meta_desc($cat['meta_description'], $cat['description'] ?: $cat['name']);
$canonical = $cat['canonical_url'] ?: (base_url().'/category.php?slug='.rawurlencode($cat['slug']));
$ogImage = !empty($cat['og_image']) ? img_src($cat['og_image']) : (!empty($cat['image']) ? img_src($cat['image']) : base_url().'/images/hero.jpg');
$robotsMeta = ($cat['index_status']==='noindex'?'noindex,nofollow':'index,follow');
$activeNav = '';
$extraHead = '<script type="application/ld+json">'.json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>base_url().'/'],['@type'=>'ListItem','position'=>2,'name'=>$cat['name'],'item'=>$canonical]]], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>';
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container">
  <div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / <?= e($cat['name']) ?></div>
  <div class="eyebrow">Category</div>
  <h1><?= e($cat['name']) ?></h1>
  <?php if (!empty($cat['description'])): ?><p><?= e($cat['description']) ?></p><?php endif; ?>
</div></section>
<section class="page-wrap"><div class="container">
  <?php if ($products): ?>
    <div class="grid-products">
      <?php foreach ($products as $p): $img = img_src((string)($p['thumb'] ?? '')); ?>
      <a class="p-card" href="product.php?slug=<?= e($p['slug']) ?>">
        <?php if ($img): ?><img src="<?= e($img) ?>" alt="<?= e($p['thumb_alt'] ?: $p['name']) ?>" loading="lazy"><?php endif; ?>
        <div class="p-card-body">
          <h3><?= e($p['name']) ?></h3>
          <p><?= e(str_limit((string)($p['short_description'] ?: $p['description']), 110)) ?></p>
          <div class="p-meta"><?php if($p['moq']): ?><span class="p-tag">MOQ: <?= e($p['moq']) ?></span><?php endif; ?><?php if($p['oem_private_label']): ?><span class="p-tag">OEM/Private Label</span><?php endif; ?></div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="prose"><p>No products in this category yet. <a href="contact.php">Contact us</a> for custom manufacturing.</p></div>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
