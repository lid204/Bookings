<?php
require '../config.php';
include 'includes/header.php'; // Đã có CSS Admin đẹp

// Lấy danh sách danh mục
$cats = $pdo->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll();

// Xử lý Edit Mode (Lấy dữ liệu cũ đổ vào form)
$edit_mode = false; 
$curr_cat = [];
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $curr_cat = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($curr_cat) $edit_mode = true;
}

// Lấy thông báo Session
$msg = $_SESSION['msg'] ?? '';
$msg_type = $_SESSION['msg_type'] ?? '';
unset($_SESSION['msg'], $_SESSION['msg_type']);
?>

<div class="page-header">
    <div class="page-title">Quản Lý Danh Mục</div>
</div>

<?php if ($msg): ?>
    <div class="alert <?= $msg_type == 'error' ? 'alert-error' : 'alert-success' ?>">
        <?= $msg ?>
    </div>
<?php endif; ?>

<div class="form-layout" style="grid-template-columns: 1fr 2fr;">
    
    <div class="card" style="height: fit-content;">
        <h3 style="margin-bottom: 20px; color: var(--primary); font-size: 18px;">
            <?= $edit_mode ? '✏️ Sửa Danh Mục' : '✨ Thêm Mới' ?>
        </h3>
        
        <form action="../actions/admin_category.php" method="POST">
            <?php if($edit_mode): ?>
                <input type="hidden" name="cat_id" value="<?= $curr_cat['id'] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label>Tên Danh Mục <span style="color:red">*</span></label>
                <input type="text" name="name" required placeholder="Ví dụ: Giải Trí" 
                       value="<?= $edit_mode ? htmlspecialchars($curr_cat['name']) : '' ?>">
            </div>

            <div class="form-group">
                <label>Mã Code <span style="color:red">*</span></label>
                <input type="text" name="code" required placeholder="giaitri (viết liền không dấu)" 
                       value="<?= $edit_mode ? htmlspecialchars($curr_cat['code']) : '' ?>">
            </div>

            <div class="form-group">
                <label>Tên File Ảnh</label>
                <input type="text" name="image" placeholder="cat_game.jpg" 
                       value="<?= $edit_mode ? htmlspecialchars($curr_cat['image']) : '' ?>">
                <small style="color: #94a3b8; font-size: 12px; display: block; margin-top: 5px;">
                    (Nhập tên file ảnh đã có trong thư mục img)
                </small>
            </div>

            <button type="submit" name="save_cat" class="btn-submit">
                <?= $edit_mode ? 'Lưu Thay Đổi' : 'Tạo Danh Mục' ?>
            </button>
            
            <?php if($edit_mode): ?>
                <a href="categories.php" class="btn-cancel">Hủy bỏ</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-wrapper" style="align-self: start;">
        <table cellspacing="0">
            <thead>
                <tr>
                    <th width="10%">ID</th>
                    <th width="30%">Tên Danh Mục</th>
                    <th width="20%">Mã Code</th>
                    <th width="20%">Ảnh</th>
                    <th width="20%">Hành Động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cats as $c): ?>
                <tr style="<?= ($edit_mode && $c['id'] == $curr_cat['id']) ? 'background:#f0f9ff' : '' ?>">
                    <td><span style="color:#94a3b8; font-weight:700">#<?= $c['id'] ?></span></td>
                    
                    <td style="font-weight:700; color:#334155">
                        <?= htmlspecialchars($c['name']) ?>
                    </td>
                    
                    <td>
                        <span class="badge badge-cat"><?= htmlspecialchars($c['code']) ?></span>
                    </td>
                    
                    <td style="color:#64748b; font-size:13px;">
                        <?= htmlspecialchars($c['image'] ?: '-') ?>
                    </td>
                    
                    <td>
                        <div class="action-row">
                            <a href="?edit=<?= $c['id'] ?>" class="btn-icon btn-edit" title="Sửa">✏️</a>
                            
                            <a href="../actions/admin_category.php?del=<?= $c['id'] ?>" class="btn-icon btn-del" 
                               onclick="return confirm('Bạn có chắc chắn muốn xóa danh mục này?')" title="Xóa">🗑️</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</div> 
</body>
</html>