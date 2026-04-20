<?php

require_once __DIR__ . '/../Repositories/MovieRepository.php';
require_once __DIR__ . '/../Repositories/FavoriteRepository.php';
require_once __DIR__ . '/../Repositories/GenreRepository.php';

class MovieService
{
    private $movieRepository;
    private $favoriteRepository;
    private $genreRepository;

    public function __construct()
    {
        $this->movieRepository = new MovieRepository();
        $this->favoriteRepository = new FavoriteRepository();
        $this->genreRepository = new GenreRepository();
    }

    public function getHomePageData($page)
    {
        $limit = 15;
        $page = (int) $page;
        if ($page < 1) {
            $page = 1;
        }

        $offset = ($page - 1) * $limit;
        $trending = $this->movieRepository->getTrending(15);
        $totalMovies = $this->movieRepository->countAll();

        return [
            'theloai' => $this->genreRepository->getAllOrderedByName(),
            'trending' => $trending,
            'hero_trending' => array_slice($trending, 0, 5),
            'top_rated' => $this->movieRepository->getTopRated(15),
            'phim_hoan_thanh' => $this->movieRepository->getByStatus(1, 10),
            'phim_dang_chieu' => $this->movieRepository->getByStatus(0, 10),
            'limit' => $limit,
            'page' => $page,
            'offset' => $offset,
            'total_movies' => $totalMovies,
            'total_pages' => ceil($totalMovies / $limit),
            'new_updates' => $this->movieRepository->getLatestPaginated($limit, $offset),
        ];
    }

    public function getMovieDetailData($slug, $sessionUser)
    {
        $phim = $this->movieRepository->getDetailBySlug($slug);
        if (!$phim) {
            return null;
        }

        // Chuẩn hóa link trailer cũ: nhiều bản ghi đang lưu nguyên thẻ iframe
        // hoặc link watch?v=..., nên cần đổi về URL embed để nút Trailer hoạt động ổn định.
        $phim['link_phim'] = $this->normalizeTrailerUrl(isset($phim['link_phim']) ? $phim['link_phim'] : '');

        $isFavorited = false;
        if (isset($sessionUser['id'])) {
            $isFavorited = $this->favoriteRepository->isFavorited($sessionUser['id'], $phim['id']);
        }

        $tongTap = (isset($phim['tong_so_tap']) && (int) $phim['tong_so_tap'] > 0) ? (int) $phim['tong_so_tap'] : 0;
        $tapMoi = isset($phim['so_tap_moi_nhat']) ? (int) $phim['so_tap_moi_nhat'] : 0;

        if ($tongTap === 0) {
            $statusText = "Sắp chiếu";
            $statusClass = "bg-coming";
        } elseif ($tapMoi >= $tongTap && $tongTap > 0) {
            $statusText = "Full $tongTap/$tongTap Tập";
            $statusClass = "bg-completed";
        } else {
            $statusText = "Tập $tapMoi / $tongTap";
            $statusClass = "bg-ongoing";
        }

        return [
            'phim' => $phim,
            'is_favorited' => $isFavorited,
            'statusText' => $statusText,
            'statusClass' => $statusClass,
            'phim_goi_y' => $this->movieRepository->getRecommendations($phim['id'], 10),
        ];
    }

    private function normalizeTrailerUrl($rawUrl)
    {
        $rawUrl = trim((string) $rawUrl);
        if ($rawUrl === '') {
            return '';
        }

        if (strpos($rawUrl, '<iframe') !== false) {
            if (preg_match('/src=["\']([^"\']+)["\']/', $rawUrl, $match)) {
                return $match[1];
            }
        }

        if (strpos($rawUrl, 'watch?v=') !== false) {
            $embedUrl = str_replace('watch?v=', 'embed/', $rawUrl);
            return explode('&', $embedUrl)[0];
        }

        return $rawUrl;
    }
}
