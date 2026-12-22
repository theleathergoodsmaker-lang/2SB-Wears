<?php
declare(strict_types=1);
$active = 'categories';
require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$row = $id ? db_one('SELECT * FROM categories WHERE id=?', [$id]) : null;
if ($id && !$row) { flash('error','Category not found.'); redirect(ADMIN_URL.'/categories/'); }

$errors = [];
if (is_post()) {
    csrf_verify();
    $name = trim((string)$_POST['name']);
    $slug = slugify((string)($_POST['slug'] ?: $name));
    $parent_id = (int)($_POST['parent_id'] ?? 0) ?: null;
    $description = trim((string)$_POST['description']);
    $seo_title = trim((string)$_POST['seo_title']);
    $meta_description = trim((string)$_POST['meta_description']);
    $canonical_url = trim((string)$_POST['canonical_url']);
    $og_title = trim((string)$_POST['og_title']);
    $og_description = trim((string)$_POST['og_description']);
    $index_status = ($_POST['index_status'] ?? 'index') === 'noindex' ? 'noindex' : 'index';
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    if ($name === '') $errors[] = 'Name is required.';
    if ($parent_id !== null && $id && in_array($parent_id, category_descendant_ids($id), true)) {
        $errors[] = 'Parent category cannot be this category or one of its subcategories.';
    }
    $exists = db_one('SELECT id FROM categories WHERE slug=? AND id<>?', [$slug, $id]);
    if ($exists) $errors[] = 'Slug already exists.';

    $image = $row['image'] ?? null;
    try {
        if (!empty($_FILES['image']['name'])) {
            $up = upload_image($_FILES['image'], 'categories');
            if ($up) { $image = $up['path']; }
        }
    } catch (Throwable $e) { $errors[] = $e->getMessage(); }
    if (isset($_POST['remove_image']) && $row && $row['image']) { delete_upload($row['image']); $image = null; }

    if (!$errors) {
        if ($row) {
            db_exec('UPDATE categories SET parent_id=?,name=?,slug=?,description=?,image=?,seo_title=?,meta_description=?,canonical_url=?,og_title=?,og_description=?,index_status=?,sort_order=?,status=?,updated_at=? WHERE id=?',
                [$parent_id,$name,$slug,$description,$image,$seo_title,$meta_description,$canonical_url,$og_title,$og_description,$index_status,$sort_order,$status,now_iso(),$id]);
            log_activity('update','category',$id,'Updated category: '.$name);
            flash('success','Category updated.');
        } else {
            $id = db_insert('INSERT INTO categories (parent_id,name,slug,description,image,seo_title,meta_description,canonical_url,og_title,og_description,index_status,sort_order,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$parent_id,$name,$slug,$description,$image,$seo_title,$meta_description,$canonical_url,$og_title,$og_description,$index_status,$sort_order,$status,now_iso(),now_iso()]);
            log_activity('create','category',$id,'Created category: '.$name);
            flash('success','Category created.');
        }
        redirect(ADMIN_URL.'/category-edit/?id='.$id);
    }
    $row = array_merge($row ?: [], $_POST);
    $row['image'] = $image ?? ($row['image'] ?? null);
}

$pageTitle = $row ? 'Edit Category' : 'Add Category';
$pageSub = 'Category details and SEO settings.';
$parentOptions = category_flat_options();
if ($id) { foreach (category_descendant_ids($id) as $excludeId) { unset($parentOptions[$excludeId]); } }
require_once __DIR__ . '/_layout_top.php';
?>
<div class="panel"><div class="panel-head"><div><h2><?= e($pageTitle) ?></h2><p>Fields marked by logic: name is required. Slug auto-generates if blank.</p></div><a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/categories/">Back</a></div>
<div class="panel-body">
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
  <div class="form-grid">
    <div class="field"><label>Name *</label><input type="text" name="name" required value="<?= e((string)($row['name'] ?? '')) ?>"></div>
    <div class="field"><label>URL Slug</label><input type="text" name="slug" value="<?= e((string)($row['slug'] ?? '')) ?>" placeholder="auto-from-name"><div class="hint">Used in category URL.</div></div>
    <div class="field"><label>Parent Category</label><select name="parent_id"><option value="">None (top level)</option><?php foreach($parentOptions as $pid => $popt): ?><option value="<?= (int)$pid ?>" <?= ((int)($row['parent_id'] ?? 0)===(int)$pid)?'selected':'' ?>><?= e((string)$popt['path']) ?></option><?php endforeach; ?></select><div class="hint">Top level = main category. Select a category to make this a subcategory.</div></div>
    <div class="field"><label>Sort Order</label><input type="number" name="sort_order" value="<?= e((string)($row['sort_order'] ?? 0)) ?>"></div>
    <div class="field full"><label>Description</label><textarea name="description"><?= e((string)($row['description'] ?? '')) ?></textarea></div>
    <div class="field"><label>Category Image</label>
      <?php if (!empty($row['image'])): ?><div style="margin-bottom:8px;"><img id="category_image_preview" class="thumb" style="width:120px;height:120px;" src="<?= e(uploads_url($row['image'])) ?>" alt=""></div><label class="checkline"><input type="checkbox" name="remove_image" value="1"> Remove image</label><?php else: ?><img id="category_image_preview" class="thumb" style="width:120px;height:120px;display:none;margin-bottom:8px;" src="" alt=""><?php endif; ?>
      <input type="hidden" name="media_image_path" id="category_media_image_path" value="<?= e((string)($row['image'] ?? '')) ?>">
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:8px;">
        <input type="file" name="image" accept="image/*" style="flex:1;min-width:220px;">
        <button type="button" class="btn btn-outline btn-sm btn-media-pick" data-target="category_media_image_path" data-preview="category_image_preview">Choose from Media</button>
      </div>
      <div class="hint">Upload a new image or choose one from Media Library. JPG/PNG/WebP recommended.</div>
    </div>
    <div class="field"><label>Status</label><select name="status"><option value="active" <?= (($row['status'] ?? 'active')==='active')?'selected':'' ?>>Active</option><option value="inactive" <?= (($row['status'] ?? '')==='inactive')?'selected':'' ?>>Inactive</option></select></div>
  </div>

  <div class="panel" style="margin-top:20px;box-shadow:none;"><div class="panel-head"><div><h2>SEO Settings</h2><p>Search metadata for this category.</p></div></div>
    <div class="panel-body"><div class="form-grid">
      <div class="field full"><label>SEO Title <span id="cat-title-count" class="hint" style="display:inline;margin-left:6px;"></span></label><input type="text" id="cat_seo_title" name="seo_title" value="<?= e((string)($row['seo_title'] ?? '')) ?>"><div class="hint">Recommended 30–65 characters. Put the category + “Manufacturer” near the start.</div></div>
      <div class="field"><label>Canonical URL</label><input type="url" name="canonical_url" value="<?= e((string)($row['canonical_url'] ?? '')) ?>" placeholder="https://..."></div>
      <div class="field"><label>Indexing</label><select name="index_status"><option value="index" <?= (($row['index_status'] ?? 'index')==='index')?'selected':'' ?>>Index, follow</option><option value="noindex" <?= (($row['index_status'] ?? '')==='noindex')?'selected':'' ?>>Noindex, nofollow</option></select></div>
      <div class="field full"><label>Meta Description <span id="cat-meta-count" class="hint" style="display:inline;margin-left:6px;"></span></label><textarea id="cat_meta_desc" name="meta_description" style="min-height:80px;"><?= e((string)($row['meta_description'] ?? '')) ?></textarea><div class="hint">Recommended 120–160 characters, mention OEM / private label supply.</div></div>
      <div class="field full"><label>Google SERP Preview</label>
        <div class="serp-preview">
          <div class="serp-url" id="cat-serp-url"><?= e(base_url()) ?>/category/<?= e((string)($row['slug'] ?? 'category-slug')) ?>/</div>
          <div class="serp-title" id="cat-serp-title"><?= e(trim((string)($row['seo_title'] ?? '')) ?: 'SEO title preview') ?></div>
          <div class="serp-desc" id="cat-serp-desc"><?= e(trim((string)($row['meta_description'] ?? '')) ?: 'Meta description preview will appear here as you type.') ?></div>
        </div>
      </div>
      <div class="field"><label>Open Graph Title</label><input type="text" name="og_title" value="<?= e((string)($row['og_title'] ?? '')) ?>"></div>
      <div class="field full"><label>Open Graph Description</label><textarea name="og_description" style="min-height:70px;"><?= e((string)($row['og_description'] ?? '')) ?></textarea></div>
    </div></div>
  </div>

  <div class="form-actions">
    <button class="btn btn-primary" type="submit">Save Category</button>
    <a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/categories/">Cancel</a>
  </div>
</form>
</div></div>

<script>
(function(){
  var title = document.getElementById('cat_seo_title');
  var meta = document.getElementById('cat_meta_desc');
  var slug = document.querySelector('[name="slug"]');
  var url = document.getElementById('cat-serp-url');
  var st = document.getElementById('cat-serp-title');
  var sd = document.getElementById('cat-serp-desc');
  var tc = document.getElementById('cat-title-count');
  var mc = document.getElementById('cat-meta-count');
  var baseUrl = <?= json_encode(base_url() . '/category/') ?>;
  function paint(el, len, lo, hi){
    el.textContent = len + ' chars';
    el.style.color = (len >= lo && len <= hi) ? '#4f7f0d' : '#b45a2a';
  }
  function refresh(){
    var t = title.value.trim(), m = meta.value.trim(), s = slug.value.trim() || 'category-slug';
    url.textContent = baseUrl + s + '/';
    st.textContent = t || 'SEO title preview';
    sd.textContent = m || 'Meta description preview will appear here as you type.';
    paint(tc, t.length, 30, 65);
    paint(mc, m.length, 120, 160);
  }
  ['input','change'].forEach(function(ev){ [title, meta, slug].forEach(function(el){ el.addEventListener(ev, refresh); }); });
  refresh();
})();
</script>
<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
