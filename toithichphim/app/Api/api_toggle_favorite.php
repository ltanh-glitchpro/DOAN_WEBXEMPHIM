<?php
session_start();
header('Content-Type: application/json');
require_once '../db.php';

if (!isset($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'message' => 'Bạn cần đăng nhập để thực hiện chức năng này!']);
    exit();
}

$user_id = $_SESSION['user']['id'];
$phim_id = $_POST['phim_id'] ?? 0;

if ($phim_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Dữ liệu không hợp lệ!']);
    exit();
}

try {
    // Kiểm tra xem đã yêu thích chưa
    $check = $conn->prepare("SELECT id FROM yeu_thich WHERE user_id = ? AND phim_id = ?");
    $check->execute([$user_id, $phim_id]);
    $favorite = $check->fetch();

    if ($favorite) {
        // Nếu đã có thì XÓA
        $delete = $conn->prepare("DELETE FROM yeu_thich WHERE user_id = ? AND phim_id = ?");
        $delete->execute([$user_id, $phim_id]);
        echo json_encode(['status' => 'success', 'action' => 'removed', 'message' => 'Đã xóa khỏi danh sách yêu thích!']);
    } else {
        // Nếu chưa có thì THÊM
        $insert = $conn->prepare("INSERT INTO yeu_thich (user_id, phim_id) VALUES (?, ?)");
        $insert->execute([$user_id, $phim_id]);
        echo json_encode(['status' => 'success', 'action' => 'added', 'message' => 'Đã thêm vào danh sách yêu thích!']);
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống!']);
}