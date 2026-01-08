<?php
session_start();

// 1. Xóa sạch các biến trong Session
$_SESSION = array();

// 2. Xóa Cookie Session (Để đảm bảo an toàn tuyệt đối)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Hủy Session trên Server
session_destroy();

// 4. Chuyển hướng về trang đăng nhập
// Lưu ý: Dùng ../ để lùi ra thư mục gốc
header("Location: ../login.php");
exit;
?>