<?php

namespace App\Models;

use App\Core\Model;

/**
 * Genre Model
 * 
 * Handles genre data
 */
class Genre extends Model
{
    protected string $table = 'genres';
    protected array $fillable = ['id', 'name', 'slug'];

    /**
     * Get all genres
     */
    public function getAllGenres(): array
    {
        return $this->all(100);
    }

    /**
     * Get genre by slug
     */
    public function findBySlug(string $slug): ?array
    {
        return $this->findBy('slug', $slug);
    }

    /**
     * Get movies count by genre
     */
    public function getMoviesCount(int $genreId): int
    {
        $sql = "SELECT COUNT(*) FROM movie_genres WHERE genre_id = ?";
        $stmt = $this->query($sql, [$genreId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Get series count by genre
     */
    public function getSeriesCount(int $genreId): int
    {
        $sql = "SELECT COUNT(*) FROM series_genres WHERE genre_id = ?";
        $stmt = $this->query($sql, [$genreId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Get popular genres (by content count)
     */
    public function getPopular(int $limit = 10): array
    {
        $sql = "SELECT g.*, 
                (SELECT COUNT(*) FROM movie_genres WHERE genre_id = g.id) as movie_count,
                (SELECT COUNT(*) FROM series_genres WHERE genre_id = g.id) as series_count
                FROM genres g
                ORDER BY (movie_count + series_count) DESC
                LIMIT ?";
        $stmt = $this->query($sql, [$limit]);
        return $stmt->fetchAll();
    }
}
