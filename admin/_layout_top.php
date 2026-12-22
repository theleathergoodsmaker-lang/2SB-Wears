<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();
$active = $active ?? '';
$pageTitle = $pageTitle ?? 'Admin';
function nav_active(string $key, string $active): string { return $key === $active ? 'active' : ''; }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> – 2SB Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(ADMIN_URL) ?>/assets/admin.css">
  <link rel="icon" href="<?= e(base_url()) ?>/favicon.ico" sizes="any" />
  <link rel="icon" type="image/png" sizes="32x32" href="<?= e(base_url()) ?>/images/favicon-32.png" />
</head>
<body>
<div class="admin-shell">
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-mark" style="background:none;padding:0;overflow:hidden;"><img src="<?= e(base_url()) ?>/images/favicon.png" alt="2SB" style="width:42px;height:42px;object-fit:contain;display:block;border-radius:10px;"></div>
      <div>
        <div class="brand-name">2SB Wears</div>
        <div class="brand-sub">Admin Panel</div>
      </div>
    </div>
    <div class="nav-group">Main</div>
    <nav class="nav">
      <a class="<?= nav_active('dashboard',$active) ?>" href="<?= e(ADMIN_URL) ?>/"><span class="dot"></span>Dashboard</a>
      <a class="<?= nav_active('categories',$active) ?>" href="<?= e(ADMIN_URL) ?>/categories/"><span class="dot"></span>Categories</a>
      <a class="<?= nav_active('products',$active) ?>" href="<?= e(ADMIN_URL) ?>/products/"><span class="dot"></span>Products</a>
      <a class="<?= nav_active('blogs',$active) ?>" href="<?= e(ADMIN_URL) ?>/blogs/"><span class="dot"></span>Blog Posts</a>
      <a class="<?= nav_active('media',$active) ?>" href="<?= e(ADMIN_URL) ?>/media/"><span class="dot"></span>Media</a>
    </nav>
    <div class="nav-group">B2B & SEO</div>
    <nav class="nav">
      <a class="<?= nav_active('inquiries',$active) ?>" href="<?= e(ADMIN_URL) ?>/inquiries/"><span class="dot"></span>Inquiries / Quotes</a>
      <a class="<?= nav_active('redirects',$active) ?>" href="<?= e(ADMIN_URL) ?>/redirects/"><span class="dot"></span>Redirects</a>
      <a class="<?= nav_active('seo',$active) ?>" href="<?= e(ADMIN_URL) ?>/seo/"><span class="dot"></span>SEO Tools</a>
      <a class="<?= nav_active('settings',$active) ?>" href="<?= e(ADMIN_URL) ?>/settings/"><span class="dot"></span>Settings</a>
      <a class="<?= nav_active('users',$active) ?>" href="<?= e(ADMIN_URL) ?>/users/"><span class="dot"></span>Users</a>
    </nav>
    <div class="nav-group">Site</div>
    <nav class="nav">
      <a href="<?= e(base_url()) ?>/" target="_blank"><span class="dot"></span>View Website</a>
      <a href="<?= e(ADMIN_URL) ?>/logout/"><span class="dot"></span>Logout</a>
    </nav>
  </aside>
  <div class="main">
    <header class="topbar">
      <div>
        <h1><?= e($pageTitle) ?></h1>
        <?php if (!empty($pageSub)): ?><div class="sub"><?= e($pageSub) ?></div><?php endif; ?>
      </div>
      <div class="topbar-right">
        <div class="pill-user">Signed in as <strong><?= e($admin['name']) ?></strong> (<?= e($admin['role']) ?>)</div>
      </div>
    </header>
    <main class="content">
      <?php foreach (flashes() as $f): ?>
        <div class="alert alert-<?= $f['type'] === 'success' ? 'success' : 'error' ?>"><?= e($f['msg']) ?></div>
      <?php endforeach; ?>
