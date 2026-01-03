<?php

namespace App\Models;

use App\Core\Model;

/**
 * Movie Model
 * 
 * Handles movie data operations
 */
class Movie extends Model
{
    protected string $table = 'movies';
    protected array $fillable = [
        'tmdb_id', 'title', 'original_title', 'slug', 'description', 
        'poster_url', 'backdrop_url', 'trailer_youtube_id', 'release_date', 
        'runtime', 'rating', 'vote_count', 'imdb_id', 'language', 
        'status', 'featured', 'stream_url', 'embed_code', 'views'
    ];

    /**
     * Create movie with auto-generated slug
     */
    public function createMovie(array $data): int
    {
        if (!isset($data['slug']) && isset($data['title'])) {
            $data['slug'] = $this->generateUniqueSlug($data['title']);
        }

        $movieId = $this->create($data);

        // Link genres if provided
        if (isset($data['genre_ids']) && is_array($data['genre_ids'])) {
            $this->attachGenres($movieId, $data['genre_ids']);
        }

        return $movieId;
    }

    /**
     * Update movie with genres
     */
    public function updateMovie(int $id, array $data): bool
    {
        // Handle genres separately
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
     * Get movie with genres
     */
    public function findWithGenres(int $id): ?array
    {
        $movie = $this->find($id);
        
        if ($movie) {
            $movie['genres'] = $this->getGenres($id);
        }

        return $movie;
    }

    /**
     * Get movie by slug with genres
     */
    public function findBySlugWithGenres(string $slug): ?array
    {
        $movie = $this->findBy('slug', $slug);
        
        if ($movie) {
            $movie['genres'] = $this->getGenres($movie['id']);
        }

        return $movie;
    }

    /**
     * Search movies with filters
     */
    public function search(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $sql = "SELECT DISTINCT m.* FROM {$this->table} m";
        $joins = [];
        $where = ["m.status = 'published'"];
        $params = [];

        // Genre filter
        if (!empty($filters['genre_id'])) {
            $joins[] = "INNER JOIN movie_genres mg ON m.id = mg.movie_id";
            $where[] = "mg.genre_id = ?";
            $params[] = $filters['genre_id'];
        }

        // Year filter
        if (!empty($filters['year'])) {
            $where[] = "YEAR(m.release_date) = ?";
            $params[] = $filters['year'];
        }

        // Rating filter
        if (isset($filters['min_rating'])) {
            $where[] = "m.rating >= ?";
            $params[] = $filters['min_rating'];
        }

        // Search query
        if (!empty($filters['q'])) {
            $where[] = "(m.title LIKE ? OR m.description LIKE ?)";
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

        // Sorting
        $orderBy = $filters['sort'] ?? 'created_at';
        $orderDir = $filters['order'] ?? 'DESC';
        $sql .= " ORDER BY m.{$orderBy} {$orderDir}";

        $sql .= " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Get featured movies
     */
    public function getFeatured(int $limit = 10): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE status = 'published' AND featured = 1 
                ORDER BY rating DESC, views DESC LIMIT ?";
        $stmt = $this->query($sql, [$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get recently added movies
     */
    public function getRecent(int $limit = 20): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE status = 'published' 
                ORDER BY created_at DESC LIMIT ?";
        $stmt = $this->query($sql, [$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get popular movies by views
     */
    public function getPopular(int $limit = 20): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE status = 'published' 
                ORDER BY views DESC, rating DESC LIMIT ?";
        $stmt = $this->query($sql, [$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get movies by genre
     */
    public function getByGenre(int $genreId, int $limit = 20, int $offset = 0): array
    {
        $sql = "SELECT m.* FROM {$this->table} m
                INNER JOIN movie_genres mg ON m.id = mg.movie_id
                WHERE m.status = 'published' AND mg.genre_id = ?
                ORDER BY m.rating DESC LIMIT ? OFFSET ?";
        $stmt = $this->query($sql, [$genreId, $limit, $offset]);
        return $stmt->fetchAll();
    }

    /**
     * Increment view count
     */
    public function incrementViews(int $id): bool
    {
        $sql = "UPDATE {$this->table} SET views = views + 1 WHERE id = ?";
        $stmt = $this->query($sql, [$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Get movie genres
     */
    public function getGenres(int $movieId): array
    {
        $sql = "SELECT g.* FROM genres g
                INNER JOIN movie_genres mg ON g.id = mg.genre_id
                WHERE mg.movie_id = ?";
        $stmt = $this->query($sql, [$movieId]);
        return $stmt->fetchAll();
    }

    /**
     * Attach genres to movie
     */
    public function attachGenres(int $movieId, array $genreIds): void
    {
        $sql = "INSERT IGNORE INTO movie_genres (movie_id, genre_id) VALUES (?, ?)";
        $stmt = $this->db->prepare($sql);

        foreach ($genreIds as $genreId) {
            $stmt->execute([$movieId, $genreId]);
        }
    }

    /**
     * Sync movie genres (replace all)
     */
    public function syncGenres(int $movieId, array $genreIds): void
    {
        // Delete existing
        $sql = "DELETE FROM movie_genres WHERE movie_id = ?";
        $this->query($sql, [$movieId]);

        // Attach new
        $this->attachGenres($movieId, $genreIds);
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
     * Get movies by TMDB ID
     */
    public function findByTmdbId(int $tmdbId): ?array
    {
        return $this->findBy('tmdb_id', $tmdbId);
    }
}
