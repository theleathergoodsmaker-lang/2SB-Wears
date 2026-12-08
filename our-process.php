<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Our Process';
$metaTitle = 'Our Process – Motorcycle Gear Manufacturing | 2SB Wears';
$metaDesc = 'See the 2SB Wears manufacturing process: inquiry, design, sampling, bulk production and quality control for motorcycle gear brands and distributors.';
$canonical = base_url().'/our-process.php';
$activeNav = 'process';
$extraHead = '<script type="application/ld+json">'.json_encode(['@context'=>'https://schema.org','@type'=>'WebPage','name'=>'Our Process','url'=>$canonical,'description'=>$metaDesc], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>';
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container">
  <div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / Our Process</div>
  <div class="eyebrow">From Concept to Delivery</div>
  <h1>Our Process</h1>
  <p>A clear, B2B-friendly workflow that takes your motorcycle gear from inquiry and sampling to bulk production and dispatch.</p>
</div></section>
<section class="page-wrap"><div class="container" style="max-width:980px;">
  <article class="prose">
    <h2>1. Inquiry &amp; Requirements</h2>
    <p>Share the product category, target market, reference designs, branding requirements and estimated quantity. We review your requirements and confirm the best production approach.</p>

    <h2>2. Design &amp; Material Selection</h2>
    <p>We align on materials, construction, colors, sizing and customization details. For OEM/private label projects, this includes logo placement, labels, patches and packaging options.</p>

    <h2>3. Sampling</h2>
    <p>Before bulk production, a pre-production sample is developed for approval. This helps confirm fit, materials, workmanship and branding details.</p>

    <h2>4. Bulk Production</h2>
    <p>After sample approval, production is scheduled. Our team follows the approved specifications to maintain consistency across the order.</p>

    <h2>5. Quality Control &amp; Dispatch</h2>
    <p>Products go through quality checks before packing. Orders are prepared for dispatch with export-ready packing based on customer requirements.</p>

    <h2>Who This Process Is For</h2>
    <p>Our process is designed for motorcycle gear brands, importers, wholesalers, distributors and retailers looking for a reliable manufacturing partner.</p>

    <p><a class="btn-green" href="request-a-quote.php">Request a Quote</a></p>
  </article>
</div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
