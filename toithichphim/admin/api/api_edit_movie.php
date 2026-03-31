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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // --- BẮT ĐẦU GIAO DỊCH (Tránh rác dữ liệu nếu một trong hai bước lỗi) ---
        $conn->beginTransaction();

        // Thu thập dữ liệu từ Form
        $id = (int)$_POST['id'];
        $ten_phim = trim($_POST['ten_phim']);
        $ten_khac = isset($_POST['ten_khac']) ? trim($_POST['ten_khac']) : '';
        $mo_ta = trim($_POST['mo_ta']);
        $anh_bia = trim($_POST['anh_bia']);
        $link_phim = trim($_POST['link_phim']);
        $trang_thai = (int)$_POST['trang_thai'];
        $nam_phat_hanh = (int)$_POST['nam_phat_hanh'];
        $danh_gia = isset($_POST['danh_gia']) ? (float)$_POST['danh_gia'] : 0.0;

        // 2. CẬP NHẬT BẢNG PHIM
        // Đảm bảo CSDL của bạn đã có cột 'ten_khac' và 'danh_gia'
        $sql = "UPDATE phim SET 
                ten_phim = :ten, 
                ten_khac = :ten_khac, 
                mo_ta = :mota, 
                anh_bia = :anh, 
                link_phim = :link,
                trang_thai = :stt,
                nam_phat_hanh = :nam,
                danh_gia = :danh_gia 
                WHERE id = :id";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':ten'       => $ten_phim,
            ':ten_khac'  => $ten_khac,
            ':mota'      => $mo_ta,
            ':anh'       => $anh_bia,
            ':link'      => $link_phim,
            ':stt'       => $trang_thai,
            ':nam'       => $nam_phat_hanh,
            ':danh_gia'  => $danh_gia,
            ':id'        => $id
        ]);

        // 3. CẬP NHẬT THỂ LOẠI (Xóa các liên kết cũ và thêm lại danh sách mới)
        $conn->prepare("DELETE FROM phim_theloai WHERE phim_id = ?")->execute([$id]);
        
        if (isset($_POST['theloai_ids']) && is_array($_POST['theloai_ids'])) {
            $stmt_tl = $conn->prepare("INSERT INTO phim_theloai (phim_id, theloai_id) VALUES (?, ?)");
            foreach ($_POST['theloai_ids'] as $tl_id) {
                $stmt_tl->execute([$id, (int)$tl_id]);
            }
        }

        // --- HOÀN TẤT GIAO DỊCH ---
        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'Cập nhật thông tin phim thành công!']);

    } catch (Exception $e) {
        // Nếu có lỗi, hoàn tác mọi thay đổi để bảo vệ tính toàn vẹn dữ liệu
        if ($conn->inTransaction()) { $conn->rollBack(); }
        echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
    }
}
?>