<?php

namespace App\Models;

use App\Core\Database;

class Message
{
    private static bool $tablesEnsured = false;

    public function __construct()
    {
        $this->ensureTables();
    }

    public function create(int $conversationId, int $senderId, int $receiverId, string $message, ?array $attachment = null): array
    {
        Database::query(
            'INSERT INTO messages (
                message_id, conversation_id, sender_id, receiver_id, message,
                seen_status, delivered_status, deleted_status,
                attachment_type, attachment_url, attachment_name, attachment_mime, attachment_size,
                created_at
             ) VALUES (?, ?, ?, ?, ?, 0, 0, 0, ?, ?, ?, ?, ?, NOW())',
            [
                $this->uuid(),
                $conversationId,
                $senderId,
                $receiverId,
                $message,
                $attachment['type'] ?? null,
                $attachment['url'] ?? null,
                $attachment['name'] ?? null,
                $attachment['mime'] ?? null,
                $attachment['size'] ?? null,
            ]
        );

        $messageId = (int) Database::lastInsertId();

        Database::query(
            'INSERT INTO message_status (message_id, user_id, status, created_at)
             VALUES (?, ?, ?, NOW()), (?, ?, ?, NOW())',
            [$messageId, $senderId, 'sent', $messageId, $receiverId, 'sent']
        );

        (new Conversation())->touch($conversationId, $messageId);

        return $this->find($messageId) ?: [];
    }

    public function find(int $messageId): array|false
    {
        return Database::query(
            'SELECT messages.*, sender.name AS sender_name, receiver.name AS receiver_name
             FROM messages
             INNER JOIN users sender ON sender.id = messages.sender_id
             INNER JOIN users receiver ON receiver.id = messages.receiver_id
             WHERE messages.id = ?
             LIMIT 1',
            [$messageId]
        )->fetch();
    }

    public function forConversation(int $conversationId, int $userId, int $beforeId = 0, int $limit = 40): array
    {
        $conversation = (new Conversation())->findForUser($conversationId, $userId);
        if (!$conversation) {
            return [];
        }

        $params = [$conversationId];
        $beforeSql = '';
        if ($beforeId > 0) {
            $beforeSql = ' AND messages.id < ?';
            $params[] = $beforeId;
        }

        $limit = max(1, min($limit, 80));

        $rows = Database::query(
            'SELECT messages.*, sender.name AS sender_name
             FROM messages
             INNER JOIN users sender ON sender.id = messages.sender_id
             WHERE messages.conversation_id = ? AND messages.deleted_status = 0' . $beforeSql . '
             ORDER BY messages.id DESC
             LIMIT ' . $limit,
            $params
        )->fetchAll();

        return array_reverse($rows);
    }

    public function afterId(int $conversationId, int $userId, int $afterId = 0, int $limit = 50): array
    {
        $conversation = (new Conversation())->findForUser($conversationId, $userId);
        if (!$conversation) {
            return [];
        }

        $limit = max(1, min($limit, 80));

        return Database::query(
            'SELECT messages.*, sender.name AS sender_name
             FROM messages
             INNER JOIN users sender ON sender.id = messages.sender_id
             WHERE messages.conversation_id = ? AND messages.deleted_status = 0 AND messages.id > ?
             ORDER BY messages.id ASC
             LIMIT ' . $limit,
            [$conversationId, max(0, $afterId)]
        )->fetchAll();
    }

    public function statusesForSender(int $conversationId, int $senderId, int $limit = 80): array
    {
        $conversation = (new Conversation())->findForUser($conversationId, $senderId);
        if (!$conversation) {
            return [];
        }

        $limit = max(1, min($limit, 120));

        $rows = Database::query(
            'SELECT id, seen_status, delivered_status, read_at, delivered_at
             FROM messages
             WHERE conversation_id = ? AND sender_id = ? AND deleted_status = 0
             ORDER BY id DESC
             LIMIT ' . $limit,
            [$conversationId, $senderId]
        )->fetchAll();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'seen' => (int) ($row['seen_status'] ?? 0) === 1,
            'delivered' => (int) ($row['delivered_status'] ?? 0) === 1,
            'read_at' => $row['read_at'] ?? null,
            'delivered_at' => $row['delivered_at'] ?? null,
        ], $rows);
    }

    public function markDelivered(int $conversationId, int $receiverId): void
    {
        Database::query(
            'UPDATE messages
             SET delivered_status = 1, delivered_at = COALESCE(delivered_at, NOW())
             WHERE conversation_id = ? AND receiver_id = ? AND delivered_status = 0',
            [$conversationId, $receiverId]
        );

        Database::query(
            'UPDATE message_status
             INNER JOIN messages ON messages.id = message_status.message_id
             SET message_status.status = ?, message_status.created_at = NOW()
             WHERE messages.conversation_id = ? AND messages.receiver_id = ? AND message_status.user_id = ?',
            ['delivered', $conversationId, $receiverId, $receiverId]
        );
    }

    public function markSeen(int $conversationId, int $receiverId): void
    {
        Database::query(
            'UPDATE messages
             SET seen_status = 1, delivered_status = 1,
                 read_at = COALESCE(read_at, NOW()),
                 delivered_at = COALESCE(delivered_at, NOW())
             WHERE conversation_id = ? AND receiver_id = ? AND seen_status = 0',
            [$conversationId, $receiverId]
        );

        Database::query(
            'UPDATE conversation_participants
             SET last_read_at = NOW()
             WHERE conversation_id = ? AND user_id = ?',
            [$conversationId, $receiverId]
        );

        Database::query(
            'UPDATE message_status
             INNER JOIN messages ON messages.id = message_status.message_id
             SET message_status.status = ?, message_status.created_at = NOW()
             WHERE messages.conversation_id = ? AND messages.receiver_id = ? AND message_status.user_id = ?',
            ['seen', $conversationId, $receiverId, $receiverId]
        );
    }

    private function ensureTables(): void
    {
        if (self::$tablesEnsured) {
            return;
        }

        new Conversation();

        Database::query(
            'CREATE TABLE IF NOT EXISTS messages (
                id                INT AUTO_INCREMENT PRIMARY KEY,
                message_id        CHAR(36) NOT NULL,
                conversation_id   INT NOT NULL,
                sender_id         INT NOT NULL,
                receiver_id       INT NOT NULL,
                message           TEXT NOT NULL,
                seen_status       TINYINT(1) NOT NULL DEFAULT 0,
                delivered_status  TINYINT(1) NOT NULL DEFAULT 0,
                deleted_status    TINYINT(1) NOT NULL DEFAULT 0,
                attachment_type   VARCHAR(24) DEFAULT NULL,
                attachment_url    VARCHAR(500) DEFAULT NULL,
                attachment_name   VARCHAR(255) DEFAULT NULL,
                attachment_mime   VARCHAR(120) DEFAULT NULL,
                attachment_size   INT DEFAULT NULL,
                read_at           DATETIME DEFAULT NULL,
                delivered_at      DATETIME DEFAULT NULL,
                created_at        DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX messages_conversation_id_idx (conversation_id, id),
                INDEX messages_receiver_seen_idx (receiver_id, seen_status),
                FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
                FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
            )'
        );

        $this->ensureMessageColumns();

        Database::query(
            'CREATE TABLE IF NOT EXISTS message_status (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                message_id INT NOT NULL,
                user_id    INT NOT NULL,
                status     VARCHAR(24) NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY message_status_unique (message_id, user_id),
                INDEX message_status_user_idx (user_id, status),
                FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )'
        );

        self::$tablesEnsured = true;
    }

    private function ensureMessageColumns(): void
    {
        $columns = [
            'attachment_type' => 'ALTER TABLE messages ADD COLUMN attachment_type VARCHAR(24) DEFAULT NULL AFTER deleted_status',
            'attachment_url' => 'ALTER TABLE messages ADD COLUMN attachment_url VARCHAR(500) DEFAULT NULL AFTER attachment_type',
            'attachment_name' => 'ALTER TABLE messages ADD COLUMN attachment_name VARCHAR(255) DEFAULT NULL AFTER attachment_url',
            'attachment_mime' => 'ALTER TABLE messages ADD COLUMN attachment_mime VARCHAR(120) DEFAULT NULL AFTER attachment_name',
            'attachment_size' => 'ALTER TABLE messages ADD COLUMN attachment_size INT DEFAULT NULL AFTER attachment_mime',
            'read_at' => 'ALTER TABLE messages ADD COLUMN read_at DATETIME DEFAULT NULL AFTER attachment_size',
            'delivered_at' => 'ALTER TABLE messages ADD COLUMN delivered_at DATETIME DEFAULT NULL AFTER read_at',
        ];

        foreach ($columns as $column => $sql) {
            if (!$this->hasColumn($column)) {
                Database::query($sql);
            }
        }
    }

    private function hasColumn(string $column): bool
    {
        return (bool) Database::query(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
            ['messages', $column]
        )->fetch();
    }

    private function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
