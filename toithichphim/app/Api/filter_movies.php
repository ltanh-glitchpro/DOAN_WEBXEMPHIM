<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../Repositories/MovieRepository.php';

ini_set('display_errors', 0);
error_reporting(E_ALL);

function normalize_keyword_for_slug($keyword)
{
    $keyword = mb_strtolower(trim((string) $keyword), 'UTF-8');
    $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $keyword);

    if ($transliterated !== false) {
        $keyword = $transliterated;
    }

    $keyword = preg_replace('/[^a-z0-9\\s-]/', '', $keyword);
    $keyword = preg_replace('/\\s+/', '-', $keyword);

    return trim($keyword, '-');
}

try {
    $theloaiId = isset($_GET['theloai_id']) ? (int) $_GET['theloai_id'] : 0;
    $status = isset($_GET['status']) ? trim((string) $_GET['status']) : '';
    $sort = isset($_GET['sort']) ? trim((string) $_GET['sort']) : '';
    $keyword = isset($_GET['keyword']) ? trim((string) $_GET['keyword']) : '';
    $genreName = '';
    $params = [];

    if ($theloaiId > 0) {
        $stmtName = $conn->prepare("SELECT theloai_name FROM theloai WHERE id = ?");
        $stmtName->execute([$theloaiId]);
        $genreName = $stmtName->fetchColumn() ?: '';
    }

    $movieRepository = new MovieRepository();
    if ($keyword !== '' && $theloaiId === 0 && $status === '' && $sort === '') {
        $movies = $movieRepository->searchByKeyword($keyword, 50);

        echo json_encode([
            'status' => 'success',
            'count' => count($movies),
            'genre_name' => $genreName,
            'data' => $movies,
        ]);
        exit;
    }

    $sql = "SELECT DISTINCT p.id, p.ten_phim, p.ten_khac, p.ten_khong_dau, p.anh_bia,
                   p.nam_phat_hanh, p.luot_xem, p.trang_thai, p.ngay_tao,
                   p.danh_gia, p.luot_danhgia
            FROM phim p
            LEFT JOIN phim_theloai pt ON p.id = pt.phim_id
            LEFT JOIN theloai tl ON pt.theloai_id = tl.id
            WHERE 1=1";

    if ($theloaiId > 0) {
        $sql .= " AND pt.theloai_id = :theloai_id";
        $params[':theloai_id'] = $theloaiId;
    }

    if ($status === 'ongoing') {
        $sql .= " AND p.trang_thai = 0";
    } elseif ($status === 'completed') {
        $sql .= " AND p.trang_thai = 1";
    } elseif ($status === 'coming') {
        $sql .= " AND p.trang_thai = 2";
    }

    if ($keyword !== '') {
        $keywordNoAccent = normalize_keyword_for_slug($keyword);
        $searchVal = '%' . $keyword . '%';

        $sql .= " AND (
            p.ten_phim LIKE :kw_ten
            OR p.ten_khac LIKE :kw_khac
            OR p.ten_khong_dau LIKE :kw_slug
            OR p.mo_ta LIKE :kw_mota
            OR tl.theloai_name LIKE :kw_tl
        )";

        $params[':kw_ten'] = $searchVal;
        $params[':kw_khac'] = $searchVal;
        $params[':kw_slug'] = '%' . $keywordNoAccent . '%';
        $params[':kw_mota'] = $searchVal;
        $params[':kw_tl'] = $searchVal;
    }

    $orderByClause = [];

    if ($keyword !== '') {
        $keywordNoAccent = normalize_keyword_for_slug($keyword);
        $orderByClause[] = "CASE
            WHEN p.ten_phim LIKE :sort_start THEN 0
            WHEN p.ten_phim LIKE :sort_contain THEN 1
            WHEN p.ten_khong_dau LIKE :sort_slug THEN 2
            WHEN p.ten_khac LIKE :sort_other THEN 3
            ELSE 4
        END ASC";

        $params[':sort_start'] = $keyword . '%';
        $params[':sort_contain'] = '%' . $keyword . '%';
        $params[':sort_slug'] = '%' . $keywordNoAccent . '%';
        $params[':sort_other'] = '%' . $keyword . '%';
    }

    if ($sort === 'top-view') {
        $orderByClause[] = 'p.luot_xem DESC';
    } elseif ($sort === 'top-rating' || $sort === 'high-rating') {
        $orderByClause[] = 'p.danh_gia DESC';
        $orderByClause[] = 'p.luot_danhgia DESC';
    } else {
        $orderByClause[] = 'p.ngay_tao DESC';
        $orderByClause[] = 'p.id DESC';
    }

    if (!empty($orderByClause)) {
        $sql .= ' ORDER BY ' . implode(', ', $orderByClause);
    }

    $sql .= ' LIMIT 50';

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $movies = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'count' => count($movies),
        'genre_name' => $genreName,
        'data' => $movies,
    ]);
} catch (PDOException $exception) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Loi he thong: ' . $exception->getMessage(),
    ]);
}
