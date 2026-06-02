<?php
    $appName = (string) config('app.name');
    $displayTitle = (string) ($title ?? $appName);
    $pageTitle = $displayTitle === $appName ? $appName : $displayTitle . ' | ' . $appName;
    $metaDescription = (string) ($metaDescription ?? "Trade - Buy, sell and discover amazing deals near you. India's trusted classifieds marketplace.");
    $canonicalUrl = (string) ($canonicalUrl ?? absolute_url(current_route_path()));
    $ogTitle = (string) ($ogTitle ?? $pageTitle);
    $ogDescription = (string) ($ogDescription ?? $metaDescription);
    $ogType = (string) ($ogType ?? 'website');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <?php if (!empty($robots)): ?>
        <meta name="robots" content="<?= e((string) $robots) ?>">
    <?php endif; ?>
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <meta property="og:title" content="<?= e($ogTitle) ?>">
    <meta property="og:description" content="<?= e($ogDescription) ?>">
    <meta property="og:type" content="<?= e($ogType) ?>">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <?php if (!empty($ogImage)): ?>
        <meta property="og:image" content="<?= e((string) $ogImage) ?>">
        <meta name="twitter:card" content="summary_large_image">
    <?php else: ?>
        <meta name="twitter:card" content="summary">
    <?php endif; ?>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="icon" href="<?= asset('assets/images/ico/favicon.svg') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/font-awesome.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body>
    <?php require dirname(__DIR__) . '/partials/header.php'; ?>
    <main>
        <?php require dirname(__DIR__) . '/partials/alerts.php'; ?>
        <?= $content ?>
    </main>
    <?php if (empty($hideFooter)): ?>
        <?php require dirname(__DIR__) . '/partials/footer.php'; ?>
    <?php endif; ?>
    <div class="toast-stack" data-toast-stack aria-live="polite" aria-atomic="true"></div>
    <script src="<?= asset('assets/js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= asset('assets/js/validation.js') ?>"></script>
    <script src="<?= asset('assets/js/gallery-preview.js') ?>"></script>
    <script>
    window.TradeApp = {
        isAuthenticated: <?= \App\Core\Auth::check() ? 'true' : 'false' ?>,
        loginUrl: <?= json_encode(route_url('/login?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '/')), JSON_THROW_ON_ERROR) ?>,
        endpoints: {
            favorite: <?= json_encode(route_url('/api/favorites/toggle'), JSON_THROW_ON_ERROR) ?>,
            phone: <?= json_encode(route_url('/api/listing/phone'), JSON_THROW_ON_ERROR) ?>,
            report: <?= json_encode(route_url('/api/listing/report'), JSON_THROW_ON_ERROR) ?>,
            chatUnread: <?= json_encode(route_url('/api/chats/unread'), JSON_THROW_ON_ERROR) ?>
        }
    };
    </script>
    <script src="<?= asset('assets/js/marketplace-interactions.js') ?>"></script>
    <script src="<?= asset('assets/js/chat-notifications.js') ?>"></script>
</body>
</html>