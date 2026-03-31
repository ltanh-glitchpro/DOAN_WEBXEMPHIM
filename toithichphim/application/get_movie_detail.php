<?php
require_once '../db.php';
header('Content-Type: application/json'); // Thiết lập trả về định dạng JSON

$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    echo json_encode(['status' => 'error', 'message' => 'Slug không hợp lệ']);
    exit();
}

try {
    // 1. Tăng lượt xem
    $updateViews = $conn->prepare("UPDATE phim SET luot_xem = luot_xem + 1 WHERE ten_khong_dau = ?");
    $updateViews->execute([$slug]);

    // 2. Lấy thông tin phim chi tiết
    $stmt = $conn->prepare("SELECT * FROM phim WHERE ten_khong_dau = ?");
    $stmt->execute([$slug]);
    $phim = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$phim) {
        echo json_encode(['status' => 'error', 'message' => 'Phim không tồn tại']);
        exit();
    }

    // 3. Lấy phim liên quan
    $list_related = [];
    if (!empty($phim['phim_lien_quan'])) {
        $related_ids = explode(',', $phim['phim_lien_quan']);
        $placeholders = implode(',', array_fill(0, count($related_ids), '?'));
        $stmt_rel = $conn->prepare("SELECT id, ten_phim, ten_khong_dau, anh_bia, nam_phat_hanh, trang_thai FROM phim WHERE id IN ($placeholders)");
        $stmt_rel->execute($related_ids);
        $list_related = $stmt_rel->fetchAll(PDO::FETCH_ASSOC);
    }

    // Trả về kết quả tổng hợp
    echo json_encode([
        'status' => 'success',
        'data' => $phim,
        'related' => $list_related
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Lỗi kết nối CSDL']);
}