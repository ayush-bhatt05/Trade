<section class="profile-hero">
    <div class="container">
        <div class="profile-panel">
            <div class="profile-identity">
                <span class="profile-avatar jumbo"><?= e(strtoupper(substr((string)($seller['name'] ?? 'S'), 0, 1))) ?></span>
                <div>
                    <p class="eyebrow" style="color:rgba(255,255,255,.6);">Seller Profile</p>
                    <h1><?= e($seller['name'] ?? 'Seller') ?></h1>
                    <div class="profile-meta">
                        <?php if (!empty($seller['city'])): ?>
                            <span><i class="fa fa-map-marker"></i> <?= e($seller['city']) ?></span>
                        <?php endif; ?>
                        <span><i class="fa fa-check-circle"></i> Verified Seller</span>
                        <span><i class="fa fa-tag"></i> <?= count($ads) ?> Active Ads</span>
                    </div>
                </div>
            </div>
            <div class="profile-actions">
                <a class="btn btn-outline-light btn-lg" href="<?= route_url('/') ?>">
                    <i class="fa fa-search"></i> Browse Ads
                </a>
            </div>
        </div>
    </div>
</section>

<section class="section-band light" style="background-color:#F8FAFC;">
    <div class="container">
        <div class="section-heading d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <p class="eyebrow">Public Listings</p>
                <h2>Ads by <?= e($seller['name'] ?? 'Seller') ?></h2>
                <?php if (!empty($seller['city'])): ?>
                    <p>Local listings from <?= e($seller['city']) ?>.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!$ads): ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fa fa-tag"></i></div>
                <h3>No active ads</h3>
                <p>This seller does not have public active listings right now.</p>
                <a class="btn btn-brand" href="<?= route_url('/') ?>">Browse All Ads</a>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($ads as $ad): ?>
                    <?php $coverImage = !empty($ad['images']) ? $ad['images'][count($ad['images']) - 1] : null; ?>
                    <div class="col-6 col-lg-3">
                        <a class="listing-card latest-ad-card" href="<?= ad_url($ad) ?>">
                            <div class="listing-img-wrap">
                                <?php if ($coverImage): ?>
                                    <img src="<?= asset_url('uploads/ads/' . e($coverImage)) ?>"
                                         alt="<?= e($ad['title']) ?>" class="listing-thumb" loading="lazy">
                                    <?php if (count($ad['images']) > 1): ?>
                                        <span class="listing-img-count"><i class="fa fa-camera"></i> <?= count($ad['images']) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="listing-img-no-image"><i class="fa fa-image"></i></div>
                                <?php endif; ?>
                            </div>
                            <div class="latest-ad-body">
                                <span class="latest-ad-category"><?= e($ad['category'] ?? 'General') ?></span>
                                <strong class="latest-ad-price">Rs. <?= e(number_format((float)$ad['price'], 0)) ?></strong>
                                <h3><?= e($ad['title']) ?></h3>
                                <div class="latest-ad-meta">
                                    <span><i class="fa fa-map-marker"></i> <?= e($ad['location']) ?></span>
                                    <time><?= e(date('d M', strtotime((string)($ad['created_at'] ?? 'now')))) ?></time>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>