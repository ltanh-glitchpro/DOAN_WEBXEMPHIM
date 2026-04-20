<?php
// Giữ nguyên toàn bộ logic PHP của bạn ở đầu file
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$dbPath = __DIR__ . '/../../../db.php';
if (file_exists($dbPath)) {
    require_once $dbPath;
}
if (!isset($conn)) {
    require_once __DIR__ . '/../../../core/Database.php';
    $conn = Database::connection();
}

$configPath = __DIR__ . '/../../../login_google/google-config.php';
if (file_exists($configPath)) { require_once $configPath; }

$speechConfig = [];
$speechConfigPath = __DIR__ . '/../../../config/speech.php';
if (file_exists($speechConfigPath)) {
    $speechConfig = require $speechConfigPath;
}

if (!function_exists('getAvatarUrl')) {
    function getAvatarUrl($url, $name) {
        if (!empty($url)) { return $url; }
        return "https://ui-avatars.com/api/?name=" . urlencode($name) . "&background=ff5e95&color=fff&size=128";
    }
}

$current_page = basename($_SERVER['PHP_SELF']);
if (!function_exists('is_active')) {
    function is_active($page, $param_key = '', $param_val = '') {
        global $current_page;
        if ($current_page !== $page) return '';
        if ($param_key === '') return 'active';
        return (isset($_GET[$param_key]) && $_GET[$param_key] == $param_val) ? 'active' : '';
    }
}

try {
    if (isset($conn)) {
        $list_theloai = $conn->query("SELECT * FROM theloai ORDER BY theloai_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    } else { $list_theloai = []; }
} catch (PDOException $e) { $list_theloai = []; }

$is_logged_in = isset($_SESSION['user']);
$user_data = $is_logged_in ? $_SESSION['user'] : null;
$user_name = 'Thành viên';
$user_avatar = '';
$user_role = 1;
$authError = $_SESSION['auth_error'] ?? null;
$authSuccess = $_SESSION['auth_success'] ?? null;
$authOld = $_SESSION['auth_old'] ?? [];
$shouldOpenAuthModal = !empty($_SESSION['auth_modal_open']);

unset($_SESSION['auth_error'], $_SESSION['auth_success'], $_SESSION['auth_old'], $_SESSION['auth_modal_open']);

if ($is_logged_in) {
    $user_name = !empty($user_data['biet_danh']) ? $user_data['biet_danh'] : ($user_data['full_name'] ?? 'Thành viên');
    $user_avatar = getAvatarUrl($user_data['avatar_url'] ?? ($user_data['avatar'] ?? ''), $user_name);
    $user_role = (int)($user_data['role'] ?? 1); 
}
?>

<style>
    /* --- Nút mở Sidebar (ẩn trên PC) --- */
    .mobile-menu-toggle {
        display: none;
        background: none;
        border: none;
        color: #fff;
        font-size: 22px;
        cursor: pointer;
        margin-right: 15px;
    }

    /* --- SIDEBAR STYLE --- */
    .sidebar-mobile {
        position: fixed;
        top: 0; left: -280px; width: 260px; height: 100%;
        background: #1a1a1a;
        z-index: 9999;
        transition: 0.3s ease;
        overflow-y: auto;
        border-right: 1px solid #333;
    }
    .sidebar-mobile.active { left: 0; }
    
    .sidebar-overlay {
        position: fixed;
        top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0,0,0,0.7);
        z-index: 9998;
        display: none;
    }
    .sidebar-overlay.active { display: block; }

    .sidebar-content { padding: 20px 0; }
    .sidebar-nav-list { list-style: none; padding: 0; margin: 0; }
    .sidebar-nav-list li a {
        display: flex; align-items: center;
        padding: 12px 25px; color: #bbb;
        text-decoration: none; font-size: 15px;
        border-bottom: 1px solid #222;
    }
    .sidebar-nav-list li a i { width: 30px; font-size: 18px; color: #888; }
    .sidebar-nav-list li a:hover, .sidebar-nav-list li a.active {
        background: #222; color: #ff5e95;
    }

    /* --- RESPONSIVE LOGIC --- */
    @media (max-width: 992px) {
        .main-nav { display: none; } /* Ẩn menu ngang trên mobile */
        .mobile-menu-toggle { display: block; } /* Hiện nút 3 gạch */
        
        .flex-header { justify-content: flex-start; }
        .search-box { flex: 1; margin: 0 10px; }
        .logo img { position: static !important; width: 80px !important; height: auto !important; }
        .header-icons { margin-left: auto; }
        .btn-icon-head { padding: 8px !important; font-size: 16px !important; }
    }
    /* Overlay tìm kiếm toàn màn hình chỉ dành cho Mobile */
.search-overlay-mobile {
    position: fixed;
    top: 0; left: 0; width: 100%; height: 100%;
    background: #0f0f0f;
    z-index: 10000;
    display: none; /* Mặc định ẩn */
    flex-direction: column;
}

.search-overlay-mobile.active { display: flex; }

.search-mobile-header {
    display: flex; align-items: center; padding: 10px;
    background: #1a1a1a; border-bottom: 1px solid #333;
}

.search-mobile-input {
    flex: 1; background: #222; border: 1px solid #444;
    padding: 10px 15px; border-radius: 20px; color: #fff; outline: none;
}

.close-search-mobile {
    color: #fff; font-size: 20px; margin-right: 15px; cursor: pointer;
}

.search-mobile-results {
    flex: 1; overflow-y: auto; padding: 15px;
}

/* Style cho item gợi ý trong mobile search */
.search-suggest-item-mobile {
    display: flex; gap: 15px; padding: 10px 0; border-bottom: 1px solid #222;
    text-decoration: none; color: #fff;
}
.search-suggest-item-mobile img { width: 50px; height: 70px; object-fit: cover; border-radius: 4px; }
/* --- CSS CHO KHUNG GỢI Ý TÌM KIẾM PC --- */
.search-box { position: relative; } /* Để khung gợi ý căn theo ô input */

.search-box form {
    position: relative;
    margin: 0;
}

.search-box input {
    display: block;
    padding-right: 64px !important;
}

.search-box form > .fa-search {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    z-index: 3;
}

.search-suggestions {
    position: absolute;
    top: 105%;
    left: 0;
    width: 100%;
    background: #1a1a1a;
    border: 1px solid #333;
    border-radius: 8px;
    z-index: 1000;
    display: none; /* Mặc định ẩn, JS sẽ cho hiện */
    box-shadow: 0 10px 25px rgba(0,0,0,0.5);
    overflow: hidden;
}

.suggestion-item {
    display: flex;
    align-items: center;
    padding: 10px 15px;
    text-decoration: none;
    color: #fff;
    border-bottom: 1px solid #222;
    transition: 0.2s;
}

.suggestion-item:hover {
    background: #222;
}

.suggestion-item img {
    width: 40px;
    height: 55px;
    object-fit: cover;
    border-radius: 4px;
    margin-right: 12px;
}

.suggestion-info h4 {
    margin: 0;
    font-size: 14px;
    color: #fff;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.suggestion-info span {
    font-size: 11px;
    color: #888;
}

.voice-search-trigger {
    border: none;
    background: transparent;
    color: #8f96a3;
    cursor: pointer;
    font-size: 16px;
    padding: 8px 10px;
    transition: color 0.2s ease, transform 0.2s ease;
}

.search-box .voice-search-trigger {
    position: absolute;
    top: 50%;
    right: 12px;
    transform: translateY(-50%);
    z-index: 3;
    width: 28px;
    height: 28px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
}

.voice-search-trigger:hover {
    color: #ff5e95;
}

.voice-search-trigger.is-recording {
    color: #ff5e95;
    transform: scale(1.08);
}

.search-box .voice-search-trigger.is-recording {
    transform: translateY(-50%) scale(1.08);
}

.search-mobile-header .voice-search-trigger {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #222;
}

.voice-search-status {
    display: none;
    position: fixed;
    top: 84px;
    right: 32px;
    width: min(420px, calc(100vw - 32px));
    padding: 8px 12px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 10px;
    font-size: 12px;
    line-height: 1.4;
    background: rgba(255, 94, 149, 0.12);
    color: #ffd3e3;
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.28);
    backdrop-filter: blur(10px);
    pointer-events: none;
    z-index: 12000;
}

.voice-search-status.is-visible {
    display: block;
}

.voice-search-status.is-error {
    background: rgba(255, 99, 99, 0.14);
    color: #ffb3b3;
}

.voice-search-status.is-success {
    background: rgba(35, 196, 131, 0.14);
    color: #bdf3da;
}

@media (max-width: 992px) {
    .voice-search-status {
        top: 72px;
        right: 12px;
        width: min(360px, calc(100vw - 24px));
    }
}

.search-box .voice-search-status {
    position: absolute;
    top: calc(100% + 10px);
    left: 0;
    width: 100%;
    z-index: 1001;
}

/* Tùy chỉnh thanh cuộn cho gợi ý mobile */
.search-mobile-results::-webkit-scrollbar {
    width: 4px;
}
.search-mobile-results::-webkit-scrollbar-thumb {
    background: #333;
}
/* Ẩn nút kính lúp trên PC mặc định */
.mobile-search-btn { 
    display: none !important; 
}

@media (max-width: 992px) {
    /* Ẩn ô search dài của PC */
    .search-box { display: none !important; } 
    
    /* Hiện nút kính lúp trên Mobile */
    .mobile-search-btn { display: inline-block !important; }
    
    .header-icons { margin-left: auto; display: flex; align-items: center; gap: 5px; }
}

</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="index.css?v=<?= time(); ?>">

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
<aside class="sidebar-mobile" id="sidebarMobile">
    <div class="sidebar-content">
        <div style="padding: 0 25px 20px; border-bottom: 1px solid #333; margin-bottom: 10px;">
            <img src="logo.png" alt="Logo" style="width: 100px;">
        </div>
        <ul class="sidebar-nav-list">
            <li><a href="index.php" class="<?= is_active('index.php') ?>"><i class="fas fa-home"></i> Trang Chủ</a></li>
            <li><a href="danh-sach.php?status=ongoing" class="<?= is_active('danh-sach.php', 'status', 'ongoing') ?>"><i class="fas fa-sync-alt"></i> Đang Chiếu</a></li>
            <li><a href="danh-sach.php?status=completed" class="<?= is_active('danh-sach.php', 'status', 'completed') ?>"><i class="fas fa-check-double"></i> Hoàn Thành</a></li>
            <li><a href="danh-sach.php?sort=top-view" class="<?= is_active('danh-sach.php', 'sort', 'top-view') ?>"><i class="fas fa-fire"></i> BXH Top 10</a></li>
            <li><a href="danh-sach.php?sort=top-rating" class="<?= is_active('danh-sach.php', 'sort', 'top-rating') ?>"><i class="fas fa-star"></i> Đánh Giá Cao</a></li>
            <li style="padding: 15px 25px; color: #555; font-size: 12px; text-transform: uppercase; font-weight: bold;">Danh sách thể loại</li>
            <?php foreach ($list_theloai as $tl): ?>
                <li><a href="danh-sach.php?theloai_id=<?= $tl['id'] ?>" style="font-size: 13px; padding-left: 40px;"><?= htmlspecialchars($tl['theloai_name']) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</aside>

<header class="site-header">
    <div class="header-top">
        <div class="container">
            <div class="flex-header">
                <button class="mobile-menu-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>

                <div class="logo">
                    <a href="index.php">
                        <img src="logo.png" alt="Logo" style="width: 116px; height: 62px; display: block; object-fit: contain; position:absolute; top: 3px;">
                    </a>
                </div>

                <div class="search-box">
                    <form action="danh-sach.php" method="GET" autocomplete="off">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" name="q" 
                               placeholder="Tìm phim..." 
                               value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                        <div id="searchSuggestions" class="search-suggestions"></div>
                        <button type="button" class="voice-search-trigger" id="voiceSearchBtn" data-target="pc" title="Tìm kiếm bằng giọng nói">
                            <i class="fas fa-microphone"></i>
                        </button>
                        <div id="voiceSearchStatus" class="voice-search-status" aria-live="polite"></div>
                    </form>
                </div>

<div class="header-icons">
    <button title="Tìm kiếm" class="btn-icon-head mobile-search-btn" onclick="openMobileSearch()">
        <i class="fas fa-search"></i>
    </button>

    <button title="Lịch sử" class="btn-icon-head"><i class="fas fa-history"></i></button>
    <a href="activities.php?tab=favorites" title="Bộ sưu tập" class="btn-icon-head"><i class="fas fa-bookmark"></i></a>                     
    
    <?php if ($is_logged_in): ?>
        <div class="user-menu-container">
            <div class="user-avatar-wrapper" onclick="toggleUserMenu(event)">
                <img src="<?= $user_avatar ?>" class="nav-avatar" alt="Avatar">
            </div>
            <div id="userDropdown" class="user-dropdown-box">
                <div class="user-header">
                    <img src="<?= $user_avatar ?>" class="menu-avatar-large">
                    <div class="user-info-text">
                        <span class="user-display-name"><?= htmlspecialchars($user_name) ?></span>
                    </div>
                </div>
                <ul class="user-links">
                    <?php if (in_array($user_role, [0, -1])): ?>
    <li>
        <a href="admin/index_admin.php">
            <i class="fas <?= $user_role === -1 ? 'fa-crown' : 'fa-user-shield' ?>" 
               style="<?= $user_role === -1 ? 'color: #8e44ad;' : '' ?>"></i> 
            <?= $user_role === -1 ? 'Quản trị ' : 'Quản trị' ?>
        </a>
    </li>
<?php endif; ?>
                    <li><a href="thongtin.php"><i class="fas fa-id-card"></i> Hồ sơ</a></li>
                    <li class="logout-item"><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
                </ul>
            </div>
        </div>
    <?php else: ?>
        <button class="btn-icon-head" onclick="openLoginModal()" title="Đăng nhập"><i class="fas fa-user-circle"></i></button>
    <?php endif; ?>
</div>
            </div>
        </div>
    </div>

    <nav class="main-nav">
        <div class="container">
            <ul class="nav-list">
                <li class="<?= is_active('index.php') ?>"><a href="index.php"><i class="fas fa-home"></i> Trang Chủ</a></li>
                <li class="has-dropdown <?= is_active('danh-sach.php', 'theloai_id') ?>">
                    <button type="button" class="genre-toggle" aria-expanded="false" aria-haspopup="true">
                        <i class="fas fa-th-list"></i> Thể Loại <i class="fas fa-caret-down"></i>
                    </button>
                    <ul class="dropdown-content">
                        <?php foreach ($list_theloai as $tl): ?>
                            <li><a href="danh-sach.php?theloai_id=<?= $tl['id'] ?>"><?= htmlspecialchars($tl['theloai_name']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li class="<?= is_active('danh-sach.php', 'status', 'ongoing') ?>"><a href="danh-sach.php?status=ongoing"><i class="fas fa-sync-alt"></i> Đang Chiếu</a></li>
                <li class="<?= is_active('danh-sach.php', 'status', 'completed') ?>"><a href="danh-sach.php?status=completed"><i class="fas fa-check-double"></i> Hoàn Thành</a></li>
                <li class="<?= is_active('danh-sach.php', 'sort', 'top-view') ?>"><a href="danh-sach.php?sort=top-view"><i class="fas fa-fire"></i> BXH Top 10</a></li>
                <li class="<?= is_active('danh-sach.php', 'sort', 'top-rating') ?>"><a href="danh-sach.php?sort=top-rating"><i class="fas fa-star"></i> Đánh Giá Cao</a></li>
            </ul>
        </div>
    </nav>
<div id="searchMobileFull" class="search-overlay-mobile">
    <div class="search-mobile-header">
        <i class="fas fa-arrow-left close-search-mobile" onclick="closeMobileSearch()"></i>
        <form action="danh-sach.php" method="GET" style="flex: 1; display: flex; margin: 0; align-items: center; gap: 8px;">
            <input type="text" id="inputSearchMobile" name="q" class="search-mobile-input" placeholder="Nhập tên phim cần tìm...">
            <button type="button" class="voice-search-trigger" id="voiceSearchBtnMobile" data-target="mobile" title="Tìm kiếm bằng giọng nói">
                <i class="fas fa-microphone"></i>
            </button>
        </form>
    </div>
    <div id="voiceSearchStatusMobile" class="voice-search-status" style="margin: 12px 15px 0;" aria-live="polite"></div>
    <div id="resultsSearchMobile" class="search-mobile-results">
    </div>
</div>
<div id="loginModal" class="auth-modal">
    <div class="modal-overlay" onclick="closeLoginModal()"></div>
    <div class="modal-container">
        <button class="modal-close" onclick="closeLoginModal()">&times;</button>
        <h2 style="margin-bottom: 25px; font-size: 20px; text-align:center;">Đăng Nhập Hệ Thống</h2>

        <?php if(isset($client)): ?>
            <a href="<?= $client->createAuthUrl() ?>" class="btn-google-login" style="display:flex; text-align:center; text-decoration:none; justify-content:center; align-items:center; background:#f5f5f5; color:#333; padding:10px; border-radius:5px; margin-bottom:15px;">
                <img src="https://upload.wikimedia.org/wikipedia/commons/c/c1/Google_%22G%22_logo.svg" alt="Google" style="width:20px; margin-right:10px;">
                Tiếp tục với Google
            </a>
        <?php endif; ?>

        <form action="login_process.php" method="POST" class="auth-form" style="display:flex; flex-direction:column; gap:10px;">
            <?php if (!empty($authError)): ?>
                <div style="padding:10px 12px; border-radius:6px; background:rgba(255, 87, 87, 0.15); color:#ffb3b3; font-size:14px;">
                    <?= htmlspecialchars($authError) ?>
                </div>
            <?php elseif (!empty($authSuccess)): ?>
                <div style="padding:10px 12px; border-radius:6px; background:rgba(46, 204, 113, 0.15); color:#b8f5cc; font-size:14px;">
                    <?= htmlspecialchars($authSuccess) ?>
                </div>
            <?php endif; ?>
            <input type="text" name="email_or_user" placeholder="Tài khoản hoặc Email" required style="padding:10px; border-radius:5px; border:1px solid #444; background:#1a1a1a; color:#fff;">
            <input type="password" name="password" placeholder="Mật khẩu" required style="padding:10px; border-radius:5px; border:1px solid #444; background:#1a1a1a; color:#fff;">
            <div style="font-size:14px; color:#cfcfcf; text-align:center;">
                Bạn chưa có tài khoản? <a href="register.php" style="color:#ff5e95; text-decoration:none; font-weight:600;">Đăng ký tại đây</a>
            </div>
            <button type="submit" class="btn-submit-login" style="background:#ff5e95; color:#fff; border:none; padding:12px; border-radius:5px; font-weight:bold; cursor:pointer;">ĐĂNG NHẬP</button>
        </form>
    </div>
</div>
</header>

<script>
/* ============================================================
   HỆ THỐNG ĐIỀU KHIỂN TỔNG HỢP (SIDEBAR - LOGIN - SEARCH)
   ============================================================ */

// 1. CÁC HÀM TOÀN CỤC (Dùng chung cho toàn bộ trang web)
window.toggleSidebar = function() {
    document.getElementById('sidebarMobile').classList.toggle('active');
    document.getElementById('sidebarOverlay').classList.toggle('active');
};

window.openLoginModal = function() { document.getElementById('loginModal').style.display = 'flex'; };
window.closeLoginModal = function() { document.getElementById('loginModal').style.display = 'none'; };

window.toggleUserMenu = function(event) {
    if(event) { event.preventDefault(); event.stopPropagation(); }
    const dropdown = document.getElementById('userDropdown');
    const isVisible = dropdown.style.display === 'block';
    dropdown.style.display = isVisible ? 'none' : 'block';
};

window.openMobileSearch = function() {
    const overlay = document.getElementById('searchMobileFull');
    const input = document.getElementById('inputSearchMobile');
    if (overlay) {
        overlay.classList.add('active');
        document.body.style.overflow = 'hidden'; // Khóa cuộn trang nền
        if (input) {
            input.value = ""; // Xóa dữ liệu cũ
            setTimeout(() => input.focus(), 150); // Focus bàn phím
        }
    }
};

window.closeMobileSearch = function() {
    const overlay = document.getElementById('searchMobileFull');
    if (overlay) overlay.classList.remove('active');
    document.body.style.overflow = 'auto'; // Mở lại cuộn trang
};

// 2. XỬ LÝ LOGIC KHI TẢI TRANG
document.addEventListener("DOMContentLoaded", function() {
    <?php if (!$is_logged_in && $shouldOpenAuthModal): ?>
    window.openLoginModal();
    <?php endif; ?>

    const pcInput = document.getElementById('searchInput');
    const pcSuggests = document.getElementById('searchSuggestions');
    const mbInput = document.getElementById('inputSearchMobile');
    const mbResults = document.getElementById('resultsSearchMobile');
    const genreDropdown = document.querySelector('.main-nav .has-dropdown');
    const genreTrigger = genreDropdown ? genreDropdown.querySelector('.genre-toggle') : null;
    let searchTimer = null;

    if (genreDropdown && genreTrigger) {
        genreTrigger.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const isOpen = genreDropdown.classList.toggle('is-open');
            genreTrigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        genreDropdown.querySelectorAll('.dropdown-content a').forEach(function(link) {
            link.addEventListener('click', function() {
                genreDropdown.classList.remove('is-open');
                genreTrigger.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // --- A. XỬ LÝ TÌM KIẾM TRÊN PC & TRIGGER MOBILE ---
    if (pcInput) {
        pcInput.addEventListener('focus', function(e) {
            // Nếu là Mobile/Tablet (<= 992px), chặn ô search cũ và mở Overlay
            if (window.innerWidth <= 992) {
                e.preventDefault();
                pcInput.blur();
                window.openMobileSearch();
            }
        });

        pcInput.addEventListener('input', function() {
            const val = this.value.trim();
            clearTimeout(searchTimer);
            if (val.length < 2) { pcSuggests.style.display = 'none'; return; }

            searchTimer = setTimeout(() => {
                fetch(`application/filter_movies.php?keyword=${encodeURIComponent(val)}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success' && data.data.length > 0) {
                            let html = data.data.slice(0, 5).map(m => `
                                <a href="chitiet.php?slug=${m.ten_khong_dau}" class="suggestion-item">
                                    <img src="${m.anh_bia}" onerror="this.src='https://via.placeholder.com/40x55'">
                                    <div class="suggestion-info">
                                        <h4>${m.ten_phim}</h4>
                                        <span>${m.nam_phat_hanh} • ⭐ ${parseFloat(m.danh_gia).toFixed(1)}</span>
                                    </div>
                                </a>
                            `).join('');
                            pcSuggests.innerHTML = html + `<a href="danh-sach.php?q=${encodeURIComponent(val)}" class="suggestion-item" style="justify-content:center;color:#ff5e95;font-weight:bold;">Xem tất cả kết quả</a>`;
                            pcSuggests.style.display = 'block';
                        } else { pcSuggests.style.display = 'none'; }
                    });
            }, 300);
        });
    }

    // --- B. XỬ LÝ TÌM KIẾM TRÊN MOBILE (OVERLAY) ---
    if (mbInput) {
        mbInput.addEventListener('input', function() {
            const val = this.value.trim();
            clearTimeout(searchTimer);
            if (val.length < 2) { mbResults.innerHTML = ''; return; }

            searchTimer = setTimeout(() => {
                fetch(`application/filter_movies.php?keyword=${encodeURIComponent(val)}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success' && data.data.length > 0) {
                            mbResults.innerHTML = data.data.map(m => `
                                <a href="chitiet.php?slug=${m.ten_khong_dau}" class="search-suggest-item-mobile">
                                    <img src="${m.anh_bia}" onerror="this.src='https://via.placeholder.com/50x70'">
                                    <div>
                                        <div style="font-weight:bold; color:#fff;">${m.ten_phim}</div>
                                        <div style="font-size:12px; color:#888;">${m.nam_phat_hanh} • ⭐ ${parseFloat(m.danh_gia).toFixed(1)}</div>
                                    </div>
                                </a>
                            `).join('') + `
                            <a href="danh-sach.php?q=${encodeURIComponent(val)}" style="display:block; text-align:center; padding:15px; color:#ff5e95; font-weight:bold; text-decoration:none; border-top:1px solid #222;">
                                XEM TẤT CẢ KẾT QUẢ CHO "${val.toUpperCase()}"
                            </a>`;
                        } else {
                            mbResults.innerHTML = '<p style="text-align:center; color:#666; padding-top:30px;">Không tìm thấy phim phù hợp.</p>';
                        }
                    });
            }, 300);
        });
    }

    // --- C. ĐÓNG DROPDOWN KHI CLICK RA NGOÀI ---
    window.addEventListener('click', function(e) {
        const dropdown = document.getElementById('userDropdown');
        const suggestBox = document.getElementById('searchSuggestions');

        if (genreDropdown && genreDropdown.classList.contains('is-open')) {
            if (!genreDropdown.contains(e.target)) {
                genreDropdown.classList.remove('is-open');
                if (genreTrigger) {
                    genreTrigger.setAttribute('aria-expanded', 'false');
                }
            }
        }
        
        // Đóng menu tài khoản
        if (dropdown && dropdown.style.display === 'block') {
            if (!dropdown.contains(e.target) && !e.target.closest('.user-avatar-wrapper')) {
                dropdown.style.display = 'none';
            }
        }
        // Đóng gợi ý tìm kiếm PC
        if (suggestBox && suggestBox.style.display === 'block') {
            if (!suggestBox.contains(e.target) && e.target !== pcInput) {
                suggestBox.style.display = 'none';
            }
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && genreDropdown && genreDropdown.classList.contains('is-open')) {
            genreDropdown.classList.remove('is-open');
            if (genreTrigger) {
                genreTrigger.setAttribute('aria-expanded', 'false');
            }
        }
    });
});
</script>
<script src="public/assets/js/voice-search.js?v=<?= time(); ?>"></script>
