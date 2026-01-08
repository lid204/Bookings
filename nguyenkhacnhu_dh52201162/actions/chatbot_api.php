<?php
// FILE: actions/chatbot_api.php

// 1. KẾT NỐI CSDL (Lùi ra 1 cấp thư mục để tìm config.php)
require '../config.php'; 

header('Content-Type: application/json; charset=utf-8');

// Hàm gửi phản hồi JSON nhanh
function sendResponse($status, $message, $extra = []) {
    echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra));
    exit;
}

// Hàm lấy danh sách dịch vụ
function getServices($pdo) {
    $stmt = $pdo->query("SELECT id, name, price FROM services WHERE is_active = 1");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Hàm kiểm tra giờ trống
function checkAvailability($pdo, $service_id, $date) {
    $start_hour = 8; $end_hour = 21; // Giờ hoạt động
    
    // Lấy các slot đã đặt
    $stmt = $pdo->prepare("SELECT start_time, end_time FROM bookings WHERE service_id = ? AND DATE(start_time) = ? AND status IN ('pending', 'confirmed')");
    $stmt->execute([$service_id, $date]);
    $booked = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $slots = [];
    for ($h = $start_hour; $h < $end_hour; $h++) {
        $time_str = sprintf("%02d:00", $h);
        $start_ts = strtotime("$date $time_str");
        $end_ts = $start_ts + 3600; // +1 tiếng
        
        if ($start_ts < time()) continue; // Bỏ qua quá khứ

        $is_free = true;
        foreach ($booked as $b) {
            $b_start = strtotime($b['start_time']);
            $b_end = strtotime($b['end_time']);
            if ($start_ts < $b_end && $end_ts > $b_start) {
                $is_free = false; break;
            }
        }

        if ($is_free) {
            $slots[] = ['time' => $time_str, 'label' => $time_str];
        }
    }
    return $slots;
}

// BẮT ĐẦU XỬ LÝ
try {
    $action = $_POST['action'] ?? '';

    // --- 1. LẤY MENU DỊCH VỤ ---
    if ($action == 'get_services') {
        $services = getServices($pdo);
        sendResponse('success', 'ok', ['data' => $services]);
    }

    // --- 2. XỬ LÝ TIN NHẮN (LOGIC THÔNG MINH) ---
    if ($action == 'chat_message') {
        $msg = $_POST['message'] ?? '';
        $msg_lower = mb_strtolower($msg, 'UTF-8');

        // A. TÌM NGÀY (Hôm nay, ngày mai, 12/05...)
        $found_date = null;
        if (mb_strpos($msg_lower, 'hôm nay') !== false || mb_strpos($msg_lower, 'bữa nay') !== false) {
            $found_date = date('Y-m-d');
        } elseif (mb_strpos($msg_lower, 'ngày mai') !== false || mb_strpos($msg_lower, 'mai') !== false) {
            $found_date = date('Y-m-d', strtotime('+1 day'));
        } elseif (preg_match('/(\d{1,2})[\/\-](\d{1,2})([\/\-](\d{4}))?/', $msg, $matches)) {
            $time_str = str_replace('/', '-', $matches[0]);
            if (!isset($matches[4])) $time_str .= '-' . date('Y');
            $found_date = date('Y-m-d', strtotime($time_str));
        }

        // B. TÌM THỜI LƯỢNG (ĐÃ FIX LỖI: Chỉ bắt từ "tiếng" hoặc "hour")
        $duration = 1; // Mặc định 1 tiếng
        if (preg_match('/(\d+)\s*(tiếng|hour)/u', $msg_lower, $dur_matches)) {
            $val = intval($dur_matches[1]);
            if ($val > 0 && $val < 12) $duration = $val;
        }

        // C. TÌM GIỜ (ĐÃ FIX: 9h là giờ, 9 tiếng là thời lượng)
        $found_time = null;
        // Regex bắt: 9h, 9:30, 9g, 9 giờ
        if (preg_match('/(\d{1,2})\s*(:|h|g|giờ)/u', $msg_lower, $time_matches)) {
            $hour = intval($time_matches[1]);
            
            // Logic: Nếu nói "2h chiều" -> tự cộng 12 = 14h
            if ((mb_strpos($msg_lower, 'chiều') !== false || mb_strpos($msg_lower, 'tối') !== false) && $hour < 12) {
                $hour += 12;
            }

            // Chỉ nhận giờ hợp lệ (7h sáng đến 22h tối)
            if($hour >= 7 && $hour <= 22) {
                $found_time = sprintf("%02d:00:00", $hour);
            }
        }

        // D. TÌM DỊCH VỤ (Tìm gần đúng theo tên)
        $found_service_id = null; $found_service_name = '';
        $stmt = $pdo->query("SELECT id, name FROM services");
        $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($services as $svc) {
            $svc_name_lower = mb_strtolower($svc['name'], 'UTF-8');
            // Nếu tin nhắn chứa tên dịch vụ
            if (mb_strpos($msg_lower, $svc_name_lower) !== false) {
                $found_service_id = $svc['id']; $found_service_name = $svc['name']; break;
            }
        }

        // Lưu thông tin vào Session để nhớ ngữ cảnh
        if (session_status() === PHP_SESSION_NONE) session_start();
        
        if ($found_service_id) { 
            $_SESSION['chat_service_id'] = $found_service_id; 
            $_SESSION['chat_service_name'] = $found_service_name; 
        } else if (isset($_SESSION['chat_service_id'])) { 
            $found_service_id = $_SESSION['chat_service_id']; 
            $found_service_name = $_SESSION['chat_service_name']; 
        }
        
        if ($found_date) $_SESSION['chat_date'] = $found_date;
        else if (isset($_SESSION['chat_date'])) $found_date = $_SESSION['chat_date'];

        // E. PHẢN HỒI NGƯỜI DÙNG
        if ($found_service_id && $found_date && $found_time) {
            // Đã đủ 3 yếu tố: Dịch vụ + Ngày + Giờ -> Kiểm tra trùng lịch
            $check_start = "$found_date $found_time";
            $check_end = date('Y-m-d H:i:s', strtotime($check_start) + ($duration * 3600));
            
            $sql = "SELECT id FROM bookings WHERE service_id = ? AND status != 'cancelled' AND (start_time < ? AND end_time > ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$found_service_id, $check_end, $check_start]);
            
            if ($stmt->rowCount() > 0) {
                sendResponse('success', "Rất tiếc! <b>$found_service_name</b> khung giờ $found_time đã có người đặt.");
            } else {
                // Lấy giá tiền để báo khách
                $stmt_price = $pdo->prepare("SELECT price FROM services WHERE id = ?");
                $stmt_price->execute([$found_service_id]);
                $price = $stmt_price->fetchColumn();
                $total_money = $price * $duration;
                $money_formatted = number_format($total_money, 0, ',', '.');
                $end_label = date('H:i', strtotime($check_end));

                sendResponse('success', "✅ Còn trống! Tổng tiền: <b>$money_formatted đ</b> ($duration tiếng).<br>Bạn có muốn chốt không?", [
                    'confirm_booking' => true,
                    'service_id' => $found_service_id,
                    'service_name' => $found_service_name,
                    'date' => $found_date,
                    'time' => $found_time,
                    'duration' => $duration,
                    'label' => date('H:i', strtotime($found_time)) . " - " . $end_label . " ($money_formatted đ)"
                ]);
            }
        } 
        elseif ($found_service_id && $found_date) {
            // Có Dịch vụ + Ngày -> Gọi hàm check các giờ trống trong ngày đó
            checkAvailabilityAndRespond($pdo, $found_service_id, $found_service_name, $found_date);
        }
        elseif ($found_service_id) {
            sendResponse('success', "Bạn muốn đặt <b>$found_service_name</b> vào ngày nào?");
        }
        else {
            sendResponse('success', "Mình chưa hiểu. Bạn vui lòng nhắn tên <b>Dịch vụ</b> và <b>Thời gian</b> muốn đặt nhé!");
        }
    }

    // --- 3. CHECK GIỜ TRỐNG (API RIÊNG) ---
    if ($action == 'check_availability') {
        $sid = $_POST['service_id']; $date = $_POST['date'];
        $_SESSION['chat_service_id'] = $sid; $_SESSION['chat_date'] = $date;
        
        $stmt = $pdo->prepare("SELECT name FROM services WHERE id = ?"); 
        $stmt->execute([$sid]);
        $sname = $stmt->fetchColumn() ?: 'Dịch vụ';
        $_SESSION['chat_service_name'] = $sname;
        
        checkAvailabilityAndRespond($pdo, $sid, $sname, $date);
    }

    // --- 4. CHỐT ĐƠN (LƯU VÀO DB) ---
    if ($action == 'book_slot') {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user_id'])) sendResponse('error', 'Bạn cần <a href="login.php" style="color:blue">Đăng nhập</a> trước khi chốt đơn!');
        
        $uid = $_SESSION['user_id']; 
        $sid = $_POST['service_id']; 
        $date = $_POST['date']; 
        $time = $_POST['start_time'];
        $duration = isset($_POST['duration']) ? intval($_POST['duration']) : 1;
        
        $start_dt = "$date $time"; 
        $end_dt = date('Y-m-d H:i:s', strtotime($start_dt) + ($duration * 3600));
        
        // Check trùng lần cuối (Race condition check)
        $check = $pdo->prepare("SELECT id FROM bookings WHERE service_id=? AND status!='cancelled' AND (start_time < ? AND end_time > ?)");
        $check->execute([$sid, $end_dt, $start_dt]);
        if ($check->rowCount() > 0) sendResponse('error', 'Chậm mất rồi! Giờ này vừa có người khác đặt xong.');

        // Tính tiền
        $stmt_price = $pdo->prepare("SELECT price FROM services WHERE id = ?");
        $stmt_price->execute([$sid]);
        $price_per_hour = $stmt_price->fetchColumn();
        $final_total = $price_per_hour * $duration;

        // INSERT
        $sql = "INSERT INTO bookings (user_id, service_id, start_time, end_time, total_price, status) VALUES (?,?,?,?,?, 'pending')";
        if ($pdo->prepare($sql)->execute([$uid, $sid, $start_dt, $end_dt, $final_total])) {
             sendResponse('success', "Đặt lịch thành công! Tổng tiền: " . number_format($final_total,0,',','.') . "đ. Bạn có thể xem lại trong mục Lịch sử.");
        } else {
             sendResponse('error', 'Lỗi hệ thống, vui lòng thử lại.');
        }
    }

} catch (Exception $e) { 
    sendResponse('error', 'Lỗi Server: ' . $e->getMessage()); 
}

// HÀM HỖ TRỢ: Gửi danh sách giờ trống
function checkAvailabilityAndRespond($pdo, $sid, $sname, $date) {
    $slots = checkAvailability($pdo, $sid, $date);
    if(count($slots) > 0) {
        sendResponse('success', "Các giờ trống của <b>$sname</b> ngày <b>$date</b>:", ['slots'=>$slots, 'service_id'=>$sid, 'date'=>$date]);
    } else {
        sendResponse('success', "Rất tiếc, ngày <b>$date</b> đã kín lịch rồi.");
    }
}
?>