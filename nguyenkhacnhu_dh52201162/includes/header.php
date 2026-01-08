<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$is_logged_in = isset($_SESSION['user_id']);
$username = $is_logged_in ? htmlspecialchars($_SESSION['username']) : '';
$role = $is_logged_in ? $_SESSION['role'] : '';
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>BOOK TO HEAL</title>
  
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
  
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <header class="main-header">
    <div class="container header-content">
        <a href="index.php" class="brand">
        <img src="img/logo.jpg" alt="Book To Heal Logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
    
    <div class="brand-text" style="display:none;">
        <h1>BOOK TO HEAL</h1>
    </div>
</a>

        <div class="nav-actions">
          <?php if($is_logged_in): ?>
              <span class="user-welcome">Xin chào, <b><?= $username ?></b></span>
              
              <a href="my_bookings.php" class="btn btn-outline">Lịch sử</a>
              
              <?php if($role === 'admin'): ?> 
                 <a href="admin/index.php" class="btn btn-admin">Trang Admin</a> 
              <?php endif; ?>
              
              <a href="logout.php" class="btn btn-logout">Thoát</a>
          <?php else: ?>
              <a href="register.php" class="btn btn-text">Đăng ký</a>
              <a href="login.php" class="btn btn-primary">Đăng nhập</a>
          <?php endif; ?>
        </div>
    </div>
  </header>

  <main class="container page-content">