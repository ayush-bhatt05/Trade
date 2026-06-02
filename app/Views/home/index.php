<!-- HERO -->
<section class="hero">
    <div class="container" style="position:relative;z-index:1;">
        <div class="row align-items-center g-5">
            <div class="col-lg-7 animate-fade-up">
                <div class="hero-eyebrow"><i class="fa fa-bolt"></i> Classifieds Marketplace</div>
                <h1>Buy & Sell <span>Anything</span><br>Near You</h1>
                <p class="hero-copy">Discover thousands of listings from trusted sellers. Post your ad in minutes and reach buyers in your city.</p>
                <form class="search-panel needs-validation" method="get" action="<?= route_url('/search') ?>" novalidate>
                    <div class="row g-2">
                        <div class="col-md-5">
                            <select class="form-select" name="category">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= e($category['name']) ?>" <?= $selectedCategory === $category['name'] ? 'selected' : '' ?>>
                                        <?= e($category['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <input class="form-control" name="q" value="<?= e($query) ?>" placeholder="Search keyword...">
                        </div>
                        <div class="col-md-2 d-grid">
                            <button class="btn btn-brand" type="submit"><i class="fa fa-search"></i></button>
                        </div>
                    </div>
                </form>
                <div class="hero-trust">
                    <i class="fa fa-check-circle"></i>
                    Free to post &nbsp;•&nbsp; Verified users &nbsp;•&nbsp; Secure messaging
                </div>
            </div>
            <div class="col-lg-5 animate-fade-up animate-delay-2">
                <div class="hero-stats">
                    <div class="hero-stat">
                        <span class="hero-stat-num"><?= count($categories) ?>+</span>
                        <span class="hero-stat-label">Categories</span>
                    </div>
                    <div class="hero-stat">
                        <span class="hero-stat-num"><?= count($ads) ?>+</span>
                        <span class="hero-stat-label">Live Ads</span>
                    </div>
                    <div class="hero-stat">
                        <span class="hero-stat-num">100%</span>
                        <span class="hero-stat-label">Free Posting</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CATEGORIES -->
<section class="section-band">
    <div class="container">
        <div class="section-heading d-flex align-items-end justify-content-between">
            <div>
                <p class="eyebrow">Browse</p>
                <h2>Popular Categories</h2>
                <p>Find exactly what you're looking for</p>
            </div>
        </div>
        <div class="category-grid">
            <?php foreach ($categories as $category): ?>
                <a class="category-card" href="<?= category_url($category) ?>">
                    <div class="category-card-icon">
                        <img src="<?= asset($category['icon']) ?>" alt="">
                    </div>
                    <span><?= e($category['name']) ?></span>
                    <small><?= e(implode(', ', array_slice($category['subcategories'] ?? [], 0, 2))) ?></small>
                    <div class="category-card-arrow"><i class="fa fa-arrow-right"></i></div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- HOW IT WORKS -->
<section class="section-band light">
    <div class="container">
        <div class="section-heading text-center">
            <p class="eyebrow" style="color:white;">Simple Process</p>
            <h2 style="color:#F05A28">How It Works</h2>
            <p style="color:white;">Get started in 3 easy steps</p>
        </div>
        <div class="how-grid">
            <div class="how-card">
                <div class="how-card-num">1</div>
                <h3>Create Account</h3>
                <p>Sign up for free with your email. Get verified and start browsing or selling immediately.</p>
            </div>
            <div class="how-card">
                <div class="how-card-num">2</div>
                <h3>Post Your Ad</h3>
                <p>Add photos, set a price, and describe your item. Your listing goes live in minutes.</p>
            </div>
            <div class="how-card">
                <div class="how-card-num">3</div>
                <h3>Connect & Deal</h3>
                <p>Buyers contact you directly. Meet safely, close the deal, and get paid.</p>
            </div>
        </div>
    </div>
</section>

<!-- LATEST ADS -->
<section class="section-band">
    <div class="container">
        <div class="section-heading d-flex align-items-end justify-content-between flex-wrap gap-3">
            <div>
                <p class="eyebrow">Listings</p>
                <h2><?= ($selectedCategory || $query) ? 'Search Results' : 'Latest Ads' ?></h2>
                <?php if ($selectedCategory || $query): ?>
                    <p>
                        <?php if ($selectedCategory): ?><strong><?= e($selectedCategory) ?></strong><?php endif; ?>
                        <?php if ($query): ?> &mdash; "<?= e($query) ?>"<?php endif; ?>
                        &nbsp;<a href="<?= route_url('/') ?>" style="color:var(--muted);font-size:.85rem;">Clear filters</a>
                    </p>
                <?php endif; ?>
            </div>
            <?php if ($selectedCategory): ?>
                <div class="filter-bar" style="margin-bottom:0;padding:10px 16px;">
                    <span class="filter-bar-label">Category:</span>
                    <?php foreach ($categories as $cat): ?>
                        <a class="filter-chip <?= $selectedCategory === $cat['name'] ? 'active' : '' ?>"
                           href="<?= category_url($cat) ?>">
                            <?= e($cat['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>      
            <?php endif; ?>
        </div>

        <?php if (!$ads): ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fa fa-search"></i></div>
                <h3>No ads found</h3>
                <p>Try a different category or search term.</p>
                <div class="d-flex gap-3 justify-content-center flex-wrap">
                    <a class="btn btn-brand" href="<?= route_url('/') ?>">Browse All Ads</a>
                    <?php if (\App\Core\Auth::check()): ?>
                        <a class="btn btn-outline-secondary" href="<?= route_url('/post-ad') ?>">Post Ad</a>
                    <?php else: ?>
                        <a class="btn btn-outline-secondary" href="<?= route_url('/login') ?>">Login to Post</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-3" id="latestAdsGrid">
                <?php foreach ($ads as $index => $ad): ?>
                    <?php
                        $coverImage = !empty($ad['images']) ? $ad['images'][count($ad['images']) - 1] : null;
                        $isLiked = in_array((int) $ad['id'], $likedAdIds ?? [], true);
                    ?>
                    <div class="col-6 col-lg-3 latest-ad-item" data-latest-ad-item <?= $index >= 20 ? 'hidden' : '' ?>>
                        <a class="listing-card latest-ad-card" href="<?= ad_url($ad) ?>">
                            <div class="listing-img-wrap">
                                <?php if ($coverImage): ?>
                                    <img src="<?= asset_url('uploads/ads/' . e($coverImage)) ?>"
                                         alt="<?= e($ad['title']) ?>" class="listing-thumb"
                                         loading="lazy">
                                    <?php if (count($ad['images']) > 1): ?>
                                        <span class="listing-img-count"><i class="fa fa-camera"></i> <?= count($ad['images']) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="listing-img-no-image"><i class="fa fa-image"></i></div>
                                <?php endif; ?>
                                <button class="wishlist-btn <?= $isLiked ? 'active' : '' ?>"
                                        type="button"
                                        data-favorite-button
                                        data-ad-id="<?= e((string) $ad['id']) ?>"
                                        aria-label="<?= $isLiked ? 'Remove from favorites' : 'Save to favorites' ?>"
                                        aria-pressed="<?= $isLiked ? 'true' : 'false' ?>"
                                        title="<?= $isLiked ? 'Remove from favorites' : 'Save to favorites' ?>">
                                    <i class="fa <?= $isLiked ? 'fa-heart' : 'fa-heart-o' ?>"></i>
                                </button>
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
            <?php if (count($ads) > 20): ?>
                <div class="latest-load-more-wrap">
                    <button class="btn" type="button" id="latestAdsLoadMore" data-step="20">
                        <i class="fa fa-refresh"></i> Load More Ads
                    </button>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<!-- TRUST SECTION -->
<section class="section-band light">
    <div class="container">
        <div class="section-heading text-center">
            <p class="eyebrow" style="color:white; font-size:15px;">Why Trade?</p>
            <h2 style="color:#F05A28">Safe & Trusted Platform</h2>
        </div>
        <div class="trust-grid">
            <div class="trust-item">
                <div class="trust-icon"><i class="fa fa-shield"></i></div>
                <h4 style="color:#F05A28">Verified Users</h4>
                <p style="color:white;">All users are email verified before posting or contacting sellers.</p>
            </div>
            <div class="trust-item">
                <div class="trust-icon"><i class="fa fa-bolt"></i></div>
                <h4 style="color:#F05A28">Fast Posting</h4>
                <p style="color:white;">Post your ad in under 2 minutes with our streamlined form.</p>
            </div>
            <div class="trust-item">
                <div class="trust-icon"><i class="fa fa-search"></i></div>
                <h4 style="color:#F05A28">Easy Discovery</h4>
                <p style="color:white;">Find what you need with category filters and keyword search.</p>
            </div>
            <div class="trust-item">
                <div class="trust-icon"><i class="fa fa-mobile"></i></div>
                <h4 style="color:#F05A28">Mobile Friendly</h4>
                <p style="color:white;">Browse and manage listings on any device, anywhere.</p>
            </div>
        </div>
    </div>
</section>

<!-- CTA -->
<?php if (!\App\Core\Auth::check()): ?>
<section class="cta-section">
    <div class="container">
        <h2>Ready to Start Selling?</h2>
        <p>Join thousands of sellers who earn daily by posting ads on Trade.</p>
        <div class="cta-actions">
            <a class="btn btn-brand btn-lg" href="<?= route_url('/signup') ?>">
                <i class="fa fa-user-plus"></i> Create Free Account
            </a>
            <a class="btn-outline-light-custom" href="<?= route_url('/login') ?>">Sign In</a>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var loadMore = document.getElementById('latestAdsLoadMore');
    if (!loadMore) return;
    loadMore.addEventListener('click', function() {
        var step = parseInt(loadMore.dataset.step || '20', 10);
        var hidden = Array.from(document.querySelectorAll('[data-latest-ad-item][hidden]'));
        hidden.slice(0, step).forEach(function(item) { item.hidden = false; });
        if (!document.querySelectorAll('[data-latest-ad-item][hidden]').length) {
            loadMore.closest('.latest-load-more-wrap').remove();
        }
    });
});
</script>
