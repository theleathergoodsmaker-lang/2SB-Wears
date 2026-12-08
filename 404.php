<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
http_response_code(404);
$pageTitle = 'Page Not Found';
$metaTitle = 'Page Not Found – '.site_name();
$metaDesc = 'The page you requested could not be found.';
$canonical = base_url().'/404.php';
$robotsMeta = 'noindex,follow';
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container">
  <div class="eyebrow">404</div>
  <h1>Page Not Found</h1>
  <p>The page you’re looking for doesn’t exist or has been moved.</p>
</div></section>
<section class="page-wrap"><div class="container">
  <div class="prose">
    <p>Try one of these pages:</p>
    <p><a class="btn-green" href="<?= e(base_url()) ?>/">Go to Home</a></p>
    <p style="margin-top:14px;"><a href="<?= e(base_url()) ?>/shop.php">Shop</a> · <a href="<?= e(base_url()) ?>/contact.php">Contact</a> · <a href="<?= e(base_url()) ?>/page.php?slug=about">About</a></p>
  </div>
</div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
