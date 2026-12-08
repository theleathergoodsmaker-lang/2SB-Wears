<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Request a Quote';
$metaTitle = 'Request a Quote – 2SB Wears';
$metaDesc = 'Request a B2B quote from 2SB Wears for motorcycle gloves, jackets, suits, pants, footwear and accessories. OEM/private label and bulk orders.';
$canonical = base_url().'/request-a-quote.php';
$activeNav = 'contact';
$sent = isset($_GET['sent']);
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container">
  <div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / Request a Quote</div>
  <div class="eyebrow">B2B Quote</div>
  <h1>Request a Quote</h1>
  <p>Tell us what you need — product type, quantity, branding and timeline. We’ll get back to you with the next steps.</p>
</div></section>
<section class="page-wrap"><div class="container" style="max-width:980px;">
  <?php if($sent): ?><div class="notice notice-success">Thank you — your quote request has been received.</div><?php endif; ?>
  <div class="prose">
    <form method="post" action="contact-submit.php">
      <?= csrf_field() ?>
      <input type="hidden" name="type" value="quote">
      <input type="hidden" name="redirect" value="<?= e(base_url().'/request-a-quote.php?sent=1') ?>">
      <div class="form-grid">
        <div class="field"><label>Name *</label><input type="text" name="name" required></div>
        <div class="field"><label>Email *</label><input type="email" name="email" required></div>
        <div class="field"><label>Phone / WhatsApp</label><input type="text" name="phone"></div>
        <div class="field"><label>Company</label><input type="text" name="company"></div>
        <div class="field"><label>Country</label><input type="text" name="country"></div>
        <div class="field"><label>Quantity / MOQ</label><input type="text" name="quantity"></div>
        <div class="field full"><label>Product / Subject</label><input type="text" name="subject" placeholder="e.g. Leather motorcycle gloves - private label"></div>
        <div class="field full"><label>Requirements *</label><textarea name="message" required placeholder="Product type, materials, sizes, branding, quantity, timeline..."></textarea></div>
        <div class="field full"><button class="btn-green" type="submit">Send Quote Request</button></div>
      </div>
    </form>
  </div>
</div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
