<?php
declare(strict_types=1);
$active = 'blogs';
require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$row = $id ? db_one('SELECT * FROM blogs WHERE id=?', [$id]) : null;
if ($id && !$row) { flash('error','Blog post not found.'); redirect(ADMIN_URL.'/blogs/'); }
$errors = [];
if (is_post()) {
    csrf_verify();
    $title = trim((string)$_POST['title']);
    $slug = slugify((string)($_POST['slug'] ?: $title));
    $excerpt = trim((string)$_POST['excerpt']);
    $content = trim((string)$_POST['content']);
    $category_name = trim((string)$_POST['category_name']);
    $author_name = trim((string)$_POST['author_name']);
    $status = $_POST['status'] ?? 'draft'; if(!in_array($status,['draft','published','scheduled'],true)) $status='draft';
    $publish_at = trim((string)$_POST['publish_at']) ?: null;
    if ($status==='published' && !$publish_at) $publish_at = now_iso();
    $seo_title = trim((string)$_POST['seo_title']);
    $meta_description = trim((string)$_POST['meta_description']);
    $canonical_url = trim((string)$_POST['canonical_url']);
    $og_title = trim((string)$_POST['og_title']); $og_description = trim((string)$_POST['og_description']);
    $schema_json = trim((string)$_POST['schema_json']);
    $index_status = ($_POST['index_status'] ?? 'index') === 'noindex' ? 'noindex':'index';
    $featured_alt = trim((string)$_POST['featured_alt']);
    $tags_raw = trim((string)$_POST['tags']);
    $related_ids = array_values(array_filter(array_map('intval', $_POST['related_ids'] ?? []), fn($v)=>$v>0 && $v!==$id));
    if ($title==='') $errors[]='Title is required.';
    $exists = db_one('SELECT id FROM blogs WHERE slug=? AND id<>?', [$slug,$id]);
    if ($exists) $errors[]='Slug already exists.';
    if ($schema_json!==''){ json_decode($schema_json); if(json_last_error()!==JSON_ERROR_NONE) $errors[]='Schema JSON is invalid.'; }

    $featured_image = $row['featured_image'] ?? null;
    try {
        if (!empty($_FILES['featured_image']['name'])) {
            $up = upload_image($_FILES['featured_image'],'blog');
            if ($up) $featured_image = $up['path'];
        } elseif (!empty($_POST['media_featured_image'])) {
            $featured_image = trim((string)$_POST['media_featured_image']);
        }
    } catch(Throwable $e){ $errors[]=$e->getMessage(); }
    if (isset($_POST['remove_featured_image']) && $row && $row['featured_image']) { if(strpos($row['featured_image'],'images/')!==0) delete_upload($row['featured_image']); $featured_image = null; }

    if (!$errors) {
        if ($row) {
            db_exec('UPDATE blogs SET category_name=?,title=?,slug=?,excerpt=?,content=?,featured_image=?,featured_alt=?,author_name=?,status=?,publish_at=?,seo_title=?,meta_description=?,canonical_url=?,og_title=?,og_description=?,schema_json=?,index_status=?,updated_at=? WHERE id=?',
                [$category_name,$title,$slug,$excerpt,$content,$featured_image,$featured_alt,$author_name,$status,$publish_at,$seo_title,$meta_description,$canonical_url,$og_title,$og_description,$schema_json,$index_status,now_iso(),$id]);
            log_activity('update','blog',$id,'Updated blog: '.$title);
            flash('success','Blog post updated.');
        } else {
            $id = db_insert('INSERT INTO blogs (category_name,title,slug,excerpt,content,featured_image,featured_alt,author_name,status,publish_at,seo_title,meta_description,canonical_url,og_title,og_description,schema_json,index_status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$category_name,$title,$slug,$excerpt,$content,$featured_image,$featured_alt,$author_name,$status,$publish_at,$seo_title,$meta_description,$canonical_url,$og_title,$og_description,$schema_json,$index_status,now_iso(),now_iso()]);
            log_activity('create','blog',$id,'Created blog: '.$title);
            flash('success','Blog post created.');
        }
        // tags
        db_exec('DELETE FROM blog_tag_map WHERE blog_id=?', [$id]);
        $tags = array_values(array_filter(array_map('trim', preg_split('/,/', $tags_raw) ?: [])));
        foreach ($tags as $t) {
            $ts = slugify($t);
            $tag = db_one('SELECT id FROM blog_tags WHERE slug=?', [$ts]);
            $tid = $tag ? (int)$tag['id'] : db_insert('INSERT INTO blog_tags (name,slug) VALUES (?,?)', [$t,$ts]);
            db_exec('INSERT IGNORE INTO blog_tag_map (blog_id,tag_id) VALUES (?,?)', [$id,$tid]);
        }
        db_exec('DELETE FROM blog_related WHERE blog_id=?', [$id]);
        foreach ($related_ids as $rid) db_exec('INSERT IGNORE INTO blog_related (blog_id,related_blog_id) VALUES (?,?)', [$id,$rid]);
        redirect(ADMIN_URL.'/blog-edit/?id='.$id);
    }
    $row = array_merge($row ?: [], $_POST);
    $row['featured_image'] = $featured_image ?? ($row['featured_image'] ?? null);
}

$pageTitle = $row ? 'Edit Blog Post' : 'Add Blog Post';
$pageSub = 'Blog content, SEO and publishing controls.';
$allBlogs = db_all('SELECT id,title FROM blogs WHERE id<>? ORDER BY title ASC', [$id]);
$related = $id ? array_column(db_all('SELECT related_blog_id FROM blog_related WHERE blog_id=?', [$id]), 'related_blog_id') : [];
$tagsVal = '';
if ($id) { $tagsVal = implode(', ', array_column(db_all('SELECT t.name FROM blog_tags t JOIN blog_tag_map m ON m.tag_id=t.id WHERE m.blog_id=? ORDER BY t.name', [$id]), 'name')); }
require_once __DIR__ . '/_layout_top.php';
$seoChecks = [
  ['ok'=>trim((string)($row['seo_title'] ?? ''))!=='','label'=>'SEO title is set'],
  ['ok'=>trim((string)($row['meta_description'] ?? ''))!=='','label'=>'Meta description is set'],
  ['ok'=>trim((string)($row['slug'] ?? ''))!=='','label'=>'SEO-friendly slug is set'],
  ['ok'=>trim((string)($row['content'] ?? ''))!=='','label'=>'Content is not empty'],
  ['ok'=>!empty($row['featured_image']),'label'=>'Featured image is set'],
  ['ok'=>trim((string)($row['featured_alt'] ?? ''))!=='','label'=>'Featured image ALT text is set'],
];
$seoScore = (int)round((count(array_filter($seoChecks,fn($c)=>$c['ok']))/count($seoChecks))*100);
?>
<div class="split"><div>
<div class="panel"><div class="panel-head"><div><h2><?= e($pageTitle) ?></h2><p>Write and optimize blog content.</p></div><a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/blogs/">Back</a></div>
<div class="panel-body">
<?php foreach($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" id="blogForm">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
  <div class="form-grid">
    <div class="field full"><label>Title *</label><input type="text" name="title" required value="<?= e((string)($row['title'] ?? '')) ?>"></div>
    <div class="field"><label>Slug</label><input type="text" name="slug" value="<?= e((string)($row['slug'] ?? '')) ?>"></div>
    <div class="field"><label>Category / Topic</label><input type="text" name="category_name" value="<?= e((string)($row['category_name'] ?? '')) ?>"></div>
    <div class="field"><label>Author</label><input type="text" name="author_name" value="<?= e((string)($row['author_name'] ?? ($admin['name'] ?? ''))) ?>"></div>
    <div class="field"><label>Status</label><select name="status"><?php foreach(['draft','published','scheduled'] as $s): ?><option value="<?= $s ?>" <?= (($row['status'] ?? 'draft')===$s)?'selected':'' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Publish Date</label><input type="datetime-local" name="publish_at" value="<?= e(!empty($row['publish_at']) ? date('Y-m-d\TH:i', strtotime((string)$row['publish_at'])) : '') ?>"></div>
    <div class="field"><label>Tags (comma separated)</label><input type="text" name="tags" value="<?= e($tagsVal) ?>" placeholder="leather, manufacturing, OEM"></div>
    <div class="field full"><label>Excerpt</label><textarea name="excerpt" style="min-height:80px;"><?= e((string)($row['excerpt'] ?? '')) ?></textarea></div>

    <div class="field full"><label>Content (Rich Editor)</label>
      <div style="border:1px solid #d8ddd2;border-radius:10px;overflow:hidden;background:#fff;">
        <div style="display:flex;gap:6px;flex-wrap:wrap;padding:8px;border-bottom:1px solid #e6e9e2;background:#fafbf8;">
          <button type="button" class="btn btn-outline btn-sm" onclick="rtCmd('bold')"><b>B</b></button>
          <button type="button" class="btn btn-outline btn-sm" onclick="rtCmd('italic')"><i>I</i></button>
          <button type="button" class="btn btn-outline btn-sm" onclick="rtCmd('formatBlock','H2')">H2</button>
          <button type="button" class="btn btn-outline btn-sm" onclick="rtCmd('formatBlock','H3')">H3</button>
          <button type="button" class="btn btn-outline btn-sm" onclick="rtCmd('insertUnorderedList')">List</button>
          <button type="button" class="btn btn-outline btn-sm" onclick="rtLink()">Link</button>
          <button type="button" class="btn btn-outline btn-sm" onclick="rtCmd('removeFormat')">Clear</button>
        </div>
        <div id="rtEditor" contenteditable="true" style="min-height:280px;padding:14px;outline:none;font-size:14px;line-height:1.7;"><?= $row['content'] ?? '' ?></div>
      </div>
      <textarea name="content" id="rtHidden" style="display:none;"><?= e((string)($row['content'] ?? '')) ?></textarea>
      <div class="hint">Use H2/H3 headings, internal links, and clear B2B-focused content.</div>
    </div>

    <div class="field"><label>Featured Image</label><?php if(!empty($row['featured_image'])): ?><div style="margin-bottom:8px;"><img id="blog_featured_preview" class="thumb" style="width:140px;height:90px;object-fit:cover;" src="<?= e(uploads_url($row['featured_image'])) ?>" alt=""></div><label class="checkline"><input type="checkbox" name="remove_featured_image" value="1"> Remove image</label><?php else: ?><img id="blog_featured_preview" class="thumb" style="width:140px;height:90px;object-fit:cover;display:none;margin-bottom:8px;" src="" alt=""><?php endif; ?><input type="hidden" name="media_featured_image" id="blog_media_featured_image" value="<?= e((string)($row['featured_image'] ?? '')) ?>"><div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:8px;"><input type="file" name="featured_image" accept="image/*" style="flex:1;min-width:220px;"><button type="button" class="btn btn-outline btn-sm btn-media-pick" data-target="blog_media_featured_image" data-preview="blog_featured_preview">Choose from Media</button></div></div>
    <div class="field"><label>Featured Image ALT Text</label><input type="text" name="featured_alt" value="<?= e((string)($row['featured_alt'] ?? '')) ?>"></div>
  </div>

  <div class="panel" style="margin-top:20px;box-shadow:none;"><div class="panel-head"><div><h2>Related Posts</h2></div></div>
    <div class="panel-body"><select name="related_ids[]" multiple size="5" style="min-height:130px;width:100%;"><?php foreach($allBlogs as $b): ?><option value="<?= (int)$b['id'] ?>" <?= in_array((int)$b['id'], array_map('intval',$related), true)?'selected':'' ?>><?= e($b['title']) ?></option><?php endforeach; ?></select></div>
  </div>

  <div class="panel" style="margin-top:20px;box-shadow:none;"><div class="panel-head"><div><h2>SEO</h2></div></div>
    <div class="panel-body"><div class="form-grid">
      <div class="field"><label>SEO Title</label><input type="text" name="seo_title" value="<?= e((string)($row['seo_title'] ?? '')) ?>"></div>
      <div class="field"><label>Canonical URL</label><input type="url" name="canonical_url" value="<?= e((string)($row['canonical_url'] ?? '')) ?>"></div>
      <div class="field full"><label>Meta Description</label><textarea name="meta_description" style="min-height:80px;"><?= e((string)($row['meta_description'] ?? '')) ?></textarea></div>
      <div class="field"><label>OG Title</label><input type="text" name="og_title" value="<?= e((string)($row['og_title'] ?? '')) ?>"></div>
      <div class="field"><label>Indexing</label><select name="index_status"><option value="index" <?= (($row['index_status'] ?? 'index')==='index')?'selected':'' ?>>Index</option><option value="noindex" <?= (($row['index_status'] ?? '')==='noindex')?'selected':'' ?>>Noindex</option></select></div>
      <div class="field full"><label>OG Description</label><textarea name="og_description" style="min-height:70px;"><?= e((string)($row['og_description'] ?? '')) ?></textarea></div>
      <div class="field full"><label>Article Schema JSON-LD (optional override)</label><textarea name="schema_json" style="min-height:110px;font-family:ui-monospace,Consolas,monospace;font-size:12px;"><?= e((string)($row['schema_json'] ?? '')) ?></textarea><div class="hint">Leave blank to auto-generate basic Article schema.</div></div>
    </div></div>
  </div>

  <div class="form-actions">
    <button class="btn btn-primary" type="submit">Save Blog Post</button>
    <a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/blogs/">Cancel</a>
    <?php if($id): ?><a class="btn btn-outline" href="<?= e(base_url()) ?>/blog/<?= e((string)$row['slug']) ?>/" target="_blank">View on site</a><?php endif; ?>
  </div>
</form>
</div></div>
</div>
<div>
  <div class="panel"><div class="panel-head"><div><h2>SEO Checklist</h2></div></div><div class="panel-body">
    <div class="seo-score"><?= $seoScore ?>%</div>
    <ul class="seo-list"><?php foreach($seoChecks as $c): ?><li style="color:<?= $c['ok']?'#4f7f0d':'#b45a2a' ?>;"><?= $c['ok']?'✓':'•' ?> <?= e($c['label']) ?></li><?php endforeach; ?></ul>
  </div></div>
</div></div>
<script>
function rtCmd(cmd,val=null){ document.execCommand(cmd,false,val); document.getElementById('rtEditor').focus(); }
function rtLink(){ const url = prompt('Enter URL (https://...)'); if(url) rtCmd('createLink', url); }
document.getElementById('blogForm').addEventListener('submit', function(){ document.getElementById('rtHidden').value = document.getElementById('rtEditor').innerHTML; });
</script>
<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
