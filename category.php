<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$slug = trim((string)($_GET['slug'] ?? ''));
$cat = db_one("SELECT * FROM categories WHERE slug=? AND status='active' LIMIT 1", [$slug]);
if (!$cat) { http_response_code(404); $pageTitle='Category not found'; $metaTitle='Category not found – '.site_name(); $metaDesc=''; require __DIR__.'/includes/site_top.php'; echo '<div class="page-hero"><div class="container"><h1>Category not found</h1></div></div>'; require __DIR__.'/includes/site_bottom.php'; exit; }

$catId = (int)$cat['id'];

// Subcategories of this category (nested categories supported).
$children = db_all("SELECT * FROM categories WHERE parent_id=? AND status='active' ORDER BY sort_order ASC, name ASC", [$catId]);

// Published product counts per category, so a main category can show totals for its subcategories too.
$counts = [];
foreach (db_all("SELECT category_id, COUNT(*) AS c FROM products WHERE status='published' GROUP BY category_id") as $r) {
    $counts[(int)$r['category_id']] = (int)$r['c'];
}
$countFor = function (int $id) use ($counts): int {
    $total = 0;
    foreach (category_descendant_ids($id) as $cid) { $total += $counts[$cid] ?? 0; }
    return $total;
};

// Products listed directly in this category or anywhere below it.
$ids = category_descendant_ids($catId);
$in = implode(',', array_map('intval', $ids));
$products = db_all("SELECT p.*, c.name AS category_name, (SELECT image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS thumb, (SELECT alt_text FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS thumb_alt FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.category_id IN ($in) AND p.status='published' ORDER BY p.is_featured DESC, p.sort_order ASC, p.id DESC", []);

function img_src(string $path): string { if($path==='') return ''; if(preg_match('#^https?://#i',$path)) return $path; if(file_exists(UPLOAD_PATH.'/'.ltrim($path,'/'))) return uploads_url($path); if(file_exists(ROOT_PATH.'/'.ltrim($path,'/'))) return base_url().'/'.ltrim($path,'/'); return uploads_url($path); }

$crumbs = category_ancestors($catId);
$pageTitle = $cat['name'];
$metaTitle = seo_title($cat['seo_title'], $cat['name'].' – '.site_name());
$metaDesc = meta_desc($cat['meta_description'], $cat['description'] ?: $cat['name']);
$canonical = $cat['canonical_url'] ?: category_url((string)$cat['slug']);
$ogImage = !empty($cat['og_image']) ? img_src($cat['og_image']) : (!empty($cat['image']) ? img_src($cat['image']) : base_url().'/images/hero.jpg');
$robotsMeta = ($cat['index_status']==='noindex'?'noindex,nofollow':'index,follow');
$activeNav = '';
$crumbItems = [['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>base_url().'/']];
$pos = 2;
foreach ($crumbs as $c) {
    $crumbItems[] = ['@type'=>'ListItem','position'=>$pos++,'name'=>$c['name'],'item'=>category_url((string)$c['slug'])];
}
$extraHead = '<script type="application/ld+json">'.json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$crumbItems], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>';
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container">
  <div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a><?php foreach ($crumbs as $c): ?> / <?php if ((int)$c['id'] === $catId): ?><?= e($c['name']) ?><?php else: ?><a href="<?= e(category_url((string)$c['slug'])) ?>"><?= e($c['name']) ?></a><?php endif; ?><?php endforeach; ?></div>
  <div class="eyebrow"><?= $children ? 'Main Category' : 'Category' ?></div>
  <h1><?= e($cat['name']) ?></h1>
  <?php if (!empty($cat['description'])): ?><p><?= e($cat['description']) ?></p><?php endif; ?>
</div></section>
<section class="page-wrap"><div class="container">

  <?php if ($children): ?>
    <h2 class="cat-block-title">Subcategories</h2>
    <div class="grid-products" style="margin-bottom:38px;">
      <?php foreach ($children as $sc): $img = img_src((string)($sc['image'] ?? '')); $n = $countFor((int)$sc['id']); ?>
      <a class="p-card" href="<?= e(category_url((string)$sc['slug'])) ?>">
        <?php if ($img): ?><img src="<?= e($img) ?>" alt="<?= e($sc['name']) ?>" loading="lazy"><?php endif; ?>
        <div class="p-card-body">
          <h3><?= e($sc['name']) ?></h3>
          <p><?= e(str_limit((string)($sc['description'] ?? ''), 90) ?: $n.' product'.($n === 1 ? '' : 's')) ?></p>
          <div class="p-meta"><span class="p-tag"><?= $n ?> product<?= $n === 1 ? '' : 's' ?></span></div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <h2 class="cat-block-title">Products</h2>
  <?php if ($products): ?>
    <div class="grid-products">
      <?php foreach ($products as $p): $img = img_src((string)($p['thumb'] ?? '')); ?>
      <a class="p-card" href="<?= e(base_url()) ?>/product/<?= e(rawurlencode((string)$p['slug'])) ?>/">
        <?php if ($img): ?><img src="<?= e($img) ?>" alt="<?= e($p['thumb_alt'] ?: $p['name']) ?>" loading="lazy"><?php endif; ?>
        <div class="p-card-body">
          <?php if (!empty($p['category_name']) && $children): ?><div class="p-meta" style="margin-top:0;margin-bottom:8px;"><span class="p-tag"><?= e($p['category_name']) ?></span></div><?php endif; ?>
          <h3><?= e($p['name']) ?></h3>
          <p><?= e(str_limit((string)($p['short_description'] ?: $p['description']), 110)) ?></p>
          <div class="p-meta"><?php if($p['moq']): ?><span class="p-tag">MOQ: <?= e($p['moq']) ?></span><?php endif; ?><?php if($p['oem_private_label']): ?><span class="p-tag">OEM/Private Label</span><?php endif; ?></div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="prose"><p>No products in this category yet. <a href="<?= e(base_url()) ?>/contact/">Contact us</a> for custom manufacturing.</p></div>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
