<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Bulk Orders';
$metaTitle = 'Bulk Motorcycle Gear Orders – 2SB Wears';
$metaDesc = 'Place bulk motorcycle gear orders with 2SB Wears. B2B manufacturing for gloves, jackets, suits, pants, footwear and accessories.';
$canonical = base_url().'/bulk-orders.php';
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container">
  <div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / Bulk Orders</div>
  <div class="eyebrow">B2B Supply</div>
  <h1>Bulk Motorcycle Gear Orders</h1>
  <p>Reliable bulk production for brands, wholesalers, distributors and retailers. Request a quote with your product list and quantity.</p>
</div></section>
<section class="page-wrap"><div class="container" style="max-width:980px;">
  <article class="prose">
    <h2>Built for Wholesale &amp; Distribution</h2>
    <p>2SB Wears supports bulk orders across motorcycle gear categories. Whether you need gloves, jackets, riding suits, pants, footwear or accessories, we can produce to your approved specifications and branding requirements.</p>

    <h2>What to Include in Your Bulk Inquiry</h2>
    <ul>
      <li>Product categories and designs</li>
      <li>Quantity per style/size</li>
      <li>Branding and packaging requirements</li>
      <li>Destination country and timeline</li>
    </ul>

    <h2>Related Services</h2>
    <p>See <a href="oem-private-label.php">OEM/Private Label</a>, <a href="manufacturing.php">Manufacturing</a>, and <a href="partnerships.php">Partnerships</a>.</p>
    <p><a class="btn-green" href="request-a-quote.php">Request a Quote</a></p>
  </article>
</div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
