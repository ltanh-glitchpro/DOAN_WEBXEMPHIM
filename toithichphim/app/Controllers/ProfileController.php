<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../Services/ProfileService.php';

class ProfileController extends Controller
{
    public function info(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user']['id'])) {
            header("Location: index.php");
            exit;
        }

        $profileService = new ProfileService();
        $profileService->handleProfileRequest($_SESSION['user']['id']);
        $viewData = $profileService->getProfileViewData($_SESSION['user']['id']);
        $this->render('app/Views/profile/info.php', $viewData);
    }

    public function favorites(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user']['id'])) {
            header("Location: index.php");
            exit();
        }

        $profileService = new ProfileService();
        $viewData = $profileService->getFavoritesViewData($_SESSION['user']['id']);
        $this->render('app/Views/profile/favorites.php', $viewData);
    }
}
