<?php

namespace App\Core;

use App\Models\Session;
use App\Models\ChatToken;
use App\Models\User;

class Auth
{
    public static function ensureDefaultAdmin(): void
    {
        $users = new User();
        if (!$users->findByEmail('admin@trade.local')) {
            $users->create([
                'name'     => 'Admin',
                'email'    => 'admin@trade.local',
                'password' => password_hash('Admin@12345', PASSWORD_DEFAULT),
                'mobile'   => '',
                'city'     => '',
                'role'     => 'admin',
                'status'   => 'active',
            ]);
        }
    }

    public static function attempt(string $email, string $password): bool
    {
        $user = (new User())->findByEmail($email);
        if (!$user || ($user['status'] ?? 'active') !== 'active') {
            return false;
        }

        if (!password_verify($password, $user['password'] ?? '')) {
            return false;
        }

        $_SESSION['user'] = [
            'id'    => $user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ];

        // Register this session in DB for real-time invalidation tracking
        (new Session())->register((int) $user['id'], session_id());

        return true;
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /**
     * Check if user is logged in AND session is still valid.
     * If admin invalidated this session, force logout immediately.
     */
    public static function check(): bool
    {
        if (!isset($_SESSION['user'])) {
            return false;
        }

        // Real-time check: kya admin ne is session ko invalidate kiya?
        if ((new Session())->isInvalidated(session_id())) {
            $_SESSION['_session_was_active'] = true;
            self::logout();
            return false;
        }

        return true;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? null) === 'admin';
    }

    public static function logout(): void
    {
        $sessionId = session_id();
        if ($sessionId) {
            (new ChatToken())->revokeCurrentSession();
            (new Session())->remove($sessionId);
        }
        unset($_SESSION['user']);
    }
}
