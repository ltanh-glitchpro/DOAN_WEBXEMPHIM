<?php if (false) { 
// 1. Khởi động Session và kết nối Database
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php'; 

// 2. Kiểm tra quyền truy cập (Bảo vệ trang)
if (isset($_SESSION['user']['id'])) {
    $user_id = $_SESSION['user']['id']; 
} else {
    header("Location: index.php");
    exit;
}

// ==========================================
// 3. XỬ LÝ CÁC YÊU CẦU AJAX (POST)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    
    // Xử lý cập nhật Biệt danh
    if ($_POST['action'] === 'update_nickname') {
        $nickname = strip_tags(trim($_POST['nickname']));
        if (!empty($nickname)) {
            $stmt = $conn->prepare("UPDATE users SET biet_danh = ? WHERE id = ?");
            $stmt->execute([$nickname, $user_id]);
            
            // Cập nhật Session để Header đổi tên ngay lập tức
            $_SESSION['user']['biet_danh'] = $nickname; 
            echo "Thành công";
        }
        exit;
    }

    // Xử lý cập nhật Châm ngôn
    if ($_POST['action'] === 'update_quote') {
        $quote = strip_tags(trim($_POST['quote']));
        $stmt = $conn->prepare("UPDATE users SET cham_ngon = ? WHERE id = ?");
        $stmt->execute([$quote, $user_id]);
        
        // Đồng bộ vào Session
        $_SESSION['user']['cham_ngon'] = $quote;
        echo "Thành công";
        exit;
    }
}

// ==========================================
// 4. XỬ LÝ TẢI ẢNH ĐẠI DIỆN (AVATAR)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['avatar_file'])) {
    $target_dir = "uploads/avatars/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    // Tạo tên file an toàn và duy nhất
    $file_ext = pathinfo($_FILES["avatar_file"]["name"], PATHINFO_EXTENSION);
    $file_name = time() . "_" . $user_id . "." . $file_ext;
    $target_file = $target_dir . $file_name;

    // Kiểm tra định dạng ảnh
    $allow_types = ['jpg', 'png', 'jpeg', 'gif'];
    if (in_array(strtolower($file_ext), $allow_types)) {
        if (move_uploaded_file($_FILES["avatar_file"]["tmp_name"], $target_file)) {
            // Lưu đường dẫn vào Database
            $stmt = $conn->prepare("UPDATE users SET avatar_url = ? WHERE id = ?");
            $stmt->execute([$target_file, $user_id]);
            
            // Cập nhật Session để Header đổi ảnh ngay lập tức
            $_SESSION['user']['avatar_url'] = $target_file;
            
            echo "<script>alert('Cập nhật Avatar thành công!'); window.location.href='thongtin.php';</script>";
            exit;
        }
    } else {
        echo "<script>alert('Chỉ chấp nhận file ảnh (jpg, png, jpeg, gif)!');</script>";
    }
}

// ==========================================
// 5. LẤY DỮ LIỆU MỚI NHẤT ĐỂ HIỂN THỊ
// ==========================================
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Logic hiển thị Avatar ưu tiên
$current_avatar = !empty($user['avatar_url']) ? $user['avatar_url'] : 'https://dummyimage.com/150x150/333/fff.png&text=Avatar';
$current_nickname = !empty($user['biet_danh']) ? $user['biet_danh'] : $user['full_name'];
$current_quote = !empty($user['cham_ngon']) ? $user['cham_ngon'] : 'Chưa có châm ngôn.';
} ?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ Sơ Cá Nhân - <?= htmlspecialchars($current_nickname) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="index.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #151515; color: #fff; margin: 0; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px 15px; }
        .page-title { color: #ff4757; font-size: 1.2rem; text-transform: uppercase; border-bottom: 2px solid #ff4757; display: inline-block; padding-bottom: 5px; margin-bottom: 25px; font-weight: 700; }
        
        .profile-wrapper { display: flex; gap: 20px; align-items: flex-start; }
        
        /* Sidebar trái */
        .profile-sidebar { width: 300px; background-color: #222; border-radius: 8px; padding: 30px 20px; text-align: center; box-shadow: 0 4px 10px rgba(0,0,0,0.3); flex-shrink: 0; }
        .avatar-container { width: 150px; height: 150px; margin: 0 auto 15px; border-radius: 50%; overflow: hidden; border: 3px solid #333; background: #000; position: relative; }
        .avatar-container img { width: 100%; height: 100%; object-fit: cover; }
        .btn-change-avatar { background-color: #4cd137; color: #fff; border: none; padding: 8px 15px; border-radius: 4px; font-size: 0.8rem; font-weight: bold; cursor: pointer; text-transform: uppercase; margin-bottom: 20px; transition: 0.3s; width: 100%; }
        .btn-change-avatar:hover { background-color: #44bd32; transform: translateY(-2px); }
        .profile-name { font-size: 1.3rem; font-weight: 700; margin: 0 0 5px 0; color: #ff4757; }
        .profile-rank { font-size: 0.85rem; color: #747d8c; margin-bottom: 20px; display: block; }
        .profile-quote-box { background-color: #1e272e; border-left: 4px solid #0fb9b1; padding: 15px; border-radius: 4px; margin-top: 20px; text-align: left; }
        .profile-quote-box i { color: #0fb9b1; font-size: 1rem; margin-bottom: 8px; display: block; }

        /* Nội dung chính bên phải */
        .profile-main { flex-grow: 1; background-color: #222; border-radius: 8px; padding: 30px; box-shadow: 0 4px 10px rgba(0,0,0,0.3); }
        .form-group { margin-bottom: 25px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 10px; color: #dfe4ea; font-size: 0.9rem; }
        .input-group { display: flex; background-color: #fff; border-radius: 4px; overflow: hidden; border: 2px solid transparent; transition: 0.3s; }
        .input-group input { flex-grow: 1; border: none; padding: 12px 15px; font-size: 1rem; outline: none; color: #333; font-weight: 500; }
        .input-group input[readonly] { background-color: #f9f9f9; color: #666; }
        .btn-blue { background-color: #48dbfb; color: #fff; border: none; padding: 0 20px; font-weight: 600; cursor: pointer; transition: 0.3s; }
        .btn-blue:hover { background-color: #0abde3; }
        .tu-vi-box { background-color: #111; color: #f1c40f; padding: 15px; border-radius: 4px; font-family: 'Courier New', monospace; font-size: 1.2rem; border: 1px solid #333; font-weight: bold; }
        textarea.form-control { width: 100%; background-color: #fff; border: none; border-radius: 4px; padding: 15px; font-size: 1rem; min-height: 120px; outline: none; box-sizing: border-box; font-family: inherit; }
        
        @media (max-width: 768px) { .profile-wrapper { flex-direction: column; } .profile-sidebar { width: 100%; } }
    </style>
</head>
<body>

    <?php include 'header.php'; ?>

    <main class="container">
        <h2 class="page-title">Hồ Sơ Tu Luyện</h2>

        <div class="profile-wrapper">
            <div class="profile-sidebar">
                <div class="avatar-container">
                    <img id="avatar-img" src="<?= htmlspecialchars($current_avatar) ?>" alt="Avatar" onerror="this.src='https://dummyimage.com/150x150/333/fff.png&text=Avatar';">
                </div>
                
                <form action="" method="POST" enctype="multipart/form-data" id="form-upload-avatar">
                    <input type="file" name="avatar_file" id="input-avatar-file" accept="image/*" style="display: none;" onchange="document.getElementById('form-upload-avatar').submit();">
                    <button type="button" class="btn-change-avatar" onclick="document.getElementById('input-avatar-file').click();">
                        <i class="fas fa-camera"></i> Thay Đổi Ảnh
                    </button>
                </form>
                
                <h3 id="display-name" class="profile-name"><?= htmlspecialchars($current_nickname) ?></h3>
                <span class="profile-rank"><i class="fas fa-leaf"></i> Phàm Nhân</span>

                <div class="profile-quote-box">
                    <i class="fas fa-quote-left"></i>
                    <div id="display-quote" style="font-size: 0.9rem; color: #d1d8e0; font-style: italic; line-height: 1.5;">
                        <?= htmlspecialchars($current_quote) ?>
                    </div>
                </div>
            </div>

            <div class="profile-main">
                <div class="form-group">
                    <label><i class="fas fa-user-tag"></i> Biệt danh đạo hiệu:</label>
                    <div class="input-group" id="group-nickname">
                        <input type="text" id="input-nickname" value="<?= htmlspecialchars($current_nickname) ?>" readonly>
                        <button id="btn-nickname" class="btn-blue">Đổi Biệt Danh</button>
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-republican"></i> Cấp bậc tu vi:</label>
                    <div class="tu-vi-box">0 / 21 Tập Phim</div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-pen-nib"></i> Châm ngôn sống:</label>
                    <textarea id="input-quote" class="form-control" placeholder="Bạn đang nghĩ gì..."><?= htmlspecialchars($user['cham_ngon'] ?? '') ?></textarea>
                    <button id="btn-save-quote" class="btn-change-avatar" style="margin-top: 15px; width: auto; padding: 12px 30px;">
                        <i class="fas fa-save"></i> Lưu Châm Ngôn
                    </button>
                </div>
            </div>
        </div>
    </main>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        
        // --- 1. XỬ LÝ ĐỔI BIỆT DANH ---
        const btnNickname = document.getElementById('btn-nickname');
        const inputNickname = document.getElementById('input-nickname');
        const displayName = document.getElementById('display-name');

        if (btnNickname) {
            btnNickname.addEventListener('click', function() {
                if (this.innerText === 'Đổi Biệt Danh') {
                    inputNickname.removeAttribute('readonly');
                    inputNickname.style.backgroundColor = "#fff";
                    inputNickname.focus();
                    this.innerText = 'Lưu Lại';
                    this.style.backgroundColor = '#4cd137';
                } else {
                    let newNickname = inputNickname.value.trim();
                    if(newNickname === "") return alert("Vui lòng không để trống đạo hiệu!");

                    // Gửi dữ liệu AJAX
                    let formData = new FormData();
                    formData.append('action', 'update_nickname');
                    formData.append('nickname', newNickname);

                    fetch('', { method: 'POST', body: formData })
                        .then(res => res.text())
                        .then(data => {
                            inputNickname.setAttribute('readonly', true);
                            inputNickname.style.backgroundColor = "#f9f9f9";
                            this.innerText = 'Đổi Biệt Danh';
                            this.style.backgroundColor = '#48dbfb';
                            if(displayName) displayName.innerText = newNickname;
                            alert('Đạo hiệu đã được cập nhật!');
                        })
                        .catch(err => alert("Lỗi kết nối máy chủ!"));
                }
            });
        }

        // --- 2. XỬ LÝ LƯU CHÂM NGÔN ---
        const btnSaveQuote = document.getElementById('btn-save-quote');
        const inputQuote = document.getElementById('input-quote');
        const displayQuote = document.getElementById('display-quote');

        if (btnSaveQuote) {
            btnSaveQuote.addEventListener('click', function() {
                let newQuote = inputQuote.value.trim();
                
                let formData = new FormData();
                formData.append('action', 'update_quote');
                formData.append('quote', newQuote);

                fetch('', { method: 'POST', body: formData })
                    .then(res => res.text())
                    .then(data => {
                        if(displayQuote) displayQuote.innerText = newQuote || "Chưa có châm ngôn.";
                        alert('Tâm đắc đã được lưu lại!');
                    })
                    .catch(err => alert("Lỗi không thể lưu châm ngôn!"));
            });
        }
    });
    </script>
</body>
</html>
