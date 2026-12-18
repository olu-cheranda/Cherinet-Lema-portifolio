<?php
require_once __DIR__ . '/init.php';

$adminPage  = basename($_SERVER['PHP_SELF']);
$adminTitle = $adminTitle ?? 'Admin';
$unread = (int) $pdo->query("SELECT COUNT(*) FROM messages WHERE is_read = 0")->fetchColumn();
$nav = [
    'dashboard.php'  => ['Dashboard', ['dashboard.php']],
    'projects.php'   => ['Projects',  ['projects.php', 'project-edit.php']],
    'categories.php' => ['Categories', ['categories.php']],
    'services.php'   => ['Services',  ['services.php']],
    'messages.php'   => ['Messages',  ['messages.php']],
    'settings.php'   => ['Settings',  ['settings.php']],
    'reset.php'      => ['Password',  ['reset.php']],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($adminTitle) ?> | Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>">
</head>
<body class="admin">

<aside class="admin-side">
  <div class="admin-brand"><strong>ATELIER</strong><br>CHERINET LEMA</div>
  <nav>
    <?php foreach ($nav as $file => [$label, $pages]): ?>
      <a href="<?= url('admin/' . $file) ?>" class="<?= in_array($adminPage, $pages) ? 'active' : '' ?>">
        <?= e($label) ?>
        <?php if ($file === 'messages.php' && $unread): ?><span class="count"><?= $unread ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
    <a href="<?= url('index.php') ?>" target="_blank">View website ↗</a>
  </nav>
  <form method="post" action="<?= url('admin/logout.php') ?>">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <button class="logout" type="submit">Log out (<?= e($_SESSION['admin_name'] ?? '') ?>)</button>
  </form>
</aside>

<main class="admin-main">
<?php show_flash(); ?>