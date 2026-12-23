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
$totalProducts = $countFor($catId);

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
$robotsMeta = ($cat['index_status']==='noindex') ? 'noindex,nofollow' : ($totalProducts === 0 ? 'noindex,follow' : 'index,follow');
$activeNav = '';
$crumbItems = [['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>base_url().'/']];
$pos = 2;
foreach ($crumbs as $c) {
    $crumbItems[] = ['@type'=>'ListItem','position'=>$pos++,'name'=>$c['name'],'item'=>category_url((string)$c['slug'])];
}

/* ---------- internal linking + manufacturer SEO blocks ---------- */
$parentId = (int)($cat['parent_id'] ?? 0);
$siblings = $parentId ? db_all("SELECT name, slug FROM categories WHERE parent_id=? AND id<>? AND status='active' ORDER BY sort_order ASC, name ASC LIMIT 12", [$parentId, $catId]) : [];
$parentCat = $parentId ? db_one("SELECT name, slug FROM categories WHERE id=? LIMIT 1", [$parentId]) : null;

$catName = $cat['name'];
$catFaqs = [
    ['q' => 'Do you manufacture ' . $catName . ' for OEM and private label brands?',
     'a' => 'Yes. 2SB Wears is a B2B motorcycle gear manufacturer producing ' . $catName . ' for brands, wholesalers, distributors and retailers. Custom logos, woven labels, materials, sizing and retail packaging are all available under OEM and private label programs.'],
    ['q' => 'What is the minimum order quantity (MOQ) for ' . $catName . '?',
     'a' => 'MOQ depends on the product, materials and level of customization. Most programs start from 50 pairs or pieces. Share your target quantity with our team and we will confirm the exact minimum for your specification.'],
    ['q' => 'Can I customize materials, colors and branding?',
     'a' => 'Yes. Materials, colors, protection level, size range, logos and packaging can all be specified by your brand. We confirm each option during sampling before bulk production.'],
    ['q' => 'How do I request a quote or sample?',
     'a' => 'Send your requirements through the quote form on this page or our contact page, including quantity, sizes, branding and delivery country. Our team replies with MOQ, lead time and sampling options.'],
];
$faqSchema = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => []];
foreach ($catFaqs as $f) {
    $faqSchema['mainEntity'][] = ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]];
}

$extraHead = '<script type="application/ld+json">'.json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$crumbItems], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>';
$extraHead .= '<script type="application/ld+json">'.json_encode($faqSchema, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>';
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
    <div class="grid-products subcat-grid" style="margin-bottom:38px;">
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
    <?php $rowMode = !empty($children); ?>
    <?php if ($rowMode): ?>
    <div class="product-row-wrap">
      <button type="button" class="row-nav prev" aria-label="Scroll products left" data-row-prev>
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
      </button>
      <div class="grid-products product-grid product-row" id="category-product-row" data-row-loop>
    <?php else: ?>
    <div class="grid-products product-grid">
    <?php endif; ?>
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
    <?php if ($rowMode): ?>
      </div>
      <button type="button" class="row-nav next" aria-label="Scroll products right" data-row-next>
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg>
      </button>
    </div>
    <?php else: ?>
    </div>
    <?php endif; ?>
  <?php else: ?>
    <div class="prose"><p>No products in this category yet. <a href="<?= e(base_url()) ?>/contact/">Contact us</a> for custom manufacturing.</p></div>
  <?php endif; ?>

  <section class="pd-band" style="margin-top:34px;">
    <h2>Custom <?= e($catName) ?> Manufacturing</h2>
    <p>2SB Wears manufactures <?= e(strtolower($catName)) ?> for brands, importers and distributors worldwide. We work from your tech pack or develop the product with you — materials, protection level, sizing, logos and retail packaging are all produced to your specification under OEM and private label programs.</p>
    <p class="muted" style="color:#b9c0ab;">Manufacturer based in Sialkot, Pakistan · Worldwide B2B supply · MOQ-based production · No retail pricing published.</p>
    <div class="pd-service-links">
      <a href="<?= e(base_url()) ?>/oem-private-label/">OEM &amp; Private Label <span aria-hidden="true">→</span></a>
      <a href="<?= e(base_url()) ?>/our-process/">Manufacturing Process <span aria-hidden="true">→</span></a>
      <a href="<?= e(base_url()) ?>/bulk-orders/">Bulk &amp; Wholesale Orders <span aria-hidden="true">→</span></a>
      <a href="<?= e(base_url()) ?>/request-a-quote/">Request a Quote <span aria-hidden="true">→</span></a>
    </div>
  </section>

  <section class="pd-block" style="margin-top:30px;">
    <h2 class="cat-block-title" style="margin-top:0;"><?= e($catName) ?> — Manufacturer FAQs</h2>
    <div class="pd-faq">
      <?php foreach ($catFaqs as $f): ?>
        <details class="pd-faq-item">
          <summary><?= e($f['q']) ?></summary>
          <p><?= e($f['a']) ?></p>
        </details>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if ($siblings || $parentCat): ?>
  <section class="pd-siblings">
    <h2>Explore More <?= e($parentCat['name'] ?? 'Related') ?> Categories</h2>
    <ul>
      <?php if ($parentCat): ?><li><a href="<?= e(category_url((string)$parentCat['slug'])) ?>">All <?= e($parentCat['name']) ?></a></li><?php endif; ?>
      <?php foreach ($siblings as $s): ?>
        <li><a href="<?= e(category_url((string)$s['slug'])) ?>"><?= e($s['name']) ?></a></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>
</div></section>
<script>
(function(){
  var row = document.getElementById('category-product-row');
  if (!row) return;
  var prev = document.querySelector('[data-row-prev]');
  var next = document.querySelector('[data-row-next]');
  var wrap = row.closest('.product-row-wrap');
  function step(){
    var card = row.querySelector('.p-card');
    if (!card) return 300;
    var gap = parseFloat(getComputedStyle(row).columnGap || '22') || 22;
    return card.getBoundingClientRect().width + gap;
  }
  function overflow(){ return row.scrollWidth > row.clientWidth + 4; }
  function update(){ if (wrap) wrap.classList.toggle('is-static', !overflow()); }
  function jump(x){
    row.style.scrollBehavior = 'auto';
    row.scrollLeft = x;
    requestAnimationFrame(function(){ row.style.scrollBehavior = ''; });
  }
  function goNext(){
    if (!overflow()) return;
    var end = row.scrollWidth - row.clientWidth;
    if (row.scrollLeft >= end - 2) { jump(0); return; }
    row.scrollTo({ left: Math.min(row.scrollLeft + step() * 2, end), behavior: 'smooth' });
  }
  function goPrev(){
    if (!overflow()) return;
    if (row.scrollLeft <= 2) { jump(row.scrollWidth - row.clientWidth); return; }
    row.scrollTo({ left: Math.max(row.scrollLeft - step() * 2, 0), behavior: 'smooth' });
  }
  if (prev) prev.addEventListener('click', goPrev);
  if (next) next.addEventListener('click', goNext);
  row.addEventListener('wheel', function(e){
    if (!overflow()) return;
    if (Math.abs(e.deltaY) <= Math.abs(e.deltaX)) return;
    e.preventDefault();
    var end = row.scrollWidth - row.clientWidth;
    if (e.deltaY > 0 && row.scrollLeft >= end - 1) row.scrollLeft = 0;
    else if (e.deltaY < 0 && row.scrollLeft <= 1) row.scrollLeft = end;
    row.scrollLeft += e.deltaY;
  }, { passive: false });
  window.addEventListener('resize', update);
  update();
})();
</script>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
