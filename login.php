<?php
$pageTitle = 'Sign In to ZAMSTAY';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);

if (empty($_SESSION['login_csrf_token'])) {
    $_SESSION['login_csrf_token'] = bin2hex(random_bytes(32));
}
?>

<main class="main-content login-page">
    <div class="login-shell">
        <?php if ($error): ?>
            <div class="alert alert-error">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <div class="card login-card">
            <div class="login-heading">
                <h1>Welcome back</h1>
                <p>Sign in to manage your bookings or boarding listings.</p>
            </div>

            <!-- Demo Quick Logins Box -->
            <div style="background: rgba(16, 185, 129, 0.08); border: 1px dashed var(--accent-emerald); padding: 1rem; border-radius: var(--radius-md); margin-bottom: 1.75rem; text-align: center;">
                <div style="font-size: 0.8rem; font-weight: 700; color: var(--accent-emerald); text-transform: uppercase; margin-bottom: 0.5rem;">⚡ Quick Demo Login</div>
                <div style="display: flex; gap: 0.5rem; justify-content: center; flex-wrap: wrap;">
                    <button type="button" class="btn btn-sm btn-secondary" data-demo-role="student">Student Account</button>
                    <button type="button" class="btn btn-sm btn-secondary" data-demo-role="owner">Owner Account</button>
                    <button type="button" class="btn btn-sm btn-secondary" data-demo-role="admin">Admin Portal</button>
                </div>
            </div>

            <form action="auth/login_process.php" method="POST" class="login-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['login_csrf_token']) ?>">
                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" id="email" name="email" class="form-input" placeholder="e.g. student@unza.zm" autocomplete="email" autocapitalize="none" required>
                </div>

                <div class="form-group">
                    <div class="password-label-row">
                        <label for="password" class="form-label">Password</label>
                        <a href="forgot_password.php" class="forgot-password-link">Forgot password?</a>
                    </div>
                    <div class="password-field">
                        <input type="password" id="password" name="password" class="form-input" placeholder="Enter your password" autocomplete="current-password" required>
                        <button type="button" class="password-toggle" aria-controls="password" aria-pressed="false">Show</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary login-submit">
                    Sign In to Account
                </button>
            </form>

            <div class="login-register-link">
                Don't have a ZAMSTAY account? <a href="register.php" style="color: var(--accent-emerald); font-weight: 600;">Create Account</a>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
