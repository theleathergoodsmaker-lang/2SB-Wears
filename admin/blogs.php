<?php
declare(strict_types=1);
$active = 'blogs';
$pageTitle = 'Blog Posts';
$pageSub = 'Manage SEO-friendly blog content.';
require_once __DIR__ . '/_layout_top.php';

if (is_post() && ($_POST['action'] ?? '') === 'delete') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);
    $row = db_one('SELECT title, featured_image FROM blogs WHERE id=?', [$id]);
    if ($row) {
        if (!empty($row['featured_image']) && strpos($row['featured_image'],'images/')!==0) delete_upload($row['featured_image']);
        db_exec('DELETE FROM blog_tag_map WHERE blog_id=?', [$id]);
        db_exec('DELETE FROM blog_related WHERE blog_id=? OR related_blog_id=?', [$id,$id]);
        db_exec('DELETE FROM blogs WHERE id=?', [$id]);
        log_activity('delete','blog',$id,'Deleted blog: '.$row['title']);
        flash('success','Blog post deleted.');
    }
    redirect(ADMIN_URL.'/blogs/');
}

$q = trim((string)($_GET['q'] ?? ''));
$where=''; $params=[];
if ($q!==''){ $where='WHERE title LIKE ? OR slug LIKE ?'; $params=["%$q%","%$q%"]; }
$rows = db_all("SELECT id,title,slug,status,author_name,publish_at,updated_at,featured_image,meta_description,seo_title FROM blogs $where ORDER BY updated_at DESC, id DESC", $params);
?>
<div class="panel">
  <div class="panel-head"><div><h2>All Blog Posts</h2><p><?= count($rows) ?> posts</p></div><a class="btn btn-primary" href="<?= e(ADMIN_URL) ?>/blog-edit/">+ Add Blog Post</a></div>
  <div class="panel-body" style="padding-bottom:0;">
    <form class="filters" method="get"><input type="text" name="q" value="<?= e($q) ?>" placeholder="Search posts..."><button class="btn btn-outline" type="submit">Search</button></form>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>Image</th><th>Title</th><th>Author</th><th>Status</th><th>SEO</th><th>Updated</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if(!$rows): ?><tr><td colspan="7" class="muted">No blog posts found.</td></tr><?php endif; ?>
      <?php foreach($rows as $r): $seoOk = trim((string)$r['seo_title'])!=='' && trim((string)$r['meta_description'])!==''; ?>
      <tr>
        <td><?php if(!empty($r['featured_image'])): ?><img class="thumb" src="<?= e(uploads_url($r['featured_image'])) ?>" alt=""><?php else: ?><span class="muted">—</span><?php endif; ?></td>
        <td><strong><?= e($r['title']) ?></strong><div class="muted" style="font-size:11px;"><?= e($r['slug']) ?></div></td>
        <td><?= e($r['author_name'] ?: '—') ?></td>
        <td><?= status_badge($r['status']) ?></td>
        <td><?= $seoOk ? status_badge('active') : status_badge('draft') ?></td>
        <td class="muted"><?= e(date('M j, Y', strtotime($r['updated_at']))) ?></td>
        <td><div class="actions">
          <a class="btn btn-outline btn-sm" href="<?= e(ADMIN_URL) ?>/blog-edit/?id=<?= (int)$r['id'] ?>">Edit</a>
          <form method="post" style="display:inline" onsubmit="return confirm('Delete this post?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-danger btn-sm">Delete</button></form>
        </div></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
