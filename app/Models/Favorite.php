<?php

namespace App\Models;

use App\Core\Database;

class Favorite
{
    private static bool $tableEnsured = false;

    public function __construct()
    {
        $this->ensureTable();
    }

    public function likedAdIds(int $userId): array
    {
        $rows = Database::query(
            'SELECT ad_id FROM favorites WHERE user_id = ? ORDER BY created_at DESC',
            [$userId]
        )->fetchAll();

        return array_map('intval', array_column($rows, 'ad_id'));
    }

    public function forUser(int $userId): array
    {
        $ads = Database::query(
            'SELECT ads.*, categories.name AS category,
                    users.name AS seller_name, users.email AS seller_email,
                    users.mobile AS seller_mobile, users.city AS seller_city,
                    favorites.created_at AS favorited_at
             FROM favorites
             INNER JOIN ads ON favorites.ad_id = ads.id
             LEFT JOIN categories ON ads.category_id = categories.id
             LEFT JOIN users ON ads.user_id = users.id
             WHERE favorites.user_id = ? AND ads.status = ?
             ORDER BY favorites.created_at DESC',
            [$userId, 'active']
        )->fetchAll();

        $adModel = new Ad();
        foreach ($ads as &$ad) {
            $ad['images'] = $adModel->getImages((int) $ad['id']);
        }

        return $ads;
    }

    public function isLiked(int $userId, int $adId): bool
    {
        return (bool) Database::query(
            'SELECT 1 FROM favorites WHERE user_id = ? AND ad_id = ? LIMIT 1',
            [$userId, $adId]
        )->fetch();
    }

    public function toggle(int $userId, int $adId): array
    {
        if ($this->isLiked($userId, $adId)) {
            Database::query('DELETE FROM favorites WHERE user_id = ? AND ad_id = ?', [$userId, $adId]);

            return [
                'liked' => false,
                'count' => $this->countForAd($adId),
            ];
        }

        Database::query(
            'INSERT IGNORE INTO favorites (user_id, ad_id, created_at) VALUES (?, ?, NOW())',
            [$userId, $adId]
        );

        return [
            'liked' => true,
            'count' => $this->countForAd($adId),
        ];
    }

    public function countForAd(int $adId): int
    {
        $row = Database::query('SELECT COUNT(*) AS total FROM favorites WHERE ad_id = ?', [$adId])->fetch();

        return (int) ($row['total'] ?? 0);
    }

    private function ensureTable(): void
    {
        if (self::$tableEnsured) {
            return;
        }

        Database::query(
            'CREATE TABLE IF NOT EXISTS favorites (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                user_id    INT NOT NULL,
                ad_id      INT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY favorites_user_ad_unique (user_id, ad_id),
                INDEX favorites_user_created_idx (user_id, created_at),
                INDEX favorites_ad_idx (ad_id),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (ad_id) REFERENCES ads(id) ON DELETE CASCADE
            )'
        );

        self::$tableEnsured = true;
    }
}
