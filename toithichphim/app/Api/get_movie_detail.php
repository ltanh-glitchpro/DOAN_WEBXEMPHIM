<?php
require_once '../db.php';
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$slug = isset($_GET['slug']) ? $_GET['slug'] : '';

if (empty($slug)) {
    echo json_encode(['status' => 'error', 'message' => 'Slug không hợp lệ']);
    exit();
}

function normalizeTrailerOrMovieUrl($rawUrl)
{
    $rawUrl = trim((string) $rawUrl);
    if ($rawUrl === '') {
        return '';
    }

    // Chuẩn hóa dữ liệu cũ: nhiều phim đang lưu nguyên thẻ iframe trong DB.
    if (strpos($rawUrl, '<iframe') !== false) {
        if (preg_match('/src=["\']([^"\']+)["\']/', $rawUrl, $match)) {
            return $match[1];
        }
    }

    // Chuẩn hóa link YouTube watch sang embed để trailer popup cũ vẫn hoạt động.
    if (strpos($rawUrl, 'watch?v=') !== false) {
        $embedUrl = str_replace('watch?v=', 'embed/', $rawUrl);
        return explode('&', $embedUrl)[0];
    }

    return $rawUrl;
}

function normalizeLocalVideoPath($rawPath)
{
    $rawPath = trim((string) $rawPath);
    if ($rawPath === '') {
        return '';
    }

    $rawPath = str_replace('\\', '/', $rawPath);    
    return ltrim($rawPath, '/');
}

try {
    $stmt = $conn->prepare("SELECT * FROM phim WHERE ten_khong_dau = ?");
    $stmt->execute([$slug]);
    $phim = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$phim) {
        echo json_encode(['status' => 'error', 'message' => 'Phim không tồn tại']);
        exit();
    }

    $movieId = (int) $phim['id'];
    $shouldIncreaseView = false;

    if (isset($_SESSION['user']['id'])) {
        $userId = (int) $_SESSION['user']['id'];

        if (!isset($_SESSION['user_viewed_movies']) || !is_array($_SESSION['user_viewed_movies'])) {
            $_SESSION['user_viewed_movies'] = [];
        }
        if (!isset($_SESSION['user_viewed_movies'][$userId]) || !is_array($_SESSION['user_viewed_movies'][$userId])) {
            $_SESSION['user_viewed_movies'][$userId] = [];
        }

        if (empty($_SESSION['user_viewed_movies'][$userId][$movieId])) {
            $shouldIncreaseView = true;
            $_SESSION['user_viewed_movies'][$userId][$movieId] = true;
        }
    } else {
        if (!isset($_SESSION['guest_viewed_movies']) || !is_array($_SESSION['guest_viewed_movies'])) {
            $_SESSION['guest_viewed_movies'] = [];
        }

        if (empty($_SESSION['guest_viewed_movies'][$movieId])) {
            $shouldIncreaseView = true;
            $_SESSION['guest_viewed_movies'][$movieId] = true;
        }
    }

    if ($shouldIncreaseView) {
        $updateViews = $conn->prepare("UPDATE phim SET luot_xem = luot_xem + 1 WHERE id = ?");
        $updateViews->execute([$movieId]);
        $phim['luot_xem'] = (int) $phim['luot_xem'] + 1;
    }

    $phim['link_phim'] = normalizeTrailerOrMovieUrl(isset($phim['link_phim']) ? $phim['link_phim'] : '');
    $phim['video_path'] = normalizeLocalVideoPath(isset($phim['video_path']) ? $phim['video_path'] : '');
    $phim['playback_url'] = $phim['video_path'];

    $list_related = [];

    // Thay thế logic cũ phụ thuộc vào cột phim_lien_quan bằng truy vấn cùng thể loại thật

    $sqlRelated = "SELECT DISTINCT p2.id, p2.ten_phim, p2.ten_khong_dau, p2.anh_bia, p2.nam_phat_hanh, p2.trang_thai
                   FROM phim p
                   JOIN phim_theloai pt1 ON p.id = pt1.phim_id
                   JOIN phim_theloai pt2 ON pt1.theloai_id = pt2.theloai_id
                   JOIN phim p2 ON pt2.phim_id = p2.id
                   WHERE p.ten_khong_dau = ?
                     AND p2.id <> p.id
                   ORDER BY p2.luot_xem DESC, p2.danh_gia DESC, p2.id DESC
                   LIMIT 12";

    $stmtRel = $conn->prepare($sqlRelated);
    $stmtRel->execute([$slug]);
    $list_related = $stmtRel->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'data' => $phim,
        'related' => $list_related
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Lỗi kết nối CSDL']);
}
