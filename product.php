<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$slug = trim((string)($_GET['slug'] ?? ''));
$p = db_one("SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.slug=? LIMIT 1", [$slug]);
if (!$p || ($p['status'] !== 'published' && $p['status'] !== 'scheduled')) { http_response_code(404); $pageTitle='Product not found'; $metaTitle='Product not found – '.site_name(); $metaDesc=''; require __DIR__.'/includes/site_top.php'; echo '<div class="page-hero"><div class="container"><h1>Product not found</h1></div></div>'; require __DIR__.'/includes/site_bottom.php'; exit; }
$images = db_all('SELECT * FROM product_images WHERE product_id=? ORDER BY is_primary DESC, sort_order ASC, id ASC', [(int)$p['id']]);
$related = db_all("SELECT p.id,p.name,p.slug,p.short_description,(SELECT image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS thumb FROM products p JOIN product_related pr ON pr.related_product_id=p.id WHERE pr.product_id=? AND p.status='published' LIMIT 4", [(int)$p['id']]);
function img_src(string $path): string { if($path==='') return ''; if(preg_match('#^https?://#i',$path)) return $path; if(strpos($path,'images/')===0) return base_url().'/'.ltrim($path,'/'); return uploads_url($path); }
$pageTitle = $p['name'];
$metaTitle = seo_title($p['seo_title'], $p['name'].' – '.site_name());
$metaDesc = meta_desc($p['meta_description'], $p['short_description'] ?: $p['description']);
$canonical = $p['canonical_url'] ?: (base_url().'/product.php?slug='.rawurlencode($p['slug']));
$mainImg = $images ? img_src($images[0]['image_path']) : base_url().'/images/hero.jpg';
$ogImage = !empty($p['og_image']) ? img_src($p['og_image']) : $mainImg;
$robotsMeta = ($p['index_status']==='noindex'?'noindex,nofollow':'index,follow');
$activeNav = '';

$schema = null;
if (!empty($p['schema_json'])) { $schema = json_decode((string)$p['schema_json'], true); }
if (!$schema) {
  $schema = [
    '@context'=>'https://schema.org','@type'=>'Product','name'=>$p['name'],'description'=>str_limit((string)($p['short_description'] ?: $p['description']), 300),
    'image'=>array_values(array_map(fn($im)=>img_src($im['image_path']), $images)),
    'brand'=>['@type'=>'Brand','name'=>site_name()],
    'category'=>$p['category_name'] ?: 'Motorcycle Gear',
    'url'=>$canonical,
    'offers'=>['@type'=>'Offer','availability'=>'https://schema.org/InStock','priceCurrency'=>'USD','price'=>'0','description'=>'Contact for B2B pricing / MOQ quote.']
  ];
}
$breadcrumb = ['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[
  ['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>base_url().'/'],
  ['@type'=>'ListItem','position'=>2,'name'=>$p['category_name'] ?: 'Products','item'=>$p['category_slug']?base_url().'/category/'.rawurlencode((string)$p['category_slug']).'/':base_url().'/#collections'],
  ['@type'=>'ListItem','position'=>3,'name'=>$p['name'],'item'=>$canonical],
]];
$extraHead = '<script type="application/ld+json">'.json_encode($schema, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>';
$extraHead .= '<script type="application/ld+json">'.json_encode($breadcrumb, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>';
$sent = isset($_GET['sent']);
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container">
  <div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / <?php if($p['category_slug']): ?><a href="<?= e(base_url()) ?>/category/<?= e(rawurlencode((string)$p['category_slug'])) ?>/"><?= e($p['category_name']) ?></a> / <?php endif; ?><?= e($p['name']) ?></div>
  <div class="eyebrow">Product</div>
  <h1><?= e($p['name']) ?></h1>
  <?php if(!empty($p['short_description'])): ?><p><?= e($p['short_description']) ?></p><?php endif; ?>
</div></section>
<section class="page-wrap"><div class="container">
  <?php if($sent): ?><div class="notice notice-success">Thank you — your inquiry has been received. We will contact you soon.</div><?php endif; ?>
  <div style="display:grid;grid-template-columns:1.1fr .9fr;gap:28px;align-items:start;">
    <div>
      <div style="background:#fff;border:1px solid #e6e8e2;border-radius:16px;overflow:hidden;">
        <?php if ($mainImg): ?><img src="<?= e($mainImg) ?>" alt="<?= e($images[0]['alt_text'] ?: $p['name']) ?>" style="width:100%;aspect-ratio:4/4.6;object-fit:cover;display:block;"><?php endif; ?>
      </div>
      <?php if (count($images) > 1): ?>
      <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:10px;">
        <?php foreach($images as $im): ?><img src="<?= e(img_src($im['image_path'])) ?>" alt="<?= e($im['alt_text'] ?: $p['name']) ?>" loading="lazy" style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:10px;border:1px solid #e6e8e2;background:#f3f3f3;"><?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="prose" style="margin-top:22px;">
        <h2>Product Details</h2>
        <?= $p['description'] ?: '<p>Contact us for full specifications and customization options.</p>' ?>
        <?php if(!empty($p['features'])): ?><h3>Features / Specifications</h3><ul><?php foreach(preg_split('/\r?\n/', (string)$p['features']) as $f): $f=trim($f); if($f==='') continue; ?><li><?= e($f) ?></li><?php endforeach; ?></ul><?php endif; ?>
      </div>
    </div>
    <div>
      <div class="prose">
        <h2 style="margin-top:0;">B2B / OEM Details</h2>
        <p><strong>Category:</strong> <?= e($p['category_name'] ?: '—') ?></p>
        <p><strong>MOQ:</strong> <?= e($p['moq'] ?: 'Contact for MOQ') ?></p>
        <p><strong>OEM / Private Label:</strong> <?= e($p['oem_private_label'] ?: 'Available') ?></p>
        <p><strong>Materials:</strong> <?= e($p['materials'] ?: 'As per requirement') ?></p>
        <p><strong>Colors:</strong> <?= e($p['colors'] ?: 'Custom') ?></p>
        <p><strong>Customization:</strong> <?= e($p['customization_options'] ?: 'Branding, sizing, materials, packaging') ?></p>
      </div>
      <div class="prose" style="margin-top:20px;" id="quote-form">
        <h2 style="margin-top:0;">Request a Quote</h2>
        <p style="margin-top:-4px;color:#666b62;font-size:13px;">Get pricing, MOQ and OEM/private label details for this product.</p>
        <form method="post" action="contact-submit.php">
          <?= csrf_field() ?>
          <input type="hidden" name="type" value="quote">
          <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
          <input type="hidden" name="subject" value="Quote request: <?= e($p['name']) ?>">
          <input type="hidden" name="redirect" value="<?= e($canonical . (strpos($canonical,'?')!==false?'&':'?') . 'sent=1') ?>">
          <div class="form-grid" style="grid-template-columns:1fr;">
            <div class="field"><label>Name *</label><input type="text" name="name" required></div>
            <div class="field"><label>Email *</label><input type="email" name="email" required></div>
            <div class="field"><label>Company</label><input type="text" name="company"></div>
            <div class="field"><label>Country</label><input type="text" name="country"></div>
            <div class="field"><label>Quantity / MOQ</label><input type="text" name="quantity"></div>
            <div class="field"><label>Message</label><textarea name="message" placeholder="Tell us about your requirements, branding, sizing, timeline..."></textarea></div>
            <div class="field"><button class="btn-green" type="submit">Send Inquiry</button></div>
          </div>
        </form>
      </div>
    </div>
  </div>

  <?php if ($related): ?>
  <div style="margin-top:34px;">
    <h2 style="font:800 28px/1.2 Montserrat,Arial,sans-serif;margin:0 0 16px;">Related Products</h2>
    <div class="grid-products">
      <?php foreach($related as $r): $img=img_src((string)$r['thumb']); ?>
      <a class="p-card" href="product.php?slug=<?= e($r['slug']) ?>">
        <?php if($img): ?><img src="<?= e($img) ?>" alt="<?= e($r['name']) ?>" loading="lazy"><?php endif; ?>
        <div class="p-card-body"><h3><?= e($r['name']) ?></h3><p><?= e(str_limit((string)$r['short_description'], 100)) ?></p></div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
