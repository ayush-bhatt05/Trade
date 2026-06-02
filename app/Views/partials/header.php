<?php
    $currentUser = \App\Core\Auth::user();
    $chatUnreadTotal = 0;

    if ($currentUser) {
        try {
            $chatUnreadTotal = (new \App\Models\Conversation())->unreadTotal((int) ($currentUser['id'] ?? 0));
        } catch (\Throwable $exception) {
            $chatUnreadTotal = 0;
        }
    }
?>
<header class="site-header">
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="<?= route_url('/') ?>">
                <span class="navbar-brand-icon"><i class="fa fa-exchange"></i></span>
                <?= e(config('app.name')) ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainMenu" aria-controls="mainMenu" aria-expanded="false" aria-label="Toggle navigation">
                <i class="fa fa-bars"></i>
            </button>
            <div class="collapse navbar-collapse" id="mainMenu">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                    <li class="nav-item"><a class="nav-link" href="<?= route_url('/') ?>"><i class="fa fa-home"></i> Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="http://trades.com/blog/" target="_blank"><i class="fa fa-rss"></i> Blog</a></li>
                    <?php if ($currentUser): ?>
                        <li class="nav-item">
                            <a class="btn btn-sell btn-sm ms-lg-2" href="<?= route_url('/post-ad') ?>">
                                <i class="fa fa-plus-circle"></i> Sell
                            </a>
                        </li>
                        <?php if (\App\Core\Auth::isAdmin()): ?>
                            <li class="nav-item"><a class="nav-link" href="<?= route_url('/admin') ?>"><i class="fa fa-cog"></i> Admin</a></li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-chat-link" href="<?= route_url('/chats') ?>" aria-label="Open my chats">
                                <i class="fa fa-comments-o"></i>
                                <span class="nav-chat-badge" data-nav-chat-badge <?= $chatUnreadTotal > 0 ? '' : 'hidden' ?>>
                                    <?= e((string) min($chatUnreadTotal, 99)) ?><?= $chatUnreadTotal > 99 ? '+' : '' ?>
                                </span>
                            </a>
                        </li>
                        <li class="nav-item dropdown profile-menu ms-lg-1">
                            <button class="profile-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="profile-avatar"><?= e(strtoupper(substr((string)($currentUser['name'] ?? 'U'), 0, 1))) ?></span>
                                <span class="profile-label d-none d-lg-inline"><?= e($currentUser['name'] ?? 'User') ?></span>
                                <i class="fa fa-angle-down"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end profile-dropdown">
                                <div class="profile-dropdown-head">
                                    <span class="profile-avatar large"><?= e(strtoupper(substr((string)($currentUser['name'] ?? 'U'), 0, 1))) ?></span>
                                    <div>
                                        <strong><?= e($currentUser['name'] ?? 'User') ?></strong>
                                        <small><?= e($currentUser['email'] ?? '') ?></small>
                                    </div>
                                </div>
                                <a class="dropdown-item" href="<?= route_url('/profile') ?>"><i class="fa fa-user-circle"></i> My Profile</a>
                                <a class="dropdown-item" href="<?= route_url('/profile') ?>#favoritesHeading"><i class="fa fa-heart-o"></i> Liked Listings</a>
                                <a class="dropdown-item" href="<?= route_url('/chats') ?>"><i class="fa fa-comments-o"></i> My Chats</a>
                                <a class="dropdown-item" href="<?= route_url('/post-ad') ?>"><i class="fa fa-plus-circle"></i> Post Ad</a>
                                <div style="height:1px;background:var(--line);margin:6px 0;"></div>
                                <form method="post" action="<?= route_url('/logout') ?>">
                                    <?= csrf_field() ?>
                                    <button class="dropdown-item" type="submit" style="border:none;background:none;width:100%;text-align:left;color:var(--danger);">
                                        <i class="fa fa-sign-out" style="color:var(--danger);"></i> Logout
                                    </button>
                                </form>
                            </div>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="<?= route_url('/login') ?>">Sign In</a></li>
                        <li class="nav-item ms-lg-1"><a class="btn btn-brand btn-sm" href="<?= route_url('/signup') ?>">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>
