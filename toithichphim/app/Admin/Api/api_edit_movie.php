<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !in_array((int)$_SESSION['user']['role'], [0, -1], true)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Bạn không có quyền thực hiện hành động này.'
    ]);
    exit;
}

require_once '../../db.php';
require_once __DIR__ . '/video_upload_helper.php';

$conn->exec("set names utf8mb4");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uploadedVideoFullPath = null;

    try {
        admin_validate_upload_request_size();

        $conn->beginTransaction();

        $id = (int)($_POST['id'] ?? ($_POST['movie_id'] ?? 0));
        $ten_phim = trim($_POST['ten_phim'] ?? '');

        if ($id <= 0) {
            throw new RuntimeException('ID phim không hợp lệ. Nếu bạn vừa tải file video, hãy kiểm tra giới hạn upload của PHP.');
        }

        if ($ten_phim === '') {
            throw new RuntimeException('Tên phim không được để trống.');
        }

        $stmtCurrent = $conn->prepare("SELECT video_path, video_source FROM phim WHERE id = ?");
        $stmtCurrent->execute([$id]);
        $currentMovie = $stmtCurrent->fetch(PDO::FETCH_ASSOC);

        if (!$currentMovie) {
            throw new RuntimeException('Phim không tồn tại hoặc đã bị xóa.');
        }

        $ten_khac = trim($_POST['ten_khac'] ?? '');
        $mo_ta = trim($_POST['mo_ta'] ?? '');
        $anh_bia = trim($_POST['anh_bia'] ?? '');
        $link_phim = admin_normalize_legacy_video_link($_POST['link_phim'] ?? '');
        $trang_thai = (int)($_POST['trang_thai'] ?? 0);
        $nam_phat_hanh = (int)($_POST['nam_phat_hanh'] ?? 0);
        $danh_gia = isset($_POST['danh_gia']) ? (float)$_POST['danh_gia'] : 0.0;

        $videoUpload = admin_handle_movie_video_upload($_FILES['video_file'] ?? null, $ten_phim);
        if ($videoUpload['status'] === 'error') {
            throw new RuntimeException($videoUpload['message']);
        }

        $videoPath = $currentMovie['video_path'];
        $videoSource = $currentMovie['video_source'] ?: 'legacy';

        if ($videoUpload['status'] === 'success') {
            $videoPath = $videoUpload['path'];
            $videoSource = 'local';
            $uploadedVideoFullPath = $videoUpload['full_path'];
        }

        $sql = "UPDATE phim SET
                    ten_phim = :ten,
                    ten_khac = :ten_khac,
                    mo_ta = :mota,
                    anh_bia = :anh,
                    link_phim = :link,
                    video_path = :video_path,
                    video_source = :video_source,
                    trang_thai = :stt,
                    nam_phat_hanh = :nam,
                    danh_gia = :danh_gia
                WHERE id = :id";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':ten' => $ten_phim,
            ':ten_khac' => $ten_khac,
            ':mota' => $mo_ta,
            ':anh' => $anh_bia,
            ':link' => $link_phim,
            ':video_path' => $videoPath,
            ':video_source' => $videoSource,
            ':stt' => $trang_thai,
            ':nam' => $nam_phat_hanh,
            ':danh_gia' => $danh_gia,
            ':id' => $id
        ]);

        $conn->prepare("DELETE FROM phim_theloai WHERE phim_id = ?")->execute([$id]);

        if (isset($_POST['theloai_ids']) && is_array($_POST['theloai_ids'])) {
            $stmtTl = $conn->prepare("INSERT INTO phim_theloai (phim_id, theloai_id) VALUES (?, ?)");
            foreach ($_POST['theloai_ids'] as $tlId) {
                $stmtTl->execute([$id, (int)$tlId]);
            }
        }

        $conn->commit();

        $successMessage = $videoUpload['status'] === 'success'
            ? 'Cập nhật phim thành công và đã thay video mới.'
            : 'Cập nhật thông tin phim thành công!';

        echo json_encode([
            'status' => 'success',
            'message' => $successMessage
        ]);
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        if ($uploadedVideoFullPath && file_exists($uploadedVideoFullPath)) {
            @unlink($uploadedVideoFullPath);
        }

        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
}
