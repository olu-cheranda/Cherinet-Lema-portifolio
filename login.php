<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/admin-helpers.php';

if (is_admin()) {
    header('Location: ' . url('admin/dashboard.php'));
    exit;
}

$error  = '';
$ip     = client_ip();
$maxTry = 5;      // wrong attempts allowed
$window = 15;     // minutes

// Clean old attempts, then count recent ones from this IP
$pdo->exec("DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)");
$cnt = $pdo->prepare("SELECT COUNT(*) FROM login_attempts
                      WHERE ip = ? AND attempted_at > (NOW() - INTERVAL $window MINUTE)");
$cnt->execute([$ip]);
$locked = $cnt->fetchColumn() >= $maxTry;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($locked) {
        $error = "Too many failed attempts. Try again in $window minutes.";
    } elseif (!csrf_check($_POST['csrf'] ?? '')) {
        $error = 'Session expired. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        // Always run password_verify, so timing does not reveal if the username exists
        $hash  = $admin['password'] ?? '$2y$10$usesomesillystringforsaltandfakehashxxxxxxxxxxxxxxxxxxxxx';
        $valid = password_verify($password, $hash) && $admin;

        if ($valid) {
            session_regenerate_id(true);           // stops session fixation
            $_SESSION['admin_id']     = $admin['id'];
            $_SESSION['admin_name']   = $admin['username'];
            $_SESSION['last_active']  = time();
            $pdo->prepare("DELETE FROM login_attempts WHERE ip = ?")->execute([$ip]);

            if (password_needs_rehash($admin['password'], PASSWORD_DEFAULT)) {
                $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?")
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
            }
            header('Location: ' . url('admin/dashboard.php'));
            exit;
        }

        $pdo->prepare("INSERT INTO login_attempts (ip) VALUES (?)")->execute([$ip]);
        usleep(500000); // half-second delay slows guessing
        $error = 'Wrong username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Admin Login</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>">
</head>
<body class="login-body">
  <div class="login-box">
    <p class="eyebrow dark">ATELIER CHERINET LEMA</p>
    <h1>Admin Login</h1>

    <?php if (isset($_GET['created'])): ?><div class="alert success">Admin created. Please log in.</div><?php endif; ?>
    <?php if (isset($_GET['out'])): ?><div class="alert success">You are logged out.</div><?php endif; ?>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" class="contact-form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <label>Username <input type="text" name="username" required autofocus autocomplete="username"></label>
      <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
      <button class="btn btn-dark" type="submit">Log in</button>
    </form>
    <p class="back-link"><a href="<?= url('index.php') ?>">← Back to website</a></p>
  </div>
</body>
</html>