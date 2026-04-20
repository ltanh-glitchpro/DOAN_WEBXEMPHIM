<?php

require_once __DIR__ . '/../../db.php';

class GenreRepository
{
    public function getAllOrderedByName()
    {
        global $conn;

        return $conn->query("SELECT * FROM theloai ORDER BY theloai_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    }
}
