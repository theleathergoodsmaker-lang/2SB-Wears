<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Shop';
$metaTitle = seo_title((string)db_scalar("SELECT seo_title FROM pages WHERE slug='shop' LIMIT 1"), 'Shop Motorcycle Gear – '.site_name());
$metaDesc = meta_desc((string)db_scalar("SELECT meta_description FROM pages WHERE slug='shop' LIMIT 1"), 'Browse B2B motorcycle gear categories from '.site_name().'. OEM/private label and bulk manufacturing.');
$canonical = base_url().'/categories/';
$activeNav = 'shop';
function img_src(string $path): string { if($path==='') return ''; if(preg_match('#^https?://#i',$path)) return $path; if(file_exists(UPLOAD_PATH.'/'.ltrim($path,'/'))) return uploads_url($path); if(file_exists(ROOT_PATH.'/'.ltrim($path,'/'))) return base_url().'/'.ltrim($path,'/'); return uploads_url($path); }
$q = trim((string)($_GET['q'] ?? ''));
$searchMode = $q !== '';
$searchResults = $searchMode ? search_products($q, 0) : [];
$resultCount = count($searchResults);
$searchCats = $searchMode ? search_categories($q, 6) : [];
if ($searchMode) {
    $pageTitle = 'Search results';
    $metaTitle = 'Search: '.str_limit($q, 60).' – '.site_name();
    $metaDesc = 'Products matching "'.str_limit($q, 80).'" from '.site_name().'. OEM and private label manufacturing for brands, distributors and retailers.';
    $robotsMeta = 'noindex,follow';
}
$tree = category_tree();
$counts = [];
foreach (db_all("SELECT category_id, COUNT(*) AS c FROM products WHERE status='published' GROUP BY category_id") as $r) { $counts[(int)$r['category_id']] = (int)$r['c']; }
$countFor = function (int $id) use ($counts): int {
    $total = 0;
    foreach (category_descendant_ids($id) as $cid) { $total += $counts[$cid] ?? 0; }
    return $total;
};
$products = db_all("SELECT p.*, c.name AS category_name, c.slug AS category_slug, (SELECT image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS thumb, (SELECT alt_text FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS thumb_alt FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.status='published' ORDER BY p.is_featured DESC, p.sort_order ASC, p.id DESC LIMIT 24");
$extraHead = '<script type="application/ld+json">'.json_encode(['@context'=>'https://schema.org','@type'=>'CollectionPage','name'=>'Shop Motorcycle Gear','url'=>$canonical,'description'=>$metaDesc], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>';
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container">
  <?php if ($searchMode): ?>
  <div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / <a href="<?= e(base_url()) ?>/categories/">Shop</a> / Search</div>
  <div class="eyebrow">Search</div>
  <h1>Search results</h1>
  <p><?= $resultCount > 0 ? e((string)$resultCount).' product'.($resultCount === 1 ? '' : 's').' found for "'.e($q).'".' : 'No exact products found for "'.e($q).'". Browse related products and categories below.' ?></p>
  <?php else: ?>
  <div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / Shop</div>
  <div class="eyebrow">B2B Motorcycle Gear</div>
  <h1>Shop Motorcycle Gear</h1>
  <p>Browse 2SB Wears manufacturing categories. We support OEM/private label, custom branding, and bulk B2B orders. Request a quote for pricing and MOQ.</p>
  <?php endif; ?>
</div></section>
<section class="page-wrap"><div class="container">
  <?php if ($searchMode): ?>
  <?php if ($searchResults): ?>
  <h2 class="cat-block-title">Products matching "<?= e($q) ?>"</h2>
  <div class="grid-products product-grid">
    <?php foreach ($searchResults as $p): $img = img_src((string)($p['thumb'] ?? '')); ?>
    <a class="p-card" href="<?= e(product_url((string)$p['slug'])) ?>">
      <?php if($img): ?><img src="<?= e($img) ?>" alt="<?= e($p['thumb_alt'] ?: $p['name']) ?>" loading="lazy"><?php endif; ?>
      <div class="p-card-body">
        <div class="p-meta" style="margin-top:0;margin-bottom:10px;"><?php if($p['category_name']): ?><span class="p-tag"><?= e($p['category_name']) ?></span><?php endif; ?></div>
        <h3><?= e($p['name']) ?></h3>
        <p><?= e(str_limit((string)($p['short_description'] ?: $p['description']), 110)) ?></p>
        <div class="p-meta"><?php if($p['moq']): ?><span class="p-tag">MOQ: <?= e($p['moq']) ?></span><?php endif; ?></div>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <?php if ($searchCats): ?>
  <h2 class="cat-block-title">Matching categories</h2>
  <div class="search-cat-list" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:30px;">
    <?php foreach ($searchCats as $sc): ?>
    <a class="p-tag" style="font-size:12px;padding:10px 16px;background:#fff;border:1px solid #e2e8d8;color:#3f6f05;text-decoration:none;text-transform:none;letter-spacing:0;" href="<?= e(category_url((string)$sc['slug'])) ?>"><?= e((string)$sc['name']) ?> &rarr;</a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <h2 class="cat-block-title">You may also like</h2>
  <div class="grid-products product-grid">
    <?php foreach (array_slice($products, 0, 8) as $p): $img = img_src((string)($p['thumb'] ?? '')); ?>
    <a class="p-card" href="<?= e(product_url((string)$p['slug'])) ?>">
      <?php if($img): ?><img src="<?= e($img) ?>" alt="<?= e($p['thumb_alt'] ?: $p['name']) ?>" loading="lazy"><?php endif; ?>
      <div class="p-card-body">
        <div class="p-meta" style="margin-top:0;margin-bottom:10px;"><?php if($p['category_name']): ?><span class="p-tag"><?= e($p['category_name']) ?></span><?php endif; ?></div>
        <h3><?= e($p['name']) ?></h3>
        <p><?= e(str_limit((string)($p['short_description'] ?: $p['description']), 110)) ?></p>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php else: ?>
  <h2 class="cat-block-title">Categories</h2>
  <div class="cat-tree-grid" style="margin-bottom:34px;">
    <?php foreach($tree as $cat): $img = img_src((string)($cat['image'] ?? '')); $total = $countFor((int)$cat['id']); ?>
    <div class="cat-node">
      <a class="p-card" href="<?= e(category_url((string)$cat['slug'])) ?>">
        <?php if($img): ?><img src="<?= e($img) ?>" alt="<?= e($cat['name']) ?>" loading="lazy"><?php endif; ?>
        <div class="p-card-body">
          <h3><?= e($cat['name']) ?></h3>
          <p><?= e(str_limit((string)($cat['description'] ?? ''), 110) ?: $total.' product'.($total === 1 ? '' : 's')) ?></p>
        </div>
      </a>
      <?php if ($cat['children']): ?>
      <ul class="cat-children">
        <?php foreach ($cat['children'] as $sc): ?>
        <li><a href="<?= e(category_url((string)$sc['slug'])) ?>"><?= e($sc['name']) ?></a><span class="muted"><?= $countFor((int)$sc['id']) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>

  <h2 class="cat-block-title">Products</h2>
  <?php if($products): ?>
  <div class="grid-products product-grid">
    <?php foreach($products as $p): $img = img_src((string)($p['thumb'] ?? '')); ?>
    <a class="p-card" href="<?= e(base_url()) ?>/product/<?= e(rawurlencode((string)$p['slug'])) ?>/">
      <?php if($img): ?><img src="<?= e($img) ?>" alt="<?= e($p['thumb_alt'] ?: $p['name']) ?>" loading="lazy"><?php endif; ?>
      <div class="p-card-body">
        <div class="p-meta" style="margin-top:0;margin-bottom:10px;"><?php if($p['category_name']): ?><span class="p-tag"><?= e($p['category_name']) ?></span><?php endif; ?></div>
        <h3><?= e($p['name']) ?></h3>
        <p><?= e(str_limit((string)($p['short_description'] ?: $p['description']), 110)) ?></p>
        <div class="p-meta"><?php if($p['moq']): ?><span class="p-tag">MOQ: <?= e($p['moq']) ?></span><?php endif; ?></div>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php else: ?><div class="prose"><p>No published products yet. <a href="<?= e(base_url()) ?>/contact/">Contact us</a> for product catalog and custom manufacturing.</p></div><?php endif; ?>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
