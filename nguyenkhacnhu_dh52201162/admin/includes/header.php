<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// --- BẢO VỆ NGHIÊM NGẶT ---
// Nếu không đăng nhập HOẶC role không phải admin -> Đuổi về trang login ngay
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Trị | Hệ thống Đặt Lịch</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

    <header class="admin-header">
        <a href="index.php" class="brand">ADMIN PORTAL</a>
        <div class="user-nav">
            <span>Hi, <?= htmlspecialchars($_SESSION['username']) ?></span>
            <span style="color:#ddd">|</span>
            <a href="../index.php" class="btn-home">Xem Trang Chủ</a>
            <a href="../actions/auth_logout.php" class="btn-logout">Thoát</a>
        </div>
    </header>

    <div class="sub-nav">
        <a href="index.php" class="<?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">Đơn Đặt Lịch</a>
        <a href="services.php" class="<?= basename($_SERVER['PHP_SELF']) == 'services.php' ? 'active' : '' ?>">Dịch Vụ</a>
        <a href="users.php" class="<?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>">Tài Khoản</a>
    </div>

    <div class="container">