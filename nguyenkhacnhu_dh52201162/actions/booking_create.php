<?php
session_start();
require '../config.php'; // Gọi kết nối CSDL

// BẢO VỆ: Nếu chưa đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_time'])) {
    $service_id = $_POST['service_id'];
    $booking_date = $_POST['booking_date'];
    $start_time_str = $_POST['book_time']; 
    
    // 1. Lấy thông tin dịch vụ để tính giá
    $stmt = $pdo->prepare("SELECT duration_minutes, price FROM services WHERE id = ?");
    $stmt->execute([$service_id]);
    $service = $stmt->fetch();
    if(!$service) {
        die("Dịch vụ không tồn tại");
    }

    $base_duration = $service['duration_minutes'];
    $unit_price = $service['price'];

    // 2. Tính toán thời gian
    $multiplier = isset($_POST['duration_multiplier']) ? intval($_POST['duration_multiplier']) : 1;
    $total_minutes = $base_duration * $multiplier; 
    $total_price = $unit_price * $multiplier; // Tổng tiền

    $start_datetime = new DateTime("{$booking_date} {$start_time_str}:00");
    $end_datetime = clone $start_datetime;
    $end_datetime->add(new DateInterval("PT{$total_minutes}M"));

    $start_db = $start_datetime->format('Y-m-d H:i:s');
    $end_db = $end_datetime->format('Y-m-d H:i:s');
    
    // 3. Kiểm tra hợp lệ
    if ($start_datetime < new DateTime()) {
        $_SESSION['booking_error'] = "Không thể đặt lịch cho thời điểm trong quá khứ.";
        header("Location: ../book.php?service_id=$service_id&booking_date=$booking_date");
        exit;
    } 
    
    // Kiểm tra trùng lịch
    $stmt = $pdo->prepare("SELECT id FROM bookings WHERE service_id = ? AND status IN ('pending', 'confirmed') AND (start_time < ? AND end_time > ?)");
    $stmt->execute([$service_id, $end_db, $start_db]); 
    
    if ($stmt->fetch()) {
        $_SESSION['booking_error'] = "Xin lỗi, khung giờ này vừa bị vướng lịch người khác rồi.";
        header("Location: ../book.php?service_id=$service_id&booking_date=$booking_date");
        exit;
    } 
    
    // 4. Lưu vào Database
    try {
        $sql = "INSERT INTO bookings (user_id, service_id, start_time, end_time, total_price, status) VALUES (?, ?, ?, ?, ?, 'pending')";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$_SESSION['user_id'], $service_id, $start_db, $end_db, $total_price])) {
            // Thành công -> Quay về trang chủ báo thành công
            header("Location: ../index.php?booking_status=success"); 
            exit;
        } else {
            $_SESSION['booking_error'] = "Đặt lịch thất bại. Vui lòng thử lại";
            header("Location: ../book.php?service_id=$service_id&booking_date=$booking_date");
            exit;
        }
    } catch (PDOException $e) {
        $_SESSION['booking_error'] = "Lỗi hệ thống: " . $e->getMessage();
        header("Location: ../book.php?service_id=$service_id&booking_date=$booking_date");
        exit;
    }
} else {
    // Truy cập trái phép
    header("Location: ../index.php");
    exit;
}
?>