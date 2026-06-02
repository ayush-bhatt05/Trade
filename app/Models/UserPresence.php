<?php

namespace App\Models;

use App\Core\Database;

class UserPresence
{
    private static bool $tableEnsured = false;

    public function __construct()
    {
        $this->ensureTable();
    }

    public function markOnline(int $userId): void
    {
        Database::query(
            'INSERT INTO user_last_seen (user_id, last_seen_at, is_online, updated_at)
             VALUES (?, NOW(), 1, NOW())
             ON DUPLICATE KEY UPDATE is_online = 1, updated_at = NOW()',
            [$userId]
        );
    }

    public function markOffline(int $userId): void
    {
        Database::query(
            'INSERT INTO user_last_seen (user_id, last_seen_at, is_online, updated_at)
             VALUES (?, NOW(), 0, NOW())
             ON DUPLICATE KEY UPDATE is_online = 0, last_seen_at = NOW(), updated_at = NOW()',
            [$userId]
        );
    }

    public function touch(int $userId): void
    {
        Database::query(
            'INSERT INTO user_last_seen (user_id, last_seen_at, is_online, updated_at)
             VALUES (?, NOW(), 1, NOW())
             ON DUPLICATE KEY UPDATE last_seen_at = NOW(), is_online = 1, updated_at = NOW()',
            [$userId]
        );
    }

    public function get(int $userId): array
    {
        return Database::query(
            'SELECT * FROM user_last_seen WHERE user_id = ? LIMIT 1',
            [$userId]
        )->fetch() ?: ['user_id' => $userId, 'is_online' => 0, 'last_seen_at' => null];
    }

    private function ensureTable(): void
    {
        if (self::$tableEnsured) {
            return;
        }

        Database::query(
            'CREATE TABLE IF NOT EXISTS user_last_seen (
                user_id      INT PRIMARY KEY,
                last_seen_at DATETIME DEFAULT NULL,
                is_online    TINYINT(1) NOT NULL DEFAULT 0,
                updated_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )'
        );

        self::$tableEnsured = true;
    }
}
