<?php

namespace App\Controllers;

use App\Models\TVSeries;
use App\Models\User;

/**
 * Series Controller
 * 
 * Handles TV series and episode display
 */
class SeriesController
{
    private TVSeries $seriesModel;
    private User $userModel;

    public function __construct()
    {
        $this->seriesModel = new TVSeries();
        $this->userModel = new User();
    }

    /**
     * Display series details
     */
    public function show(string $slug): void
    {
        $series = $this->seriesModel->findBySlugWithDetails($slug);

        if (!$series || $series['status'] !== 'published') {
            $this->notFound();
            return;
        }

        // Increment view count
        $this->seriesModel->incrementViews($series['id']);

        // Get all episodes
        $episodes = $this->seriesModel->getAllEpisodes($series['id']);
        $episodesBySeason = [];
        
        foreach ($episodes as $episode) {
            $episodesBySeason[$episode['season_number']][] = $episode;
        }

        // Check if in watchlist
        $inWatchlist = false;
        if (isLoggedIn()) {
            $currentUser = getCurrentUser();
            $watchlist = $this->userModel->getWatchlist($currentUser['id'], 'series');
            foreach ($watchlist as $item) {
                if ($item['content_id'] == $series['id']) {
                    $inWatchlist = true;
                    break;
                }
            }
        }

        $data = [
            'series' => $series,
            'episodes_by_season' => $episodesBySeason,
            'in_watchlist' => $inWatchlist,
        ];

        $this->view('series/show', $data);
    }

    /**
     * Watch episode (player page)
     */
    public function watchEpisode(string $slug, int $season, int $episode): void
    {
        $series = $this->seriesModel->findBy('slug', $slug);

        if (!$series || $series['status'] !== 'published') {
            $this->notFound();
            return;
        }

        $episodeData = $this->seriesModel->getEpisode($series['id'], $season, $episode);

        if (!$episodeData) {
            $this->notFound();
            return;
        }

        // Get stream URL
        global $apis;
        $streamUrl = null;
        
        if ($series['tmdb_id']) {
            $streamUrl = $apis['vidsrc']->getTVUrl($series['tmdb_id'], $season, $episode);
        } elseif ($episodeData['stream_url']) {
            $streamUrl = $episodeData['stream_url'];
        }

        if (!$streamUrl) {
            flash('error', 'Stream URL not available for this episode.');
            redirect('/series/' . $slug);
            return;
        }

        // Increment episode views
        $this->seriesModel->incrementEpisodeViews($episodeData['id']);

        // Get next and previous episodes
        $allEpisodes = $this->seriesModel->getAllEpisodes($series['id']);
        $currentIndex = null;
        
        foreach ($allEpisodes as $index => $ep) {
            if ($ep['season_number'] == $season && $ep['episode_number'] == $episode) {
                $currentIndex = $index;
                break;
            }
        }

        $nextEpisode = isset($allEpisodes[$currentIndex + 1]) ? $allEpisodes[$currentIndex + 1] : null;
        $prevEpisode = isset($allEpisodes[$currentIndex - 1]) ? $allEpisodes[$currentIndex - 1] : null;

        // Log activity
        if (isLoggedIn()) {
            logActivity('watch_episode', 'episode', $episodeData['id']);
        }

        $data = [
            'series' => $series,
            'episode' => $episodeData,
            'stream_url' => $streamUrl,
            'next_episode' => $nextEpisode,
            'prev_episode' => $prevEpisode,
        ];

        $this->view('series/watch', $data);
    }

    /**
     * Add to watchlist (AJAX)
     */
    public function addToWatchlist(): void
    {
        if (!isLoggedIn()) {
            jsonResponse(['success' => false, 'message' => 'Please login first'], 401);
        }

        $seriesId = (int) ($_POST['series_id'] ?? 0);
        $series = $this->seriesModel->find($seriesId);

        if (!$series) {
            jsonResponse(['success' => false, 'message' => 'Series not found'], 404);
        }

        $currentUser = getCurrentUser();
        $result = $this->userModel->addToWatchlist($currentUser['id'], $seriesId, 'series');

        if ($result) {
            logActivity('add_to_watchlist', 'series', $seriesId);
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

        $seriesId = (int) ($_POST['series_id'] ?? 0);
        $currentUser = getCurrentUser();
        
        $result = $this->userModel->removeFromWatchlist($currentUser['id'], $seriesId, 'series');

        if ($result) {
            logActivity('remove_from_watchlist', 'series', $seriesId);
            jsonResponse(['success' => true, 'message' => 'Removed from watchlist']);
        } else {
            jsonResponse(['success' => false, 'message' => 'Not in watchlist']);
        }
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
