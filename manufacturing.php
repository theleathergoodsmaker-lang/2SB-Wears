<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Manufacturing';
$metaTitle = 'Motorcycle Gear Manufacturing – 2SB Wears';
$metaDesc = '2SB Wears manufactures motorcycle gloves, jackets, suits, pants, footwear and accessories for B2B brands with OEM/private label support.';
$canonical = base_url().'/manufacturing.php';
$activeNav = 'manufacturing';
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container">
  <div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / Manufacturing</div>
  <div class="eyebrow">B2B Manufacturing</div>
  <h1>Motorcycle Gear Manufacturing</h1>
  <p>We manufacture motorcycle riding gear for brands, distributors and retailers — with OEM/private label options, sampling and bulk production.</p>
</div></section>
<section class="page-wrap"><div class="container" style="max-width:980px;">
  <article class="prose">
    <h2>What We Manufacture</h2>
    <ul>
      <li><a href="category.php?slug=motorbike-gloves">Motorcycle Gloves</a></li>
      <li><a href="category.php?slug=motorbike-jackets">Motorcycle Jackets</a></li>
      <li><a href="category.php?slug=motorbike-suits">Motorcycle Riding Suits</a></li>
      <li><a href="category.php?slug=motorbike-pants">Motorcycle Pants</a></li>
      <li><a href="category.php?slug=motorbike-shoes">Motorcycle Shoes / Footwear</a></li>
      <li><a href="category.php?slug=accessories">Motorcycle Accessories</a></li>
    </ul>

    <h2>Manufacturing Capabilities</h2>
    <ul>
      <li>OEM and private label manufacturing</li>
      <li>Custom material and color selection</li>
      <li>Branding: logos, labels, patches and packaging</li>
      <li>Pre-production sampling and approval</li>
      <li>Bulk production for B2B orders</li>
      <li>Quality checks and export-ready packing</li>
    </ul>

    <h2>Quality-Focused Production</h2>
    <p>Every order is handled with attention to materials, construction and finishing. We work to keep production consistent with the approved sample and customer requirements.</p>

    <h2>Start a Manufacturing Project</h2>
    <p>See our <a href="our-process.php">process</a>, explore <a href="oem-private-label.php">OEM/private label</a> options, or <a href="request-a-quote.php">request a quote</a>.</p>
  </article>
</div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
