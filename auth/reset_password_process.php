<?php
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../forgot_password.php');
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? '';
$token = $_POST['token'] ?? '';
$password = $_POST['password'] ?? '';
$confirmation = $_POST['confirm_password'] ?? '';
if (!is_string($csrfToken) || !hash_equals($_SESSION['reset_password_csrf'] ?? '', $csrfToken)
    || !is_string($token) || strlen($token) !== 64 || $password !== $confirmation || strlen($password) < 8) {
    $_SESSION['error'] = 'The reset link or password details are invalid.';
    header('Location: ../reset_password.php?token=' . urlencode(is_string($token) ? $token : ''));
    exit;
}

try {
    $db = getDBConnection();
    ensurePasswordResetTable($db);
    $resetStmt = $db->prepare('SELECT id, user_id FROM password_resets WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at >= CURRENT_TIMESTAMP LIMIT 1');
    $resetStmt->execute([':token_hash' => hash('sha256', $token)]);
    $reset = $resetStmt->fetch();
    if (!$reset) {
        $_SESSION['error'] = 'This reset link is invalid or has expired.';
        header('Location: ../forgot_password.php');
        exit;
    }

    $db->beginTransaction();
    $db->prepare('UPDATE users SET password = :password WHERE id = :user_id')->execute([
        ':password' => password_hash($password, PASSWORD_BCRYPT), ':user_id' => $reset['user_id'],
    ]);
    $db->prepare('UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE id = :id')->execute([':id' => $reset['id']]);
    $db->commit();
    unset($_SESSION['reset_password_csrf']);
    $_SESSION['success'] = 'Your password has been updated. You can now sign in.';
    header('Location: ../login.php');
    exit;
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
    error_log('ZAMSTAY password reset error: ' . $e->getMessage());
    $_SESSION['error'] = 'We could not update your password. Please request a new link.';
    header('Location: ../forgot_password.php');
    exit;
}
