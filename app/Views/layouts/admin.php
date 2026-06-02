<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Admin') ?> | <?= e(config('app.name')) ?> Admin</title>
    <link rel="stylesheet" href="<?= asset('assets/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/font-awesome.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body>
<div class="admin-shell">
    <!-- Sidebar -->
    <aside class="admin-sidebar">
        <a class="admin-brand" href="<?= route_url('/admin') ?>">
            <span class="admin-brand-logo"><i class="fa fa-exchange"></i></span>
            <div>
                <span><?= e(config('app.name')) ?></span>
                <small>Admin Panel</small>
            </div>
        </a>
        <nav class="admin-nav">
            <?php $adminRoute = current_route_path(); ?>
            <a href="<?= route_url('/admin') ?>" class="<?= $adminRoute === '/admin' ? 'active' : '' ?>">
                <i class="fa fa-dashboard"></i> Dashboard
            </a>
            <a href="<?= route_url('/admin/users') ?>" class="<?= str_starts_with($adminRoute, '/admin/users') ? 'active' : '' ?>">
                <i class="fa fa-users"></i> Users
            </a>
            <a href="<?= route_url('/admin/categories') ?>" class="<?= str_starts_with($adminRoute, '/admin/categories') ? 'active' : '' ?>">
                <i class="fa fa-tags"></i> Categories
            </a>
            <a href="<?= route_url('/admin/ads') ?>" class="<?= (str_starts_with($adminRoute, '/admin/ads') || str_starts_with($adminRoute, '/admin/ad')) ? 'active' : '' ?>">
                <i class="fa fa-list-alt"></i> Manage Ads
            </a>
            <div class="admin-nav-divider"></div>
            <a href="<?= route_url('/admin/settings') ?>" class="<?= str_starts_with($adminRoute, '/admin/settings') ? 'active' : '' ?>">
                <i class="fa fa-cog"></i> Settings
            </a>
            <a href="<?= route_url('/') ?>" target="_blank" rel="noopener noreferrer">
                <i class="fa fa-external-link"></i> View Website
            </a>
        </nav>
        <!-- Sidebar footer -->
        <div style="padding:16px 10px;border-top:1px solid rgba(255,255,255,.07);">
            <form method="post" action="<?= route_url('/logout') ?>">
                <?= csrf_field() ?>
                <button class="btn w-100" type="submit"
                        style="background:rgba(239,68,68,.12);border:none;color:#fca5a5;font-size:.8rem;font-weight:600;border-radius:var(--radius-sm);padding:9px;">
                    <i class="fa fa-sign-out"></i> Logout
                </button>
            </form>
        </div>
    </aside>

    <!-- Main -->
    <div class="admin-main">
        <header class="admin-topbar">
            <div>
                <p class="eyebrow">Control Center</p>
                <h1><?= e($title ?? 'Admin') ?></h1>
            </div>
            <div class="admin-topbar-actions">
                <a class="btn btn-brand btn-sm" href="<?= route_url('/post-ad') ?>" target="_blank">
                    <i class="fa fa-plus"></i> New Ad
                </a>
            </div>
        </header>
        <?php require dirname(__DIR__) . '/partials/alerts.php'; ?>
        <?= $content ?>
    </div>
</div>
<script src="<?= asset('assets/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('assets/js/validation.js') ?>"></script>
<script src="<?= asset('assets/js/gallery-preview.js') ?>"></script>
</body>
</html>
