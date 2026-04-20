<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../Services/AuthService.php';

class AuthController extends Controller
{
    public function login(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['auth_modal_open'] = true;
        header('Location: index.php');
        exit();
    }

    public function processLogin(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php');
            exit();
        }

        $authService = new AuthService();
        $result = $authService->attemptLogin(
            $_POST['email'] ?? ($_POST['email_or_user'] ?? ''),
            $_POST['password'] ?? ''
        );

        if (!$result['success']) {
            $_SESSION['auth_error'] = $result['message'];
            $_SESSION['auth_old'] = [
                'email' => trim((string) ($_POST['email'] ?? '')),
            ];
            $_SESSION['auth_modal_open'] = true;
            header('Location: index.php');
            exit();
        }

        $this->storeUserSession($result['user']);
        $_SESSION['auth_success'] = 'Đăng nhập thành công.';

        $redirectPath = in_array((int) ($result['user']['role'] ?? 1), [0, -1], true)
            ? 'admin/index_admin.php'
            : 'index.php';

        header('Location: ' . $redirectPath);
        exit();
    }

    public function showRegister(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (isset($_SESSION['user']['id'])) {
            header('Location: index.php');
            exit();
        }

        $this->render('app/Views/auth/register.php', [
            'registerError' => $_SESSION['register_error'] ?? null,
            'registerSuccess' => $_SESSION['register_success'] ?? null,
            'oldInput' => $_SESSION['register_old'] ?? [],
        ]);

        unset($_SESSION['register_error'], $_SESSION['register_success'], $_SESSION['register_old']);
    }

    public function register(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: register.php');
            exit();
        }

        $authService = new AuthService();
        $result = $authService->register($_POST);

        if (!$result['success']) {
            $_SESSION['register_error'] = $result['message'];
            $_SESSION['register_old'] = [
                'full_name' => trim((string) ($_POST['full_name'] ?? '')),
                'email' => trim((string) ($_POST['email'] ?? '')),
            ];
            header('Location: register.php');
            exit();
        }

        $this->storeUserSession($result['user']);
        $_SESSION['auth_success'] = $result['message'];

        $redirectPath = in_array((int) ($result['user']['role'] ?? 1), [0, -1], true)
            ? 'admin/index_admin.php'
            : 'index.php';

        header('Location: ' . $redirectPath);
        exit();
    }

    public function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }

        session_destroy();
        header('Location: index.php');
        exit();
    }

    private function storeUserSession(array $user): void
    {
        $_SESSION['user'] = $user;
        $_SESSION['user_id'] = $user['id'] ?? null;

        $userId = isset($user['id']) ? (int) $user['id'] : 0;
        if ($userId > 0) {
            if (!isset($_SESSION['user_viewed_movies']) || !is_array($_SESSION['user_viewed_movies'])) {
                $_SESSION['user_viewed_movies'] = [];
            }

            $_SESSION['user_viewed_movies'][$userId] = [];
        }
    }
}
