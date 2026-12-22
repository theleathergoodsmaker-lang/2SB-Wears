<?php
$siteName = $siteName ?? site_name();
$siteUrl = $siteUrl ?? base_url();
?>
  </main>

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
        <h3>Product Categories</h3>
        <ul>
          <?php try { $fc=db_all("SELECT name,slug FROM categories WHERE status='active' ORDER BY sort_order ASC LIMIT 8"); foreach($fc as $c): ?>
          <li><a href="<?= e($siteUrl) ?>/category/<?= e($c['slug']) ?>/"><?= e($c['name']) ?></a></li>
          <?php endforeach; } catch(Throwable $e){} ?>
        </ul>
      </div>

      <div class="footer-col">
        <h3>Company</h3>
        <ul>
          <li><a href="<?= e($siteUrl) ?>/about/">About Us</a></li>
          <li><a href="<?= e($siteUrl) ?>/our-process/">Our Process</a></li>
          <li><a href="<?= e($siteUrl) ?>/manufacturing/">Manufacturing</a></li>
          <li><a href="<?= e($siteUrl) ?>/oem-private-label/">OEM / Private Label</a></li>
          <li><a href="<?= e($siteUrl) ?>/bulk-orders/">Bulk Orders</a></li>
          <li><a href="<?= e($siteUrl) ?>/buyers-guide/">Buyers Guide</a></li>
          <li><a href="<?= e($siteUrl) ?>/partnerships/">Partnerships</a></li>
          <li><a href="<?= e($siteUrl) ?>/blog/">Blog</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h3>Contact</h3>
        <ul>
          <li><a href="mailto:<?= e((string)setting('contact_email','info@2sbwears.com')) ?>"><?= e((string)setting('contact_email','info@2sbwears.com')) ?></a></li>
          <li><a href="tel:<?= e(preg_replace('/[^+\d]/','',(string)setting('contact_phone',''))) ?>"><?= e((string)setting('contact_phone','')) ?></a></li>
          <li><span><?= e((string)setting('contact_address','Sialkot, Pakistan')) ?></span></li>
          <li><a href="<?= e($siteUrl) ?>/request-a-quote/">Request a Quote</a></li>
        </ul>
      </div>
    </div>
    <div class="container footer-bottom">
      <p>© <?= date('Y') ?> <?= e($siteName) ?>. All rights reserved.</p>
      <div class="footer-bottom-links">
        <a href="<?= e($siteUrl) ?>/privacy-policy/">Privacy Policy</a>
        <a href="<?= e($siteUrl) ?>/terms-and-conditions/">Terms &amp; Conditions</a>
        <a href="<?= e($siteUrl) ?>/html-sitemap/">HTML Sitemap</a>
      </div>
    </div>
  </footer>
  <script src="<?= e($siteUrl) ?>/js/main.js?v=<?= (int)@filemtime(ROOT_PATH.'/js/main.js') ?>"></script>

<?php $wa = preg_replace('/[^0-9]/','', (string)setting('whatsapp', setting('contact_phone', ''))); if($wa!==''): ?>
<a class="whatsapp-float" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp">
  <svg viewBox="0 0 32 32" width="28" height="28" fill="currentColor" aria-hidden="true"><path d="M16.02 5.32c-5.87 0-10.64 4.77-10.64 10.64 0 1.87.49 3.7 1.43 5.31L5.29 26.7l5.58-1.47a10.6 10.6 0 0 0 5.13 1.31h.01c5.86 0 10.63-4.78 10.63-10.64 0-2.84-1.1-5.52-3.11-7.53a10.56 10.56 0 0 0-7.51-3.05zm0 19.43h-.01a8.83 8.83 0 0 1-4.5-1.23l-.32-.19-3.31.87.88-3.23-.21-.33a8.8 8.8 0 0 1-1.35-4.68c0-4.87 3.96-8.83 8.84-8.83 2.36 0 4.58.92 6.25 2.59a8.78 8.78 0 0 1 2.58 6.25c0 4.87-3.96 8.78-8.85 8.78zm4.85-6.61c-.27-.13-1.58-.78-1.83-.87-.25-.09-.43-.13-.61.13-.18.27-.7.87-.86 1.05-.16.18-.31.2-.58.07-.27-.13-1.12-.41-2.14-1.32-.79-.71-1.32-1.58-1.48-1.85-.16-.27-.02-.41.12-.54.12-.12.27-.31.4-.47.13-.16.18-.27.27-.45.09-.18.04-.34-.02-.47-.07-.13-.61-1.48-.84-2.03-.22-.53-.45-.46-.61-.47h-.52c-.18 0-.47.07-.72.34-.25.27-.95.93-.95 2.26 0 1.34.97 2.63 1.11 2.81.13.18 1.91 2.92 4.63 4.09.65.28 1.16.45 1.55.57.65.21 1.24.18 1.71.11.52-.08 1.58-.65 1.81-1.27.22-.63.22-1.16.16-1.27-.07-.11-.25-.18-.52-.31z"/></svg>
</a>
<style>
.whatsapp-float{position:fixed;right:24px;bottom:24px;width:60px;height:60px;background:linear-gradient(135deg,#2BE06A 0%,#25D366 45%,#1EBE57 100%);color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 10px 28px rgba(37,211,102,.38),0 4px 10px rgba(0,0,0,.12);z-index:9999;text-decoration:none;transition:transform .25s ease,box-shadow .25s ease;isolation:isolate}
.whatsapp-float::before{content:"";position:absolute;inset:-5px;border-radius:50%;border:1px solid rgba(37,211,102,.35);opacity:.9;animation:waPulse 2.4s infinite;z-index:-1}
.whatsapp-float::after{content:"";position:absolute;inset:0;border-radius:50%;box-shadow:inset 0 1px 0 rgba(255,255,255,.35);pointer-events:none}
.whatsapp-float:hover{transform:translateY(-4px) scale(1.05);box-shadow:0 16px 36px rgba(37,211,102,.42),0 8px 16px rgba(0,0,0,.16)}
.whatsapp-float svg{display:block;width:30px;height:30px;filter:drop-shadow(0 1px 1px rgba(0,0,0,.12))}
@keyframes waPulse{0%{transform:scale(.92);opacity:.75}70%{transform:scale(1.28);opacity:0}100%{transform:scale(1.28);opacity:0}}
@media (max-width:640px){.whatsapp-float{right:16px;bottom:16px;width:54px;height:54px}.whatsapp-float svg{width:27px;height:27px}}
</style>
<?php endif; ?>
</body>
</html>
