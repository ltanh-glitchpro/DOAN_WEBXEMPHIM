<?php

require_once __DIR__ . '/../../db.php';

class UserRepository
{
    public function findByEmail(string $email)
    {
        global $conn;

        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getById($userId)
    {
        global $conn;

        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateNickname($userId, $nickname)
    {
        global $conn;

        $stmt = $conn->prepare("UPDATE users SET biet_danh = ? WHERE id = ?");
        return $stmt->execute([$nickname, $userId]);
    }

    public function updateQuote($userId, $quote)
    {
        global $conn;

        $stmt = $conn->prepare("UPDATE users SET cham_ngon = ? WHERE id = ?");
        return $stmt->execute([$quote, $userId]);
    }

    public function updateAvatarUrl($userId, $avatarUrl)
    {
        global $conn;

        $stmt = $conn->prepare("UPDATE users SET avatar_url = ? WHERE id = ?");
        return $stmt->execute([$avatarUrl, $userId]);
    }

    public function createLocalUser(array $data): int
    {
        global $conn;

        $stmt = $conn->prepare(
            "INSERT INTO users (google_id, email, password, full_name, role, avatar_url, auth_provider, is_active)
             VALUES (NULL, ?, ?, ?, ?, ?, 'local', 1)"
        );
        $stmt->execute([
            $data['email'],
            $data['password'],
            $data['full_name'],
            $data['role'] ?? 1,
            $data['avatar_url'] ?? null,
        ]);

        return (int) $conn->lastInsertId();
    }

    public function updatePasswordById(int $userId, string $passwordHash): bool
    {
        global $conn;

        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        return $stmt->execute([$passwordHash, $userId]);
    }
}
