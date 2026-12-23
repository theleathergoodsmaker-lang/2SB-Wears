<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Blog';
$metaTitle = 'Blog – '.site_name();
$metaDesc = 'Insights on motorcycle leather gear manufacturing, OEM/private label and B2B production from '.site_name().'.';
$canonical = base_url().'/blog/';
$activeNav = 'blog';
function img_src(string $path): string { if($path==='') return ''; if(preg_match('#^https?://#i',$path)) return $path; if(strpos($path,'images/')===0) return base_url().'/'.ltrim($path,'/'); return uploads_url($path); }
$posts = db_all("SELECT id,title,slug,excerpt,featured_image,featured_alt,author_name,publish_at,created_at,category_name FROM blogs WHERE status='published' ORDER BY COALESCE(publish_at, created_at) DESC, id DESC");
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container">
  <div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / Blog</div>
  <div class="eyebrow">Insights</div>
  <h1>Blog</h1>
  <p>Manufacturing insights, product knowledge and B2B guides from 2SB Wears.</p>
</div></section>
<section class="page-wrap"><div class="container">
  <?php if($posts): ?>
  <div class="grid-products">
    <?php foreach($posts as $post): $img = img_src((string)$post['featured_image']); ?>
    <a class="p-card" href="<?= e(base_url().'/blog/'.rawurlencode((string)$post['slug']).'/') ?>">
      <?php if($img): ?><img src="<?= e($img) ?>" alt="<?= e($post['featured_alt'] ?: $post['title']) ?>" loading="lazy"><?php endif; ?>
      <div class="p-card-body">
        <div class="p-meta" style="margin-top:0;margin-bottom:10px;"><span class="p-tag"><?= e($post['category_name'] ?: 'Blog') ?></span></div>
        <h3><?= e($post['title']) ?></h3>
        <p><?= e(str_limit((string)($post['excerpt'] ?: ''), 120)) ?></p>
        <p style="margin-top:10px;font-size:12px;color:#7a7f75;"><?= e(date('M j, Y', strtotime($post['publish_at'] ?: $post['created_at']))) ?></p>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
    <div class="prose"><p>No blog posts published yet.</p></div>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
