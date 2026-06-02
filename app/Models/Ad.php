<?php

namespace App\Models;

use App\Core\Database;

class Ad
{
    private static bool $tableEnsured = false;

    public function __construct()
    {  
        $this->ensureAdImagesTable();
    }

    /**
     * Return all ads from the database.
     */
    public function all(): array
    {
        $ads = Database::query(
            'SELECT ads.*, categories.name AS category,
                    users.name AS seller_name, users.email AS seller_email,
                    users.mobile AS seller_mobile, users.city AS seller_city
             FROM ads
             LEFT JOIN categories ON ads.category_id = categories.id
             LEFT JOIN users ON ads.user_id = users.id
             ORDER BY ads.created_at DESC'
        )->fetchAll();

        foreach ($ads as &$ad) {
            $ad['images'] = $this->getImages((int) $ad['id']);
        }

        return $ads;
    }

    /**
     * Return only active / approved ads.
     */
    public function active(): array
    {
        return array_values(
            array_filter(
                $this->all(),
                fn (array $ad): bool => ($ad['status'] ?? 'active') === 'active'
            )
        );
    }

    public function activeForUser(int $userId): array
    {
        return array_values(
            array_filter(
                $this->forUser($userId),
                fn (array $ad): bool => ($ad['status'] ?? 'active') === 'active'
            )
        );
    }

    /**
     * Find a single ad by its ID.
     */
    public function find(int $id): array|false
    {
        $ad = Database::query(
            'SELECT ads.*, categories.name AS category,
                    users.name AS seller_name, users.email AS seller_email,
                    users.mobile AS seller_mobile, users.city AS seller_city
             FROM ads
             LEFT JOIN categories ON ads.category_id = categories.id
             LEFT JOIN users ON ads.user_id = users.id
             WHERE ads.id = ?',
            [$id]
        )->fetch();

        if ($ad) {
            $ad['images'] = $this->getImages($id);
        }

        return $ad;
    }

    /**
     * Return all ads for a specific user (used on profile page).
     */
    public function forUser(int $userId): array
    {
        $ads = Database::query(
            'SELECT ads.*, categories.name AS category,
                    users.name AS seller_name, users.email AS seller_email,
                    users.mobile AS seller_mobile, users.city AS seller_city
             FROM ads
             LEFT JOIN categories ON ads.category_id = categories.id
             LEFT JOIN users ON ads.user_id = users.id
             WHERE ads.user_id = ?
             ORDER BY ads.created_at DESC',
            [$userId]
        )->fetchAll();

        foreach ($ads as &$ad) {
            $ad['images'] = $this->getImages((int) $ad['id']);
        }

        return $ads;
    }

    /**
     * Insert or update an ad. Returns the ad ID.
     */
    public function save(array $data): int
    {
        $id          = (int) ($data['id'] ?? 0);
        $title       = $data['title']       ?? '';
        $description = $data['description'] ?? '';
        $price       = $data['price']       ?? 0;
        $location    = $data['location']    ?? '';
        $status      = $data['status']      ?? 'active';

        // Category: support both category_id (int) and category (name string)
        $categoryId = $data['category_id'] ?? null;
        if ($categoryId === null && !empty($data['category'])) {
            $cat = Database::query(
                'SELECT id FROM categories WHERE name = ? LIMIT 1',
                [trim($data['category'])]
            )->fetch();
            $categoryId = $cat ? (int) $cat['id'] : null;
        }

        $userId = $data['user_id'] ?? null;

        if ($id > 0) {
            Database::query(
                'UPDATE ads SET title = ?, description = ?, price = ?, location = ?, category_id = ?, status = ? WHERE id = ?',
                [$title, $description, $price, $location, $categoryId, $status, $id]
            );
            return $id;
        }

        Database::query(
            'INSERT INTO ads (title, description, price, location, category_id, user_id, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
            [$title, $description, $price, $location, $categoryId, $userId, $status]
        );

        return (int) Database::lastInsertId();
    }

    /**
     * Save uploaded image filenames for an ad.
     * @param int      $adId
     * @param string[] $filenames
     */
    public function saveImages(int $adId, array $filenames): void
    {
        foreach ($filenames as $order => $filename) {
            Database::query(
                'INSERT INTO ad_images (ad_id, filename, sort_order) VALUES (?, ?, ?)',
                [$adId, $filename, $order]
            );
        }
    }

    /**
     * Get all image filenames for an ad, ordered by sort_order.
     * @return array<int, string>
     */
    public function getImages(int $adId): array
    {
        $rows = Database::query(
            'SELECT filename FROM ad_images WHERE ad_id = ? ORDER BY sort_order ASC',
            [$adId]
        )->fetchAll();

        return array_column($rows, 'filename');
    }

    /**
     * Delete all image records (and physical files) for an ad.
     */
    public function deleteImages(int $adId): void
    {
        $filenames = $this->getImages($adId);
        $uploadDir = dirname(__DIR__, 2) . '/public/uploads/ads/';

        foreach ($filenames as $filename) {
            $path = $uploadDir . $filename;
            if (is_file($path)) {
                @unlink($path);
            }
        }

        Database::query('DELETE FROM ad_images WHERE ad_id = ?', [$adId]);
    }

    /**
     * Delete an ad by its ID (also removes images).
     */
    public function delete(int $id): void
    {
        $this->deleteImages($id);
        Database::query('DELETE FROM ads WHERE id = ?', [$id]);
    }

    /**
     * Delete an ad only if it belongs to the given user.
     */
    public function deleteForUser(int $id, int $userId): void
    {
        $ad = Database::query(
            'SELECT id FROM ads WHERE id = ? AND user_id = ? LIMIT 1',
            [$id, $userId]
        )->fetch();

        if ($ad) {
            $this->deleteImages($id);
            Database::query('DELETE FROM ads WHERE id = ?', [$id]);
        }
    }

    /**
     * Auto-create ad_images table if it doesn't exist yet.
     */
    private function ensureAdImagesTable(): void
    {
        if (self::$tableEnsured) {
            return;
        }

        Database::query(
            'CREATE TABLE IF NOT EXISTS ad_images (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                ad_id      INT NOT NULL,
                filename   VARCHAR(255) NOT NULL,
                sort_order TINYINT DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (ad_id) REFERENCES ads(id) ON DELETE CASCADE
            )'
        );

        self::$tableEnsured = true;
    }
}
