-- Sample Data for Testing
-- Insert after creating schema

-- Insert default admin user
-- Password: admin123 (bcrypt hash)
INSERT INTO `users` (`username`, `email`, `password_hash`, `role`, `status`, `email_verified`) VALUES
('admin', 'admin@streamhub.com', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/LewY5F5n9uXw9Yq7u', 'admin', 'active', 1),
('moderator', 'mod@streamhub.com', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/LewY5F5n9uXw9Yq7u', 'moderator', 'active', 1),
('testuser', 'user@example.com', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/LewY5F5n9uXw9Yq7u', 'user', 'active', 1);

-- Insert TMDB genres
INSERT INTO `genres` (`id`, `name`, `slug`) VALUES
(28, 'Action', 'action'),
(12, 'Adventure', 'adventure'),
(16, 'Animation', 'animation'),
(35, 'Comedy', 'comedy'),
(80, 'Crime', 'crime'),
(99, 'Documentary', 'documentary'),
(18, 'Drama', 'drama'),
(10751, 'Family', 'family'),
(14, 'Fantasy', 'fantasy'),
(36, 'History', 'history'),
(27, 'Horror', 'horror'),
(10402, 'Music', 'music'),
(9648, 'Mystery', 'mystery'),
(10749, 'Romance', 'romance'),
(878, 'Science Fiction', 'science-fiction'),
(10770, 'TV Movie', 'tv-movie'),
(53, 'Thriller', 'thriller'),
(10752, 'War', 'war'),
(37, 'Western', 'western'),
(10759, 'Action & Adventure', 'action-adventure'),
(10762, 'Kids', 'kids'),
(10763, 'News', 'news'),
(10764, 'Reality', 'reality'),
(10765, 'Sci-Fi & Fantasy', 'sci-fi-fantasy'),
(10766, 'Soap', 'soap'),
(10767, 'Talk', 'talk'),
(10768, 'War & Politics', 'war-politics');

-- Sample movie (The Shawshank Redemption - TMDB ID: 278)
INSERT INTO `movies` (`tmdb_id`, `title`, `slug`, `description`, `release_date`, `runtime`, `rating`, `vote_count`, `imdb_id`, `status`, `featured`) VALUES
(278, 'The Shawshank Redemption', 'the-shawshank-redemption', 'Framed in the 1940s for the double murder of his wife and her lover, upstanding banker Andy Dufresne begins a new life at the Shawshank prison, where he puts his accounting skills to work for an amoral warden. During his long stretch in prison, Dufresne comes to be admired by the other inmates -- including an older prisoner named Red -- for his integrity and unquenchable sense of hope.', '1994-09-23', 142, 8.7, 23000, 'tt0111161', 'published', 1);

-- Link movie to genres
INSERT INTO `movie_genres` (`movie_id`, `genre_id`) VALUES
(1, 18), -- Drama
(1, 80); -- Crime

-- Sample TV Series (Breaking Bad - TMDB ID: 1396)
INSERT INTO `tv_series` (`tmdb_id`, `title`, `slug`, `description`, `first_air_date`, `last_air_date`, `rating`, `vote_count`, `status`, `series_status`, `featured`, `number_of_seasons`, `number_of_episodes`) VALUES
(1396, 'Breaking Bad', 'breaking-bad', 'When Walter White, a New Mexico chemistry teacher, is diagnosed with Stage III cancer and given a prognosis of only two years left to live. He becomes filled with a sense of fearlessness and an unrelenting desire to secure his family\'s financial future at any cost as he enters the dangerous world of drugs and crime.', '2008-01-20', '2013-09-29', 9.5, 11500, 'published', 'ended', 1, 5, 62);

-- Link series to genres
INSERT INTO `series_genres` (`series_id`, `genre_id`) VALUES
(1, 18), -- Drama
(1, 80); -- Crime

-- Sample episodes for Breaking Bad (Season 1)
INSERT INTO `episodes` (`series_id`, `season_number`, `episode_number`, `title`, `description`, `air_date`, `runtime`) VALUES
(1, 1, 1, 'Pilot', 'When an unassuming high school chemistry teacher discovers he has a rare form of lung cancer, he decides to team up with a former student and create a top of the line crystal meth in a used RV, to provide for his family once he is gone.', '2008-01-20', 58),
(1, 1, 2, 'Cat\'s in the Bag...', 'Walt and Jesse attempt to tie up loose ends. The desperate situation gets more complicated with the flip of a coin. Walt\'s wife, Skyler, becomes suspicious of Walt\'s strange behavior.', '2008-01-27', 48),
(1, 1, 3, 'And the Bag\'s in the River', 'Walter fights with Jesse over his drug use, causing him to leave Walter alone with their captive, Krazy-8. Meanwhile, Hank has a scared straight moment with Walter Jr. after his aunt discovers he has been smoking pot.', '2008-02-10', 48);

-- Sample live TV channels
INSERT INTO `live_channels` (`name`, `slug`, `description`, `stream_url`, `stream_format`, `category`, `country`, `status`, `featured`) VALUES
('CNN International', 'cnn-international', 'Cable News Network - 24/7 News Channel', 'https://example.com/streams/cnn.m3u8', 'm3u8', 'News', 'USA', 'active', 1),
('BBC World News', 'bbc-world-news', 'British Broadcasting Corporation - International News', 'https://example.com/streams/bbc.m3u8', 'm3u8', 'News', 'UK', 'active', 1),
('ESPN Sports', 'espn-sports', 'Sports Entertainment Network', 'https://example.com/streams/espn.m3u8', 'm3u8', 'Sports', 'USA', 'active', 0);
