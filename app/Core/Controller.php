<?php

namespace App\Core;

class Controller
{
    protected function view(string $view, array $data = [], string $layout = 'main'): void
    {
        extract($data, EXTR_SKIP);

        ob_start();
        require dirname(__DIR__) . '/Views/' . $view . '.php';
        $content = ob_get_clean();

        require dirname(__DIR__) . '/Views/layouts/' . $layout . '.php';
        unset($_SESSION['_old']);
    }

    protected function redirect(string $path, int $status = 302): void
    {
        header('Location: ' . route_url($path), true, $status);
        exit;
    }

    protected function requireAdmin(): void
    {
        if (!Auth::check()) {
            // If user data was in session but check() cleared it → session was invalidated
            $wasActive = isset($_SESSION['_session_was_active']);
            unset($_SESSION['_session_was_active']);
            $msg = $wasActive
                ? 'Your account has been updated. Please log in again.'
                : 'Admin access required.';
            flash('error', $msg);
            $this->redirect('/login');
        }

        if (!Auth::isAdmin()) {
            flash('error', 'Admin access required.');
            $this->redirect('/login');
        }
    }

    protected function requireAuth(): void
    {
        if (!Auth::check()) {
            $wasActive = isset($_SESSION['_session_was_active']);
            unset($_SESSION['_session_was_active']);
            $msg = $wasActive
                ? 'Your account has been updated. Please log in again.'
                : 'Login required.';
            flash('error', $msg);
            $this->redirect('/login');
        }
    }

    protected function verifyCsrf(): void
    {
        $token = $_POST['_csrf'] ?? '';
        if (!$token || !hash_equals($_SESSION['_csrf'] ?? '', $token)) {
            http_response_code(419);
            exit('Invalid request token.');
        }
    }
}
