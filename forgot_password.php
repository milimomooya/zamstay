<?php
$pageTitle = 'Reset Password - ZAMSTAY';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);

if (empty($_SESSION['forgot_password_csrf'])) {
    $_SESSION['forgot_password_csrf'] = bin2hex(random_bytes(32));
}
?>

<main class="main-content login-page">
    <div class="login-shell">
        <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

        <div class="card login-card">
            <div class="login-heading">
                <h1>Reset your password</h1>
                <p>Enter your account email and we’ll send a secure reset link.</p>
            </div>
            <form action="auth/forgot_password_process.php" method="POST" class="login-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['forgot_password_csrf']) ?>">
                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" id="email" name="email" class="form-input" autocomplete="email" autocapitalize="none" required>
                </div>
                <button type="submit" class="btn btn-primary login-submit">Send reset link</button>
            </form>
            <div class="login-register-link"><a href="login.php">Back to sign in</a></div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
