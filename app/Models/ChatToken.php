<?php

namespace App\Models;

use App\Core\Database;

class ChatToken
{
    private static bool $tableEnsured = false;

    public function __construct()
    {
        $this->ensureTable();
    }

    public function issue(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        Database::query(
            'INSERT INTO chat_ws_tokens (user_id, session_hash, token_hash, expires_at, created_at)
             VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE), NOW())',
            [$userId, hash('sha256', session_id()), hash('sha256', $token)]
        );

        return $token;
    }

    public function validate(string $token): ?array
    {
        if ($token === '') {
            return null;
        }

        $row = Database::query(
            'SELECT chat_ws_tokens.*, users.name, users.email, users.role, users.status
             FROM chat_ws_tokens
             INNER JOIN users ON users.id = chat_ws_tokens.user_id
             WHERE chat_ws_tokens.token_hash = ? AND chat_ws_tokens.expires_at > NOW()
             LIMIT 1',
            [hash('sha256', $token)]
        )->fetch();

        if (!$row || ($row['status'] ?? 'active') !== 'active') {
            return null;
        }

        return [
            'id' => (int) $row['user_id'],
            'name' => $row['name'],
            'email' => $row['email'],
            'role' => $row['role'],
        ];
    }

    public function prune(): void
    {
        Database::query('DELETE FROM chat_ws_tokens WHERE expires_at <= NOW()');
    }

    public function revokeCurrentSession(): void
    {
        Database::query(
            'DELETE FROM chat_ws_tokens WHERE session_hash = ?',
            [hash('sha256', session_id())]
        );
    }

    private function ensureTable(): void
    {
        if (self::$tableEnsured) {
            return;
        }

        Database::query(
            'CREATE TABLE IF NOT EXISTS chat_ws_tokens (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                user_id    INT NOT NULL,
                session_hash CHAR(64) NOT NULL,
                token_hash CHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY chat_ws_tokens_hash_unique (token_hash),
                INDEX chat_ws_tokens_user_idx (user_id),
                INDEX chat_ws_tokens_session_idx (session_hash),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )'
        );

        if (!$this->hasColumn('session_hash')) {
            Database::query('ALTER TABLE chat_ws_tokens ADD COLUMN session_hash CHAR(64) NOT NULL DEFAULT "" AFTER user_id');
            Database::query('ALTER TABLE chat_ws_tokens ADD INDEX chat_ws_tokens_session_idx (session_hash)');
        }

        self::$tableEnsured = true;
    }

    private function hasColumn(string $column): bool
    {
        return (bool) Database::query(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
            ['chat_ws_tokens', $column]
        )->fetch();
    }
}
