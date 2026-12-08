<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Terms & Conditions';
$metaTitle = 'Terms & Conditions – 2SB Wears';
$metaDesc = 'Terms and conditions for using the 2SB Wears website and requesting manufacturing quotes.';
$canonical = base_url().'/terms-and-conditions.php';
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container"><div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / Terms &amp; Conditions</div><h1>Terms &amp; Conditions</h1></div></section>
<section class="page-wrap"><div class="container" style="max-width:980px;"><article class="prose">
<p>By using the 2SB Wears website, you agree to these terms.</p>
<h2>Website Use</h2>
<p>This website provides general information about 2SB Wears products and manufacturing services for B2B customers.</p>
<h2>Inquiries and Quotes</h2>
<p>Quotes, pricing, minimums and lead times are provided after reviewing your requirements and are subject to confirmation. Product details shown on the website are general and may be customized for OEM/private label orders.</p>
<h2>Intellectual Property</h2>
<p>Website content, images, logos and branding are owned by 2SB Wears unless otherwise stated. You may not reuse them without permission.</p>
<h2>Contact</h2>
<p>For questions about these terms, contact <a href="mailto:<?= e((string)setting('contact_email','info@2sbwears.com')) ?>"><?= e((string)setting('contact_email','info@2sbwears.com')) ?></a>.</p>
</article></div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
