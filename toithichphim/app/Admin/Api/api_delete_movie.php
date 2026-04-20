<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// 1. Kiểm tra quyền truy cập (Chỉ cho phép Super Admin -1 và Admin 0)
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], [0, -1])) {
    echo json_encode(['status' => 'error', 'message' => 'Bạn không có quyền thực hiện hành động này.']);
    exit;
}


require_once '../../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    
    try {
        $stmt = $conn->prepare("DELETE FROM phim WHERE id = :id");
        if ($stmt->execute([':id' => $id])) {
            echo json_encode(['status' => 'success', 'message' => 'Đã xóa phim thành công!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Không thể xóa phim này.']);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}