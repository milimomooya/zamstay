<?php
require_once __DIR__ . '/../config/db.php';

$pageTitle = isset($pageTitle) ? $pageTitle . ' | ZAMSTAY' : 'ZAMSTAY - Safe & Trusted Student Boarding Houses in Zambia';
$metaDescription = isset($metaDescription) ? $metaDescription : 'Find and book verified student boarding houses near UNZA, CBU, Mulungushi, LMMU, and Apex universities in Zambia.';
$currentUser = isset($_SESSION['user']) ? $_SESSION['user'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($metaDescription) ?>">
    
    <!-- OpenGraph SEO -->
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($metaDescription) ?>">
    <meta property="og:type" content="website">
    
    <!-- CSS & Fonts -->
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
