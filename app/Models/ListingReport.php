<?php

namespace App\Models;

use App\Core\Database;

class ListingReport
{
    public const REASONS = [
        'Spam',
        'Fake Listing',
        'Wrong Information',
        'Fraud',
        'Other',
    ];

    private static bool $tableEnsured = false;

    public function __construct()
    {
        $this->ensureTable();
    }

    public function exists(int $userId, int $adId): bool
    {
        return (bool) Database::query(
            'SELECT 1 FROM listing_reports WHERE user_id = ? AND ad_id = ? LIMIT 1',
            [$userId, $adId]
        )->fetch();
    }

    public function recentCount(int $userId, int $minutes = 10): int
    {
        $row = Database::query(
            'SELECT COUNT(*) AS total
             FROM listing_reports
             WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)',
            [$userId, $minutes]
        )->fetch();

        return (int) ($row['total'] ?? 0);
    }

    public function create(int $userId, int $adId, string $reason, ?string $message = null): array
    {
        Database::query(
            'INSERT INTO listing_reports (user_id, ad_id, reason, message, created_at)
             VALUES (?, ?, ?, ?, NOW())',
            [$userId, $adId, $reason, $message]
        );

        $id = (int) Database::lastInsertId();

        return Database::query('SELECT * FROM listing_reports WHERE id = ?', [$id])->fetch() ?: [];
    }

    private function ensureTable(): void
    {
        if (self::$tableEnsured) {
            return;
        }

        Database::query(
            'CREATE TABLE IF NOT EXISTS listing_reports (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                user_id    INT NOT NULL,
                ad_id      INT NOT NULL,
                reason     VARCHAR(80) NOT NULL,
                message    VARCHAR(500) DEFAULT NULL,
                status     VARCHAR(24) NOT NULL DEFAULT \'open\',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY listing_reports_user_ad_unique (user_id, ad_id),
                INDEX listing_reports_ad_idx (ad_id),
                INDEX listing_reports_user_created_idx (user_id, created_at),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (ad_id) REFERENCES ads(id) ON DELETE CASCADE
            )'
        );

        self::$tableEnsured = true;
    }
}
