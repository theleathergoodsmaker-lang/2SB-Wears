<?php
declare(strict_types=1);
$active = 'inquiries';
$pageTitle = 'Inquiries / Quotes';
$pageSub = 'B2B inquiries, quote requests and OEM/private label leads.';
require_once __DIR__ . '/_layout_top.php';

if (is_post() && ($_POST['action'] ?? '') === 'status') {
    csrf_verify();
    $id = (int)$_POST['id']; $status = $_POST['status'] ?? 'new';
    if (in_array($status,['new','in_progress','closed'],true)) {
        db_exec('UPDATE inquiries SET status=?, updated_at=? WHERE id=?', [$status, now_iso(), $id]);
        log_activity('update','inquiry',$id,'Inquiry status -> '.$status);
        flash('success','Inquiry updated.');
    }
    redirect(ADMIN_URL.'/inquiries/');
}

$status = trim((string)($_GET['status'] ?? ''));
$type = trim((string)($_GET['type'] ?? ''));
$where=[]; $params=[];
if (in_array($status,['new','in_progress','closed'],true)) { $where[]='i.status=?'; $params[]=$status; }
if (in_array($type,['general','quote','oem','contact'],true)) { $where[]='i.type=?'; $params[]=$type; }
$sqlWhere = $where ? ('WHERE '.implode(' AND ',$where)) : '';
$rows = db_all("SELECT i.*, p.name AS product_name FROM inquiries i LEFT JOIN products p ON p.id=i.product_id $sqlWhere ORDER BY i.id DESC LIMIT 200", $params);
?>
<div class="panel">
  <div class="panel-head"><div><h2>All Inquiries</h2><p><?= count($rows) ?> records</p></div></div>
  <div class="panel-body" style="padding-bottom:0;">
    <form class="filters" method="get">
      <select name="status"><option value="">All statuses</option><?php foreach(['new','in_progress','closed'] as $s): ?><option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option><?php endforeach; ?></select>
      <select name="type"><option value="">All types</option><?php foreach(['general','quote','oem','contact'] as $t): ?><option value="<?= $t ?>" <?= $type===$t?'selected':'' ?>><?= strtoupper($t) ?></option><?php endforeach; ?></select>
      <button class="btn btn-outline" type="submit">Filter</button>
    </form>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Name</th><th>Contact</th><th>Type</th><th>Product</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
      <?php if(!$rows): ?><tr><td colspan="7" class="muted">No inquiries yet.</td></tr><?php endif; ?>
      <?php foreach($rows as $r): ?>
      <tr>
        <td class="muted"><?= e(date('M j, Y H:i', strtotime($r['created_at']))) ?></td>
        <td><strong><?= e($r['name']) ?></strong><div class="muted" style="font-size:11px;"><?= e($r['company'] ?: '') ?></div></td>
        <td><div><?= e($r['email']) ?></div><div class="muted" style="font-size:11px;"><?= e($r['phone'] ?: '') ?></div></td>
        <td><?= e(strtoupper($r['type'])) ?></td>
        <td><?= e($r['product_name'] ?: '—') ?></td>
        <td><?= status_badge($r['status']) ?></td>
        <td><a class="btn btn-outline btn-sm" href="<?= e(ADMIN_URL) ?>/inquiry-view/?id=<?= (int)$r['id'] ?>">View</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
