<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db.php';
require_once 'admin_check.php';

// --- 1. XỬ LÝ CÁC HÀNH ĐỘNG (POST) ---

// Thay đổi quyền (Role)
if (isset($_POST['change_role'])) {
    $user_id = $_POST['user_id'];
    $new_role = $_POST['new_role'];
    $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->execute([$new_role, $user_id]);
    header("Location: manage_users.php?msg=Cập nhật quyền thành công");
    exit();
}

// Khóa/Mở khóa tài khoản (is_active)
if (isset($_GET['toggle_active'])) {
    $user_id = $_GET['id'];
    $current_status = $_GET['status'];
    $new_status = ($current_status == 1) ? 0 : 1;
    $stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?");
    $stmt->execute([$new_status, $user_id]);
    header("Location: manage_users.php");
    exit();
}

// Xóa thành viên
if (isset($_GET['delete_id'])) {
    $user_id = $_GET['delete_id'];
    // Không cho phép Admin tự xóa chính mình
    if ($user_id != $_SESSION['user']['id']) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
    }
    header("Location: manage_users.php");
    exit();
}

// --- 2. LẤY DANH SÁCH THÀNH VIÊN ---
$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý thành viên</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; display: flex; margin: 0; }
        .sidebar { width: 250px; background: #2c3e50; color: white; min-height: 100vh; position: fixed; }
        .main { margin-left: 250px; flex: 1; padding: 20px; }
        
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #34495e; color: white; }
        tr:hover { background: #f9f9f9; }

        .badge { padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .bg-admin { background: #ffebee; color: #d32f2f; }
        .bg-user { background: #e8f5e9; color: #2e7d32; }
        .bg-locked { background: #eee; color: #666; text-decoration: line-through; }

        .btn { padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; font-size: 13px; }
        .btn-role { background: #3498db; color: white; }
        .btn-lock { background: #f39c12; color: white; }
        .btn-delete { background: #e74c3c; color: white; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2 style="padding: 20px; text-align:center;">ADMIN</h2>
        <ul style="list-style:none; padding:0;">
            <li style="padding:15px;"><a href="index_admin.php" style="color:white; text-decoration:none;"><i class="fas fa-chart-line"></i> Tổng quan</a></li>
            <li style="padding:15px; background:#34495e;"><a href="manage_users.php" style="color:white; text-decoration:none;"><i class="fas fa-users"></i> Thành viên</a></li>
        </ul>
    </div>

    <div class="main">
        <h1>Quản lý thành viên</h1>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên / Email</th>
                    <th>Vai trò</th>
                    <th>Trạng thái</th>
                    <th>Ngày tham gia</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td>
                        <strong><?= htmlspecialchars($u['full_name']) ?></strong><br>
                        <small style="color:#666;"><?= htmlspecialchars($u['email']) ?></small>
                    </td>
                    <td>
                        <?php if ($u['role'] == 0): ?>
                            <span class="badge bg-admin">Quản trị viên</span>
                        <?php else: ?>
                            <span class="badge bg-user">Thành viên</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= ($u['is_active'] == 1) ? '✅ Hoạt động' : '❌ Đã khóa' ?>
                    </td>
                    <td><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <input type="hidden" name="new_role" value="<?= ($u['role'] == 0) ? 1 : 0 ?>">
                            <button type="submit" name="change_role" class="btn btn-role" title="Đổi quyền">
                                <i class="fas fa-sync"></i>
                            </button>
                        </form>

                        <a href="?toggle_active=1&id=<?= $u['id'] ?>&status=<?= $u['is_active'] ?>" class="btn btn-lock" title="Khóa/Mở khóa">
                            <i class="fas <?= ($u['is_active'] == 1) ? 'fa-lock' : 'fa-unlock' ?>"></i>
                        </a>

                        <?php if ($u['id'] != $_SESSION['user']['id']): ?>
                            <a href="?delete_id=<?= $u['id'] ?>" class="btn btn-delete" onclick="return confirm('Bạn có chắc chắn muốn xóa thành viên này?')" title="Xóa">
                                <i class="fas fa-trash"></i>
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</body>
</html>