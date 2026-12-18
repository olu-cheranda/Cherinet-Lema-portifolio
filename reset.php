<?php
require_once __DIR__ . '/inc/init.php';

$errors = [];
$adminId = (int) ($_SESSION['admin_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? '')) {
        $errors[] = 'Session expired. Please refresh the page and try again.';
    } else {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $stmt = $pdo->prepare("SELECT username, password FROM admins WHERE id = ?");
        $stmt->execute([$adminId]);
        $admin = $stmt->fetch();

        if (!$admin) {
            $errors[] = 'Your account could not be found.';
        } elseif (!password_verify($currentPassword, $admin['password'])) {
            $errors[] = 'The current password is incorrect.';
        } elseif (strlen($newPassword) < 10) {
            $errors[] = 'New password must be at least 10 characters.';
        } elseif ($newPassword === $currentPassword) {
            $errors[] = 'New password must be different from the current password.';
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = 'The two new passwords do not match.';
        } elseif (strcasecmp($newPassword, $admin['username']) === 0) {
            $errors[] = 'Password must not match your username.';
        } else {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
            $update->execute([$hash, $adminId]);

            if ($update->rowCount() === 1) {
                session_regenerate_id(true);
                flash('Password changed successfully.');
                header('Location: ' . url('admin/reset.php'));
                exit;
            }

            $errors[] = 'Password could not be changed. Please try again.';
        }
    }
}

$adminTitle = 'Change Password';
include __DIR__ . '/inc/header.php';
?>

<div class="admin-head">
  <h1>Change Password</h1>
</div>

<div class="panel" style="max-width: 620px;">
  <?php foreach ($errors as $error): ?>
    <div class="alert error"><?= e($error) ?></div>
  <?php endforeach; ?>

  <form method="post" class="admin-form" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <label>Current password
      <input type="password" name="current_password" required autocomplete="current-password">
    </label>

    <label>New password
      <input type="password" name="new_password" required minlength="10" autocomplete="new-password">
      <small>Use at least 10 characters. A longer passphrase is recommended.</small>
    </label>

    <label>Confirm new password
      <input type="password" name="confirm_password" required minlength="10" autocomplete="new-password">
    </label>

    <button class="btn btn-dark" type="submit">Update password</button>
  </form>
</div>

<?php include __DIR__ . '/inc/footer.php'; ?>