<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';
$siteName = site_name();
$siteUrl = base_url();
$metaTitle = $metaTitle ?? ($siteName . ' – ' . ($pageTitle ?? ''));
$metaDesc = $metaDesc ?? (string)setting('default_meta_description','');
$canonical = $canonical ?? current_url();
$ogImage = $ogImage ?? ($siteUrl . '/images/hero.jpg');
$ogType = $ogType ?? 'website';
$robotsMeta = $robotsMeta ?? 'index,follow';
$catsNav = [];
try { $catsNav = category_tree(); } catch(Throwable $e){}
?>
<!doctype html>
<html lang="en">
<head>
<?php require __DIR__ . '/gtm_head.php'; ?>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($metaTitle) ?></title>
  <meta name="description" content="<?= e($metaDesc) ?>">
  <meta name="robots" content="<?= e($robotsMeta) ?>">
  <link rel="canonical" href="<?= e($canonical) ?>">
  <link rel="alternate" type="text/markdown" title="LLM-friendly site guide" href="<?= e($siteUrl) ?>/llms.txt">
  <?php
    $orgSameAs = [];
    foreach (['social_facebook', 'social_instagram', 'social_youtube', 'social_linkedin'] as $orgSk) {
        $orgSv = trim((string)setting($orgSk, ''));
        if ($orgSv !== '') $orgSameAs[] = $orgSv;
    }
    $orgSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        '@id' => $siteUrl . '/#organization',
        'name' => $siteName,
        'url' => $siteUrl,
        'logo' => $siteUrl . '/images/logo.png',
        'description' => '2SB Wears is a B2B motorcycle gear manufacturer producing gloves, jackets, suits, pants and boots for brands, wholesalers and retailers under OEM and private label programs.',
        'email' => (string)setting('contact_email', 'info@2sbwears.com'),
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Sialkot', 'addressCountry' => 'PK', 'streetAddress' => (string)setting('contact_address', 'Sialkot, Pakistan')],
        'contactPoint' => ['@type' => 'ContactPoint', 'contactType' => 'sales', 'email' => (string)setting('contact_email', 'info@2sbwears.com'), 'areaServed' => 'Worldwide', 'availableLanguage' => ['English']],
        'knowsAbout' => ['Motorcycle gloves manufacturing', 'Motorcycle leather jackets', 'OEM manufacturing', 'Private label motorcycle gear'],
    ];
    if ($orgSameAs) $orgSchema['sameAs'] = $orgSameAs;
  ?>
  <script type="application/ld+json"><?= json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
  <meta property="og:site_name" content="<?= e($siteName) ?>">
  <meta property="og:type" content="<?= e($ogType) ?>">
  <meta property="og:title" content="<?= e($metaTitle) ?>">
  <meta property="og:description" content="<?= e($metaDesc) ?>">
  <meta property="og:url" content="<?= e($canonical) ?>">
  <meta property="og:image" content="<?= e($ogImage) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= e($metaTitle) ?>">
  <meta name="twitter:description" content="<?= e($metaDesc) ?>">
  <meta name="twitter:image" content="<?= e($ogImage) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Montserrat:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e($siteUrl) ?>/css/style.css?v=<?= e((string)@filemtime(ROOT_PATH.'/css/style.css')) ?>">
  <style>
    .page-wrap{padding:48px 0 64px;background:#f7f8f5;min-height:50vh}
    .page-wrap .container{max-width:1280px;margin:0 auto;padding:0 24px}
    .page-hero{background:#111;color:#fff;padding:54px 0 42px}.page-hero .container{max-width:1280px;margin:0 auto;padding:0 24px}
    .page-hero .eyebrow{color:#a7d75a;font-weight:700;letter-spacing:.12em;text-transform:uppercase;font-size:12px;margin-bottom:10px}
    .page-hero h1{margin:0;font:800 42px/1.1 Montserrat,Arial,sans-serif}.page-hero p{max-width:760px;color:#d4d8cf;margin:14px 0 0;line-height:1.7}
    .breadcrumb{font-size:12px;color:#8a8f84;margin-bottom:14px}.breadcrumb a{color:#a7d75a}
    .grid-products{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:22px}
    .p-card{background:#fff;border:1px solid #e6e8e2;border-radius:14px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,.04);text-decoration:none;color:inherit;display:block}
    .p-card img{width:100%;aspect-ratio:4/4.8;object-fit:cover;display:block;background:#f2f2f2}
    .subcat-grid .p-card img{aspect-ratio:1/1}
    .product-grid .p-card img{aspect-ratio:1/1;object-fit:contain;background:#fff}
    .p-card-body{padding:16px}.p-card h3{margin:0 0 6px;font:700 18px/1.25 Montserrat,Arial,sans-serif;color:#181a17}
    .p-card p{margin:0;color:#666b62;font-size:13px;line-height:1.6}
    .p-card:not(:has(img)){display:flex;flex-direction:column;justify-content:space-between;min-height:210px;background:linear-gradient(145deg,#1c2217,#2c3623);border-color:#2c3623}
    .p-card:not(:has(img))::before{content:"2SB WEARS";font:800 11px/1 Montserrat,Arial,sans-serif;letter-spacing:.2em;color:rgba(217,233,192,.45);padding:18px 18px 0;display:block}
    .product-grid .p-card:not(:has(img)){justify-content:flex-start;min-height:0}
    .product-grid .p-card:not(:has(img))::before{display:flex;align-items:center;justify-content:center;aspect-ratio:1/1;width:100%;padding:0;font-size:13px;letter-spacing:.24em}
    .p-card:not(:has(img)) .p-card-body{padding-top:12px}
    .p-card:not(:has(img)) h3{color:#fff}
    .p-card:not(:has(img)) p{color:#b9c0ab}
    .p-card:not(:has(img)) .p-tag{background:rgba(167,215,90,.16);color:#d9e9c0}
    .p-meta{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}.p-tag{font-size:10px;font-weight:700;padding:5px 8px;border-radius:999px;background:#eef6e2;color:#567a12;text-transform:uppercase;letter-spacing:.04em}
    .prose{background:#fff;border:1px solid #e6e8e2;border-radius:16px;padding:28px;box-shadow:0 8px 24px rgba(0,0,0,.04)}
    .prose h2,.prose h3{font-family:Montserrat,Arial,sans-serif;color:#181a17}.prose p,.prose li{color:#444843;line-height:1.8}.prose img{max-width:100%;height:auto;border-radius:10px}
    .btn-green{display:inline-flex;align-items:center;gap:8px;background:#6cb20c;color:#fff;padding:12px 20px;border-radius:10px;font:700 13px Montserrat,Arial,sans-serif;text-decoration:none;border:0;cursor:pointer}
    .btn-green:hover{background:#5a9708}
    .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.field label{display:block;font-size:12px;font-weight:700;margin-bottom:6px;color:#2c3029}
    .field input,.field textarea,.field select{width:100%;padding:12px 13px;border:1px solid #d8ddd2;border-radius:10px;font:inherit;font-size:14px}
    .field.full{grid-column:1/-1}.field textarea{min-height:140px;resize:vertical}
    .notice{padding:12px 14px;border-radius:10px;margin-bottom:16px;font-size:14px}.notice-success{background:#eef8e6;color:#4a7610;border:1px solid #dbeec7}.notice-error{background:#fdeeee;color:#b54646;border:1px solid #f3d7d7}
    @media(max-width:1000px){.grid-products{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:640px){.grid-products,.form-grid{grid-template-columns:1fr}.page-hero h1{font-size:32px}}
  </style>
  <?php if (!empty($extraHead)) echo $extraHead; ?>
  <link rel="icon" href="<?= e($siteUrl) ?>/favicon.ico" sizes="any" />
  <link rel="icon" type="image/png" sizes="32x32" href="<?= e($siteUrl) ?>/images/favicon-32.png" />
  <link rel="icon" type="image/png" sizes="192x192" href="<?= e($siteUrl) ?>/images/favicon.png" />
  <link rel="apple-touch-icon" sizes="180x180" href="<?= e($siteUrl) ?>/images/apple-touch-icon.png" />
</head>
<body>
<?php require __DIR__ . '/gtm_body.php'; ?>
  <svg xmlns="http://www.w3.org/2000/svg" style="position:absolute;width:0;height:0;overflow:hidden" aria-hidden="true">
    <symbol id="i-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></symbol>
    <symbol id="i-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></symbol>
    <symbol id="i-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 6 15 12 9 18"/></symbol>
    <symbol id="i-search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><line x1="20" y1="20" x2="16.65" y2="16.65"/></symbol>
    <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
    <symbol id="i-close" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
    <symbol id="i-facebook" viewBox="0 0 24 24" fill="currentColor"><path d="M22 12a10 10 0 10-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.77-3.89 1.09 0 2.24.2 2.24.2v2.46H15.2c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0022 12z"/></symbol>
    <symbol id="i-instagram" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17.3" cy="6.7" r="1" fill="currentColor" stroke="none"/></symbol>
    <symbol id="i-youtube" viewBox="0 0 24 24" fill="currentColor"><path d="M23.5 6.2a3 3 0 00-2.11-2.13C19.55 3.57 12 3.57 12 3.57s-7.55 0-9.39.5A3 3 0 00.5 6.2 31.2 31.2 0 000 12a31.2 31.2 0 00.61 5.8 3 3 0 002.11 2.13c1.84.5 9.39.5 9.39.5s7.55 0 9.39-.5a3 3 0 002.11-2.13A31.2 31.2 0 0024 12a31.2 31.2 0 00-.5-5.8zM9.55 15.57V8.43L15.82 12l-6.27 3.57z"/></symbol>
    <symbol id="i-linkedin" viewBox="0 0 24 24" fill="currentColor"><path d="M20.45 20.45h-3.55v-5.57c0-1.33-.02-3.04-1.85-3.04-1.86 0-2.14 1.45-2.14 2.94v5.67H9.36V9h3.41v1.56h.05c.47-.9 1.64-1.85 3.37-1.85 3.61 0 4.27 2.37 4.27 5.45v6.29zM5.34 7.43a2.06 2.06 0 110-4.12 2.06 2.06 0 010 4.12zM7.12 20.45H3.56V9h3.56v11.45z"/></symbol>
  </svg>

  <header class="site-header" id="siteHeader">
    <div class="container header-inner">
      <a class="logo" href="<?= e($siteUrl) ?>/" aria-label="2SB Wears">
        <img class="logo-img" src="<?= e($siteUrl) ?>/images/logo.png" width="1056" height="372" alt="2SB Wears" />
      </a>

      <nav class="main-nav" id="mainNav" aria-label="Main">
        <a href="<?= e($siteUrl) ?>/" class="<?= ($activeNav ?? '')==='home'?'active':'' ?>">Home</a>

        <div class="nav-item">
          <a href="<?= e($siteUrl) ?>/categories/">Categories <svg class="caret"><use href="#i-caret"/></svg></a>
          <div class="dropdown">
            <?php foreach ($catsNav as $c): $hasSub = !empty($c['children']); ?>
              <div class="dd-item<?= $hasSub ? ' has-sub' : '' ?>">
                <a href="<?= e(category_url((string)$c['slug'])) ?>"><?= e($c['name']) ?><?php if ($hasSub): ?><svg class="dd-caret" aria-hidden="true"><use href="#i-caret"/></svg><?php endif; ?></a>
                <?php if ($hasSub): ?>
                <div class="dd-sub">
                  <?php foreach ($c['children'] as $sc): ?><a href="<?= e(category_url((string)$sc['slug'])) ?>"><?= e($sc['name']) ?></a><?php endforeach; ?>
                </div>
                <?php endif; ?>
              </div>

            <?php endforeach; ?>
          </div>
        </div>

        <a href="<?= e($siteUrl) ?>/our-process/" class="<?= ($activeNav ?? '')==='process'?'active':'' ?>">Our Process</a>

        <div class="nav-item">
          <a href="<?= e($siteUrl) ?>/buyers-guide/" class="<?= ($activeNav ?? '')==='resources'?'active':'' ?>">Resources <svg class="caret"><use href="#i-caret"/></svg></a>
          <div class="dropdown">
            <a href="<?= e($siteUrl) ?>/buyers-guide/">Buyers Guide</a>
            <a href="<?= e($siteUrl) ?>/blog/">Blogs</a>
            <a href="<?= e($siteUrl) ?>/privacy-policy/">Privacy Policy</a>
            <a href="<?= e($siteUrl) ?>/terms-and-conditions/">Terms &amp; Conditions</a>
          </div>
        </div>

        <a href="<?= e($siteUrl) ?>/about/" class="<?= ($activeNav ?? '')==='about'?'active':'' ?>">About</a>
        <a href="<?= e($siteUrl) ?>/contact/" class="<?= ($activeNav ?? '')==='contact'?'active':'' ?>">Contact</a>

        <form class="nav-search" role="search" action="<?= e($siteUrl) ?>/categories/" method="get" data-suggest="<?= e($siteUrl) ?>/search-suggest.php">
          <svg aria-hidden="true"><use href="#i-search"/></svg>
          <input type="search" name="q" placeholder="Search products" aria-label="Search products" autocomplete="off" />
        </form>
      </nav>

      <button class="nav-toggle" id="navToggle" aria-label="Menu" aria-expanded="false">
        <svg class="ic-open"><use href="#i-menu"/></svg>
        <svg class="ic-close"><use href="#i-close"/></svg>
      </button>
    </div>
  </header>

  <main id="main-content">
