<?php
// admin/index_admin.php
session_start();

// 1. CẬP NHẬT QUYỀN TRUY CẬP: Cho phép cả 0 và -1
if (!isset($_SESSION['user']) || !in_array((int)$_SESSION['user']['role'], [0, -1])) {
    // Chuyển hướng về trang chủ và mở Modal đăng nhập (vì không có file login.php)
    header('Location: ../index.php?action=login');
    exit();
}

$user = $_SESSION['user'];
$user_role = (int)$user['role'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản trị Hệ thống - HH3D</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
    /* 1. CẤU HÌNH CHUNG & BIẾN MÀU */
    :root {
        --primary-color: #4f46e5; /* Màu chàm hiện đại (Indigo) */
        --primary-hover: #4338ca;
        --secondary-color: #64748b;
        --success-color: #10b981; /* Xanh lá tươi */
        --danger-color: #ef4444; /* Đỏ tươi */
        --warning-color: #f59e0b; /* Vàng cam */
        --dark-bg: #1e293b; /* Màu nền sidebar tối (Slate 800) */
        --light-bg: #f1f5f9; /* Màu nền web sáng (Slate 100) */
        --card-bg: #ffffff;
        --text-color: #334155;
        --border-color: #e2e8f0;
        --sidebar-width: 260px;
        --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
        --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
        --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }
    
    body {
        font-family: 'Segoe UI', 'Inter', system-ui, sans-serif;
        background-color: var(--light-bg);
        color: var(--text-color);
        display: flex;
        min-height: 100vh;
    }

    /* 2. SIDEBAR (THANH BÊN TRÁI) */
    .sidebar {
        width: var(--sidebar-width);
        background: var(--dark-bg);
        color: #f8fafc;
        height: 100vh;
        position: fixed;
        left: 0; top: 0;
        z-index: 100;
        box-shadow: 4px 0 24px rgba(0,0,0,0.1);
        transition: 0.3s ease;
    }

    .sidebar-brand {
        padding: 25px;
        text-align: center;
        font-size: 1.4rem;
        font-weight: 800;
        letter-spacing: 1px;
        color: #fff;
        background: rgba(0,0,0,0.1);
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    
    .sidebar-brand i { color: var(--primary-color); margin-right: 8px; }

    .sidebar-menu { list-style: none; padding: 15px 0; }
    .sidebar-menu li {
        padding: 14px 25px;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        gap: 12px;
        color: #cbd5e1;
        font-size: 0.95rem;
        border-left: 4px solid transparent;
    }

    .sidebar-menu li:hover { background: rgba(255,255,255,0.05); color: #fff; padding-left: 30px; }
    .sidebar-menu li.active {
        background: rgba(79, 70, 229, 0.15); /* Màu nền active nhẹ */
        color: #fff;
        border-left-color: var(--primary-color);
        font-weight: 600;
    }

    /* 3. MAIN CONTENT (NỘI DUNG CHÍNH) */
    .main-wrapper {
        margin-left: var(--sidebar-width);
        width: calc(100% - var(--sidebar-width));
        display: flex;
        flex-direction: column;
    }

    .header {
        background: var(--card-bg);
        padding: 15px 30px;
        height: 70px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: sticky;
        top: 0;
        z-index: 90;
        box-shadow: var(--shadow-sm);
    }

    .user-info { display: flex; align-items: center; gap: 12px; }
    .user-info strong { font-size: 0.95rem; color: #1e293b; }
    .badge-admin {
        background: linear-gradient(135deg, #6366f1, #a855f7);
        color: white;
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 0.7rem;
        font-weight: bold;
        letter-spacing: 0.5px;
    }

    #content-area { padding: 30px; flex: 1; animation: fadeIn 0.4s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

    /* 4. CARD & TABLES (BẢNG DỮ LIỆU) */
    .card-header { margin-bottom: 20px; }
    .card-header h3 { font-size: 1.5rem; color: #1e293b; font-weight: 700; }

    table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        background: var(--card-bg);
        border-radius: 12px;
        overflow: hidden;
        box-shadow: var(--shadow-md);
    }

    th {
        background: #f8fafc;
        color: #64748b;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.8rem;
        letter-spacing: 0.5px;
        padding: 16px;
        border-bottom: 2px solid var(--border-color);
    }

    td {
        padding: 16px;
        border-bottom: 1px solid var(--border-color);
        vertical-align: middle;
        color: #334155;
        font-size: 0.9rem;
    }

    tr:last-child td { border-bottom: none; }
    tr:hover { background-color: #f1f5f9; }

    /* 5. BADGES & BUTTONS */
    .badge {
        padding: 6px 10px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 600;
        display: inline-block;
    }
    
    .btn {
        padding: 8px 16px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 0.9rem;
        font-weight: 500;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: var(--shadow-sm);
    }
    
    .btn:hover { transform: translateY(-1px); box-shadow: var(--shadow-md); }
    .btn:active { transform: translateY(0); }

    .btn-green { background-color: var(--success-color); color: white; }
    .btn-green:hover { background-color: #059669; }

    .btn-blue { background-color: var(--primary-color); color: white; }
    .btn-blue:hover { background-color: var(--primary-hover); }

    .btn-orange { background-color: var(--warning-color); color: white; }
    .btn-orange:hover { background-color: #d97706; }

    .btn-red { background-color: var(--danger-color); color: white; }

    /* Input Fields đẹp hơn */
    input[type="text"], input[type="email"], input[type="password"], select {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        font-size: 0.9rem;
        outline: none;
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    input:focus, select:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }

    /* 6. MODAL (POPUP) */
    #userModal {
        backdrop-filter: blur(4px); /* Làm mờ nền phía sau */
    }
    
    #userModal > div {
        box-shadow: var(--shadow-lg);
        animation: slideDown 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    }

    @keyframes slideDown {
        from { opacity: 0; transform: translateY(-20px) scale(0.95); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    /* --- SỬA LẠI ĐOẠN CSS NÀY --- */

/* Dashboard Stats: Căn lưới đều và full chiều rộng */
.card-stats { 
    display: grid; 
    grid-template-columns: repeat(4, 1fr); /* Chia cứng 4 cột cho đều */
    gap: 20px; 
    margin-bottom: 30px; 
    width: 100%; /* Bắt buộc full rộng */
}

/* Responsive: Nếu màn hình nhỏ thì tự xuống dòng */
@media (max-width: 1024px) {
    .card-stats { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 600px) {
    .card-stats { grid-template-columns: 1fr; }
}

.stat-box { 
    background: white; 
    padding: 20px; 
    border-radius: 10px; 
    box-shadow: var(--shadow-sm); 
    border-bottom: 4px solid var(--primary-color);
    display: flex;
    flex-direction: column;
    justify-content: center;
    /* Đảm bảo nội dung bên trong không đẩy box to ra */
    min-width: 0; 
}

/* Wrapper cho bảng: Đảm bảo bảng cũng full rộng như stats */
.table-responsive {
    width: 100%;
    background: white;
    border-radius: 12px;
    box-shadow: var(--shadow-md);
    overflow: hidden; /* Bo tròn góc không bị bảng che mất */
    margin-top: 20px;
}

table {
    width: 100%; /* Bảng phải chiếm hết wrapper */
    border-collapse: collapse;
    margin: 0; /* Xóa margin thừa */
}
</style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand"><i class="fas fa-shield-alt"></i> HH3D ADMIN</div>
    <ul class="sidebar-menu">
        <li class="active" onclick="loadContent('dashboard', this)"><i class="fas fa-chart-line"></i> Tổng quan</li>
        <li onclick="loadContent('users', this)"><i class="fas fa-user-friends"></i> Thành viên</li>
        <li onclick="loadContent('movies', this)"><i class="fas fa-film"></i> Quản lý Phim</li>
        <li onclick="loadContent('genres', this)"><i class="fas fa-list"></i> Quản lý Thể loại</li>
        <li onclick="loadContent('system', this)"><i class="fas fa-cogs"></i> Hệ thống gợi ý</li>
        <li onclick="window.open('../index.php', '_blank')"><i class="fas fa-external-link-alt"></i> Xem Website</li>
        <li onclick="location.href='../logout.php'" style="color: #e74c3c;"><i class="fas fa-sign-out-alt"></i> Đăng xuất</li>
    </ul>
</div>

<div class="main-wrapper">
    <div class="header">
        <h2 style="color: #2c3e50; font-size: 1.2rem;">Hệ thống Quản trị</h2>
<div class="user-info">
    <div style="text-align: right; line-height: 1.2;">
        <strong style="display: block;"><?= htmlspecialchars($_SESSION['user']['full_name'] ?? 'Admin') ?></strong>
        <span class="badge">Quản trị viên</span>
    </div>
    <?php 
        $avatarUrl = !empty($_SESSION['user']['avatar_url']) ? $_SESSION['user']['avatar_url'] : 'https://ui-avatars.com/api/?name=Admin';
        
        // Nếu ảnh không phải là một đường dẫn URL đầy đủ (http/https)
        // Nghĩa là nó được tải lên local, ta cần thêm '../' để trỏ ngược ra thư mục gốc
        if (!filter_var($avatarUrl, FILTER_VALIDATE_URL) && strpos($avatarUrl, 'ui-avatars') === false) {
            $avatarUrl = '../' . $avatarUrl; 
        }
    ?>
    <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="Avatar" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; background: #fff;">
</div>
    </div>

    <div id="content-area"></div>
</div>

<div id="userModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
    <div style="background: white; padding: 25px; border-radius: 8px; width: 400px; max-width: 90%;">
        <h3 id="modalTitle" style="margin-bottom: 20px; border-bottom: 2px solid #eee; padding-bottom: 10px;">Thêm thành viên</h3>
        
        <form id="userForm" onsubmit="handleUserSubmit(event)">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="userId">

            <div style="margin-bottom: 15px;">
                <label>Họ và tên:</label>
                <input type="text" name="full_name" id="fullName" required placeholder="Nhập họ tên..." style="width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ddd; border-radius: 4px;">
            </div>

            <div style="margin-bottom: 15px;">
                <label>Email:</label>
                <input type="email" name="email" id="email" required placeholder="example@gmail.com" style="width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ddd; border-radius: 4px;">
            </div>

            <div id="passwordField" style="margin-bottom: 15px;">
                <label>Mật khẩu:</label>
                <input type="password" name="password" id="password" placeholder="Nhập mật khẩu..." style="width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ddd; border-radius: 4px;">
            </div>

            <div style="display: flex; gap: 15px; margin-bottom: 20px;">
                <div style="flex: 1;">
                    <label>Vai trò:</label>
                    <select name="role" id="role" style="width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ddd; border-radius: 4px;">
                        <option value="1">Thành viên</option>
                        <option value="0">Quản trị viên</option>
                    </select>
                </div>
                <div style="flex: 1;">
                    <label>Trạng thái:</label>
                    <select name="is_active" id="isActive" style="width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ddd; border-radius: 4px;">
                        <option value="1">Hoạt động</option>
                        <option value="0">Bị khóa</option>
                    </select>
                </div>
            </div>

            <div style="text-align: right;">
                <button type="button" onclick="closeUserModal()" class="btn" style="background: #95a5a6; margin-right: 5px;">Hủy</button>
                <button type="submit" class="btn btn-green">Lưu lại</button>
            </div>
        </form>
    </div>
</div>

<script>
// Tự động tải Dashboard
window.onload = function() { loadContent('dashboard'); };

function loadContent(page, element = null, id = null, params = null) {
    const area = document.getElementById('content-area');
    area.innerHTML = '<div style="text-align:center; padding:50px;"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';
    
    let url = `pages/${page}.php`;
    const urlParams = new URLSearchParams();
    if (id) urlParams.append('id', id);
    if (params) {
        const p = new URLSearchParams(params);
        p.forEach((value, key) => urlParams.append(key, value));
    }
    if (urlParams.toString()) url += '?' + urlParams.toString();

    fetch(url)
    .then(res => {
        if (!res.ok) throw new Error('Không thể tải trang.');
        return res.text();
    })
    .then(html => {
        area.innerHTML = html; // Chèn HTML vào vùng nội dung

        // --- ĐOẠN MÃ QUAN TRỌNG: ÉP SCRIPT PHẢI CHẠY ---
        const scripts = area.querySelectorAll("script");
        scripts.forEach(oldScript => {
            const newScript = document.createElement("script");
            // Sao chép các thuộc tính (nếu có)
            Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
            // Sao chép nội dung code bên trong
            newScript.appendChild(document.createTextNode(oldScript.innerHTML));
            // Thay thế script cũ bằng script mới để trình duyệt kích hoạt
            oldScript.parentNode.replaceChild(newScript, oldScript);
        });

        if (element) {
            document.querySelectorAll('.sidebar-menu li').forEach(li => li.classList.remove('active'));
            element.classList.add('active');
        }
    })
    .catch(err => area.innerHTML = `<h3 style="color:red; text-align:center;">Lỗi: ${err.message}</h3>`);
}
/* =========================================
   CÁC HÀM XỬ LÝ PHIM (MOVIE)
   ========================================= */
function handleAddMovie(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const btn = form.querySelector('button[type="submit"]');
    const originalText = btn.innerText;

    btn.innerText = "Đang lưu...";
    btn.disabled = true;

    fetch('api/api_add_movie.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            alert(data.message);
            loadContent('movies');
        } else {
            alert('Lỗi: ' + data.message);
        }
    })
    .catch(err => alert('Lỗi kết nối máy chủ.'))
    .finally(() => { btn.innerText = originalText; btn.disabled = false; });
    return false;
}

function handleEditMovie(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const btn = form.querySelector('button[type="submit"]');
    const originalText = btn.innerText;

    btn.innerText = "Đang cập nhật...";
    btn.disabled = true;

    fetch('api/api_edit_movie.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            alert(data.message);
            loadContent('movies'); 
        } else {
            alert('Lỗi: ' + data.message);
        }
    })
    .catch(err => alert('Lỗi kết nối server.'))
    .finally(() => { btn.innerText = originalText; btn.disabled = false; });
    return false;
}

function deleteMovie(id) {
    if (confirm('CẢNH BÁO: Xóa phim không thể hoàn tác. Tiếp tục?')) {
        const formData = new FormData();
        formData.append('id', id);
        fetch('api/api_delete_movie.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                alert(data.message);
                loadContent('movies');
            } else {
                alert('Lỗi: ' + data.message);
            }
        })
        .catch(err => alert('Lỗi kết nối server.'));
    }
}

/* =========================================
   CÁC HÀM XỬ LÝ USER (BẠN ĐANG THIẾU CÁI NÀY)
   ========================================= */
// 1. Mở Modal Thêm/Sửa
function openUserModal(mode, data = null) {
    const modal = document.getElementById('userModal');
    const title = document.getElementById('modalTitle');
    const formAction = document.getElementById('formAction');
    const passField = document.getElementById('passwordField');
    const emailInput = document.getElementById('email');
    const fullNameInput = document.getElementById('fullName'); // Khai báo thêm input họ tên

    document.getElementById('userForm').reset();
    modal.style.display = 'flex';

    if (mode === 'edit' && data) {
        title.innerText = 'Cập nhật thành viên';
        formAction.value = 'update';
        document.getElementById('userId').value = data.id;
        document.getElementById('fullName').value = data.full_name;
        document.getElementById('email').value = data.email;
        document.getElementById('role').value = data.role;
        document.getElementById('isActive').value = data.is_active;

        // KHÓA PHẦN HỌ VÀ TÊN KHI SỬA
        fullNameInput.readOnly = true;
        fullNameInput.style.backgroundColor = '#f1f5f9'; // Đổi màu nền để báo hiệu không thể sửa
        fullNameInput.style.cursor = 'not-allowed';

        passField.style.display = 'none';
        emailInput.readOnly = true;
        emailInput.style.backgroundColor = '#f1f5f9';
    } else {
        title.innerText = 'Thêm thành viên mới';
        formAction.value = 'add';
        
        // MỞ KHÓA HỌ VÀ TÊN KHI THÊM MỚI
        fullNameInput.readOnly = false;
        fullNameInput.style.backgroundColor = 'white';
        fullNameInput.style.cursor = 'text';

        passField.style.display = 'block';
        emailInput.readOnly = false;
        emailInput.style.backgroundColor = 'white';
    }
}

// 2. Gửi Form Xử lý User
function handleUserSubmit(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    const btn = e.target.querySelector('button[type="submit"]');
    const oldText = btn.innerText;
    
    btn.innerText = "Đang lưu...";
    btn.disabled = true;

    fetch('api/api_users.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            alert(data.message);
            document.getElementById('userModal').style.display = 'none';
            loadContent('users');
        } else {
            alert('Lỗi: ' + data.message);
        }
    })
    .catch(err => alert('Lỗi hệ thống!'))
    .finally(() => { btn.innerText = oldText; btn.disabled = false; });
}

// 3. Hàm tìm kiếm User
function searchUser(e) {
    e.preventDefault();
    const keyword = document.getElementById('searchUserConfig').value;
    loadContent('users', null, null, `q=${keyword}`);
}
// Thêm hàm này vào cuối phần <script>
function closeUserModal() {
    document.getElementById('userModal').style.display = 'none';
    document.getElementById('userForm').reset(); // Xóa trắng form để lần sau mở không bị lưu dữ liệu cũ
}

</script>

</body>
</html>