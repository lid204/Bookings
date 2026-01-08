<?php
// FILE: book.php (View)
require 'config.php';

// Bảo vệ đăng nhập
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$service_id = $_GET['service_id'] ?? null;
$selected_date = $_GET['booking_date'] ?? date('Y-m-d'); 

// 1. Lấy thông tin Dịch vụ
if (empty($service_id) || !is_numeric($service_id)) die("Lỗi: Không tìm thấy ID dịch vụ.");
try {
    $stmt = $pdo->prepare("SELECT id, name, duration_minutes, price FROM services WHERE id = ? AND is_active = 1");
    $stmt->execute([$service_id]);
    $service = $stmt->fetch();
    if (!$service) die("Lỗi: Dịch vụ không hợp lệ.");
} catch (PDOException $e) { die("Lỗi: " . $e->getMessage()); }

$base_duration = $service['duration_minutes']; 
$unit_price = $service['price'];

// --- HÀM TÍNH SLOT (Giữ lại để hiển thị) ---
function getAvailableSlots($pdo, $service_id, $selected_date, $duration) {
    $start_hour = 8; $end_hour = 21; 
    $date_obj = new DateTime($selected_date);
    $now = new DateTime(); 
    $interval = new DateInterval("PT{$duration}M"); 
    
    $stmt = $pdo->prepare("SELECT start_time, end_time FROM bookings WHERE service_id = ? AND DATE(start_time) = ? AND status IN ('pending', 'confirmed')");
    $stmt->execute([$service_id, $selected_date]);
    $booked_slots = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $all_slots = [];
    $current_slot_start = clone $date_obj;
    $current_slot_start->setTime($start_hour, 0);
    $work_end_time = clone $date_obj;
    $work_end_time->setTime($end_hour, 0);

    $index = 0;
    while ($current_slot_start < $work_end_time) {
        $current_slot_end = clone $current_slot_start;
        $current_slot_end->add($interval);
        if ($current_slot_end > $work_end_time) break; 

        $slot_status = 'available'; 
        if ($current_slot_end <= $now) $slot_status = 'past';

        if ($slot_status === 'available') {
            foreach ($booked_slots as $booked) {
                $booked_start = new DateTime($booked['start_time']);
                $booked_end = new DateTime($booked['end_time']);
                if ($current_slot_start < $booked_end && $current_slot_end > $booked_start) {
                    $slot_status = 'booked'; break;
                }
            }
        }
        
        $all_slots[] = [
            'index' => $index++,
            'start' => $current_slot_start->format('H:i'),
            'end' => $current_slot_end->format('H:i'),
            'status' => $slot_status,
            'is_available' => ($slot_status === 'available'),
        ];
        $current_slot_start->add($interval);
    }
    return $all_slots;
}

$available_slots = getAvailableSlots($pdo, $service_id, $selected_date, $base_duration);

// --- BẮT ĐẦU GIAO DIỆN ---
include 'includes/header.php'; 
?>

<link rel="stylesheet" href="assets/css/book.css">

<div class="booking-container">
    <div class="booking-header">
        <h1><?= htmlspecialchars($service['name']) ?></h1>
        <div class="booking-info">
            Đơn giá: <strong style="color: #059669; font-size: 18px;"><?= number_format($unit_price, 0, ',', '.') ?>đ</strong> / giờ
        </div>
    </div>

    <?php if (isset($_SESSION['booking_error'])): ?>
        <div class="error-msg">⚠️ <?= $_SESSION['booking_error']; unset($_SESSION['booking_error']); ?></div>
    <?php endif; ?>

    <form method="GET" action="book.php" id="filterForm">
        <input type="hidden" name="service_id" value="<?= $service_id ?>">
        
        <div class="controls-row">
            <div class="control-group">
                <label for="booking_date">📅 Chọn Ngày:</label>
                <input type="date" id="booking_date" name="booking_date" 
                       value="<?= htmlspecialchars($selected_date) ?>" 
                       min="<?= date('Y-m-d') ?>" 
                       onchange="document.getElementById('filterForm').submit()">
            </div>

            <div class="control-group">
                <label for="durationSelect">⏳ Bạn muốn đặt mấy tiếng?</label>
                <select id="durationSelect" onchange="updateAvailableSlots()">
                    <option value="1">1 Tiếng</option>
                    <option value="2">2 Tiếng</option>
                    <option value="3">3 Tiếng</option>
                    <option value="4">4 Tiếng</option>
                    <option value="5">5 Tiếng</option>
                </select>
            </div>
        </div>
    </form>
    
    <div>
        <h3 style="color: #334155; margin-bottom: 15px;">
            Giờ bắt đầu khả dụng (Ngày <?= date('d/m/Y', strtotime($selected_date)) ?>):
        </h3>

        <div class="slot-container" id="slotsWrapper">
            <?php if (!empty($available_slots)): ?>
                <?php foreach ($available_slots as $index => $slot): ?>
                    <?php 
                        $is_available = $slot['is_available'];
                        $css_class = $is_available ? 'available' : 'unavailable';
                        $label = $slot['start'];
                        if ($slot['status'] === 'past') $label .= " (Qua)";
                        elseif ($slot['status'] === 'booked') $label .= " (Đầy)";
                    ?>
                    
                    <div class="slot-button <?= $css_class ?>" 
                         id="slot-<?= $index ?>"
                         data-index="<?= $index ?>"
                         data-start="<?= $slot['start'] ?>"
                         data-available="<?= $is_available ? '1' : '0' ?>"
                         onclick="selectSlot(this)">
                         <?= $label ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color: #64748b; font-style: italic;">Không có lịch trống.</p>
            <?php endif; ?>
        </div>
    </div>

    <form method="POST" action="actions/booking_create.php" id="bookingForm">
        <input type="hidden" name="service_id" value="<?= $service_id ?>">
        <input type="hidden" name="booking_date" value="<?= htmlspecialchars($selected_date) ?>">
        
        <input type="hidden" id="book_time" name="book_time" required> 
        <input type="hidden" id="duration_multiplier" name="duration_multiplier" value="1">
        
        <button type="submit" id="submitButton" disabled>Vui lòng chọn giờ bắt đầu</button>
    </form>
</div>

<script>
    const slotsData = <?= json_encode($available_slots) ?>;
    const unitPrice = <?= $unit_price ?>; 

    function updateAvailableSlots() {
        const multiplier = parseInt(document.getElementById('durationSelect').value);
        document.getElementById('duration_multiplier').value = multiplier;

        document.querySelectorAll('.slot-button').forEach(el => el.classList.remove('selected-slot'));
        document.getElementById('submitButton').disabled = true;
        document.getElementById('submitButton').innerText = "Vui lòng chọn giờ bắt đầu";

        slotsData.forEach((slot, index) => {
            const el = document.getElementById(`slot-${index}`);
            if (!el) return;

            if (slot.is_available) {
                el.classList.remove('disabled-slot', 'unavailable');
                el.classList.add('available');
                el.style.pointerEvents = 'auto';
            }

            // Kiểm tra các slot tiếp theo có trống không
            let isConsecutiveFree = true;
            for (let i = 0; i < multiplier; i++) {
                if (!slotsData[index + i] || !slotsData[index + i].is_available) {
                    isConsecutiveFree = false;
                    break;
                }
            }

            if (!isConsecutiveFree && slot.is_available) {
                el.classList.remove('available');
                el.classList.add('disabled-slot'); 
                el.style.pointerEvents = 'none'; 
                el.title = "Không đủ thời gian liên tiếp";
            }
        });
    }

    function selectSlot(el) {
        if (el.classList.contains('disabled-slot') || el.classList.contains('unavailable')) return;

        document.querySelectorAll('.slot-button').forEach(div => div.classList.remove('selected-slot'));
        el.classList.add('selected-slot');

        const startTime = el.getAttribute('data-start');
        const multiplier = parseInt(document.getElementById('durationSelect').value);
        const totalPrice = unitPrice * multiplier;
        const formattedPrice = totalPrice.toLocaleString('vi-VN');

        document.getElementById('book_time').value = startTime;
        
        const btn = document.getElementById('submitButton');
        btn.disabled = false;
        btn.innerText = `Xác nhận: ${startTime} (${multiplier} tiếng) - TỔNG: ${formattedPrice}đ`;
    }

    updateAvailableSlots();
</script>

<?php include 'includes/footer.php'; ?>