<?php
declare(strict_types=1);
/**
 * Homepage manufacturing carousel manager.
 * Shared between the Settings page. Handles add/update/delete of carousel
 * cards (images and videos) and renders the management UI.
 */
require_once __DIR__ . '/../includes/auth.php';

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath((string)$_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(404);
    exit;
}

function carousel_icon_options(): array
{
    return ['layers' => 'Layers', 'scissors' => 'Cutting', 'gear' => 'Craftsmanship', 'shield' => 'Quality'];
}

function carousel_file_src(string $path): string
{
    if ($path === '') return '';
    if (preg_match('#^https?://#i', $path)) return $path;
    if (file_exists(UPLOAD_PATH . '/' . ltrim($path, '/'))) return uploads_url($path);
    return base_url() . '/' . ltrim($path, '/');
}

function carousel_is_manager_post(): bool
{
    return isset($_POST['carousel_action']);
}

function carousel_handle_post(): void
{
    if (!is_post() || !carousel_is_manager_post()) return;

    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        flash('error', 'Upload is larger than the server limit (post_max_size: ' . ini_get('post_max_size') . '). Please upload a smaller file.');
        redirect(ADMIN_URL . '/settings/');
    }

    csrf_verify();
    $section = 'manufacturing';
    $action = (string)($_POST['carousel_action'] ?? '');
    $icons = carousel_icon_options();

    if ($action === 'add') {
        $type = (($_POST['c_media_type'] ?? 'image') === 'video') ? 'video' : 'image';
        $title = trim((string)($_POST['c_title'] ?? ''));
        $caption = trim((string)($_POST['c_caption'] ?? ''));
        $alt = trim((string)($_POST['c_alt'] ?? ''));
        $icon = array_key_exists((string)($_POST['c_icon'] ?? ''), $icons) ? (string)$_POST['c_icon'] : 'gear';
        $sort = (int)($_POST['c_sort'] ?? 0);
        $status = (($_POST['c_status'] ?? 'active') === 'inactive') ? 'inactive' : 'active';
        $mediaPath = '';
        $posterPath = null;
        try {
            if ($type === 'video') {
                $up = upload_video($_FILES['c_video'] ?? [], 'videos');
                if ($up) $mediaPath = (string)$up['path'];
                if (!empty($_FILES['c_poster']['name'])) {
                    $pu = upload_image($_FILES['c_poster'], 'videos');
                    if ($pu) $posterPath = (string)$pu['path'];
                } elseif (!empty($_POST['c_poster_path'])) {
                    $posterPath = trim((string)$_POST['c_poster_path']);
                }
            } else {
                if (!empty($_FILES['c_image']['name'])) {
                    $up = upload_image($_FILES['c_image'], 'carousel');
                    if ($up) $mediaPath = (string)$up['path'];
                } elseif (!empty($_POST['c_media_path'])) {
                    $mediaPath = trim((string)$_POST['c_media_path']);
                }
            }
            if ($mediaPath === '') {
                flash('error', 'Please upload a file' . ($type === 'image' ? ' or choose one from Media.' : '.'));
            } else {
                db_exec('INSERT INTO carousel_items (section,media_type,media_path,poster_path,title,caption,alt_text,icon,sort_order,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                    [$section, $type, $mediaPath, $posterPath, $title, $caption, $alt, $icon, $sort, $status, now_iso(), now_iso()]);
                log_activity('create', 'carousel', null, 'Added carousel item: ' . ($title !== '' ? $title : $mediaPath));
                flash('success', 'Carousel card added.');
            }
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect(ADMIN_URL . '/settings/');
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $icon = array_key_exists((string)($_POST['c_icon'] ?? ''), $icons) ? (string)$_POST['c_icon'] : 'gear';
        $row = db_one('SELECT * FROM carousel_items WHERE id=? AND section=?', [$id, $section]);
        if (!$row) {
            flash('error', 'Carousel card not found.');
            redirect(ADMIN_URL . '/settings/');
        }

        $mediaPath = (string)$row['media_path'];
        $posterPath = $row['poster_path'] !== null ? (string)$row['poster_path'] : null;
        $replaced = false;
        $posterReplaced = false;

        try {
            if ((string)$row['media_type'] === 'video') {
                if (!empty($_FILES['c_video']['name'])) {
                    $up = upload_video($_FILES['c_video'], 'videos');
                    if ($up) {
                        $mediaPath = (string)$up['path'];
                        $replaced = true;
                    }
                } elseif (!empty($_POST['c_media_path']) && trim((string)$_POST['c_media_path']) !== (string)$row['media_path']) {
                    $mediaPath = trim((string)$_POST['c_media_path']);
                    $replaced = true;
                }
                if (!empty($_FILES['c_poster']['name'])) {
                    $pu = upload_image($_FILES['c_poster'], 'videos');
                    if ($pu) {
                        $posterPath = (string)$pu['path'];
                        $posterReplaced = true;
                    }
                } elseif (!empty($_POST['c_poster_path']) && trim((string)$_POST['c_poster_path']) !== (string)$row['poster_path']) {
                    $posterPath = trim((string)$_POST['c_poster_path']);
                    $posterReplaced = true;
                }
            } else {
                if (!empty($_FILES['c_image']['name'])) {
                    $up = upload_image($_FILES['c_image'], 'carousel');
                    if ($up) {
                        $mediaPath = (string)$up['path'];
                        $replaced = true;
                    }
                } elseif (!empty($_POST['c_media_path']) && trim((string)$_POST['c_media_path']) !== (string)$row['media_path']) {
                    $mediaPath = trim((string)$_POST['c_media_path']);
                    $replaced = true;
                }
            }
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect(ADMIN_URL . '/settings/');
        }

        db_exec('UPDATE carousel_items SET title=?, caption=?, alt_text=?, icon=?, sort_order=?, status=?, media_path=?, poster_path=?, updated_at=? WHERE id=? AND section=?', [
            trim((string)($_POST['c_title'] ?? '')),
            trim((string)($_POST['c_caption'] ?? '')),
            trim((string)($_POST['c_alt'] ?? '')),
            $icon,
            (int)($_POST['c_sort'] ?? 0),
            (($_POST['c_status'] ?? 'active') === 'inactive') ? 'inactive' : 'active',
            $mediaPath,
            $posterPath,
            now_iso(), $id, $section,
        ]);

        // Remove the old files only after the update succeeded.
        if ($replaced && (string)$row['media_path'] !== $mediaPath) {
            $old = (string)$row['media_path'];
            if ($old !== '' && strpos($old, 'images/') !== 0) delete_upload($old);
        }
        if ($posterReplaced && (string)$row['poster_path'] !== (string)$posterPath) {
            $oldPoster = (string)$row['poster_path'];
            if ($oldPoster !== '' && strpos($oldPoster, 'images/') !== 0) delete_upload($oldPoster);
        }

        log_activity('update', 'carousel', $id, 'Updated carousel card' . ($replaced || $posterReplaced ? ' (media replaced)' : ''));
        flash('success', $replaced || $posterReplaced ? 'Carousel card updated and media replaced.' : 'Carousel card updated.');
        redirect(ADMIN_URL . '/settings/');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $row = db_one('SELECT * FROM carousel_items WHERE id=? AND section=?', [$id, $section]);
        if ($row) {
            if (!empty($row['media_path']) && strpos((string)$row['media_path'], 'images/') !== 0) delete_upload((string)$row['media_path']);
            if (!empty($row['poster_path'])) delete_upload((string)$row['poster_path']);
            db_exec('DELETE FROM carousel_items WHERE id=?', [$id]);
            log_activity('delete', 'carousel', $id, 'Deleted carousel card');
            flash('success', 'Carousel card deleted.');
        }
        redirect(ADMIN_URL . '/settings/');
    }
}

function render_carousel_manager(): void
{
    $section = 'manufacturing';
    $icons = carousel_icon_options();
    $rows = [];
    try {
        $rows = db_all('SELECT * FROM carousel_items WHERE section=? ORDER BY sort_order ASC, id ASC', [$section]);
    } catch (Throwable $e) {
        $rows = [];
    }
    ?>
    <style>
      .cm-add-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
      .cm-add-grid .field.full{grid-column:1/-1}
      .cm-list{display:flex;flex-direction:column;gap:16px}
      .cm-card{border:1px solid var(--line);border-radius:14px;background:#fff;overflow:hidden}
      .cm-card.is-inactive{opacity:.78}
      .cm-card-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;background:#fafbf8;border-bottom:1px solid var(--line);flex-wrap:wrap}
      .cm-card-head-left{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
      .cm-card-num{font-size:11px;font-weight:800;color:var(--muted);text-transform:uppercase;letter-spacing:.05em}
      .cm-card-title{font-size:13px;font-weight:800;color:var(--ink)}
      .cm-card-body{display:grid;grid-template-columns:180px minmax(0,1fr);gap:18px;padding:16px;align-items:start}
      .cm-preview{border:1px solid var(--line);border-radius:10px;background:#f5f6f3;overflow:hidden}
      .cm-preview img,.cm-preview video{display:block;width:100%;height:160px;object-fit:cover;background:#eceee8}
      .cm-preview-meta{padding:8px 10px;font-size:11px;color:var(--muted);word-break:break-word;line-height:1.45;border-top:1px solid var(--line)}
      .cm-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
      .cm-fields .full{grid-column:1/-1}
      .cm-fields label{display:block;font-size:11px;font-weight:700;color:#2b2f28;margin-bottom:5px}
      .cm-fields input[type=text],.cm-fields input[type=number],.cm-fields select,.cm-fields textarea{width:100%}
      .cm-replace{margin-top:14px;padding:14px;border:1px dashed #cfd7c6;border-radius:10px;background:#fbfcf9}
      .cm-replace-title{font-size:12px;font-weight:800;color:#2b2f28;margin-bottom:4px}
      .cm-replace .hint{margin-top:0;margin-bottom:10px}
      .cm-replace-row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
      .cm-replace-row input[type=file]{flex:1;min-width:180px}
      .cm-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:14px;padding-top:14px;border-top:1px solid #edf0e8}
      .cm-actions .spacer{margin-left:auto}
      .cm-muted-note{font-size:12px;color:var(--muted)}
      @media (max-width:980px){.cm-add-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.cm-card-body{grid-template-columns:1fr}.cm-preview img,.cm-preview video{height:220px}}
      @media (max-width:640px){.cm-add-grid,.cm-fields{grid-template-columns:1fr}}
    </style>

    <div class="panel" id="carousel">
      <div class="panel-head">
        <div>
          <h2>Add Carousel Card</h2>
          <p>Homepage "Our Manufacturing Process" carousel ke liye image ya video card add karen. Aap jitne marzi cards add kar sakte hain.</p>
        </div>
        <span class="badge badge-green"><?= count($rows) ?> card<?= count($rows) === 1 ? '' : 's' ?></span>
      </div>
      <div class="panel-body">
        <form method="post" enctype="multipart/form-data">
          <?= csrf_field() ?><input type="hidden" name="carousel_action" value="add">
          <div class="cm-add-grid">
            <div class="field"><label>Card Type</label>
              <select name="c_media_type" id="carouselType">
                <option value="image">Image</option>
                <option value="video">Video</option>
              </select>
            </div>
            <div class="field"><label>Icon</label><select name="c_icon"><?php foreach ($icons as $k => $lbl): ?><option value="<?= e($k) ?>"><?= e($lbl) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label>Sort Order</label><input type="number" name="c_sort" value="0" placeholder="0"></div>
            <div class="field"><label>Status</label><select name="c_status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>

            <div class="field full" data-type-block="image">
              <label>Image</label>
              <img id="carousel_media_preview" class="thumb" style="width:180px;height:auto;display:none;margin-bottom:8px;" src="" alt="">
              <input type="hidden" name="c_media_path" id="carousel_media_path" value="">
              <div class="cm-replace-row">
                <input type="file" name="c_image" accept="image/*">
                <button type="button" class="btn btn-outline btn-sm btn-media-pick" data-target="carousel_media_path" data-preview="carousel_media_preview">Choose from Media</button>
              </div>
              <div class="hint">New image upload karen ya Media Library se choose karen.</div>
            </div>

            <div class="field full" data-type-block="video" style="display:none;">
              <label>Video File</label>
              <input type="file" name="c_video" accept="video/mp4,video/webm,video/ogg,video/quicktime">
              <div class="hint">MP4 / WebM recommended. Homepage par video muted loop autoplay hogi. Server limit: <?= e((string)ini_get('upload_max_filesize')) ?>.</div>
            </div>

            <div class="field full" data-type-block="video" style="display:none;">
              <label>Video Poster (optional)</label>
              <img id="carousel_poster_preview" class="thumb" style="width:180px;height:auto;display:none;margin-bottom:8px;" src="" alt="">
              <input type="hidden" name="c_poster_path" id="carousel_poster_path" value="">
              <div class="cm-replace-row">
                <input type="file" name="c_poster" accept="image/*">
                <button type="button" class="btn btn-outline btn-sm btn-media-pick" data-target="carousel_poster_path" data-preview="carousel_poster_preview">Choose from Media</button>
              </div>
              <div class="hint">Video load hone se pehle jo image dikhegi (optional).</div>
            </div>

            <div class="field"><label>Title</label><input type="text" name="c_title" placeholder="e.g. Precision Cutting"></div>
            <div class="field"><label>ALT text</label><input type="text" name="c_alt" placeholder="Image/video poster description"></div>
            <div class="field full"><label>Caption</label><textarea name="c_caption" style="min-height:72px;" placeholder="Short description shown on the card"></textarea></div>
          </div>
          <div class="form-actions" style="margin-top:14px;"><button class="btn btn-primary" type="submit">+ Add Card</button></div>
        </form>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <div>
          <h2>Carousel Cards</h2>
          <p>Yahan se har card edit, replace ya delete karen. Sort order chhota number = pehle.</p>
        </div>
      </div>
      <div class="panel-body">
        <?php if (!$rows): ?>
          <p class="muted" style="margin:0;">No carousel cards yet. Homepage par default cards show hongi jab tak aap yahan cards add nahi karte.</p>
        <?php else: ?>
          <div class="cm-list">
            <?php foreach ($rows as $i => $r): $isVideo = ($r['media_type'] === 'video'); $num = $i + 1; ?>
            <div class="cm-card<?= $r['status'] !== 'active' ? ' is-inactive' : '' ?>">
              <div class="cm-card-head">
                <div class="cm-card-head-left">
                  <span class="cm-card-num">Card #<?= $num ?></span>
                  <span class="cm-card-title"><?= e((string)$r['title'] !== '' ? (string)$r['title'] : '(No title)') ?></span>
                  <span class="badge <?= $isVideo ? 'badge-blue' : 'badge-green' ?>"><?= $isVideo ? 'Video' : 'Image' ?></span>
                  <span class="badge <?= $r['status'] === 'active' ? 'badge-green' : 'badge-gray' ?>"><?= e((string)$r['status']) ?></span>
                </div>
                <span class="cm-muted-note">Sort: <?= (int)$r['sort_order'] ?></span>
              </div>

              <div class="cm-card-body">
                <div class="cm-preview">
                  <?php if ($isVideo): ?>
                    <?php if (!empty($r['poster_path'])): ?>
                      <img src="<?= e(carousel_file_src((string)$r['poster_path'])) ?>" alt="">
                    <?php else: ?>
                      <video src="<?= e(carousel_file_src((string)$r['media_path'])) ?>" muted preload="metadata" playsinline></video>
                    <?php endif; ?>
                  <?php else: ?>
                    <img src="<?= e(carousel_file_src((string)$r['media_path'])) ?>" alt="">
                  <?php endif; ?>
                  <div class="cm-preview-meta">
                    <div><strong>File:</strong> <?= e((string)$r['media_path']) ?></div>
                    <?php if (!empty($r['poster_path'])): ?><div><strong>Poster:</strong> <?= e((string)$r['poster_path']) ?></div><?php endif; ?>
                  </div>
                </div>

                <div>
                  <form method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="carousel_action" value="update">
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">

                    <div class="cm-fields">
                      <div class="field">
                        <label>Title</label>
                        <input type="text" name="c_title" value="<?= e((string)$r['title']) ?>" placeholder="Card title">
                      </div>
                      <div class="field">
                        <label>ALT text</label>
                        <input type="text" name="c_alt" value="<?= e((string)$r['alt_text']) ?>" placeholder="Image description">
                      </div>
                      <div class="field full">
                        <label>Caption</label>
                        <textarea name="c_caption" style="min-height:64px;" placeholder="Short description"><?= e((string)$r['caption']) ?></textarea>
                      </div>
                      <div class="field">
                        <label>Icon</label>
                        <select name="c_icon"><?php foreach ($icons as $k => $lbl): ?><option value="<?= e($k) ?>" <?= $r['icon'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></select>
                      </div>
                      <div class="field">
                        <label>Sort Order</label>
                        <input type="number" name="c_sort" value="<?= (int)$r['sort_order'] ?>">
                      </div>
                      <div class="field">
                        <label>Status</label>
                        <select name="c_status">
                          <option value="active" <?= $r['status'] === 'active' ? 'selected' : '' ?>>Active (show on website)</option>
                          <option value="inactive" <?= $r['status'] === 'inactive' ? 'selected' : '' ?>>Inactive (hide)</option>
                        </select>
                      </div>
                      <div class="field">
                        <label>Type</label>
                        <input type="text" value="<?= $isVideo ? 'Video' : 'Image' ?>" disabled>
                      </div>
                    </div>

                    <div class="cm-replace">
                      <?php if ($isVideo): ?>
                        <div class="cm-replace-title">Replace Video (optional)</div>
                        <div class="hint">Nayi video select karen sirf tab jab current video change karni ho. Khali chhoren to current video rahegi.</div>
                        <input type="file" name="c_video" accept="video/mp4,video/webm,video/ogg,video/quicktime" style="margin-bottom:10px;">
                        <div class="cm-replace-title" style="margin-top:4px;">Replace Poster (optional)</div>
                        <img id="edit_poster_preview_<?= (int)$r['id'] ?>" class="thumb" style="width:140px;height:auto;display:none;margin-bottom:8px;" src="" alt="">
                        <input type="hidden" name="c_poster_path" id="edit_poster_path_<?= (int)$r['id'] ?>" value="">
                        <div class="cm-replace-row">
                          <input type="file" name="c_poster" accept="image/*">
                          <button type="button" class="btn btn-outline btn-sm btn-media-pick" data-target="edit_poster_path_<?= (int)$r['id'] ?>" data-preview="edit_poster_preview_<?= (int)$r['id'] ?>">Choose Poster from Media</button>
                        </div>
                      <?php else: ?>
                        <div class="cm-replace-title">Replace Image (optional)</div>
                        <div class="hint">Nayi image upload karen ya Media Library se choose karen. Khali chhoren to current image rahegi.</div>
                        <img id="edit_media_preview_<?= (int)$r['id'] ?>" class="thumb" style="width:140px;height:auto;display:none;margin-bottom:8px;" src="" alt="">
                        <input type="hidden" name="c_media_path" id="edit_media_path_<?= (int)$r['id'] ?>" value="">
                        <div class="cm-replace-row">
                          <input type="file" name="c_image" accept="image/*">
                          <button type="button" class="btn btn-outline btn-sm btn-media-pick" data-target="edit_media_path_<?= (int)$r['id'] ?>" data-preview="edit_media_preview_<?= (int)$r['id'] ?>">Choose from Media</button>
                        </div>
                      <?php endif; ?>
                    </div>

                    <div class="cm-actions">
                      <button class="btn btn-primary btn-sm" type="submit">Save Changes</button>
                      <span class="cm-muted-note">Save karne se details aur nayi media (agar select ki ho) dono update hongi.</span>
                    </div>
                  </form>

                  <form method="post" onsubmit="return confirm('Delete this carousel card<?= $isVideo ? ' and its video file' : '' ?>?')" style="margin-top:8px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="carousel_action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <button class="btn btn-danger btn-sm" type="submit">Delete Card</button>
                  </form>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <script>
    (function () {
      var sel = document.getElementById('carouselType');
      if (!sel) return;
      function sync() {
        var type = sel.value;
        document.querySelectorAll('[data-type-block]').forEach(function (el) {
          el.style.display = el.getAttribute('data-type-block') === type ? '' : 'none';
        });
      }
      sel.addEventListener('change', sync);
      sync();
    })();
    </script>
    <?php
}
