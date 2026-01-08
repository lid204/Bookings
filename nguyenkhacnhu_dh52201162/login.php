<?php
// Khởi động session để hứng lỗi từ file actions trả về
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Nếu đã đăng nhập thì đá về trang chủ ngay
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Gọi Header chung (Đã bao gồm file style.css chung)
include 'includes/header.php'; 
?>

<link rel="stylesheet" href="assets/css/login.css">

<div class="login-wrapper">
    <div class="login-card">
        
        <div class="login-header-group">
             <div class="login-title" style="text-align: left;">
                <h2>Đăng Nhập</h2>
                <p>Chào mừng bạn quay trở lại</p>
             </div>
             <?php if(file_exists('img/logo.jpg')): ?>
                <img src="img/logo.jpg" alt="Logo" class="login-logo">
             <?php endif; ?>
        </div>

        <?php if (isset($_SESSION['login_error'])): ?>
            <div class="alert-error">
                ⚠️ <?= $_SESSION['login_error']; ?>
            </div>
            <?php unset($_SESSION['login_error']); ?>
        <?php endif; ?>

        <form action="actions/auth_login.php" method="POST">
            <div class="form-group">
                <label for="username">Tên đăng nhập hoặc Email</label>
                <input type="text" id="username" name="username" placeholder="Nhập username/email..." required> 
            </div>
            
            <div class="form-group">
                <label for="password">Mật khẩu</label>
                <input type="password" id="password" name="password" placeholder="Nhập mật khẩu..." required>
            </div>
            
            <button type="submit" class="btn-submit">Đăng Nhập Ngay</button>
        </form>

        <div class="footer-links">
            <p>Chưa có tài khoản? <a href="register.php">Đăng ký mới</a></p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>