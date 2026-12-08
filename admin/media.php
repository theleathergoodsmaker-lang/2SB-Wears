<?php
declare(strict_types=1);
$active = 'media';
$pageTitle = 'Media Library';
$pageSub = 'Upload and manage images, ALT text and file names.';
require_once __DIR__ . '/_layout_top.php';

if (is_post()) {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    if ($action === 'upload' && !empty($_FILES['file']['name'])) {
        try {
            $up = upload_image($_FILES['file'], 'library');
            if ($up) {
                $id = (int)db_scalar('SELECT id FROM media WHERE path=? ORDER BY id DESC LIMIT 1', [$up['path']]);
                if ($id) {
                    db_exec('UPDATE media SET alt_text=?, title_text=? WHERE id=?', [trim((string)$_POST['alt_text']), trim((string)$_POST['title_text']), $id]);
                }
                log_activity('upload','media',$id ?: null,'Uploaded media: '.$up['name']);
                flash('success','Image uploaded.');
            }
        } catch (Throwable $e) { flash('error', $e->getMessage()); }
        redirect(ADMIN_URL.'/media.php');
    }
    if ($action === 'update') {
        $id = (int)$_POST['id'];
        db_exec('UPDATE media SET alt_text=?, title_text=? WHERE id=?', [trim((string)$_POST['alt_text']), trim((string)$_POST['title_text']), $id]);
        flash('success','Media updated.');
        redirect(ADMIN_URL.'/media.php');
    }
    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $row = db_one('SELECT * FROM media WHERE id=?', [$id]);
        if ($row) { delete_upload($row['path']); db_exec('DELETE FROM media WHERE id=?', [$id]); log_activity('delete','media',$id,'Deleted media'); flash('success','Media deleted.'); }
        redirect(ADMIN_URL.'/media.php');
    }
}

$rows = db_all('SELECT * FROM media ORDER BY id DESC LIMIT 200');
?>
<div class="panel"><div class="panel-head"><div><h2>Upload Image</h2><p>SEO-friendly filenames are generated on upload. Add ALT text for accessibility/SEO.</p></div></div>
<div class="panel-body">
  <form method="post" enctype="multipart/form-data" class="form-grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="upload">
    <div class="field"><label>Image file</label><input type="file" name="file" accept="image/*" required></div>
    <div class="field"><label>ALT text</label><input type="text" name="alt_text" placeholder="Describe the image"></div>
    <div class="field"><label>Title</label><input type="text" name="title_text" placeholder="Optional title"></div>
    <div class="field" style="display:flex;align-items:end;"><button class="btn btn-primary" type="submit">Upload</button></div>
  </form>
</div></div>

<div class="panel"><div class="panel-head"><div><h2>Library</h2><p><?= count($rows) ?> recent files</p></div></div>
<div class="table-wrap"><table>
  <thead><tr><th>Preview</th><th>File</th><th>ALT / Title</th><th>Size</th><th>Actions</th></tr></thead>
  <tbody>
    <?php if(!$rows): ?><tr><td colspan="5" class="muted">No media uploaded yet.</td></tr><?php endif; ?>
    <?php foreach($rows as $r): ?>
    <tr>
      <td><img class="thumb" src="<?= e(uploads_url($r['path'])) ?>" alt=""></td>
      <td><strong style="font-size:12px;"><?= e($r['original_name']) ?></strong><div class="muted" style="font-size:11px;"><?= e($r['path']) ?></div><div class="muted" style="font-size:11px;"><?= e(uploads_url($r['path'])) ?></div></td>
      <td>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <input type="text" name="alt_text" value="<?= e((string)$r['alt_text']) ?>" placeholder="ALT text" style="margin-bottom:6px;">
          <input type="text" name="title_text" value="<?= e((string)$r['title_text']) ?>" placeholder="Title">
          <div style="margin-top:6px;"><button class="btn btn-outline btn-sm" type="submit">Save</button></div>
        </form>
      </td>
      <td class="muted"><?= $r['size'] ? e(round($r['size']/1024)).' KB' : '—' ?><?php if($r['width']&&$r['height']): ?><div><?= (int)$r['width'] ?>×<?= (int)$r['height'] ?></div><?php endif; ?></td>
      <td>
        <form method="post" onsubmit="return confirm('Delete this file?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-danger btn-sm">Delete</button></form>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table></div></div>
<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
