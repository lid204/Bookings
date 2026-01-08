<?php
session_start();
require '../config.php';

// 1. Check quyền Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php'); exit;
}

// 2. XỬ LÝ LƯU (THÊM / SỬA)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_cat'])) {
    $name = trim($_POST['name']);
    $code = trim($_POST['code']);
    $image = trim($_POST['image'] ?? ''); // Giữ nguyên input nhập tên ảnh
    $cat_id = $_POST['cat_id'] ?? null;

    if ($name && $code) {
        try {
            if ($cat_id) {
                // UPDATE
                $stmt = $pdo->prepare("UPDATE categories SET name=?, code=?, image=? WHERE id=?");
                $stmt->execute([$name, $code, $image, $cat_id]);
                $_SESSION['msg'] = "Đã cập nhật danh mục thành công!";
            } else {
                // INSERT
                $stmt = $pdo->prepare("INSERT INTO categories (name, code, image) VALUES (?, ?, ?)");
                $stmt->execute([$name, $code, $image]);
                $_SESSION['msg'] = "Đã thêm danh mục mới!";
            }
            $_SESSION['msg_type'] = "success";

        } catch (PDOException $e) {
            $_SESSION['msg'] = "Lỗi: " . $e->getMessage();
            $_SESSION['msg_type'] = "error";
        }
    } else {
        $_SESSION['msg'] = "Vui lòng nhập tên và mã code!";
        $_SESSION['msg_type'] = "error";
    }
    header("Location: ../admin/categories.php"); exit;
}

// 3. XỬ LÝ XÓA
if (isset($_GET['del'])) {
    $id = $_GET['del'];
    try {
        // [AN TOÀN] Kiểm tra xem danh mục này có đang chứa dịch vụ nào không?
        $check = $pdo->prepare("SELECT COUNT(*) FROM services WHERE category_id = ? AND is_active = 1");
        $check->execute([$id]);
        
        if ($check->fetchColumn() > 0) {
            $_SESSION['msg'] = "❌ Không thể xóa! Danh mục này đang chứa Dịch vụ.";
            $_SESSION['msg_type'] = "error";
        } else {
            $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
            $_SESSION['msg'] = "Đã xóa danh mục!";
            $_SESSION['msg_type'] = "success";
        }
    } catch (PDOException $e) {
        $_SESSION['msg'] = "Lỗi xóa: " . $e->getMessage();
        $_SESSION['msg_type'] = "error";
    }
    header("Location: ../admin/categories.php"); exit;
}
?>