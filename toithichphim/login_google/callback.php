<?php
// login_google/callback.php

// 1. QUAN TRỌNG NHẤT: Khởi tạo session ngay dòng đầu tiên
session_start();

// Gọi file config (nơi chứa class Google_Client_Lite tự viết)
require_once __DIR__ . '/google-config.php';

function resolveRoleByEmail($email, $defaultRole = 1) {
    $email = strtolower(trim((string) $email));
    $adminEmails = [
        'jackmian2008@gmail.com' => 0,
    ];

    return $adminEmails[$email] ?? $defaultRole;
}

if (isset($_GET['code'])) {
    try {
        // --- PHẦN SỬA ĐỔI CHO KHỚP VỚI CLASS TỰ VIẾT ---
        
        // 1. Lấy Token (Dùng hàm của Google_Client_Lite)
        $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
        
        // Kiểm tra lỗi
        if (isset($token['error'])) {
            throw new Exception("Lỗi xác thực Google: " . ($token['error_description'] ?? $token['error']));
        }
        
        if (!isset($token['access_token'])) {
             throw new Exception("Không lấy được Access Token từ Google.");
        }

        // 2. Lấy thông tin User (Dùng hàm getUserInfo của Google_Client_Lite)
        $google_info = $client->getUserInfo($token['access_token']);

        if (!$google_info || !isset($google_info['id'])) {
            throw new Exception("Không lấy được thông tin người dùng.");
        }

        // Gán biến cho gọn
        $g_id    = $google_info['id'];
        $g_email = $google_info['email'];
        $g_name  = $google_info['name'];
        $g_pic   = $google_info['picture'];

        // --- KẾT NỐI DATABASE VÀ KIỂM TRA USER ---
        
        // Kiểm tra user đã tồn tại chưa
        $stmt = $conn->prepare("SELECT * FROM users WHERE google_id = ? OR email = ?");
        $stmt->execute([$g_id, $g_email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // ========================================================
            // [QUAN TRỌNG] CHẶN ĐĂNG NHẬP NẾU TÀI KHOẢN BỊ KHÓA
            // ========================================================
            if ($user['is_active'] == 0) {
                $_SESSION['error'] = "Tài khoản Google này đã bị KHÓA trong hệ thống.";
                header("Location: ../index.php");
                exit();
            }
            // ========================================================

            // --- TRƯỜNG HỢP 1: ĐÃ CÓ TÀI KHOẢN ---
            // Cập nhật thông tin mới nhất
            $resolvedRole = resolveRoleByEmail($g_email, isset($user['role']) && $user['role'] !== null ? (int) $user['role'] : 1);

            $sql = "UPDATE users SET full_name = ?, avatar_url = ?, google_id = ?, auth_provider = 'google', role = ? WHERE id = ?";
            $update = $conn->prepare($sql);
            $update->execute([$g_name, $g_pic, $g_id, $resolvedRole, $user['id']]);
            
            // Cập nhật session
            $user['full_name'] = $g_name;
            $user['avatar_url'] = $g_pic;
            $user['auth_provider'] = 'google'; 
            
            // Đảm bảo role không null
            $user['role'] = $resolvedRole;
            
            $_SESSION['user'] = $user;

        } else {
            // --- TRƯỜNG HỢP 2: NGƯỜI DÙNG MỚI ---
            // Tạo mới user
            $resolvedRole = resolveRoleByEmail($g_email, 1);

            $sql = "INSERT INTO users (google_id, email, full_name, avatar_url, auth_provider, is_active, role) 
                    VALUES (?, ?, ?, ?, 'google', 1, ?)";
            $insert = $conn->prepare($sql);
            $insert->execute([$g_id, $g_email, $g_name, $g_pic, $resolvedRole]);
            
            $new_id = $conn->lastInsertId();
            
            // Lưu Session
            $_SESSION['user'] = [
                'id' => $new_id, 
                'full_name' => $g_name, 
                'avatar_url' => $g_pic,
                'email' => $g_email,
                'role' => $resolvedRole,
                'auth_provider' => 'google'
            ];
        }

        // Chuyển hướng về trang chủ
        header("Location: ../index.php");
        exit();

    } catch (Exception $e) {
        die("Lỗi hệ thống: " . $e->getMessage());
    }
} else {
    // Nếu truy cập trực tiếp
    header("Location: ../index.php");
    exit();
}
?>
