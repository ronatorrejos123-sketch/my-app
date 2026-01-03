<?php
/**
 * API Keys Configuration
 * 
 * Store all third-party API credentials here
 * Never commit actual keys to version control - use environment variables
 */

return [
    'tmdb' => [
        'api_key' => $_ENV['TMDB_API_KEY'] ?? 'your_tmdb_api_key_here',
        'base_url' => 'https://api.themoviedb.org/3',
        'image_base_url' => 'https://image.tmdb.org/t/p',
        'rate_limit' => 40, // Requests per 10 seconds
    ],
    
    'youtube' => [
        'api_key' => $_ENV['YOUTUBE_API_KEY'] ?? 'your_youtube_api_key_here',
        'base_url' => 'https://www.googleapis.com/youtube/v3',
    ],
    
    'vidsrc' => [
        'base_url' => 'https://vidsrc.to/embed',
        'movie_format' => '/movie/{tmdb_id}',
        'tv_format' => '/tv/{tmdb_id}/{season}/{episode}',
    ],
];
