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

        $ten_phim = trim($_POST['ten_phim'] ?? '');
        if ($ten_phim === '') {
            throw new RuntimeException('Tên phim không được để trống.');
        }

        $ten_khac = trim($_POST['ten_khac'] ?? '');
        $danh_gia = isset($_POST['danh_gia']) ? (float)$_POST['danh_gia'] : 0.0;
        $link_phim = admin_normalize_legacy_video_link($_POST['link_phim'] ?? '');

        $videoUpload = admin_handle_movie_video_upload($_FILES['video_file'] ?? null, $ten_phim);
        if ($videoUpload['status'] === 'error') {
            throw new RuntimeException($videoUpload['message']);
        }

        $sql = "INSERT INTO phim (
                    ten_phim,
                    ten_khac,
                    ten_khong_dau,
                    anh_bia,
                    link_phim,
                    video_path,
                    video_source,
                    mo_ta,
                    trang_thai,
                    nam_phat_hanh,
                    danh_gia
                ) VALUES (
                    :ten,
                    :ten_khac,
                    :slug,
                    :anh,
                    :link,
                    :video_path,
                    :video_source,
                    :mota,
                    :stt,
                    :nam,
                    :danh_gia
                )";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':ten' => $ten_phim,
            ':ten_khac' => $ten_khac,
            ':slug' => create_slug($ten_phim),
            ':anh' => trim($_POST['anh_bia'] ?? ''),
            ':link' => $link_phim,
            ':video_path' => $videoUpload['status'] === 'success' ? $videoUpload['path'] : null,
            ':video_source' => $videoUpload['status'] === 'success' ? 'local' : 'legacy',
            ':mota' => trim($_POST['mo_ta'] ?? ''),
            ':stt' => (int)($_POST['trang_thai'] ?? 0),
            ':nam' => (int)($_POST['nam_phat_hanh'] ?? 0),
            ':danh_gia' => $danh_gia
        ]);

        if ($videoUpload['status'] === 'success') {
            $uploadedVideoFullPath = $videoUpload['full_path'];
        }

        $newPhimId = (int)$conn->lastInsertId();

        if (isset($_POST['theloai_ids']) && is_array($_POST['theloai_ids'])) {
            $stmtTl = $conn->prepare("INSERT INTO phim_theloai (phim_id, theloai_id) VALUES (?, ?)");
            foreach ($_POST['theloai_ids'] as $tlId) {
                $stmtTl->execute([$newPhimId, (int)$tlId]);
            }
        }

        $conn->commit();

        $pythonPath = "C:/Users/LOQ_PC/AppData/Local/Programs/Python/Python314/python.exe";
        $scriptPath = realpath(__DIR__ . '/../../../scripts/recommender/phim_goi_y.py');
        if ($scriptPath && file_exists($pythonPath)) {
            pclose(popen("start /B \"\" \"$pythonPath\" \"$scriptPath\"", "r"));
        }

        $successMessage = $videoUpload['status'] === 'success'
            ? 'Thêm phim thành công và đã tải video lên máy chủ.'
            : 'Thêm phim thành công!';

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

function create_slug($str) {
    $str = trim(mb_strtolower($str));
    $str = preg_replace('/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/u', 'a', $str);
    $str = preg_replace('/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/u', 'e', $str);
    $str = preg_replace('/(ì|í|ị|ỉ|ĩ)/u', 'i', $str);
    $str = preg_replace('/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/u', 'o', $str);
    $str = preg_replace('/(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)/u', 'u', $str);
    $str = preg_replace('/(ỳ|ý|ỵ|ỷ|ỹ)/u', 'y', $str);
    $str = preg_replace('/(đ)/u', 'd', $str);
    $str = preg_replace('/[^a-z0-9-\s]/', '', $str);
    $str = preg_replace('/([\s]+)/', '-', $str);
    return $str;
}
