<?php
declare(strict_types=1);
$active = 'users';
$pageTitle = 'Users';
$pageSub = 'Admin users and roles.';
require_once __DIR__ . '/_layout_top.php';
$adminUser = require_role(['admin']);

if (is_post()) {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)$_POST['name']);
        $email = trim((string)$_POST['email']);
        $role = ($_POST['role'] ?? 'editor') === 'admin' ? 'admin' : 'editor';
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $password = (string)($_POST['password'] ?? '');
        if ($name==='' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('error','Valid name and email are required.'); redirect(ADMIN_URL.'/users/'); }
        $exists = db_one('SELECT id FROM users WHERE email=? AND id<>?', [$email,$id]);
        if ($exists) { flash('error','Email already exists.'); redirect(ADMIN_URL.'/users/'); }
        if ($id) {
            if ($password !== '') {
                db_exec('UPDATE users SET name=?,email=?,role=?,status=?,password_hash=?,updated_at=? WHERE id=?', [$name,$email,$role,$status,password_hash($password,PASSWORD_DEFAULT),now_iso(),$id]);
            } else {
                db_exec('UPDATE users SET name=?,email=?,role=?,status=?,updated_at=? WHERE id=?', [$name,$email,$role,$status,now_iso(),$id]);
            }
            log_activity('update','user',$id,'Updated user '.$email);
            flash('success','User updated.');
        } else {
            if (strlen($password) < 8) { flash('error','Password must be at least 8 characters.'); redirect(ADMIN_URL.'/users/'); }
            $nid = db_insert('INSERT INTO users (name,email,password_hash,role,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?)', [$name,$email,password_hash($password,PASSWORD_DEFAULT),$role,$status,now_iso(),now_iso()]);
            log_activity('create','user',$nid,'Created user '.$email);
            flash('success','User created.');
        }
        redirect(ADMIN_URL.'/users/');
    }
    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        if ($id === (int)$adminUser['id']) { flash('error','You cannot delete your own account.'); redirect(ADMIN_URL.'/users/'); }
        db_exec('DELETE FROM users WHERE id=?', [$id]);
        log_activity('delete','user',$id,'Deleted user');
        flash('success','User deleted.');
        redirect(ADMIN_URL.'/users/');
    }
}
$edit = isset($_GET['edit']) ? db_one('SELECT id,name,email,role,status FROM users WHERE id=?', [(int)$_GET['edit']]) : null;
$rows = db_all('SELECT id,name,email,role,status,last_login,created_at FROM users ORDER BY id ASC');
?>
<div class="split">
  <div>
    <div class="panel"><div class="panel-head"><div><h2>Users</h2><p>Role-based access (Admin / Editor).</p></div></div>
      <div class="table-wrap"><table>
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach($rows as $r): ?>
          <tr>
            <td><strong><?= e($r['name']) ?></strong></td><td><?= e($r['email']) ?></td><td><?= e($r['role']) ?></td><td><?= status_badge($r['status']) ?></td>
            <td class="muted"><?= $r['last_login'] ? e(date('M j, Y H:i', strtotime($r['last_login']))) : '—' ?></td>
            <td><div class="actions">
              <a class="btn btn-outline btn-sm" href="<?= e(ADMIN_URL) ?>/users/?edit=<?= (int)$r['id'] ?>">Edit</a>
              <?php if ((int)$r['id'] !== (int)$adminUser['id']): ?>
              <form method="post" style="display:inline" onsubmit="return confirm('Delete user?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-danger btn-sm">Delete</button></form>
              <?php endif; ?>
            </div></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>
  <div>
    <div class="panel"><div class="panel-head"><div><h2><?= $edit ? 'Edit User' : 'Add User' ?></h2></div></div>
      <div class="panel-body">
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
          <div class="field" style="margin-bottom:12px;"><label>Name</label><input type="text" name="name" required value="<?= e((string)($edit['name'] ?? '')) ?>"></div>
          <div class="field" style="margin-bottom:12px;"><label>Email</label><input type="email" name="email" required value="<?= e((string)($edit['email'] ?? '')) ?>"></div>
          <div class="field" style="margin-bottom:12px;"><label>Role</label><select name="role"><option value="admin" <?= (($edit['role'] ?? '')==='admin')?'selected':'' ?>>Admin</option><option value="editor" <?= (($edit['role'] ?? 'editor')==='editor')?'selected':'' ?>>Editor</option></select></div>
          <div class="field" style="margin-bottom:12px;"><label>Status</label><select name="status"><option value="active" <?= (($edit['status'] ?? 'active')==='active')?'selected':'' ?>>Active</option><option value="inactive" <?= (($edit['status'] ?? '')==='inactive')?'selected':'' ?>>Inactive</option></select></div>
          <div class="field" style="margin-bottom:12px;"><label><?= $edit ? 'New Password (leave blank to keep)' : 'Password *' ?></label><input type="password" name="password" <?= $edit ? '' : 'required' ?> minlength="8"></div>
          <div class="form-actions"><button class="btn btn-primary" type="submit">Save User</button><?php if($edit): ?><a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/users/">Cancel</a><?php endif; ?></div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
