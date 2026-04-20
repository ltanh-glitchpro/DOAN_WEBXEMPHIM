<?php

require_once __DIR__ . '/../../db.php';

class MovieRepository
{
    public function searchByKeyword($keyword, $limit = 50)
    {
        global $conn;

        $keyword = trim((string) $keyword);
        if ($keyword === '') {
            return [];
        }

        $keywordNoAccent = $this->removeAccents($keyword);
        $searchVal = '%' . $keyword . '%';

        $sql = "SELECT DISTINCT p.id, p.ten_phim, p.ten_khac, p.ten_khong_dau, p.anh_bia,
                       p.nam_phat_hanh, p.luot_xem, p.trang_thai, p.ngay_tao,
                       p.danh_gia, p.luot_danhgia
                FROM phim p
                LEFT JOIN phim_theloai pt ON p.id = pt.phim_id
                LEFT JOIN theloai tl ON pt.theloai_id = tl.id
                WHERE p.ten_phim LIKE :kw_ten
                   OR p.ten_khac LIKE :kw_khac
                   OR p.ten_khong_dau LIKE :kw_slug
                   OR p.mo_ta LIKE :kw_mota
                   OR tl.theloai_name LIKE :kw_tl
                ORDER BY CASE
                    WHEN p.ten_phim LIKE :sort_start THEN 0
                    WHEN p.ten_phim LIKE :sort_contain THEN 1
                    WHEN p.ten_khong_dau LIKE :sort_slug THEN 2
                    WHEN p.ten_khac LIKE :sort_other THEN 3
                    ELSE 4
                END ASC,
                p.ngay_tao DESC,
                p.id DESC
                LIMIT " . (int) $limit;

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':kw_ten' => $searchVal,
            ':kw_khac' => $searchVal,
            ':kw_slug' => '%' . $keywordNoAccent . '%',
            ':kw_mota' => $searchVal,
            ':kw_tl' => $searchVal,
            ':sort_start' => $keyword . '%',
            ':sort_contain' => $searchVal,
            ':sort_slug' => '%' . $keywordNoAccent . '%',
            ':sort_other' => $searchVal,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTrending($limit = 15)
    {
        global $conn;

        return $conn->query("SELECT * FROM phim ORDER BY luot_xem DESC LIMIT " . (int) $limit)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTopRated($limit = 15)
    {
        global $conn;

        return $conn->query("SELECT * FROM phim ORDER BY danh_gia DESC LIMIT " . (int) $limit)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByStatus($status, $limit = 10)
    {
        global $conn;

        return $conn->query(
            "SELECT * FROM phim WHERE trang_thai = " . (int) $status .
            " ORDER BY ngay_tao DESC LIMIT " . (int) $limit
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAll()
    {
        global $conn;

        return (int) $conn->query("SELECT COUNT(*) FROM phim")->fetchColumn();
    }

    public function getLatestPaginated($limit, $offset)
    {
        global $conn;

        return $conn->query(
            "SELECT * FROM phim ORDER BY ngay_tao DESC LIMIT " . (int) $limit .
            " OFFSET " . (int) $offset
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDetailBySlug($slug)
    {
        global $conn;

        $sql = "SELECT p.*,
                GROUP_CONCAT(tl.theloai_name SEPARATOR ', ') as danh_sach_the_loai
                FROM phim p
                LEFT JOIN phim_theloai pt ON p.id = pt.phim_id
                LEFT JOIN theloai tl ON pt.theloai_id = tl.id
                WHERE p.ten_khong_dau = ?
                GROUP BY p.id";

        $stmt = $conn->prepare($sql);
        $stmt->execute([$slug]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getRecommendations($movieId, $limit = 10)
    {
        global $conn;

        $sql = "SELECT p.*, gy.score
                FROM phim_goi_y gy
                JOIN phim p ON gy.similar_movie_id = p.id
                WHERE gy.movie_id = ?
                ORDER BY gy.score DESC
                LIMIT " . (int) $limit;

        $stmt = $conn->prepare($sql);
        $stmt->execute([$movieId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function removeAccents($value)
    {
        $value = mb_strtolower(trim((string) $value), 'UTF-8');
        $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);

        if ($transliterated !== false) {
            $value = $transliterated;
        }

        $value = preg_replace('/[^a-z0-9\\s-]/', '', $value);
        $value = preg_replace('/\\s+/', '-', $value);

        return trim($value, '-');
    }
}
