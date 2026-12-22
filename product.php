<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$slug = trim((string)($_GET['slug'] ?? ''));
$p = db_one("SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.parent_id AS category_parent FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.slug=? LIMIT 1", [$slug]);
if (!$p || ($p['status'] !== 'published' && $p['status'] !== 'scheduled')) {
    http_response_code(404);
    $pageTitle = 'Product not found';
    $metaTitle = 'Product not found – ' . site_name();
    $metaDesc = '';
    require __DIR__ . '/includes/site_top.php';
    echo '<div class="page-hero"><div class="container"><h1>Product not found</h1></div></div>';
    require __DIR__ . '/includes/site_bottom.php';
    exit;
}

$siteName = site_name();
$siteUrl = base_url();
$pid = (int)$p['id'];
$catId = (int)($p['category_id'] ?? 0);

$images = db_all('SELECT * FROM product_images WHERE product_id=? ORDER BY is_primary DESC, sort_order ASC, id ASC', [$pid]);

function img_src(string $path): string {
    if ($path === '') return '';
    if (preg_match('#^https?://#i', $path)) return $path;
    if (strpos($path, 'images/') === 0) return base_url() . '/' . ltrim($path, '/');
    return uploads_url($path);
}

/* ---------- SEO basics ---------- */
$canonical = trim((string)($p['canonical_url'] ?? '')) ?: product_url((string)$p['slug']);
$metaTitle = seo_title($p['seo_title'] ?? '', $p['name'] . ' Manufacturer | OEM & Private Label | ' . $siteName);
$metaDesc = meta_desc($p['meta_description'] ?? '', $p['short_description'] ?: $p['description']);
$mainImg = $images ? img_src($images[0]['image_path']) : '';
$ogImage = !empty($p['og_image']) ? img_src($p['og_image']) : ($mainImg ?: $siteUrl . '/images/hero.jpg');
$ogType = 'product';
$robotsMeta = (($p['index_status'] ?? 'index') === 'noindex' ? 'noindex,nofollow' : 'index,follow');
$activeNav = '';
$pageTitle = $p['name'];

/* ---------- breadcrumb chain (full category path) ---------- */
$catChain = $catId ? category_ancestors($catId) : [];

/* ---------- internal linking data ---------- */
$related = db_all("SELECT p.id,p.name,p.slug,p.short_description,(SELECT image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS thumb FROM products p JOIN product_related pr ON pr.related_product_id=p.id WHERE pr.product_id=? AND p.status='published' LIMIT 4", [$pid]);
if (!$related && $catId) {
    $related = db_all("SELECT p.id,p.name,p.slug,p.short_description,(SELECT image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS thumb FROM products p WHERE p.category_id=? AND p.id<>? AND p.status='published' ORDER BY p.is_featured DESC, p.sort_order ASC, p.id DESC LIMIT 4", [$catId, $pid]);
}

$siblings = [];
if ($catId && !empty($p['category_parent'])) {
    $siblings = db_all("SELECT name, slug FROM categories WHERE parent_id=? AND id<>? AND status='active' ORDER BY sort_order ASC, name ASC LIMIT 10", [(int)$p['category_parent'], $catId]);
}
$parentCat = null;
if ($catId && !empty($p['category_parent'])) {
    $parentCat = db_one("SELECT name, slug FROM categories WHERE id=? LIMIT 1", [(int)$p['category_parent']]);
}

/* ---------- FAQs (custom or auto-generated manufacturer FAQs) ---------- */
$faqs = [];
if (!empty($p['faq_json'])) {
    $decoded = json_decode((string)$p['faq_json'], true);
    if (is_array($decoded)) {
        foreach ($decoded as $f) {
            $q = trim((string)($f['q'] ?? ''));
            $a = trim((string)($f['a'] ?? ''));
            if ($q !== '' && $a !== '') $faqs[] = ['q' => $q, 'a' => $a];
        }
    }
}
$autoFaq = !$faqs;
if ($autoFaq) {
    $name = $p['name'];
    $moq = $p['moq'] ?: 'Contact us for the current MOQ';
    $faqs = [
        ['q' => 'Do you manufacture ' . $name . ' for private label brands?',
         'a' => 'Yes. 2SB Wears produces ' . $name . ' under OEM and private label programs, including custom logos, woven labels, trims and retail packaging. We work from your tech pack or develop the product with you.'],
        ['q' => 'What is the minimum order quantity (MOQ) for ' . $name . '?',
         'a' => $moq . '. MOQ can vary with materials, sizes, protection level and customization, so share your target quantity and we will confirm the exact minimum for your program.'],
        ['q' => 'Can materials, colors and sizing be customized?',
         'a' => 'Yes. Materials, colors, padding, protection level and the full size range can be specified by your brand. We confirm leather, lining and component options during sampling.'],
        ['q' => 'Do you supply ' . $name . ' worldwide?',
         'a' => 'Yes. We supply brands, wholesalers, distributors and retailers worldwide with documented production, consistent sizing and clear B2B communication from sampling to delivery.'],
        ['q' => 'How do I request pricing and samples?',
         'a' => 'Send your requirements through the quote form on this page or our contact page. Include target quantity, sizes, branding details and delivery country so our team can respond with MOQ, lead time and sample options.'],
    ];
}

/* ---------- structured data ---------- */
$schema = null;
if (!empty($p['schema_json'])) {
    $schema = json_decode((string)$p['schema_json'], true);
}
if (!$schema) {
    $props = [];
    if (!empty($p['moq'])) $props[] = ['@type' => 'PropertyValue', 'name' => 'Minimum Order Quantity', 'value' => $p['moq']];
    if (!empty($p['oem_private_label'])) $props[] = ['@type' => 'PropertyValue', 'name' => 'OEM / Private Label', 'value' => $p['oem_private_label']];
    if (!empty($p['customization_options'])) $props[] = ['@type' => 'PropertyValue', 'name' => 'Customization', 'value' => $p['customization_options']];

    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $p['name'],
        'sku' => (string)$pid,
        'description' => str_limit((string)($p['short_description'] ?: $p['description']), 400),
        'url' => $canonical,
        'brand' => ['@type' => 'Brand', 'name' => $siteName],
        'manufacturer' => ['@type' => 'Organization', 'name' => $siteName, 'url' => $siteUrl, 'logo' => $siteUrl . '/images/logo.png'],
        'category' => $p['category_name'] ?: 'Motorcycle Gear',
        'audience' => ['@type' => 'BusinessAudience', 'audienceType' => 'B2B brands, wholesalers, distributors and retailers'],
        'dateModified' => date('c', strtotime((string)($p['updated_at'] ?: 'now'))),
    ];
    if ($mainImg) $schema['image'] = array_values(array_map(fn($im) => img_src($im['image_path']), $images));
    if (!empty($p['materials'])) $schema['material'] = $p['materials'];
    if (!empty($p['colors'])) $schema['color'] = $p['colors'];
    if ($props) $schema['additionalProperty'] = $props;
}

$breadcrumb = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $siteUrl . '/'],
]];
$bpos = 2;
foreach ($catChain as $cc) {
    $breadcrumb['itemListElement'][] = ['@type' => 'ListItem', 'position' => $bpos++, 'name' => $cc['name'], 'item' => category_url((string)$cc['slug'])];
}
$breadcrumb['itemListElement'][] = ['@type' => 'ListItem', 'position' => $bpos, 'name' => $p['name'], 'item' => $canonical];

$faqSchema = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => []];
foreach ($faqs as $f) {
    $faqSchema['mainEntity'][] = ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]];
}

$extraHead = '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
$extraHead .= '<script type="application/ld+json">' . json_encode($breadcrumb, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
$extraHead .= '<script type="application/ld+json">' . json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';

$specs = [
    ['Category', $p['category_name'] ?: 'Motorcycle Gear', $catId ? category_url((string)$p['category_slug']) : ''],
    ['Manufacturing', 'OEM & private label production', ''],
    ['MOQ', $p['moq'] ?: 'Contact us', ''],
    ['OEM / Private Label', $p['oem_private_label'] ?: 'Available', ''],
    ['Materials', $p['materials'] ?: 'As per requirement', ''],
    ['Colors', $p['colors'] ?: 'Custom', ''],
    ['Customization', $p['customization_options'] ?: 'Branding, sizing, materials, packaging', ''],
    ['Supply', 'Worldwide B2B / wholesale supply', ''],
];

$sent = isset($_GET['sent']);
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="<?= e($siteUrl) ?>/">Home</a>
      <?php foreach ($catChain as $cc): ?>
        / <a href="<?= e(category_url((string)$cc['slug'])) ?>"><?= e($cc['name']) ?></a>
      <?php endforeach; ?>
      / <span aria-current="page"><?= e($p['name']) ?></span>
    </nav>
    <div class="eyebrow">Manufacturer &amp; OEM Supply</div>
    <h1><?= e($p['name']) ?></h1>
    <?php if (!empty($p['short_description'])): ?><p><?= e($p['short_description']) ?></p><?php endif; ?>
    <ul class="pd-chips">
      <?php if (!empty($p['moq'])): ?><li>MOQ: <?= e($p['moq']) ?></li><?php endif; ?>
      <li>OEM / Private Label</li>
      <li>Custom Manufacturing</li>
      <li>Worldwide B2B Supply</li>
    </ul>
  </div>
</section>

<section class="page-wrap">
  <div class="container">
    <?php if ($sent): ?><div class="notice notice-success">Thank you — your inquiry has been received. We will contact you soon.</div><?php endif; ?>

    <div class="pd-top">
      <div class="pd-gallery">
        <?php if ($images): ?>
          <div class="pd-main-img">
            <button type="button" class="pd-main-btn" data-zoom-open aria-label="Open larger product image">
              <img id="pd-main-photo" src="<?= e($mainImg) ?>" alt="<?= e($images[0]['alt_text'] ?: $p['name'] . ' manufacturer') ?>" fetchpriority="high" decoding="async">
            </button>
          </div>
          <?php if (count($images) > 1): ?>
          <div class="pd-thumbs" role="group" aria-label="Product images">
            <?php foreach ($images as $ti => $im): ?>
              <button type="button" class="pd-thumb-btn<?= $ti === 0 ? ' is-active' : '' ?>" data-full="<?= e(img_src((string)$im['image_path'])) ?>" data-alt="<?= e($im['alt_text'] ?: $p['name']) ?>" aria-pressed="<?= $ti === 0 ? 'true' : 'false' ?>" aria-label="View image <?= (int)$ti + 1 ?>">
                <img src="<?= e(img_src((string)$im['image_path'])) ?>" alt="<?= e($im['alt_text'] ?: $p['name']) ?>" loading="lazy">
              </button>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        <?php else: ?>
          <div class="pd-main-img pd-noimg">
            <span>Product images available on request</span>
          </div>
        <?php endif; ?>
      </div>

      <aside class="pd-summary prose">
        <h2>At a Glance</h2>
        <dl class="pd-specs">
          <div><dt>Manufacturing</dt><dd>OEM &amp; private label</dd></div>
          <div><dt>MOQ</dt><dd><?= e($p['moq'] ?: 'Contact us') ?></dd></div>
          <div><dt>Materials</dt><dd><?= e($p['materials'] ?: 'As per requirement') ?></dd></div>
          <div><dt>Colors</dt><dd><?= e($p['colors'] ?: 'Custom') ?></dd></div>
          <div><dt>Category</dt><dd><?php if ($catId): ?><a href="<?= e(category_url((string)$p['category_slug'])) ?>"><?= e($p['category_name']) ?></a><?php else: ?><?= e($p['category_name'] ?: 'Motorcycle Gear') ?><?php endif; ?></dd></div>
        </dl>
        <div class="pd-cta">
          <a class="btn-green" href="#quote-form">Request a Quote</a>
          <a class="pd-textlink" href="<?= e($siteUrl) ?>/contact/">Contact our team <span aria-hidden="true">→</span></a>
        </div>
        <p class="pd-note">Manufactured by 2SB Wears - a B2B manufacturer supplying brands, wholesalers and retailers worldwide.</p>
        <?php if (!empty($p['updated_at'])): ?>
          <p class="pd-updated">Updated: <time datetime="<?= e(date('Y-m-d', strtotime((string)$p['updated_at']))) ?>"><?= e(date('M j, Y', strtotime((string)$p['updated_at']))) ?></time></p>
        <?php endif; ?>
      </aside>
    </div>

    <section class="prose pd-block">
      <h2>Product Overview</h2>
      <?= $p['description'] ?: '<p>Contact us for full specifications and customization options.</p>' ?>
      <?php if (!empty($p['features'])): ?>
        <h3>Features &amp; Specifications</h3>
        <ul>
          <?php foreach (preg_split('/\r?\n/', (string)$p['features']) as $f): $f = trim($f); if ($f === '') continue; ?>
            <li><?= e($f) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="prose pd-block" id="specifications">
      <h2><?= e($p['name']) ?> Specifications</h2>
      <div class="pd-table-wrap">
        <table class="pd-table">
          <tbody>
            <?php foreach ($specs as $sp): ?>
              <tr>
                <th scope="row"><?= e($sp[0]) ?></th>
                <td><?php if ($sp[2]): ?><a href="<?= e($sp[2]) ?>"><?= e($sp[1]) ?></a><?php else: ?><?= e($sp[1]) ?><?php endif; ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="pd-band">
      <h2>Custom Manufacturing &amp; Private Label</h2>
      <p>2SB Wears manufactures <?= e($p['name']) ?> to your specification — materials, protection level, colors, sizing and branding. Send your design or tech pack and our team will develop samples for your brand.</p>
      <div class="pd-service-links">
        <a href="<?= e($siteUrl) ?>/oem-private-label/">OEM &amp; Private Label <span aria-hidden="true">→</span></a>
        <a href="<?= e($siteUrl) ?>/our-process/">Manufacturing Process <span aria-hidden="true">→</span></a>
        <a href="<?= e($siteUrl) ?>/bulk-orders/">Bulk &amp; Wholesale Orders <span aria-hidden="true">→</span></a>
        <a href="<?= e($siteUrl) ?>/request-a-quote/">Request a Quote <span aria-hidden="true">→</span></a>
      </div>
    </section>

    <section class="prose pd-block">
      <h2>Frequently Asked Questions</h2>
      <div class="pd-faq">
        <?php foreach ($faqs as $f): ?>
          <details class="pd-faq-item">
            <summary><?= e($f['q']) ?></summary>
            <p><?= e($f['a']) ?></p>
          </details>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="prose pd-block pd-quote" id="quote-form">
      <h2>Request a Quote for <?= e($p['name']) ?></h2>
      <p class="pd-quote-intro">Share your quantity, sizes, branding and delivery country. Our team replies with MOQ, lead time and OEM/private label options — no pricing is published online.</p>
      <form method="post" action="<?= e($siteUrl) ?>/contact-submit.php">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="quote">
        <input type="hidden" name="product_id" value="<?= $pid ?>">
        <input type="hidden" name="subject" value="Quote request: <?= e($p['name']) ?>">
        <input type="hidden" name="redirect" value="<?= e($canonical . (strpos($canonical, '?') !== false ? '&' : '?') . 'sent=1') ?>">
        <div class="form-grid">
          <div class="field"><label for="q-name">Name *</label><input id="q-name" type="text" name="name" required></div>
          <div class="field"><label for="q-email">Email *</label><input id="q-email" type="email" name="email" required></div>
          <div class="field"><label for="q-company">Company</label><input id="q-company" type="text" name="company"></div>
          <div class="field"><label for="q-country">Country</label><input id="q-country" type="text" name="country"></div>
          <div class="field"><label for="q-qty">Quantity / MOQ</label><input id="q-qty" type="text" name="quantity"></div>
          <div class="field"><label for="q-msg">Requirements</label><textarea id="q-msg" name="message" placeholder="Tell us about your requirements, branding, sizing, timeline..."></textarea></div>
          <div class="field full"><button class="btn-green" type="submit">Send Inquiry</button></div>
        </div>
      </form>
    </section>

    <?php if ($related): ?>
    <section class="pd-related">
      <h2>Related <?= e($p['category_name'] ?: 'Products') ?></h2>
      <div class="grid-products product-grid">
        <?php foreach ($related as $r): $img = img_src((string)$r['thumb']); ?>
          <a class="p-card" href="<?= e(product_url((string)$r['slug'])) ?>">
            <?php if ($img): ?><img src="<?= e($img) ?>" alt="<?= e($r['name']) ?>" loading="lazy"><?php endif; ?>
            <div class="p-card-body">
              <h3><?= e($r['name']) ?></h3>
              <p><?= e(str_limit((string)$r['short_description'], 100)) ?></p>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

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
  </div>
</section>

<?php if ($images): ?>
<div class="pd-lightbox" id="pd-lightbox" hidden>
  <button type="button" class="pd-lightbox-close" data-zoom-close aria-label="Close image">&times;</button>
  <img id="pd-lightbox-img" src="" alt="">
</div>
<script>
(function(){
  var main = document.getElementById('pd-main-photo');
  var openBtn = document.querySelector('[data-zoom-open]');
  var lb = document.getElementById('pd-lightbox');
  var lbImg = document.getElementById('pd-lightbox-img');
  var closeBtn = document.querySelector('[data-zoom-close]');
  if (!main || !lb || !lbImg) return;
  var wrap = openBtn ? openBtn.closest('.pd-main-img') : null;
  var hoverOK = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  if (hoverOK && wrap) {
    wrap.addEventListener('mousemove', function(e){
      var r = wrap.getBoundingClientRect();
      var x = ((e.clientX - r.left) / r.width) * 100;
      var y = ((e.clientY - r.top) / r.height) * 100;
      main.style.transformOrigin = x + '% ' + y + '%';
      wrap.classList.add('is-zooming');
    });
    wrap.addEventListener('mouseleave', function(){ wrap.classList.remove('is-zooming'); });
  }

  function openLb(){
    lbImg.src = main.src;
    lbImg.alt = main.alt || '';
    lb.hidden = false;
    document.body.classList.add('pd-lb-open');
    if (closeBtn) closeBtn.focus();
  }
  function closeLb(){
    lb.hidden = true;
    document.body.classList.remove('pd-lb-open');
    if (openBtn) openBtn.focus();
  }
  if (openBtn) openBtn.addEventListener('click', openLb);
  if (closeBtn) closeBtn.addEventListener('click', closeLb);
  lb.addEventListener('click', function(e){ if (e.target === lb) closeLb(); });
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape' && !lb.hidden) closeLb();
  });

  var thumbs = [].slice.call(document.querySelectorAll('.pd-thumb-btn'));
  thumbs.forEach(function(btn){
    btn.addEventListener('click', function(){
      var src = btn.getAttribute('data-full');
      var alt = btn.getAttribute('data-alt') || '';
      if (!src) return;
      main.src = src;
      main.alt = alt;
      if (wrap) wrap.classList.remove('is-zooming');
      thumbs.forEach(function(b){ b.classList.remove('is-active'); b.setAttribute('aria-pressed', 'false'); });
      btn.classList.add('is-active');
      btn.setAttribute('aria-pressed', 'true');
    });
  });
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
