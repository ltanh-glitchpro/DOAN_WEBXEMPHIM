<?php
session_start();
require_once '../../db.php';
header('Content-Type: application/json');

// 1. Kiểm tra quyền truy cập (Chỉ cho phép Super Admin -1 và Admin 0)
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], [0, -1])) {
    echo json_encode(['status' => 'error', 'message' => 'Bạn không có quyền thực hiện hành động này.']);
    exit;
}

$currentUserRole = $_SESSION['user']['role'];
$currentUserId = $_SESSION['user']['id'];
$action = $_POST['action'] ?? '';

try {
    // --- TRƯỜNG HỢP 1: THÊM THÀNH VIÊN MỚI ---
    if ($action === 'add') {
        $name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $pass = $_POST['password'];
        $role = (int)($_POST['role'] ?? 1); // Ép kiểu về số nguyên
        $active = $_POST['is_active'] ?? 1;

        // KIỂM TRA BẢO MẬT: Admin (0) không được phép tạo Super Admin (-1) hoặc Admin (0)
        if ($currentUserRole == 0 && $role <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Bạn chỉ có quyền tạo tài khoản Thành viên.']);
            exit;
        }

        // ... (Giữ nguyên logic kiểm tra Email và Hash mật khẩu của bạn) ...
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->rowCount() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'Email này đã tồn tại.']);
            exit;
        }

        $hashed_pass = password_hash($pass, PASSWORD_DEFAULT);
        $avatar = "https://ui-avatars.com/api/?name=" . urlencode($name) . "&background=random";

        $sql = "INSERT INTO users (full_name, email, password, role, is_active, avatar_url, auth_provider) 
                VALUES (?, ?, ?, ?, ?, ?, 'local')";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$name, $email, $hashed_pass, $role, $active, $avatar]);

        echo json_encode(['status' => 'success', 'message' => 'Đã thêm thành viên thành công!']);
    }

    // --- TRƯỜNG HỢP 2: CẬP NHẬT ---
    elseif ($action === 'update') {
        $id = $_POST['id'];
        $newRole = (int)$_POST['role'];
        $active = $_POST['is_active'];

        // 1. Không cho phép tự sửa chính mình
        if ($id == $currentUserId) {
            echo json_encode(['status' => 'error', 'message' => 'Không thể tự sửa quyền của chính mình.']);
            exit;
        }

        // 2. LẤY THÔNG TIN CỦA ĐỐI TƯỢNG BỊ SỬA TRONG DB
        $stmtTarget = $conn->prepare("SELECT role FROM users WHERE id = ?");
        $stmtTarget->execute([$id]);
        $target = $stmtTarget->fetch();

        if (!$target) {
            echo json_encode(['status' => 'error', 'message' => 'Người dùng không tồn tại.']);
            exit;
        }

        $targetCurrentRole = $target['role'];

        // --- KIỂM TRA QUYỀN HẠN (CỐT LÕI) ---
        if ($currentUserRole == 0) {
            // Nếu là Admin thường: 
            // - Không được sửa người có role <= 0 (Admin khác hoặc Super Admin)
            // - Không được nâng cấp ai đó lên role <= 0
            if ($targetCurrentRole <= 0 || $newRole <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Bạn không có quyền tác động đến tài khoản Quản trị viên khác.']);
                exit;
            }
        }
        
        // Nếu là Super Admin (-1): Có toàn quyền, không cần kiểm tra thêm

        $sql = "UPDATE users SET role = ?, is_active = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$newRole, $active, $id]);

        echo json_encode(['status' => 'success', 'message' => 'Cập nhật thành công!']);
    }
    
    else {
        echo json_encode(['status' => 'error', 'message' => 'Hành động không hợp lệ.']);
    }

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
?>