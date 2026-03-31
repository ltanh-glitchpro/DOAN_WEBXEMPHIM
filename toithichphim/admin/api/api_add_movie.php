<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// 1. Kiểm tra quyền truy cập (Chỉ cho phép Super Admin -1 và Admin 0)
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], [0, -1])) {
    echo json_encode(['status' => 'error', 'message' => 'Bạn không có quyền thực hiện hành động này.']);
    exit;
}

require_once '../../db.php';
$conn->exec("set names utf8mb4");

// Hàm tạo slug
function create_slug($str) {
    $str = trim(mb_strtolower($str));
    $str = preg_replace('/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/', 'a', $str);
    $str = preg_replace('/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/', 'e', $str);
    $str = preg_replace('/(ì|í|ị|ỉ|ĩ)/', 'i', $str);
    $str = preg_replace('/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/', 'o', $str);
    $str = preg_replace('/(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)/', 'u', $str);
    $str = preg_replace('/(ỳ|ý|ỵ|ỷ|ỹ)/', 'y', $str);
    $str = preg_replace('/(đ)/', 'd', $str);
    $str = preg_replace('/[^a-z0-9-\s]/', '', $str);
    $str = preg_replace('/([\s]+)/', '-', $str);
    return $str;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // --- BẮT ĐẦU GIAO DỊCH (TRANSACTION) ---
        $conn->beginTransaction();

        $ten_phim = trim($_POST['ten_phim']);
        $ten_khac = isset($_POST['ten_khac']) ? trim($_POST['ten_khac']) : '';
        
        // [CẬP NHẬT] Lấy điểm đánh giá từ form (ép kiểu về float)
        $danh_gia = isset($_POST['danh_gia']) ? (float)$_POST['danh_gia'] : 0.0;
        
        $link_raw = trim($_POST['link_phim']);
        
        // Xử lý Link Youtube/Iframe
        if (strpos($link_raw, '<iframe') !== false) {
            preg_match('/src="([^"]+)"/', $link_raw, $match);
            $link_phim = $match[1] ?? $link_raw;
        } elseif (strpos($link_raw, 'watch?v=') !== false) {
            $link_phim = str_replace('watch?v=', 'embed/', $link_raw);
            $link_phim = explode('&', $link_phim)[0];
        } else {
            $link_phim = $link_raw;
        }

        // 1. INSERT PHIM 
        // [CẬP NHẬT] Thêm cột danh_gia vào câu lệnh SQL
        $sql = "INSERT INTO phim (ten_phim, ten_khac, ten_khong_dau, anh_bia, link_phim, mo_ta, trang_thai, nam_phat_hanh, danh_gia) 
                VALUES (:ten, :ten_khac, :slug, :anh, :link, :mota, :stt, :nam, :danh_gia)";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':ten'       => $ten_phim,
            ':ten_khac'  => $ten_khac,
            ':slug'      => create_slug($ten_phim),
            ':anh'       => trim($_POST['anh_bia']),
            ':link'      => $link_phim,
            ':mota'      => trim($_POST['mo_ta']),
            ':stt'       => (int)$_POST['trang_thai'],
            ':nam'       => (int)$_POST['nam_phat_hanh'],
            ':danh_gia'  => $danh_gia // [CẬP NHẬT] Bind giá trị điểm đánh giá
        ]);

        // 2. Lấy ID phim vừa tạo
        $new_phim_id = $conn->lastInsertId();

        // 3. INSERT THỂ LOẠI VÀO BẢNG TRUNG GIAN
        if (isset($_POST['theloai_ids']) && is_array($_POST['theloai_ids'])) {
            $sql_tl = "INSERT INTO phim_theloai (phim_id, theloai_id) VALUES (?, ?)";
            $stmt_tl = $conn->prepare($sql_tl);
            
            foreach ($_POST['theloai_ids'] as $tl_id) {
                $stmt_tl->execute([$new_phim_id, (int)$tl_id]);
            }
        }

        // --- HOÀN TẤT GIAO DỊCH ---
        $conn->commit();

        // 4. Kích hoạt Python Recommender (Chạy ngầm)
        $pythonPath = "C:/Users/LOQ_PC/AppData/Local/Programs/Python/Python314/python.exe"; 
        $scriptPath = realpath("../../recommender.py");
        if ($scriptPath && file_exists($pythonPath)) {
            pclose(popen("start /B \"\" \"$pythonPath\" \"$scriptPath\"", "r"));
        }

        echo json_encode(['status' => 'success', 'message' => 'Thêm phim thành công!']);

    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        echo json_encode([
            'status' => 'error', 
            'message' => 'Lỗi hệ thống: ' . $e->getMessage()
        ]);
    }
}
?>