<?php
session_start();
require '../config.php'; // Gọi file kết nối CSDL (lùi 1 cấp thư mục)

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // 1. Kiểm tra đầu vào
    if (empty($username) || empty($password) || empty($confirm_password) || empty($email)) {
        $_SESSION['reg_error'] = "Vui lòng điền đầy đủ tất cả các trường.";
        header('Location: ../register.php'); exit;
    } 
    
    if ($password !== $confirm_password) {
        $_SESSION['reg_error'] = "Mật khẩu xác nhận không khớp.";
        header('Location: ../register.php'); exit;
    } 
    
    if (strlen($password) < 6) {
        $_SESSION['reg_error'] = "Mật khẩu phải có ít nhất 6 ký tự.";
        header('Location: ../register.php'); exit;
    }

    try {
        // 2. Kiểm tra trùng lặp
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        
        if ($stmt->fetch()) {
            $_SESSION['reg_error'] = "Tên đăng nhập hoặc Email này đã tồn tại.";
            header('Location: ../register.php'); exit;
        } 
        
        // 3. Đăng ký thành công
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $role = 'user'; 

        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$username, $email, $hashed_password, $role])) {
            // Thành công -> Chuyển sang trang login và báo xanh
            $_SESSION['login_success'] = "Đăng ký thành công! Hãy đăng nhập ngay.";
            header('Location: ../login.php'); exit;
        } else {
            $_SESSION['reg_error'] = "Đã xảy ra lỗi khi đăng ký. Vui lòng thử lại.";
            header('Location: ../register.php'); exit;
        }

    } catch (PDOException $e) {
        $_SESSION['reg_error'] = "Lỗi hệ thống: " . $e->getMessage();
        header('Location: ../register.php'); exit;
    }
} else {
    header('Location: ../register.php'); exit;
}
?>