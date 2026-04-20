<?php
// admin/pages/dashboard.php
require_once __DIR__ . '/../../../db.php';

// 1. Khởi tạo giá trị mặc định
$u_count = 0;
$m_count = 0;
$c_count = 0;
$v_count = 0; // Thêm biến đếm view
$recent_users = [];

try {
    // 2. Thống kê
    $u_count = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn() ?: 0;
    
    // Check bảng phim
    $check_phim = $conn->query("SHOW TABLES LIKE 'phim'")->rowCount();
    if ($check_phim > 0) {
        $m_count = $conn->query("SELECT COUNT(*) FROM phim")->fetchColumn() ?: 0;
        // Tính tổng lượt xem (Thêm cái này để lấp đầy ô trống thứ 4)
        $v_count = $conn->query("SELECT SUM(luot_xem) FROM phim")->fetchColumn() ?: 0;
    }

    // Check bảng comments
    $check_comments = $conn->query("SHOW TABLES LIKE 'comments'")->rowCount();
    if ($check_comments > 0) {
        $c_count = $conn->query("SELECT COUNT(*) FROM comments")->fetchColumn() ?: 0;
    }

    // Lấy 5 user mới nhất
    $recent_users = $conn->query("SELECT * FROM users ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) { }
?>

<div class="card-stats">
    <div class="stat-box" style="border-color: #3498db;">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <div>
                <span style="color:#7f8c8d; font-size:0.85rem; font-weight:700;">THÀNH VIÊN</span>
                <h2 style="font-size:1.8rem; color:#2c3e50; margin-top:5px;"><?= number_format($u_count) ?></h2>
            </div>
            <i class="fas fa-users" style="font-size:2.5rem; color:#3498db; opacity:0.2;"></i>
        </div>
    </div>

    <div class="stat-box" style="border-color: #e67e22;">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <div>
                <span style="color:#7f8c8d; font-size:0.85rem; font-weight:700;">PHIM</span>
                <h2 style="font-size:1.8rem; color:#2c3e50; margin-top:5px;"><?= number_format($m_count) ?></h2>
            </div>
            <i class="fas fa-film" style="font-size:2.5rem; color:#e67e22; opacity:0.2;"></i>
        </div>
    </div>

    <div class="stat-box" style="border-color: #2ecc71;">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <div>
                <span style="color:#7f8c8d; font-size:0.85rem; font-weight:700;">LƯỢT XEM</span>
                <h2 style="font-size:1.8rem; color:#2c3e50; margin-top:5px;"><?= number_format($v_count) ?></h2>
            </div>
            <i class="fas fa-eye" style="font-size:2.5rem; color:#2ecc71; opacity:0.2;"></i>
        </div>
    </div>

    <div class="stat-box" style="border-color: #9b59b6;">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <div>
                <span style="color:#7f8c8d; font-size:0.85rem; font-weight:700;">BÌNH LUẬN</span>
                <h2 style="font-size:1.8rem; color:#2c3e50; margin-top:5px;"><?= number_format($c_count) ?></h2>
            </div>
            <i class="fas fa-comments" style="font-size:2.5rem; color:#9b59b6; opacity:0.2;"></i>
        </div>
    </div>
</div>

<div class="table-responsive">
    <div style="padding: 20px; border-bottom: 1px solid #eee;">
        <h3 style="margin: 0; color: #2c3e50; font-size: 1.1rem;"><i class="fas fa-user-plus"></i> Thành viên mới gia nhập</h3>
    </div>
    <table>
        <thead>
            <tr>
                <th style="padding-left: 25px;">Tên</th>
                <th>Email</th>
                <th>Ngày đăng ký</th>
                <th>Trạng thái</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($recent_users)): ?>
                <?php foreach($recent_users as $u): ?>
                <?php
                    // --- [XỬ LÝ ĐƯỜNG DẪN AVATAR ĐỒNG BỘ] ---
                    $userAvatar = $u['avatar_url'] ?? '';
                    if (empty($userAvatar)) {
                        $userAvatar = 'https://ui-avatars.com/api/?name=' . urlencode($u['full_name'] ?? 'U') . '&background=random';
                    } elseif (!filter_var($userAvatar, FILTER_VALIDATE_URL) && strpos($userAvatar, 'ui-avatars') === false) {
                        $userAvatar = '../' . $userAvatar; 
                    }
                ?>
                <tr>
                    <td style="padding-left: 25px;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <img src="<?= htmlspecialchars($userAvatar) ?>" style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover; background: #fff;">
                            <b><?= htmlspecialchars($u['full_name'] ?? 'No Name') ?></b>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td>
                        <?php 
                            // Xử lý ngày tháng an toàn, nếu không có created_at thì hiển thị N/A
                            echo !empty($u['created_at']) ? date('d/m/Y', strtotime($u['created_at'])) : 'N/A'; 
                        ?>
                    </td>
                    <td>
                        <?php if(($u['is_active'] ?? 1) == 1): ?>
                            <span class="badge" style="background: #10b981;">Hoạt động</span>
                        <?php else: ?>
                            <span class="badge" style="background: #ef4444;">Bị khóa</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align: center; padding: 20px;">Chưa có dữ liệu.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
