<?php
declare(strict_types=1);
$active = 'pages';
require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$slugQ = trim((string)($_GET['slug'] ?? ''));
$row = $id ? db_one('SELECT * FROM pages WHERE id=?', [$id]) : ($slugQ ? db_one('SELECT * FROM pages WHERE slug=?', [$slugQ]) : null);
if ($row) $id = (int)$row['id'];
$errors = [];
if (is_post()) {
    csrf_verify();
    $name = trim((string)$_POST['name']); $slug = slugify((string)($_POST['slug'] ?: $name));
    $title = trim((string)$_POST['title']); $content = trim((string)$_POST['content']);
    $seo_title = trim((string)$_POST['seo_title']); $meta_description = trim((string)$_POST['meta_description']);
    $canonical_url = trim((string)$_POST['canonical_url']); $og_title = trim((string)$_POST['og_title']); $og_description = trim((string)$_POST['og_description']);
    $schema_json = trim((string)$_POST['schema_json']); $index_status = ($_POST['index_status'] ?? 'index')==='noindex'?'noindex':'index';
    if ($name==='') $errors[]='Name is required.';
    if ($title==='') $errors[]='Title is required.';
    $exists = db_one('SELECT id FROM pages WHERE slug=? AND id<>?', [$slug,$id]);
    if ($exists) $errors[]='Slug already exists.';
    if ($schema_json!==''){ json_decode($schema_json); if(json_last_error()!==JSON_ERROR_NONE) $errors[]='Schema JSON is invalid.'; }
    $featured_image = $row['featured_image'] ?? null;
    try {
        if(!empty($_FILES['featured_image']['name'])) { $up = upload_image($_FILES['featured_image'],'pages'); if($up) $featured_image=$up['path']; }
        elseif(!empty($_POST['media_featured_image'])) { $featured_image = trim((string)$_POST['media_featured_image']); }
    } catch(Throwable $e){ $errors[]=$e->getMessage(); }
    if (isset($_POST['remove_featured_image']) && $row && $row['featured_image']) { if(strpos($row['featured_image'],'images/')!==0) delete_upload($row['featured_image']); $featured_image=null; }
    if (!$errors) {
        if ($row) {
            db_exec('UPDATE pages SET name=?,slug=?,title=?,content=?,featured_image=?,seo_title=?,meta_description=?,canonical_url=?,og_title=?,og_description=?,schema_json=?,index_status=?,updated_at=? WHERE id=?',
                [$name,$slug,$title,$content,$featured_image,$seo_title,$meta_description,$canonical_url,$og_title,$og_description,$schema_json,$index_status,now_iso(),$id]);
            log_activity('update','page',$id,'Updated page: '.$name);
            flash('success','Page updated.');
        } else {
            $id = db_insert('INSERT INTO pages (name,slug,title,content,featured_image,seo_title,meta_description,canonical_url,og_title,og_description,schema_json,index_status,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$name,$slug,$title,$content,$featured_image,$seo_title,$meta_description,$canonical_url,$og_title,$og_description,$schema_json,$index_status,now_iso()]);
            log_activity('create','page',$id,'Created page: '.$name);
            flash('success','Page created.');
        }
        redirect(ADMIN_URL.'/page-edit/?id='.$id);
    }
    $row = array_merge($row ?: [], $_POST); $row['featured_image']=$featured_image ?? ($row['featured_image'] ?? null);
}
$pageTitle = $row ? 'Edit Page' : 'Add Page';
$pageSub = 'Manage page content and SEO.';
require_once __DIR__ . '/_layout_top.php';
?>
<div class="panel"><div class="panel-head"><div><h2><?= e($pageTitle) ?></h2><p>Content and SEO settings for this page.</p></div><a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/pages/">Back</a></div>
<div class="panel-body">
<?php foreach($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
  <div class="form-grid">
    <div class="field"><label>Page Name *</label><input type="text" name="name" required value="<?= e((string)($row['name'] ?? '')) ?>"></div>
    <div class="field"><label>Slug *</label><input type="text" name="slug" value="<?= e((string)($row['slug'] ?? '')) ?>"></div>
    <div class="field full"><label>Page Title (H1) *</label><input type="text" name="title" required value="<?= e((string)($row['title'] ?? '')) ?>"></div>
    <div class="field full"><label>Content (HTML allowed)</label><textarea name="content" class="content-editor"><?= e((string)($row['content'] ?? '')) ?></textarea></div>
    <div class="field"><label>Featured Image</label><?php if(!empty($row['featured_image'])): ?><div style="margin-bottom:8px;"><img class="thumb" style="width:140px;height:90px;object-fit:cover;" src="<?= e(uploads_url($row['featured_image'])) ?>" alt=""></div><label class="checkline"><input type="checkbox" name="remove_featured_image" value="1"> Remove</label><?php endif; ?><input type="file" name="featured_image" accept="image/*"></div>
    <div class="field"><label>Indexing</label><select name="index_status"><option value="index" <?= (($row['index_status'] ?? 'index')==='index')?'selected':'' ?>>Index</option><option value="noindex" <?= (($row['index_status'] ?? '')==='noindex')?'selected':'' ?>>Noindex</option></select></div>
  </div>
  <div class="panel" style="margin-top:20px;box-shadow:none;"><div class="panel-head"><div><h2>SEO</h2></div></div><div class="panel-body"><div class="form-grid">
    <div class="field"><label>SEO Title</label><input type="text" name="seo_title" value="<?= e((string)($row['seo_title'] ?? '')) ?>"></div>
    <div class="field"><label>Canonical URL</label><input type="url" name="canonical_url" value="<?= e((string)($row['canonical_url'] ?? '')) ?>"></div>
    <div class="field full"><label>Meta Description</label><textarea name="meta_description" style="min-height:80px;"><?= e((string)($row['meta_description'] ?? '')) ?></textarea></div>
    <div class="field"><label>OG Title</label><input type="text" name="og_title" value="<?= e((string)($row['og_title'] ?? '')) ?>"></div>
    <div class="field"><label>OG Description</label><textarea name="og_description" style="min-height:70px;"><?= e((string)($row['og_description'] ?? '')) ?></textarea></div>
    <div class="field full"><label>Schema JSON-LD (optional)</label><textarea name="schema_json" style="min-height:100px;font-family:ui-monospace,Consolas,monospace;font-size:12px;"><?= e((string)($row['schema_json'] ?? '')) ?></textarea></div>
  </div></div></div>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Save Page</button><a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/pages/">Cancel</a></div>
</form>
</div></div>
<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
