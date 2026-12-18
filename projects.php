<?php
require_once __DIR__ . '/inc/init.php';

// Actions: delete or toggle featured
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? '')) { flash('Session expired. Try again.', 'error'); header('Location: ' . url('admin/projects.php')); exit; }

    $id     = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'delete' && $id) {
        $p = $pdo->prepare("SELECT cover_image FROM projects WHERE id = ?");
        $p->execute([$id]);
        $cover = $p->fetchColumn();

        $imgs = $pdo->prepare("SELECT image FROM project_images WHERE project_id = ?");
        $imgs->execute([$id]);
        foreach ($imgs->fetchAll(PDO::FETCH_COLUMN) as $f) delete_file($f);
        delete_file($cover);

        $pdo->prepare("DELETE FROM projects WHERE id = ?")->execute([$id]); // image rows go too
        flash('Project deleted.');
    }

    if ($action === 'feature' && $id) {
        $pdo->prepare("UPDATE projects SET is_featured = 1 - is_featured WHERE id = ?")->execute([$id]);
        flash('Featured status changed.');
    }
    header('Location: ' . url('admin/projects.php'));
    exit;
}

$adminTitle = 'Projects';
include __DIR__ . '/inc/header.php';

$rows = $pdo->query("
    SELECT p.*, c.name AS category,
           (SELECT COUNT(*) FROM project_images i WHERE i.project_id = p.id) AS img_count
    FROM projects p JOIN categories c ON c.id = p.category_id
    ORDER BY c.sort_order, p.id
")->fetchAll();
?>

<div class="admin-head">
  <h1>Projects</h1>
  <a class="btn btn-dark" href="<?= url('admin/project-edit.php') ?>">+ Add project</a>
</div>

<table class="admin-table">
  <tr><th></th><th>Title</th><th>Category</th><th>Images</th><th>Featured</th><th></th></tr>
  <?php foreach ($rows as $p): ?>
    <tr>
      <td class="thumb-cell">
        <?php if ($p['cover_image']): ?><img src="<?= e(url($p['cover_image'])) ?>" alt="">
        <?php else: ?><span class="no-thumb">—</span><?php endif; ?>
      </td>
      <td><?= e($p['title']) ?></td>
      <td><?= e($p['category']) ?></td>
      <td><?= (int) $p['img_count'] ?></td>
      <td>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <input type="hidden" name="action" value="feature">
          <button class="pill <?= $p['is_featured'] ? 'on' : '' ?>"><?= $p['is_featured'] ? 'Yes' : 'No' ?></button>
        </form>
      </td>
      <td class="actions">
        <a href="<?= url('admin/project-edit.php?id=' . (int) $p['id']) ?>">Edit</a>
        <a href="<?= url('project-details.php?slug=' . urlencode($p['slug'])) ?>" target="_blank">View</a>
        <form method="post" onsubmit="return confirm('Delete this project and all its images? This cannot be undone.')">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <input type="hidden" name="action" value="delete">
          <button class="link-danger">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table>

<?php include __DIR__ . '/inc/footer.php'; ?>