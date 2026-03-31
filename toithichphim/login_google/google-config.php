<?php
// FILE: login_google/google-config.php

// 1. Kết nối Database (Giữ nguyên logic của bạn)
// Dùng dirname để tìm về thư mục gốc toithichphim
$baseDir = dirname(__DIR__); 
if (file_exists($baseDir . '/db.php')) {
    require_once $baseDir . '/db.php';
}

// 2. Class giả lập Google Client (Thay thế thư viện Vendor)
// Class này dùng cURL có sẵn trong PHP để gọi Google API
class Google_Client_Lite {
    private $clientId;
    private $clientSecret;
    private $redirectUri;
    private $scopes = [];

    public function setClientId($id) { $this->clientId = $id; }
    public function setClientSecret($secret) { $this->clientSecret = $secret; }
    public function setRedirectUri($uri) { $this->redirectUri = $uri; }
    public function addScope($scope) { $this->scopes[] = $scope; }

    // Tạo đường dẫn đăng nhập
    public function createAuthUrl() {
        $params = [
            'response_type' => 'code',
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'scope' => implode(' ', $this->scopes),
            'access_type' => 'online',
            'prompt' => 'select_account'
        ];
        return 'https://accounts.google.com/o/oauth2/auth?' . http_build_query($params);
    }

    // Hàm lấy Token từ Code (Thay thế fetchAccessTokenWithAuthCode)
    public function fetchAccessTokenWithAuthCode($code) {
        $url = 'https://oauth2.googleapis.com/token';
        $params = [
            'code' => $code,
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri' => $this->redirectUri,
            'grant_type' => 'authorization_code'
        ];

        return $this->makeCurlRequest($url, $params);
    }

    // Hàm lấy thông tin User (Thay thế oauth2->userinfo->get())
    public function getUserInfo($accessToken) {
        $url = 'https://www.googleapis.com/oauth2/v2/userinfo';
        return $this->makeCurlRequest($url, [], $accessToken);
    }

    // Hàm hỗ trợ gọi cURL
    private function makeCurlRequest($url, $postParams = [], $accessToken = null) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Tắt check SSL để chạy localhost không lỗi
        
        if (!empty($postParams)) {
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postParams));
        }

        if ($accessToken) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
        }

        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
    }
}

// 3. Cấu hình (Thông tin cũ của bạn)
$clientID = '1021190295168-vsv0rk0pmnq169f4ru3msve4v8oi1js2.apps.googleusercontent.com';
$clientSecret = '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';
$redirectUri = 'http://localhost/doan2/toithichphim/login_google/callback.php';

// 4. Khởi tạo Client (Giống hệt cách gọi cũ để không phải sửa nhiều)
$client = new Google_Client_Lite();
$client->setClientId($clientID);
$client->setClientSecret($clientSecret);
$client->setRedirectUri($redirectUri);
$client->addScope("email");
$client->addScope("profile");

// Biến $client này sẽ được header.php hoặc callback.php sử dụng
?>