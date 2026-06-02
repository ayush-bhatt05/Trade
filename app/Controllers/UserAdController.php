<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\Ad;
use App\Models\Category;
use App\Models\Favorite;
use App\Models\User;

class UserAdController extends Controller
{
    public function profile(): void
    {
        $this->requireAuth();

        $sessionUser = Auth::user();
        $user = (new User())->findById((int) ($sessionUser['id'] ?? 0)) ?? $sessionUser;
        $ads = (new Ad())->forUser((int) ($sessionUser['id'] ?? 0));
        $favorites = (new Favorite())->forUser((int) ($sessionUser['id'] ?? 0));

        $this->view('user/profile', [
            'title' => 'My Profile',
            'user'  => $user,
            'ads'   => $ads,
            'favorites' => $favorites,
        ]);
    }

    public function publicProfile(): void
    {
        $value = (string) ($_GET['id'] ?? '');
        $id = ctype_digit($value) ? (int) $value : 0;

        if ($id <= 0) {
            $this->notFound('Seller not found');
            return;
        }

        $user = (new User())->findById($id);
        if (!$user || ($user['status'] ?? 'active') === 'blocked') {
            $this->notFound('Seller not found');
            return;
        }

        $canonicalPath = \profile_path($user);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && \current_route_path() !== $canonicalPath) {
            $this->redirect($canonicalPath, 301);
        }

        $ads = (new Ad())->activeForUser($id);
        $description = 'View active Trade listings from ' . ($user['name'] ?? 'this seller') . (!empty($user['city']) ? ' in ' . $user['city'] : '') . '.';

        $this->view('user/public-profile', [
            'title' => ($user['name'] ?? 'Seller') . ' Profile',
            'metaDescription' => $description,
            'canonicalUrl' => \absolute_url($canonicalPath),
            'ogTitle' => ($user['name'] ?? 'Seller') . ' on Trade',
            'ogDescription' => $description,
            'seller' => $user,
            'ads' => $ads,
        ]);
    }

    public function create(): void
    {
        $this->requireAuth();

        $this->view('user/post-ad', [
            'title'      => 'Post Ad',
            'categories' => (new Category())->active(),
            'user'       => Auth::user(),
        ]);
    }

    public function store(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $_SESSION['_old'] = $_POST;

        $categories    = (new Category())->active();
        $categoryNames = array_column($categories, 'name');

        $errors = Validator::validate($_POST, [
            'category'    => ['required'],
            'title'       => ['required', 'min:8'],
            'price'       => ['required'],
            'location'    => ['required'],
            'description' => ['required', 'min:20'],
        ]);

        if (!in_array($_POST['category'] ?? '', $categoryNames, true)) {
            $errors['category'] = 'Select Valid Category.';
        }

        $price = (float) ($_POST['price'] ?? 0);
        if ($price <= 0) {
            $errors['price'] = 'Price should be greater than zero.';
        }

        // ── Image validation ──────────────────────────────────────────────
        $uploadedImages = []; // validated File info arrays
        if (!empty($_FILES['images']['name'][0])) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            $maxSize      = 5 * 1024 * 1024; // 5 MB
            $maxCount     = 5;
            $fileCount    = count($_FILES['images']['name']);

            if ($fileCount > $maxCount) {
                $errors['images'] = "You can upload a maximum of {$maxCount} images.";
            } else {
                foreach ($_FILES['images']['name'] as $i => $name) {
                    if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) {
                        continue; // skip files that weren't actually uploaded
                    }
                    if ($_FILES['images']['size'][$i] > $maxSize) {
                        $errors['images'] = 'Each image must be under 5 MB.';
                        break;
                    }
                    $mimeType = mime_content_type($_FILES['images']['tmp_name'][$i]);
                    if (!in_array($mimeType, $allowedTypes, true)) {
                        $errors['images'] = 'Only JPG, PNG, WEBP, and GIF images are allowed.';
                        break;
                    }
                    $uploadedImages[] = [
                        'tmp_name' => $_FILES['images']['tmp_name'][$i],
                        'name'     => $_FILES['images']['name'][$i],
                    ];
                }
            }
        }
        // ─────────────────────────────────────────────────────────────────

        if ($errors) {
            $this->view('user/post-ad', [
                'title'      => 'Post Ad',
                'categories' => $categories,
                'user'       => Auth::user(),
                'errors'     => $errors,
            ]);
            return;
        }

        $adModel = new Ad();
        $adId = $adModel->save([
            'category'    => trim($_POST['category']),
            'title'       => trim($_POST['title']),
            'price'       => number_format($price, 2, '.', ''),
            'location'    => trim($_POST['location']),
            'description' => trim($_POST['description']),
            'status'      => 'active',
            'user_id'     => (int) (Auth::user()['id'] ?? 0),
        ]);

        // ── Move uploaded images to public/uploads/ads/ ───────────────────
        if ($adId > 0 && !empty($uploadedImages)) {
            $uploadDir = dirname(__DIR__, 2) . '/public/uploads/ads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $savedFilenames = [];
            foreach ($uploadedImages as $file) {
                $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $filename = $adId . '_' . uniqid('', true) . '.' . $ext;
                $dest     = $uploadDir . $filename;
                if (move_uploaded_file($file['tmp_name'], $dest)) {
                    $savedFilenames[] = $filename;
                }
            }

            if (!empty($savedFilenames)) {
                $adModel->saveImages($adId, $savedFilenames);
            }
        }
        // ─────────────────────────────────────────────────────────────────

        unset($_SESSION['_old']);
        flash('success', 'Ad posted successfully. Your listing is now live in the marketplace.');
        $this->redirect('/profile');
    }

    public function delete(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();

        (new Ad())->deleteForUser((int) ($_POST['id'] ?? 0), (int) (Auth::user()['id'] ?? 0));
        flash('success', 'Ad deleted.');
        $this->redirect('/profile');
    }

    private function notFound(string $message): void
    {
        http_response_code(404);
        echo $message;
    }
}
