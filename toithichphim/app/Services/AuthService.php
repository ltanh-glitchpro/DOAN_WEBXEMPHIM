<?php

require_once __DIR__ . '/../Repositories/UserRepository.php';

class AuthService
{
    private $userRepository;

    public function __construct()
    {
        $this->userRepository = new UserRepository();
    }

    public function attemptLogin(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        $password = (string) $password;

        if ($email === '' || $password === '') {
            return ['success' => false, 'message' => 'Vui lòng nhập đầy đủ email và mật khẩu.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Email không hợp lệ.'];
        }

        $user = $this->userRepository->findByEmail($email);
        if (!$user) {
            return ['success' => false, 'message' => 'Tài khoản không tồn tại.'];
        }

        if ((int) ($user['is_active'] ?? 1) !== 1) {
            return ['success' => false, 'message' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.'];
        }

        if (empty($user['password'])) {
            $provider = $user['auth_provider'] ?? 'google';
            if ($provider === 'google') {
                return [
                    'success' => false,
                    'message' => 'Email này đang dùng đăng nhập Google. Hãy đăng nhập bằng Google hoặc tạo mật khẩu ở trang đăng ký.',
                ];
            }

            return ['success' => false, 'message' => 'Tài khoản này chưa có mật khẩu để đăng nhập.'];
        }

        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Mật khẩu không chính xác.'];
        }

        return ['success' => true, 'user' => $user];
    }

    public function register(array $payload): array
    {
        $fullName = trim((string) ($payload['full_name'] ?? ''));
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $password = (string) ($payload['password'] ?? '');
        $confirmPassword = (string) ($payload['confirm_password'] ?? '');

        if ($fullName === '' || $email === '' || $password === '' || $confirmPassword === '') {
            return ['success' => false, 'message' => 'Vui lòng nhập đầy đủ thông tin đăng ký.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Email không hợp lệ.'];
        }

        if (strlen($fullName) < 2) {
            return ['success' => false, 'message' => 'Họ tên phải có ít nhất 2 ký tự.'];
        }

        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Mật khẩu phải có ít nhất 6 ký tự.'];
        }

        if ($password !== $confirmPassword) {
            return ['success' => false, 'message' => 'Xác nhận mật khẩu không khớp.'];
        }

        $existingUser = $this->userRepository->findByEmail($email);
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        if ($existingUser) {
            if ((int) ($existingUser['is_active'] ?? 1) !== 1) {
                return ['success' => false, 'message' => 'Tài khoản với email này đang bị khóa.'];
            }

            if (!empty($existingUser['password'])) {
                return ['success' => false, 'message' => 'Email này đã tồn tại. Vui lòng đăng nhập.'];
            }

            $this->userRepository->updatePasswordById((int) $existingUser['id'], $passwordHash);
            $user = $this->userRepository->findByEmail($email);

            return [
                'success' => true,
                'user' => $user,
                'message' => 'Tài khoản đã được bổ sung mật khẩu. Bạn đã đăng nhập thành công.',
            ];
        }

        $avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($fullName) . '&background=random';
        $userId = $this->userRepository->createLocalUser([
            'email' => $email,
            'password' => $passwordHash,
            'full_name' => $fullName,
            'role' => 1,
            'avatar_url' => $avatarUrl,
        ]);

        $user = $this->userRepository->getById($userId);

        return [
            'success' => true,
            'user' => $user,
            'message' => 'Đăng ký thành công. Bạn đã được đăng nhập vào hệ thống.',
        ];
    }
}
