<?php if (false) { 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php'; 

// 1. Lấy danh sách thể loại cho Menu
$theloai = $conn->query("SELECT * FROM theloai")->fetchAll(PDO::FETCH_ASSOC);

// 2. Lấy Top 15 phim Thịnh hành (Dùng 5 phim đầu cho Banner Slider)
$trending = $conn->query("SELECT * FROM phim ORDER BY luot_xem DESC LIMIT 15")->fetchAll(PDO::FETCH_ASSOC);
$hero_trending = array_slice($trending, 0, 5);

// 3. Lấy Top 15 phim Đánh giá cao
$top_rated = $conn->query("SELECT * FROM phim ORDER BY danh_gia DESC LIMIT 15")->fetchAll(PDO::FETCH_ASSOC);


// 4. Lấy phim theo tình trạng (Hoàn thành / Đang chiếu)
// Sử dụng cột trang_thai với kiểu số (tinyint)
$phim_hoan_thanh = $conn->query("SELECT * FROM phim WHERE trang_thai = 1 ORDER BY ngay_tao DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
$phim_dang_chieu = $conn->query("SELECT * FROM phim WHERE trang_thai = 0 ORDER BY ngay_tao DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);

// 5. LOGIC PHÂN TRANG CHO "MỚI CẬP NHẬT"
$limit = 15; // Số phim hiển thị trên 1 trang
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Đếm tổng số phim để tính số trang
$total_movies = $conn->query("SELECT COUNT(*) FROM phim")->fetchColumn();
$total_pages = ceil($total_movies / $limit);

// Lấy danh sách phim Mới cập nhật theo trang hiện tại
$new_updates = $conn->query("SELECT * FROM phim ORDER BY ngay_tao DESC LIMIT $limit OFFSET $offset")->fetchAll(PDO::FETCH_ASSOC);
} ?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thích Xem Phim - HH3D</title>
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css?v=3">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Montserrat:wght@400;700;800&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* =========================================
   FOOTER (CHÂN TRANG)
========================================= */
.site-footer {
    background-color: #0b0f19; /* Màu nền tối giống ảnh */
    padding: 50px 0 30px 0;
    border-top: 1px solid rgba(255, 255, 255, 0.05);
    color: #9ca3af;
    margin-top: 50px;
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 15px;
}

.footer-brand {
    display: flex;
    align-items: center;
    margin-bottom: 30px;
}

.search-box {
    position: relative;
    z-index: 10;
    pointer-events: auto;
}

.brand-text h2 {
    color: #ffffff;
    margin: 0;
    font-size: 2rem;
    font-weight: bold;
    letter-spacing: 1px;
}

.brand-text p {
    margin: 5px 0 0 0;
    font-size: 1rem;
    color: #9ca3af;
}

.footer-links, .footer-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 25px;
    margin-bottom: 20px;
}

.footer-links a, .footer-tags a {
    color: #ffffff;
    text-decoration: none;
    font-size: 0.95rem;
    transition: color 0.3s ease;
}

.footer-links a:hover, .footer-tags a:hover {
    color: #ff4757;
}

.footer-links .contact-text {
    color: #ffffff;
    font-size: 0.95rem;
}

.footer-desc {
    line-height: 1.6;
    margin-bottom: 25px;
    max-width: 800px;
    font-size: 0.9rem;
    color: #8b92a5;
}

.footer-copyright {
    font-size: 0.85rem;
    color: #6b7280;
}


/* =========================================
   NÚT BACK TO TOP (ĐẦU TRANG)
========================================= */
.back-to-top {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background-color: #ffffff;
    color: #000000;
    border: none;
    border-radius: 8px;
    padding: 12px 15px;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 15px rgba(0,0,0,0.3);
    z-index: 1000;
    opacity: 0; /* Mặc định ẩn */
    visibility: hidden;
    transition: all 0.3s ease;
}

.back-to-top.show {
    opacity: 1;
    visibility: visible;
}

.back-to-top:hover {
    transform: translateY(-5px);
    background-color: #f1f1f1;
}

.back-to-top i {
    font-size: 1.2rem;
    margin-bottom: 5px;
}

.back-to-top span {
    font-size: 0.7rem;
    font-weight: bold;
}
        /* =========================================
           CSS GIAO DIỆN CHÍNH
           ========================================= */
        body { font-family: 'Montserrat', 'Inter', sans-serif; background-color: #0f111a; color: #fff; margin: 0; padding: 0; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 15px; }

        /* --- HERO SLIDER --- */
        .hero-slider-container { position: relative; width: 100%; height: 550px; margin-bottom: 40px; border-radius: 12px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.5); background: #000; }
        .hero-slide { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background-size: cover; background-position: center 20%; opacity: 0; transition: opacity 1s ease-in-out; z-index: 1; }
        .hero-slide.active { opacity: 1; z-index: 2; }
        .hero-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(to right, rgba(15, 23, 42, 1) 10%, rgba(15, 23, 42, 0.8) 45%, transparent 100%); display: flex; align-items: center; padding: 0 50px; }
        .hero-content { max-width: 600px; color: #fff; }
        .hero-title { font-size: 3.5rem; margin-bottom: 15px; font-weight: 800; text-shadow: 2px 2px 4px rgba(0,0,0,0.5); }
        .hero-meta { display: flex; align-items: center; gap: 15px; margin-bottom: 20px; }
        .imdb-badge { background: #f1c40f; color: #000; padding: 4px 8px; border-radius: 4px; font-weight: 900; font-size: 0.85rem; }
        .quality-badge { border: 1px solid #fff; padding: 3px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: bold; }
        .hero-tags { margin: 20px 0; display: flex; flex-wrap: wrap; gap: 10px; }
        .hero-tags .tag { background: rgba(255,255,255,0.1); padding: 5px 15px; border-radius: 20px; font-size: 0.75rem; border: 1px solid rgba(255,255,255,0.2); transition: background 0.3s; }
        .hero-description { font-size: 1rem; line-height: 1.6; color: #d1d5db; margin-bottom: 30px; display: -webkit-box; -webkit-line-clamp: 4; -webkit-box-orient: vertical; overflow: hidden; }
        .hero-actions { display: flex; align-items: center; gap: 20px; }
        .btn-play { width: 60px; height: 60px; background: #f1c40f; color: #000; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; text-decoration: none; transition: transform 0.3s; box-shadow: 0 0 15px rgba(241, 196, 15, 0.4); }
        .btn-play:hover { transform: scale(1.1); box-shadow: 0 0 25px rgba(241, 196, 15, 0.7); }
        .btn-favorite { background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.3); color: #fff; padding: 12px 25px; border-radius: 25px; cursor: pointer; display: flex; align-items: center; gap: 10px; font-weight: bold; transition: background 0.3s; }
        .btn-favorite:hover { background: rgba(255,255,255,0.2); }

        /* --- POSTER CHUNG CHO THỊNH HÀNH, ĐÁNH GIÁ CAO, MỚI CẬP NHẬT --- */
        .poster, .poster-sm { position: relative; overflow: hidden; border-radius: 8px; background: #000; }
        .poster img, .poster-sm img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; display: block; }
        .movie-meta-overlay { position: absolute; bottom: 0; left: 0; width: 100%; padding: 30px 12px 12px 12px; background: linear-gradient(transparent, rgba(0, 0, 0, 0.9)); z-index: 3; pointer-events: none; }
        .movie-title-overlay { font-size: 0.95rem; color: #fff; margin: 0; font-weight: bold; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .poster-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.3s ease; z-index: 4; }
        .btn-view-detail { background: #ff4757; color: #fff; padding: 8px 16px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; transform: translateY(15px); transition: transform 0.3s ease; }
        .trending-card:hover .poster img, .update-item:hover .poster-sm img { transform: scale(1.1); }
        .trending-card:hover .poster-overlay, .update-item:hover .poster-overlay { opacity: 1; }
        .trending-card:hover .btn-view-detail, .update-item:hover .btn-view-detail { transform: translateY(0); }
        .rating-badge { position: absolute; top: 10px; right: 10px; background: rgba(241, 196, 15, 0.9); color: #000; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 800; z-index: 5; display: flex; align-items: center; gap: 3px; }
        
        .trending-section { width: 100%; overflow: hidden; position: relative; margin-bottom: 40px; }
        .trending-container { display: flex; gap: 20px; transition: transform 0.8s ease-in-out; will-change: transform; }
        .trending-card { flex: 0 0 227px; text-decoration: none; color: inherit; }
        .trending-card .poster { width: 227px; height: 307px; }
        /* Kích thước card trên Mobile (Sửa lỗi hình bị to quá khổ) */
@media (max-width: 768px) {
    .trending-card {
        flex: 0 0 145px !important; /* Thu nhỏ chiều rộng phim */
    }
    .trending-card .poster {
        height: 200px !important; /* Thu nhỏ chiều cao poster */
        aspect-ratio: 227 / 307;
    }
    /* Ẩn nút bấm tròn trên mobile để dùng vuốt tay cho chuyên nghiệp */
    .slider-btn-circle { display: none !important; }
}
       .updates-grid { 
    display: grid; 
    grid-template-columns: repeat(5, 1fr); /* PC: 5 cột đều */
    gap: 20px; 
    margin-bottom: 30px; 
}
        .update-item { width: 221px; text-decoration: none; color: inherit; }
        .update-item .poster-sm { width: 221px; height: 263px; }
        
        .section-title { border-left: 5px solid #ff4757; padding-left: 15px; margin: 40px 0 20px 0; text-transform: uppercase; font-size: 1.2rem; }
        .ep-badge { position: absolute; top: 10px; left: 10px; background: #ff4757; color: #fff; padding: 2px 8px; border-radius: 4px; font-size: 0.7rem; font-weight: bold; z-index: 5; }

        /* --- KHỐI ĐÃ HOÀN THÀNH & ĐANG CHIẾU (GIAO DIỆN TỐI) --- */
        .category-showcase { background-color: #1a1c29; border-radius: 12px; padding: 30px 0; margin-bottom: 40px; position: relative; }
        .showcase-row { display: flex; align-items: center; padding: 0 30px; margin-bottom: 30px; }
        .showcase-row:last-child { margin-bottom: 0; }
        
        .showcase-sidebar { width: 220px; flex-shrink: 0; padding-right: 20px; }
        .showcase-sidebar h2 { font-size: 1.8rem; line-height: 1.3; margin-bottom: 15px; font-weight: bold; }
        .title-gradient-1 { background: linear-gradient(to right, #d8b4e2, #a88be8); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .title-gradient-2 { background: linear-gradient(to right, #ffd194, #70e1f5); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .view-all { color: #d1d5db; text-decoration: none; font-size: 0.9rem; display: flex; align-items: center; gap: 5px; transition: color 0.3s; }
        .view-all:hover { color: #fff; }

        .showcase-slider-wrapper { flex-grow: 1; position: relative; overflow: hidden; }
        .showcase-slider { display: flex; gap: 15px; overflow-x: auto; scroll-behavior: smooth; scrollbar-width: none; padding-bottom: 10px;width: 100%; }
        .showcase-slider::-webkit-scrollbar { display: none; }
        
        .landscape-card { flex: 0 0 260px; text-decoration: none; color: inherit; display: flex; flex-direction: column; gap: 8px; }
        .landscape-poster { position: relative; width: 100%; height: 146px; border-radius: 8px; overflow: hidden; background: #000; }
        .landscape-poster img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s ease; }
        .landscape-card:hover .landscape-poster img { transform: scale(1.05); }
        .landscape-title { font-size: 0.95rem; font-weight: bold; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ep-badge-green { position: absolute; bottom: 8px; left: 8px; background-color: #00b894; color: #fff; padding: 3px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold; z-index: 2; }

        /* --- PHÂN TRANG (PAGINATION) --- */
        .pagination { display: flex; justify-content: center; align-items: center; gap: 10px; margin: 40px 0; }
        .page-link { padding: 10px 18px; background: rgba(255, 255, 255, 0.1); color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold; transition: all 0.3s ease; border: 1px solid rgba(255, 255, 255, 0.1); }
        .page-link:hover { background: #ff4757; color: #fff; border-color: #ff4757; }
        .page-link.active { background: #ff4757; border-color: #ff4757; box-shadow: 0 4px 15px rgba(255, 71, 87, 0.4); pointer-events: none; }
        .trending-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

/* --- PHONG CÁCH NÚT BẤM HÌNH TRÒN TRẮNG CHUNG --- */
.slider-btn-circle {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 45px;
    height: 45px;
    background-color: #ffffff !important; /* Trắng tinh */
    color: #000000 !important; /* Icon đen */
    border: none;
    border-radius: 50%;
    cursor: pointer;
    z-index: 100;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 15px rgba(0,0,0,0.5);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    opacity: 0; /* Mặc định ẩn */
    visibility: hidden;
}

/* Hiện nút khi có class 'show' */
.slider-btn-circle.show {
    opacity: 1 !important;
    visibility: visible !important;
}

.slider-btn-circle:hover {
    background-color: #ff4757 !important; /* Chuyển đỏ khi hover */
    color: #ffffff !important;
    transform: translateY(-50%) scale(1.1);
}

/* Căn chỉnh vị trí cho Trending/Top Rated (Nút nằm lòi ra ngoài) */
.trending-wrapper .prev { left: -22px; }
.trending-wrapper .next { right: -22px; }

/* Căn chỉnh cho Hoàn thành/Đang chiếu (Nút nằm bên trong khung) */
/* Đảm bảo nút trong showcase không đẩy khung */
.showcase-slider-wrapper .prev { left: 5px; }
.showcase-slider-wrapper .next { right: 5px; }

@media (max-width: 1024px) {
    .updates-grid { grid-template-columns: repeat(4, 1fr); }
}

@media (max-width: 768px) {
    .updates-grid { grid-template-columns: repeat(3, 1fr); gap: 12px; }
    .container { padding: 0 10px; }
}

@media (max-width: 480px) {
    .updates-grid { 
        grid-template-columns: repeat(2, 1fr) !important; /* Mobile: 2 phim/hàng */
        gap: 10px; 
    }
    .update-item, .update-item .poster-sm { width: 100% !important; height: auto !important; }
    .poster-sm { aspect-ratio: 221/263; } /* Giữ đúng tỉ lệ ảnh */
    .section-title { font-size: 1rem; margin: 25px 0 15px 0; }
}

/* 2. Hero Slider (Banner) trên Mobile */
@media (max-width: 768px) {
    .hero-slider-container { height: 350px; }
    .hero-title { font-size: 1.8rem !important; -webkit-line-clamp: 2; display: -webkit-box; -webkit-box-orient: vertical; overflow: hidden; }
    .hero-overlay { padding: 0 20px; background: linear-gradient(to top, rgba(15, 23, 42, 1) 30%, transparent 100%); }
    .hero-description, .hero-tags { display: none; } /* Ẩn bớt để thoáng màn hình */
    .hero-actions { margin-top: 10px; }
}

/* 3. Slider Thịnh Hành & Đánh giá cao */
@media (max-width: 768px) {
    .trending-card { flex: 0 0 150px; } /* Thu nhỏ card khi lướt tay */
    .trending-card .poster { width: 100%; height: 210px; }
}

/* 4. Khối Hoàn thành & Đang chiếu (Showcase) */
@media (max-width: 992px) {
    .showcase-row {
        padding: 0 10px;
        overflow: hidden; /* Chống tràn hàng loạt */
    }
    .showcase-slider-wrapper {
        width: 100%; /* Đảm bảo wrapper luôn bằng chiều rộng màn hình mobile */
    }
}

    </style>
    
</head>
<body>

    <?php include 'header.php'; ?>

    <main class="container">
        
        <?php if (!empty($hero_trending)): ?>
        <section class="hero-slider-container">
            <?php foreach ($hero_trending as $index => $movie): ?>
            <div class="hero-slide <?= $index === 0 ? 'active' : '' ?>" style="background-image: url('<?= $movie['anh_bia'] ?>');">
                <div class="hero-overlay">
                    <div class="hero-content">
                        <h1 class="hero-title"><?= htmlspecialchars($movie['ten_phim']) ?></h1>
                        <div class="hero-meta">
                            <span class="imdb-badge">Đánh giá <?= number_format($movie['danh_gia'] ?? 8.0, 1) ?></span>
                            <span class="quality-badge">FHD</span>
                        </div>
                        <div class="hero-tags">
                            <span class="tag">thịnh-hành</span>
                            <span class="tag">mãn-nhãn</span>
                        </div>
                        <p class="hero-description">
                            <?= htmlspecialchars($movie['mo_ta'] ?? 'Nội dung phim đang được cập nhật...') ?>
                        </p>
                        <div class="hero-actions">
                            <a href="xemphim.php?slug=<?= $movie['ten_khong_dau'] ?>" class="btn-play"><i class="fas fa-play"></i></a>
                            <button class="btn-favorite" onclick="window.location.href='chitiet.php?slug=<?= $movie['ten_khong_dau'] ?>'"><i class="fas fa-info-circle"></i> Xem Chi Tiết</button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>

<section class="trending">
    <h2 class="section-title"><i class="fas fa-fire"></i> ĐANG THỊNH HÀNH</h2>
    <div class="trending-wrapper">
        <button class="slider-btn-circle prev" onclick="moveSlider('trendingSliderCards', -1)">
            <i class="fas fa-chevron-left"></i>
        </button>
        
        <div class="trending-section">
            <div class="trending-container" id="trendingSliderCards">
                <?php foreach ($trending as $movie): ?>
                <a href="chitiet.php?slug=<?= $movie['ten_khong_dau'] ?>" class="trending-card">
                    <div class="poster">
                        <span class="rating-badge"><i class="fas fa-star"></i> <?= number_format($movie['danh_gia'], 1) ?></span>
                        <img src="<?= !empty($movie['anh_bia']) ? htmlspecialchars(trim($movie['anh_bia'])) : 'https://via.placeholder.com/300x450?text=No+Image' ?>" 
                        onerror="this.src='https://vimages.coccoc.com/vimage?ns=anime&url=https%3A%2F%2Fanimehay.icu%2Fupload%2Fposter%2F3397.png'" 
                        alt="<?= htmlspecialchars($movie['ten_phim']) ?>">
                        <div class="movie-meta-overlay">
                            <h3 class="movie-title-overlay"><?= htmlspecialchars($movie['ten_phim']) ?></h3>
                        </div>
                        <div class="poster-overlay"><span class="btn-view-detail">Xem chi tiết</span></div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <button class="slider-btn-circle next show" onclick="moveSlider('trendingSliderCards', 1)">
            <i class="fas fa-chevron-right"></i>
        </button>
    </div>
</section>

<section class="top-rated">
    <h2 class="section-title"><i class="fas fa-star" style="color: #f1c40f;"></i> ĐÁNH GIÁ CAO</h2>
    <div class="trending-wrapper">
        <button class="slider-btn-circle prev" onclick="moveSlider('topRatedSliderCards', -1)">
            <i class="fas fa-chevron-left"></i>
        </button>

        <div class="trending-section">
            <div class="trending-container" id="topRatedSliderCards">
                <?php foreach ($top_rated as $movie): ?>
                <a href="chitiet.php?slug=<?= $movie['ten_khong_dau'] ?>" class="trending-card">
                    <div class="poster">
                        <span class="rating-badge"><i class="fas fa-star"></i> <?= number_format($movie['danh_gia'], 1) ?></span>
                        <img src="<?= !empty($movie['anh_bia']) ? htmlspecialchars(trim($movie['anh_bia'])) : 'https://via.placeholder.com/300x450?text=No+Image' ?>" 
                            onerror="this.src='https://vimages.coccoc.com/vimage?ns=anime&url=https%3A%2F%2Fanimehay.icu%2Fupload%2Fposter%2F3397.png'" 
                            alt="<?= htmlspecialchars($movie['ten_phim']) ?>">
                        <div class="movie-meta-overlay">
                            <h3 class="movie-title-overlay"><?= htmlspecialchars($movie['ten_phim']) ?></h3>
                        </div>
                        <div class="poster-overlay"><span class="btn-view-detail">Xem chi tiết</span></div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <button class="slider-btn-circle next show" onclick="moveSlider('topRatedSliderCards', 1)">
            <i class="fas fa-chevron-right"></i>
        </button>
    </div>
</section>

        <section class="category-showcase">
            
            <div class="showcase-row">
                <div class="showcase-sidebar">
                    <h2 class="title-gradient-1">Phim Đã<br>Hoàn Thành</h2>
                    <a href="danh-sach.php?status=completed" class="view-all">Xem toàn bộ <i class="fas fa-chevron-right"></i></a>
                </div>
                
                <div class="showcase-slider-wrapper">
                    <button class="slider-btn-circle prev" onclick="scrollSlider('slider-hoan-thanh', -300)"><i class="fas fa-chevron-left"></i></button>
                    <div class="showcase-slider" id="slider-hoan-thanh">
                        <?php foreach ($phim_hoan_thanh as $movie): ?>
                        <a href="chitiet.php?slug=<?= $movie['ten_khong_dau'] ?>" class="landscape-card">
                            <div class="landscape-poster">
                                <img src="<?= $movie['anh_bia'] ?>" alt="<?= htmlspecialchars($movie['ten_phim']) ?>">
                                <span class="ep-badge-green">Trọn bộ</span>
                            </div>
                            <h3 class="landscape-title"><?= htmlspecialchars($movie['ten_phim']) ?></h3>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <button class="slider-btn-circle next" onclick="scrollSlider('slider-hoan-thanh', 300)"><i class="fas fa-chevron-right"></i></button>
                </div>
            </div>

            <div class="showcase-row" style="margin-top: 40px;">
                <div class="showcase-sidebar">
                    <h2 class="title-gradient-2">Phim Đang<br>Chiếu</h2>
                    <a href="danh-sach.php?status=ongoing" class="view-all">Xem toàn bộ <i class="fas fa-chevron-right"></i></a>
                </div>
                
                <div class="showcase-slider-wrapper">
                    <button class="slider-btn-circle prev" onclick="scrollSlider('slider-dang-chieu', -300)"><i class="fas fa-chevron-left"></i></button>
                    <div class="showcase-slider" id="slider-dang-chieu">
                        <?php foreach ($phim_dang_chieu as $movie): ?>
                        <a href="chitiet.php?slug=<?= $movie['ten_khong_dau'] ?>" class="landscape-card">
                            <div class="landscape-poster">
                                <img src="<?= !empty($movie['anh_bia']) ? htmlspecialchars(trim($movie['anh_bia'])) : 'https://via.placeholder.com/300x450?text=No+Image' ?>" 
                                    onerror="this.src='https://vimages.coccoc.com/vimage?ns=anime&url=https%3A%2F%2Fanimehay.icu%2Fupload%2Fposter%2F3397.png'" 
                                    alt="<?= htmlspecialchars($movie['ten_phim']) ?>">
                                <span class="ep-badge-green">Tập mới</span>
                            </div>
                            <h3 class="landscape-title"><?= htmlspecialchars($movie['ten_phim']) ?></h3>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <button class="slider-btn-circle next" onclick="scrollSlider('slider-dang-chieu', 300)"><i class="fas fa-chevron-right"></i></button>
                </div>
            </div>
        </section>

<section class="new-updates" id="danh-sach-moi">
            <h2 class="section-title"><i class="fas fa-clock"></i> MỚI CẬP NHẬT</h2>
            
            <div class="updates-grid">
                <?php foreach ($new_updates as $movie): ?>
                <a href="chitiet.php?slug=<?= $movie['ten_khong_dau'] ?>" class="update-item">
                    <div class="poster-sm">
                        <span class="rating-badge"><i class="fas fa-star"></i> <?= number_format($movie['danh_gia'], 1) ?></span>
                        <img src="<?= !empty($movie['anh_bia']) ? htmlspecialchars(trim($movie['anh_bia'])) : 'https://via.placeholder.com/300x450?text=No+Image' ?>" 
                            onerror="this.src='https://vimages.coccoc.com/vimage?ns=anime&url=https%3A%2F%2Fanimehay.icu%2Fupload%2Fposter%2F3397.png'" 
                            alt="<?= htmlspecialchars($movie['ten_phim']) ?>">
                        <div class="movie-meta-overlay">
                            <h3 class="movie-title-overlay"><?= htmlspecialchars($movie['ten_phim']) ?></h3>
                        </div>
                        <div class="poster-overlay"><span class="btn-view-detail">Xem chi tiết</span></div>
                        <span class="ep-badge">Tập mới</span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>#danh-sach-moi" class="page-link"><i class="fas fa-chevron-left"></i> Trước</a>
                <?php endif; ?>
                
                <?php 
                    $start_page = max(1, $page - 1);
                    $end_page = min($total_pages, $page + 1);
                    
                    if ($start_page > 1) echo '<a href="?page=1#danh-sach-moi" class="page-link">1</a>...';
                    for ($i = $start_page; $i <= $end_page; $i++): 
                ?>
                    <a href="?page=<?= $i ?>#danh-sach-moi" class="page-link <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
                <?php if ($end_page < $total_pages) echo '...<a href="?page='.$total_pages.'#danh-sach-moi" class="page-link">'.$total_pages.'</a>'; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?= $page + 1 ?>#danh-sach-moi" class="page-link">Sau <i class="fas fa-chevron-right"></i></a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </section>
    </main>
    <!-- footer -->
    <?php include 'footer.php'; ?>
    <button id="backToTop" class="back-to-top">
        <i class="fas fa-arrow-up"></i>
        <span>ĐẦU TRANG</span>
    </button>
<script>
// --- 1. QUẢN LÝ SLIDER BANNER (HERO SLIDER) ---
let heroIndex = 0;
const heroSlides = document.querySelectorAll('.hero-slide');

function autoNextHero() {
    if (heroSlides.length <= 1) return;
    heroSlides[heroIndex].classList.remove('active');
    heroIndex = (heroIndex + 1) % heroSlides.length;
    heroSlides[heroIndex].classList.add('active');
}

// --- 2. QUẢN LÝ SLIDER TRƯỢT (Trending & Top Rated) ---
const sliderIndexes = {
    'trendingSliderCards': 0,
    'topRatedSliderCards': 0
};

function moveSlider(sliderId, direction) {
    const slider = document.getElementById(sliderId);
    if (!slider) return;
    const cards = slider.querySelectorAll('.trending-card');
    if (cards.length === 0) return;

    const cardWidth = cards[0].offsetWidth;
    const gap = 20; 
    const currentStep = cardWidth + gap; 
    const visibleCount = Math.floor(slider.parentElement.offsetWidth / currentStep) || 1;
    const maxIndex = Math.max(0, cards.length - visibleCount);

    sliderIndexes[sliderId] += direction;

    if (sliderIndexes[sliderId] > maxIndex) {
        sliderIndexes[sliderId] = 0; // Quay về đầu
    } else if (sliderIndexes[sliderId] < 0) {
        sliderIndexes[sliderId] = maxIndex;
    }

    slider.style.transform = `translateX(-${sliderIndexes[sliderId] * currentStep}px)`;
    updateTransformBtns(sliderId, maxIndex);
}

function updateTransformBtns(sliderId, maxIndex) {
    const wrapper = document.getElementById(sliderId).closest('.trending-wrapper');
    if(!wrapper) return;
    const prev = wrapper.querySelector('.prev');
    const next = wrapper.querySelector('.next');
    if(prev) sliderIndexes[sliderId] > 0 ? prev.classList.add('show') : prev.classList.remove('show');
    if(next) sliderIndexes[sliderId] < maxIndex ? next.classList.add('show') : next.classList.remove('show');
}

// --- 3. QUẢN LÝ SLIDER CUỐN (Phim Hoàn Thành / Đang Chiếu) ---
function autoScrollShowcase(id) {
    const el = document.getElementById(id);
    if (!el) return;
    const step = 300;
    // Nếu cuộn đến cuối thì quay về đầu
    if (el.scrollLeft + el.clientWidth >= el.scrollWidth - 10) {
        el.scrollTo({ left: 0, behavior: 'smooth' });
    } else {
        el.scrollBy({ left: step, behavior: 'smooth' });
    }
}

// --- KÍCH HOẠT TẤT CẢ TỰ ĐỘNG ---
document.addEventListener("DOMContentLoaded", function() {
    // A. Chạy Banner lớn (5 giây)
    setInterval(autoNextHero, 5000);

    // B. Chạy Phim Thịnh hành & Đánh giá cao (4 giây)
    let trendingInterval = setInterval(() => moveSlider('trendingSliderCards', 1), 4000);
    let topRatedInterval = setInterval(() => moveSlider('topRatedSliderCards', 1), 4500);

    // C. Chạy Phim Hoàn thành & Đang chiếu (6 giây)
    let completedInterval = setInterval(() => autoScrollShowcase('slider-hoan-thanh'), 6000);
    let ongoingInterval = setInterval(() => autoScrollShowcase('slider-dang-chieu'), 6500);

    // D. Tạm dừng khi người dùng di chuột vào để chọn phim
    const setupPause = (elementSelector, intervalVar, restartFunc) => {
        const el = document.querySelector(elementSelector);
        if(!el) return;
        el.onmouseenter = () => clearInterval(intervalVar);
        // Lưu ý: Restart cần logic phức tạp hơn chút nhưng ở đây mình ưu tiên sự đơn giản
    };

    // (Tuỳ chọn) Kích hoạt vuốt tay cho mobile
    addTouchEvents('trendingSliderCards');
    addTouchEvents('topRatedSliderCards');
});

function addTouchEvents(sliderId) {
    const slider = document.getElementById(sliderId);
    if(!slider) return;
    let startX, moveX;
    slider.addEventListener('touchstart', e => startX = e.touches[0].clientX);
    slider.addEventListener('touchmove', e => moveX = e.touches[0].clientX);
    slider.addEventListener('touchend', () => {
        if (!startX || !moveX) return;
        const diff = startX - moveX;
        if (Math.abs(diff) > 50) moveSlider(sliderId, diff > 0 ? 1 : -1);
        startX = null; moveX = null;
    });
}
</script>
</body>
</html>
