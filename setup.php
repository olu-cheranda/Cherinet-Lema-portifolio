<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/functions.php';

// Already set up? Block this page.
$count = (int) $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
if ($count > 0) {
    http_response_code(403);
    die('Setup is already done. Delete admin/setup.php for safety.');
}

$errors = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $pass1    = $_POST['password'] ?? '';
    $pass2    = $_POST['password2'] ?? '';

    if (!csrf_check($_POST['csrf'] ?? ''))                       $errors[] = 'Session expired. Try again.';
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username))      $errors[] = 'Username: 3 to 50 letters, numbers, dot, dash or underscore.';
    if (strlen($pass1) < 10)                                     $errors[] = 'Password must be at least 10 characters.';
    if ($pass1 !== $pass2)                                       $errors[] = 'The two passwords do not match.';

    if (!$errors) {
        $hash = password_hash($pass1, PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO admins (username, password) VALUES (?, ?)")
            ->execute([$username, $hash]);
        header('Location: ' . url('admin/login.php?created=1'));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Admin Setup</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>">
</head>
<body class="login-body">
  <div class="login-box">
    <h1>Create Admin</h1>
    <p class="muted">One-time setup. Choose a strong password you will remember.</p>

    <?php foreach ($errors as $err): ?><div class="alert error"><?= e($err) ?></div><?php endforeach; ?>

    <form method="post" class="contact-form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <label>Username <input type="text" name="username" value="<?= e($username) ?>" required></label>
      <label>Password (min 10 characters) <input type="password" name="password" required></label>
      <label>Repeat password <input type="password" name="password2" required></label>
      <button class="btn btn-dark" type="submit">Create admin</button>
    </form>
  </div>
</body>
</html>