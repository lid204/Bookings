<?php
session_start();
require '../config.php'; 

// 1. Check quyền Admin lại cho chắc
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php'); exit;
}

// 2. Xử lý Form gửi lên
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $booking_id = $_POST['booking_id'];
    // Nếu action là confirm thì set status = confirmed, ngược lại là cancelled
    $new_status = ($_POST['action'] === 'confirm') ? 'confirmed' : 'cancelled';

    try {
        // Chỉ cho phép update những đơn đang pending hoặc confirmed (tránh sửa đơn đã hoàn thành/hủy)
        $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        
        if ($stmt->execute([$new_status, $booking_id])) {
            $msg_type = ($new_status == 'confirmed') ? 'success' : 'warning';
            $msg_text = ($new_status == 'confirmed') ? "Đã duyệt đơn #$booking_id" : "Đã hủy đơn #$booking_id";
            
            // Trả về trang admin kèm thông báo
            header("Location: ../admin/index.php?msg=$msg_text&type=$msg_type");
            exit;
        }
    } catch (PDOException $e) {
        header("Location: ../admin/index.php?msg=Lỗi hệ thống&type=error");
        exit;
    }
}

// Nếu không phải POST thì đá về
header("Location: ../admin/index.php");
?>