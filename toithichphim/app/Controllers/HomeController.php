<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../Services/MovieService.php';

class HomeController extends Controller
{
    public function index(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $movieService = new MovieService();
        $viewData = $movieService->getHomePageData(isset($_GET['page']) ? $_GET['page'] : 1);
        $this->render('app/Views/home/index.php', $viewData);
    }
}
