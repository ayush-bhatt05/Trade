<?php
    $images = $ad['images'] ?? [];
    $phoneDigits = preg_replace('/\D+/', '', (string) ($ad['seller_mobile'] ?? '')) ?? '';
    $maskedPhone = strlen($phoneDigits) >= 4 ? '+91 ' . substr($phoneDigits, 0, 2) . 'XXXXXX' . substr($phoneDigits, -2) : '+91 98XXXXXX21';
    $shareUrl = absolute_url(ad_path($ad));
?>

<!-- Lightbox -->
<div class="ad-lightbox" id="adLightbox">
    <button class="ad-lightbox-close" id="lightboxClose"><i class="fa fa-times"></i></button>
    <img id="lightboxImg" src="" alt="">
</div>

<section class="section-band ad-detail-page">
    <div class="container">
        <a class="back-link" href="<?= route_url('/') ?>"><i class="fa fa-arrow-left"></i> Back to listings</a>

        <div class="ad-detail-layout">
            <!-- Gallery -->
            <div class="ad-gallery" data-gallery>
                <?php if ($images): ?>
                    <?php $coverImage = $images[count($images) - 1]; ?>
                    <button class="ad-main-preview" type="button" data-preview-open>
                        <img class="ad-main-image" data-main-image
                             src="<?= asset_url('uploads/ads/' . e($coverImage)) ?>"
                             alt="<?= e($ad['title']) ?>">
                    </button>
                    <?php if (count($images) > 1): ?>
                    <div class="ad-thumb-grid">
                        <?php foreach ($images as $image): ?>
                            <?php $imageUrl = asset_url('uploads/ads/' . e($image)); ?>
                            <button class="ad-thumb-button <?= $image === $coverImage ? 'active' : '' ?>"
                                    type="button"
                                    data-preview-src="<?= $imageUrl ?>"
                                    data-preview-alt="<?= e($ad['title']) ?>">
                                <img src="<?= $imageUrl ?>" alt="<?= e($ad['title']) ?>">
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="ad-image-empty"><i class="fa fa-image"></i></div>
                <?php endif; ?>
            </div>

            <!-- Detail Card -->
            <aside class="ad-detail-card">
                <span class="badge text-bg-light"><?= e($ad['category'] ?? 'General') ?></span>
                <h1><?= e($ad['title']) ?></h1>
                <strong class="ad-detail-price">Rs. <?= e(number_format((float)$ad['price'], 0)) ?></strong>

                <div class="ad-detail-meta">
                    <span><i class="fa fa-map-marker"></i> <?= e($ad['location']) ?></span>
                    <span><i class="fa fa-calendar-o"></i> Posted <?= e(date('d M Y', strtotime((string)($ad['created_at'] ?? 'now')))) ?></span>
                    <span><i class="fa fa-tag"></i> <?= e($ad['category'] ?? 'General') ?></span>
                </div>

                <?php if (!empty($ad['seller_name'])): ?>
                <div class="seller-detail">
                    <div class="seller-detail-avatar"><?= e(strtoupper(substr($ad['seller_name'], 0, 1))) ?></div>
                    <div>
                        <?php if (!empty($ad['user_id'])): ?>
                            <a href="<?= profile_url(['id' => (int) $ad['user_id'], 'name' => $ad['seller_name']]) ?>" style="color:inherit;text-decoration:none;">
                                <strong><?= e($ad['seller_name']) ?></strong>
                            </a>
                        <?php else: ?>
                            <strong><?= e($ad['seller_name']) ?></strong>
                        <?php endif; ?>
                        <?php if (!empty($ad['seller_city'])): ?>
                            <small><i class="fa fa-map-marker"></i> <?= e($ad['seller_city']) ?></small>
                        <?php endif; ?>
                        <small style="display:block;color:var(--success);font-weight:600;margin-top:2px;"><i class="fa fa-check-circle"></i> Verified Seller</small>
                    </div>
                </div>
                <?php endif; ?>

                <div class="ad-contact-btns">
                    <?php if (\App\Core\Auth::check()): ?>
                        <button class="btn btn-contact-phone"
                                type="button"
                                data-phone-reveal
                                data-ad-id="<?= e((string) $ad['id']) ?>"
                                data-premium="<?= !empty($userIsPremium) ? '1' : '0' ?>">
                            <i class="fa fa-phone"></i> Show Phone Number
                        </button>
                        <form method="post" action="<?= route_url('/chat/start') ?>" class="m-0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="ad_id" value="<?= e((string) $ad['id']) ?>">
                            <button class="btn btn-brand w-100" type="submit">
                                <i class="fa fa-comment"></i> Chat with Seller
                            </button>
                        </form>
                    <?php else: ?>
                        <a class="btn btn-brand" href="<?= route_url('/login?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '/')) ?>">
                            <i class="fa fa-sign-in"></i> Login to Contact Seller
                        </a>
                    <?php endif; ?>
                </div>

                <hr style="margin:20px 0;border-color:var(--line);">

                <div class="ad-action-row">
                    <button class="filter-chip favorite-detail-chip <?= !empty($isLiked) ? 'active' : '' ?>"
                            type="button"
                            data-favorite-button
                            data-ad-id="<?= e((string) $ad['id']) ?>"
                            aria-label="<?= !empty($isLiked) ? 'Remove from favorites' : 'Save to favorites' ?>"
                            aria-pressed="<?= !empty($isLiked) ? 'true' : 'false' ?>">
                        <i class="fa <?= !empty($isLiked) ? 'fa-heart' : 'fa-heart-o' ?>"></i>
                        <span data-favorite-count data-ad-id="<?= e((string) $ad['id']) ?>"><?= e((string) ($favoriteCount ?? 0)) ?></span>
                    </button>
                    <button class="filter-chip"
                            type="button"
                            data-share-listing
                            data-share-title="<?= e($ad['title']) ?>"
                            data-share-url="<?= e($shareUrl) ?>">
                        <i class="fa fa-share-alt"></i> Share
                    </button>
                    <button class="filter-chip" type="button" data-report-open>
                        <i class="fa fa-flag"></i> Report
                    </button>
                </div>
            </aside>
        </div>

        <!-- Description -->
        <div class="row mt-4">
            <div class="col-lg-8">
                <div class="admin-card" style="border-radius:var(--radius-lg);">
                    <div class="admin-card-header">
                        <h2 style="font-size:1.1rem;">Description</h2>
                    </div>
                    <div class="admin-card-body">
                        <p style="line-height:1.85;color:var(--ink-soft);white-space:pre-line;"><?= nl2br(e($ad['description'])) ?></p>
                    </div>
                </div>

                <!-- Safety Tips -->
                <div class="post-tips-card mt-3">
                    <h3><i class="fa fa-shield" style="color:var(--teal);margin-right:8px;"></i>Safety Tips</h3>
                    <ul class="post-tips-list">
                        <li><i class="fa fa-check"></i> Meet in a public place like a mall or police station.</li>
                        <li><i class="fa fa-check"></i> Inspect the item before making payment.</li>
                        <li><i class="fa fa-check"></i> Never pay in advance or transfer money online.</li>
                        <li><i class="fa fa-check"></i> Be wary of deals that seem too good to be true.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="premium-modal-shell" id="premiumModal" data-modal aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="premiumModalTitle">
    <div class="premium-modal-panel">
        <button class="modal-close-btn" type="button" data-modal-close aria-label="Close premium membership modal">
            <i class="fa fa-times"></i>
        </button>
        <div class="premium-lock">
            <i class="fa fa-lock"></i>
        </div>
        <p class="eyebrow">Premium Access</p>
        <h2 id="premiumModalTitle">Unlock seller contact details</h2>
        <p class="premium-copy">See verified phone numbers instantly, move faster on high-intent listings, and get priority access signals across the marketplace.</p>
        <div class="masked-phone-preview" data-masked-phone><?= e($maskedPhone) ?></div>
        <div class="premium-benefits">
            <span><i class="fa fa-check"></i> Instant phone reveal</span>
            <span><i class="fa fa-check"></i> Priority buyer badge</span>
            <span><i class="fa fa-check"></i> Safer deal workflow</span>
        </div>
        <div class="premium-modal-actions">
            <a class="btn btn-brand" href="<?= route_url('/profile') ?>">
                <i class="fa fa-diamond"></i> Upgrade to Premium
            </a>
            <button class="btn btn-soft" type="button" data-modal-close>Maybe Later</button>
        </div>
    </div>
</div>

<div class="premium-modal-shell report-modal-shell" id="reportModal" data-modal aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="reportModalTitle">
    <div class="report-modal-panel">
        <button class="modal-close-btn" type="button" data-modal-close aria-label="Close report modal">
            <i class="fa fa-times"></i>
        </button>
        <p class="eyebrow">Trust & Safety</p>
        <h2 id="reportModalTitle">Report this listing</h2>
        <form data-report-form>
            <input type="hidden" name="ad_id" value="<?= e((string) $ad['id']) ?>">
            <div class="report-reasons" role="radiogroup" aria-label="Report reason">
                <?php foreach (\App\Models\ListingReport::REASONS as $index => $reason): ?>
                    <label class="report-reason-option">
                        <input type="radio" name="reason" value="<?= e($reason) ?>" <?= $index === 0 ? 'required' : '' ?>>
                        <span><?= e($reason) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <label class="form-label mt-3" for="reportMessage">Additional details</label>
            <textarea class="form-control" id="reportMessage" name="message" maxlength="500" rows="3" placeholder="Add context for the admin team"></textarea>
            <div class="report-actions">
                <button class="btn btn-brand" type="submit">
                    <i class="fa fa-paper-plane"></i> Submit Report
                </button>
                <button class="btn btn-soft" type="button" data-modal-close>Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    var mainImg = document.querySelector('[data-main-image]');
    var thumbs = document.querySelectorAll('[data-preview-src]');
    var lightbox = document.getElementById('adLightbox');
    var lightboxImg = document.getElementById('lightboxImg');
    var mainPreview = document.querySelector('[data-preview-open]');
    var closeBtn = document.getElementById('lightboxClose');

    thumbs.forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (mainImg) mainImg.src = this.dataset.previewSrc;
            thumbs.forEach(function(b) { b.classList.remove('active'); });
            this.classList.add('active');
        });
    });

    if (mainPreview && lightbox) {
        mainPreview.addEventListener('click', function() {
            lightboxImg.src = mainImg ? mainImg.src : '';
            lightbox.classList.add('open');
        });
    }
    if (closeBtn) {
        closeBtn.addEventListener('click', function() { lightbox.classList.remove('open'); });
    }
    if (lightbox) {
        lightbox.addEventListener('click', function(e) {
            if (e.target === lightbox) lightbox.classList.remove('open');
        });
    }
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && lightbox) lightbox.classList.remove('open');
    });
})();
</script>
