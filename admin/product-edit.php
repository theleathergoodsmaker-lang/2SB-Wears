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
    $price = trim((string)($_POST['price'] ?? ''));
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
    $focus_keyword = trim((string)($_POST['focus_keyword'] ?? ''));
    // FAQ repeater -> JSON
    $faqRows = [];
    $faqQ = $_POST['faq_q'] ?? [];
    $faqA = $_POST['faq_a'] ?? [];
    if (is_array($faqQ)) {
        foreach ($faqQ as $fi => $fq) {
            $fq = trim((string)$fq);
            $fa = trim((string)($faqA[$fi] ?? ''));
            if ($fq !== '' && $fa !== '') $faqRows[] = ['q' => $fq, 'a' => $fa];
        }
    }
    $faq_json = $faqRows ? json_encode($faqRows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
    $related_ids = array_values(array_filter(array_map('intval', $_POST['related_ids'] ?? []), fn($v)=>$v>0 && $v!==$id));

    if ($name === '') $errors[] = 'Product name is required.';
    if (mb_strlen($price) > 80) $errors[] = 'Price (internal) must be 80 characters or fewer.';
    $exists = db_one('SELECT id FROM products WHERE slug=? AND id<>?', [$slug, $id]);
    if ($exists) $errors[] = 'Slug already exists.';
    if ($schema_json !== '') { json_decode($schema_json); if (json_last_error() !== JSON_ERROR_NONE) $errors[] = 'Schema JSON is invalid.'; }

    if (!$errors) {
        if ($row) {
            db_exec('UPDATE products SET category_id=?,name=?,slug=?,short_description=?,description=?,features=?,materials=?,colors=?,customization_options=?,moq=?,price=?,oem_private_label=?,status=?,publish_at=?,is_featured=?,seo_title=?,meta_description=?,canonical_url=?,og_title=?,og_description=?,schema_json=?,focus_keyword=?,faq_json=?,index_status=?,sort_order=?,updated_at=? WHERE id=?',
                [$category_id,$name,$slug,$short_description,$description,$features,$materials,$colors,$customization_options,$moq,$price,$oem_private_label,$status,$publish_at,$is_featured,$seo_title,$meta_description,$canonical_url,$og_title,$og_description,$schema_json,$focus_keyword,$faq_json,$index_status,$sort_order,now_iso(),$id]);
            log_activity('update','product',$id,'Updated product: '.$name);
            flash('success','Product updated.');
        } else {
            $id = db_insert('INSERT INTO products (category_id,name,slug,short_description,description,features,materials,colors,customization_options,moq,price,oem_private_label,status,publish_at,is_featured,seo_title,meta_description,canonical_url,og_title,og_description,schema_json,focus_keyword,faq_json,index_status,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$category_id,$name,$slug,$short_description,$description,$features,$materials,$colors,$customization_options,$moq,$price,$oem_private_label,$status,$publish_at,$is_featured,$seo_title,$meta_description,$canonical_url,$og_title,$og_description,$schema_json,$focus_keyword,$faq_json,$index_status,$sort_order,now_iso(),now_iso()]);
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
$categoryOptions = category_flat_options();
$catIdForRelated = (int)($row['category_id'] ?? 0);
$allProducts = db_all('SELECT id,name,category_id FROM products WHERE id<>? ORDER BY category_id ASC, name ASC', [$id]);
$images = $id ? db_all('SELECT * FROM product_images WHERE product_id=? ORDER BY is_primary DESC, sort_order ASC, id ASC', [$id]) : [];
$related = $id ? array_column(db_all('SELECT related_product_id FROM product_related WHERE product_id=?', [$id]), 'related_product_id') : [];
require_once __DIR__ . '/_layout_top.php';

/* existing FAQ rows (repeater) */
$faqExisting = [];
if (!empty($row['faq_json'])) {
    $dec = json_decode((string)$row['faq_json'], true);
    if (is_array($dec)) {
        foreach ($dec as $f) {
            $fq = trim((string)($f['q'] ?? '')); $fa = trim((string)($f['a'] ?? ''));
            if ($fq !== '' && $fa !== '') $faqExisting[] = ['q'=>$fq,'a'=>$fa];
        }
    }
}
if (!$faqExisting) $faqExisting = [['q'=>'','a'=>'']];

// SEO checklist
$seoChecks = [];
$fkw = trim((string)($row['focus_keyword'] ?? ''));
$st = trim((string)($row['seo_title'] ?? ''));
$md = trim((string)($row['meta_description'] ?? ''));
$descLen = strlen(strip_tags((string)($row['description'] ?? '')));
$featureCount = count(array_filter(array_map('trim', preg_split('/\r?\n/', (string)($row['features'] ?? ''))), fn($v)=>$v!==''));
$seoChecks[] = ['ok'=>trim((string)($row['seo_title'] ?? ''))!=='', 'label'=>'SEO title is set'];
$seoChecks[] = ['ok'=>mb_strlen($st) >= 30 && mb_strlen($st) <= 65, 'label'=>'Title length 30–65 characters ('.mb_strlen($st).')'];
$seoChecks[] = ['ok'=>trim((string)($row['meta_description'] ?? ''))!=='', 'label'=>'Meta description is set'];
$seoChecks[] = ['ok'=>mb_strlen($md) >= 120 && mb_strlen($md) <= 160, 'label'=>'Meta length 120–160 characters ('.mb_strlen($md).')'];
$seoChecks[] = ['ok'=>$fkw !== '', 'label'=>'Focus keyword is set'];
$seoChecks[] = ['ok'=>$fkw !== '' && (stripos($st, $fkw) !== false), 'label'=>'Focus keyword in SEO title'];
$seoChecks[] = ['ok'=>$fkw !== '' && (stripos($md, $fkw) !== false), 'label'=>'Focus keyword in meta description'];
$seoChecks[] = ['ok'=>$descLen >= 300, 'label'=>'Full description 300+ characters ('.$descLen.')'];
$seoChecks[] = ['ok'=>$featureCount >= 4, 'label'=>'4+ features / specifications ('.$featureCount.')'];
$seoChecks[] = ['ok'=>count($faqExisting) >= 3, 'label'=>'3+ FAQs for FAQ schema ('.count(array_filter($faqExisting, fn($f)=>$f['q']!=='' && $f['a']!=='')).')'];
$seoChecks[] = ['ok'=>trim((string)($row['slug'] ?? ''))!=='', 'label'=>'SEO-friendly slug is set'];
$seoChecks[] = ['ok'=>trim((string)($row['short_description'] ?? ''))!=='', 'label'=>'Short description is set'];
$seoChecks[] = ['ok'=>count($images)>0, 'label'=>'Product has at least one image'];
$seoChecks[] = ['ok'=>count($images)>0 && count(array_filter($images, fn($im)=>trim((string)$im['alt_text'])!=='')) === count($images), 'label'=>'All product images have ALT text'];
$seoScore = (int)round((count(array_filter($seoChecks,fn($c)=>$c['ok']))/count($seoChecks))*100);
?>
<div class="split">
<div>
<div class="panel"><div class="panel-head"><div><h2><?= e($pageTitle) ?></h2><p>Complete product data for frontend and B2B buyers.</p></div><a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/products/">Back</a></div>
<div class="panel-body">
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
  <div class="form-grid">
    <div class="field"><label>Product Name *</label><input type="text" name="name" id="product_name" required value="<?= e((string)($row['name'] ?? '')) ?>"></div>
    <div class="field"><label>URL Slug</label><input type="text" name="slug" value="<?= e((string)($row['slug'] ?? '')) ?>" placeholder="auto-from-name"></div>
    <div class="field"><label>Category</label><select name="category_id" id="category_id"><option value="">— Select —</option><?php foreach($categoryOptions as $cid => $copt): ?><option value="<?= (int)$cid ?>" <?= ((int)($row['category_id'] ?? 0)===(int)$cid)?'selected':'' ?>><?= e((string)$copt['path']) ?></option><?php endforeach; ?></select></div>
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
    <div class="field"><label>Price (Internal Only)</label><input type="text" name="price" maxlength="80" value="<?= e((string)($row['price'] ?? '')) ?>" placeholder="e.g. 12.50 / pair"><div class="hint">Admin record only — this price is never displayed on the public website.</div></div>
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

  <div class="panel" style="margin-top:20px;box-shadow:none;"><div class="panel-head"><div><h2>Related Products</h2><p>Shown as internal links on the product page. Auto-fills from the same category.</p></div></div>
    <div class="panel-body"><div class="form-grid">
      <div class="field full"><label>Related products</label>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
          <button type="button" class="btn btn-outline btn-sm" id="rel-auto-same">Auto-select same category</button>
          <button type="button" class="btn btn-outline btn-sm" id="rel-clear">Clear all</button>
        </div>
        <select name="related_ids[]" id="rel-select" multiple size="7" style="min-height:170px;">
          <?php foreach($allProducts as $p): ?><option value="<?= (int)$p['id'] ?>" data-cat="<?= (int)($p['category_id'] ?? 0) ?>" <?= in_array((int)$p['id'], array_map('intval',$related), true)?'selected':'' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
        </select><div class="hint">Hold Ctrl/Cmd to select multiple. Same-category products are recommended for internal linking.</div>
      </div>
    </div></div>
  </div>

  <div class="panel" style="margin-top:20px;box-shadow:none;"><div class="panel-head"><div><h2>SEO &amp; Structured Data</h2><p>Google SERP preview, meta tags, focus keyword and schema.</p></div></div>
    <div class="panel-body"><div class="form-grid">
      <div class="field full"><label>Focus Keyword / Primary Search Term</label><input type="text" name="focus_keyword" id="focus_keyword" value="<?= e((string)($row['focus_keyword'] ?? '')) ?>" placeholder="e.g. racing motorcycle gloves manufacturer" data-product-name="<?= e((string)($row['name'] ?? '')) ?>"><div class="hint">The main phrase this product should rank for. Used in the checklist and snippet preview.</div></div>

      <div class="field full"><label>SEO Title <span id="title-count" class="hint" style="display:inline;margin-left:6px;"></span></label>
        <div style="display:flex;gap:8px;flex-wrap:wrap;"><input type="text" name="seo_title" id="seo_title" style="flex:1;min-width:240px;" value="<?= e((string)($row['seo_title'] ?? '')) ?>"><button type="button" class="btn btn-outline btn-sm" id="gen-title">Auto-generate</button></div>
        <div class="hint">Recommended 30–65 characters. Include the focus keyword near the start.</div>
      </div>

      <div class="field full"><label>Meta Description <span id="meta-count" class="hint" style="display:inline;margin-left:6px;"></span></label>
        <textarea name="meta_description" id="meta_description" style="min-height:80px;"><?= e((string)($row['meta_description'] ?? '')) ?></textarea>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px;"><button type="button" class="btn btn-outline btn-sm" id="gen-meta">Auto-generate</button></div>
        <div class="hint">Recommended 120–160 characters. End with a clear B2B action (Request a quote, OEM supply).</div>
      </div>

      <div class="field full"><label>Google SERP Preview</label>
        <div class="serp-preview">
          <div class="serp-url" id="serp-url"><?= e(base_url()) ?>/product/<?= e((string)($row['slug'] ?? 'product-slug')) ?>/</div>
          <div class="serp-title" id="serp-title"><?= e($st !== '' ? $st : 'SEO title preview') ?></div>
          <div class="serp-desc" id="serp-desc"><?= e($md !== '' ? $md : 'Meta description preview will appear here as you type.') ?></div>
        </div>
      </div>

      <div class="field"><label>Canonical URL</label><input type="url" name="canonical_url" value="<?= e((string)($row['canonical_url'] ?? '')) ?>"><div class="hint">Leave blank to use the clean product URL automatically.</div></div>
      <div class="field"><label>Indexing</label><select name="index_status"><option value="index" <?= (($row['index_status'] ?? 'index')==='index')?'selected':'' ?>>Index, follow</option><option value="noindex" <?= (($row['index_status'] ?? '')==='noindex')?'selected':'' ?>>Noindex, nofollow</option></select></div>
      <div class="field full"><label>OG Title</label><input type="text" name="og_title" value="<?= e((string)($row['og_title'] ?? '')) ?>"></div>
      <div class="field full"><label>OG Description</label><textarea name="og_description" style="min-height:70px;"><?= e((string)($row['og_description'] ?? '')) ?></textarea></div>
      <div class="field full"><label>Page Schema JSON-LD (optional override)</label><textarea name="schema_json" style="min-height:110px;font-family:ui-monospace,Consolas,monospace;font-size:12px;"><?= e((string)($row['schema_json'] ?? '')) ?></textarea><div class="hint">Leave blank to auto-generate a B2B ItemPage schema. Product schema is not used because these pages have no public price, offers, ratings or reviews (Google reports those as critical issues). Do not add fake prices, ratings or reviews.</div></div>
    </div></div>
  </div>

  <div class="panel" style="margin-top:20px;box-shadow:none;"><div class="panel-head"><div><h2>FAQs (FAQ Schema)</h2><p>B2B buyer questions. Adds FAQPage schema and a visible accordion on the product page.</p></div></div>
    <div class="panel-body">
      <div id="faq-repeater">
        <?php foreach ($faqExisting as $fi => $f): ?>
        <div class="faq-row" style="border:1px solid #e6e8e2;border-radius:10px;padding:12px;margin-bottom:10px;background:#fff;">
          <div class="form-grid">
            <div class="field full"><label>Question</label><input type="text" name="faq_q[]" value="<?= e($f['q']) ?>" placeholder="Do you manufacture these gloves for private label brands?"></div>
            <div class="field full"><label>Answer</label><textarea name="faq_a[]" style="min-height:70px;" placeholder="Yes. We produce..."><?= e($f['a']) ?></textarea></div>
          </div>
          <button type="button" class="btn btn-outline btn-sm faq-remove">Remove</button>
        </div>
        <?php endforeach; ?>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="button" class="btn btn-outline btn-sm" id="faq-add">+ Add FAQ</button>
        <button type="button" class="btn btn-outline btn-sm" id="faq-suggest">Generate manufacturer FAQ starter</button>
      </div>
      <div class="hint">Leave all rows empty to let the site auto-generate manufacturer FAQs. Add 3+ FAQs for best results.</div>
    </div>
  </div>

  <div class="form-actions">
    <button class="btn btn-primary" type="submit">Save Product</button>
    <a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/products/">Cancel</a>
    <?php if ($id): ?><a class="btn btn-outline" href="<?= e(base_url()) ?>/product/<?= e((string)$row['slug']) ?>/" target="_blank">View on site</a><?php endif; ?>
  </div>
</form>
</div></div>
</div>

<script>
(function(){
  var title = document.getElementById('seo_title');
  var meta = document.getElementById('meta_description');
  var kw = document.getElementById('focus_keyword');
  var slug = document.querySelector('[name="slug"]');
  var nameIn = document.getElementById('product_name');
  var shortDesc = document.querySelector('[name="short_description"]');
  var serpUrl = document.getElementById('serp-url');
  var serpTitle = document.getElementById('serp-title');
  var serpDesc = document.getElementById('serp-desc');
  var titleCount = document.getElementById('title-count');
  var metaCount = document.getElementById('meta-count');
  var baseUrl = <?= json_encode(base_url() . '/product/') ?>;

  function esc(s){ return s.replace(/[&<>"]/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); }

  function paintCounter(el, len, lo, hi){
    el.textContent = len + ' chars';
    el.style.color = (len >= lo && len <= hi) ? '#4f7f0d' : '#b45a2a';
  }

  function highlight(text){
    var k = (kw.value || '').trim();
    if (!k) return esc(text);
    var safe = esc(text);
    try {
      var re = new RegExp('(' + k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig');
      return safe.replace(re, '<mark style="background:#fff3b0;color:inherit;padding:0;border-radius:2px;">$1</mark>');
    } catch(e){ return safe; }
  }

  function refresh(){
    var t = title.value.trim();
    var m = meta.value.trim();
    var s = (slug.value.trim() || 'product-slug');
    serpUrl.textContent = baseUrl + s + '/';
    serpTitle.innerHTML = t ? highlight(t) : 'SEO title preview';
    serpDesc.innerHTML = m ? highlight(m) : 'Meta description preview will appear here as you type.';
    paintCounter(titleCount, t.length, 30, 65);
    paintCounter(metaCount, m.length, 120, 160);
  }

  ['input','change'].forEach(function(ev){
    [title, meta, kw, slug].forEach(function(el){ if (el) el.addEventListener(ev, refresh); });
  });

  document.getElementById('gen-title').addEventListener('click', function(){
    var n = (nameIn.value || '').trim() || 'Product';
    var k = (kw.value || '').trim();
    var kk = k ? k.replace(/\b\w/g, function(c){ return c.toUpperCase(); }) : '';
    title.value = kk ? (kk + ' | Manufacturer & OEM Supply') : (n + ' Manufacturer | OEM & Private Label');
    refresh();
  });

  document.getElementById('gen-meta').addEventListener('click', function(){
    var n = (nameIn.value || '').trim() || 'product';
    var sd = (shortDesc.value || '').trim();
    if (sd) {
      meta.value = sd.length > 155 ? sd.slice(0, 152).replace(/\s+\S*$/, '') + '...' : sd;
    } else {
      meta.value = n + ' manufactured for OEM and private label brands. Custom materials, branding and bulk B2B supply from 2SB Wears. Request a quote.';
    }
    refresh();
  });

  // Related products: auto-select same category
  var relSelect = document.getElementById('rel-select');
  var catSel = document.getElementById('category_id');
  document.getElementById('rel-auto-same').addEventListener('click', function(){
    var c = catSel.value;
    if (!c) { alert('Select a category first.'); return; }
    Array.prototype.forEach.call(relSelect.options, function(o){
      if (o.getAttribute('data-cat') === c) o.selected = true;
    });
  });
  document.getElementById('rel-clear').addEventListener('click', function(){
    Array.prototype.forEach.call(relSelect.options, function(o){ o.selected = false; });
  });

  // FAQ repeater
  var repeater = document.getElementById('faq-repeater');
  function faqRow(q, a){
    var wrap = document.createElement('div');
    wrap.className = 'faq-row';
    wrap.style.cssText = 'border:1px solid #e6e8e2;border-radius:10px;padding:12px;margin-bottom:10px;background:#fff;';
    wrap.innerHTML = '<div class="form-grid">' +
      '<div class="field full"><label>Question</label><input type="text" name="faq_q[]" value="' + esc(q || '') + '" placeholder="Do you manufacture this product for private label?"></div>' +
      '<div class="field full"><label>Answer</label><textarea name="faq_a[]" style="min-height:70px;" placeholder="Yes. We produce...">' + esc(a || '') + '</textarea></div>' +
      '</div><button type="button" class="btn btn-outline btn-sm faq-remove">Remove</button>';
    return wrap;
  }
  document.getElementById('faq-add').addEventListener('click', function(){
    repeater.appendChild(faqRow('', ''));
  });
  repeater.addEventListener('click', function(e){
    if (e.target.classList.contains('faq-remove')) {
      e.target.closest('.faq-row').remove();
      if (!repeater.querySelector('.faq-row')) repeater.appendChild(faqRow('', ''));
    }
  });
  document.getElementById('faq-suggest').addEventListener('click', function(){
    var n = (nameIn.value || '').trim() || 'this product';
    var moq = (document.querySelector('[name="moq"]').value || '').trim() || 'Contact us for the current MOQ';
    var items = [
      ['Do you manufacture ' + n + ' for private label brands?', 'Yes. 2SB Wears produces ' + n + ' under OEM and private label programs, including custom logos, woven labels, trims and retail packaging.'],
      ['What is the minimum order quantity (MOQ)?', moq + '. MOQ depends on materials, sizes and customization, so share your target quantity for an exact figure.'],
      ['Can materials, colors and sizing be customized?', 'Yes. Materials, colors, protection level and the full size range can be specified by your brand. We confirm options during sampling.'],
      ['Do you supply worldwide?', 'Yes. We supply brands, wholesalers, distributors and retailers worldwide with documented production and consistent sizing.'],
      ['How do I request pricing and samples?', 'Send your requirements through the quote form or contact page with target quantity, sizes, branding and delivery country.']
    ];
    if (repeater.querySelector('input[name="faq_q[]"]') && !repeater.querySelector('input[name="faq_q[]"]').value) {
      repeater.innerHTML = '';
    }
    items.forEach(function(it){ repeater.appendChild(faqRow(it[0], it[1])); });
  });

  refresh();
})();
</script>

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
      <p style="margin-top:0;">This is a B2B product. Keep pricing hidden from customers and use MOQ / OEM / inquiry options.</p>
      <p class="mb-0">The <strong>Price (Internal Only)</strong> field is stored for admin use only and is never rendered on the public website, structured data, sitemap or llms.txt.</p>
    </div>
  </div>
</div>
</div>
<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
