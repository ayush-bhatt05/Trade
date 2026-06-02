<section class="profile-hero">
    <div class="container">
        <div class="profile-panel">
            <div class="profile-identity">
                <span class="profile-avatar jumbo"><?= e(strtoupper(substr((string)($user['name'] ?? 'U'), 0, 1))) ?></span>
                <div>
                    <p class="eyebrow" style="color:rgba(255,255,255,.6);">My Profile</p>
                    <h1><?= e($user['name'] ?? 'User') ?></h1>
                    <div class="profile-meta">
                        <span><i class="fa fa-envelope-o"></i> <?= e($user['email'] ?? '') ?></span>
                        <?php if (!empty($user['mobile'])): ?>
                            <span><i class="fa fa-phone"></i> <?= e($user['mobile']) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($user['city'])): ?>
                            <span><i class="fa fa-map-marker"></i> <?= e($user['city']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="profile-actions">
                <a class="btn btn-brand btn-lg" href="<?= route_url('/post-ad') ?>">
                    <i class="fa fa-plus-circle"></i> Post New Ad
                </a>
                <a class="btn btn-outline-light btn-lg" href="<?= route_url('/') ?>">
                    <i class="fa fa-search"></i> Browse Ads
                </a>
            </div>
        </div>
    </div>
</section>

<section class="section-band light" style="background-color: #F8FAFC;">
    <div class="container">
        <!-- Stats -->
        <div class="profile-stats">
            <div class="stat-card">
                <span><?= count($ads) ?></span>
                <p>Total Ads</p>
            </div>
            <div class="stat-card">
                <span style="color:var(--success);"><?= count(array_filter($ads, fn($a) => ($a['status'] ?? '') === 'active')) ?></span>
                <p>Active Ads</p>
            </div>
            <div class="stat-card">
                <span style="color:var(--warning);"><?= count(array_filter($ads, fn($a) => ($a['status'] ?? '') === 'pending')) ?></span>
                <p>Pending Review</p>
            </div>
            <div class="stat-card">
                <span style="color:var(--brand);"><?= count($favorites ?? []) ?></span>
                <p>Favorites</p>
            </div>
        </div>

        <section class="dashboard-favorites" aria-labelledby="favoritesHeading">
            <div class="section-heading d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div>
                    <p class="eyebrow">Saved Listings</p>
                    <h2 id="favoritesHeading">Liked Listings</h2>
                </div>
                <a class="btn btn-outline-secondary" href="<?= route_url('/') ?>">
                    <i class="fa fa-search"></i> Discover More
                </a>
            </div>

            <div class="favorite-skeleton-row" hidden aria-hidden="true">
                <div class="favorite-skeleton"></div>
                <div class="favorite-skeleton"></div>
                <div class="favorite-skeleton"></div>
            </div>

            <?php if (empty($favorites)): ?>
                <div class="empty-state compact">
                    <div class="empty-state-icon"><i class="fa fa-heart-o"></i></div>
                    <h3>No favorites yet</h3>
                    <p>Tap the heart on any listing to save it here for later.</p>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($favorites as $favorite): ?>
                        <?php $coverImage = !empty($favorite['images']) ? $favorite['images'][count($favorite['images']) - 1] : null; ?>
                        <div class="col-md-6 col-xl-4" data-favorite-card data-ad-id="<?= e((string) $favorite['id']) ?>">
                            <a class="listing-card latest-ad-card favorite-dashboard-card" href="<?= ad_url($favorite) ?>">
                                <div class="listing-img-wrap">
                                    <?php if ($coverImage): ?>
                                        <img src="<?= asset_url('uploads/ads/' . e($coverImage)) ?>"
                                             alt="<?= e($favorite['title']) ?>" class="listing-thumb" loading="lazy">
                                    <?php else: ?>
                                        <div class="listing-img-no-image"><i class="fa fa-image"></i></div>
                                    <?php endif; ?>
                                    <button class="wishlist-btn active"
                                            type="button"
                                            data-favorite-button
                                            data-ad-id="<?= e((string) $favorite['id']) ?>"
                                            aria-label="Remove from favorites"
                                            aria-pressed="true"
                                            title="Remove from favorites">
                                        <i class="fa fa-heart"></i>
                                    </button>
                                </div>
                                <div class="latest-ad-body">
                                    <span class="latest-ad-category"><?= e($favorite['category'] ?? 'General') ?></span>
                                    <strong class="latest-ad-price">Rs. <?= e(number_format((float) $favorite['price'], 0)) ?></strong>
                                    <h3><?= e($favorite['title']) ?></h3>
                                    <div class="latest-ad-meta">
                                        <span><i class="fa fa-map-marker"></i> <?= e($favorite['location']) ?></span>
                                        <time><?= e(date('d M', strtotime((string) ($favorite['favorited_at'] ?? 'now')))) ?></time>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Heading -->
        <div class="section-heading d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <p class="eyebrow">Seller Dashboard</p>
                <h2>My Ads</h2>
            </div>
            <a class="btn btn-brand" href="<?= route_url('/post-ad') ?>">
                <i class="fa fa-plus-circle"></i> New Ad
            </a>
        </div>

        <?php if (!$ads): ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fa fa-tag"></i></div>
                <h3>No ads posted yet</h3>
                <p>Post your first ad and start selling today. It's free!</p>
                <a class="btn btn-brand" href="<?= route_url('/post-ad') ?>">Post Your First Ad</a>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($ads as $ad): ?>
                    <div class="col-md-6 col-xl-4">
                        <article class="listing-card seller-listing">
                            <?php if (!empty($ad['images'])): ?>
                                <div class="listing-img-wrap">
                                    <img src="<?= asset_url('uploads/ads/' . e($ad['images'][0])) ?>"
                                         alt="<?= e($ad['title']) ?>" class="listing-thumb" loading="lazy">
                                    <?php if (count($ad['images']) > 1): ?>
                                        <span class="listing-img-count"><i class="fa fa-camera"></i> <?= count($ad['images']) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="listing-img-wrap">
                                    <div class="listing-img-no-image"><i class="fa fa-image"></i></div>
                                </div>
                            <?php endif; ?>

                            <div class="listing-topline">
                                <span class="badge" style="background:var(--line-soft)!important;color:var(--muted)!important;font-size:.7rem;">
                                    <?= e($ad['category'] ?? 'General') ?>
                                </span>
                                <span class="status-pill status-<?= e($ad['status'] ?? 'active') ?>">
                                    <?= e($ad['status'] ?? 'active') ?>
                                </span>
                            </div>
                            <h3><?= e($ad['title']) ?></h3>
                            <p><?= e($ad['description']) ?></p>
                            <div class="preview-meta">
                                <strong>Rs. <?= e(number_format((float)$ad['price'], 0)) ?></strong>
                                <span><i class="fa fa-map-marker"></i> <?= e($ad['location']) ?></span>
                            </div>
                            <div class="seller-listing-foot">
                                <small><i class="fa fa-calendar-o"></i> <?= e(date('d M Y', strtotime((string)($ad['created_at'] ?? 'now')))) ?></small>
                                <form method="post" action="<?= route_url('/my-ads/delete') ?>"
                                      onsubmit="return confirm('Delete this ad permanently?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e((string)$ad['id']) ?>">
                                    <button class="btn btn-outline-danger btn-sm" type="submit">
                                        <i class="fa fa-trash-o"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
