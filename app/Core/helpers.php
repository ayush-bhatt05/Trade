<?php

function env(string $key, mixed $default = null): mixed
{
    $value = getenv($key);

    if ($value === false) {
        return $default;
    }

    return $value;
}

function config(string $key, mixed $default = null): mixed
{
    static $items = [];
    [$file, $name] = array_pad(explode('.', $key, 2), 2, null);

    if (!isset($items[$file])) {
        $path = dirname(__DIR__, 2) . '/config/' . $file . '.php';
        $items[$file] = is_file($path) ? require $path : [];
    }

    return $name === null ? $items[$file] : ($items[$file][$name] ?? $default);
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function app_base_path(): string
{
    $basePath = trim((string) config('app.base_path', ''), '/');

    return $basePath === '' ? '' : '/' . $basePath;
}

function route_url(string $path = '/'): string
{
    if ($path === '') {
        $path = '/';
    }

    if (
        preg_match('#^(?:[a-z][a-z0-9+.-]*:)?//#i', $path) === 1 ||
        str_starts_with($path, 'mailto:') ||
        str_starts_with($path, 'tel:') ||
        str_starts_with($path, '#')
    ) {
        return $path;
    }

    $fragment = '';
    if (str_contains($path, '#')) {
        [$path, $fragment] = explode('#', $path, 2);
        $fragment = '#' . $fragment;
    }

    $query = '';
    if (str_contains($path, '?')) {
        [$path, $query] = explode('?', $path, 2);
        $query = $query !== '' ? '?' . $query : '';
    }

    $path = '/' . trim($path, '/');
    if ($path === '//') {
        $path = '/';
    }

    if ($path !== '/') {
        $path = rtrim($path, '/');
    }

    return app_base_path() . $path . $query . $fragment;
}

function asset(string $path): string
{
    return route_url('/' . ltrim($path, '/'));
}

function asset_url(string $path): string
{
    return asset($path);
}

function slugify(?string $value, string $fallback = 'item'): string
{
    $value = trim((string) $value);

    if ($value === '') {
        return $fallback;
    }

    if (function_exists('iconv')) {
        $converted = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if ($converted !== false) {
            $value = $converted;
        }
    }

    $value = strtolower($value);
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
    $value = trim($value, '-');

    return $value !== '' ? $value : $fallback;
}

function ad_path(array|int $ad): string
{
    if (is_array($ad)) {
        $id = (int) ($ad['id'] ?? 0);
        $title = (string) ($ad['title'] ?? '');

        if ($id > 0 && $title !== '') {
            return '/ad/' . slugify($title, 'ad') . '-' . $id;
        }
    } else {
        $id = $ad;
    }

    return $id > 0 ? '/ads/' . $id : '/ads';
}

function ad_url(array|int $ad): string
{
    return route_url(ad_path($ad));
}

function category_path(array|string $category): string
{
    $name = is_array($category) ? (string) ($category['name'] ?? '') : $category;

    return '/category/' . slugify($name, 'category');
}

function category_url(array|string $category): string
{
    return route_url(category_path($category));
}

function profile_path(array|int $user): string
{
    if (is_array($user)) {
        $id = (int) ($user['id'] ?? 0);
        $name = (string) ($user['name'] ?? 'seller');

        return $id > 0 ? '/profile/' . slugify($name, 'seller') . '-' . $id : '/profile';
    }

    return $user > 0 ? '/profile/seller-' . $user : '/profile';
}

function profile_url(array|int $user): string
{
    return route_url(profile_path($user));
}

function current_route_path(): string
{
    $requestPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $basePath = app_base_path();

    if ($basePath !== '' && ($requestPath === $basePath || str_starts_with($requestPath, $basePath . '/'))) {
        $requestPath = substr($requestPath, strlen($basePath)) ?: '/';
    }

    if ($requestPath === '/public') {
        $requestPath = '/';
    } elseif (str_starts_with($requestPath, '/public/')) {
        $requestPath = substr($requestPath, strlen('/public')) ?: '/';
    }

    if ($requestPath === '/index.php' || $requestPath === '/public/index.php') {
        return '/';
    }

    $requestPath = '/' . trim($requestPath, '/');

    return $requestPath === '//' ? '/' : $requestPath;
}

function absolute_url(string $path = '/'): string
{
    if (preg_match('#^https?://#i', $path) === 1) {
        return $path;
    }

    $relative = route_url($path);
    $frontendUrl = rtrim((string) (
        config('mail.frontend_url', '') ?:
        config('mail.front_url', '') ?:
        config('app.frontend_url', '')
    ), '/');

    if ($frontendUrl !== '') {
        return $frontendUrl . '/' . ltrim($relative, '/');
    }

    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($host === '') {
        return $relative;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');

    return ($isHttps ? 'https://' : 'http://') . $host . $relative;
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['_old'][$key] ?? $default;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

function flash(string $key, ?string $value = null): ?string
{
    if ($value !== null) {
        $_SESSION['_flash'][$key] = $value;
        return null;
    }

    $message = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $message;
}