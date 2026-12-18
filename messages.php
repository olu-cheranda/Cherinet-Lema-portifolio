<?php
require_once __DIR__ . '/inc/init.php';
$self = url('admin/messages.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? '')) { flash('Session expired. Try again.', 'error'); header('Location: ' . $self); exit; }
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'delete' && $id) {
        $pdo->prepare("DELETE FROM messages WHERE id = ?")->execute([$id]);
        flash('Message deleted.');
    }
    if ($action === 'unread' && $id) {
        $pdo->prepare("UPDATE messages SET is_read = 0 WHERE id = ?")->execute([$id]);
        flash('Marked as unread.');
    }
    header('Location: ' . $self);
    exit;
}

// Single message view (opening it marks it as read)
$view = null;
if (isset($_GET['id'])) {
    $q = $pdo->prepare("SELECT * FROM messages WHERE id = ?");
    $q->execute([(int) $_GET['id']]);
    $view = $q->fetch();
    if ($view && !$view['is_read']) {
        $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?")->execute([$view['id']]);
    }
}

$adminTitle = 'Messages';
include __DIR__ . '/inc/header.php';

$list = $pdo->query("SELECT * FROM messages ORDER BY id DESC")->fetchAll();
?>

<div class="admin-head"><h1>Messages</h1></div>

<?php if ($view): ?>
  <div class="panel msg-view">
    <p class="muted"><?= e(date('d M Y, H:i', strtotime($view['created_at']))) ?></p>
    <h2><?= e($view['subject']) ?></h2>
    <p><strong><?= e($view['name']) ?></strong> &lt;<?= e($view['email']) ?>&gt;<br>
       <span class="muted">Project type: <?= e($view['project_type']) ?></span></p>
    <div class="msg-body"><?= nl2br(e($view['message'])) ?></div>

    <div class="btn-row">
      <a class="btn btn-dark"
         href="mailto:<?= e($view['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $view['subject'])) ?>">Reply by email</a>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= (int) $view['id'] ?>">
        <input type="hidden" name="action" value="unread">
        <button class="btn btn-outline-dark">Mark unread</button>
      </form>
      <form method="post" onsubmit="return confirm('Delete this message?')">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= (int) $view['id'] ?>">
        <input type="hidden" name="action" value="delete">
        <button class="btn btn-outline-dark">Delete</button>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php if (!$list): ?>
  <p class="muted">No messages yet.</p>
<?php else: ?>
  <table class="admin-table">
    <tr><th>Date</th><th>Name</th><th>Subject</th><th>Type</th><th></th></tr>
    <?php foreach ($list as $m): ?>
      <tr class="<?= $m['is_read'] ? '' : 'unread' ?>">
        <td><?= e(date('d M Y', strtotime($m['created_at']))) ?></td>
        <td><?= e($m['name']) ?></td>
        <td><?= e($m['subject']) ?></td>
        <td><?= e($m['project_type']) ?></td>
        <td class="actions"><a href="<?= $self ?>?id=<?= (int) $m['id'] ?>">Open</a></td>
      </tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>

<?php include __DIR__ . '/inc/footer.php'; ?>