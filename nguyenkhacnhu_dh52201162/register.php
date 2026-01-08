<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
// Nếu đã đăng nhập thì không cho vào trang đăng ký
if (isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }

include 'includes/header.php'; 
?>

<link rel="stylesheet" href="assets/css/register.css">

<div class="register-wrapper">
    <div class="register-card">
        <div class="register-header">
            <h2>Tạo Tài Khoản</h2>
            <p>Đăng ký thành viên để đặt lịch ngay</p>
        </div>

        <?php if (isset($_SESSION['reg_error'])): ?>
            <div class="alert alert-error">
                ⚠️ <?= $_SESSION['reg_error']; unset($_SESSION['reg_error']); ?>
            </div>
        <?php endif; ?>

        <form action="actions/auth_register.php" method="POST">
            <div class="form-group">
                <label for="username">Tên đăng nhập</label>
                <input type="text" id="username" name="username" placeholder="Ví dụ: nguyenvanA" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="email@example.com" required>
            </div>
            
            <div class="form-group">
                <label for="password">Mật khẩu (tối thiểu 6 ký tự)</label>
                <input type="password" id="password" name="password" placeholder="Nhập mật khẩu..." required>
            </div>

            <div class="form-group">
                <label for="confirm_password">Xác nhận mật khẩu</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Nhập lại mật khẩu..." required>
            </div>
            
            <button type="submit" class="btn-submit">Đăng Ký Ngay</button>
        </form>

        <div class="footer-links">
            <p>Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>