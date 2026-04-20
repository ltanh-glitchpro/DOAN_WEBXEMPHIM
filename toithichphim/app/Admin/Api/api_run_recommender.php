<?php
// admin/api/api_run_recommender.php
header('Content-Type: application/json');
session_start();

// 1. Kiểm tra quyền truy cập (Chỉ cho phép Super Admin -1 và Admin 0)
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], [0, -1])) {
    echo json_encode(['status' => 'error', 'message' => 'Bạn không có quyền thực hiện hành động này.']);
    exit;
}


// 2. Cấu hình thời gian chạy (Vô hạn cho script nặng)
set_time_limit(0); 
ignore_user_abort(true);

// Xác định đường dẫn tuyệt đối đến file Python
$pythonScriptPath = realpath(__DIR__ . '/../../../scripts/recommender/phim_goi_y.py');

if (!$pythonScriptPath || !file_exists($pythonScriptPath)) {
    echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy file phim_goi_y.py']);
    exit();
}

try {
    // Ép môi trường hiểu UTF-8 trước khi chạy lệnh shell
    $command = "set PYTHONIOENCODING=utf-8 && python " . escapeshellarg($pythonScriptPath) . " 2>&1";
    $output = shell_exec($command);

    if ($output === null) {
        echo json_encode(['status' => 'error', 'message' => 'Lỗi thực thi script Python.']);
    } else {
        echo json_encode([
            'status' => 'success', 
            'message' => 'Cập nhật hoàn tất!',
            'output' => trim($output)
        ]);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
