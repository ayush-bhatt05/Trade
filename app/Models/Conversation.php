<?php

namespace App\Models;

use App\Core\Database;

class Conversation
{
    private static bool $tablesEnsured = false;

    public function __construct()
    {
        $this->ensureTables();
    }

    public function findOrCreateForAd(int $adId, int $buyerId): array
    {
        $ad = (new Ad())->find($adId);
        if (!$ad || empty($ad['user_id'])) {
            return [];
        }

        $sellerId = (int) $ad['user_id'];
        if ($sellerId === $buyerId) {
            return [];
        }

        $conversation = Database::query(
            'SELECT c.*
             FROM conversations c
             INNER JOIN conversation_participants buyer ON buyer.conversation_id = c.id AND buyer.user_id = ?
             INNER JOIN conversation_participants seller ON seller.conversation_id = c.id AND seller.user_id = ?
             WHERE c.ad_id = ?
             LIMIT 1',
            [$buyerId, $sellerId, $adId]
        )->fetch();

        if ($conversation) {
            return $conversation;
        }

        Database::query(
            'INSERT INTO conversations (ad_id, created_by, created_at, updated_at) VALUES (?, ?, NOW(), NOW())',
            [$adId, $buyerId]
        );

        $conversationId = (int) Database::lastInsertId();
        $this->addParticipant($conversationId, $buyerId);
        $this->addParticipant($conversationId, $sellerId);

        return $this->findForUser($conversationId, $buyerId) ?: [];
    }

    public function findForUser(int $conversationId, int $userId): array|false
    {
        $conversation = Database::query(
            'SELECT c.*, ads.title AS ad_title, ads.price AS ad_price, ads.status AS ad_status
             FROM conversations c
             INNER JOIN conversation_participants cp ON cp.conversation_id = c.id AND cp.user_id = ?
             LEFT JOIN ads ON ads.id = c.ad_id
             WHERE c.id = ?
             LIMIT 1',
            [$userId, $conversationId]
        )->fetch();

        if (!$conversation) {
            return false;
        }

        $conversation['participants'] = $this->participants($conversationId);

        return $conversation;
    }

    public function forUser(int $userId, string $search = ''): array
    {
        new Message();
        new UserPresence();

        $params = [$userId, $userId, $userId];
        $searchSql = '';

        if ($search !== '') {
            $searchSql = ' AND (other_user.name LIKE ? OR ads.title LIKE ? OR latest.message LIKE ? OR latest.attachment_name LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $rows = Database::query(
            'SELECT c.id, c.ad_id, c.updated_at,
                    ads.title AS ad_title, ads.price AS ad_price,
                    other_user.id AS other_user_id, other_user.name AS other_name, other_user.city AS other_city,
                    COALESCE(
                        NULLIF(latest.message, \'\'),
                        CASE
                            WHEN latest.attachment_type = \'image\' THEN \'Photo attachment\'
                            WHEN latest.attachment_name IS NOT NULL THEN CONCAT(\'Attachment: \', latest.attachment_name)
                            ELSE \'\'
                        END
                    ) AS last_message,
                    latest.created_at AS last_message_at,
                    latest.sender_id AS last_sender_id,
                    latest.attachment_type AS last_attachment_type,
                    COALESCE(unread.total, 0) AS unread_count,
                    user_last_seen.last_seen_at
             FROM conversations c
             INNER JOIN conversation_participants mine ON mine.conversation_id = c.id AND mine.user_id = ?
             INNER JOIN conversation_participants other_cp ON other_cp.conversation_id = c.id AND other_cp.user_id <> ?
             INNER JOIN users other_user ON other_user.id = other_cp.user_id
             LEFT JOIN ads ON ads.id = c.ad_id
             LEFT JOIN messages latest ON latest.id = c.last_message_id
             LEFT JOIN user_last_seen ON user_last_seen.user_id = other_user.id
             LEFT JOIN (
                 SELECT conversation_id, COUNT(*) AS total
                 FROM messages
                 WHERE receiver_id = ? AND seen_status = 0 AND deleted_status = 0
                 GROUP BY conversation_id
             ) unread ON unread.conversation_id = c.id
             WHERE 1=1' . $searchSql . '
             ORDER BY COALESCE(latest.created_at, c.updated_at) DESC',
            $params
        )->fetchAll();

        foreach ($rows as &$row) {
            $row['other_avatar'] = strtoupper(substr((string) ($row['other_name'] ?? 'U'), 0, 1));
        }

        return $rows;
    }

    public function unreadTotal(int $userId): int
    {
        new Message();

        return (int) Database::query(
            'SELECT COUNT(*)
             FROM messages
             WHERE receiver_id = ? AND seen_status = 0 AND deleted_status = 0',
            [$userId]
        )->fetchColumn();
    }

    public function participants(int $conversationId): array
    {
        return Database::query(
            'SELECT users.id, users.name, users.email, users.city
             FROM conversation_participants
             INNER JOIN users ON users.id = conversation_participants.user_id
             WHERE conversation_participants.conversation_id = ?
             ORDER BY users.name ASC',
            [$conversationId]
        )->fetchAll();
    }

    public function participantIds(int $conversationId): array
    {
        $rows = Database::query(
            'SELECT user_id FROM conversation_participants WHERE conversation_id = ?',
            [$conversationId]
        )->fetchAll();

        return array_map('intval', array_column($rows, 'user_id'));
    }

    public function otherParticipant(int $conversationId, int $userId): array|false
    {
        return Database::query(
            'SELECT users.id, users.name, users.email, users.city, user_last_seen.last_seen_at
             FROM conversation_participants
             INNER JOIN users ON users.id = conversation_participants.user_id
             LEFT JOIN user_last_seen ON user_last_seen.user_id = users.id
             WHERE conversation_participants.conversation_id = ? AND conversation_participants.user_id <> ?
             LIMIT 1',
            [$conversationId, $userId]
        )->fetch();
    }

    public function touch(int $conversationId, int $messageId): void
    {
        Database::query(
            'UPDATE conversations SET last_message_id = ?, updated_at = NOW() WHERE id = ?',
            [$messageId, $conversationId]
        );
    }

    private function addParticipant(int $conversationId, int $userId): void
    {
        Database::query(
            'INSERT IGNORE INTO conversation_participants (conversation_id, user_id, joined_at) VALUES (?, ?, NOW())',
            [$conversationId, $userId]
        );
    }

    private function ensureTables(): void
    {
        if (self::$tablesEnsured) {
            return;
        }

        Database::query(
            'CREATE TABLE IF NOT EXISTS conversations (
                id              INT AUTO_INCREMENT PRIMARY KEY,
                ad_id           INT DEFAULT NULL,
                created_by      INT NOT NULL,
                last_message_id INT DEFAULT NULL,
                created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX conversations_updated_idx (updated_at),
                INDEX conversations_ad_idx (ad_id),
                FOREIGN KEY (ad_id) REFERENCES ads(id) ON DELETE SET NULL,
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
            )'
        );

        Database::query(
            'CREATE TABLE IF NOT EXISTS conversation_participants (
                id              INT AUTO_INCREMENT PRIMARY KEY,
                conversation_id INT NOT NULL,
                user_id         INT NOT NULL,
                joined_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
                last_read_at    DATETIME DEFAULT NULL,
                UNIQUE KEY conversation_participants_unique (conversation_id, user_id),
                INDEX conversation_participants_user_idx (user_id),
                FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )'
        );

        self::$tablesEnsured = true;
    }
}
