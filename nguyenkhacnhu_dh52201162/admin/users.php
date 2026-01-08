<?php
require '../config.php';
include 'includes/header.php'; // Header load file css ở trên

// Lấy danh sách thành viên
$users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();

// Xử lý Edit Mode
$edit_mode = false; 
$curr_user = [];
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $curr_user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($curr_user) $edit_mode = true;
}

// Lấy thông báo
$msg = $_SESSION['msg'] ?? '';
$msg_type = $_SESSION['msg_type'] ?? '';
unset($_SESSION['msg'], $_SESSION['msg_type']);
?>

<div class="page-header">
    <div class="page-title">Quản Lý Tài Khoản</div>
</div>

<?php if ($msg): ?>
    <div class="alert <?= $msg_type == 'error' ? 'alert-error' : 'alert-success' ?>">
        <?= $msg ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <?= $edit_mode ? '✏️ Chỉnh Sửa Thành Viên' : '✨ Thêm Thành Viên Mới' ?>
    </div>
    
    <form action="../actions/admin_user.php" method="POST">
        <?php if($edit_mode): ?>
            <input type="hidden" name="user_id" value="<?= $curr_user['id'] ?>">
        <?php endif; ?>

        <div class="form-grid-2">
            <div class="form-group">
                <label>Tên Đăng Nhập <span style="color:red">*</span></label>
                <input type="text" name="username" required placeholder="Ví dụ: admin123" 
                       value="<?= $edit_mode ? htmlspecialchars($curr_user['username']) : '' ?>">
            </div>

            <div class="form-group">
                <label>Email Liên Hệ <span style="color:red">*</span></label>
                <input type="email" name="email" required placeholder="email@example.com" 
                       value="<?= $edit_mode ? htmlspecialchars($curr_user['email']) : '' ?>">
            </div>

            <div class="form-group">
                <label>Mật Khẩu <?= $edit_mode ? '(Bỏ trống nếu không đổi)' : '<span style="color:red">*</span>' ?></label>
                <input type="password" name="password" placeholder="******" <?= $edit_mode ? '' : 'required' ?>>
            </div>

            <div class="form-group">
                <label>Vai Trò</label>
                <select name="role">
                    <option value="user" <?= ($edit_mode && $curr_user['role'] == 'user') ? 'selected' : '' ?>>User (Khách hàng)</option>
                    <option value="admin" <?= ($edit_mode && $curr_user['role'] == 'admin') ? 'selected' : '' ?>>Admin (Quản trị)</option>
                </select>
            </div>
        </div>

        <div style="margin-top: 25px;">
            <button type="submit" name="save_user" class="btn-submit">
                <?= $edit_mode ? 'Lưu Thay Đổi' : '+ Thêm Mới Ngay' ?>
            </button>
            
            <?php if($edit_mode): ?>
                <a href="users.php" class="btn-cancel">Hủy bỏ</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="table-wrapper">
    <table cellspacing="0">
        <thead>
            <tr>
                <th width="5%">ID</th>
                <th width="25%">Tên Đăng Nhập</th>
                <th width="30%">Email</th>
                <th width="15%">Vai Trò</th>
                <th width="15%">Hành Động</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr style="<?= ($edit_mode && $u['id'] == $curr_user['id']) ? 'background:#F0F9FF' : '' ?>">
                <td><span style="color:#9CA3AF; font-weight:700">#<?= $u['id'] ?></span></td>
                
                <td style="font-weight:700; color:#1F2937">
                    <?= htmlspecialchars($u['username']) ?>
                    <?php if($u['id'] == $_SESSION['user_id']): ?>
                        <span style="background:#DBEAFE; color:#1E40AF; font-size:10px; padding:2px 6px; border-radius:4px; margin-left:5px;">YOU</span>
                    <?php endif; ?>
                </td>
                
                <td style="color:#6B7280; font-size:13px;">
                    <?= htmlspecialchars($u['email']) ?>
                </td>
                
                <td>
                    <?php if($u['role'] == 'admin'): ?>
                        <span class="badge" style="background:#FFF7ED; color:#C2410C">Admin</span>
                    <?php else: ?>
                        <span class="badge" style="background:#F3F4F6; color:#4B5563">User</span>
                    <?php endif; ?>
                </td>
                
                <td>
                    <div class="action-row">
                        <a href="?edit=<?= $u['id'] ?>" class="btn-icon btn-edit" title="Sửa">✏️</a>
                        
                        <?php if($u['id'] != $_SESSION['user_id']): ?>
                            <a href="../actions/admin_user.php?del=<?= $u['id'] ?>" class="btn-icon btn-del" 
                               onclick="return confirm('CẢNH BÁO: Xóa tài khoản này?')" title="Xóa">🗑️</a>
                        <?php else: ?>
                            <span style="opacity:0.3; cursor:not-allowed;" class="btn-icon">🚫</span>
                        <?php endif; ?>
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