<?php
require '../config.php';
include 'includes/header.php'; 

// LẤY DỮ LIỆU (Sắp xếp mới nhất lên đầu)
try {
    $sql = "SELECT b.*, u.username, u.email, s.name as service_name 
            FROM bookings b
            JOIN users u ON b.user_id = u.id
            JOIN services s ON b.service_id = s.id
            ORDER BY b.id DESC"; 
    $bookings = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Lỗi truy vấn: " . $e->getMessage());
}

$msg = $_GET['msg'] ?? '';
$type = $_GET['type'] ?? '';
?>

<div class="page-header">
    <div class="page-title">Quản Lý Đặt Lịch</div>
</div>

<?php if ($msg): ?>
    <div class="alert <?= $type == 'error' ? 'alert-error' : 'alert-success' ?>">
        <?= htmlspecialchars($msg) ?>
    </div>
<?php endif; ?>

<div class="table-wrapper">
    <table cellspacing="0">
        <thead>
            <tr>
                <th width="5%">ID</th>
                <th width="20%">Khách Hàng</th>
                <th width="20%">Dịch Vụ</th>
                <th width="20%">Thời Gian</th>
                <th width="12%">Trạng Thái</th>
                <th width="10%">Tổng Tiền</th>
                <th width="13%" class="align-right">Hành Động</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($bookings) > 0): ?>
                <?php foreach ($bookings as $row): ?>
                <tr>
                    <td><span class="col-id">#<?= $row['id'] ?></span></td>

                    <td>
                        <div class="text-main"><?= htmlspecialchars($row['username']) ?></div>
                        <div class="text-sub"><?= htmlspecialchars($row['email']) ?></div>
                    </td>

                    <td class="text-service"><?= htmlspecialchars($row['service_name']) ?></td>

                    <td>
                        <div class="text-main"><?= date('d/m/Y', strtotime($row['start_time'])) ?></div>
                        <div class="text-sub">
                            <?= date('H:i', strtotime($row['start_time'])) ?> - <?= date('H:i', strtotime($row['end_time'])) ?>
                        </div>
                    </td>

                    <td>
                        <span class="badge-status status-<?= $row['status'] ?>">
                            <?php 
                                // Hiển thị tên tiếng Việt
                                $labels = [
                                    'pending' => 'Chờ duyệt',
                                    'confirmed' => 'Đã duyệt',
                                    'cancelled' => 'Đã hủy',
                                    'completed' => 'Hoàn thành'
                                ];
                                echo $labels[$row['status']] ?? ucfirst($row['status']);
                            ?>
                        </span>

                        <?php if ($row['payment_status'] == 1): ?>
                            <div class="paid-check">✔ Đã thanh toán</div>
                        <?php endif; ?>
                    </td>

                    <td class="col-money">
                        <?= number_format($row['total_price'], 0, ',', '.') ?>đ
                    </td>

                    <td class="align-right">
                        <div class="btn-action-group">
                            
                            <?php if ($row['status'] === 'pending'): ?>
                                <form method="POST" action="../actions/admin_booking.php">
                                    <input type="hidden" name="booking_id" value="<?= $row['id'] ?>">
                                    <input type="hidden" name="action" value="confirm">
                                    <button type="submit" class="btn-approve" title="Duyệt đơn">✔</button>
                                </form>

                                <form method="POST" action="../actions/admin_booking.php" onsubmit="return confirm('Hủy đơn này?');">
                                    <input type="hidden" name="booking_id" value="<?= $row['id'] ?>">
                                    <input type="hidden" name="action" value="cancel">
                                    <button type="submit" class="btn-reject" title="Hủy đơn">✕</button>
                                </form>

                            <?php elseif ($row['status'] === 'confirmed' && $row['payment_status'] == 0): ?>
                                <a href="mark_paid.php?id=<?= $row['id'] ?>" class="btn-money" onclick="return confirm('Xác nhận thu tiền?');">
                                    💲 Thu Tiền
                                </a>

                            <?php else: ?>
                                <span class="no-action">—</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="7" class="empty-table">Chưa có đơn đặt lịch nào!</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</div>
</body>
</html>