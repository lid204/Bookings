<?php
// admin/mark_paid.php
require '../config.php';

// 1. KIỂM TRA SESSION & QUYỀN
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // Phải dùng ../login.php vì đang đứng ở thư mục admin
    header("Location: ../login.php");
    exit;
}

// 2. XỬ LÝ CẬP NHẬT
if (isset($_GET['id'])) {
    $id = $_GET['id'];

    try {
        // Cập nhật trạng thái payment_status = 1
        $sql = "UPDATE bookings SET payment_status = 1 WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute(['id' => $id])) {
            // THÀNH CÔNG: Gửi kèm thông báo 'msg' và 'type' để Dashboard hiển thị
            $msg = "Đã xác nhận thanh toán cho đơn #$id";
            header("Location: index.php?msg=" . urlencode($msg) . "&type=success");
            exit;
        } else {
            // THẤT BẠI
            $msg = "Lỗi: Không thể cập nhật đơn hàng #$id";
            header("Location: index.php?msg=" . urlencode($msg) . "&type=error");
            exit;
        }
    } catch (PDOException $e) {
        $msg = "Lỗi kết nối: " . $e->getMessage();
        header("Location: index.php?msg=" . urlencode($msg) . "&type=error");
        exit;
    }
} else {
    // Không có ID thì về trang chủ
    header("Location: index.php");
    exit;
}
?>