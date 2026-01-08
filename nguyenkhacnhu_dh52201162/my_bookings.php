<?php
// FILE: my_bookings.php (View)
require 'config.php';

// Bảo vệ đăng nhập
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$user_id = $_SESSION['user_id'];
$bookings = [];

// --- XỬ LÝ THÔNG BÁO TỪ ACTION TRẢ VỀ ---
$message = '';
$msg_type = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'success') {
        $message = "Đã hủy đặt lịch thành công!";
        $msg_type = 'success';
    } elseif ($_GET['msg'] == 'error') {
        $message = "Lỗi: Không thể hủy (Có thể đã quá hạn hoặc đã hủy rồi).";
        $msg_type = 'error';
    } elseif ($_GET['msg'] == 'system_error') {
        $message = "Lỗi hệ thống. Vui lòng thử lại sau.";
        $msg_type = 'error';
    }
}

// --- LẤY DỮ LIỆU LỊCH SỬ ---
try {
    // Lưu ý: Nếu bạn đã thêm cột total_price ở bước trước thì dùng b.total_price
    // Nếu chưa thì code dưới dùng s.price như code cũ của bạn
    $stmt = $pdo->prepare("
        SELECT b.id, b.start_time, b.end_time, b.status, b.total_price, s.name AS service_name, s.price as unit_price, s.duration_minutes
        FROM bookings b
        JOIN services s ON b.service_id = s.id
        WHERE b.user_id = ?
        ORDER BY b.start_time DESC
    ");
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) { die("Lỗi truy vấn: " . $e->getMessage()); }

// --- GIAO DIỆN ---
include 'includes/header.php'; 
?>

<link rel="stylesheet" href="assets/css/history.css">

<div class="history-container">
    
    <div class="history-header">
        <h1>Quản Lý Lịch Đặt Của Tôi</h1>
        <a href="index.php" class="btn-add-new">+ Đặt Thêm Dịch Vụ</a>
    </div>

    <?php if ($message): ?>
        <div class="alert-box <?= $msg_type == 'error' ? 'error' : '' ?>">
            <?= $message ?>
        </div>
        <script>setTimeout(() => { document.querySelector('.alert-box').style.display = 'none'; }, 5000);</script>
    <?php endif; ?>

    <?php if (count($bookings) > 0): ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th width="30%">Dịch vụ</th>
                        <th>Thời gian sử dụng</th>
                        <th>Chi phí</th>
                        <th>Trạng thái</th>
                        <th style="text-align: right;">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): 
                        $start = date('H:i d/m/Y', strtotime($booking['start_time']));
                        $end = date('H:i', strtotime($booking['end_time']));
                        $status_class = 'status-' . strtolower($booking['status']);
                        
                        $status_map = [
                            'pending' => 'Chờ duyệt', 'confirmed' => 'Đã xác nhận',
                            'cancelled' => 'Đã hủy', 'completed' => 'Hoàn thành'
                        ];
                        $status_text = $status_map[$booking['status']] ?? ucfirst($booking['status']);
                        
                        // Ưu tiên dùng total_price (nếu có), nếu không dùng đơn giá * 1
                        $display_price = $booking['total_price'] ?? $booking['unit_price'];
                        // Tính thời lượng thực tế từ start/end time
                        $t1 = strtotime($booking['start_time']);
                        $t2 = strtotime($booking['end_time']);
                        $duration_min = ($t2 - $t1) / 60;
                    ?>
                        <tr>
                            <td>
                                <div class="service-info"><?= htmlspecialchars($booking['service_name']) ?></div>
                                <div style="font-size: 14px; color: #64748b;">Mã đơn: #<?= $booking['id'] ?></div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #334155;"><?= $start ?></div>
                                <div style="font-size: 14px; color: #94a3b8;">đến <?= $end ?></div>
                            </td>
                            <td>
                                <div style="color: #10b981; font-weight: 700; font-size: 1.1em;">
                                    <?= number_format($display_price, 0, ',', '.') ?>đ
                                </div>
                                <div style="font-size: 13px; color: #64748b;">(<?= $duration_min ?> phút)</div>
                            </td>
                            <td>
                                <span class="status-badge <?= $status_class ?>"><?= $status_text ?></span>
                            </td>
                            <td style="text-align: right;">
                                <?php if (in_array($booking['status'], ['pending', 'confirmed'])): ?>
                                    <form method="POST" action="actions/booking_cancel.php" onsubmit="return confirm('Bạn có chắc chắn muốn hủy đơn này không?');">
                                        <input type="hidden" name="cancel_booking_id" value="<?= $booking['id'] ?>">
                                        <button type="submit" class="btn-cancel">Hủy Đơn</button>
                                    </form>
                                <?php else: ?>
                                    <span style="color: #cbd5e1; font-size: 20px;">&mdash;</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>Bạn chưa có lịch sử đặt nào.</p>
            <a href="index.php" style="color: #3b82f6; text-decoration: none; font-weight: 600;">Quay lại trang chủ để đặt ngay &rarr;</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>