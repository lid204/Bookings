<?php
session_start();

// Lưu ý đường dẫn: Vì file này nằm trong thư mục 'actions', 
// nên phải dùng '../' để lùi ra ngoài tìm file config.php
require '../config.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username_or_email = trim($_POST['username'] ?? ''); 
    $password = $_POST['password'] ?? '';

    if (empty($username_or_email) || empty($password)) {
        $_SESSION['login_error'] = "Vui lòng điền đầy đủ thông tin.";
        header('Location: ../login.php'); // Đá về trang login
        exit;
    }

    try {
        // Tìm kiếm user
        $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username_or_email, $username_or_email]); 
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Đăng nhập thành công
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            // Xóa lỗi cũ nếu có
            unset($_SESSION['login_error']);
            
            // Chuyển hướng về trang chủ
            header('Location: ../index.php');
            exit;
        } else {
            $_SESSION['login_error'] = "Tên đăng nhập hoặc mật khẩu không đúng.";
            header('Location: ../login.php');
            exit;
        }
    } catch (PDOException $e) {
        $_SESSION['login_error'] = "Lỗi hệ thống: " . $e->getMessage();
        header('Location: ../login.php');
        exit;
    }
} else {
    // Nếu ai đó cố tình truy cập file này mà không phải POST
    header('Location: ../login.php');
    exit;
}
?>