<?php
session_start();
require '../config.php'; // Gọi kết nối CSDL

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['cancel_booking_id'])) {
    $booking_id = $_POST['cancel_booking_id'];
    $user_id = $_SESSION['user_id'];

    try {
        // Chỉ cho phép hủy những đơn đang Pending hoặc Confirmed
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status IN ('pending', 'confirmed')");
        
        if ($stmt->execute([$booking_id, $user_id]) && $stmt->rowCount() > 0) {
            // Hủy thành công -> Trả về msg=success
            header("Location: ../my_bookings.php?msg=success");
            exit;
        } else {
            // Hủy thất bại -> Trả về msg=error
            header("Location: ../my_bookings.php?msg=error");
            exit;
        }
    } catch (PDOException $e) {
        // Lỗi hệ thống -> Trả về msg=system_error
        header("Location: ../my_bookings.php?msg=system_error");
        exit;
    }
} else {
    // Truy cập trái phép
    header("Location: ../my_bookings.php");
    exit;
}
?>