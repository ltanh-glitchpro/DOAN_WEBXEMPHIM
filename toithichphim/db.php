<?php
// Cấu hình thông số kết nối
$host = 'localhost';
$db   = 'xemphim'; // Tên database của Tuấn
$user = 'root';    // Username mặc định của XAMPP
$pass = '';        // Password mặc định của XAMPP thường để trống
$charset = 'utf8mb4';

// Thiết lập chuỗi DSN
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

// Các tùy chọn cấu hình cho PDO (Giúp bảo mật và báo lỗi chi tiết)
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Báo lỗi khi có vấn đề
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Trả về dữ liệu dạng mảng kết hợp
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Tăng tính bảo mật chống SQL Injection
];

try {
     // 1. Khởi tạo kết nối
     $conn = new PDO($dsn, $user, $pass, $options);

     // 2. Ép kiểu dữ liệu về utf8mb4 (Cực kỳ quan trọng để không lỗi font tiếng Việt)
     $conn->exec("set names utf8mb4");

} catch (\PDOException $e) {
     // Nếu kết nối thất bại, hiện lỗi cụ thể để Tuấn dễ kiểm tra
     die("Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage());
}
?>