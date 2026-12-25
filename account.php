<?php
require_once 'common.php';
require_page_access('account');
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $query = db()->prepare('SELECT password_hash FROM app_users WHERE id=? AND is_active=1');
    $query->execute([$_SESSION['user']['id']]);
    $passwordHash = $query->fetchColumn();

    if (!$passwordHash || !password_verify($currentPassword, $passwordHash)) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($newPassword) < 14) {
        $error = 'Use a new password with at least 14 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New passwords do not match.';
    } else {
        $update = db()->prepare('UPDATE app_users SET password_hash=? WHERE id=?');
        $update->execute([password_hash($newPassword, PASSWORD_DEFAULT), $_SESSION['user']['id']]);
        session_regenerate_id(true);
        $message = 'Password changed.';
    }
}

page_header('Account Security');
if ($message) echo '<p class="success">' . h($message) . '</p>';
if ($error) echo '<p class="error">' . h($error) . '</p>';
?>
<section class="panel">
    <form method="post" class="formgrid">
        <?=csrf_field()?>
        <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
        <label>New password<input type="password" name="new_password" autocomplete="new-password" minlength="14" required></label>
        <label>Confirm new password<input type="password" name="confirm_password" autocomplete="new-password" minlength="14" required></label>
        <button>Change password</button>
    </form>
</section>
<?php page_footer(); ?>