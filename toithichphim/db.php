<?php
require_once __DIR__ . '/core/Database.php';

try {
    $conn = Database::connection();
} catch (PDOException $e) {
    die('Loi ket noi co so du lieu: ' . $e->getMessage());
}
