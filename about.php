<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'About Us';
$metaTitle = 'About 2SB Wears – Motorcycle Gear Manufacturer';
$metaDesc = 'Learn about 2SB Wears, a B2B motorcycle gear manufacturer supplying gloves, jackets, suits, pants, footwear and accessories for brands and distributors.';
$canonical = base_url().'/about.php';
$activeNav = 'about';
$extraHead = '<script type="application/ld+json">'.json_encode(['@context'=>'https://schema.org','@type'=>'AboutPage','name'=>'About 2SB Wears','url'=>$canonical,'description'=>$metaDesc], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>';
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container">
  <div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / About Us</div>
  <div class="eyebrow">Who We Are</div>
  <h1>About 2SB Wears</h1>
  <p>2SB Wears is a motorcycle gear manufacturing partner for brands, wholesalers, distributors and retailers. We develop and produce riding gear with a focus on quality, consistency and clear B2B communication.</p>
</div></section>
<section class="page-wrap"><div class="container" style="max-width:980px;">
  <article class="prose">
    <h2>Built for Brands and B2B Buyers</h2>
    <p>2SB Wears manufactures motorcycle apparel and protective riding gear for businesses that need dependable production. From first sample to export-ready packing, we support customers with practical manufacturing solutions for gloves, jackets, riding suits, pants, footwear and accessories.</p>

    <h2>What We Do</h2>
    <p>We work with OEM and private label programs. That means you can develop products under your own brand with custom materials, colors, branding, labels and packaging. Our team supports product development, sampling and bulk production based on your requirements.</p>

    <h2>Product Categories</h2>
    <ul>
      <li><a href="category.php?slug=motorbike-gloves">Motorcycle Gloves</a></li>
      <li><a href="category.php?slug=motorbike-jackets">Motorcycle Jackets</a></li>
      <li><a href="category.php?slug=motorbike-shoes">Motorcycle Shoes / Footwear</a></li>
      <li><a href="category.php?slug=motorbike-suits">Motorcycle Riding Suits</a></li>
      <li><a href="category.php?slug=motorbike-pants">Motorcycle Pants</a></li>
      <li><a href="category.php?slug=accessories">Motorcycle Accessories</a></li>
    </ul>

    <h2>How We Work</h2>
    <p>Our process is built around sampling, approval and consistent production. Learn more on our <a href="our-process.php">Our Process</a> page or see our <a href="manufacturing.php">Manufacturing</a> capabilities.</p>

    <h2>Work With 2SB Wears</h2>
    <p>If you are looking for a motorcycle gear manufacturing partner for bulk orders or private label production, <a href="request-a-quote.php">request a quote</a> and share your product requirements.</p>
  </article>
</div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
