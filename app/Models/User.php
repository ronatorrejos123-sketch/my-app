<?php

namespace App\Models;

use App\Core\Model;

/**
 * User Model
 * 
 * Handles user data and authentication
 */
class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = [
        'username', 'email', 'password_hash', 'role', 'avatar', 
        'status', 'email_verified', 'last_login'
    ];

    /**
     * Create new user with hashed password
     */
    public function createUser(array $data): int
    {
        if (isset($data['password'])) {
            $data['password_hash'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
            unset($data['password']);
        }

        return $this->create($data);
    }

    /**
     * Verify user credentials
     */
    public function verifyCredentials(string $email, string $password): ?array
    {
        $user = $this->findBy('email', $email);

        if ($user && password_verify($password, $user['password_hash'])) {
            // Update last login
            $this->update($user['id'], ['last_login' => date('Y-m-d H:i:s')]);
            
            // Remove password hash from returned data
            unset($user['password_hash']);
            return $user;
        }

        return null;
    }

    /**
     * Get user by username or email
     */
    public function findByUsernameOrEmail(string $identifier): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE username = ? OR email = ? LIMIT 1";
        $stmt = $this->query($sql, [$identifier, $identifier]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Check if email exists
     */
    public function emailExists(string $email): bool
    {
        return $this->findBy('email', $email) !== null;
    }

    /**
     * Check if username exists
     */
    public function usernameExists(string $username): bool
    {
        return $this->findBy('username', $username) !== null;
    }

    /**
     * Get user's watchlist
     */
    public function getWatchlist(int $userId, ?string $contentType = null): array
    {
        $sql = "SELECT w.*, 
                CASE 
                    WHEN w.content_type = 'movie' THEN m.title
                    WHEN w.content_type = 'series' THEN s.title
                END as title,
                CASE 
                    WHEN w.content_type = 'movie' THEN m.poster_url
                    WHEN w.content_type = 'series' THEN s.poster_url
                END as poster_url
                FROM user_watchlist w
                LEFT JOIN movies m ON w.content_type = 'movie' AND w.content_id = m.id
                LEFT JOIN tv_series s ON w.content_type = 'series' AND w.content_id = s.id
                WHERE w.user_id = ?";
        
        $params = [$userId];

        if ($contentType) {
            $sql .= " AND w.content_type = ?";
            $params[] = $contentType;
        }

        $sql .= " ORDER BY w.added_at DESC";

        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Get user's viewing history
     */
    public function getViewingHistory(int $userId, int $limit = 20): array
    {
        $sql = "SELECT h.*, 
                CASE 
                    WHEN h.content_type = 'movie' THEN m.title
                    WHEN h.content_type = 'series' THEN s.title
                    WHEN h.content_type = 'episode' THEN e.title
                END as title,
                CASE 
                    WHEN h.content_type = 'movie' THEN m.poster_url
                    WHEN h.content_type = 'series' THEN s.poster_url
                    WHEN h.content_type = 'episode' THEN s.poster_url
                END as poster_url
                FROM viewing_history h
                LEFT JOIN movies m ON h.content_type = 'movie' AND h.content_id = m.id
                LEFT JOIN tv_series s ON h.content_type IN ('series', 'episode') AND h.content_id = s.id
                LEFT JOIN episodes e ON h.content_type = 'episode' AND h.content_id = e.id
                WHERE h.user_id = ?
                ORDER BY h.watched_at DESC
                LIMIT ?";

        $stmt = $this->query($sql, [$userId, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Add to watchlist
     */
    public function addToWatchlist(int $userId, int $contentId, string $contentType): bool
    {
        $sql = "INSERT IGNORE INTO user_watchlist (user_id, content_id, content_type) VALUES (?, ?, ?)";
        $stmt = $this->query($sql, [$userId, $contentId, $contentType]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Remove from watchlist
     */
    public function removeFromWatchlist(int $userId, int $contentId, string $contentType): bool
    {
        $sql = "DELETE FROM user_watchlist WHERE user_id = ? AND content_id = ? AND content_type = ?";
        $stmt = $this->query($sql, [$userId, $contentId, $contentType]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Update viewing progress
     */
    public function updateViewingProgress(int $userId, int $contentId, string $contentType, int $watchTime, int $progress): bool
    {
        $sql = "INSERT INTO viewing_history (user_id, content_id, content_type, watch_time, progress, completed)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                watch_time = ?, progress = ?, completed = ?, updated_at = CURRENT_TIMESTAMP";
        
        $completed = $progress >= 90 ? 1 : 0;
        $stmt = $this->query($sql, [
            $userId, $contentId, $contentType, $watchTime, $progress, $completed,
            $watchTime, $progress, $completed
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Get users for admin panel
     */
    public function getUsersForAdmin(int $limit = 50, int $offset = 0, ?string $search = null): array
    {
        $sql = "SELECT id, username, email, role, status, created_at, last_login FROM {$this->table}";
        $params = [];

        if ($search) {
            $sql .= " WHERE username LIKE ? OR email LIKE ?";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }
}
