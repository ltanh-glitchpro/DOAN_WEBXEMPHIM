<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../db.php'; 

ini_set('display_errors', 0);
error_reporting(E_ALL);

function removeAccents($str) {
    $str = trim(mb_strtolower($str, 'UTF-8'));
    $str = preg_replace("/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/", "a", $str);
    $str = preg_replace("/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/", "e", $str);
    $str = preg_replace("/(ì|í|ị|ỉ|ĩ)/", "i", $str);
    $str = preg_replace("/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/", "o", $str);
    $str = preg_replace("/(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)/", "u", $str);
    $str = preg_replace("/(ỳ|ý|ỵ|ỷ|ỹ)/", "y", $str);
    $str = preg_replace("/(đ)/", "d", $str);
    $str = preg_replace("/([^a-z0-9-\s])/", "", $str);
    $str = preg_replace("/([\s]+)/", "-", $str);
    return $str;
}

try {
    $theloai_id = isset($_GET['theloai_id']) ? (int)$_GET['theloai_id'] : 0;
    $status      = isset($_GET['status']) ? $_GET['status'] : '';
    $sort        = isset($_GET['sort']) ? $_GET['sort'] : '';
    $keyword     = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
    
    $genre_name = ""; 
    $params = [];

    if ($theloai_id > 0) {
        $stmt_name = $conn->prepare("SELECT theloai_name FROM theloai WHERE id = ?");
        $stmt_name->execute([$theloai_id]);
        $genre_name = $stmt_name->fetchColumn() ?: "";
    }

    $sql = "SELECT DISTINCT p.id, p.ten_phim, p.ten_khac, p.ten_khong_dau, p.anh_bia, 
                    p.nam_phat_hanh, p.luot_xem, p.trang_thai, p.ngay_tao, 
                    p.danh_gia, p.luot_danhgia 
            FROM phim p
            LEFT JOIN phim_theloai pt ON p.id = pt.phim_id
            LEFT JOIN theloai tl ON pt.theloai_id = tl.id
            WHERE 1=1";

    if ($theloai_id > 0) {
        $sql .= " AND pt.theloai_id = :theloai_id";
        $params[':theloai_id'] = $theloai_id;
    }

    if ($status === 'ongoing') { $sql .= " AND p.trang_thai = 0"; } 
    elseif ($status === 'completed') { $sql .= " AND p.trang_thai = 1"; }
    elseif ($status === 'coming') { $sql .= " AND p.trang_thai = 2"; }

    // --- LOGIC TÌM KIẾM ---
    if (!empty($keyword)) {
        $keywordNoAccent = removeAccents($keyword);
        $searchVal = '%' . $keyword . '%';
        
        $sql .= " AND (
            p.ten_phim LIKE :kw_ten 
            OR p.ten_khac LIKE :kw_khac 
            OR p.ten_khong_dau LIKE :kw_slug 
            OR p.mo_ta LIKE :kw_mota 
            OR tl.theloai_name LIKE :kw_tl
        )";
        
        $params[':kw_ten']  = $searchVal;
        $params[':kw_khac'] = $searchVal;
        $params[':kw_slug'] = '%' . $keywordNoAccent . '%';
        $params[':kw_mota'] = $searchVal;
        $params[':kw_tl']   = $searchVal;
    }

    // --- LOGIC SẮP XẾP (ĐÃ CẢI TIẾN) ---
    $orderByClause = [];

    // 1. NẾU ĐANG TÌM KIẾM: Ưu tiên độ chính xác của từ khóa lên đầu
    if (!empty($keyword)) {
        // CASE WHEN trả về số: Số càng nhỏ thì độ ưu tiên càng cao
        $orderByClause[] = "CASE 
            WHEN p.ten_phim LIKE :sort_start THEN 0      -- Bắt đầu bằng từ khóa (Vd: Tiên...) -> Hạng 1
            WHEN p.ten_phim LIKE :sort_contain THEN 1    -- Chứa từ khóa trong tên -> Hạng 2
            WHEN p.ten_khong_dau LIKE :sort_slug THEN 2  -- Khớp slug -> Hạng 3
            WHEN p.ten_khac LIKE :sort_other THEN 3      -- Khớp tên khác -> Hạng 4
            ELSE 4                                       -- Khớp trong mô tả/thể loại -> Hạng bét
        END ASC";

        // Thêm tham số riêng cho phần sắp xếp để tránh lỗi parameter number
        $params[':sort_start']   = $keyword . '%'; // Không có % ở đầu
        $params[':sort_contain'] = '%' . $keyword . '%';
        $params[':sort_slug']    = '%' . $keywordNoAccent . '%';
        $params[':sort_other']   = '%' . $keyword . '%';
    }

    // 2. Sau đó mới xét đến các tiêu chí sắp xếp phụ (Lượt xem, Đánh giá...)
    if ($sort === 'top-view') {
        $orderByClause[] = "p.luot_xem DESC";
    } elseif ($sort === 'top-rating' || $sort === 'high-rating') {
        $orderByClause[] = "p.danh_gia DESC";
        $orderByClause[] = "p.luot_danhgia DESC";
    } else {
        // Mặc định: Phim mới nhất
        $orderByClause[] = "p.ngay_tao DESC"; 
        $orderByClause[] = "p.id DESC";
    }

    // Gắn chuỗi ORDER BY vào SQL
    if (!empty($orderByClause)) {
        $sql .= " ORDER BY " . implode(', ', $orderByClause);
    }

    $sql .= " LIMIT 50";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $movies = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status'     => 'success',
        'count'      => count($movies),
        'genre_name' => $genre_name, 
        'data'       => $movies
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Lỗi hệ thống: ' . $e->getMessage()
    ]);
}
?>