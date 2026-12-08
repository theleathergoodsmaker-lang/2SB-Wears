<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Partnerships';
$metaTitle = 'B2B Manufacturing Partnerships – 2SB Wears';
$metaDesc = 'Partner with 2SB Wears for motorcycle gear manufacturing. We support brands, distributors and wholesalers with OEM/private label production.';
$canonical = base_url().'/partnerships.php';
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container">
  <div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / Partnerships</div>
  <div class="eyebrow">Long-Term B2B</div>
  <h1>Manufacturing Partnerships</h1>
  <p>We work with motorcycle gear brands, distributors and retailers looking for a dependable manufacturing partner.</p>
</div></section>
<section class="page-wrap"><div class="container" style="max-width:980px;">
  <article class="prose">
    <h2>Who We Partner With</h2>
    <ul>
      <li>Motorcycle gear brands</li>
      <li>Wholesalers and distributors</li>
      <li>Retailers and importers</li>
      <li>Private label startups and established businesses</li>
    </ul>
    <h2>How We Support Partners</h2>
    <p>We provide product development support, sampling, OEM/private label branding, and bulk production across our motorcycle gear categories. Our focus is consistent quality and clear communication.</p>
    <p><a class="btn-green" href="request-a-quote.php">Discuss a Partnership</a></p>
  </article>
</div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
