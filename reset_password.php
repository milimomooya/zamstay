<?php
$pageTitle = 'Choose New Password - ZAMSTAY';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$token = $_GET['token'] ?? '';
$error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);

if (empty($_SESSION['reset_password_csrf'])) {
    $_SESSION['reset_password_csrf'] = bin2hex(random_bytes(32));
}
?>

<main class="main-content login-page">
    <div class="login-shell">
        <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <div class="card login-card">
            <div class="login-heading"><h1>Choose a new password</h1><p>Use a strong password you do not use elsewhere.</p></div>
            <form action="auth/reset_password_process.php" method="POST" class="login-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['reset_password_csrf']) ?>">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                <div class="form-group"><label for="password" class="form-label">New Password</label><input type="password" id="password" name="password" class="form-input" minlength="8" autocomplete="new-password" required></div>
                <div class="form-group"><label for="confirm_password" class="form-label">Confirm New Password</label><input type="password" id="confirm_password" name="confirm_password" class="form-input" minlength="8" autocomplete="new-password" required></div>
                <button type="submit" class="btn btn-primary login-submit">Update password</button>
            </form>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
