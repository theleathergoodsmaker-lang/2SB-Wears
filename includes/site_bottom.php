<?php
$siteName = $siteName ?? site_name();
$siteUrl = $siteUrl ?? base_url();
?>
  <footer class="site-footer" id="contact">
    <div class="container footer-top">
      <div class="footer-brand">
        <a class="footer-logo" href="<?= e($siteUrl) ?>/" aria-label="2SB Wears">
          <img src="<?= e($siteUrl) ?>/images/logo-footer.png" width="528" height="186" alt="2SB Wears" />
        </a>
        <p><?= e((string)setting('footer_about','Motorcycle gear manufacturer, supplying high-quality riding apparel for brands and riders worldwide.')) ?></p>
        <div class="socials">
          <?php if (setting('social_facebook')): ?><a href="<?= e((string)setting('social_facebook')) ?>" aria-label="Facebook"><svg><use href="#i-facebook"/></svg></a><?php endif; ?>
          <?php if (setting('social_instagram')): ?><a href="<?= e((string)setting('social_instagram')) ?>" aria-label="Instagram"><svg><use href="#i-instagram"/></svg></a><?php endif; ?>
          <?php if (setting('social_youtube')): ?><a href="<?= e((string)setting('social_youtube')) ?>" aria-label="YouTube"><svg><use href="#i-youtube"/></svg></a><?php endif; ?>
          <?php if (setting('social_linkedin')): ?><a href="<?= e((string)setting('social_linkedin')) ?>" aria-label="LinkedIn"><svg><use href="#i-linkedin"/></svg></a><?php endif; ?>
        </div>
      </div>

      <div class="footer-col">
        <h4>Product Categories</h4>
        <ul>
          <?php try { $fc=db_all("SELECT name,slug FROM categories WHERE status='active' ORDER BY sort_order ASC LIMIT 8"); foreach($fc as $c): ?>
          <li><a href="<?= e($siteUrl) ?>/category.php?slug=<?= e($c['slug']) ?>"><?= e($c['name']) ?></a></li>
          <?php endforeach; } catch(Throwable $e){} ?>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Company</h4>
        <ul>
          <li><a href="<?= e($siteUrl) ?>/about.php">About Us</a></li>
          <li><a href="<?= e($siteUrl) ?>/our-process.php">Our Process</a></li>
          <li><a href="<?= e($siteUrl) ?>/manufacturing.php">Manufacturing</a></li>
          <li><a href="<?= e($siteUrl) ?>/oem-private-label.php">OEM / Private Label</a></li>
          <li><a href="<?= e($siteUrl) ?>/bulk-orders.php">Bulk Orders</a></li>
          <li><a href="<?= e($siteUrl) ?>/partnerships.php">Partnerships</a></li>
          <li><a href="<?= e($siteUrl) ?>/blog.php">Blog</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Contact</h4>
        <ul>
          <li><a href="mailto:<?= e((string)setting('contact_email','info@2sbwears.com')) ?>"><?= e((string)setting('contact_email','info@2sbwears.com')) ?></a></li>
          <li><a href="tel:<?= e(preg_replace('/[^+\d]/','',(string)setting('contact_phone',''))) ?>"><?= e((string)setting('contact_phone','')) ?></a></li>
          <li><span><?= e((string)setting('contact_address','Sialkot, Pakistan')) ?></span></li>
          <li><a href="<?= e($siteUrl) ?>/request-a-quote.php">Request a Quote</a></li>
        </ul>
      </div>
    </div>
    <div class="container footer-bottom">
      <p>© <?= date('Y') ?> <?= e($siteName) ?>. All rights reserved.</p>
      <div class="footer-bottom-links">
        <a href="<?= e($siteUrl) ?>/privacy-policy.php">Privacy Policy</a>
        <a href="<?= e($siteUrl) ?>/terms-and-conditions.php">Terms &amp; Conditions</a>
        <a href="<?= e($siteUrl) ?>/html-sitemap.php">HTML Sitemap</a>
      </div>
    </div>
  </footer>
  <script src="<?= e($siteUrl) ?>/js/main.js"></script>
</body>
</html>
