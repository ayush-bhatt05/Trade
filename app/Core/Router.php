<?php

namespace App\Core;

class Router
{
    private array $routes = [];

    public function get(string $path, array $action): void
    {
        $this->add('GET', $path, $action);
    }

    public function post(string $path, array $action): void
    {
        $this->add('POST', $path, $action);
    }

    private function add(string $method, string $path, array $action): void
    {
        $this->routes[$method][$this->normalize($path)] = $action;
    }

    public function dispatch(): void
    {
        $requestMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $method = $requestMethod === 'HEAD' ? 'GET' : $requestMethod;
        $path = $this->currentPath();

        $action = $this->routes[$method][$path] ?? null;
        if (!$action) {
            $allowed = $this->allowedMethods($path);

            if ($allowed) {
                http_response_code(405);
                header('Allow: ' . implode(', ', $allowed));
                echo 'Method not allowed';
                return;
            }

            http_response_code(404);
            echo 'Page not found';
            return;
        }

        [$controller, $methodName] = $action;
        (new $controller())->$methodName();
    }

    private function normalize(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '//' ? '/' : $path;
    }

    private function currentPath(): string
    {
        $requestMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        if (isset($_GET['route'])) {
            $route = $this->normalize((string) $_GET['route']);

            if ($requestMethod === 'GET') {
                $this->redirectToCleanRoute($route);
            }

            return $this->routePath($route);
        }

        $requestPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $basePath = \app_base_path();

        if ($basePath !== '' && ($requestPath === $basePath || str_starts_with($requestPath, $basePath . '/'))) {
            $requestPath = substr($requestPath, strlen($basePath)) ?: '/';
        }

        if ($requestPath === '/public') {
            $requestPath = '/';
        } elseif (str_starts_with($requestPath, '/public/')) {
            $requestPath = substr($requestPath, strlen('/public')) ?: '/';
        }

        if ($requestPath === '/index.php' || $requestPath === '/public/index.php') {
            if ($requestMethod === 'GET') {
                $query = $this->queryStringWithout(['route']);
                $this->redirectTo('/' . ($query !== '' ? '?' . $query : ''));
            }

            return '/';
        }

        if ($requestPath === '' || $requestPath === '/') {
            return '/';
        }

        if ($requestMethod === 'GET' && str_ends_with($requestPath, '/')) {
            $query = $this->queryStringWithout([]);
            $this->redirectTo(rtrim($requestPath, '/') . ($query !== '' ? '?' . $query : ''));
        }

        return $this->routePath($this->normalize(rawurldecode($requestPath)));
    }

    private function routePath(string $path): string
    {
        if (str_starts_with($path, '/reset-password/')) {
            $_GET['token'] = rawurldecode(substr($path, strlen('/reset-password/')));
            return '/reset-password';
        }

        if (preg_match('#^/ads/([1-9][0-9]*)$#', $path, $matches) === 1) {
            $_GET['id'] = $matches[1];
            return '/ad';
        }

        if (preg_match('#^/ad/([a-z0-9][a-z0-9-]*)$#i', $path, $matches) === 1) {
            $id = $this->idFromSlug($matches[1]);
            if ($id > 0) {
                $_GET['id'] = (string) $id;
                return '/ad';
            }
        }

        if (preg_match('#^/category/([a-z0-9][a-z0-9-]*)$#i', $path, $matches) === 1) {
            $_GET['category_slug'] = strtolower($matches[1]);
            return '/';
        }

        if (preg_match('#^/profile/([a-z0-9][a-z0-9-]*)$#i', $path, $matches) === 1) {
            $id = $this->idFromSlug($matches[1]);
            if ($id > 0) {
                $_GET['id'] = (string) $id;
                return '/profile-public';
            }
        }

        if (preg_match('#^/admin/ad/([1-9][0-9]*)$#', $path, $matches) === 1) {
            $_GET['id'] = $matches[1];
            return '/admin/ad';
        }

        return $path;
    }

    private function idFromSlug(string $slug): int
    {
        if (ctype_digit($slug)) {
            return (int) $slug;
        }

        if (preg_match('/-([1-9][0-9]*)$/', $slug, $matches) === 1) {
            return (int) $matches[1];
        }

        return 0;
    }

    private function redirectToCleanRoute(string $route): void
    {
        $params = $_GET;
        unset($params['route']);
        $target = $route;

        if ($route === '/ad' && isset($params['id']) && ctype_digit((string) $params['id'])) {
            $target = \ad_path((int) $params['id']);
            unset($params['id']);
        }

        if ($route === '/admin/ad' && isset($params['id']) && ctype_digit((string) $params['id'])) {
            $target = '/admin/ad/' . (int) $params['id'];
            unset($params['id']);
        }

        if ($route === '/' && isset($params['category']) && trim((string) $params['category']) !== '' && trim((string) ($params['q'] ?? '')) === '') {
            $target = \category_path((string) $params['category']);
            unset($params['category']);
        }

        $query = http_build_query($params);
        $this->redirectTo($target . ($query !== '' ? '?' . $query : ''));
    }

    private function redirectTo(string $target): void
    {
        header('Location: ' . \route_url($target), true, 301);
        exit;
    }

    private function queryStringWithout(array $keys): string
    {
        $params = $_GET;
        foreach ($keys as $key) {
            unset($params[$key]);
        }

        return http_build_query($params);
    }

    private function allowedMethods(string $path): array
    {
        $allowed = [];

        foreach ($this->routes as $method => $routes) {
            if (isset($routes[$path])) {
                $allowed[] = $method;
            }
        }

        if (in_array('GET', $allowed, true)) {
            $allowed[] = 'HEAD';
        }

        return $allowed;
    }
}