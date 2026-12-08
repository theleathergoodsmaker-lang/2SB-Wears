<?php
declare(strict_types=1);
$active = 'redirects';
$pageTitle = 'Redirects';
$pageSub = 'Manage 301/302 redirects to protect SEO when URLs change.';
require_once __DIR__ . '/_layout_top.php';

if (is_post()) {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $from = trim((string)$_POST['from_url']);
        $to = trim((string)$_POST['to_url']);
        $type = ($_POST['type'] ?? '301') === '302' ? '302' : '301';
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        if ($from === '' || $to === '') { flash('error','From and To URLs are required.'); redirect(ADMIN_URL.'/redirects/'); }
        if ($from[0] !== '/') $from = '/'.ltrim($from,'/');
        try {
            if ($id) {
                db_exec('UPDATE redirects SET from_url=?, to_url=?, type=?, is_active=? WHERE id=?', [$from,$to,$type,$is_active,$id]);
                log_activity('update','redirect',$id,"$from -> $to");
                flash('success','Redirect updated.');
            } else {
                $nid = db_insert('INSERT INTO redirects (from_url,to_url,type,is_active,created_at) VALUES (?,?,?,?,?)', [$from,$to,$type,$is_active,now_iso()]);
                log_activity('create','redirect',$nid,"$from -> $to");
                flash('success','Redirect created.');
            }
        } catch (Throwable $e) { flash('error','Could not save redirect (duplicate From URL?).'); }
        redirect(ADMIN_URL.'/redirects/');
    }
    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        db_exec('DELETE FROM redirects WHERE id=?', [$id]);
        log_activity('delete','redirect',$id,'Deleted redirect');
        flash('success','Redirect deleted.');
        redirect(ADMIN_URL.'/redirects/');
    }
}

$edit = null;
if (isset($_GET['edit'])) $edit = db_one('SELECT * FROM redirects WHERE id=?', [(int)$_GET['edit']]);
$rows = db_all('SELECT * FROM redirects ORDER BY id DESC');
?>
<div class="split">
  <div>
    <div class="panel"><div class="panel-head"><div><h2>Redirect Rules</h2><p><?= count($rows) ?> rules</p></div></div>
      <div class="table-wrap"><table>
        <thead><tr><th>From</th><th>To</th><th>Type</th><th>Active</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if(!$rows): ?><tr><td colspan="5" class="muted">No redirects.</td></tr><?php endif; ?>
          <?php foreach($rows as $r): ?>
          <tr>
            <td><?= e($r['from_url']) ?></td><td class="muted"><?= e($r['to_url']) ?></td><td><?= e($r['type']) ?></td>
            <td><?= $r['is_active'] ? status_badge('active') : status_badge('inactive') ?></td>
            <td><div class="actions">
              <a class="btn btn-outline btn-sm" href="<?= e(ADMIN_URL) ?>/redirects/?edit=<?= (int)$r['id'] ?>">Edit</a>
              <form method="post" style="display:inline" onsubmit="return confirm('Delete redirect?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-danger btn-sm">Delete</button></form>
            </div></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>
  <div>
    <div class="panel"><div class="panel-head"><div><h2><?= $edit ? 'Edit Redirect' : 'Add Redirect' ?></h2></div></div>
      <div class="panel-body">
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
          <div class="field" style="margin-bottom:12px;"><label>From URL (path)</label><input type="text" name="from_url" required value="<?= e((string)($edit['from_url'] ?? '')) ?>" placeholder="/old-page"></div>
          <div class="field" style="margin-bottom:12px;"><label>To URL (path or full URL)</label><input type="text" name="to_url" required value="<?= e((string)($edit['to_url'] ?? '')) ?>" placeholder="/new-page"></div>
          <div class="field" style="margin-bottom:12px;"><label>Type</label><select name="type"><option value="301" <?= (($edit['type'] ?? '301')==='301')?'selected':'' ?>>301 Permanent</option><option value="302" <?= (($edit['type'] ?? '')==='302')?'selected':'' ?>>302 Temporary</option></select></div>
          <div class="field" style="margin-bottom:12px;"><label class="checkline"><input type="checkbox" name="is_active" value="1" <?= (($edit['is_active'] ?? 1)==1)?'checked':'' ?>> Active</label></div>
          <div class="form-actions"><button class="btn btn-primary" type="submit">Save Redirect</button><?php if($edit): ?><a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/redirects/">Cancel</a><?php endif; ?></div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
