<?php

namespace App\Models;

use App\Core\Model;

/**
 * Live Channel Model
 * 
 * Handles live TV channel data
 */
class LiveChannel extends Model
{
    protected string $table = 'live_channels';
    protected array $fillable = [
        'name', 'slug', 'description', 'logo_url', 'stream_url',
        'stream_format', 'category', 'country', 'language',
        'status', 'featured', 'viewers', 'sort_order'
    ];

    /**
     * Create channel with auto-generated slug
     */
    public function createChannel(array $data): int
    {
        if (!isset($data['slug']) && isset($data['name'])) {
            $data['slug'] = $this->generateUniqueSlug($data['name']);
        }

        return $this->create($data);
    }

    /**
     * Get channel by slug
     */
    public function findBySlug(string $slug): ?array
    {
        return $this->findBy('slug', $slug);
    }

    /**
     * Get active channels
     */
    public function getActive(int $limit = 100, int $offset = 0): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE status = 'active' 
                ORDER BY sort_order ASC, name ASC LIMIT ? OFFSET ?";
        $stmt = $this->query($sql, [$limit, $offset]);
        return $stmt->fetchAll();
    }

    /**
     * Get channels by category
     */
    public function getByCategory(string $category, int $limit = 100): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE status = 'active' AND category = ? 
                ORDER BY sort_order ASC, name ASC LIMIT ?";
        $stmt = $this->query($sql, [$category, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get channels by country
     */
    public function getByCountry(string $country, int $limit = 100): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE status = 'active' AND country = ? 
                ORDER BY sort_order ASC, name ASC LIMIT ?";
        $stmt = $this->query($sql, [$country, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get featured channels
     */
    public function getFeatured(int $limit = 10): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE status = 'active' AND featured = 1 
                ORDER BY viewers DESC, sort_order ASC LIMIT ?";
        $stmt = $this->query($sql, [$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get all categories
     */
    public function getCategories(): array
    {
        $sql = "SELECT DISTINCT category, COUNT(*) as channel_count 
                FROM {$this->table} WHERE status = 'active' AND category IS NOT NULL 
                GROUP BY category ORDER BY category ASC";
        $stmt = $this->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get all countries
     */
    public function getCountries(): array
    {
        $sql = "SELECT DISTINCT country, COUNT(*) as channel_count 
                FROM {$this->table} WHERE status = 'active' AND country IS NOT NULL 
                GROUP BY country ORDER BY country ASC";
        $stmt = $this->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Search channels
     */
    public function search(string $query, int $limit = 50): array
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE status = 'active' AND (name LIKE ? OR description LIKE ? OR category LIKE ?)
                ORDER BY name ASC LIMIT ?";
        $searchTerm = "%{$query}%";
        $stmt = $this->query($sql, [$searchTerm, $searchTerm, $searchTerm, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Increment viewer count
     */
    public function incrementViewers(int $id): bool
    {
        $sql = "UPDATE {$this->table} SET viewers = viewers + 1 WHERE id = ?";
        $stmt = $this->query($sql, [$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Decrement viewer count
     */
    public function decrementViewers(int $id): bool
    {
        $sql = "UPDATE {$this->table} SET viewers = GREATEST(viewers - 1, 0) WHERE id = ?";
        $stmt = $this->query($sql, [$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Update channel status
     */
    public function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['active', 'inactive'])) {
            return false;
        }

        $sql = "UPDATE {$this->table} SET status = ? WHERE id = ?";
        $stmt = $this->query($sql, [$status, $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Bulk update sort order
     */
    public function updateSortOrder(array $orderMap): bool
    {
        $sql = "UPDATE {$this->table} SET sort_order = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);

        foreach ($orderMap as $id => $order) {
            $stmt->execute([$order, $id]);
        }

        return true;
    }

    /**
     * Generate unique slug
     */
    private function generateUniqueSlug(string $name): string
    {
        $slug = $this->generateSlug($name);
        $originalSlug = $slug;
        $count = 1;

        while ($this->findBy('slug', $slug)) {
            $slug = $originalSlug . '-' . $count;
            $count++;
        }

        return $slug;
    }
}
