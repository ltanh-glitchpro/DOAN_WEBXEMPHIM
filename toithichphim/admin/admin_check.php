<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Kiểm tra: Nếu chưa đăng nhập HOẶC role không nằm trong danh sách (0, -1)
if (!isset($_SESSION['user']) || !in_array((int)$_SESSION['user']['role'], [0, -1])) {
    
    // 1. Kiểm tra nếu là yêu cầu AJAX (Dành cho các hàm fetch/API)
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        header('HTTP/1.1 403 Forbidden');
        echo json_encode(['status' => 'error', 'message' => 'Quyền hạn không đủ để thực hiện thao tác này!']);
        exit();
    } 
    
    // 2. Nếu là truy cập trực tiếp qua trình duyệt (Gõ URL)
    else {
        // Xóa session lỗi nếu có để tránh vòng lặp (tùy chọn)
        echo "<script>
            alert('Cảnh báo: Bạn không có quyền truy cập khu vực Quản trị!');
            window.location.href = '../index.php';
        </script>";
        exit();
    }
}
?>