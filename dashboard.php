<?php
$adminTitle = 'Dashboard';
include __DIR__ . '/inc/header.php';

$stats = [
    'Projects'        => $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn(),
    'Project images'  => $pdo->query("SELECT COUNT(*) FROM project_images")->fetchColumn(),
    'Services'        => $pdo->query("SELECT COUNT(*) FROM services")->fetchColumn(),
    'Unread messages' => $pdo->query("SELECT COUNT(*) FROM messages WHERE is_read = 0")->fetchColumn(),
];

$latest = $pdo->query("SELECT * FROM messages ORDER BY id DESC LIMIT 5")->fetchAll();
?>

<h1>Dashboard</h1>
<p class="muted">Welcome, <?= e($_SESSION['admin_name']) ?>.</p>

<div class="stats">
  <?php foreach ($stats as $label => $num): ?>
    <div class="stat"><strong><?= (int)$num ?></strong><span><?= e($label) ?></span></div>
  <?php endforeach; ?>
</div>

<h2>Latest messages</h2>
<?php if (!$latest): ?>
  <p class="muted">No messages yet.</p>
<?php else: ?>
  <table class="admin-table">
    <tr><th>Date</th><th>Name</th><th>Subject</th><th>Type</th></tr>
    <?php foreach ($latest as $m): ?>
      <tr class="<?= $m['is_read'] ? '' : 'unread' ?>">
        <td><?= e(date('d M Y', strtotime($m['created_at']))) ?></td>
        <td><?= e($m['name']) ?></td>
        <td><?= e($m['subject']) ?></td>
        <td><?= e($m['project_type']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>

<?php include __DIR__ . '/inc/footer.php'; ?>