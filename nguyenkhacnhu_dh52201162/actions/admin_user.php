<?php
session_start();
require '../config.php';

// 1. CHECK QUYỀN ADMIN
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php'); exit;
}

// 2. XỬ LÝ LƯU (THÊM / SỬA)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_user'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $password = $_POST['password']; 
    $user_id = $_POST['user_id'] ?? null;

    // Kiểm tra dữ liệu cơ bản
    if (empty($username) || empty($email)) {
        $_SESSION['msg'] = "Vui lòng nhập đủ tên đăng nhập và email!";
        $_SESSION['msg_type'] = "error";
        header("Location: ../admin/users.php"); exit;
    }

    try {
        // Kiểm tra xem Username đã tồn tại chưa (Tránh trùng lặp)
        $checkSQL = "SELECT id FROM users WHERE username = ?";
        $params = [$username];
        
        if ($user_id) { 
            $checkSQL .= " AND id != ?"; // Nếu đang sửa thì loại trừ chính nó
            $params[] = $user_id;
        }

        $stmt = $pdo->prepare($checkSQL);
        $stmt->execute($params);

        if ($stmt->rowCount() > 0) {
            $_SESSION['msg'] = "Tên đăng nhập '$username' đã có người sử dụng!";
            $_SESSION['msg_type'] = "error";
        } else {
            // --- LOGIC CẬP NHẬT (UPDATE) ---
            if ($user_id) {
                // Nếu có nhập password mới thì cập nhật cả password
                if (!empty($password)) {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "UPDATE users SET username=?, email=?, role=?, password=? WHERE id=?";
                    $pdo->prepare($sql)->execute([$username, $email, $role, $hashed, $user_id]);
                } else {
                    // Không nhập password thì giữ nguyên cũ
                    $sql = "UPDATE users SET username=?, email=?, role=? WHERE id=?";
                    $pdo->prepare($sql)->execute([$username, $email, $role, $user_id]);
                }
                $_SESSION['msg'] = "Đã cập nhật thông tin thành viên!";
            } 
            // --- LOGIC THÊM MỚI (INSERT) ---
            else {
                if (empty($password)) {
                    $_SESSION['msg'] = "Tài khoản mới bắt buộc phải có mật khẩu!";
                    $_SESSION['msg_type'] = "error";
                } else {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)";
                    $pdo->prepare($sql)->execute([$username, $email, $hashed, $role]);
                    $_SESSION['msg'] = "Đã thêm thành viên mới thành công!";
                    $_SESSION['msg_type'] = "success";
                }
            }
            if (!isset($_SESSION['msg_type'])) $_SESSION['msg_type'] = "success";
        }

    } catch (PDOException $e) {
        $_SESSION['msg'] = "Lỗi hệ thống: " . $e->getMessage();
        $_SESSION['msg_type'] = "error";
    }
    
    header("Location: ../admin/users.php"); exit;
}

// 3. XỬ LÝ XÓA
if (isset($_GET['del'])) {
    $id = $_GET['del'];
    
    // AN TOÀN: Không cho xóa chính mình
    if ($id == $_SESSION['user_id']) {
        $_SESSION['msg'] = "⚠️ Bạn không thể tự xóa tài khoản của chính mình!";
        $_SESSION['msg_type'] = "error";
    } else {
        try {
            // Xóa các booking của user này trước (để tránh lỗi khóa ngoại)
            $pdo->prepare("DELETE FROM bookings WHERE user_id = ?")->execute([$id]);
            // Sau đó xóa user
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
            
            $_SESSION['msg'] = "Đã xóa thành viên vĩnh viễn!";
            $_SESSION['msg_type'] = "success";
        } catch (PDOException $e) {
            $_SESSION['msg'] = "Lỗi xóa: " . $e->getMessage();
            $_SESSION['msg_type'] = "error";
        }
    }
    header("Location: ../admin/users.php"); exit;
}
?>