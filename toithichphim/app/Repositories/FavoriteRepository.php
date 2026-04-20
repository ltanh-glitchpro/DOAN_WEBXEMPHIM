<?php

require_once __DIR__ . '/../../db.php';

class FavoriteRepository
{
    public function isFavorited($userId, $movieId)
    {
        global $conn;

        $stmt = $conn->prepare("SELECT id FROM yeu_thich WHERE user_id = ? AND phim_id = ?");
        $stmt->execute([$userId, $movieId]);

        return $stmt->fetch() ? true : false;
    }

    public function getFavoritesByUserId($userId)
    {
        global $conn;

        $sql = "SELECT p.*, yt.ngay_tao as thoi_gian_thich 
                FROM phim p 
                INNER JOIN yeu_thich yt ON p.id = yt.phim_id 
                WHERE yt.user_id = ? 
                ORDER BY yt.ngay_tao DESC";

        $stmt = $conn->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
