<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Contact Us';
$metaTitle = seo_title((string)db_scalar("SELECT seo_title FROM pages WHERE slug='contact' LIMIT 1"), 'Contact 2SB Wears – Request a Quote');
$metaDesc = meta_desc((string)db_scalar("SELECT meta_description FROM pages WHERE slug='contact' LIMIT 1"), 'Contact 2SB Wears for bulk motorcycle gear manufacturing, OEM/private label and B2B quotes.');
$canonical = base_url().'/contact.php';
$activeNav = 'contact';
$sent = isset($_GET['sent']);
$error = isset($_GET['error']);
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container">
  <div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / Contact</div>
  <div class="eyebrow">B2B Inquiries</div>
  <h1>Contact / Request a Quote</h1>
  <p>Tell us about your product requirements, branding, quantity and timeline. We support OEM/private label motorcycle gear manufacturing.</p>
</div></section>
<section class="page-wrap"><div class="container">
  <?php if($sent): ?><div class="notice notice-success">Thank you — your inquiry has been received. We will get back to you soon.</div><?php endif; ?>
  <?php if($error): ?><div class="notice notice-error">Please check your details and try again.</div><?php endif; ?>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:start;">
    <div class="prose">
      <h2 style="margin-top:0;">Send an Inquiry</h2>
      <form method="post" action="contact-submit.php">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="quote">
        <input type="hidden" name="redirect" value="<?= e(base_url().'/contact.php?sent=1') ?>">
        <div class="form-grid">
          <div class="field"><label>Name *</label><input type="text" name="name" required></div>
          <div class="field"><label>Email *</label><input type="email" name="email" required></div>
          <div class="field"><label>Phone</label><input type="text" name="phone"></div>
          <div class="field"><label>Company</label><input type="text" name="company"></div>
          <div class="field"><label>Country</label><input type="text" name="country"></div>
          <div class="field"><label>Quantity / MOQ</label><input type="text" name="quantity"></div>
          <div class="field full"><label>Subject</label><input type="text" name="subject" placeholder="OEM/private label inquiry"></div>
          <div class="field full"><label>Message *</label><textarea name="message" required placeholder="Product type, materials, sizes, branding, quantity, target market..."></textarea></div>
          <div class="field full"><button class="btn-green" type="submit">Send Inquiry</button></div>
        </div>
      </form>
    </div>
    <div class="prose">
      <h2 style="margin-top:0;">Contact Information</h2>
      <p><strong>Email:</strong> <a href="mailto:<?= e((string)setting('contact_email','info@2sbwears.com')) ?>"><?= e((string)setting('contact_email','info@2sbwears.com')) ?></a></p>
      <p><strong>Phone/WhatsApp:</strong> <?= e((string)setting('contact_phone','')) ?></p>
      <p><strong>Address:</strong> <?= e((string)setting('contact_address','Sialkot, Pakistan')) ?></p>
      <hr style="border:0;border-top:1px solid #e6e8e2;margin:18px 0;">
      <h3>What to include</h3>
      <ul>
        <li>Product type (jacket, suit, gloves, pants, boots)</li>
        <li>Design/reference images or tech pack</li>
        <li>Quantity / MOQ target</li>
        <li>Branding (logo, labels, packaging)</li>
        <li>Delivery timeline and destination country</li>
      </ul>
      <p style="margin-bottom:0;color:#666b62;font-size:13px;">2SB Wears is a B2B manufacturer. We handle OEM/private label and bulk production.</p>
    </div>
  </div>
</div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
