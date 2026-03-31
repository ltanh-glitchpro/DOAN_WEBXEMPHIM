<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danh Sách Phim - HH3D</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        /* --- 1. BASE STYLE (Giữ nguyên của bạn) --- */
        body { background-color: #0f0f0f; color: #ddd; font-family: Arial, sans-serif; margin: 0; }
        .container { max-width: 1300px; margin: 0 auto; padding: 20px; }
        .page-title { border-left: 5px solid #ff4757; padding-left: 15px; margin: 30px 0 25px 0; text-transform: uppercase; font-size: 22px; font-weight: bold; color: #ecf0f1; }
        
        /* --- 2. MOVIE GRID & HIỆU ỨNG (Giữ nguyên code gốc) --- */
        .movie-grid { 
            display: grid; 
            grid-template-columns: repeat(5, 221px); /* PC 5 cột cố định */
            gap: 25px; 
            justify-content: center; 
            margin-bottom: 30px; 
        }

        .movie-card-item { 
            width: 221px; background: #1a1a1a; border-radius: 8px; 
            overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.5); 
            position: relative; transition: 0.3s ease; border: 1px solid #333;
        }

        /* Hiệu ứng bay lên và đổi màu viền khi hover */
        .movie-card-item:hover { 
            transform: translateY(-8px); 
            border-color: #ff5e95; 
            box-shadow: 0 8px 20px rgba(255, 94, 149, 0.2); 
        }

        .movie-card-item img { 
            width: 100%; height: 263px; object-fit: cover; 
            transition: 0.5s ease; /* Hiệu ứng zoom mượt */
        }

        /* Hiệu ứng phóng to ảnh khi hover card */
        .movie-card-item:hover img { transform: scale(1.1); }

        .movie-info { padding: 12px; }
        .movie-name { font-size: 14px; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #fff; font-weight: 700; }
        .movie-alt-name { color: #e67e22; font-size: 11px; font-style: italic; margin: 4px 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .movie-meta { margin-top: 8px; font-size: 11px; color: #888; display: flex; justify-content: space-between; }

        /* Badges */
        .status-badge { position: absolute; top: 10px; left: 10px; padding: 4px 8px; border-radius: 4px; font-size: 10px; font-weight: bold; color: #fff; z-index: 10; text-transform: uppercase; }
        .bg-ongoing { background: #2ecc71; }
        .bg-completed { background: #e74c3c; }
        .rating-badge { position: absolute; top: 10px; right: 10px; background: rgba(241, 196, 15, 0.95); color: #000; padding: 3px 7px; border-radius: 4px; font-size: 11px; font-weight: 800; z-index: 10; }

        /* --- 3. CSS RESPONSIVE CHO MOBILE (2 PHIM/HÀNG) --- */
        @media (max-width: 1200px) {
            .movie-grid { grid-template-columns: repeat(4, 221px); }
        }

        @media (max-width: 992px) {
            .movie-grid { grid-template-columns: repeat(3, 221px); }
            /* Mobile header ẩn thanh nav ngang, hiện sidebar (đã có trong header.php của bạn) */
        }

        @media (max-width: 768px) {
            .movie-grid { 
                grid-template-columns: repeat(2, 1fr); /* Ép 2 phim 1 hàng */
                gap: 12px; 
                padding: 0 10px;
            }
            .movie-card-item { width: 100%; } /* Card tự giãn theo cột */
            .movie-card-item img { 
                height: auto; 
                aspect-ratio: 221/263; /* Giữ tỉ lệ ảnh như PC */
            }
            .page-title { margin: 20px 10px; font-size: 18px; }
        }

        /* Pagination Style */
        .pagination-container { display: flex; justify-content: center; align-items: center; gap: 8px; margin-bottom: 60px; }
        .page-link { padding: 8px 16px; background: #222; color: #fff; border: 1px solid #444; border-radius: 6px; cursor: pointer; transition: 0.3s; font-size: 14px; font-weight: bold; }
        .page-link.active { background: #ff5e95; border-color: #ff5e95; box-shadow: 0 4px 15px rgba(255, 94, 149, 0.4); pointer-events: none; }
    </style>
</head>
<body>

    <?php include 'header.php'; ?>

    <main class="container">
        <h2 id="page-title" class="page-title">Đang tải dữ liệu...</h2>
        <div id="movie-grid" class="movie-grid"></div>
        <div id="pagination-container" class="pagination-container"></div>
    </main>

    <script>
    // --- GIỮ NGUYÊN 100% LOGIC JS CŨ ---
    let allMovies = []; 
    let currentPage = 1;
    const itemsPerPage = 15; 
    let currentSort = '';
    let currentStatus = '';

    document.addEventListener("DOMContentLoaded", function() {
        const urlParams = new URLSearchParams(window.location.search);
        currentSort = urlParams.get('sort');
        currentStatus = urlParams.get('status');
        
        showSkeletons();
        updateInitialTitle(urlParams);

        const apiParams = new URLSearchParams(urlParams);
        if(urlParams.get('q')) {
            apiParams.set('keyword', urlParams.get('q'));
            apiParams.delete('q');
        }

        fetch(`application/filter_movies.php?${apiParams.toString()}`)
            .then(res => res.json())
            .then(res => {
                const grid = document.getElementById('movie-grid');
                if (res.status === 'success' && res.data.length > 0) {
                    updateFinalTitle(res.genre_name, urlParams);
                    allMovies = res.data;
                    if (currentSort === 'top-view') { allMovies = allMovies.slice(0, 10); }
                    renderPage(1);
                } else {
                    grid.innerHTML = `<div style="grid-column: 1/-1; text-align: center; padding: 50px; color: #888;"><h3>Không tìm thấy phim phù hợp.</h3></div>`;
                    updateFinalTitle(res.genre_name, urlParams);
                }
            });
    });

    function renderPage(page) {
        currentPage = page;
        const startIndex = (page - 1) * itemsPerPage;
        const moviesToShow = allMovies.slice(startIndex, startIndex + itemsPerPage);
        renderMovies(moviesToShow, currentSort, currentStatus);
        createPaginationButtons(allMovies.length);
        if (page > 1) { document.getElementById('page-title').scrollIntoView({ behavior: 'smooth', block: 'start' }); }
    }

    function renderMovies(data, sortType, statusType) {
        const grid = document.getElementById('movie-grid');
        grid.innerHTML = data.map((m, index) => {
            let badgeStt = '';
            const stt = parseInt(m.trang_thai);
            if (stt === 0) badgeStt = '<span class="status-badge bg-ongoing">Đang chiếu</span>';
            else if (stt === 1) badgeStt = '<span class="status-badge bg-completed">Hoàn thành</span>';

            let rightBadge = '';
            if (sortType === 'top-view') {
                const r = index + 1;
                rightBadge = `<div style="position:absolute; top:10px; right:10px; width:30px; height:30px; background:rgba(0,0,0,0.8); color:#fff; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:bold; border:2px solid #ff5e95; z-index:11;">${r}</div>`;
            } else {
                const score = parseFloat(m.danh_gia) || 0;
                rightBadge = score > 0 ? `<div class="rating-badge"><i class="fas fa-star"></i> ${score.toFixed(1)}</div>` : '';
            }

            return `
                <a href="chitiet.php?slug=${m.ten_khong_dau}" style="text-decoration: none; color: inherit;">
                    <div class="movie-card-item">
                        ${badgeStt} ${rightBadge}
                        <img src="${m.anh_bia}" onerror="this.src='https://vimages.coccoc.com/vimage?ns=anime&url=https%3A%2F%2Fanimehay.icu%2Fupload%2Fposter%2F3397.png'">
                        <div class="movie-info">
                            <h3 class="movie-name">${m.ten_phim}</h3>
                            <div class="movie-alt-name">${(m.ten_khac && m.ten_khac !== '0') ? m.ten_khac : '...'}</div>
                            <div class="movie-meta">
                                <span><i class="far fa-calendar-alt"></i> ${m.nam_phat_hanh}</span>
                                <span><i class="fas fa-eye"></i> ${parseInt(m.luot_xem).toLocaleString('vi-VN')}</span>
                            </div>
                        </div>
                    </div>
                </a>`;
        }).join('');
    }

    function createPaginationButtons(totalItems) {
        const totalPages = Math.ceil(totalItems / itemsPerPage);
        const container = document.getElementById('pagination-container');
        if (totalPages <= 1) { container.innerHTML = ''; return; }
        let html = '';
        if (currentPage > 1) html += `<button onclick="renderPage(${currentPage - 1})" class="page-link">Trước</button>`;
        for (let i = Math.max(1, currentPage - 2); i <= Math.min(totalPages, currentPage + 2); i++) {
            html += `<button onclick="renderPage(${i})" class="page-link ${i === currentPage ? 'active' : ''}">${i}</button>`;
        }
        if (currentPage < totalPages) html += `<button onclick="renderPage(${currentPage + 1})" class="page-link">Sau</button>`;
        container.innerHTML = html;
    }

    function showSkeletons() {
        const grid = document.getElementById('movie-grid');
        grid.innerHTML = `<div class="movie-card-item"><div style="height:263px; background:#222"></div></div>`.repeat(10);
    }

    function updateInitialTitle(params) {
        const el = document.getElementById('page-title');
        const q = params.get('q');
        if (q) el.textContent = `Tìm kiếm: "${q}"`;
        else if (params.get('status') === 'ongoing') el.textContent = "Phim Đang Chiếu";
        else if (params.get('status') === 'completed') el.textContent = "Phim Đã Hoàn Thành";
        else if (params.get('sort') === 'top-view') el.textContent = "BXH Top 10";
        else el.textContent = "Khám Phá Phim";
    }

    function updateFinalTitle(gn, params) {
        if (params.get('theloai_id')) document.getElementById('page-title').textContent = gn ? `Thể loại: ${gn}` : "Thể loại";
    }
    
    </script>
</body>
</html>