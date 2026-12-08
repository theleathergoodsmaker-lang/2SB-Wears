<?php
declare(strict_types=1);
$active = 'products';
require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$row = $id ? db_one('SELECT * FROM products WHERE id=?', [$id]) : null;
if ($id && !$row) { flash('error','Product not found.'); redirect(ADMIN_URL.'/products/'); }

$errors = [];
if (is_post()) {
    csrf_verify();
    $name = trim((string)$_POST['name']);
    $slug = slugify((string)($_POST['slug'] ?: $name));
    $category_id = (int)($_POST['category_id'] ?? 0) ?: null;
    $short_description = trim((string)$_POST['short_description']);
    $description = trim((string)$_POST['description']);
    $features = trim((string)$_POST['features']);
    $materials = trim((string)$_POST['materials']);
    $colors = trim((string)$_POST['colors']);
    $customization_options = trim((string)$_POST['customization_options']);
    $moq = trim((string)$_POST['moq']);
    $oem_private_label = trim((string)$_POST['oem_private_label']);
    $status = $_POST['status'] ?? 'draft';
    if (!in_array($status,['draft','published','scheduled'],true)) $status='draft';
    $publish_at = trim((string)$_POST['publish_at']) ?: null;
    if ($status === 'published' && !$publish_at) $publish_at = now_iso();
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $seo_title = trim((string)$_POST['seo_title']);
    $meta_description = trim((string)$_POST['meta_description']);
    $canonical_url = trim((string)$_POST['canonical_url']);
    $og_title = trim((string)$_POST['og_title']);
    $og_description = trim((string)$_POST['og_description']);
    $schema_json = trim((string)$_POST['schema_json']);
    $index_status = ($_POST['index_status'] ?? 'index') === 'noindex' ? 'noindex' : 'index';
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $related_ids = array_values(array_filter(array_map('intval', $_POST['related_ids'] ?? []), fn($v)=>$v>0 && $v!==$id));

    if ($name === '') $errors[] = 'Product name is required.';
    $exists = db_one('SELECT id FROM products WHERE slug=? AND id<>?', [$slug, $id]);
    if ($exists) $errors[] = 'Slug already exists.';
    if ($schema_json !== '') { json_decode($schema_json); if (json_last_error() !== JSON_ERROR_NONE) $errors[] = 'Schema JSON is invalid.'; }

    if (!$errors) {
        if ($row) {
            db_exec('UPDATE products SET category_id=?,name=?,slug=?,short_description=?,description=?,features=?,materials=?,colors=?,customization_options=?,moq=?,oem_private_label=?,status=?,publish_at=?,is_featured=?,seo_title=?,meta_description=?,canonical_url=?,og_title=?,og_description=?,schema_json=?,index_status=?,sort_order=?,updated_at=? WHERE id=?',
                [$category_id,$name,$slug,$short_description,$description,$features,$materials,$colors,$customization_options,$moq,$oem_private_label,$status,$publish_at,$is_featured,$seo_title,$meta_description,$canonical_url,$og_title,$og_description,$schema_json,$index_status,$sort_order,now_iso(),$id]);
            log_activity('update','product',$id,'Updated product: '.$name);
            flash('success','Product updated.');
        } else {
            $id = db_insert('INSERT INTO products (category_id,name,slug,short_description,description,features,materials,colors,customization_options,moq,oem_private_label,status,publish_at,is_featured,seo_title,meta_description,canonical_url,og_title,og_description,schema_json,index_status,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$category_id,$name,$slug,$short_description,$description,$features,$materials,$colors,$customization_options,$moq,$oem_private_label,$status,$publish_at,$is_featured,$seo_title,$meta_description,$canonical_url,$og_title,$og_description,$schema_json,$index_status,$sort_order,now_iso(),now_iso()]);
            log_activity('create','product',$id,'Created product: '.$name);
            flash('success','Product created.');
        }

        // existing image updates
        $imgIds = $_POST['img_id'] ?? [];
        foreach ($imgIds as $i => $imgId) {
            $imgId = (int)$imgId;
            $alt = trim((string)($_POST['img_alt'][$i] ?? ''));
            $sort = (int)($_POST['img_sort'][$i] ?? 0);
            $del = isset($_POST['img_delete']) && in_array((string)$imgId, (array)$_POST['img_delete'], true);
            $imgRow = db_one('SELECT * FROM product_images WHERE id=? AND product_id=?', [$imgId,$id]);
            if (!$imgRow) continue;
            if ($del) {
                if (strpos($imgRow['image_path'], 'images/') !== 0) delete_upload($imgRow['image_path']);
                db_exec('DELETE FROM product_images WHERE id=?', [$imgId]);
            } else {
                db_exec('UPDATE product_images SET alt_text=?, sort_order=? WHERE id=?', [$alt,$sort,$imgId]);
            }
        }
        $primary = (int)($_POST['primary_image'] ?? 0);
        if ($primary > 0) {
            db_exec('UPDATE product_images SET is_primary=0 WHERE product_id=?', [$id]);
            db_exec('UPDATE product_images SET is_primary=1 WHERE id=? AND product_id=?', [$primary,$id]);
        }
        // new uploads
        if (!empty($_FILES['new_images']['name']) && is_array($_FILES['new_images']['name'])) {
            $count = count($_FILES['new_images']['name']);
            for ($i=0; $i<$count; $i++) {
                if (($_FILES['new_images']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                $file = ['name'=>$_FILES['new_images']['name'][$i],'type'=>$_FILES['new_images']['type'][$i],'tmp_name'=>$_FILES['new_images']['tmp_name'][$i],'error'=>$_FILES['new_images']['error'][$i],'size'=>$_FILES['new_images']['size'][$i]];
                try {
                    $up = upload_image($file, 'products');
                    if ($up) {
                        $isPrimary = (int)db_scalar('SELECT COUNT(*) FROM product_images WHERE product_id=? AND is_primary=1', [$id]) === 0 ? 1 : 0;
                        db_insert('INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (?,?,?,?,?)', [$id,$up['path'],$name, $i, $isPrimary]);
                    }
                } catch (Throwable $e) { flash('error','Image upload: '.$e->getMessage()); }
            }
        }
        // selected from media library
        $mediaGallery = $_POST['media_gallery_paths'] ?? [];
        if (is_array($mediaGallery)) {
            foreach ($mediaGallery as $mi => $mpath) {
                $mpath = trim((string)$mpath);
                if ($mpath === '') continue;
                $exists = db_one('SELECT id FROM product_images WHERE product_id=? AND image_path=? LIMIT 1', [$id, $mpath]);
                if ($exists) continue;
                $isPrimary = (int)db_scalar('SELECT COUNT(*) FROM product_images WHERE product_id=? AND is_primary=1', [$id]) === 0 ? 1 : 0;
                db_insert('INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (?,?,?,?,?)', [$id,$mpath,$name, 100+$mi, $isPrimary]);
            }
        }
        // ensure one primary
        $hasPrimary = (int)db_scalar('SELECT COUNT(*) FROM product_images WHERE product_id=? AND is_primary=1', [$id]);
        if ($hasPrimary === 0) {
            $first = db_one('SELECT id FROM product_images WHERE product_id=? ORDER BY sort_order ASC, id ASC LIMIT 1', [$id]);
            if ($first) db_exec('UPDATE product_images SET is_primary=1 WHERE id=?', [(int)$first['id']]);
        }

        db_exec('DELETE FROM product_related WHERE product_id=?', [$id]);
        foreach ($related_ids as $rid) { db_exec('INSERT IGNORE INTO product_related (product_id,related_product_id) VALUES (?,?)', [$id,$rid]); }

        redirect(ADMIN_URL.'/product-edit/?id='.$id);
    }
    $row = array_merge($row ?: [], $_POST);
}

$pageTitle = $row ? 'Edit Product' : 'Add Product';
$pageSub = 'Product details, B2B options, images and SEO.';
$categories = db_all('SELECT id,name FROM categories ORDER BY sort_order ASC, name ASC');
$allProducts = db_all('SELECT id,name FROM products WHERE id<>? ORDER BY name ASC', [$id]);
$images = $id ? db_all('SELECT * FROM product_images WHERE product_id=? ORDER BY is_primary DESC, sort_order ASC, id ASC', [$id]) : [];
$related = $id ? array_column(db_all('SELECT related_product_id FROM product_related WHERE product_id=?', [$id]), 'related_product_id') : [];
require_once __DIR__ . '/_layout_top.php';

// SEO checklist
$seoChecks = [];
$seoChecks[] = ['ok'=>trim((string)($row['seo_title'] ?? ''))!=='', 'label'=>'SEO title is set'];
$seoChecks[] = ['ok'=>trim((string)($row['meta_description'] ?? ''))!=='', 'label'=>'Meta description is set'];
$seoChecks[] = ['ok'=>trim((string)($row['slug'] ?? ''))!=='', 'label'=>'SEO-friendly slug is set'];
$seoChecks[] = ['ok'=>trim((string)($row['short_description'] ?? ''))!=='', 'label'=>'Short description is set'];
$seoChecks[] = ['ok'=>count($images)>0, 'label'=>'Product has at least one image'];
$seoChecks[] = ['ok'=>count(array_filter($images, fn($im)=>trim((string)$im['alt_text'])!=='')) === count($images) && count($images)>0, 'label'=>'All product images have ALT text'];
$seoScore = count($images) === 0 ? (int)round((count(array_filter($seoChecks,fn($c)=>$c['ok']))/max(1,count($seoChecks)))*100) : (int)round((count(array_filter($seoChecks,fn($c)=>$c['ok']))/count($seoChecks))*100);
?>
<div class="split">
<div>
<div class="panel"><div class="panel-head"><div><h2><?= e($pageTitle) ?></h2><p>Complete product data for frontend and B2B buyers.</p></div><a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/products/">Back</a></div>
<div class="panel-body">
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
  <div class="form-grid">
    <div class="field"><label>Product Name *</label><input type="text" name="name" required value="<?= e((string)($row['name'] ?? '')) ?>"></div>
    <div class="field"><label>URL Slug</label><input type="text" name="slug" value="<?= e((string)($row['slug'] ?? '')) ?>" placeholder="auto-from-name"></div>
    <div class="field"><label>Category</label><select name="category_id"><option value="">— Select —</option><?php foreach($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= ((int)($row['category_id'] ?? 0)===(int)$c['id'])?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Status</label><select name="status"><?php foreach(['draft','published','scheduled'] as $s): ?><option value="<?= $s ?>" <?= (($row['status'] ?? 'draft')===$s)?'selected':'' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Publish Date (for scheduled)</label><input type="datetime-local" name="publish_at" value="<?= e(!empty($row['publish_at']) ? date('Y-m-d\TH:i', strtotime((string)$row['publish_at'])) : '') ?>"></div>
    <div class="field"><label>Sort Order</label><input type="number" name="sort_order" value="<?= e((string)($row['sort_order'] ?? 0)) ?>"></div>
    <div class="field full"><label>Short Description</label><textarea name="short_description" style="min-height:80px;"><?= e((string)($row['short_description'] ?? '')) ?></textarea></div>
    <div class="field full"><label>Full Description (HTML allowed)</label><textarea name="description" class="content-editor"><?= e((string)($row['description'] ?? '')) ?></textarea></div>
    <div class="field full"><label>Features / Specifications (one per line)</label><textarea name="features" style="min-height:120px;"><?= e((string)($row['features'] ?? '')) ?></textarea></div>
    <div class="field"><label>Materials</label><input type="text" name="materials" value="<?= e((string)($row['materials'] ?? '')) ?>" placeholder="Cowhide, kangaroo leather..."></div>
    <div class="field"><label>Colors</label><input type="text" name="colors" value="<?= e((string)($row['colors'] ?? '')) ?>" placeholder="Black, White, Custom"></div>
    <div class="field"><label>Customization Options</label><input type="text" name="customization_options" value="<?= e((string)($row['customization_options'] ?? '')) ?>" placeholder="Logo, labels, packaging, sizing..."></div>
    <div class="field"><label>MOQ (Minimum Order Quantity)</label><input type="text" name="moq" value="<?= e((string)($row['moq'] ?? '')) ?>" placeholder="e.g. 20 pcs"></div>
    <div class="field"><label>OEM / Private Label</label><input type="text" name="oem_private_label" value="<?= e((string)($row['oem_private_label'] ?? '')) ?>" placeholder="Available / Not available / details"></div>
    <div class="field"><label class="checkline" style="margin-top:28px;"><input type="checkbox" name="is_featured" value="1" <?= !empty($row['is_featured'])?'checked':'' ?>> Featured product</label></div>
  </div>

  <div class="panel" style="margin-top:20px;box-shadow:none;"><div class="panel-head"><div><h2>Product Images</h2><p>Upload multiple images. Set ALT text and primary image.</p></div></div>
    <div class="panel-body">
      <?php if ($images): ?>
      <div class="table-wrap"><table><thead><tr><th>Image</th><th>ALT Text</th><th>Sort</th><th>Primary</th><th>Delete</th></tr></thead><tbody>
        <?php foreach ($images as $i=>$im): ?>
        <tr>
          <td><img class="thumb" src="<?= e(uploads_url($im['image_path'])) ?>" alt=""></td>
          <td><input type="hidden" name="img_id[]" value="<?= (int)$im['id'] ?>"><input type="text" name="img_alt[]" value="<?= e((string)$im['alt_text']) ?>" placeholder="Describe image"></td>
          <td style="width:90px;"><input type="number" name="img_sort[]" value="<?= (int)$im['sort_order'] ?>"></td>
          <td><label class="checkline"><input type="radio" name="primary_image" value="<?= (int)$im['id'] ?>" <?= $im['is_primary']?'checked':'' ?>> Primary</label></td>
          <td><label class="checkline"><input type="checkbox" name="img_delete[]" value="<?= (int)$im['id'] ?>"> Remove</label></td>
        </tr>
        <?php endforeach; ?>
      </tbody></table></div>
      <?php else: ?><p class="muted">No images yet.</p><?php endif; ?>
      <div class="field mt-16"><label>Add Images</label>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:8px;">
        <input type="file" name="new_images[]" accept="image/*" multiple style="flex:1;min-width:220px;">
        <button type="button" class="btn btn-outline btn-sm btn-media-pick" data-mode="multi" data-gallery="product_media_gallery_picks">Choose from Media</button>
      </div>
      <div id="product_media_gallery_picks"></div>
      <div class="hint">Upload new images or choose existing ones from Media Library. Use descriptive ALT text for SEO.</div>
    </div>
    </div>
  </div>

  <div class="panel" style="margin-top:20px;box-shadow:none;"><div class="panel-head"><div><h2>Related Products</h2><p>Select related products to show on product page.</p></div></div>
    <div class="panel-body"><div class="form-grid">
      <div class="field full"><label>Related products</label>
        <select name="related_ids[]" multiple size="6" style="min-height:140px;">
          <?php foreach($allProducts as $p): ?><option value="<?= (int)$p['id'] ?>" <?= in_array((int)$p['id'], array_map('intval',$related), true)?'selected':'' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
        </select><div class="hint">Hold Ctrl/Cmd to select multiple.</div>
      </div>
    </div></div>
  </div>

  <div class="panel" style="margin-top:20px;box-shadow:none;"><div class="panel-head"><div><h2>SEO & Structured Data</h2><p>Meta tags, indexing and schema.</p></div></div>
    <div class="panel-body"><div class="form-grid">
      <div class="field"><label>SEO Title</label><input type="text" name="seo_title" value="<?= e((string)($row['seo_title'] ?? '')) ?>"></div>
      <div class="field"><label>Canonical URL</label><input type="url" name="canonical_url" value="<?= e((string)($row['canonical_url'] ?? '')) ?>"></div>
      <div class="field full"><label>Meta Description</label><textarea name="meta_description" style="min-height:80px;"><?= e((string)($row['meta_description'] ?? '')) ?></textarea></div>
      <div class="field"><label>OG Title</label><input type="text" name="og_title" value="<?= e((string)($row['og_title'] ?? '')) ?>"></div>
      <div class="field"><label>Indexing</label><select name="index_status"><option value="index" <?= (($row['index_status'] ?? 'index')==='index')?'selected':'' ?>>Index</option><option value="noindex" <?= (($row['index_status'] ?? '')==='noindex')?'selected':'' ?>>Noindex</option></select></div>
      <div class="field full"><label>OG Description</label><textarea name="og_description" style="min-height:70px;"><?= e((string)($row['og_description'] ?? '')) ?></textarea></div>
      <div class="field full"><label>Product Schema JSON-LD (optional override)</label><textarea name="schema_json" style="min-height:120px;font-family:ui-monospace,Consolas,monospace;font-size:12px;"><?= e((string)($row['schema_json'] ?? '')) ?></textarea><div class="hint">Leave blank to auto-generate basic Product schema. Do not add fake ratings/reviews.</div></div>
    </div></div>
  </div>

  <div class="form-actions">
    <button class="btn btn-primary" type="submit">Save Product</button>
    <a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/products/">Cancel</a>
    <?php if ($id): ?><a class="btn btn-outline" href="<?= e(base_url()) ?>/product/<?= e((string)$row['slug']) ?>/" target="_blank">View on site</a><?php endif; ?>
  </div>
</form>
</div></div>
</div>

<div>
  <div class="panel"><div class="panel-head"><div><h2>SEO Checklist</h2><p>Actionable product SEO status.</p></div></div>
    <div class="panel-body">
      <div class="seo-score"><?= $seoScore ?>%</div>
      <div class="muted" style="font-size:12px;margin-bottom:8px;">SEO score (basic checks)</div>
      <ul class="seo-list"><?php foreach($seoChecks as $c): ?><li style="color:<?= $c['ok']?'#4f7f0d':'#b45a2a' ?>;"><?= $c['ok']?'✓':'•' ?> <?= e($c['label']) ?></li><?php endforeach; ?></ul>
    </div>
  </div>
  <div class="panel"><div class="panel-head"><div><h2>B2B Notes</h2></div></div>
    <div class="panel-body muted" style="font-size:12px;">
      <p style="margin-top:0;">This is a B2B product. Keep pricing hidden and use MOQ / OEM / inquiry options.</p>
      <p class="mb-0">Recommended: unique meta title + description, clear specs, ALT text on all images, and canonical URL if needed.</p>
    </div>
  </div>
</div>
</div>
<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
