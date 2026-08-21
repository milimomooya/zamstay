<?php

function storeUpload(array $file, string $category, array $allowedTypes, int $maxBytes = 5242880): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > $maxBytes || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('The uploaded file could not be accepted. Files must be 5 MB or smaller.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
    if (!in_array($mime, $allowedTypes, true) || !isset($extensions[$mime])) {
        throw new RuntimeException('Unsupported file type. Please upload a JPG, PNG, WebP, or PDF where permitted.');
    }

    $relativeDir = 'uploads/' . $category;
    $absoluteDir = __DIR__ . '/../' . $relativeDir;
    if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0775, true) && !is_dir($absoluteDir)) {
        throw new RuntimeException('Upload storage is unavailable. Please contact support.');
    }
    if (!is_writable($absoluteDir)) {
        throw new RuntimeException('Upload storage is not writable by the web server. Please contact support.');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $absoluteDir . '/' . $filename)) {
        throw new RuntimeException('Unable to save the uploaded file.');
    }
    return $relativeDir . '/' . $filename;
}
