<?php
require_once __DIR__ . '/inc/init.php';
$self = url('admin/categories.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? '')) { flash('Session expired. Try again.', 'error'); header('Location: ' . $self); exit; }
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'save') {
        $name  = trim($_POST['name'] ?? '');
        $order = (int) ($_POST['sort_order'] ?? 0);

        if ($name === '' || mb_strlen($name) > 60) {
            flash('Category name is required (maximum 60 characters).', 'error');
        } elseif ($id) {
            // The web address (slug) stays the same, so existing links keep working
            $pdo->prepare("UPDATE categories SET name=?, sort_order=? WHERE id=?")->execute([$name, $order, $id]);
            flash('Category updated.');
        } else {
            $base = slugify($name); $slug = $base; $i = 2;
            $chk = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE slug = ?");
            while (true) {
                $chk->execute([$slug]);
                if (!$chk->fetchColumn()) break;
                $slug = $base . '-' . $i++;
            }
            $pdo->prepare("INSERT INTO categories (name, slug, sort_order) VALUES (?,?,?)")->execute([$name, $slug, $order]);
            flash('Category added.');
        }
    }

    if ($action === 'delete' && $id) {
        $n = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE category_id = ?");
        $n->execute([$id]);
        if ($n->fetchColumn() > 0) {
            flash('This category still has projects. Move or delete them first.', 'error');
        } else {
            $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
            flash('Category deleted.');
        }
    }
    header('Location: ' . $self);
    exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $q = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $q->execute([(int) $_GET['edit']]);
    $edit = $q->fetch() ?: null;
}

$adminTitle = 'Categories';
include __DIR__ . '/inc/header.php';

$rows = $pdo->query("
    SELECT c.*, (SELECT COUNT(*) FROM projects p WHERE p.category_id = c.id) AS n
    FROM categories c ORDER BY sort_order, id
")->fetchAll();
$nextOrder = (int) $pdo->query("SELECT COALESCE(MAX(sort_order),0)+1 FROM categories")->fetchColumn();
?>

<div class="admin-head"><h1>Categories</h1></div>

<form method="post" class="admin-form panel">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
  <h2 style="margin-top:0"><?= $edit ? 'Edit category' : 'Add category' ?></h2>
  <div class="row2">
    <label>Name <input type="text" name="name" value="<?= e($edit['name'] ?? '') ?>" required maxlength="60"></label>
    <label>Order <input type="number" name="sort_order" value="<?= (int) ($edit['sort_order'] ?? $nextOrder) ?>"></label>
  </div>
  <div class="btn-row">
    <button class="btn btn-dark" type="submit"><?= $edit ? 'Save changes' : 'Add category' ?></button>
    <?php if ($edit): ?><a class="btn btn-outline-dark" href="<?= $self ?>">Cancel</a><?php endif; ?>
  </div>
</form>

<table class="admin-table">
  <tr><th>Name</th><th>Projects</th><th>Order</th><th></th></tr>
  <?php foreach ($rows as $c): ?>
    <tr>
      <td><?= e($c['name']) ?></td>
      <td><?= (int) $c['n'] ?></td>
      <td><?= (int) $c['sort_order'] ?></td>
      <td class="actions">
        <a href="<?= $self ?>?edit=<?= (int) $c['id'] ?>">Edit</a>
        <form method="post" onsubmit="return confirm('Delete this category?')">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
          <input type="hidden" name="action" value="delete">
          <button class="link-danger">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table>

<?php include __DIR__ . '/inc/footer.php'; ?>