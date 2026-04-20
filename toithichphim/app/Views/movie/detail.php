<?php if (false) {
// 1. KHỞI TẠO SESSION & KẾT NỐI
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'db.php'; 

// 2. LẤY SLUG TỪ URL
$slug = $_GET['slug'] ?? '';
if (empty($slug)) {
    header("Location: index.php");
    exit();
}

try {
    // 3. TRUY VẤN DỮ LIỆU PHIM CHI TIẾT
    $sql = "SELECT p.*, 
            GROUP_CONCAT(tl.theloai_name SEPARATOR ', ') as danh_sach_the_loai 
            FROM phim p
            LEFT JOIN phim_theloai pt ON p.id = pt.phim_id
            LEFT JOIN theloai tl ON pt.theloai_id = tl.id
            WHERE p.ten_khong_dau = ?
            GROUP BY p.id";
            
    $stmt = $conn->prepare($sql);
    $stmt->execute([$slug]);
    $phim = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$phim) {
        // Giao diện 404 đơn giản nếu không tìm thấy phim
        echo "<div style='text-align:center; padding:50px; color:white;'><h1>404</h1><p>Không tìm thấy phim này!</p><a href='index.php' style='color:#f39c12'>Quay lại trang chủ</a></div>";
        exit(); 
    }

    // 4. KIỂM TRA TRẠNG THÁI YÊU THÍCH (Của user đang đăng nhập)
    $is_favorited = false;
    if (isset($_SESSION['user'])) {
        $check_fav = $conn->prepare("SELECT id FROM yeu_thich WHERE user_id = ? AND phim_id = ?");
        $check_fav->execute([$_SESSION['user']['id'], $phim['id']]);
        $is_favorited = $check_fav->fetch() ? true : false;
    }

    // 5. XỬ LÝ HIỂN THỊ TRẠNG THÁI TẬP PHIM
    $tongTap = (isset($phim['tong_so_tap']) && (int)$phim['tong_so_tap'] > 0) ? (int)$phim['tong_so_tap'] : 0;
    $tapMoi = (isset($phim['so_tap_moi_nhat'])) ? (int)$phim['so_tap_moi_nhat'] : 0;

    if ($tongTap === 0) {
        $statusText = "Sắp chiếu";
        $statusClass = "bg-coming"; 
    } elseif ($tapMoi >= $tongTap && $tongTap > 0) {
        $statusText = "Full $tongTap/$tongTap Tập";
        $statusClass = "bg-completed"; // Màu xanh lá
    } else {
        $statusText = "Tập $tapMoi / $tongTap";
        $statusClass = "bg-ongoing"; // Màu xanh dương
    }

    // 6. TRUY VẤN PHIM GỢI Ý (LOGIC PYTHON)
    $sql_goiy = "SELECT p.*, gy.score 
                 FROM phim_goi_y gy
                 JOIN phim p ON gy.similar_movie_id = p.id
                 WHERE gy.movie_id = ?
                 ORDER BY gy.score DESC
                 LIMIT 10";
    $stmt_goiy = $conn->prepare($sql_goiy);
    $stmt_goiy->execute([$phim['id']]);
    $phim_goi_y = $stmt_goiy->fetchAll(PDO::FETCH_ASSOC);

    // Hàm check dữ liệu hiển thị an toàn
    function checkData($data) {
        return (!empty($data) && $data !== '0') ? htmlspecialchars($data) : 'Đang cập nhật';
    }

} catch (PDOException $e) {
    die("Lỗi hệ thống: " . $e->getMessage());
}
} 

function checkData($data) {
    return (!empty($data) && $data !== '0') ? htmlspecialchars($data) : 'Đang cập nhật';
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= checkData($phim['ten_phim']) ?> - Xem Phim Online</title>
    <link rel="stylesheet" href="index.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        /* CSS RIÊNG CHO TRANG CHI TIẾT */
        body { background-color: #0f0f0f; color: #ddd; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        
        .detail-wrapper { background-color: #181818; padding: 30px; border-radius: 12px; margin: 30px auto; box-shadow: 0 4px 15px rgba(0,0,0,0.5); max-width: 1100px; display: flex; flex-direction: column; gap: 30px; }
        .detail-top { display: flex; gap: 30px; }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .detail-top { flex-direction: column; align-items: center; }
            .detail-poster { width: 100%; max-width: 300px; }
            .detail-actions { flex-direction: column; width: 100%; }
            .btn-watch-now, .btn-trailer-popup, .btn-favorite { width: 100%; justify-content: center; }
        }

        .detail-poster { flex: 0 0 260px; }
        .detail-poster img { width: 100%; border-radius: 8px; border: 1px solid #333; aspect-ratio: 2/3; object-fit: cover; box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
        
        .detail-info { flex: 1; display: flex; flex-direction: column; gap: 10px; }
        .info-row { display: flex; border-bottom: 1px solid #2a2a2a; padding: 12px 0; align-items: center; }
        .label { width: 130px; font-weight: bold; color: #888; font-size: 14px; flex-shrink: 0; }
        .value { color: #fff; font-size: 15px; flex: 1; line-height: 1.4; }
        
        .movie-title-main { font-size: 28px; color: #f39c12; font-weight: bold; text-transform: uppercase; margin: 0; letter-spacing: 0.5px; }
        .movie-title-sub { font-size: 16px; color: #bdc3c7; font-style: italic; margin-top: 5px; }

        /* BADGES */
        .badge-stt { padding: 4px 10px; border-radius: 4px; font-weight: bold; font-size: 12px; text-transform: uppercase; }
        .bg-coming { background: #f1c40f; color: #000; }
        .bg-ongoing { background: #3498db; color: #fff; }
        .bg-completed { background: #2ecc71; color: #fff; }

        /* ACTION BUTTONS */
        .detail-actions { margin-top: 25px; display: flex; gap: 15px; flex-wrap: wrap; }
        
        .btn-watch-now { 
            background: linear-gradient(135deg, #e74c3c, #c0392b); color: white; 
            padding: 12px 35px; border-radius: 6px; font-weight: bold; font-size: 16px;
            text-decoration: none; display: flex; align-items: center; gap: 10px; 
            transition: 0.3s; box-shadow: 0 4px 10px rgba(231, 76, 60, 0.3);
        }
        .btn-watch-now:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(231, 76, 60, 0.4); }

        .btn-trailer-popup { 
            background: #2c3e50; color: #fff; padding: 12px 25px; border: 1px solid #34495e; 
            border-radius: 6px; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: 0.3s; 
        }
        .btn-trailer-popup:hover { background: #34495e; }

        .btn-favorite { 
            margin-left: auto; background: #222; color: #ccc; 
            padding: 10px 20px; border: 1px solid #444; border-radius: 6px; 
            cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px; transition: 0.3s; 
        }
        .btn-favorite:hover { border-color: #e74c3c; color: #e74c3c; }
        .btn-favorite.active { background: #e74c3c; color: #fff; border-color: #e74c3c; }

        /* RATING */
        .btn-rate-trigger { 
            background: transparent; border: 1px solid #f39c12; color: #f39c12; 
            padding: 3px 10px; border-radius: 4px; cursor: pointer; font-size: 11px; 
            margin-left: 15px; transition: 0.2s; 
        }
        .btn-rate-trigger:hover { background: #f39c12; color: #000; }

        /* MODALS */
        .custom-modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); z-index: 9999; justify-content: center; align-items: center; backdrop-filter: blur(5px); }
        .modal-box { background: #1f1f1f; padding: 30px; border-radius: 12px; width: 90%; max-width: 450px; text-align: center; border: 1px solid #333; position: relative; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .close-x { position: absolute; top: 10px; right: 15px; color: #888; font-size: 28px; cursor: pointer; transition: 0.2s; }
        .close-x:hover { color: #fff; }
        
        .star-selection { display: flex; justify-content: center; gap: 5px; margin: 20px 0; flex-direction: row-reverse; }
        .star-selection i { font-size: 28px; color: #444; cursor: pointer; transition: 0.2s; }
        .star-selection i:hover, .star-selection i:hover ~ i, .star-selection i.active { color: #f1c40f; }

        .trailer-content { width: 90%; max-width: 850px; aspect-ratio: 16/9; padding: 0; background: #000; overflow: hidden; border: none; }
        .trailer-content iframe { width: 100%; height: 100%; border: none; }
        @media (max-width: 480px) {
    .movie-grid { 
        grid-template-columns: repeat(2, 1fr) !important; 
        gap: 10px !important; 
    }
    .movie-card-item img {
        height: auto !important;
        aspect-ratio: 221/263;
    }
}
    </style>
</head>
<body>

    <?php include 'header.php'; ?>

    <main class="container">
        <div class="detail-wrapper">
            <div class="detail-top">
                <div class="detail-poster">
                    <img src="<?= !empty($phim['anh_bia']) ? htmlspecialchars(trim($phim['anh_bia'])) : 'https://via.placeholder.com/300x450?text=No+Image' ?>" 
         onerror="this.src='https://vimages.coccoc.com/vimage?ns=anime&url=https%3A%2F%2Fanimehay.icu%2Fupload%2Fposter%2F3397.png'" 
         alt="Poster">
                </div>

                <div class="detail-info">
                    <div style="border-bottom: 1px solid #333; padding-bottom: 15px; margin-bottom: 10px;">
                        <h1 class="movie-title-main"><?= checkData($phim['ten_phim']) ?></h1>
                        <div class="movie-title-sub"><?= checkData($phim['ten_khac']) ?> (<?= $phim['nam_phat_hanh'] ?>)</div>
                    </div>

                    <div class="info-row">
                        <span class="label"><i class="fas fa-layer-group"></i> Thể Loại</span>
                        <div class="value"><?= checkData($phim['danh_sach_the_loai']) ?></div>
                    </div>

                    <div class="info-row">
                        <span class="label"><i class="fas fa-clock"></i> Trạng thái</span>
                        <div class="value">
                            <span class="badge-stt <?= $statusClass ?>"><?= $statusText ?></span>
                        </div>
                    </div>
                    
                    <div class="info-row">
                        <span class="label"><i class="fas fa-eye"></i> Lượt xem</span>
                        <div class="value"><?= number_format($phim['luot_xem']) ?> views</div>
                    </div>

                    <div class="info-row" style="border-bottom: none;">
                        <span class="label"><i class="fas fa-star"></i> Đánh Giá</span>
                        <div class="value" style="display: flex; align-items: center;">
                            <b style="color: #f1c40f; font-size: 18px; margin-right: 5px;" id="scoreDisplay">
                                <?= ($phim['danh_gia'] > 0) ? number_format($phim['danh_gia'], 1) : '0' ?>
                            </b> 
                            <span style="color: #666; font-size: 14px;">/ 10</span>
                            <span style="color: #888; margin-left: 10px; font-size: 13px;" id="countDisplay">(<?= number_format($phim['luot_danhgia'] ?? 0) ?> lượt)</span>
                            <button class="btn-rate-trigger" onclick="toggleRateModal(true)"><i class="fas fa-pen"></i> Đánh giá</button>
                        </div>
                    </div>

                    <div class="detail-actions">
                        <a href="xemphim.php?slug=<?= $phim['ten_khong_dau'] ?>" class="btn-watch-now">
                            <i class="fas fa-play"></i> XEM PHIM NGAY
                        </a>
                        
                        <?php if(!empty($phim['link_phim'])): ?>
                            <?php // Sửa lỗi hiển thị/click nút Trailer: không chèn trực tiếp URL vào onclick để tránh vỡ HTML khi dữ liệu chứa dấu nháy. ?>
                            <button
                                class="btn-trailer-popup"
                                data-trailer-url="<?= htmlspecialchars($phim['link_phim'], ENT_QUOTES, 'UTF-8') ?>"
                                onclick="toggleTrailerModal(true, this.getAttribute('data-trailer-url'))"
                            >
                                <i class="fas fa-film"></i> Trailer
                            </button>
                        <?php endif; ?>

                        <button class="btn-favorite <?= $is_favorited ? 'active' : '' ?>" id="btnFav" onclick="toggleFavorite(<?= $phim['id'] ?>)">
                            <i class="<?= $is_favorited ? 'fas' : 'far' ?> fa-heart"></i> 
                            <span id="favText"><?= $is_favorited ? 'ĐÃ THÍCH' : 'YÊU THÍCH' ?></span>
                        </button>
                    </div>
                </div>
            </div>

            <div>
                <h2 style="font-size: 18px; color: #f39c12; border-left: 4px solid #f39c12; padding-left: 10px; text-transform: uppercase;">Nội dung phim</h2>
                <div style="line-height: 1.8; color: #ccc; margin-top: 15px; text-align: justify; background: #1f1f1f; padding: 25px; border-radius: 8px; font-size: 15px;">
                    <?= !empty($phim['mo_ta']) ? nl2br(htmlspecialchars($phim['mo_ta'])) : 'Nội dung phim đang được cập nhật...' ?>
                </div>
            </div>

            <?php if(count($phim_goi_y) > 0): ?>
            <div style="margin-top: 20px;">
                <h2 style="font-size: 20px; color: #fff; margin-bottom: 20px; border-left: 4px solid #e74c3c; padding-left: 10px; text-transform: uppercase;">
                    Có thể bạn sẽ thích
                </h2>
                
                <div class="movie-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 20px;">
                    <?php foreach($phim_goi_y as $gy): ?>
                        <a href="chitiet.php?slug=<?= $gy['ten_khong_dau'] ?>" class="movie-card-item" style="display: block; text-decoration: none; color: #fff; background: #1a1a1a; border-radius: 8px; overflow: hidden; transition: 0.3s; box-shadow: 0 4px 6px rgba(0,0,0,0.3);">
                            <div style="position: relative; padding-top: 140%;">
                                <img src="<?= !empty($gy['anh_bia']) ? htmlspecialchars(trim($gy['anh_bia'])) : 'https://via.placeholder.com/300x450?text=No+Image' ?>" 
                                 onerror="this.src='https://vimages.coccoc.com/vimage?ns=anime&url=https%3A%2F%2Fanimehay.icu%2Fupload%2Fposter%2F3397.png'" 
                                 style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover;" 
                                 alt="<?= htmlspecialchars($gy['ten_phim']) ?>">
                            </div>
                            <div style="padding: 10px;">
                                <h3 style="font-size: 14px; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-weight: bold;"><?= $gy['ten_phim'] ?></h3>
                                <div style="color: #888; font-size: 12px; margin-top: 5px; display: flex; justify-content: space-between;">
                                    <span><?= $gy['nam_phat_hanh'] ?></span>
                                    <span><i class="fas fa-star" style="color: #f1c40f; font-size: 11px;"></i> <?= number_format($gy['danh_gia'], 1) ?></span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            </div>
</div>
<?php else: ?>
    <div style="margin-top: 40px; color: #666; text-align: center;">
        <i>Chưa có phim tương đồng (Hãy chạy file recommender.py để cập nhật)</i>
    </div>
<?php endif; ?>
            
        </div> </main>

    <div id="rateModal" class="custom-modal">
        <div class="modal-box">
            <span class="close-x" onclick="toggleRateModal(false)">&times;</span>
            <h3 style="color: #f39c12; margin-bottom: 5px;">Đánh giá phim</h3>
            <p style="font-size: 14px; color: #888; margin-top: 0;"><?= checkData($phim['ten_phim']) ?></p>
            
            <div class="star-selection" id="starPicker">
                <?php for($i=10; $i>=1; $i--): ?>
                    <i class="fas fa-star" onclick="setStar(<?= $i ?>)" data-v="<?= $i ?>"></i>
                <?php endfor; ?>
            </div>
            
            <div id="starHint" style="color: #fff; font-weight: bold; margin-bottom: 20px; font-size: 18px;">0/10</div>
            <button onclick="saveRating()" style="background: #f39c12; border: none; padding: 12px 40px; border-radius: 6px; font-weight: bold; cursor: pointer; color: #000; width: 100%;">GỬI ĐÁNH GIÁ</button>
        </div>
    </div>

    <div id="trailerModal" class="custom-modal">
        <div class="modal-box trailer-content">
            <span class="close-x" style="top: 10px; right: 10px; z-index: 10;" onclick="toggleTrailerModal(false)">&times;</span>
            <iframe id="trailerIframe" src="" allowfullscreen></iframe>
        </div>
    </div>

    <script>
    // 1. LOGIC ĐÁNH GIÁ (RATING)
    let currentVote = 0;
    function toggleRateModal(show) { 
        document.getElementById('rateModal').style.display = show ? 'flex' : 'none'; 
        if(!show) currentVote = 0; 
    }
    
    function setStar(val) {
        currentVote = val;
        document.getElementById('starHint').innerText = val + "/10 Điểm";
        document.querySelectorAll('#starPicker i').forEach(star => {
            if (parseInt(star.getAttribute('data-v')) <= val) {
                star.style.color = '#f1c40f';
            } else {
                star.style.color = '#444';
            }
        });
    }

    function saveRating() {
        if(currentVote === 0) return alert("Vui lòng chọn số sao bạn muốn đánh giá!");
        
        const formData = new FormData();
        formData.append('phim_id', <?= $phim['id'] ?>);
        formData.append('diem', currentVote);

        fetch('application/api_rate_movie.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if(res.status === 'success') {
                alert("Đánh giá thành công!");
                document.getElementById('scoreDisplay').innerText = res.new_rating;
                document.getElementById('countDisplay').innerText = `(${res.new_count} lượt)`;
                toggleRateModal(false);
            } else {
                alert(res.message);
                if(res.message.toLowerCase().includes('đăng nhập') && typeof openLoginModal === 'function') {
                    toggleRateModal(false);
                    openLoginModal();
                }
            }
        })
        .catch(err => {
            console.error(err);
            alert("Lỗi kết nối đến Server!");
        });
    }

    // 2. LOGIC TRAILER
    function toggleTrailerModal(show, url = '') {
        const modal = document.getElementById('trailerModal');
        const iframe = document.getElementById('trailerIframe');
        if(show) {
            let embed = url;
            if (url.includes('watch?v=')) {
                embed = url.replace('watch?v=', 'embed/');
            } else if (url.includes('youtu.be/')) {
                embed = url.replace('youtu.be/', 'embed/');
            }
            if (!embed.includes('?')) embed += "?autoplay=1"; else embed += "&autoplay=1";
            
            iframe.src = embed;
            modal.style.display = 'flex';
        } else {
            iframe.src = ""; 
            modal.style.display = 'none';
        }
    }

    // 3. LOGIC YÊU THÍCH (FAVORITE)
    function toggleFavorite(phimId) {
        const btn = document.getElementById('btnFav');
        const originalText = btn.innerHTML;
        
        btn.style.opacity = '0.7';

        const formData = new FormData();
        formData.append('phim_id', phimId);

        fetch('application/api_toggle_favorite.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            btn.style.opacity = '1';
            if (res.status === 'success') {
                const icon = btn.querySelector('i');
                const text = document.getElementById('favText');
                
                if (res.action === 'added') {
                    btn.classList.add('active'); 
                    icon.classList.remove('far'); icon.classList.add('fas'); 
                    text.innerText = 'ĐÃ THÍCH';
                } else {
                    btn.classList.remove('active'); 
                    icon.classList.remove('fas'); icon.classList.add('far'); 
                    text.innerText = 'YÊU THÍCH';
                }
            } else {
                alert(res.message);
                if(res.message.toLowerCase().includes('đăng nhập') && typeof openLoginModal === 'function') {
                    openLoginModal();
                }
            }
        })
        .catch(() => {
            btn.style.opacity = '1';
            alert("Lỗi kết nối!");
        });
    }

    // Đóng modal khi click ra ngoài vùng trắng
    window.onclick = function(e) {
        if (e.target.classList.contains('custom-modal')) {
            document.getElementById('rateModal').style.display = 'none';
            toggleTrailerModal(false);
        }
    }
    </script>
</body>
</html>
