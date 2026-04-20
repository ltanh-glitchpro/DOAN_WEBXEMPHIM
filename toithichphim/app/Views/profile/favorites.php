<?php if (false) {
// 1. KHỞI TẠO SESSION & KẾT NỐI
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

require_once 'db.php';
$user_id = $_SESSION['user']['id'];

// 2. TRUY VẤN DỮ LIỆU
$sql = "SELECT p.*, yt.ngay_tao as thoi_gian_thich 
        FROM phim p 
        INNER JOIN yeu_thich yt ON p.id = yt.phim_id 
        WHERE yt.user_id = ? 
        ORDER BY yt.ngay_tao DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);
$fav_movies = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'header.php';
} ?>

<?php include 'header.php'; ?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bộ Sưu Tập Của Tôi - HH3D</title>
    <style>
        :root {
            --primary: #ff5e95;
            --primary-hover: #ff3377;
            --bg-body: #0a0a0a;
            --card-bg: #161616;
            --glass: rgba(255, 255, 255, 0.05);
            --text-main: #ffffff;
            --text-dim: #a0a0a0;
        }

        body { 
            background-color: var(--bg-body); 
            color: var(--text-main); 
            font-family: 'Inter', 'Segoe UI', sans-serif; 
        }

        /* --- HEADER SECTION --- */
        .fav-header {
            margin: 40px 0 30px;
            padding: 20px;
            background: linear-gradient(90deg, var(--glass), transparent);
            border-left: 4px solid var(--primary);
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .fav-header h2 {
            margin: 0;
            font-size: 26px;
            letter-spacing: 1px;
            text-transform: uppercase;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .count-badge {
            background: var(--primary);
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
        }

        /* --- GRID SYSTEM --- */
        .movie-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 25px;
            padding-bottom: 100px;
        }

        /* --- MODERN MOVIE CARD --- */
        .movie-card-wrapper {
            position: relative;
            perspective: 1000px;
        }

        .movie-card {
            background: var(--card-bg);
            border-radius: 12px;
            overflow: hidden;
            text-decoration: none;
            color: inherit;
            display: block;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 1px solid rgba(255,255,255,0.05);
            height: 100%;
        }

        .movie-card:hover {
            transform: translateY(-10px) scale(1.02);
            border-color: var(--primary);
            box-shadow: 0 15px 30px rgba(0,0,0,0.5), 0 0 15px rgba(255, 94, 149, 0.2);
        }

        .poster-box {
            position: relative;
            aspect-ratio: 2/3;
            overflow: hidden;
        }

        .poster-box img {
            width: 100%; height: 100%; object-fit: cover;
            transition: transform 0.6s ease;
        }

        .movie-card:hover .poster-box img {
            transform: scale(1.1) rotate(1deg);
        }

        /* Nút xóa phong cách mới */
        .btn-quick-remove {
            position: absolute;
            top: 12px; right: 12px;
            width: 36px; height: 36px;
            background: rgba(15, 15, 15, 0.8);
            backdrop-filter: blur(5px);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: #fff; border: 1px solid rgba(255,255,255,0.1);
            cursor: pointer; z-index: 20;
            opacity: 0; transform: translateY(-10px);
            transition: all 0.3s ease;
        }

        .movie-card-wrapper:hover .btn-quick-remove {
            opacity: 1; transform: translateY(0);
        }

        .btn-quick-remove:hover {
            background: #ff4757;
            border-color: #ff4757;
            transform: scale(1.1) rotate(90deg);
        }

        /* Thông tin phim */
        .info-box {
            padding: 15px;
            background: linear-gradient(to bottom, transparent, rgba(0,0,0,0.8));
        }

        .m-title {
            font-size: 15px; font-weight: 700; color: #fff;
            margin: 0 0 8px; line-height: 1.4;
            display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden;
        }

        .m-meta {
            display: flex; justify-content: space-between;
            font-size: 12px; color: var(--text-dim);
        }

        .m-rating {
            color: #f1c40f; font-weight: bold;
            display: flex; align-items: center; gap: 4px;
        }

        /* Trạng thái badge */
        .m-status {
            position: absolute; bottom: 10px; left: 10px;
            font-size: 10px; font-weight: bold; padding: 3px 8px;
            border-radius: 4px; text-transform: uppercase; z-index: 5;
        }

        /* --- EMPTY STATE NÂNG CẤP --- */
        .empty-box {
            grid-column: 1/-1;
            text-align: center;
            padding: 100px 20px;
            background: var(--glass);
            border: 2px dashed rgba(255,255,255,0.1);
            border-radius: 20px;
        }

        .empty-box i { font-size: 80px; color: var(--primary); opacity: 0.3; margin-bottom: 20px; }

        .btn-go {
            display: inline-block; margin-top: 25px; padding: 12px 35px;
            background: var(--primary); color: #fff; text-decoration: none;
            border-radius: 50px; font-weight: 800; transition: 0.3s;
            box-shadow: 0 10px 20px rgba(255, 94, 149, 0.3);
        }

        .btn-go:hover { transform: translateY(-3px); box-shadow: 0 15px 25px rgba(255, 94, 149, 0.4); }

        /* --- RESPONSIVE --- */
        @media (max-width: 768px) {
            .movie-grid { grid-template-columns: repeat(2, 1fr); gap: 15px; }
            .fav-header h2 { font-size: 20px; }
            .btn-quick-remove { opacity: 1; transform: none; } /* Mobile luôn hiện nút xóa */
        }
    </style>
</head>
<body>

<main class="container">
    <div class="fav-header">
        <h2><i class="fas fa-heart" style="color: var(--primary);"></i> Bộ sưu tập yêu thích</h2>
        <div class="count-badge"><?= count($fav_movies) ?> Phim</div>
    </div>

    <div class="movie-grid" id="favoriteContainer">
        <?php if (!empty($fav_movies)): ?>
            <?php foreach ($fav_movies as $m): ?>
                <div class="movie-card-wrapper" id="movie-item-<?= $m['id'] ?>">
                    <div class="btn-quick-remove" onclick="removeFav(event, <?= $m['id'] ?>)" title="Xóa khỏi danh sách">
                        <i class="fas fa-times"></i>
                    </div>

                    <a href="chitiet.php?slug=<?= $m['ten_khong_dau'] ?>" class="movie-card">
                        <div class="poster-box">
                            <img src="<?= $m['anh_bia'] ?>" loading="lazy" onerror="this.src='https://via.placeholder.com/300x450?text=No+Poster'">
                            
                            <?php if($m['trang_thai'] == 1): ?>
                                <span class="m-status bg-completed" style="background: #e74c3c;">Hoàn thành</span>
                            <?php else: ?>
                                <span class="m-status bg-ongoing" style="background: #2ecc71;">Đang chiếu</span>
                            <?php endif; ?>
                        </div>

                        <div class="info-box">
                            <h3 class="m-title"><?= htmlspecialchars($m['ten_phim']) ?></h3>
                            <div class="m-meta">
                                <span><i class="far fa-calendar-alt"></i> <?= $m['nam_phat_hanh'] ?></span>
                                <div class="m-rating">
                                    <i class="fas fa-star"></i> 
                                    <?= ($m['danh_gia'] > 0) ? number_format($m['danh_gia'], 1) : 'N/A' ?>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-box">
                <i class="fas fa-film"></i>
                <h3>Danh sách còn trống</h3>
                <p style="color: var(--text-dim);">Có vẻ như bạn chưa thêm bộ phim nào vào danh sách yêu thích.</p>
                <a href="index.php" class="btn-go">KHÁM PHÁ NGAY</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
function removeFav(event, id) {
    event.preventDefault();
    event.stopPropagation();

    if(!confirm("Xóa phim này khỏi danh sách?")) return;

    const cardWrapper = document.getElementById('movie-item-' + id);
    const btn = event.currentTarget;
    
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    btn.style.pointerEvents = 'none';

    const fd = new FormData();
    fd.append('phim_id', id);

    fetch('application/api_toggle_favorite.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
        if(res.status === 'success') {
            // Hiệu ứng xóa mượt mà (thu nhỏ và mờ dần)
            cardWrapper.style.transition = 'all 0.5s cubic-bezier(0.4, 0, 1, 1)';
            cardWrapper.style.transform = 'scale(0) rotate(15deg)';
            cardWrapper.style.opacity = '0';
            
            setTimeout(() => {
                cardWrapper.remove();
                // Kiểm tra nếu không còn card nào thì hiện empty state
                const container = document.getElementById('favoriteContainer');
                if(container.querySelectorAll('.movie-card-wrapper').length === 0) {
                    location.reload();
                }
            }, 500);
        } else {
            alert("Lỗi: " + res.message);
            btn.innerHTML = '<i class="fas fa-times"></i>';
            btn.style.pointerEvents = 'auto';
        }
    })
    .catch(e => {
        console.error(e);
        alert("Lỗi kết nối!");
        btn.innerHTML = '<i class="fas fa-times"></i>';
    });
}
</script>

</body>
</html>
