<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../Services/MovieService.php';

class MovieController extends Controller
{
    public function listing(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->render('app/Views/movie/list.php');
    }

    public function detail(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $slug = isset($_GET['slug']) ? $_GET['slug'] : '';
        if (empty($slug)) {
            header("Location: index.php");
            exit();
        }

        $movieService = new MovieService();
        $viewData = $movieService->getMovieDetailData($slug, isset($_SESSION['user']) ? $_SESSION['user'] : []);
        if (!$viewData) {
            echo "<div style='text-align:center; padding:50px; color:white;'><h1>404</h1><p>Không tìm thấy phim này!</p><a href='index.php' style='color:#f39c12'>Quay lại trang chủ</a></div>";
            exit();
        }

        $this->render('app/Views/movie/detail.php', $viewData);
    }

    public function watch(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->render('app/Views/movie/watch.php');
    }
}
