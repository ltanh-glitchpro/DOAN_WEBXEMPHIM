<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đang xem phim...</title>
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* (Giữ nguyên CSS của bạn) */
        .player-container { width: 100%; background: #000; border-radius: 8px; overflow: hidden; margin-bottom: 20px; }
        .video-wrapper { position: relative; padding-bottom: 56.25%; height: 0; }
        .video-wrapper iframe { position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: none; }
        .movie-info-box { background: #fff;color: #7f8c8d; padding: 25px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .loading-overlay { text-align: center; padding: 50px; font-size: 1.2em; color: #7f8c8d; }
    </style>
</head>
<body>

    <?php include 'header.php'; ?>

    <main class="container" id="main-content" style="padding-top: 30px;">
        <div id="loading" class="loading-overlay">
            <i class="fas fa-spinner fa-spin"></i> Đang tải dữ liệu phim...
        </div>

        <div id="movie-display" style="display: none;">
            <div class="player-container">
                <div class="video-wrapper">
                    <iframe id="movie-iframe" src="" allowfullscreen></iframe>
                </div>
            </div>

            <div class="movie-info-box">
                <h1 class="movie-title" id="movie-title"></h1>
                <div class="movie-meta">
                    <span><i class="far fa-calendar-alt"></i> Năm: <span id="movie-year"></span></span>
                    <span><i class="far fa-eye"></i> Lượt xem: <span id="movie-views"></span></span>
                    <span><i class="fas fa-signal"></i> Trạng thái: <span id="movie-status"></span></span>
                </div>
                <div class="movie-desc">
                    <h4 style="margin-bottom: 10px;">Nội dung phim:</h4>
                    <p id="movie-description"></p>
                </div>
            </div>

            <div class="related-movies" style="margin-top: 30px;">
                <h3 style="border-left: 4px solid #e74c3c; padding-left: 10px; margin-bottom: 20px;">PHIM CÙNG THỂ LOẠI</h3>
                <div id="related-list" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 15px;">
                    </div>
            </div>
        </div>
    </main>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        // 1. Lấy slug từ URL (ví dụ: xemphim.php?slug=phim-hanh-dong)
        const urlParams = new URLSearchParams(window.location.search);
        const slug = urlParams.get('slug');

        if (!slug) {
            window.location.href = 'index.php';
            return;
        }

        // 2. Gửi yêu cầu AJAX
        fetch(`application/get_movie_detail.php?slug=${slug}`)
            .then(response => response.json())
            .then(res => {
                if (res.status === 'success') {
                    renderMovie(res.data, res.related);
                } else {
                    document.getElementById('main-content').innerHTML = `<p>${res.message}</p>`;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('loading').innerText = 'Lỗi tải dữ liệu.';
            });
    });

function renderMovie(phim, related) {
    // 1. Cập nhật thông tin cơ bản (Giữ nguyên)
    document.title = `Đang xem: ${phim.ten_phim}`;
    document.getElementById('movie-iframe').src = phim.link_phim;
    document.getElementById('movie-title').textContent = phim.ten_phim;
    document.getElementById('movie-year').textContent = phim.nam_phat_hanh;
    document.getElementById('movie-views').textContent = parseInt(phim.luot_xem).toLocaleString();
    document.getElementById('movie-description').innerHTML = phim.mo_ta.replace(/\n/g, '<br>');

    // 2. XỬ LÝ TRẠNG THÁI (Đã sửa lỗi tên biến)
    const statusMap = {
        0: { text: 'Đang chiếu', class: 'status-ongoing' },
        1: { text: 'Hoàn thành', class: 'status-completed' },
        2: { text: 'Sắp chiếu', class: 'status-coming' }
    };

    // Kiểm tra trang_thai trước, nếu không có mới tìm status
    const rawStatus = (phim.trang_thai !== undefined) ? phim.trang_thai : phim.status;
    const statusValue = parseInt(rawStatus); // Đảm bảo là kiểu số để so sánh

    const statusInfo = statusMap[statusValue] || { text: 'Không rõ', class: '' };
    const statusStyle = (statusValue in statusMap) ? '' : 'style="background:#95a5a6"';
    
    document.getElementById('movie-status').innerHTML = 
        `<span class="badge-status ${statusInfo.class}" ${statusStyle}>${statusInfo.text}</span>`;

    // 3. Render Phim liên quan (Giữ nguyên logic tối ưu của bạn)
    const relatedList = document.getElementById('related-list');
    if (related && related.length > 0) {
        relatedList.innerHTML = related.map(rel => `
            <a href="xemphim.php?slug=${rel.ten_khong_dau}" style="text-decoration: none; color: inherit;">
                <div class="rel-card" style="background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                    <img src="${rel.anh_bia}" style="width: 100%; aspect-ratio: 2/3; object-fit: cover;" alt="${rel.ten_phim}">
                    <div style="padding: 10px;">
                        <h5 style="margin: 0; font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            ${rel.ten_phim}
                        </h5>
                        <small style="color: #7f8c8d;">${rel.nam_phat_hanh}</small>
                    </div>
                </div>
            </a>
        `).join('');
    } else {
        relatedList.innerHTML = "<p>Đang cập nhật gợi ý...</p>";
    }

    // 4. Hiển thị nội dung
    document.getElementById('loading').style.display = 'none';
    document.getElementById('movie-display').style.display = 'block';
}
    </script>
</body>
</html>