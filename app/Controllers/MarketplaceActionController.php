<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Ad;
use App\Models\Favorite;
use App\Models\ListingReport;
use App\Models\User;
use App\Services\MailService;

class MarketplaceActionController extends Controller
{
    public function toggleFavorite(): void
    {
        if (!$this->requireJsonAuth()) {
            return;
        }

        if (!$this->validCsrf()) {
            $this->json(['message' => 'Invalid request token.'], 419);
            return;
        }

        $adId = (int) ($_POST['ad_id'] ?? 0);
        $ad = (new Ad())->find($adId);

        if (!$ad || ($ad['status'] ?? 'active') !== 'active') {
            $this->json(['message' => 'Listing not found.'], 404);
            return;
        }

        $result = (new Favorite())->toggle((int) Auth::user()['id'], $adId);

        $this->json([
            'liked' => $result['liked'],
            'count' => $result['count'],
            'message' => $result['liked'] ? 'Added to Favorites' : 'Removed from Favorites',
        ]);
    }

    public function revealPhone(): void
    {
        if (!$this->requireJsonAuth()) {
            return;
        }

        if (!$this->validCsrf()) {
            $this->json(['message' => 'Invalid request token.'], 419);
            return;
        }

        $adId = (int) ($_POST['ad_id'] ?? 0);
        $ad = (new Ad())->find($adId);

        if (!$ad || ($ad['status'] ?? 'active') !== 'active') {
            $this->json(['message' => 'Listing not found.'], 404);
            return;
        }

        if (!(new User())->isPremium((int) Auth::user()['id'])) {
            $this->json([
                'premium_required' => true,
                'message' => 'Premium membership required.',
                'masked_phone' => $this->maskPhone((string) ($ad['seller_mobile'] ?? '')),
            ], 402);
            return;
        }

        $this->json([
            'phone' => (string) ($ad['seller_mobile'] ?? ''),
            'message' => 'Phone number unlocked.',
        ]);
    }

    public function reportListing(): void
    {
        if (!$this->requireJsonAuth()) {
            return;
        }

        if (!$this->validCsrf()) {
            $this->json(['message' => 'Invalid request token.'], 419);
            return;
        }

        $userId = (int) Auth::user()['id'];
        $adId = (int) ($_POST['ad_id'] ?? 0);
        $reason = trim((string) ($_POST['reason'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));
        $reportModel = new ListingReport();
        $ad = (new Ad())->find($adId);

        if (!$ad || ($ad['status'] ?? 'active') !== 'active') {
            $this->json(['message' => 'Listing not found.'], 404);
            return;
        }

        if (!in_array($reason, ListingReport::REASONS, true)) {
            $this->json(['message' => 'Select a valid report reason.'], 422);
            return;
        }

        if (strlen($message) > 500) {
            $this->json(['message' => 'Report details must be under 500 characters.'], 422);
            return;
        }

        if ($reportModel->recentCount($userId, 10) >= 5) {
            $this->json(['message' => 'Too many report attempts. Please try again later.'], 429);
            return;
        }

        if ($reportModel->exists($userId, $adId)) {
            $this->json(['message' => 'You have already reported this listing.'], 409);
            return;
        }

        $report = $reportModel->create($userId, $adId, $reason, $message !== '' ? $message : null);
        (new MailService())->sendListingReport($ad, $report, Auth::user());

        $this->json(['message' => 'Report submitted successfully']);
    }

    private function requireJsonAuth(): bool
    {
        if (Auth::check()) {
            return true;
        }

        $this->json([
            'message' => 'Login required.',
            'login_url' => route_url('/login?redirect=' . urlencode($this->returnUrl())),
        ], 401);

        return false;
    }

    private function validCsrf(): bool
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');

        return is_string($token) && $token !== '' && hash_equals($_SESSION['_csrf'] ?? '', $token);
    }

    private function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_THROW_ON_ERROR);
    }

    private function returnUrl(): string
    {
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');

        if ($referer !== '' && str_starts_with($referer, $this->origin())) {
            return substr($referer, strlen($this->origin()));
        }

        return '/';
    }

    private function origin(): string
    {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');

        return ($isHttps ? 'https://' : 'http://') . $host;
    }

    private function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) < 4) {
            return '+91 98XXXXXX21';
        }

        return '+91 ' . substr($digits, 0, 2) . 'XXXXXX' . substr($digits, -2);
    }
}
