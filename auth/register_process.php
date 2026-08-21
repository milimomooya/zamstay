<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/uploads.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../register.php');
    exit;
}

$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');
$confirm_password = trim($_POST['confirm_password'] ?? '');
$role = trim($_POST['role'] ?? 'student');
$phone = trim($_POST['phone'] ?? '');
$university = trim($_POST['university'] ?? '');

// Validation
if (empty($full_name) || empty($email) || empty($password)) {
    $_SESSION['error'] = 'Please fill in all required fields.';
    header('Location: ../register.php');
    exit;
}

if ($password !== $confirm_password) {
    $_SESSION['error'] = 'Passwords do not match.';
    header('Location: ../register.php');
    exit;
}

if (!in_array($role, ['student', 'owner'])) {
    $role = 'student';
}

if ($role === 'owner' && ($_FILES['nrc_document']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    $_SESSION['error'] = 'Property owners must upload an NRC or ownership document for verification.';
    header('Location: ../register.php?role=owner');
    exit;
}

try {
    $db = getDBConnection();

    // Check if email already registered
    $checkStmt = $db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $checkStmt->execute([':email' => $email]);
    if ($checkStmt->fetch()) {
        $_SESSION['error'] = 'An account with this email address already exists.';
        header('Location: ../register.php');
        exit;
    }

    $avatar = storeUpload($_FILES['avatar'] ?? [], 'avatars', ['image/jpeg', 'image/png', 'image/webp']);
    $document = storeUpload($_FILES['nrc_document'] ?? [], 'verification', ['image/jpeg', 'image/png', 'image/webp', 'application/pdf']);
    $passHash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $db->prepare('INSERT INTO users (full_name, email, password, role, phone, university, avatar, is_verified) VALUES (:name, :email, :pass, :role, :phone, :uni, :avatar, 0)');
    $stmt->execute([
        ':name' => $full_name,
        ':email' => $email,
        ':pass' => $passHash,
        ':role' => $role,
        ':phone' => $phone,
        ':uni' => $university,
        ':avatar' => $avatar
    ]);

    $userId = $db->lastInsertId();

    if ($document) {
        $db->prepare('INSERT INTO verification_requests (user_id, document_type, document_url, status) VALUES (:uid, :type, :url, :status)')
            ->execute([':uid' => $userId, ':type' => $role === 'owner' ? 'NRC / Ownership Document' : 'NRC / Identity Document', ':url' => $document, ':status' => 'pending']);
    }

    // Auto log in after registration
    $_SESSION['user'] = [
        'id' => $userId,
        'full_name' => $full_name,
        'email' => $email,
        'role' => $role,
        'phone' => $phone,
        'university' => $university,
        'avatar' => $avatar,
        'is_verified' => 0
    ];

    $_SESSION['success'] = 'Account created successfully! Welcome to ZAMSTAY.';
    if ($role === 'owner') {
        header('Location: ../add_house.php');
    } else {
        header('Location: ../houses.php');
    }
    exit;
} catch (Exception $e) {
    $_SESSION['error'] = 'Failed to register account: ' . $e->getMessage();
    header('Location: ../register.php');
    exit;
}
