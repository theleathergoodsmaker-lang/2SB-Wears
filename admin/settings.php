<?php
declare(strict_types=1);
require_once __DIR__ . '/_carousel_manager.php';
carousel_handle_post();

$active = 'settings';
$pageTitle = 'Settings';
$pageSub = 'Website settings, contact info, homepage carousel and global SEO defaults.';
require_once __DIR__ . '/_layout_top.php';

$keys = ['site_name','site_tagline','site_url','contact_email','contact_phone','contact_address','whatsapp','social_instagram','social_facebook','social_linkedin','default_meta_title','default_meta_description','footer_about','home_hero_title','home_hero_text','home_hero_image','robots_txt'];
if (is_post() && !carousel_is_manager_post()) {
    csrf_verify();
    foreach ($keys as $k) {
        if ($k === 'home_hero_image') continue;
        if (isset($_POST[$k])) set_setting($k, trim((string)$_POST[$k]));
    }
    foreach (['home_hero_image'] as $imgKey) {
        if (!empty($_POST['remove_' . $imgKey])) {
            $old = (string)setting($imgKey,''); if($old!=='') delete_upload($old);
            set_setting($imgKey,'');
        }
        $up = save_upload($imgKey, 'images', $imgKey);
        if ($up) {
            $old = (string)setting($imgKey,''); if($old!=='') delete_upload($old);
            set_setting($imgKey, $up);
        } elseif (!empty($_FILES[$imgKey]['name']) && !$up) {
            $err = $_FILES[$imgKey]['error'] ?? UPLOAD_ERR_NO_FILE;
            if ($err !== UPLOAD_ERR_NO_FILE) { flash('error','Image upload failed ('. $imgKey .'). Please use a valid JPG, PNG, WEBP, GIF or SVG image (max 5MB).'); redirect(ADMIN_URL.'/settings/'); }
        } elseif (!empty($_POST['media_' . $imgKey])) {
            set_setting($imgKey, trim((string)$_POST['media_' . $imgKey]));
        }
    }
    log_activity('update','settings',null,'Updated site settings');
    flash('success','Settings saved.');
    redirect(ADMIN_URL.'/settings/');
}
$vals = [];
foreach ($keys as $k) $vals[$k] = (string)setting($k,'');
?>
<div class="panel"><div class="panel-head"><div><h2>Site Settings</h2><p>These settings are used by the frontend and SEO metadata.</p></div></div>
<div class="panel-body">
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="form-grid">
    <div class="field"><label>Site Name</label><input type="text" name="site_name" value="<?= e($vals['site_name']) ?>"></div>
    <div class="field"><label>Tagline</label><input type="text" name="site_tagline" value="<?= e($vals['site_tagline']) ?>"></div>
    <div class="field"><label>Site URL (base)</label><input type="url" name="site_url" value="<?= e($vals['site_url']) ?>" placeholder="https://www.2sbwears.com"></div>
    <div class="field"><label>Contact Email</label><input type="email" name="contact_email" value="<?= e($vals['contact_email']) ?>"></div>
    <div class="field"><label>Contact Phone</label><input type="text" name="contact_phone" value="<?= e($vals['contact_phone']) ?>"></div>
    <div class="field"><label>WhatsApp (number or link)</label><input type="text" name="whatsapp" value="<?= e($vals['whatsapp']) ?>"></div>
    <div class="field full"><label>Address</label><input type="text" name="contact_address" value="<?= e($vals['contact_address']) ?>"></div>
    <div class="field"><label>Instagram URL</label><input type="url" name="social_instagram" value="<?= e($vals['social_instagram']) ?>"></div>
    <div class="field"><label>Facebook URL</label><input type="url" name="social_facebook" value="<?= e($vals['social_facebook']) ?>"></div>
    <div class="field"><label>LinkedIn URL</label><input type="url" name="social_linkedin" value="<?= e($vals['social_linkedin']) ?>"></div>
    <div class="field"><label>Default Meta Title</label><input type="text" name="default_meta_title" value="<?= e($vals['default_meta_title']) ?>"></div>
    <div class="field full"><label>Default Meta Description</label><textarea name="default_meta_description" style="min-height:80px;"><?= e($vals['default_meta_description']) ?></textarea></div>
    <div class="field full"><label>Footer About Text</label><textarea name="footer_about" style="min-height:80px;"><?= e($vals['footer_about']) ?></textarea></div>
    <div class="field"><label>Home Hero Title (one line per row — 2nd line shows green)</label><textarea name="home_hero_title" style="min-height:80px;"><?= e($vals['home_hero_title']) ?></textarea></div>
    <div class="field"><label>Home Hero Text (shown under the title; line breaks supported)</label><textarea name="home_hero_text" style="min-height:80px;"><?= e($vals['home_hero_text']) ?></textarea></div>
    <div class="field full"><label>Homepage Hero Image</label>
      <?php $heroImg = (string)($vals['home_hero_image'] ?? ''); if($heroImg!==''): ?>
        <div style="margin:8px 0 10px;"><img id="home_hero_image_preview" src="<?= e(uploads_url($heroImg)) ?>" alt="Hero image" style="max-width:320px;width:100%;height:auto;border:1px solid #d8ddd1;border-radius:8px;display:block;"></div>
        <label style="display:flex;align-items:center;gap:8px;font-weight:500;margin-bottom:10px;"><input type="checkbox" name="remove_home_hero_image" value="1"> Remove current hero image</label>
      <?php else: ?>
        <div style="margin:8px 0 10px;"><img id="home_hero_image_preview" src="" alt="Hero image" style="max-width:320px;width:100%;height:auto;border:1px solid #d8ddd1;border-radius:8px;display:none;"></div>
      <?php endif; ?>
      <input type="hidden" name="media_home_hero_image" id="media_home_hero_image" value="<?= e($heroImg) ?>">
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:8px;">
        <input type="file" name="home_hero_image" accept="image/*" style="flex:1;min-width:220px;">
        <button type="button" class="btn btn-outline btn-sm btn-media-pick" data-target="media_home_hero_image" data-preview="home_hero_image_preview">Choose from Media</button>
      </div>
      <div class="hint">Upload a new image or choose from Media Library. Recommended: wide landscape image (JPG/WEBP).</div>
    </div>
    <div class="field full"><label>Homepage Carousel (Manufacturing Process)</label>
      <div class="hint">The homepage "Our Manufacturing Process" carousel is managed in the <strong>Carousel Cards</strong> section below. You can add unlimited image and video cards there.</div>
    </div>
    <div class="field full"><label>robots.txt content</label><textarea name="robots_txt" style="min-height:140px;font-family:ui-monospace,Consolas,monospace;font-size:12px;"><?= e($vals['robots_txt']) ?></textarea><div class="hint">Served dynamically by /robots.php (and via .htaccess rewrite). Sitemap line is added automatically. LLM guide: /llms.txt (generated by llms.php).</div></div>
  </div>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Save Settings</button></div>
</form>
</div></div>

<?php render_carousel_manager(); ?>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
