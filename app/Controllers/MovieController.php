<?php

namespace App\Controllers;

use App\Models\Movie;
use App\Models\User;

/**
 * Movie Controller
 * 
 * Handles movie detail pages and playback
 */
class MovieController
{
    private Movie $movieModel;
    private User $userModel;

    public function __construct()
    {
        $this->movieModel = new Movie();
        $this->userModel = new User();
    }

    /**
     * Display movie details
     */
    public function show(string $slug): void
    {
        $movie = $this->movieModel->findBySlugWithGenres($slug);

        if (!$movie || $movie['status'] !== 'published') {
            $this->notFound();
            return;
        }

        // Increment view count
        $this->movieModel->incrementViews($movie['id']);

        // Get VidSrc stream URL if TMDB ID exists
        global $apis;
        $streamUrl = null;
        
        if ($movie['tmdb_id']) {
            $streamUrl = $apis['vidsrc']->getMovieUrl($movie['tmdb_id']);
        } elseif ($movie['stream_url']) {
            $streamUrl = $movie['stream_url'];
        }

        // Check if in user's watchlist
        $inWatchlist = false;
        if (isLoggedIn()) {
            $currentUser = getCurrentUser();
            $watchlist = $this->userModel->getWatchlist($currentUser['id'], 'movie');
            foreach ($watchlist as $item) {
                if ($item['content_id'] == $movie['id']) {
                    $inWatchlist = true;
                    break;
                }
            }
        }

        $data = [
            'movie' => $movie,
            'stream_url' => $streamUrl,
            'in_watchlist' => $inWatchlist,
        ];

        $this->view('movies/show', $data);
    }

    /**
     * Watch movie (player page)
     */
    public function watch(string $slug): void
    {
        $movie = $this->movieModel->findBySlugWithGenres($slug);

        if (!$movie || $movie['status'] !== 'published') {
            $this->notFound();
            return;
        }

        // Get stream URL
        global $apis;
        $streamUrl = null;
        
        if ($movie['tmdb_id']) {
            $streamUrl = $apis['vidsrc']->getMovieUrl($movie['tmdb_id']);
        } elseif ($movie['stream_url']) {
            $streamUrl = $movie['stream_url'];
        }

        if (!$streamUrl) {
            flash('error', 'Stream URL not available for this movie.');
            redirect('/movie/' . $slug);
            return;
        }

        // Log activity
        if (isLoggedIn()) {
            logActivity('watch_movie', 'movie', $movie['id']);
        }

        $data = [
            'movie' => $movie,
            'stream_url' => $streamUrl,
            'embed_code' => $movie['embed_code'] ?? null,
        ];

        $this->view('movies/watch', $data);
    }

    /**
     * Add to watchlist (AJAX)
     */
    public function addToWatchlist(): void
    {
        if (!isLoggedIn()) {
            jsonResponse(['success' => false, 'message' => 'Please login first'], 401);
        }

        $movieId = (int) ($_POST['movie_id'] ?? 0);
        $movie = $this->movieModel->find($movieId);

        if (!$movie) {
            jsonResponse(['success' => false, 'message' => 'Movie not found'], 404);
        }

        $currentUser = getCurrentUser();
        $result = $this->userModel->addToWatchlist($currentUser['id'], $movieId, 'movie');

        if ($result) {
            logActivity('add_to_watchlist', 'movie', $movieId);
            jsonResponse(['success' => true, 'message' => 'Added to watchlist']);
        } else {
            jsonResponse(['success' => false, 'message' => 'Already in watchlist']);
        }
    }

    /**
     * Remove from watchlist (AJAX)
     */
    public function removeFromWatchlist(): void
    {
        if (!isLoggedIn()) {
            jsonResponse(['success' => false, 'message' => 'Please login first'], 401);
        }

        $movieId = (int) ($_POST['movie_id'] ?? 0);
        $currentUser = getCurrentUser();
        
        $result = $this->userModel->removeFromWatchlist($currentUser['id'], $movieId, 'movie');

        if ($result) {
            logActivity('remove_from_watchlist', 'movie', $movieId);
            jsonResponse(['success' => true, 'message' => 'Removed from watchlist']);
        } else {
            jsonResponse(['success' => false, 'message' => 'Not in watchlist']);
        }
    }

    /**
     * Update viewing progress (AJAX)
     */
    public function updateProgress(): void
    {
        if (!isLoggedIn()) {
            jsonResponse(['success' => false], 401);
        }

        $movieId = (int) ($_POST['movie_id'] ?? 0);
        $watchTime = (int) ($_POST['watch_time'] ?? 0);
        $progress = (int) ($_POST['progress'] ?? 0);

        $currentUser = getCurrentUser();
        $result = $this->userModel->updateViewingProgress(
            $currentUser['id'],
            $movieId,
            'movie',
            $watchTime,
            $progress
        );

        jsonResponse(['success' => $result]);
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
