<?php
header('Content-Type: application/json');

// Tắt hiển thị lỗi trực tiếp để tránh làm hỏng JSON, nhưng vẫn báo lỗi ngầm
ini_set('display_errors', 0); 
error_reporting(E_ALL);

require_once '../db.php'; 
$conn->exec("set names utf8mb4");

// 1. Lấy và làm sạch tham số
$status     = $_GET['status'] ?? '';
$sort       = $_GET['sort'] ?? '';
$theloai_id = isset($_GET['theloai_id']) ? (int)$_GET['theloai_id'] : 0;
$keyword    = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';

$params = [];
$genre_name = ""; // Biến lưu tên thể loại để trả về cho Frontend

// 2. LẤY TÊN THỂ LOẠI (Nếu đang lọc theo ID)
// Lấy riêng tên thể loại trước để đảm bảo tiêu đề trang luôn đúng dù không có phim nào
if ($theloai_id > 0) {
    $stmt_name = $conn->prepare("SELECT theloai_name FROM theloai WHERE id = ?");
    $stmt_name->execute([$theloai_id]);
    $g = $stmt_name->fetch(PDO::FETCH_ASSOC);
    if ($g) $genre_name = $g['theloai_name'];
}

// 3. KHỞI TẠO SQL CHÍNH (Sử dụng DISTINCT để tránh trùng lặp phim)
$sql = "SELECT DISTINCT p.* FROM phim p";

// Nếu có lọc theo thể loại, phải JOIN với bảng trung gian `phim_theloai`
if ($theloai_id > 0) {
    $sql .= " JOIN phim_theloai pt ON p.id = pt.phim_id";
}

$sql .= " WHERE 1=1";

// 4. XỬ LÝ ĐIỀU KIỆN LỌC

// Lọc theo ID Thể loại (Dựa vào bảng trung gian)
if ($theloai_id > 0) {
    $sql .= " AND pt.theloai_id = :theloai_id";
    $params[':theloai_id'] = $theloai_id;
}

// Tìm kiếm từ khóa (Tên hoặc Mô tả)
if (!empty($keyword)) {
    $sql .= " AND (p.ten_phim LIKE :keyword OR p.mo_ta LIKE :keyword)";
    $params[':keyword'] = '%' . $keyword . '%';
}

// Lọc theo trạng thái
if ($status === 'ongoing') {
    $sql .= " AND p.trang_thai = 0";
} elseif ($status === 'completed') {
    $sql .= " AND p.trang_thai = 1";
} elseif ($status === 'coming') {
    $sql .= " AND p.trang_thai = 2";
}

// 5. XỬ LÝ SẮP XẾP
if ($sort === 'top-view') {
    $sql .= " ORDER BY p.luot_xem DESC LIMIT 10";
} else {
    $sql .= " ORDER BY p.id DESC";
}

// 6. THỰC THI
try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $movies = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status'     => 'success',
        'count'      => count($movies),
        'genre_name' => $genre_name, // Trả về tên thể loại cho Frontend
        'data'       => $movies
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Lỗi truy vấn: ' . $e->getMessage()
    ]);
}
?>