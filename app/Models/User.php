<?php

namespace App\Models;

use App\Core\Database;

class User
{
    private static bool $verificationColumnsEnsured = false;
    private static bool $passwordResetColumnsEnsured = false;
    private static bool $premiumColumnsEnsured = false;

    public function __construct()
    {
        $this->ensureVerificationColumns();
        $this->ensurePasswordResetColumns();
        $this->ensurePremiumColumns();
    }

    public function all(): array
    {
        return Database::query('SELECT * FROM users')->fetchAll();
    }

    public function filter(array $filters): array
    {
        $where = [];
        $params = [];

        $id = trim((string) ($filters['id'] ?? ''));
        if ($id !== '' && ctype_digit($id)) {
            $where[] = 'id = ?';
            $params[] = (int) $id;
        }

        $name = trim((string) ($filters['name'] ?? ''));
        if ($name !== '') {
            $where[] = 'name LIKE ?';
            $params[] = '%' . $name . '%';
        }

        $email = trim((string) ($filters['email'] ?? ''));
        if ($email !== '') {
            $where[] = 'email LIKE ?';
            $params[] = '%' . $email . '%';
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if (in_array($status, ['active', 'pending', 'blocked'], true)) {
            $where[] = 'status = ?';
            $params[] = $status;
        }

        $sql = 'SELECT * FROM users';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY id ASC';

        return Database::query($sql, $params)->fetchAll();
    }

    public function searchByField(string $field, string $term): array
    {
        $term = trim($term);
        if ($term === '') {
            return [];
        }

        if ($field === 'id') {
            if (!ctype_digit($term)) {
                return [];
            }

            return Database::query('SELECT * FROM users WHERE id = ? ORDER BY id ASC', [(int) $term])->fetchAll();
        }

        if ($field === 'name') {
            return Database::query('SELECT * FROM users WHERE name LIKE ? ORDER BY id ASC', ['%' . $term . '%'])->fetchAll();
        }

        if ($field === 'email') {
            return Database::query('SELECT * FROM users WHERE email LIKE ? ORDER BY id ASC', ['%' . $term . '%'])->fetchAll();
        }

        if ($field === 'status') {
            $status = strtolower($term);
            $status = $status === 'blacked' ? 'blocked' : $status;

            if (!in_array($status, ['active', 'pending', 'blocked'], true)) {
                return [];
            }

            return Database::query('SELECT * FROM users WHERE status = ? ORDER BY id ASC', [$status])->fetchAll();
        }

        return [];
    }

    public function search(string $query, string $status = ''): array
    {
        $query = trim($query);
        $status = strtolower(trim($status));
        $status = $status === 'blacked' ? 'blocked' : $status;

        $where = [];
        $params = [];

        if ($query !== '') {
            $plainQuery = ltrim($query, '#');
            $searchParts = [
                'name LIKE ?',
                'email LIKE ?',
            ];
            $searchParams = [
                '%' . $query . '%',
                '%' . $query . '%',
            ];

            if (ctype_digit($plainQuery)) {
                $searchParts[] = 'id = ?';
                $searchParams[] = (int) $plainQuery;
            }

            $where[] = '(' . implode(' OR ', $searchParts) . ')';
            $params = array_merge($params, $searchParams);
        }

        if (in_array($status, ['active', 'pending', 'blocked'], true)) {
            $where[] = 'status = ?';
            $params[] = $status;
        }

        $sql = 'SELECT * FROM users';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY id ASC';

        return Database::query($sql, $params)->fetchAll();
    }

    public function create(array $data): array
    {
        $role = $data['role'] ?? 'user';
        $status = $data['status'] ?? 'pending';
        $emailVerifiedAt = $data['email_verified_at'] ?? ($status === 'active' ? date('Y-m-d H:i:s') : null);

        $sql = 'INSERT INTO users (name, email, password, mobile, city, role, status, email_verification_token, email_verification_expires_at, email_verified_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        Database::query($sql, [
            $data['name'] ?? '',
            $data['email'] ?? '',
            $data['password'] ?? '',
            $data['mobile'] ?? '',
            $data['city'] ?? '',
            $role,
            $status,
            $data['email_verification_token'] ?? null,
            $data['email_verification_expires_at'] ?? null,
            $emailVerifiedAt,
        ]);

        $id = Database::lastInsertId();
        return Database::query('SELECT * FROM users WHERE id = ?', [$id])->fetch() ?: [];
    }

    public function findByEmail(string $email): ?array
    {
        $user = Database::query('SELECT * FROM users WHERE email = ?', [$email])->fetch();
        return $user ?: null;
    }

    public function findById(int $id): ?array
    {
        $user = Database::query('SELECT * FROM users WHERE id = ?', [$id])->fetch();
        return $user ?: null;
    }

    public function findByVerificationToken(string $token): ?array
    {
        if ($token === '') {
            return null;
        }

        $user = Database::query('SELECT * FROM users WHERE email_verification_token = ? LIMIT 1', [$token])->fetch();
        return $user ?: null;
    }

    public function markEmailVerified(int $id): void
    {
        Database::query(
            'UPDATE users SET status = ?, email_verification_token = NULL, email_verification_expires_at = NULL, email_verified_at = ? WHERE id = ?',
            ['active', date('Y-m-d H:i:s'), $id]
        );
    }

    public function update(int $id, array $data): void
    {
        $allowed = ['name', 'email', 'password', 'mobile', 'city', 'role', 'status', 'email_verification_token', 'email_verification_expires_at', 'email_verified_at', 'password_reset_token_hash', 'password_reset_expires_at', 'is_premium', 'premium_until'];
        $fields = [];
        $params = [];

        foreach ($data as $key => $value) {
            if ($key !== 'id' && in_array($key, $allowed, true)) {
                $fields[] = "$key = ?";
                $params[] = $value;
            }
        }

        if (empty($fields)) {
            return;
        }

        $params[] = $id;
        $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?';

        Database::query($sql, $params);
    }

    public function delete(int $id): void
    {
        Database::query('DELETE FROM users WHERE id = ?', [$id]);
    }

    public function storePasswordResetToken(int $id, string $tokenHash, string $expiresAt): void
    {
        Database::query(
            'UPDATE users SET password_reset_token_hash = ?, password_reset_expires_at = ? WHERE id = ?',
            [$tokenHash, $expiresAt, $id]
        );
    }

    public function findByPasswordResetToken(string $tokenHash): ?array
    {
        if ($tokenHash === '') {
            return null;
        }

        $user = Database::query(
            'SELECT * FROM users WHERE password_reset_token_hash = ? AND password_reset_expires_at IS NOT NULL AND password_reset_expires_at >= ? LIMIT 1',
            [$tokenHash, date('Y-m-d H:i:s')]
        )->fetch();

        return $user ?: null;
    }

    public function clearPasswordResetToken(int $id): void
    {
        Database::query(
            'UPDATE users SET password_reset_token_hash = NULL, password_reset_expires_at = NULL WHERE id = ?',
            [$id]
        );
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        Database::query(
            'UPDATE users SET password = ?, password_reset_token_hash = NULL, password_reset_expires_at = NULL WHERE id = ?',
            [$passwordHash, $id]
        );
    }
    /**
     * Check if this user is the permanent first admin (id = 1).
     * This user can never be demoted, blocked, or deleted.
     */
    public function isFirstAdmin(int $id): bool
    {
        return $id === 1;
    }

    public function isPremium(int $id): bool
    {
        $user = $this->findById($id);

        if (!$user) {
            return false;
        }

        if ((int) ($user['is_premium'] ?? 0) !== 1) {
            return false;
        }

        $premiumUntil = $user['premium_until'] ?? null;

        return empty($premiumUntil) || strtotime((string) $premiumUntil) > time();
    }

    private function hasColumn(string $column): bool
    {
        return (bool) Database::query(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
            ['users', $column]
        )->fetch();
    }

    private function ensureVerificationColumns(): void
    {
        if (self::$verificationColumnsEnsured) {
            return;
        }

        $columns = [
            'email_verification_token' => 'ALTER TABLE users ADD COLUMN email_verification_token VARCHAR(64) DEFAULT NULL AFTER status',
            'email_verification_expires_at' => 'ALTER TABLE users ADD COLUMN email_verification_expires_at DATETIME DEFAULT NULL AFTER email_verification_token',
            'email_verified_at' => 'ALTER TABLE users ADD COLUMN email_verified_at DATETIME DEFAULT NULL AFTER email_verification_expires_at',
        ];

        foreach ($columns as $column => $sql) {
            if (!$this->hasColumn($column)) {
                Database::query($sql);
            }
        }

        self::$verificationColumnsEnsured = true;
    }

    private function ensurePasswordResetColumns(): void
    {
        if (self::$passwordResetColumnsEnsured) {
            return;
        }

        $columns = [
            'password_reset_token_hash' => 'ALTER TABLE users ADD COLUMN password_reset_token_hash VARCHAR(64) DEFAULT NULL AFTER email_verified_at',
            'password_reset_expires_at' => 'ALTER TABLE users ADD COLUMN password_reset_expires_at DATETIME DEFAULT NULL AFTER password_reset_token_hash',
        ];

        foreach ($columns as $column => $sql) {
            if (!$this->hasColumn($column)) {
                Database::query($sql);
            }
        }

        self::$passwordResetColumnsEnsured = true;
    }
    private function ensurePremiumColumns(): void
    {
        if (self::$premiumColumnsEnsured) {
            return;
        }

        $columns = [
            'is_premium' => 'ALTER TABLE users ADD COLUMN is_premium TINYINT(1) NOT NULL DEFAULT 0 AFTER status',
            'premium_until' => 'ALTER TABLE users ADD COLUMN premium_until DATETIME DEFAULT NULL AFTER is_premium',
        ];

        foreach ($columns as $column => $sql) {
            if (!$this->hasColumn($column)) {
                Database::query($sql);
            }
        }

        self::$premiumColumnsEnsured = true;
    }
}
