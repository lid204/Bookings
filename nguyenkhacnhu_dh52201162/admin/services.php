<?php
require '../config.php';
include 'includes/header.php'; 

// 1. LẤY DỮ LIỆU
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
$room_types = $pdo->query("SELECT * FROM room_types")->fetchAll();
$services = $pdo->query("SELECT s.*, c.name as cat_name FROM services s JOIN categories c ON s.category_id = c.id WHERE s.is_active = 1 ORDER BY s.id DESC")->fetchAll();

// 2. XỬ LÝ CHẾ ĐỘ SỬA
$edit_mode = false; 
$curr_s = [];
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $curr_s = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($curr_s) $edit_mode = true;
}

// 3. THÔNG BÁO
$msg = $_SESSION['msg'] ?? '';
$msg_type = $_SESSION['msg_type'] ?? '';
unset($_SESSION['msg'], $_SESSION['msg_type']);
?>

<div class="page-header">
    <div class="page-title">Quản Lý Dịch Vụ</div>
</div>

<?php if ($msg): ?>
    <div class="alert <?= $msg_type == 'error' ? 'alert-error' : 'alert-success' ?>">
        <?= $msg ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <?= $edit_mode ? '✏️ Cập Nhật Dịch Vụ' : '✨ Thêm Dịch Vụ Mới' ?>
    </div>
    
    <form action="../actions/admin_service.php" method="POST" enctype="multipart/form-data">
        <?php if($edit_mode): ?>
            <input type="hidden" name="service_id" value="<?= $curr_s['id'] ?>">
            <input type="hidden" name="current_image" value="<?= htmlspecialchars($curr_s['image']) ?>">
        <?php endif; ?>

        <div class="form-grid-2">
            
            <div>
                <div class="form-group">
                    <label>Tên Dịch Vụ <span style="color:red">*</span></label>
                    <input type="text" name="name" required placeholder="Ví dụ: Phòng Họp VIP" 
                           value="<?= $edit_mode ? htmlspecialchars($curr_s['name']) : '' ?>">
                </div>

                <div class="form-group">
                    <label>Thuộc Danh Mục <span style="color:red">*</span></label>
                    <select name="category_id" required>
                        <option value="">-- Chọn danh mục --</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($edit_mode && $curr_s['category_id'] == $c['id']) ? 'selected' : '' ?>>
                                <?= $c['name'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Giá Tiền (VNĐ) <span style="color:red">*</span></label>
                    <input type="number" name="price" required placeholder="Ví dụ: 200000" 
                           value="<?= $edit_mode ? $curr_s['price'] : '' ?>">
                </div>
            </div>

            <div>
                <div class="form-group">
                    <label>Loại Phòng (Tùy chọn)</label>
                    <select name="room_type_id">
                        <option value="">-- Mặc định --</option>
                        <?php foreach ($room_types as $r): ?>
                            <option value="<?= $r['id'] ?>" <?= ($edit_mode && $curr_s['room_type_id'] == $r['id']) ? 'selected' : '' ?>>
                                <?= $r['name'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Thời gian thuê (Giờ)</label>
                    <div style="display: flex; gap: 10px;">
                        <input type="number" name="min_hours" placeholder="Min" title="Tối thiểu" 
                               value="<?= $edit_mode ? $curr_s['min_hours'] : '1' ?>">
                        <input type="number" name="max_hours" placeholder="Max" title="Tối đa" 
                               value="<?= $edit_mode ? $curr_s['max_hours'] : '24' ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Ảnh Đại Diện</label>
                    <input type="file" name="image_upload" accept="image/*" id="imgInp">
                    
                    <?php if($edit_mode && !empty($curr_s['image'])): ?>
                        <div style="margin-top:10px;">
                            <img src="../img/<?= htmlspecialchars($curr_s['image']) ?>" style="height: 60px; border-radius: 6px; border: 1px solid #ddd;">
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <label>Mô tả chi tiết</label>
            <textarea name="description" rows="4" placeholder="Mô tả tiện ích dịch vụ..."><?= $edit_mode ? htmlspecialchars($curr_s['description']) : '' ?></textarea>
        </div>

        <div style="margin-top: 15px;">
            <button type="submit" name="save_service" class="btn-submit btn-save-block">
                <?= $edit_mode ? 'Lưu Thay Đổi' : '+ Thêm Dịch Vụ Mới' ?>
            </button>
            
            <?php if($edit_mode): ?>
                <a href="services.php" class="btn-cancel">Hủy bỏ</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="table-wrapper">
    <table cellspacing="0">
        <thead>
            <tr>
                <th width="5%">ID</th>
                <th width="80px">Ảnh</th>
                <th width="25%">Tên Dịch Vụ</th>
                <th width="15%">Danh Mục</th>
                <th width="15%">Giá / Giờ</th>
                <th width="15%">Khung giờ</th>
                <th width="10%">Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($services as $s): ?>
            <tr style="<?= ($edit_mode && $s['id'] == $curr_s['id']) ? 'background:#f0f9ff' : '' ?>">
                <td><span style="color:#94a3b8; font-weight:700">#<?= $s['id'] ?></span></td>
                <td>
                    <?php if(!empty($s['image'])): ?>
                        <img src="../img/<?= htmlspecialchars($s['image']) ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 6px; border:1px solid #e2e8f0; display:block;">
                    <?php else: ?>
                        <div style="width:50px; height:50px; background:#f1f5f9; border-radius:6px; display:flex; align-items:center; justify-content:center; color:#cbd5e1; font-weight:bold;">No</div>
                    <?php endif; ?>
                </td>
                <td style="font-weight:700; color:#334155"><?= htmlspecialchars($s['name']) ?></td>
                <td><span class="badge badge-cat"><?= htmlspecialchars($s['cat_name']) ?></span></td>
                <td style="color:#059669; font-weight:700"><?= number_format($s['price']) ?>đ</td>
                <td style="font-size:13px; color:#64748b"><?= $s['min_hours'] ?>h - <?= $s['max_hours'] ?>h</td>
                <td>
                    <div class="action-row">
                        <a href="?edit=<?= $s['id'] ?>" class="btn-icon btn-edit" title="Sửa">✏️</a>
                        <a href="../actions/admin_service.php?del=<?= $s['id'] ?>" class="btn-icon btn-del" onclick="return confirm('Bạn có chắc chắn muốn xóa dịch vụ này?')" title="Xóa">🗑️</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

</div> </body>
</html>