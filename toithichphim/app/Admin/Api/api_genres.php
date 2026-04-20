<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Kiểm tra quyền truy cập
if (!isset($_SESSION['user']) || !in_array((int)$_SESSION['user']['role'], [0, -1])) {
    echo json_encode(['status' => 'error', 'message' => 'Bạn không có quyền thực hiện hành động này.']);
    exit;
}

require_once '../../db.php'; // Đường dẫn tương đối từ file wrapper admin/api/api_genres.php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add') {
            $name = trim($_POST['theloai_name'] ?? '');
            if (empty($name)) {
                echo json_encode(['status' => 'error', 'message' => 'Tên thể loại không được để trống.']);
                exit;
            }

            // Kiểm tra trùng lặp
            $check = $conn->prepare("SELECT id FROM theloai WHERE theloai_name = :name");
            $check->execute([':name' => $name]);
            if ($check->rowCount() > 0) {
                echo json_encode(['status' => 'error', 'message' => 'Thể loại này đã tồn tại!']);
                exit;
            }

            $stmt = $conn->prepare("INSERT INTO theloai (theloai_name) VALUES (:name)");
            if ($stmt->execute([':name' => $name])) {
                echo json_encode(['status' => 'success', 'message' => 'Thêm thể loại thành công!']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Lỗi khi thêm thể loại.']);
            }
        } 
        elseif ($action === 'edit') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['theloai_name'] ?? '');
            
            if ($id <= 0 || empty($name)) {
                echo json_encode(['status' => 'error', 'message' => 'Dữ liệu không hợp lệ.']);
                exit;
            }

            // Kiểm tra trùng lặp với thẻ loại khác
            $check = $conn->prepare("SELECT id FROM theloai WHERE theloai_name = :name AND id != :id");
            $check->execute([':name' => $name, ':id' => $id]);
            if ($check->rowCount() > 0) {
                echo json_encode(['status' => 'error', 'message' => 'Tên thể loại này đã tồn tại!']);
                exit;
            }

            $stmt = $conn->prepare("UPDATE theloai SET theloai_name = :name WHERE id = :id");
            if ($stmt->execute([':name' => $name, ':id' => $id])) {
                echo json_encode(['status' => 'success', 'message' => 'Cập nhật thể loại thành công!']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Lỗi khi cập nhật thể loại.']);
            }
        } 
        elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'ID không hợp lệ.']);
                exit;
            }

            // Xóa khóa ngoại trong bảng trung gian phim_theloai trước
            $stmtDelRelation = $conn->prepare("DELETE FROM phim_theloai WHERE theloai_id = :id");
            $stmtDelRelation->execute([':id' => $id]);

            // Sau đó xóa ở bảng thể loại
            $stmt = $conn->prepare("DELETE FROM theloai WHERE id = :id");
            if ($stmt->execute([':id' => $id])) {
                echo json_encode(['status' => 'success', 'message' => 'Đã xóa thể loại và các liên kết liên quan!']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Không thể xóa thể loại này.']);
            }
        } 
        else {
            echo json_encode(['status' => 'error', 'message' => 'Hành động không hợp lệ.']);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
