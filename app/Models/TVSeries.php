<?php

namespace App\Models;

use App\Core\Model;

/**
 * TV Series Model
 * 
 * Handles TV series and episodes data
 */
class TVSeries extends Model
{
    protected string $table = 'tv_series';
    protected array $fillable = [
        'tmdb_id', 'title', 'original_title', 'slug', 'description',
        'poster_url', 'backdrop_url', 'trailer_youtube_id', 'first_air_date',
        'last_air_date', 'rating', 'vote_count', 'status', 'series_status',
        'featured', 'number_of_seasons', 'number_of_episodes', 'language', 'views'
    ];

    /**
     * Create series with auto-generated slug
     */
    public function createSeries(array $data): int
    {
        if (!isset($data['slug']) && isset($data['title'])) {
            $data['slug'] = $this->generateUniqueSlug($data['title']);
        }

        $seriesId = $this->create($data);

        // Link genres if provided
        if (isset($data['genre_ids']) && is_array($data['genre_ids'])) {
            $this->attachGenres($seriesId, $data['genre_ids']);
        }

        return $seriesId;
    }

    /**
     * Update series with genres
     */
    public function updateSeries(int $id, array $data): bool
    {
        if (isset($data['genre_ids'])) {
            $this->syncGenres($id, $data['genre_ids']);
            unset($data['genre_ids']);
        }

        if (empty($data)) {
            return true;
        }

        return $this->update($id, $data);
    }

    /**
     * Get series with genres
     */
    public function findWithGenres(int $id): ?array
    {
        $series = $this->find($id);
        
        if ($series) {
            $series['genres'] = $this->getGenres($id);
        }

        return $series;
    }

    /**
     * Get series by slug with genres and seasons
     */
    public function findBySlugWithDetails(string $slug): ?array
    {
        $series = $this->findBy('slug', $slug);
        
        if ($series) {
            $series['genres'] = $this->getGenres($series['id']);
            $series['seasons'] = $this->getSeasonsSummary($series['id']);
        }

        return $series;
    }

    /**
     * Get series episodes grouped by season
     */
    public function getEpisodesBySeason(int $seriesId, int $seasonNumber): array
    {
        $sql = "SELECT * FROM episodes WHERE series_id = ? AND season_number = ? 
                ORDER BY episode_number ASC";
        $stmt = $this->query($sql, [$seriesId, $seasonNumber]);
        return $stmt->fetchAll();
    }

    /**
     * Get all episodes for a series
     */
    public function getAllEpisodes(int $seriesId): array
    {
        $sql = "SELECT * FROM episodes WHERE series_id = ? 
                ORDER BY season_number ASC, episode_number ASC";
        $stmt = $this->query($sql, [$seriesId]);
        return $stmt->fetchAll();
    }

    /**
     * Get seasons summary
     */
    public function getSeasonsSummary(int $seriesId): array
    {
        $sql = "SELECT season_number, COUNT(*) as episode_count
                FROM episodes WHERE series_id = ?
                GROUP BY season_number ORDER BY season_number ASC";
        $stmt = $this->query($sql, [$seriesId]);
        return $stmt->fetchAll();
    }

    /**
     * Create episode
     */
    public function createEpisode(array $data): int
    {
        $sql = "INSERT INTO episodes (series_id, season_number, episode_number, title, description, 
                air_date, runtime, still_url, stream_url, embed_code) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->query($sql, [
            $data['series_id'],
            $data['season_number'],
            $data['episode_number'],
            $data['title'],
            $data['description'] ?? null,
            $data['air_date'] ?? null,
            $data['runtime'] ?? null,
            $data['still_url'] ?? null,
            $data['stream_url'] ?? null,
            $data['embed_code'] ?? null
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Get episode
     */
    public function getEpisode(int $seriesId, int $seasonNumber, int $episodeNumber): ?array
    {
        $sql = "SELECT e.*, s.title as series_title, s.poster_url as series_poster
                FROM episodes e
                INNER JOIN tv_series s ON e.series_id = s.id
                WHERE e.series_id = ? AND e.season_number = ? AND e.episode_number = ?
                LIMIT 1";
        $stmt = $this->query($sql, [$seriesId, $seasonNumber, $episodeNumber]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Search series with filters
     */
    public function search(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $sql = "SELECT DISTINCT s.* FROM {$this->table} s";
        $joins = [];
        $where = ["s.status = 'published'"];
        $params = [];

        // Genre filter
        if (!empty($filters['genre_id'])) {
            $joins[] = "INNER JOIN series_genres sg ON s.id = sg.series_id";
            $where[] = "sg.genre_id = ?";
            $params[] = $filters['genre_id'];
        }

        // Year filter
        if (!empty($filters['year'])) {
            $where[] = "YEAR(s.first_air_date) = ?";
            $params[] = $filters['year'];
        }

        // Rating filter
        if (isset($filters['min_rating'])) {
            $where[] = "s.rating >= ?";
            $params[] = $filters['min_rating'];
        }

        // Search query
        if (!empty($filters['q'])) {
            $where[] = "(s.title LIKE ? OR s.description LIKE ?)";
            $params[] = "%{$filters['q']}%";
            $params[] = "%{$filters['q']}%";
        }

        // Build query
        if (!empty($joins)) {
            $sql .= " " . implode(" ", $joins);
        }
        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $orderBy = $filters['sort'] ?? 'created_at';
        $orderDir = $filters['order'] ?? 'DESC';
        $sql .= " ORDER BY s.{$orderBy} {$orderDir}";

        $sql .= " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Get featured series
     */
    public function getFeatured(int $limit = 10): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE status = 'published' AND featured = 1 
                ORDER BY rating DESC, views DESC LIMIT ?";
        $stmt = $this->query($sql, [$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get recently added series
     */
    public function getRecent(int $limit = 20): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE status = 'published' 
                ORDER BY created_at DESC LIMIT ?";
        $stmt = $this->query($sql, [$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Increment series views
     */
    public function incrementViews(int $id): bool
    {
        $sql = "UPDATE {$this->table} SET views = views + 1 WHERE id = ?";
        $stmt = $this->query($sql, [$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Increment episode views
     */
    public function incrementEpisodeViews(int $episodeId): bool
    {
        $sql = "UPDATE episodes SET views = views + 1 WHERE id = ?";
        $stmt = $this->query($sql, [$episodeId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Get series genres
     */
    public function getGenres(int $seriesId): array
    {
        $sql = "SELECT g.* FROM genres g
                INNER JOIN series_genres sg ON g.id = sg.genre_id
                WHERE sg.series_id = ?";
        $stmt = $this->query($sql, [$seriesId]);
        return $stmt->fetchAll();
    }

    /**
     * Attach genres to series
     */
    public function attachGenres(int $seriesId, array $genreIds): void
    {
        $sql = "INSERT IGNORE INTO series_genres (series_id, genre_id) VALUES (?, ?)";
        $stmt = $this->db->prepare($sql);

        foreach ($genreIds as $genreId) {
            $stmt->execute([$seriesId, $genreId]);
        }
    }

    /**
     * Sync series genres
     */
    public function syncGenres(int $seriesId, array $genreIds): void
    {
        $sql = "DELETE FROM series_genres WHERE series_id = ?";
        $this->query($sql, [$seriesId]);

        $this->attachGenres($seriesId, $genreIds);
    }

    /**
     * Generate unique slug
     */
    private function generateUniqueSlug(string $title): string
    {
        $slug = $this->generateSlug($title);
        $originalSlug = $slug;
        $count = 1;

        while ($this->findBy('slug', $slug)) {
            $slug = $originalSlug . '-' . $count;
            $count++;
        }

        return $slug;
    }

    /**
     * Find by TMDB ID
     */
    public function findByTmdbId(int $tmdbId): ?array
    {
        return $this->findBy('tmdb_id', $tmdbId);
    }
}
