<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Privacy Policy';
$metaTitle = 'Privacy Policy – 2SB Wears';
$metaDesc = 'Read the 2SB Wears privacy policy for website inquiries and quote requests.';
$canonical = base_url().'/privacy-policy.php';
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container"><div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / Privacy Policy</div><h1>Privacy Policy</h1></div></section>
<section class="page-wrap"><div class="container" style="max-width:980px;"><article class="prose">
<p>2SB Wears respects your privacy. This page explains how we handle information submitted through our website.</p>
<h2>Information We Collect</h2>
<p>When you contact us or request a quote, we may collect your name, email address, phone number, company name, country, and the details of your inquiry.</p>
<h2>How We Use Information</h2>
<p>We use this information to respond to inquiries, prepare quotes, communicate about manufacturing requests, and improve our service.</p>
<h2>Data Sharing</h2>
<p>We do not sell your personal information. Information may be shared only when necessary to operate our business or respond to your request.</p>
<h2>Contact</h2>
<p>For privacy-related questions, contact us at <a href="mailto:<?= e((string)setting('contact_email','info@2sbwears.com')) ?>"><?= e((string)setting('contact_email','info@2sbwears.com')) ?></a>.</p>
</article></div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
