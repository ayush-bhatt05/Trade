<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Validator;
use App\Models\Ad;
use App\Models\Category;
use App\Models\Session;
use App\Models\User;

class AdminController extends Controller
{
    public function dashboard(): void
    {
        $this->requireAdmin();
        $users = (new User())->all();
        $ads = (new Ad())->all();
        $categories = (new Category())->all();

        $this->view('admin/dashboard', [
            'title' => 'Admin Dashboard',
            'users' => $users,
            'ads' => $ads,
            'categories' => $categories,
        ], 'admin');
    }

    public function users(): void
    {
        $this->requireAdmin();
        $this->view('admin/users', [
            'title' => 'Users',
            'users' => (new User())->all(),
        ], 'admin');
    }

    public function searchUsers(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $query = trim((string) ($_POST['query'] ?? ''));
        $status = trim((string) ($_POST['status'] ?? ''));

        $users = array_map(
            fn (array $user): array => $this->safeUserPayload($user),
            (new User())->search($query, $status)
        );

        $this->json(['success' => true, 'users' => $users]);
    }

    public function userDetails(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $user = (new User())->findById((int) ($_POST['id'] ?? 0));
        if (!$user) {
            $this->json(['success' => false, 'message' => 'User not found.'], 404);
            return;
        }

        $this->json([
            'success' => true,
            'user' => $this->safeUserPayload($user, true),
            'ads' => (new Ad())->forUser((int) $user['id']),
        ]);
    }

    public function updateUser(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $targetId = (int) ($_POST['id'] ?? 0);

        // First admin (id=1) can never be changed by anyone
        if ((new User())->isFirstAdmin($targetId)) {
            flash('error', 'First admin cannot be modified. This account is permanently protected.');
            $this->redirect('/admin/users');
        }

        (new User())->update($targetId, [
            'role'   => 'user',
            'status' => in_array($_POST['status'] ?? '', ['active', 'pending', 'blocked'], true) ? $_POST['status'] : 'pending',
        ]);

        // Invalidate all active sessions of the changed user (real-time logout)
        (new Session())->invalidateForUser($targetId);

        flash('success', 'User updated.');
        $this->redirect('/admin/users');
    }

    public function deleteUser(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $targetId = (int) ($_POST['id'] ?? 0);

        // Cannot delete yourself
        if ((int) ($_SESSION['user']['id'] ?? 0) === $targetId) {
            flash('error', 'You can not delete active admin account.');
            $this->redirect('/admin/users');
        }

        // Cannot delete the permanent first admin
        if ((new User())->isFirstAdmin($targetId)) {
            flash('error', 'First admin cannot be deleted. This account is permanently protected.');
            $this->redirect('/admin/users');
        }

        (new User())->delete($targetId);
        flash('success', 'User deleted.');
        $this->redirect('/admin/users');
    }

    public function categories(): void
    {
        $this->requireAdmin();
        $this->view('admin/categories', ['title' => 'Categories', 'categories' => (new Category())->all()], 'admin');
    }

    public function saveCategory(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $errors = Validator::validate($_POST, ['name' => ['required']]);
        $iconPath = $errors ? null : $this->storeUploadedCategoryIcon($errors);

        if ($errors) {
            $_SESSION['_old'] = $_POST;
            $this->view('admin/categories', ['title' => 'Categories', 'categories' => (new Category())->all(), 'errors' => $errors], 'admin');
            return;
        }

        $data = $_POST;
        if ($iconPath !== null) {
            $data['icon'] = $iconPath;
        }

        (new Category())->save($data);
        flash('success', 'Category saved.');
        $this->redirect('/admin/categories');
    }

    public function deleteCategory(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        (new Category())->delete((int) $_POST['id']);
        flash('success', 'Category deleted.');
        $this->redirect('/admin/categories');
    }

    public function ads(): void
    {
        $this->requireAdmin();
        $this->view('admin/ads', [
            'title' => 'Ads',
            'ads' => (new Ad())->all(),
            'categories' => (new Category())->active(),
        ], 'admin');
    }

    public function adDetail(): void
    {
        $this->requireAdmin();
        $ad = (new Ad())->find((int) ($_GET['id'] ?? 0));

        if (!$ad) {
            flash('error', 'Ad not found.');
            $this->redirect('/admin/ads');
        }

        $this->view('admin/ad-detail', [
            'title' => 'Ad Details',
            'ad' => $ad,
        ], 'admin');
    }

    public function saveAd(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        $errors = Validator::validate($_POST, [
            'title' => ['required'],
            'category' => ['required'],
            'price' => ['required'],
            'location' => ['required'],
            'description' => ['required'],
        ]);

        if ($errors) {
            $_SESSION['_old'] = $_POST;
            $this->view('admin/ads', ['title' => 'Ads', 'ads' => (new Ad())->all(), 'categories' => (new Category())->active(), 'errors' => $errors], 'admin');
            return;
        }

        (new Ad())->save($_POST);
        flash('success', 'Ad saved.');
        $this->redirect('/admin/ads');
    }

    public function deleteAd(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();
        (new Ad())->delete((int) $_POST['id']);
        flash('success', 'Ad deleted.');
        $this->redirect('/admin/ads');
    }

    public function settings(): void
    {
        $this->requireAdmin();
        $this->view('admin/settings', ['title' => 'Settings', 'app' => config('app'), 'mail' => config('mail')], 'admin');
    }

    public function saveSettings(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $app = "<?php\n\nreturn " . var_export([
            'name' => trim($_POST['name'] ?? 'Trade'),
            'base_path' => '',
            'admin_email' => trim($_POST['admin_email'] ?? 'admin@example.com'),
            'mail_from' => trim($_POST['mail_from'] ?? 'noreply@example.com'),
            'mail_from_name' => trim($_POST['mail_from_name'] ?? 'Trade'),
        ], true) . ";\n";

        $mail = "<?php\n\nreturn " . var_export([
            'driver' => ($_POST['driver'] ?? 'log') === 'smtp' ? 'smtp' : 'log',
            'host' => trim($_POST['host'] ?? ''),
            'port' => (int) ($_POST['port'] ?? 587),
            'username' => trim($_POST['username'] ?? ''),
            'password' => trim($_POST['password'] ?? ''),
            'encryption' => trim($_POST['encryption'] ?? 'tls'),
        ], true) . ";\n";

        file_put_contents(dirname(__DIR__, 2) . '/config/app.php', $app);
        file_put_contents(dirname(__DIR__, 2) . '/config/mail.php', $mail);
        flash('success', 'Settings saved.');
        $this->redirect('/admin/settings');
    }

    private function storeUploadedCategoryIcon(array &$errors): ?string
    {
        if (empty($_FILES['icon_file']['name']) || ($_FILES['icon_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (($_FILES['icon_file']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errors['icon_file'] = 'Icon upload failed. Please choose another file.';
            return null;
        }

        $tmpPath = $_FILES['icon_file']['tmp_name'] ?? '';
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml'];
        $mimeType = is_file($tmpPath) ? mime_content_type($tmpPath) : '';

        if (!in_array($mimeType, $allowedTypes, true)) {
            $errors['icon_file'] = 'Only JPG, PNG, WEBP, GIF, and SVG icons are allowed.';
            return null;
        }

        if ((int) ($_FILES['icon_file']['size'] ?? 0) > 2 * 1024 * 1024) {
            $errors['icon_file'] = 'Icon must be under 2 MB.';
            return null;
        }

        $originalName = (string) ($_FILES['icon_file']['name'] ?? '');
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === '') {
            $ext = match ($mimeType) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/gif' => 'gif',
                'image/svg+xml' => 'svg',
                default => 'png',
            };
        }

        $uploadDir = dirname(__DIR__, 2) . '/public/uploads/categories/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $filename = 'category_' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($tmpPath, $uploadDir . $filename)) {
            $errors['icon_file'] = 'Icon could not be saved. Please try again.';
            return null;
        }

        return 'uploads/categories/' . $filename;
    }

    private function safeUserPayload(array $user, bool $includeAllSafeColumns = false): array
    {
        unset($user['password'], $user['email_verification_token']);

        if ($includeAllSafeColumns) {
            return $user;
        }

        return [
            'id' => $user['id'] ?? null,
            'name' => $user['name'] ?? '',
            'email' => $user['email'] ?? '',
            'mobile' => $user['mobile'] ?? '',
            'city' => $user['city'] ?? '',
            'role' => $user['role'] ?? '',
            'status' => $user['status'] ?? '',
            'created_at' => $user['created_at'] ?? '',
            'email_verified_at' => $user['email_verified_at'] ?? '',
            'is_first_admin' => (int) ($user['id'] ?? 0) === 1,
        ];
    }

    private function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload);
    }
}
