<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\ChatController;
use App\Controllers\HomeController;
use App\Controllers\MarketplaceActionController;
use App\Controllers\UserAdController;
use App\Core\Auth;
use App\Core\Router;

$sessionPath = dirname(__DIR__) . '/storage/sessions';
if (!is_dir($sessionPath)) {
    @mkdir($sessionPath, 0775, true);
}

if (!is_dir($sessionPath) || !is_writable($sessionPath)) {
    $sessionPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'trade-sessions';
    if (!is_dir($sessionPath)) {
        @mkdir($sessionPath, 0775, true);
    }
}

if (is_dir($sessionPath)) {
    session_save_path($sessionPath);
}

if (!@session_start()) {
    $_SESSION = [];
}

require dirname(__DIR__) . '/app/Core/helpers.php';

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($autoload)) {
    require $autoload;
} else {
    spl_autoload_register(function (string $class): void {
        $prefix = 'App\\';
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
            return;
        }

        $relative = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix)));
        $file = dirname(__DIR__) . '/app/' . $relative . '.php';
        if (is_file($file)) {
            require $file;
        }
    });
}

Auth::ensureDefaultAdmin();

$router = new Router();

$router->get('/', [HomeController::class, 'index']);
$router->get('/home', [HomeController::class, 'index']);
$router->get('/search', [HomeController::class, 'index']);
$router->get('/sitemap.xml', [HomeController::class, 'sitemap']);
$router->get('/robots.txt', [HomeController::class, 'robots']);
$router->get('/login', [AuthController::class, 'login']);
$router->post('/login', [AuthController::class, 'authenticate']);
$router->get('/signup', [AuthController::class, 'signup']);
$router->post('/signup', [AuthController::class, 'store']);
$router->get('/verify-email', [AuthController::class, 'verifyEmail']);
$router->get('/forgot-password', [AuthController::class, 'forgotPassword']);
$router->post('/forgot-password', [AuthController::class, 'sendPasswordReset']);
$router->get('/reset-password', [AuthController::class, 'resetPassword']);
$router->post('/reset-password', [AuthController::class, 'updatePassword']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/profile', [UserAdController::class, 'profile']);
$router->get('/profile-public', [UserAdController::class, 'publicProfile']);
$router->get('/post-ad', [UserAdController::class, 'create']);
$router->post('/post-ad', [UserAdController::class, 'store']);
$router->post('/my-ads/delete', [UserAdController::class, 'delete']);
$router->post('/api/favorites/toggle', [MarketplaceActionController::class, 'toggleFavorite']);
$router->post('/api/listing/phone', [MarketplaceActionController::class, 'revealPhone']);
$router->post('/api/listing/report', [MarketplaceActionController::class, 'reportListing']);
$router->get('/chats', [ChatController::class, 'index']);
$router->post('/chat/start', [ChatController::class, 'start']);
$router->get('/api/chats/conversations', [ChatController::class, 'conversations']);
$router->get('/api/chats/messages', [ChatController::class, 'messages']);
$router->get('/api/chats/updates', [ChatController::class, 'updates']);
$router->get('/api/chats/unread', [ChatController::class, 'unread']);
$router->post('/api/chats/messages', [ChatController::class, 'sendMessage']);
$router->post('/api/chats/seen', [ChatController::class, 'seen']);
$router->get('/api/chats/ws-token', [ChatController::class, 'refreshWsToken']);

$router->get('/admin', [AdminController::class, 'dashboard']);
$router->get('/admin/users', [AdminController::class, 'users']);
$router->post('/admin/users/search', [AdminController::class, 'searchUsers']);
$router->post('/admin/users/details', [AdminController::class, 'userDetails']);
$router->post('/admin/users/update', [AdminController::class, 'updateUser']);
$router->post('/admin/users/delete', [AdminController::class, 'deleteUser']);
$router->get('/admin/categories', [AdminController::class, 'categories']);
$router->post('/admin/categories/save', [AdminController::class, 'saveCategory']);
$router->post('/admin/categories/delete', [AdminController::class, 'deleteCategory']);
$router->get('/admin/ads', [AdminController::class, 'ads']);
$router->get('/admin/ad', [AdminController::class, 'adDetail']);
$router->post('/admin/ads/save', [AdminController::class, 'saveAd']);
$router->post('/admin/ads/delete', [AdminController::class, 'deleteAd']);
$router->get('/ad', [HomeController::class, 'show']);
$router->get('/admin/settings', [AdminController::class, 'settings']);
$router->post('/admin/settings/save', [AdminController::class, 'saveSettings']);

$router->dispatch();
