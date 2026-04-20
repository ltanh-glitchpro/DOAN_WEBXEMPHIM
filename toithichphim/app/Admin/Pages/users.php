<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../../db.php';

$keyword = $_GET['q'] ?? '';
$currentUser = $_SESSION['user']; // Lấy thông tin admin đang đăng nhập

// Cập nhật SQL: Ưu tiên Role Super Admin (-1) lên đầu, sau đó đến Admin (0) và Member (1)
$sql = "SELECT * FROM users 
        WHERE full_name LIKE ? OR email LIKE ? 
        ORDER BY role ASC, is_active DESC, id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute(["%$keyword%", "%$keyword%"]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="card-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <h3><i class="fas fa-users-cog"></i> Quản lý Thành viên (<?= count($users) ?>)</h3>
    </div>

<div style="overflow-x: auto;">
    <table>
        <thead>
            <tr>
                <th style="width: 50px; text-align: center;">STT</th>
                <th>Avatar</th>
                <th>Thông tin</th>
                <th>Vai trò</th>
                <th>Trạng thái</th>
                <th style="text-align: center;">Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php $stt = 1; ?>
            <?php foreach ($users as $u): ?>
                <?php
                    // Xử lý ảnh đại diện (giữ nguyên logic của bạn)
                    $userAvatar = $u['avatar_url'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($u['full_name']);
                    if (!empty($u['avatar_url']) && !filter_var($u['avatar_url'], FILTER_VALIDATE_URL)) {
                        $userAvatar = '../' . $u['avatar_url'];
                    }

                    // --- [LOGIC KIỂM TRA QUYỀN HÀNH ĐỘNG] ---
                    $canEdit = false;
                    
                    // 1. Không bao giờ tự sửa/khóa chính mình ở đây
                    if ($u['id'] != $currentUser['id']) {
                        if ($currentUser['role'] == -1) {
                            // Super Admin có quyền sửa TẤT CẢ mọi người
                            $canEdit = true;
                        } elseif ($currentUser['role'] == 0) {
                            // Admin thường chỉ được sửa những người có role > 0 (tức là Member)
                            // Không thể sửa Admin (0) hoặc Super Admin (-1)
                            if ($u['role'] > 0) {
                                $canEdit = true;
                            }
                        }
                    }
                ?>
                <tr style="<?= $u['is_active'] == 0 ? 'opacity: 0.6; background: #fafafa;' : '' ?>">
                    <td style="text-align: center;"><?= $stt++ ?></td>
                    <td>
                        <img src="<?= htmlspecialchars($userAvatar) ?>" style="width: 35px; height: 35px; border-radius: 50%; object-fit: cover;">
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($u['full_name']) ?></strong><br>
                        <small style="color: #7f8c8d;"><?= htmlspecialchars($u['email']) ?></small>
                    </td>
                    <td>
                        <?php if ($u['role'] == -1): ?>
                            <span class="badge" style="background: #8e44ad; color: #fff;"><i class="fas fa-crown"></i> Super Admin</span>
                        <?php elseif ($u['role'] == 0): ?>
                            <span class="badge" style="background: #e74c3c;">Admin</span>
                        <?php else: ?>
                            <span class="badge" style="background: #3498db;">Member</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($u['is_active'] == 1): ?>
                            <span style="color: #2ecc71; font-weight: bold;"><i class="fas fa-check-circle"></i> Hoạt động</span>
                        <?php else: ?>
                            <span style="color: #e74c3c; font-weight: bold;"><i class="fas fa-lock"></i> Đã khóa</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align: center;">
                        <?php if ($canEdit): ?>
                            <button onclick='openUserModal("edit", <?= json_encode($u, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' 
                                    class="btn btn-orange">
                                <i class="fas fa-edit"></i> Cập nhật
                            </button>
                        <?php elseif ($u['id'] == $currentUser['id']): ?>
                            <small style="color: #95a5a6; font-style: italic;">(Tài khoản của bạn)</small>
                        <?php else: ?>
                            <span title="Bạn không có quyền quản lý tài khoản này">
                                <i class="fas fa-shield-alt" style="color: #bdc3c7;"></i>
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
