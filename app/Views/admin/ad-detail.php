<?php $images = $ad['images'] ?? []; ?>

<div class="admin-content">
    <div class="d-flex align-items-center gap-3 mb-4">
        <a class="back-link" href="<?= route_url('/admin/ads') ?>" style="margin-bottom:0;">
            <i class="fa fa-arrow-left"></i> Back to Ads
        </a>
        <span class="status-pill status-<?= e($ad['status'] ?? 'active') ?>"><?= e($ad['status'] ?? 'active') ?></span>
    </div>

    <div class="row g-4">
        <!-- Gallery -->
        <div class="col-lg-5">
            <?php if ($images): ?>
                <?php $coverImage = $images[count($images) - 1]; ?>
                <div class="ad-gallery" data-gallery>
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
                                    type="button" data-preview-src="<?= $imageUrl ?>">
                                <img src="<?= $imageUrl ?>" alt="">
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="ad-image-empty"><i class="fa fa-image"></i></div>
            <?php endif; ?>
        </div>

        <!-- Details -->
        <div class="col-lg-7">
            <div class="admin-card" style="height:100%;">
                <div class="admin-card-header">
                    <h2 style="font-size:1.1rem;line-height:1.3;"><?= e($ad['title']) ?></h2>
                </div>
                <div class="admin-card-body">
                    <!-- Meta Grid -->
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:24px;">
                        <?php
                        $details = [
                            'Price'    => 'Rs. ' . number_format((float)$ad['price'], 0),
                            'Category' => $ad['category'] ?? 'General',
                            'Status'   => $ad['status'] ?? 'active',
                            'Location' => $ad['location'],
                            'Posted'   => date('d M Y, h:i A', strtotime((string)($ad['created_at'] ?? 'now'))),
                            'Seller'   => $ad['seller_name'] ?? 'Unknown',
                        ];
                        if (!empty($ad['seller_email'])) $details['Email'] = $ad['seller_email'];
                        if (!empty($ad['seller_mobile'])) $details['Mobile'] = $ad['seller_mobile'];
                        foreach ($details as $label => $value): ?>
                            <div style="padding:12px;background:var(--soft);border-radius:var(--radius-sm);">
                                <small style="color:var(--muted);font-weight:600;font-size:.7rem;text-transform:uppercase;letter-spacing:.06em;"><?= $label ?></small>
                                <strong style="display:block;margin-top:3px;font-size:.9rem;
                                    <?= $label === 'Price' ? 'color:var(--brand);font-size:1.1rem;' : '' ?>">
                                    <?= e($value) ?>
                                </strong>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Description -->
                    <div>
                        <p class="eyebrow" style="margin-bottom:10px;">Description</p>
                        <div style="padding:16px;background:var(--soft);border-radius:var(--radius-sm);line-height:1.8;color:var(--ink-soft);font-size:.9rem;white-space:pre-line;">
                            <?= nl2br(e($ad['description'])) ?>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="d-flex gap-3 mt-4 flex-wrap">
                        <a class="btn btn-brand btn-sm" href="<?= ad_url($ad) ?>" target="_blank">
                            <i class="fa fa-external-link"></i> View Public
                        </a>
                        <form method="post" action="<?= route_url('/admin/ads/delete') ?>"
                              onsubmit="return confirm('Delete this ad permanently?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= e($ad['id']) ?>">
                            <button class="btn btn-outline-danger btn-sm" type="submit">
                                <i class="fa fa-trash-o"></i> Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var mainImg = document.querySelector('[data-main-image]');
    var thumbs = document.querySelectorAll('[data-preview-src]');
    thumbs.forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (mainImg) mainImg.src = this.dataset.previewSrc;
            thumbs.forEach(function(b) { b.classList.remove('active'); });
            this.classList.add('active');
        });
    });
})();
</script>
