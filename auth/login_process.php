<?php
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';
$csrfToken = $_POST['csrf_token'] ?? '';

if (!is_string($csrfToken) || !hash_equals($_SESSION['login_csrf_token'] ?? '', $csrfToken)) {
    $_SESSION['error'] = 'Your sign-in session expired. Please try again.';
    header('Location: ../login.php');
    exit;
}

if ($email === '' || $password === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = 'Please enter both email address and password.';
    header('Location: ../login.php');
    exit;
}

try {
    $db = getDBConnection();
    $stmt = $db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Successful login
        session_regenerate_id(true);
        unset($_SESSION['login_csrf_token']);
        $_SESSION['user'] = [
            'id' => $user['id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'phone' => $user['phone'],
            'university' => $user['university'],
            'avatar' => $user['avatar'],
            'is_verified' => $user['is_verified']
        ];

        // Record log in login_logs
        $logStmt = $db->prepare('INSERT INTO login_logs (user_id, ip_address, user_agent) VALUES (:uid, :ip, :ua)');
        $logStmt->execute([
            ':uid' => $user['id'],
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? 'Web Browser'
        ]);

        $_SESSION['success'] = 'Welcome back, ' . htmlspecialchars($user['full_name']) . '!';
        
        // Redirect based on role
        if ($user['role'] === 'admin') {
            header('Location: ../dashboard.php');
        } elseif ($user['role'] === 'owner') {
            header('Location: ../dashboard.php');
        } else {
            header('Location: ../houses.php');
        }
        exit;
    } else {
        $_SESSION['error'] = 'Invalid email address or password combination.';
        header('Location: ../login.php');
        exit;
    }
} catch (Exception $e) {
    error_log('ZAMSTAY login error: ' . $e->getMessage());
    $_SESSION['error'] = 'We could not sign you in right now. Please try again.';
    header('Location: ../login.php');
    exit;
}
