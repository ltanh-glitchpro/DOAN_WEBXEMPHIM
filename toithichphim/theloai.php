<?php
// 1. Phải có dòng này để lấy biến $conn từ file db.php
require_once 'db.php'; 

try {
    // 2. Bây giờ biến $conn mới tồn tại để bạn sử dụng
    $stmt_theloai = $conn->query("SELECT * FROM theloai ORDER BY theloai_name ASC");
    $all_theloai = $stmt_theloai->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Lỗi truy vấn: " . $e->getMessage();
    $all_theloai = [];
}
?>
<nav class="main-nav">
    <div class="container">
        <ul class="nav-list">
            <li class="active"><a href="index.php"><i class="fas fa-home"></i> Trang chủ</a></li>
            
            <li class="dropdown">
                <a href="#">Thể Loại <i class="fas fa-caret-down"></i></a>
                <ul class="dropdown-menu">
                    <?php foreach ($all_theloai as $theloai): ?>
                        <li>
                            <a href="danh-sach.php?theloai_id=<?= $theloai['id'] ?>">
                                <?= htmlspecialchars($theloai['theloai_name']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </li>

            <li><a href="danh-sach.php?type=phim-le">Phim Lẻ</a></li>

            <li><a href="danh-sach.php?status=ongoing">Đang Chiếu</a></li>

            <li><a href="danh-sach.php?status=completed">Hoàn Thành</a></li>

            <li><a href="danh-sach.php?sort=top-view">Top 10 HH3D</a></li>

            <li><a href="danh-sach.php?sort=high-rating">Đánh Giá Cao</a></li>
        </ul>
    </div>
</nav>