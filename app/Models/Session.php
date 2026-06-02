<?php

namespace App\Models;

use App\Core\Database;

class Session
{
    private static bool $tableEnsured = false;

    public function __construct()
    {
        $this->ensureTable();
    }

    /**
     * Register a new session for a user after login.
     */
    public function register(int $userId, string $sessionId): void
    {
        // Upsert: agar session already hai toh update karo
        Database::query(
            'INSERT INTO user_sessions (user_id, session_id, invalidated_at, created_at)
             VALUES (?, ?, NULL, NOW())
             ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), invalidated_at = NULL',
            [$userId, $sessionId]
        );
    }

    /**
     * Invalidate ALL active sessions for a user (called when admin changes role/status).
     */
    public function invalidateForUser(int $userId): void
    {
        Database::query(
            'UPDATE user_sessions SET invalidated_at = NOW() WHERE user_id = ? AND invalidated_at IS NULL',
            [$userId]
        );
    }

    /**
     * Check if a specific session has been invalidated.
     */
    public function isInvalidated(string $sessionId): bool
    {
        $row = Database::query(
            'SELECT invalidated_at FROM user_sessions WHERE session_id = ? LIMIT 1',
            [$sessionId]
        )->fetch();

        if (!$row) {
            return false; // Session record nahi hai — purana session, invalidate mat karo
        }

        return $row['invalidated_at'] !== null;
    }

    /**
     * Remove the session record on logout.
     */
    public function remove(string $sessionId): void
    {
        Database::query(
            'DELETE FROM user_sessions WHERE session_id = ?',
            [$sessionId]
        );
    }

    /**
     * Auto-create user_sessions table if it doesn't exist yet.
     */
    private function ensureTable(): void
    {
        if (self::$tableEnsured) {
            return;
        }

        Database::query(
            'CREATE TABLE IF NOT EXISTS user_sessions (
                id             INT AUTO_INCREMENT PRIMARY KEY,
                user_id        INT NOT NULL,
                session_id     VARCHAR(128) NOT NULL,
                invalidated_at DATETIME DEFAULT NULL,
                created_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_session (session_id),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )'
        );

        self::$tableEnsured = true;
    }
}
