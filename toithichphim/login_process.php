<?php
// login_process.php
session_start();
require_once 'db.php';

// Nếu đã đăng nhập rồi thì về trang chủ luôn
if (isset($_SESSION['user'])) { 
    header("Location: index.php"); 
    exit(); 
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_or_user = trim($_POST['email_or_user'] ?? '');
    $password      = $_POST['password'] ?? '';

    if (empty($email_or_user) || empty($password)) {
        $_SESSION['error'] = "Vui lòng nhập đầy đủ thông tin!";
        header("Location: index.php");
        exit();
    }

    try {
        // Tìm kiếm người dùng qua Email
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email_or_user]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // 1. KIỂM TRA TRẠNG THÁI TÀI KHOẢN (Chặn người dùng bị khóa)
            if ((int)$user['is_active'] === 0) {
                $_SESSION['error'] = "Tài khoản của bạn đã bị KHÓA. Vui lòng liên hệ Quản trị viên.";
                header("Location: index.php");
                exit();
            }

            // 2. KIỂM TRA MẬT KHẨU
            if (password_verify($password, $user['password'])) {
                
                // Lưu thông tin vào Session
                $_SESSION['user'] = $user;
                $_SESSION['user_id'] = $user['id'];

                // 3. ĐIỀU HƯỚNG DỰA TRÊN QUYỀN (ROLE)
                // -1: Super Admin, 0: Admin -> Vào trang quản trị
                if (in_array((int)$user['role'], [0, -1])) {
                    header("Location: admin/index_admin.php");
                } else {
                    // Mặc định (Member) về trang chủ
                    header("Location: index.php");
                }
                exit();

            } else {
                $_SESSION['error'] = "Mật khẩu không chính xác!";
                header("Location: index.php");
                exit();
            }
        } else {
            $_SESSION['error'] = "Tài khoản không tồn tại!";
            header("Location: index.php");
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Lỗi hệ thống: " . $e->getMessage();
        header("Location: index.php");
        exit();
    }
}