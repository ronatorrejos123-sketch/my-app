<?php

namespace App\Controllers;

use App\Models\Movie;
use App\Models\TVSeries;
use App\Models\LiveChannel;
use App\Models\Genre;

/**
 * Home Controller
 * 
 * Handles homepage and general content display
 */
class HomeController
{
    private Movie $movieModel;
    private TVSeries $seriesModel;
    private LiveChannel $channelModel;
    private Genre $genreModel;

    public function __construct()
    {
        $this->movieModel = new Movie();
        $this->seriesModel = new TVSeries();
        $this->channelModel = new LiveChannel();
        $this->genreModel = new Genre();
    }

    /**
     * Display homepage
     */
    public function index(): void
    {
        $data = [
            'featured_movies' => $this->movieModel->getFeatured(5),
            'featured_series' => $this->seriesModel->getFeatured(5),
            'recent_movies' => $this->movieModel->getRecent(12),
            'recent_series' => $this->seriesModel->getRecent(12),
            'popular_movies' => $this->movieModel->getPopular(12),
            'featured_channels' => $this->channelModel->getFeatured(6),
            'genres' => $this->genreModel->getPopular(10),
        ];

        $this->view('home/index', $data);
    }

    /**
     * Display movies page
     */
    public function movies(): void
    {
        $page = (int) ($_GET['page'] ?? 1);
        $perPage = 24;
        $offset = ($page - 1) * $perPage;

        $filters = [
            'genre_id' => $_GET['genre'] ?? null,
            'year' => $_GET['year'] ?? null,
            'min_rating' => $_GET['rating'] ?? null,
            'q' => $_GET['q'] ?? null,
            'sort' => $_GET['sort'] ?? 'created_at',
            'order' => $_GET['order'] ?? 'DESC',
        ];

        $movies = $this->movieModel->search($filters, $perPage, $offset);
        $totalMovies = $this->movieModel->count(['status' => 'published']);

        $data = [
            'movies' => $movies,
            'genres' => $this->genreModel->getAllGenres(),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $totalMovies,
                'total_pages' => ceil($totalMovies / $perPage),
            ],
            'filters' => $filters,
        ];

        $this->view('movies/index', $data);
    }

    /**
     * Display TV series page
     */
    public function series(): void
    {
        $page = (int) ($_GET['page'] ?? 1);
        $perPage = 24;
        $offset = ($page - 1) * $perPage;

        $filters = [
            'genre_id' => $_GET['genre'] ?? null,
            'year' => $_GET['year'] ?? null,
            'min_rating' => $_GET['rating'] ?? null,
            'q' => $_GET['q'] ?? null,
            'sort' => $_GET['sort'] ?? 'created_at',
            'order' => $_GET['order'] ?? 'DESC',
        ];

        $series = $this->seriesModel->search($filters, $perPage, $offset);
        $totalSeries = $this->seriesModel->count(['status' => 'published']);

        $data = [
            'series' => $series,
            'genres' => $this->genreModel->getAllGenres(),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $totalSeries,
                'total_pages' => ceil($totalSeries / $perPage),
            ],
            'filters' => $filters,
        ];

        $this->view('series/index', $data);
    }

    /**
     * Display live TV page
     */
    public function liveTV(): void
    {
        $category = $_GET['category'] ?? null;

        if ($category) {
            $channels = $this->channelModel->getByCategory($category);
        } else {
            $channels = $this->channelModel->getActive();
        }

        $data = [
            'channels' => $channels,
            'categories' => $this->channelModel->getCategories(),
            'selected_category' => $category,
        ];

        $this->view('livetv/index', $data);
    }

    /**
     * Search page
     */
    public function search(): void
    {
        $query = $_GET['q'] ?? '';
        $type = $_GET['type'] ?? 'all';

        $results = [
            'movies' => [],
            'series' => [],
            'channels' => [],
        ];

        if ($query) {
            if ($type === 'all' || $type === 'movies') {
                $results['movies'] = $this->movieModel->search(['q' => $query], 20);
            }

            if ($type === 'all' || $type === 'series') {
                $results['series'] = $this->seriesModel->search(['q' => $query], 20);
            }

            if ($type === 'all' || $type === 'channels') {
                $results['channels'] = $this->channelModel->search($query, 20);
            }
        }

        $data = [
            'query' => $query,
            'type' => $type,
            'results' => $results,
        ];

        $this->view('search/index', $data);
    }

    /**
     * Display genre page
     */
    public function genre(string $slug): void
    {
        $genre = $this->genreModel->findBySlug($slug);

        if (!$genre) {
            $this->notFound();
            return;
        }

        $page = (int) ($_GET['page'] ?? 1);
        $perPage = 24;
        $offset = ($page - 1) * $perPage;

        $movies = $this->movieModel->getByGenre($genre['id'], $perPage, $offset);
        $series = $this->seriesModel->search(['genre_id' => $genre['id']], $perPage, $offset);

        $data = [
            'genre' => $genre,
            'movies' => $movies,
            'series' => $series,
        ];

        $this->view('genre/index', $data);
    }

    /**
     * Render view
     */
    protected function view(string $view, array $data = []): void
    {
        extract($data);
        $viewFile = APP_ROOT . '/app/Views/' . $view . '.php';

        if (!file_exists($viewFile)) {
            die("View not found: {$view}");
        }

        require APP_ROOT . '/app/Views/layouts/header.php';
        require $viewFile;
        require APP_ROOT . '/app/Views/layouts/footer.php';
    }

    /**
     * 404 Not Found
     */
    protected function notFound(): void
    {
        http_response_code(404);
        $this->view('errors/404');
    }
}
