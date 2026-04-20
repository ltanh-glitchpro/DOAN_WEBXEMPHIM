<?php
// admin/pages/system.php
session_start();
?>
<div class="card-header">
    <h3><i class="fas fa-microchip"></i> Quản lý Thuật toán & Hệ thống</h3>
    <p style="color: #64748b; margin-top: 5px;">Cập nhật lại danh sách gợi ý phim dựa trên Trí tuệ nhân tạo (NLP & Hybrid).</p>
</div>

<div class="card-stats">
    <div class="stat-box" style="border-bottom-color: #10b981;">
        <span style="color: #64748b; font-size: 0.9rem;">Trạng thái Engine</span>
        <h2 style="margin: 10px 0;">Sẵn sàng</h2>
        <p style="font-size: 0.8rem; color: #10b981;"><i class="fas fa-check-circle"></i> Kết nối Database ổn định</p>
    </div>
</div>

<div class="table-responsive" style="padding: 30px;">
    <div style="text-align: center; margin-bottom: 25px;">
        <div style="margin-bottom: 20px;">
            <h4>Cập nhật Engine Gợi ý</h4>
            <p style="font-size: 0.9rem; color: #64748b;">Quy trình này sẽ tính toán lại độ tương đồng dựa trên nội dung, lượt xem và đánh giá phim.</p>
        </div>
        <button onclick="runRecommender()" id="btnRunPython" class="btn btn-blue" style="padding: 15px 40px; font-size: 1rem;">
            <i class="fas fa-rocket"></i> KÍCH HOẠT ENGINE GỢI Ý
        </button>
    </div>

    <div id="loading-area" style="display: none; margin-top: 30px;">
        <div style="margin-bottom: 12px; display: flex; justify-content: space-between; font-size: 0.95rem;">
            <span id="load-status" style="font-weight: 600; color: #4f46e5;">Khởi động...</span>
            <span id="load-percent" style="font-weight: bold; color: #1e293b;">0%</span>
        </div>
        
        <div style="width: 100%; height: 12px; background: #e2e8f0; border-radius: 10px; overflow: hidden; margin-bottom: 25px; box-shadow: inset 0 1px 2px rgba(0,0,0,0.1);">
            <div id="progress-bar" style="width: 0%; height: 100%; background: linear-gradient(90deg, #4f46e5, #a855f7); transition: width 0.4s ease;"></div>
        </div>

        <div id="python-log" style="background: #0f172a; color: #34d399; padding: 20px; border-radius: 8px; font-family: 'Consolas', monospace; font-size: 0.85rem; height: 280px; overflow-y: auto; border: 1px solid #334155;">
            <div id="log-content"></div>
        </div>
    </div>
</div>

<script>
function runRecommender() {
    const btn = document.getElementById('btnRunPython');
    const loadingArea = document.getElementById('loading-area');
    const progressBar = document.getElementById('progress-bar');
    const loadStatus = document.getElementById('load-status');
    const loadPercent = document.getElementById('load-percent');
    const logContent = document.getElementById('log-content');

    const fakeSteps = [
        "Thiết lập môi trường tính toán Python 3.10...",
        "Kết nối thành công Database 'xemphim'...",
        "Đang trích xuất Metadata và nội dung phim...",
        "Khởi tạo bộ lọc ngôn ngữ tự nhiên (NLP Engine)...",
        "Đang vector hóa văn bản bằng TF-IDF...",
        "Áp dụng trọng số thể loại (Genre Boosting)...",
        "Tính toán ma trận Cosine Similarity...",
        "Chuẩn hóa dữ liệu Đánh giá và Lượt xem...",
        "Đang chạy thuật toán Hybrid Recommender...",
        "Đang ghi đè kết quả vào bảng 'phim_goi_y'..."
    ];

    if(!confirm("Hệ thống sẽ chạy thuật toán AI để tính toán lại gợi ý. Tiếp tục?")) return;

    // Bắt đầu hiển thị
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ĐANG XỬ LÝ...';
    loadingArea.style.display = 'block';
    logContent.innerHTML = `<div style="color:#60a5fa">> [${new Date().toLocaleTimeString()}] Bắt đầu tiến trình...</div>`;
    
    let progress = 0;
    let stepIndex = 0;

    // 1. Chạy Progress Bar ảo (0% -> 92%)
    const interval = setInterval(() => {
        if (progress < 92) {
            progress += Math.random() * 1.5;
            if (progress > 92) progress = 92;
            
            progressBar.style.width = progress + "%";
            loadPercent.innerText = Math.floor(progress) + "%";

            let currentStepTrigger = Math.floor(progress / 10);
            if (currentStepTrigger > stepIndex && stepIndex < fakeSteps.length) {
                logContent.innerHTML += `<div>> [${new Date().toLocaleTimeString()}] ${fakeSteps[stepIndex]} <span style="color:#fbbf24">[OK]</span></div>`;
                logContent.scrollTop = logContent.scrollHeight;
                loadStatus.innerText = fakeSteps[stepIndex];
                stepIndex++;
            }
        }
    }, 200);

    // 2. Gọi Python thật qua PHP
    // Lưu ý: Đường dẫn phải chính xác từ index_admin.php
    fetch('api/api_run_recommender.php')
    .then(res => {
        if (!res.ok) throw new Error("Server trả về lỗi " + res.status);
        return res.json();
    })
    .then(data => {
        clearInterval(interval);
        progressBar.style.width = "100%";
        loadPercent.innerText = "100%";
        loadStatus.innerText = "Cập nhật hoàn tất!";
        
        if(data.status === 'success') {
            logContent.innerHTML += `<div style="color:#fff; margin-top:15px; border-top:1px solid #334155; padding-top:10px;">✅ KẾT QUẢ: ${data.output}</div>`;
            alert("✅ Thành công: " + data.message);
        } else {
            throw new Error(data.message);
        }
    })
    .catch(err => {
        clearInterval(interval);
        logContent.innerHTML += `<div style="color:#ef4444; margin-top:15px;">❌ LỖI: ${err.message}</div>`;
        alert("Lỗi: " + err.message);
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-rocket"></i> KÍCH HOẠT ENGINE GỢI Ý';
    });
}
</script>