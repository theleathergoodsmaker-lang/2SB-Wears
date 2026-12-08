<?php
declare(strict_types=1);
$active = 'inquiries';
require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$row = db_one('SELECT i.*, p.name AS product_name FROM inquiries i LEFT JOIN products p ON p.id=i.product_id WHERE i.id=?', [$id]);
if (!$row) { flash('error','Inquiry not found.'); redirect(ADMIN_URL.'/inquiries/'); }
if (is_post()) {
    csrf_verify();
    $status = $_POST['status'] ?? $row['status'];
    $notes = trim((string)$_POST['notes']);
    if (!in_array($status,['new','in_progress','closed'],true)) $status='new';
    db_exec('UPDATE inquiries SET status=?, notes=?, updated_at=? WHERE id=?', [$status,$notes,now_iso(),$id]);
    log_activity('update','inquiry',$id,'Updated inquiry #'.$id);
    flash('success','Inquiry updated.');
    redirect(ADMIN_URL.'/inquiry-view/?id='.$id);
}
$pageTitle = 'Inquiry #'.$id;
$pageSub = 'View and manage this B2B inquiry.';
require_once __DIR__ . '/_layout_top.php';
?>
<div class="panel"><div class="panel-head"><div><h2>Inquiry Details</h2><p>Received <?= e(date('M j, Y H:i', strtotime($row['created_at']))) ?></p></div><a class="btn btn-outline" href="<?= e(ADMIN_URL) ?>/inquiries/">Back</a></div>
<div class="panel-body">
  <div class="form-grid">
    <div class="field"><label>Name</label><div><?= e($row['name']) ?></div></div>
    <div class="field"><label>Email</label><div><a href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a></div></div>
    <div class="field"><label>Phone</label><div><?= e($row['phone'] ?: '—') ?></div></div>
    <div class="field"><label>Company</label><div><?= e($row['company'] ?: '—') ?></div></div>
    <div class="field"><label>Country</label><div><?= e($row['country'] ?: '—') ?></div></div>
    <div class="field"><label>Type</label><div><?= e(strtoupper($row['type'])) ?></div></div>
    <div class="field"><label>Product</label><div><?= e($row['product_name'] ?: '—') ?></div></div>
    <div class="field"><label>Quantity / MOQ</label><div><?= e($row['quantity'] ?: '—') ?></div></div>
    <div class="field full"><label>Subject</label><div><?= e($row['subject'] ?: '—') ?></div></div>
    <div class="field full"><label>Message</label><div style="white-space:pre-wrap;background:#fafbf8;border:1px solid var(--line2);padding:14px;border-radius:10px;"><?= e($row['message'] ?: '—') ?></div></div>
  </div>
  <form method="post" class="mt-16">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
    <div class="form-grid">
      <div class="field"><label>Status</label><select name="status"><?php foreach(['new','in_progress','closed'] as $s): ?><option value="<?= $s ?>" <?= $row['status']===$s?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option><?php endforeach; ?></select></div>
      <div class="field full"><label>Internal Notes</label><textarea name="notes" style="min-height:100px;"><?= e((string)$row['notes']) ?></textarea></div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Update Inquiry</button></div>
  </form>
</div></div>
<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
