<?php
require_once __DIR__ . '/inc/init.php';
$self = url('admin/services.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? '')) { flash('Session expired. Try again.', 'error'); header('Location: ' . $self); exit; }
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'save') {
        $group = trim($_POST['group_name'] ?? '');
        $title = trim($_POST['title'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $order = (int) ($_POST['sort_order'] ?? 0);

        if ($group === '' || mb_strlen($group) > 60 || $title === '' || mb_strlen($title) > 100 || mb_strlen($desc) > 300) {
            flash('Group (max 60), title (max 100) and description (max 300) are required or too long.', 'error');
            header('Location: ' . $self . ($id ? '?edit=' . $id : '')); exit;
        }
        if ($id) {
            $pdo->prepare("UPDATE services SET group_name=?, title=?, description=?, sort_order=? WHERE id=?")
                ->execute([$group, $title, $desc, $order, $id]);
            flash('Service updated.');
        } else {
            $pdo->prepare("INSERT INTO services (group_name, title, description, sort_order) VALUES (?,?,?,?)")
                ->execute([$group, $title, $desc, $order]);
            flash('Service added.');
        }
    }
    if ($action === 'delete' && $id) {
        $pdo->prepare("DELETE FROM services WHERE id = ?")->execute([$id]);
        flash('Service removed.');
    }
    header('Location: ' . $self);
    exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $q = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $q->execute([(int) $_GET['edit']]);
    $edit = $q->fetch() ?: null;
}

$adminTitle = 'Services';
include __DIR__ . '/inc/header.php';

$rows   = $pdo->query("SELECT * FROM services ORDER BY sort_order, id")->fetchAll();
$groups = $pdo->query("SELECT DISTINCT group_name FROM services ORDER BY group_name")->fetchAll(PDO::FETCH_COLUMN);
$nextOrder = (int) $pdo->query("SELECT COALESCE(MAX(sort_order),0)+1 FROM services")->fetchColumn();
?>

<div class="admin-head"><h1>Services</h1></div>

<form method="post" class="admin-form panel">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
  <h2 style="margin-top:0"><?= $edit ? 'Edit service' : 'Add service' ?></h2>

  <div class="row2">
    <label>Group <small>(pick an existing one or type a new one)</small>
      <input type="text" name="group_name" list="groups" value="<?= e($edit['group_name'] ?? '') ?>" required maxlength="60">
      <datalist id="groups"><?php foreach ($groups as $g): ?><option value="<?= e($g) ?>"><?php endforeach; ?></datalist>
    </label>
    <label>Title
      <input type="text" name="title" value="<?= e($edit['title'] ?? '') ?>" required maxlength="100">
    </label>
  </div>
  <label>Short description
    <textarea name="description" rows="3" maxlength="300"><?= e($edit['description'] ?? '') ?></textarea>
  </label>
  <label>Order <small>(small number appears first)</small>
    <input type="number" name="sort_order" value="<?= (int) ($edit['sort_order'] ?? $nextOrder) ?>">
  </label>
  <div class="btn-row">
    <button class="btn btn-dark" type="submit"><?= $edit ? 'Save changes' : 'Add service' ?></button>
    <?php if ($edit): ?><a class="btn btn-outline-dark" href="<?= $self ?>">Cancel</a><?php endif; ?>
  </div>
</form>

<table class="admin-table">
  <tr><th>Group</th><th>Title</th><th>Order</th><th></th></tr>
  <?php foreach ($rows as $s): ?>
    <tr>
      <td><?= e($s['group_name']) ?></td>
      <td><?= e($s['title']) ?></td>
      <td><?= (int) $s['sort_order'] ?></td>
      <td class="actions">
        <a href="<?= $self ?>?edit=<?= (int) $s['id'] ?>">Edit</a>
        <form method="post" onsubmit="return confirm('Remove this service?')">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
          <input type="hidden" name="action" value="delete">
          <button class="link-danger">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table>

<?php include __DIR__ . '/inc/footer.php'; ?>