<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$slug = trim((string)($_GET['slug'] ?? ''));
/* Direct blog-post.php?slug= requests: 301 to the clean /blog/<slug>/ URL. */
if ($slug !== '' && strpos((string)($_SERVER['REQUEST_URI'] ?? ''), 'blog-post.php') !== false) {
    header('Location: ' . base_url().'/blog/'.rawurlencode($slug).'/', true, 301);
    exit;
}
$post = db_one("SELECT * FROM blogs WHERE slug=? LIMIT 1", [$slug]);
if (!$post || $post['status']!=='published') { http_response_code(404); $pageTitle='Post not found'; $metaTitle='Not found – '.site_name(); $metaDesc=''; require __DIR__.'/includes/site_top.php'; echo '<div class="page-hero"><div class="container"><h1>Post not found</h1></div></div>'; require __DIR__.'/includes/site_bottom.php'; exit; }
function img_src(string $path): string { if($path==='') return ''; if(preg_match('#^https?://#i',$path)) return $path; if(strpos($path,'images/')===0) return base_url().'/'.ltrim($path,'/'); return uploads_url($path); }
$pageTitle = $post['title'];
$metaTitle = seo_title($post['seo_title'], $post['title'].' – '.site_name());
$metaDesc = meta_desc($post['meta_description'], $post['excerpt'] ?: $post['content']);
$canonical = $post['canonical_url'] ?: (base_url().'/blog/'.rawurlencode($post['slug']).'/');
$ogImage = !empty($post['og_image']) ? img_src($post['og_image']) : (!empty($post['featured_image']) ? img_src($post['featured_image']) : base_url().'/images/hero.jpg');
$ogType = 'article';
$robotsMeta = ($post['index_status']==='noindex'?'noindex,nofollow':'index,follow');
$activeNav = 'blog';
$schema = null;
if (!empty($post['schema_json'])) $schema = json_decode((string)$post['schema_json'], true);
if (!$schema) {
  $schema = ['@context'=>'https://schema.org','@type'=>'Article','headline'=>$post['title'],'description'=>str_limit((string)($post['excerpt'] ?: $post['content']),200),'image'=>$ogImage,'author'=>['@type'=>'Person','name'=>$post['author_name'] ?: site_name()],'publisher'=>['@type'=>'Organization','name'=>site_name(),'logo'=>['@type'=>'ImageObject','url'=>base_url().'/images/logo.png']],'datePublished'=>date('c', strtotime($post['publish_at'] ?: $post['created_at'])),'dateModified'=>date('c', strtotime($post['updated_at'])),'mainEntityOfPage'=>$canonical];
}
$breadcrumb = ['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>base_url().'/'],['@type'=>'ListItem','position'=>2,'name'=>'Blog','item'=>base_url().'/blog/'],['@type'=>'ListItem','position'=>3,'name'=>$post['title'],'item'=>$canonical]]];
$extraHead = '<script type="application/ld+json">'.json_encode($schema, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script><script type="application/ld+json">'.json_encode($breadcrumb, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>';
$related = db_all("SELECT b.id,b.title,b.slug,b.excerpt,b.featured_image,b.featured_alt FROM blogs b JOIN blog_related br ON br.related_blog_id=b.id WHERE br.blog_id=? AND b.status='published' LIMIT 3", [(int)$post['id']]);
require __DIR__ . '/includes/site_top.php';
?>
<section class="page-hero"><div class="container">
  <div class="breadcrumb"><a href="<?= e(base_url()) ?>/">Home</a> / <a href="<?= e(base_url()) ?>/blog/">Blog</a> / <?= e($post['title']) ?></div>
  <div class="eyebrow"><?= e($post['category_name'] ?: 'Blog') ?></div>
  <h1><?= e($post['title']) ?></h1>
  <p>By <?= e($post['author_name'] ?: site_name()) ?> · <?= e(date('F j, Y', strtotime($post['publish_at'] ?: $post['created_at']))) ?></p>
</div></section>
<section class="page-wrap"><div class="container" style="max-width:980px;">
  <article class="prose">
    <?php if(!empty($post['featured_image'])): ?><img src="<?= e(img_src($post['featured_image'])) ?>" alt="<?= e($post['featured_alt'] ?: $post['title']) ?>" style="width:100%;max-height:520px;object-fit:cover;border-radius:12px;margin-bottom:18px;"><?php endif; ?>
    <?php if(!empty($post['excerpt'])): ?><p style="font-size:18px;color:#333;line-height:1.8;"><strong><?= e($post['excerpt']) ?></strong></p><?php endif; ?>
    <?= $post['content'] ?>
  </article>
  <?php if($related): ?>
  <div style="margin-top:30px;">
    <h2 style="font:800 28px/1.2 Montserrat,Arial,sans-serif;">Related Articles</h2>
    <div class="grid-products" style="grid-template-columns:repeat(3,minmax(0,1fr));">
      <?php foreach($related as $r): $img=img_src((string)$r['featured_image']); ?>
      <a class="p-card" href="<?= e(base_url().'/blog/'.rawurlencode((string)$r['slug']).'/') ?>"><?php if($img): ?><img src="<?= e($img) ?>" alt="<?= e($r['featured_alt'] ?: $r['title']) ?>" loading="lazy"><?php endif; ?><div class="p-card-body"><h3><?= e($r['title']) ?></h3><p><?= e(str_limit((string)$r['excerpt'], 100)) ?></p></div></a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/site_bottom.php'; ?>
