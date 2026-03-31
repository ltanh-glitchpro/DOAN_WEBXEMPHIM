<?php
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $account = trim($_POST['email_or_user']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE (email = ? OR full_name = ?) AND auth_provider = 'local' LIMIT 1");
    $stmt->execute([$account, $account]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        
        // --- LOGIC QUAN TRỌNG Ở ĐÂY ---
        // Nếu role là NULL hoặc trống, gán mặc định là 1 (Thành viên)
        // Ngược lại nếu đã có giá trị (0 hoặc 1) thì lấy giá trị đó.
        $user_role = ($user['role'] !== null && $user['role'] !== '') ? (int)$user['role'] : 1;

        $_SESSION['user'] = [
            'id' => $user['id'],
            'full_name' => $user['full_name'],
            'avatar' => $user['avatar'] ?? 'default-avatar.png',
            'role' => $user_role 
        ];
        
        header("Location: index.php");
        exit();
    } else {
        echo "<script>alert('Sai tài khoản hoặc mật khẩu!'); window.location='login_page.php';</script>";
        exit();
    }
}