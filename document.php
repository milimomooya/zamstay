<?php
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user'])) {
    http_response_code(403);
    exit('Sign in required.');
}
$requestId = (int) ($_GET['id'] ?? 0);
$db = getDBConnection();
$stmt = $db->prepare('SELECT user_id, document_url FROM verification_requests WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $requestId]);
$document = $stmt->fetch();
if (!$document || ($_SESSION['user']['role'] !== 'admin' && (int) $document['user_id'] !== (int) $_SESSION['user']['id'])) {
    http_response_code(403);
    exit('Access denied.');
}
$path = __DIR__ . '/' . $document['document_url'];
if (!is_file($path)) {
    http_response_code(404);
    exit('Document not found.');
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="verification-document"');
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
