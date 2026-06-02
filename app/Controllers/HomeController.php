<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Ad;
use App\Models\Category;
use App\Models\Favorite;
use App\Models\User;

class HomeController extends Controller
{
    public function index(): void
    {
        $query = trim((string) ($_GET['q'] ?? ''));
        $categories = (new Category())->active();
        $selectedCategory = $this->selectedCategory($categories);

        if ($selectedCategory === null) {
            $this->notFound('Category not found');
            return;
        }

        $this->redirectDuplicateListingUrl($selectedCategory, $query);

        $ads = (new Ad())->active();

        if ($query !== '') {
            $needle = strtolower($query);
            $ads = array_filter($ads, fn (array $ad): bool => str_contains(strtolower(
                ($ad['title'] ?? '') . ' ' .
                ($ad['description'] ?? '') . ' ' .
                ($ad['category'] ?? '') . ' ' .
                ($ad['location'] ?? '')
            ), $needle));
        }

        if ($selectedCategory !== '') {
            $ads = array_filter($ads, fn (array $ad): bool => strcasecmp($ad['category'] ?? '', $selectedCategory) === 0);
        }

        $likedAdIds = Auth::check() ? (new Favorite())->likedAdIds((int) Auth::user()['id']) : [];
        $meta = $this->listingMeta($selectedCategory, $query);

        $this->view('home/index', [
            'title' => $meta['title'],
            'metaDescription' => $meta['description'],
            'canonicalUrl' => $meta['canonical'],
            'ogTitle' => $meta['title'],
            'ogDescription' => $meta['description'],
            'categories' => $categories,
            'ads' => array_values($ads),
            'query' => $query,
            'selectedCategory' => $selectedCategory,
            'likedAdIds' => $likedAdIds,
        ]);
    }

    public function show(): void
    {
        $id = $this->requestedId();
        if ($id <= 0) {
            $this->notFound('Ad not found');
            return;
        }

        $ad = (new Ad())->find($id);

        if (!$ad || ($ad['status'] ?? 'active') !== 'active') {
            $this->notFound('Ad not found');
            return;
        }

        $canonicalPath = \ad_path($ad);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && \current_route_path() !== $canonicalPath) {
            $this->redirect($canonicalPath, 301);
        }

        $userId = Auth::check() ? (int) Auth::user()['id'] : 0;
        $description = $this->excerpt((string) ($ad['description'] ?? ''), 155);
        $coverImage = !empty($ad['images']) ? $ad['images'][count($ad['images']) - 1] : null;

        $this->view('home/show', [
            'title' => $ad['title'] ?? 'Ad Details',
            'metaDescription' => $description,
            'canonicalUrl' => \absolute_url($canonicalPath),
            'ogTitle' => $ad['title'] ?? 'Ad Details',
            'ogDescription' => $description,
            'ogType' => 'product',
            'ogImage' => $coverImage ? \absolute_url('/uploads/ads/' . rawurlencode((string) $coverImage)) : null,
            'ad' => $ad,
            'isLiked' => $userId > 0 && (new Favorite())->isLiked($userId, $id),
            'favoriteCount' => (new Favorite())->countForAd($id),
            'userIsPremium' => $userId > 0 && (new User())->isPremium($userId),
        ]);
    }

    public function sitemap(): void
    {
        $adModel = new Ad();
        $ads = $adModel->active();
        $categories = (new Category())->active();
        $urls = [
            ['loc' => \absolute_url('/'), 'priority' => '1.0'],
        ];

        foreach ($categories as $category) {
            $urls[] = [
                'loc' => \absolute_url(\category_path($category)),
                'priority' => '0.8',
            ];
        }

        $profileUrls = [];
        foreach ($ads as $ad) {
            $urls[] = [
                'loc' => \absolute_url(\ad_path($ad)),
                'lastmod' => !empty($ad['created_at']) ? date('Y-m-d', strtotime((string) $ad['created_at'])) : null,
                'priority' => '0.7',
            ];

            $sellerId = (int) ($ad['user_id'] ?? 0);
            if ($sellerId > 0 && !isset($profileUrls[$sellerId])) {
                $profileUrls[$sellerId] = [
                    'loc' => \absolute_url(\profile_path(['id' => $sellerId, 'name' => $ad['seller_name'] ?? 'seller'])),
                    'priority' => '0.5',
                ];
            }
        }

        $urls = array_merge($urls, array_values($profileUrls));

        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $url) {
            echo "  <url>\n";
            echo '    <loc>' . $this->xml((string) $url['loc']) . "</loc>\n";
            if (!empty($url['lastmod'])) {
                echo '    <lastmod>' . $this->xml((string) $url['lastmod']) . "</lastmod>\n";
            }
            echo '    <priority>' . $this->xml((string) ($url['priority'] ?? '0.5')) . "</priority>\n";
            echo "  </url>\n";
        }
        echo '</urlset>';
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Disallow: /admin\n";
        echo "Disallow: /api\n";
        echo "Disallow: /chats\n";
        echo "Disallow: /login\n";
        echo "Disallow: /signup\n";
        echo "Disallow: /post-ad\n";
        echo 'Sitemap: ' . \absolute_url('/sitemap.xml') . "\n";
    }

    private function selectedCategory(array $categories): ?string
    {
        $categorySlug = trim((string) ($_GET['category_slug'] ?? ''));
        $category = trim((string) ($_GET['category'] ?? ''));

        if ($categorySlug === '' && $category === '') {
            return '';
        }

        foreach ($categories as $item) {
            $name = (string) ($item['name'] ?? '');
            if (
                ($categorySlug !== '' && \slugify($name) === strtolower($categorySlug)) ||
                ($category !== '' && (strcasecmp($name, $category) === 0 || \slugify($name) === \slugify($category)))
            ) {
                return $name;
            }
        }

        return null;
    }

    private function redirectDuplicateListingUrl(string $selectedCategory, string $query): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return;
        }

        $currentPath = \current_route_path();

        if ($query !== '' && $currentPath !== '/search') {
            $params = ['q' => $query];
            if ($selectedCategory !== '') {
                $params['category'] = $selectedCategory;
            }
            $this->redirect('/search?' . http_build_query($params), 301);
        }

        if ($query === '' && $selectedCategory !== '' && $currentPath !== \category_path($selectedCategory)) {
            $this->redirect(\category_path($selectedCategory), 301);
        }

        if ($query === '' && $selectedCategory === '' && in_array($currentPath, ['/home', '/search'], true)) {
            $this->redirect('/', 301);
        }
    }

    private function listingMeta(string $selectedCategory, string $query): array
    {
        if ($query !== '') {
            $params = ['q' => $query];
            if ($selectedCategory !== '') {
                $params['category'] = $selectedCategory;
            }

            return [
                'title' => 'Search results for ' . $query,
                'description' => 'Browse Trade listings matching ' . $query . ($selectedCategory !== '' ? ' in ' . $selectedCategory : '') . '.',
                'canonical' => \absolute_url('/search?' . http_build_query($params)),
            ];
        }

        if ($selectedCategory !== '') {
            return [
                'title' => $selectedCategory . ' Ads',
                'description' => 'Browse active ' . $selectedCategory . ' classifieds on Trade. Find local deals from verified sellers.',
                'canonical' => \absolute_url(\category_path($selectedCategory)),
            ];
        }

        return [
            'title' => 'Trade Home',
            'description' => "Trade helps you buy, sell and discover local classifieds from verified sellers across India.",
            'canonical' => \absolute_url('/'),
        ];
    }

    private function requestedId(): int
    {
        $value = (string) ($_GET['id'] ?? '');

        return ctype_digit($value) ? (int) $value : 0;
    }

    private function excerpt(string $value, int $limit): string
    {
        $value = trim(preg_replace('/\s+/', ' ', strip_tags($value)) ?? '');

        if (strlen($value) <= $limit) {
            return $value;
        }

        return rtrim(substr($value, 0, $limit - 3)) . '...';
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function notFound(string $message): void
    {
        http_response_code(404);
        echo $message;
    }
}