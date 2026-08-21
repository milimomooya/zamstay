<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../forgot_password.php');
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? '';
$email = strtolower(trim($_POST['email'] ?? ''));
if (!is_string($csrfToken) || !hash_equals($_SESSION['forgot_password_csrf'] ?? '', $csrfToken)) {
    $_SESSION['error'] = 'Your request expired. Please try again.';
    header('Location: ../forgot_password.php');
    exit;
}

$confirmation = 'If that email is registered, a password reset link has been sent.';
try {
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $db = getDBConnection();
        ensurePasswordResetTable($db);
        $userStmt = $db->prepare('SELECT id, full_name, email FROM users WHERE email = :email LIMIT 1');
        $userStmt->execute([':email' => $email]);
        $user = $userStmt->fetch();

        if ($user) {
            $db->prepare('DELETE FROM password_resets WHERE user_id = :user_id OR expires_at < CURRENT_TIMESTAMP')
                ->execute([':user_id' => $user['id']]);
            $token = bin2hex(random_bytes(32));
            $db->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, :expires_at)')
                ->execute([
                    ':user_id' => $user['id'],
                    ':token_hash' => hash('sha256', $token),
                    ':expires_at' => date('Y-m-d H:i:s', time() + 3600),
                ]);

            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = preg_replace('/[^A-Za-z0-9.:-]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
            $basePath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
            $resetUrl = $scheme . '://' . $host . $basePath . '/reset_password.php?token=' . urlencode($token);
            sendPasswordResetEmail($user['email'], $user['full_name'], $resetUrl);
        }
    }
} catch (Exception $e) {
    error_log('ZAMSTAY password reset request error: ' . $e->getMessage());
}

unset($_SESSION['forgot_password_csrf']);
$_SESSION['success'] = $confirmation;
header('Location: ../forgot_password.php');
exit;
