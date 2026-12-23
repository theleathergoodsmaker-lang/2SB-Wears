<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$siteName = site_name();
$siteUrl = base_url();
$categories = [];
try { $categories = db_all("SELECT * FROM categories WHERE status='active' AND parent_id IS NULL ORDER BY sort_order ASC, name ASC"); } catch (Throwable $e) {}
$catTree = [];
try { $catTree = category_tree(); } catch (Throwable $e) {}
function img_src(string $path): string { if($path==='') return ''; if(preg_match('#^https?://#i',$path)) return $path; if(file_exists(UPLOAD_PATH.'/'.ltrim($path,'/'))) return uploads_url($path); if(file_exists(ROOT_PATH.'/'.ltrim($path,'/'))) return base_url().'/'.ltrim($path,'/'); return uploads_url($path); }
function home_image_src(string $value, string $default = ''): string {
  if ($value === '') return $default === '' ? '' : base_url().'/'.ltrim($default,'/');
  if (preg_match('#^https?://#i',$value)) return $value;
  if (file_exists(UPLOAD_PATH.'/'.ltrim($value,'/'))) return uploads_url($value);
  if (file_exists(ROOT_PATH.'/'.ltrim($value,'/'))) return base_url().'/'.ltrim($value,'/');
  return uploads_url($value);
}
$heroImgSrc = home_image_src((string)setting('home_hero_image',''), 'images/hero.jpg');
$heroTitleRaw = trim((string)setting('home_hero_title', ''));
$heroTitleLines = [];
if ($heroTitleRaw !== '') {
    foreach (preg_split('/\r\n|\r|\n/', $heroTitleRaw) as $heroLine) {
        $heroLine = trim($heroLine);
        if ($heroLine !== '') $heroTitleLines[] = $heroLine;
    }
}
$heroText = trim((string)setting('home_hero_text', ''));
?>
<!doctype html>
<html lang="en">
<head>
<?php require __DIR__ . '/includes/gtm_head.php'; ?>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>2SB Wears | Motorcycle Gear Manufacturer – OEM &amp; Private Label</title>
  <meta name="description" content="Motorcycle apparel and riding gear developed and manufactured for brands, distributors and riders. OEM & private label motorcycle gear from 2SB Wears." />
  <meta name="robots" content="index,follow" />
  <link rel="canonical" href="<?= e($siteUrl) ?>/" />
  <link rel="alternate" type="text/markdown" title="LLM-friendly site guide" href="<?= e($siteUrl) ?>/llms.txt" />
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="<?= e($siteName) ?>" />
  <meta property="og:title" content="<?= e($siteName) ?> – Motorcycle Gear Manufacturer | OEM &amp; Private Label" />
  <meta property="og:description" content="B2B motorcycle gear manufacturer producing gloves, jackets, suits, pants and boots for brands, distributors and retailers worldwide. OEM & private label programs." />
  <meta property="og:url" content="<?= e($siteUrl) ?>/" />
  <meta property="og:image" content="<?= e($heroImgSrc) ?>" />
  <meta name="twitter:card" content="summary_large_image" />
  <?php
    $homeSameAs = [];
    foreach (['social_facebook','social_instagram','social_youtube','social_linkedin'] as $sk) {
        $sv = trim((string)setting($sk, ''));
        if ($sv !== '') $homeSameAs[] = $sv;
    }
    $homeOrg = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        '@id' => $siteUrl . '/#organization',
        'name' => $siteName,
        'url' => $siteUrl . '/',
        'logo' => $siteUrl . '/images/logo.png',
        'description' => '2SB Wears is a B2B motorcycle gear manufacturer producing gloves, jackets, suits, pants and boots for brands, wholesalers and retailers under OEM and private label programs.',
        'email' => (string)setting('contact_email', 'info@2sbwears.com'),
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Sialkot', 'addressCountry' => 'PK', 'streetAddress' => (string)setting('contact_address', 'Sialkot, Pakistan')],
        'contactPoint' => ['@type' => 'ContactPoint', 'contactType' => 'sales', 'email' => (string)setting('contact_email', 'info@2sbwears.com'), 'areaServed' => 'Worldwide'],
        'knowsAbout' => ['Motorcycle gloves manufacturing', 'Motorcycle leather jackets', 'OEM manufacturing', 'Private label motorcycle gear'],
    ];
    if ($homeSameAs) $homeOrg['sameAs'] = $homeSameAs;
    $homeSite = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        '@id' => $siteUrl . '/#website',
        'url' => $siteUrl . '/',
        'name' => $siteName,
        'publisher' => ['@id' => $siteUrl . '/#organization'],
        'inLanguage' => 'en',
    ];
  ?>
  <script type="application/ld+json"><?= json_encode($homeOrg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
  <script type="application/ld+json"><?= json_encode($homeSite, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="preload" as="image" href="<?= e($heroImgSrc) ?>" fetchpriority="high" />
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,700;0,800;0,900;1,700;1,800;1,900&family=Poppins:wght@300;400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'" />
  <noscript><link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,700;0,800;0,900;1,700;1,800;1,900&family=Poppins:wght@300;400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap" rel="stylesheet" /></noscript>
  <link rel="stylesheet" href="css/style.css?v=<?= e((string)@filemtime(__DIR__.'/css/style.css')) ?>" />
  <link rel="icon" href="<?= e($siteUrl) ?>/favicon.ico" sizes="any" />
  <link rel="icon" type="image/png" sizes="32x32" href="<?= e($siteUrl) ?>/images/favicon-32.png" />
  <link rel="icon" type="image/png" sizes="192x192" href="<?= e($siteUrl) ?>/images/favicon.png" />
  <link rel="apple-touch-icon" sizes="180x180" href="<?= e($siteUrl) ?>/images/apple-touch-icon.png" />
</head>
<body>
<?php require __DIR__ . '/includes/gtm_body.php'; ?>

  <!-- ===== ICON SPRITE ===== -->
  <svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">
    <symbol id="i-gear" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></symbol>
    <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></symbol>
    <symbol id="i-handshake" viewBox="0 0 24 24"><path d="m11 17 2 2a1 1 0 1 0 3-3"/><path d="m14 14 2.5 2.5a1 1 0 1 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-.88.88a1 1 0 1 1-3-3l2.81-2.81a5.79 5.79 0 0 1 7.06-.87l.47.28a2 2 0 0 0 1.42.25L21 4"/><path d="m21 3 1 11h-2"/><path d="M3 3 2 14l6.5 6.5a1 1 0 1 0 3-3"/><path d="M3 4h8"/></symbol>
    <symbol id="i-shield-solid" viewBox="0 0 24 24"><path fill="currentColor" stroke="none" d="M12 1.6 20.4 4.5v6.8c0 5.4-3 9-8.4 11.3C6.6 20.3 3.6 16.7 3.6 11.3V4.5L12 1.6Z"/><path fill="none" stroke="#fff" stroke-width="2.2" d="m8.3 11.4 2.7 2.7 4.8-4.9"/></symbol>
    <symbol id="i-gear-solid" viewBox="0 0 512 512"><path fill="currentColor" stroke="none" d="M495.9 166.6c3.2 8.7 .5 18.4-6.4 24.6l-43.3 39.4c1.1 8.3 1.7 16.8 1.7 25.4s-.6 17.1-1.7 25.4l43.3 39.4c6.9 6.2 9.6 15.9 6.4 24.6c-4.4 11.9-9.7 23.3-15.8 34.3l-4.7 8.1c-6.6 11-14 21.4-22.1 31.2c-5.9 7.2-15.7 9.6-24.5 6.8l-55.7-17.7c-13.4 10.3-28.2 18.9-44 25.4l-12.5 57.1c-2 9.1-9 16.3-18.2 17.8c-13.8 2.3-28 3.5-42.5 3.5s-28.7-1.2-42.5-3.5c-9.2-1.5-16.2-8.7-18.2-17.8l-12.5-57.1c-15.8-6.5-30.6-15.1-44-25.4L83.1 425.9c-8.8 2.8-18.6 .3-24.5-6.8c-8.1-9.8-15.5-20.2-22.1-31.2l-4.7-8.1c-6.1-11-11.4-22.4-15.8-34.3c-3.2-8.7-.5-18.4 6.4-24.6l43.3-39.4C64.6 273.1 64 264.6 64 256s.6-17.1 1.7-25.4L22.4 191.2c-6.9-6.2-9.6-15.9-6.4-24.6c4.4-11.9 9.7-23.3 15.8-34.3l4.7-8.1c6.6-11 14-21.4 22.1-31.2c5.9-7.2 15.7-9.6 24.5-6.8l55.7 17.7c13.4-10.3 28.2-18.9 44-25.4l12.5-57.1c2-9.1 9-16.3 18.2-17.8C227.3 1.2 241.5 0 256 0s28.7 1.2 42.5 3.5c9.2 1.5 16.2 8.7 18.2 17.8l12.5 57.1c15.8 6.5 30.6 15.1 44 25.4l55.7-17.7c8.8-2.8 18.6-.3 24.5 6.8c8.1 9.8 15.5 20.2 22.1 31.2l4.7 8.1c6.1 11 11.4 22.4 15.8 34.3zM256 336a80 80 0 1 0 0-160 80 80 0 1 0 0 160z"/></symbol>
    <symbol id="i-handshake-solid" viewBox="0 0 640 512"><path fill="currentColor" stroke="none" d="M323.4 85.2l-96.8 78.4c-16.1 13-19.2 36.4-7 53.1c12.9 17.8 38 21.3 55.3 7.8l99.3-77.2c7-5.4 17-4.2 22.5 2.8s4.2 17-2.8 22.5l-20.9 16.2L512 316.8 512 128l-.7 0-3.9-2.5L434.8 79c-15.3-9.8-33.2-15-51.4-15c-21.8 0-43 7.5-60 21.2zm22.8 124.4l-51.7 40.2C263 274.4 217.3 268 193.7 235.6c-22.2-30.5-16.6-73.1 12.7-96.8l83.2-67.3c-11.6-4.9-24.1-7.4-36.8-7.4C234 64 215.7 69.6 200 80l-72 48 0 224 28.2 0 91.4 83.4c19.6 17.9 49.9 16.5 67.8-3.1c5.5-6.1 9.2-13.2 11.1-20.6l17 15.6c19.5 17.9 49.9 16.6 67.8-2.9c4.5-4.9 7.8-10.6 9.9-16.5c19.4 13 45.8 10.3 62.1-7.5c17.9-19.5 16.6-49.9-2.9-67.8l-134.2-123zM16 128c-8.8 0-16 7.2-16 16L0 352c0 17.7 14.3 32 32 32l32 0c17.7 0 32-14.3 32-32l0-224-80 0zM48 320a16 16 0 1 1 0 32 16 16 0 1 1 0-32zM544 128l0 224c0 17.7 14.3 32 32 32l32 0c17.7 0 32-14.3 32-32l0-208c0-8.8-7.2-16-16-16l-80 0zm32 208a16 16 0 1 1 32 0 16 16 0 1 1 -32 0z"/></symbol>
    <symbol id="i-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></symbol>
    <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></symbol>
    <symbol id="i-caret" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
    <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
    <symbol id="i-close" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
    <symbol id="i-doc" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></symbol>
    <symbol id="i-layers" viewBox="0 0 24 24"><path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5"/><path d="m3 17 9 5 9-5"/></symbol>
    <symbol id="i-scissors" viewBox="0 0 24 24"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M20 4 8.12 15.88M14.47 14.48 20 20M8.12 8.12 12 12"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></symbol>
    <symbol id="i-mail" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 6-10 7L2 6"/></symbol>
    <symbol id="i-facebook" viewBox="0 0 24 24"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></symbol>
    <symbol id="i-instagram" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><path d="M17.5 6.5h.01"/></symbol>
    <symbol id="i-youtube" viewBox="0 0 24 24"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.95-1.96C18.88 4 12 4 12 4s-6.88 0-8.59.46a2.78 2.78 0 0 0-1.95 1.96A29 29 0 0 0 1 12a29 29 0 0 0 .46 5.58 2.78 2.78 0 0 0 1.95 1.96C5.12 20 12 20 12 20s6.88 0 8.59-.46a2.78 2.78 0 0 0 1.95-1.96A29 29 0 0 0 23 12a29 29 0 0 0-.46-5.58z"/><path d="m10 15 5-3-5-3z"/></symbol>
    <symbol id="i-linkedin" viewBox="0 0 24 24"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-4 0v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></symbol>
    <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7.5"/><path d="m21 21-4.6-4.6"/></symbol>
    <symbol id="i-user" viewBox="0 0 24 24"><path d="M20 21v-1.8a4.2 4.2 0 0 0-4.2-4.2H8.2A4.2 4.2 0 0 0 4 19.2V21"/><circle cx="12" cy="7.5" r="4"/></symbol>
    <symbol id="i-cart" viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></symbol>
  </svg>

  <!-- ================= HEADER ================= -->
  <header class="site-header" id="siteHeader">
    <div class="container header-inner">
      <a class="logo" href="/" aria-label="2SB Wears">
        <img class="logo-img" src="images/logo.png" width="1056" height="372" alt="2SB Wears" />
      </a>

      <nav class="main-nav" id="mainNav" aria-label="Main">
        <a href="<?= e($siteUrl) ?>/" class="active">Home</a>

        <div class="nav-item">
          <a href="<?= e($siteUrl) ?>/categories/">Categories <svg class="caret"><use href="#i-caret"/></svg></a>
          <div class="dropdown">
            <?php foreach ($catTree as $c): $hasSub = !empty($c['children']); ?>
              <div class="dd-item<?= $hasSub ? ' has-sub' : '' ?>">
                <a href="<?= e(category_url((string)$c['slug'])) ?>"><?= e((string)$c['name']) ?><?php if ($hasSub): ?><svg class="dd-caret" aria-hidden="true"><use href="#i-caret"/></svg><?php endif; ?></a>
                <?php if ($hasSub): ?>
                <div class="dd-sub">
                  <?php foreach ($c['children'] as $sc): ?><a href="<?= e(category_url((string)$sc['slug'])) ?>"><?= e((string)$sc['name']) ?></a><?php endforeach; ?>
                </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <a href="our-process/">Our Process</a>

        <div class="nav-item">
          <a href="<?= e($siteUrl) ?>/buyers-guide/">Resources <svg class="caret"><use href="#i-caret"/></svg></a>
          <div class="dropdown">
            <a href="<?= e($siteUrl) ?>/buyers-guide/">Buyers Guide</a>
            <a href="<?= e($siteUrl) ?>/blog/">Blogs</a>
            <a href="<?= e($siteUrl) ?>/privacy-policy/">Privacy Policy</a>
            <a href="<?= e($siteUrl) ?>/terms-and-conditions/">Terms &amp; Conditions</a>
          </div>
        </div>

        <a href="about/">About</a>
        <a href="contact/">Contact</a>

        <form class="nav-search" role="search" action="<?= e($siteUrl) ?>/categories/" method="get" data-suggest="<?= e($siteUrl) ?>/search-suggest.php">
          <svg aria-hidden="true"><use href="#i-search"/></svg>
          <input type="search" name="q" placeholder="Search products…" aria-label="Search products" autocomplete="off" />
        </form>
      </nav>

      <button class="nav-toggle" id="navToggle" aria-label="Menu" aria-expanded="false">
        <svg class="ic-open"><use href="#i-menu"/></svg>
        <svg class="ic-close"><use href="#i-close"/></svg>
      </button>
    </div>
  </header>

  <main id="main-content">
  <!-- ================= HERO ================= -->
  <section class="hero hero-ref">
    <div class="hero-media" aria-hidden="true">
      <img class="hero-img" src="<?= e($heroImgSrc) ?>" alt="2SB Wears motorcycle gear manufacturing" fetchpriority="high" decoding="async" />
    </div>
    <div class="hero-shade" aria-hidden="true"></div>

    <div class="hero-collage" aria-hidden="true">
      <span class="hero-wedge w-a"></span>
      <span class="hero-wedge w-b"></span>
      <span class="hero-wedge w-c"></span>
      <span class="hero-wedge w-d"></span>
      <div class="shard sh1"><img src="<?= e($siteUrl) ?>/images/brand.jpg" alt="" /></div>
      <div class="shard sh2"><img src="<?= e($siteUrl) ?>/images/process-2.jpg" alt="" /></div>
      <div class="shard sh3"><img src="<?= e($siteUrl) ?>/images/cat-gloves.jpg" alt="" /></div>
      <div class="shard sh4"><img src="<?= e($siteUrl) ?>/images/product-suit.jpg" alt="" /></div>
      <div class="shard sh5"><img src="<?= e($siteUrl) ?>/images/product-jacket.jpg" alt="" /></div>
    </div>

    <div class="container hero-inner">
      <div class="hero-copy">
        <h1 class="hero-title">
          <span class="sr-only">2SB Wears — Motorcycle Gear Manufacturer for OEM and Private Label Brands</span>
          <?php foreach ($heroTitleLines as $hi => $heroLine): ?>
            <span<?= $hi === 1 ? ' class="green"' : '' ?>><?= e($heroLine) ?></span>
          <?php endforeach; ?>
        </h1>

        <?php if ($heroText !== ''): ?>
        <p class="hero-sub"><?= nl2br(e($heroText)) ?></p>
        <?php endif; ?>

        <div class="hero-feats">
          <div class="hero-feature">
            <span class="feature-ic"><svg><use href="#i-shield-solid"/></svg></span>
            <span>Premium<br />Quality</span>
          </div>
          <div class="hero-feature">
            <span class="feature-ic"><svg><use href="#i-gear-solid"/></svg></span>
            <span>Custom<br />Manufacturing</span>
          </div>
          <div class="hero-feature">
            <span class="feature-ic"><svg><use href="#i-globe"/></svg></span>
            <span>Worldwide<br />Shipping</span>
          </div>
          <div class="hero-feature">
            <span class="feature-ic"><svg><use href="#i-handshake-solid"/></svg></span>
            <span>Trusted<br />Partner</span>
          </div>
        </div>

        <div class="hero-cta">
          <a href="categories/" class="btn btn-green">Explore Our Products <span class="arw">&rarr;</span></a>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= HERO TICKER ================= -->
  <div class="hero-ticker" aria-label="Key highlights">
    <div class="hero-ticker-track">
      <div class="hero-ticker-group">
        <span class="hero-ticker-item"><span class="hero-ticker-dot" aria-hidden="true"></span>Premium Motorcycle Gear Manufacturer</span>
        <span class="hero-ticker-item"><span class="hero-ticker-dot" aria-hidden="true"></span>Motorbike Gloves, Jackets, Shoes &amp; Suits</span>
        <span class="hero-ticker-item"><span class="hero-ticker-dot" aria-hidden="true"></span>Custom Designs &amp; Private Label Manufacturing</span>
        <span class="hero-ticker-item"><span class="hero-ticker-dot" aria-hidden="true"></span>OEM &amp; Wholesale Supply Worldwide</span>
      </div>
      <div class="hero-ticker-group" aria-hidden="true">
        <span class="hero-ticker-item"><span class="hero-ticker-dot" aria-hidden="true"></span>Premium Motorcycle Gear Manufacturer</span>
        <span class="hero-ticker-item"><span class="hero-ticker-dot" aria-hidden="true"></span>Motorbike Gloves, Jackets, Shoes &amp; Suits</span>
        <span class="hero-ticker-item"><span class="hero-ticker-dot" aria-hidden="true"></span>Custom Designs &amp; Private Label Manufacturing</span>
        <span class="hero-ticker-item"><span class="hero-ticker-dot" aria-hidden="true"></span>OEM &amp; Wholesale Supply Worldwide</span>
      </div>
    </div>
  </div>

  <!-- ================= CATEGORIES ================= -->
  <section class="section categories" id="collections">
    <div class="container">
      <div class="cat-head">
        <h2 class="cat-title"><span class="line"></span>Categories<span class="line"></span></h2>
        <p class="cat-sub">Gear Up with the Best</p>
      </div>

      <div class="cat-grid">
        <?php
          $homeCats = $catTree ?: $categories;
          if (!$homeCats) $homeCats = [
            ['name'=>'Gloves','slug'=>'motorbike-gloves','image'=>'images/cat-gloves.jpg'],
            ['name'=>'Jackets','slug'=>'motorbike-jackets','image'=>'images/cat-jackets.jpg'],
            ['name'=>'Shoes','slug'=>'motorbike-shoes','image'=>'images/product-boots.jpg'],
            ['name'=>'Suits','slug'=>'motorbike-suits','image'=>'images/cat-suits.jpg'],
            ['name'=>'Accessories','slug'=>'accessories','image'=>'images/cat-accessories.jpg'],
          ];
          foreach ($homeCats as $c):
            $img = img_src((string)($c['image'] ?? ''));
            $link = 'category/'.rawurlencode((string)$c['slug']).'/';
        ?>
        <a class="cat-card" href="<?= e($link) ?>">
          <span class="cat-img"><?php if($img): ?><img src="<?= e($img) ?>" alt="<?= e($c['name']) ?>" loading="lazy" /><?php endif; ?></span>
          <span class="cat-name"><?= e($c['name']) ?></span>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ================= MANUFACTURING PROCESS ================= -->
  <section class="section mfg" id="manufacturing">
    <div class="container">
      <div class="mfg-head">
        <h2 class="mfg-title"><span class="line"></span>Our Manufacturing Process<span class="line"></span></h2>
        <p class="mfg-sub">From Raw Material to Premium Gear</p>
      </div>

      <div class="mfg-carousel">
        <button class="mfg-nav mfg-prev" type="button" aria-label="Previous step">
          <svg><use href="#i-caret"/></svg>
        </button>

        <div class="mfg-viewport" id="mfgViewport">
          <div class="mfg-track">
            <?php
              $mfgItems = [];
              try { $mfgItems = db_all("SELECT * FROM carousel_items WHERE section='manufacturing' AND status='active' ORDER BY sort_order ASC, id ASC"); } catch (Throwable $e) {}
            ?>
            <?php if ($mfgItems): foreach ($mfgItems as $it): $isVid = ((string)$it['media_type'] === 'video'); $msrc = home_image_src((string)$it['media_path']); $psrc = !empty($it['poster_path']) ? home_image_src((string)$it['poster_path']) : ''; ?>
            <article class="mfg-card">
              <div class="mfg-media">
                <?php if ($isVid): ?>
                  <video src="<?= e($msrc) ?>"<?= $psrc !== '' ? ' poster="' . e($psrc) . '"' : '' ?> muted loop playsinline preload="metadata" data-mfg-video="1"></video>
                <?php else: ?>
                  <img src="<?= e($msrc) ?>" alt="<?= e((string)($it['alt_text'] ?: $it['title'])) ?>" loading="lazy" />
                <?php endif; ?>
              </div>
              <?php if (!empty($it['title']) || !empty($it['caption'])): ?>
              <div class="mfg-body">
                <span class="mfg-icon"><svg><use href="#i-<?= e((string)$it['icon']) ?>"/></svg></span>
                <?php if (!empty($it['title'])): ?><h3><?= e((string)$it['title']) ?></h3><?php endif; ?>
                <?php if (!empty($it['caption'])): ?><p><?= e((string)$it['caption']) ?></p><?php endif; ?>
              </div>
              <?php endif; ?>
            </article>
            <?php endforeach; else: ?>
            <article class="mfg-card">
              <div class="mfg-media"><img src="<?= e(home_image_src((string)setting('home_carousel_image_1',''), 'images/mat-2.jpg')) ?>" alt="Premium leather selection" loading="lazy" /></div>
              <div class="mfg-body">
                <span class="mfg-icon"><svg><use href="#i-layers"/></svg></span>
                <h3>Premium Leather Selection</h3>
                <p>We source the finest quality leather for durability and style.</p>
              </div>
            </article>

            <article class="mfg-card">
              <div class="mfg-media"><img src="<?= e(home_image_src((string)setting('home_carousel_image_2',''), 'images/process-3.jpg')) ?>" alt="Precision cutting of leather panels" loading="lazy" /></div>
              <div class="mfg-body">
                <span class="mfg-icon"><svg><use href="#i-scissors"/></svg></span>
                <h3>Precision Cutting</h3>
                <p>Every panel is cut to exact specification for a consistent fit.</p>
              </div>
            </article>

            <article class="mfg-card">
              <div class="mfg-media"><img src="<?= e(home_image_src((string)setting('home_carousel_image_3',''), 'images/process-2.jpg')) ?>" alt="Craftsman stitching leather on a sewing machine" loading="lazy" /></div>
              <div class="mfg-body">
                <span class="mfg-icon"><svg><use href="#i-gear"/></svg></span>
                <h3>Expert Craftsmanship</h3>
                <p>Skilled hands ensure perfection in every stitch.</p>
              </div>
            </article>

            <article class="mfg-card">
              <div class="mfg-media"><img src="<?= e(home_image_src((string)setting('home_carousel_image_4',''), 'images/brand.jpg')) ?>" alt="Finished leather jackets ready for quality inspection" loading="lazy" /></div>
              <div class="mfg-body">
                <span class="mfg-icon"><svg><use href="#i-shield"/></svg></span>
                <h3>Quality Check</h3>
                <p>Every product is thoroughly checked for top quality.</p>
              </div>
            </article>
          <?php endif; ?>
          </div>
        </div>

        <button class="mfg-nav mfg-next" type="button" aria-label="Next step">
          <svg><use href="#i-caret"/></svg>
        </button>
      </div>

      <div class="mfg-dots" role="group" aria-label="Process slides"></div>
    </div>
  </section>

  <!-- ================= PURPOSE-BUILT COLLECTIONS ================= -->
  <section class="purpose" id="collections-banner">
    <div class="purpose-inner">
      <div class="purpose-copy">
        <p class="purpose-eyebrow">Collections</p>
        <h2 class="purpose-title">
          <span>Purpose-Built.</span>
          <span class="green">Riding Gear.</span>
        </h2>
        <p class="purpose-text">Six production lines, one quality standard. Every style is developed to your patterns, materials and branding — with a sample approved before bulk.</p>
        <a href="categories/" class="btn-purpose">Explore Collections <span class="arw">→</span></a>
      </div>
      <div class="purpose-visual">
        <img src="images/purpose-visual.jpg" srcset="images/purpose-visual.jpg 1x, images/purpose-visual@2x.jpg 2x" width="743" height="322" alt="2SB leather riding jacket, gloves and pants with green accents" loading="lazy" />
      </div>
    </div>
  </section>

  <!-- ================= MANUFACTURING ================= -->
  <section class="manufacture about-intro" id="about">
    <div class="manu-media">
      <img src="images/manu.jpg" alt="2SB craftsman stitching leather riding gear" loading="lazy" />
    </div>
    <div class="manu-copy">
      <p class="about-eyebrow"><span class="badge-mark" aria-hidden="true"></span>About Us</p>
      <h2 class="about-display"><span>More Than a Label.</span><span class="green">A Manufacturing Partner.</span></h2>
      <p>2SB Wears is a motorcycle gear manufacturing partner for brands, wholesalers, distributors and retailers. We develop and produce riding gear with a focus on quality, consistency and clear B2B communication.</p>
      <a href="about/" class="btn btn-green">Learn More About Us <span class="arw">→</span></a>
    </div>
  </section>

  <!-- ================= MATERIALS ================= -->
  <section class="section materials">
    <div class="container">
      <h2 class="sec-title"><span class="line"></span><span>Premium Materials. Superior Construction.</span><span class="line"></span></h2>

      <div class="mat-grid">
        <a class="mat-tile" href="#">
          <img src="images/mat-1.jpg" alt="Abrasion-resistant leather" loading="lazy" />
          <span class="mat-overlay"></span>
          <span class="mat-label">Abrasion-Resistant Materials <span class="arw">→</span></span>
        </a>
        <a class="mat-tile" href="#">
          <img src="images/mat-2.jpg" alt="Reinforced stitching" loading="lazy" />
          <span class="mat-overlay"></span>
          <span class="mat-label">Reinforced Stitching <span class="arw">→</span></span>
        </a>
        <a class="mat-tile" href="#">
          <img src="images/mat-3.jpg" alt="Protective armour options" loading="lazy" />
          <span class="mat-overlay"></span>
          <span class="mat-label">Protective Armor Options <span class="arw">→</span></span>
        </a>
        <a class="mat-tile" href="#">
          <img src="images/mat-4.jpg" alt="Functional riding details" loading="lazy" />
          <span class="mat-overlay"></span>
          <span class="mat-label">Functional Riding Details <span class="arw">→</span></span>
        </a>
      </div>
    </div>
  </section>

  <!-- ================= YOUR BRAND ================= -->
  <section class="brand-band">
    <div class="brand-media">
      <img src="images/brand.jpg" alt="Leather riding jackets on a rail" loading="lazy" />
    </div>
    <span class="brand-streak" aria-hidden="true"></span>
    <span class="brand-streak b2" aria-hidden="true"></span>
    <span class="brand-corner" aria-hidden="true"></span>
    <div class="brand-copy">
      <h2 class="display"><span>Your Brand.</span><span class="green">Our Manufacturing.</span></h2>
      <p>Custom leather gear with unmatched quality, designed for performance and style.</p>
      <a href="request-a-quote/" class="btn btn-green">Start a Project <span class="arw">→</span></a>
    </div>
  </section>

  <!-- ================= TESTIMONIALS ================= -->
  <section class="section testimonials">
    <div class="container">
      <h2 class="sec-title"><span class="line"></span><span>What Our Clients Say</span><span class="line"></span></h2>

      <div class="quote-grid">
        <figure class="quote">
          <span class="qmark">“</span>
          <blockquote>Exceptional quality, professional service and on-time delivery. 2SB Wears truly understands our needs.</blockquote>
        </figure>
        <figure class="quote">
          <span class="qmark">“</span>
          <blockquote>A reliable manufacturing partner for all our motorcycle gear requirements.</blockquote>
        </figure>
        <figure class="quote">
          <span class="qmark">“</span>
          <blockquote>Outstanding craftsmanship and attention to detail. Highly recommended!</blockquote>
        </figure>
      </div>
    </div>
  </section>

  <!-- ================= INSIGHTS ================= -->
  <section class="section insights" id="insights">
    <div class="container">
      <h2 class="sec-title"><span class="line"></span><span>Latest Insights</span><span class="line"></span></h2>

      <div class="insight-grid">
        <article class="insight">
          <a class="insight-img" href="#"><img src="images/insight-1.jpg" alt="Riding gloves on a motorcycle seat" loading="lazy" /></a>
          <h3>How to Choose the Right Motorcycle Gloves</h3>
          <a class="read-more" href="#">Read More <span class="arw">→</span></a>
        </article>
        <article class="insight">
          <a class="insight-img" href="#"><img src="images/insight-2.jpg" alt="Rider wearing a leather motorcycle jacket" loading="lazy" /></a>
          <h3>Motorcycle Jacket Materials: Leather vs Textile</h3>
          <a class="read-more" href="#">Read More <span class="arw">→</span></a>
        </article>
        <article class="insight">
          <a class="insight-img" href="#"><img src="images/insight-3.jpg" alt="Group of motorcycles on the open road" loading="lazy" /></a>
          <h3>A Complete Guide to Motorcycle Riding Suits</h3>
          <a class="read-more" href="#">Read More <span class="arw">→</span></a>
        </article>
      </div>
    </div>
  </section>

  <!-- ================= CTA ================= -->
  <section class="cta-band">
    <div class="cta-media" aria-hidden="true"><img src="images/cta.jpg" alt="" loading="lazy" /></div>
    <div class="cta-shade" aria-hidden="true"></div>
    <div class="container cta-inner">
      <h2 class="display">Let's Build Your<br />Next Gear Collection.</h2>
      <a href="request-a-quote/" class="btn btn-green">Request a Quote <span class="arw">→</span></a>
    </div>
  </section>

  <!-- ================= FOOTER ================= -->
  <footer class="site-footer" id="contact">
    <div class="container footer-top">
      <div class="footer-brand">
        <a class="footer-logo" href="/" aria-label="2SB Wears">
          <img src="images/logo-footer.png" width="528" height="186" alt="2SB Wears" />
        </a>
        <p>Motorcycle gear manufacturer, supplying high-quality riding apparel for brands and riders worldwide.</p>
        <div class="socials">
          <a href="#" aria-label="Facebook"><svg><use href="#i-facebook"/></svg></a>
          <a href="#" aria-label="Instagram"><svg><use href="#i-instagram"/></svg></a>
          <a href="#" aria-label="YouTube"><svg><use href="#i-youtube"/></svg></a>
          <a href="#" aria-label="LinkedIn"><svg><use href="#i-linkedin"/></svg></a>
        </div>
      </div>

      <div class="footer-col">
        <h3>Product Categories</h3>
        <ul>
          <li><a href="#">Motorcycle Gloves</a></li>
          <li><a href="#">Motorcycle Jackets</a></li>
          <li><a href="#">Motorcycle Suits</a></li>
          <li><a href="#">Motorcycle Pants</a></li>
          <li><a href="#">Motorcycle Accessories</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h3>Company</h3>
        <ul>
          <li><a href="about/">About Us</a></li>
          <li><a href="our-process/">Our Process</a></li>
          <li><a href="our-process/">Manufacturing</a></li>
          <li><a href="blog/">Blog</a></li>
          <li><a href="request-a-quote/">Contact</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h3>Wholesale &amp; OEM</h3>
        <ul>
          <li><a href="#">OEM / Private Label</a></li>
          <li><a href="#">Bulk Orders</a></li>
          <li><a href="#">Partnerships</a></li>
          <li><a href="request-a-quote/">Get a Quote</a></li>
        </ul>
      </div>

      <div class="footer-col footer-news">
        <h3>Subscribe to Our Newsletter</h3>
        <p>Get the latest updates on new products and industry insights.</p>
        <form class="newsletter" id="newsletterForm">
          <input type="email" placeholder="Your Email Address" aria-label="Your Email Address" required />
          <button type="submit" aria-label="Subscribe"><span class="arw">→</span></button>
        </form>
      </div>
    </div>

    <div class="footer-bottom">
      <div class="container footer-bottom-inner">
        <p>© 2026 2SB Wears. All rights reserved.</p>
        <div class="footer-links">
          <a href="privacy-policy/">Privacy Policy</a><span>|</span>
          <a href="terms-and-conditions/">Terms &amp; Conditions</a><span>|</span>
          <a href="#">Sitemap</a>
        </div>
      </div>
    </div>
  </footer>

  <script src="js/main.js?v=<?= (int)@filemtime(ROOT_PATH.'/js/main.js') ?>"></script>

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
