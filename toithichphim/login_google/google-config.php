<?php

$baseDir = dirname(__DIR__);
if (file_exists($baseDir . '/db.php')) {
    require_once $baseDir . '/db.php';
}

class Google_Client_Lite
{
    private $clientId;
    private $clientSecret;
    private $redirectUri;
    private $scopes = [];

    public function setClientId($id) { $this->clientId = $id; }
    public function setClientSecret($secret) { $this->clientSecret = $secret; }
    public function setRedirectUri($uri) { $this->redirectUri = $uri; }
    public function addScope($scope) { $this->scopes[] = $scope; }

    public function createAuthUrl()
    {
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

    public function fetchAccessTokenWithAuthCode($code)
    {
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

    public function getUserInfo($accessToken)
    {
        $url = 'https://www.googleapis.com/oauth2/v2/userinfo';
        return $this->makeCurlRequest($url, [], $accessToken);
    }

    private function makeCurlRequest($url, $postParams = [], $accessToken = null)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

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

function detectBaseUrl()
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

    if ($scriptName === '') {
        return $scheme . '://' . $host . '/xemphim';
    }

    if (substr($scriptName, -strlen('/login_google/callback.php')) === '/login_google/callback.php') {
        $basePath = dirname(dirname($scriptName));
    } else {
        $basePath = dirname($scriptName);
    }

    $basePath = str_replace('\\', '/', $basePath);
    $basePath = rtrim($basePath, '/');

    if ($basePath === '' || $basePath === '.') {
        $basePath = '';
    }

    return $scheme . '://' . $host . $basePath;
}

$clientID = '1021190295168-vsv0rk0pmnq169f4ru3msve4v8oi1js2.apps.googleusercontent.com';
$clientSecret = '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';
$redirectUri = detectBaseUrl() . '/login_google/callback.php';

$client = new Google_Client_Lite();
$client->setClientId($clientID);
$client->setClientSecret($clientSecret);
$client->setRedirectUri($redirectUri);
$client->addScope('email');
$client->addScope('profile');
