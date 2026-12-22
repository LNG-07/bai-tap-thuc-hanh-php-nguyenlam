<?php
$pageTitle = $pageTitle ?? 'Hệ thống quản lý thư viện mini';
$currentPage = $currentPage ?? '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="index.php">Thư viện mini - Nhóm 6</a>
            <nav class="main-nav">
                <a href="index.php" class="<?= $currentPage === 'home' ? 'active' : '' ?>">Trang chủ</a>
                <a href="them-sach.php" class="<?= $currentPage === 'add_book' ? 'active' : '' ?>">Thêm sách</a>
                <a href="muon-sach.php" class="<?= $currentPage === 'borrow' ? 'active' : '' ?>">Mượn sách</a>
            </nav>
        </div>
    </header>
    <main class="container main-content">
