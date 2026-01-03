<?php
/**
 * API Helper Functions
 * 
 * Integration with TMDB, YouTube, and VidSrc APIs
 */

/**
 * TMDB API Functions
 */
class TMDBApi
{
    private string $apiKey;
    private string $baseUrl;
    private string $imageBaseUrl;
    private int $rateLimit;
    private static int $requestCount = 0;
    private static int $lastRequestTime = 0;

    public function __construct(array $config)
    {
        $this->apiKey = $config['api_key'];
        $this->baseUrl = $config['base_url'];
        $this->imageBaseUrl = $config['image_base_url'];
        $this->rateLimit = $config['rate_limit'];
    }

    /**
     * Make API request with rate limiting
     */
    private function makeRequest(string $endpoint, array $params = []): ?array
    {
        // Rate limiting
        if (self::$lastRequestTime === time()) {
            self::$requestCount++;
            if (self::$requestCount >= $this->rateLimit) {
                sleep(1);
                self::$requestCount = 0;
                self::$lastRequestTime = time();
            }
        } else {
            self::$requestCount = 0;
            self::$lastRequestTime = time();
        }

        $params['api_key'] = $this->apiKey;
        $url = $this->baseUrl . $endpoint . '?' . http_build_query($params);

        $cacheKey = 'tmdb_' . md5($url);
        $cached = cacheGet($cacheKey);
        
        if ($cached !== null) {
            return $cached;
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || !$response) {
            logError("TMDB API Error: HTTP {$httpCode}", ['url' => $url]);
            return null;
        }

        $data = json_decode($response, true);
        
        if ($data) {
            cacheSet($cacheKey, $data, 3600); // Cache for 1 hour
        }

        return $data;
    }

    /**
     * Search movies
     */
    public function searchMovies(string $query, int $page = 1): ?array
    {
        return $this->makeRequest('/search/movie', [
            'query' => $query,
            'page' => $page,
            'language' => 'en-US'
        ]);
    }

    /**
     * Search TV series
     */
    public function searchTV(string $query, int $page = 1): ?array
    {
        return $this->makeRequest('/search/tv', [
            'query' => $query,
            'page' => $page,
            'language' => 'en-US'
        ]);
    }

    /**
     * Get movie details
     */
    public function getMovieDetails(int $tmdbId): ?array
    {
        $details = $this->makeRequest("/movie/{$tmdbId}", ['language' => 'en-US']);
        
        if ($details) {
            // Get additional data
            $details['videos'] = $this->getMovieVideos($tmdbId);
            $details['credits'] = $this->getMovieCredits($tmdbId);
        }

        return $details;
    }

    /**
     * Get TV series details
     */
    public function getTVDetails(int $tmdbId): ?array
    {
        $details = $this->makeRequest("/tv/{$tmdbId}", ['language' => 'en-US']);
        
        if ($details) {
            $details['videos'] = $this->getTVVideos($tmdbId);
            $details['credits'] = $this->getTVCredits($tmdbId);
        }

        return $details;
    }

    /**
     * Get season details
     */
    public function getSeasonDetails(int $tmdbId, int $seasonNumber): ?array
    {
        return $this->makeRequest("/tv/{$tmdbId}/season/{$seasonNumber}", ['language' => 'en-US']);
    }

    /**
     * Get episode details
     */
    public function getEpisodeDetails(int $tmdbId, int $seasonNumber, int $episodeNumber): ?array
    {
        return $this->makeRequest("/tv/{$tmdbId}/season/{$seasonNumber}/episode/{$episodeNumber}", [
            'language' => 'en-US'
        ]);
    }

    /**
     * Get movie videos (trailers)
     */
    public function getMovieVideos(int $tmdbId): ?array
    {
        return $this->makeRequest("/movie/{$tmdbId}/videos");
    }

    /**
     * Get TV series videos
     */
    public function getTVVideos(int $tmdbId): ?array
    {
        return $this->makeRequest("/tv/{$tmdbId}/videos");
    }

    /**
     * Get movie credits (cast & crew)
     */
    public function getMovieCredits(int $tmdbId): ?array
    {
        return $this->makeRequest("/movie/{$tmdbId}/credits");
    }

    /**
     * Get TV series credits
     */
    public function getTVCredits(int $tmdbId): ?array
    {
        return $this->makeRequest("/tv/{$tmdbId}/credits");
    }

    /**
     * Get popular movies
     */
    public function getPopularMovies(int $page = 1): ?array
    {
        return $this->makeRequest('/movie/popular', ['page' => $page, 'language' => 'en-US']);
    }

    /**
     * Get popular TV series
     */
    public function getPopularTV(int $page = 1): ?array
    {
        return $this->makeRequest('/tv/popular', ['page' => $page, 'language' => 'en-US']);
    }

    /**
     * Get trending content
     */
    public function getTrending(string $mediaType = 'all', string $timeWindow = 'week'): ?array
    {
        return $this->makeRequest("/trending/{$mediaType}/{$timeWindow}");
    }

    /**
     * Get image URL
     */
    public function getImageUrl(string $path, string $size = 'w500'): string
    {
        return $this->imageBaseUrl . '/' . $size . $path;
    }

    /**
     * Get YouTube trailer ID from videos
     */
    public function getTrailerYouTubeId(array $videos): ?string
    {
        if (empty($videos['results'])) {
            return null;
        }

        foreach ($videos['results'] as $video) {
            if ($video['site'] === 'YouTube' && $video['type'] === 'Trailer') {
                return $video['key'];
            }
        }

        // Fallback to first YouTube video
        foreach ($videos['results'] as $video) {
            if ($video['site'] === 'YouTube') {
                return $video['key'];
            }
        }

        return null;
    }
}

/**
 * YouTube API Functions
 */
class YouTubeApi
{
    private string $apiKey;
    private string $baseUrl;

    public function __construct(array $config)
    {
        $this->apiKey = $config['api_key'];
        $this->baseUrl = $config['base_url'];
    }

    /**
     * Make API request
     */
    private function makeRequest(string $endpoint, array $params = []): ?array
    {
        $params['key'] = $this->apiKey;
        $url = $this->baseUrl . $endpoint . '?' . http_build_query($params);

        $cacheKey = 'youtube_' . md5($url);
        $cached = cacheGet($cacheKey);
        
        if ($cached !== null) {
            return $cached;
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || !$response) {
            logError("YouTube API Error: HTTP {$httpCode}", ['url' => $url]);
            return null;
        }

        $data = json_decode($response, true);
        
        if ($data) {
            cacheSet($cacheKey, $data, 3600);
        }

        return $data;
    }

    /**
     * Search videos
     */
    public function searchVideos(string $query, int $maxResults = 5): ?array
    {
        return $this->makeRequest('/search', [
            'part' => 'snippet',
            'q' => $query,
            'type' => 'video',
            'maxResults' => $maxResults,
            'videoEmbeddable' => 'true'
        ]);
    }

    /**
     * Search for trailer
     */
    public function searchTrailer(string $title, string $type = 'movie'): ?string
    {
        $query = $title . ' ' . ($type === 'movie' ? 'official trailer' : 'tv series trailer');
        $results = $this->searchVideos($query, 1);

        if (isset($results['items'][0]['id']['videoId'])) {
            return $results['items'][0]['id']['videoId'];
        }

        return null;
    }

    /**
     * Get video details
     */
    public function getVideoDetails(string $videoId): ?array
    {
        return $this->makeRequest('/videos', [
            'part' => 'snippet,contentDetails,statistics',
            'id' => $videoId
        ]);
    }

    /**
     * Get embed URL
     */
    public function getEmbedUrl(string $videoId): string
    {
        return "https://www.youtube.com/embed/{$videoId}";
    }
}

/**
 * VidSrc Streaming URL Generator
 */
class VidSrcHelper
{
    private string $baseUrl;
    private string $movieFormat;
    private string $tvFormat;

    public function __construct(array $config)
    {
        $this->baseUrl = $config['base_url'];
        $this->movieFormat = $config['movie_format'];
        $this->tvFormat = $config['tv_format'];
    }

    /**
     * Generate movie streaming URL
     */
    public function getMovieUrl(int $tmdbId): string
    {
        return $this->baseUrl . str_replace('{tmdb_id}', $tmdbId, $this->movieFormat);
    }

    /**
     * Generate TV episode streaming URL
     */
    public function getTVUrl(int $tmdbId, int $season, int $episode): string
    {
        $url = $this->baseUrl . $this->tvFormat;
        $url = str_replace('{tmdb_id}', $tmdbId, $url);
        $url = str_replace('{season}', $season, $url);
        $url = str_replace('{episode}', $episode, $url);
        return $url;
    }

    /**
     * Generate embed code for movie
     */
    public function getMovieEmbedCode(int $tmdbId, int $width = 800, int $height = 450): string
    {
        $url = $this->getMovieUrl($tmdbId);
        return sprintf(
            '<iframe src="%s" width="%d" height="%d" frameborder="0" allowfullscreen></iframe>',
            $url,
            $width,
            $height
        );
    }

    /**
     * Generate embed code for TV episode
     */
    public function getTVEmbedCode(int $tmdbId, int $season, int $episode, int $width = 800, int $height = 450): string
    {
        $url = $this->getTVUrl($tmdbId, $season, $episode);
        return sprintf(
            '<iframe src="%s" width="%d" height="%d" frameborder="0" allowfullscreen></iframe>',
            $url,
            $width,
            $height
        );
    }
}

/**
 * Initialize API helpers
 */
function initAPIs(array $apiConfig): array
{
    return [
        'tmdb' => new TMDBApi($apiConfig['tmdb']),
        'youtube' => new YouTubeApi($apiConfig['youtube']),
        'vidsrc' => new VidSrcHelper($apiConfig['vidsrc']),
    ];
}
