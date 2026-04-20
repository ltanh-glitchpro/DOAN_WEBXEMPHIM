<?php

require_once __DIR__ . '/../Repositories/UserRepository.php';
require_once __DIR__ . '/../Repositories/FavoriteRepository.php';

class ProfileService
{
    private $userRepository;
    private $favoriteRepository;

    public function __construct()
    {
        $this->userRepository = new UserRepository();
        $this->favoriteRepository = new FavoriteRepository();
    }

    public function handleProfileRequest($userId)
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
            if ($_POST['action'] === 'update_nickname') {
                $nickname = strip_tags(trim($_POST['nickname']));
                if (!empty($nickname)) {
                    $this->userRepository->updateNickname($userId, $nickname);
                    $_SESSION['user']['biet_danh'] = $nickname;
                    echo "Thành công";
                }
                exit;
            }

            if ($_POST['action'] === 'update_quote') {
                $quote = strip_tags(trim($_POST['quote']));
                $this->userRepository->updateQuote($userId, $quote);
                $_SESSION['user']['cham_ngon'] = $quote;
                echo "Thành công";
                exit;
            }
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['avatar_file'])) {
            $targetDir = "uploads/avatars/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }

            $fileExt = pathinfo($_FILES["avatar_file"]["name"], PATHINFO_EXTENSION);
            $fileName = time() . "_" . $userId . "." . $fileExt;
            $targetFile = $targetDir . $fileName;
            $allowTypes = ['jpg', 'png', 'jpeg', 'gif'];

            if (in_array(strtolower($fileExt), $allowTypes)) {
                if (move_uploaded_file($_FILES["avatar_file"]["tmp_name"], $targetFile)) {
                    $this->userRepository->updateAvatarUrl($userId, $targetFile);
                    $_SESSION['user']['avatar_url'] = $targetFile;
                    echo "<script>alert('Cập nhật Avatar thành công!'); window.location.href='thongtin.php';</script>";
                    exit;
                }
            } else {
                echo "<script>alert('Chỉ chấp nhận file ảnh (jpg, png, jpeg, gif)!');</script>";
            }
        }
    }

    public function getProfileViewData($userId)
    {
        $user = $this->userRepository->getById($userId);

        return [
            'user' => $user,
            'current_avatar' => !empty($user['avatar_url']) ? $user['avatar_url'] : 'https://dummyimage.com/150x150/333/fff.png&text=Avatar',
            'current_nickname' => !empty($user['biet_danh']) ? $user['biet_danh'] : $user['full_name'],
            'current_quote' => !empty($user['cham_ngon']) ? $user['cham_ngon'] : 'Chưa có châm ngôn.',
        ];
    }

    public function getFavoritesViewData($userId)
    {
        return [
            'fav_movies' => $this->favoriteRepository->getFavoritesByUserId($userId),
        ];
    }
}
