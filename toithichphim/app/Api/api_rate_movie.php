<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db.php';

if (!isset($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'message' => 'Bạn cần đăng nhập để đánh giá!']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phim_id = (int)$_POST['phim_id'];
    $user_id = (int)$_SESSION['user']['id'];
    $diem    = (int)$_POST['diem'];

    try {
        $conn->beginTransaction();

        // 1. Lưu hoặc cập nhật điểm của user này
        $sql = "INSERT INTO phim_danhgia (phim_id, user_id, diem) VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE diem = VALUES(diem)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$phim_id, $user_id, $diem]);

        // 2. Tính toán lại điểm trung bình và tổng lượt đánh giá
        $sql_stats = "SELECT AVG(diem) as trung_binh, COUNT(*) as tong_luot FROM phim_danhgia WHERE phim_id = ?";
        $stmt_stats = $conn->prepare($sql_stats);
        $stmt_stats->execute([$phim_id]);
        $stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

        // 3. Cập nhật lại bảng phim
        $sql_update = "UPDATE phim SET danh_gia = ?, luot_danhgia = ? WHERE id = ?";
        $conn->prepare($sql_update)->execute([$stats['trung_binh'], $stats['tong_luot'], $phim_id]);

        $conn->commit();
        echo json_encode([
            'status' => 'success', 
            'new_rating' => number_format($stats['trung_binh'], 1),
            'new_count' => $stats['tong_luot']
        ]);

    } catch (Exception $e) {
        if ($conn->inTransaction()) { $conn->rollBack(); }
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}