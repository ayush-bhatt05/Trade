<?php $currentUser = \App\Core\Auth::user(); ?>

<!-- Post Hero -->
<section class="post-hero">
    <div class="container">
        <div class="post-hero-grid">
            <div>
                <p class="eyebrow" style="color:rgba(255,255,255,.6);">New Listing</p>
                <h1>Post Your Ad</h1>
                <p class="post-hero-copy">Fill in the details below and your listing will go live instantly for free.</p>
            </div>
            <?php if ($currentUser): ?>
            <div class="seller-chip">
                <span class="profile-avatar large"><?= e(strtoupper(substr((string)($currentUser['name'] ?? 'U'), 0, 1))) ?></span>
                <div>
                    <strong><?= e($currentUser['name'] ?? 'User') ?></strong>
                    <small><?= e($currentUser['email'] ?? '') ?></small>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Post Form -->
<section class="section-band post-workspace">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <form class="post-form needs-validation" method="post"
                      action="<?= route_url('/post-ad') ?>"
                      enctype="multipart/form-data" novalidate>
                    <?= csrf_field() ?>

                    <!-- Step 1: Details -->
                    <div class="form-section">
                        <span class="form-step">1</span>
                        <h2>Ad Details</h2>
                    </div>

                    <div class="admin-card" style="border-radius:var(--radius-lg);margin-bottom:0;">
                        <div class="admin-card-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Ad Title <span style="color:var(--danger);">*</span></label>
                                    <input name="title" value="<?= e(old('title')) ?>"
                                           class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
                                           placeholder="e.g. iPhone 14 Pro – 256GB – Excellent condition" required maxlength="100">
                                    <div class="invalid-feedback"><?= e($errors['title'] ?? 'Title is required.') ?></div>
                                    <div class="form-text">Be specific. Good titles get more views.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Category <span style="color:var(--danger);">*</span></label>
                                    <select name="category" class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>" required>
                                        <option value="">Select category</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?= e($category['name']) ?>" <?= old('category') === $category['name'] ? 'selected' : '' ?>>
                                                <?= e($category['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback"><?= e($errors['category'] ?? 'Select a category.') ?></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Price (Rs.) <span style="color:var(--danger);">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rs.</span>
                                        <input type="number" name="price" value="<?= e(old('price')) ?>"
                                               class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                                               placeholder="0" min="0" required>
                                        <div class="invalid-feedback"><?= e($errors['price'] ?? 'Enter a valid price.') ?></div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Description <span style="color:var(--danger);">*</span></label>
                                    <textarea name="description" rows="5"
                                              class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                                              placeholder="Describe your item — condition, features, reason for selling, included accessories..." required minlength="20"><?= e(old('description')) ?></textarea>
                                    <div class="invalid-feedback"><?= e($errors['description'] ?? 'Description must be at least 20 characters.') ?></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Location <span style="color:var(--danger);">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fa fa-map-marker"></i></span>
                                        <input name="location" value="<?= e(old('location')) ?>"
                                               class="form-control <?= isset($errors['location']) ? 'is-invalid' : '' ?>"
                                               placeholder="e.g. Connaught Place, Delhi" required>
                                        <div class="invalid-feedback"><?= e($errors['location'] ?? 'Location is required.') ?></div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Condition</label>
                                    <select name="condition" class="form-select">
                                        <option value="">Select condition</option>
                                        <option value="New" <?= old('condition') === 'New' ? 'selected' : '' ?>>New</option>
                                        <option value="Like New" <?= old('condition') === 'Like New' ? 'selected' : '' ?>>Like New</option>
                                        <option value="Good" <?= old('condition') === 'Good' ? 'selected' : '' ?>>Good</option>
                                        <option value="Fair" <?= old('condition') === 'Fair' ? 'selected' : '' ?>>Fair</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Photos -->
                    <div class="form-section">
                        <span class="form-step">2</span>
                        <h2>Photos <span style="color:var(--muted);font-weight:400;font-size:.85rem;">(optional, up to 5)</span></h2>
                    </div>

                    <div class="admin-card" style="border-radius:var(--radius-lg);margin-bottom:0;">
                        <div class="admin-card-body">
                            <div class="photo-upload-zone" id="photoDropZone" onclick="document.getElementById('photoInput').click()">
                                <div class="photo-upload-icon"><i class="fa fa-cloud-upload"></i></div>
                                <strong>Click to upload or drag & drop photos</strong>
                                <p>JPG, PNG up to 5 MB each. Max 5 photos.</p>
                                <p style="color:var(--brand);font-weight:600;">Ads with photos get 3× more views!</p>
                            </div>
                            <input type="file" name="images[]" id="photoInput"
                                   accept="image/jpeg,image/png,image/webp" multiple
                                   style="display:none" class="<?= isset($errors['images']) ? 'is-invalid' : '' ?>">
                            <div class="invalid-feedback"><?= e($errors['images'] ?? '') ?></div>
                            <div class="photo-preview-grid" id="photoPreviewGrid"></div>
                        </div>
                    </div>

                    <!-- Submit -->
                    <div class="d-flex gap-3 mt-4">
                        <button class="btn btn-brand btn-lg flex-grow-1" type="submit" style="height:52px;font-size:1rem;">
                            <i class="fa fa-paper-plane"></i> Publish Ad Now
                        </button>
                        <a class="btn btn-outline-secondary btn-lg" href="<?= route_url('/profile') ?>">Cancel</a>
                    </div>
                </form>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div style="position:sticky;top:90px;display:flex;flex-direction:column;gap:16px;">
                    <div class="post-tips-card">
                        <h3><i class="fa fa-lightbulb-o" style="color:var(--brand);margin-right:8px;"></i>Tips for a Great Ad</h3>
                        <ul class="post-tips-list">
                            <li><i class="fa fa-check-circle"></i> Use a clear, descriptive title with brand and model.</li>
                            <li><i class="fa fa-check-circle"></i> Upload bright, high-quality photos from multiple angles.</li>
                            <li><i class="fa fa-check-circle"></i> Set a fair market price. Research similar listings.</li>
                            <li><i class="fa fa-check-circle"></i> Mention condition, defects, and included accessories.</li>
                            <li><i class="fa fa-check-circle"></i> Respond to buyers quickly to close deals faster.</li>
                        </ul>
                    </div>
                    <div class="post-tips-card" style="background:var(--brand-light);border-color:rgba(240,90,40,.2);">
                        <h3 style="color:var(--brand);"><i class="fa fa-shield" style="margin-right:8px;"></i>Safety Reminder</h3>
                        <ul class="post-tips-list">
                            <li><i class="fa fa-exclamation-circle" style="color:var(--brand);"></i> Never share your OTP or banking details.</li>
                            <li><i class="fa fa-exclamation-circle" style="color:var(--brand);"></i> Meet in public for exchanges.</li>
                            <li><i class="fa fa-exclamation-circle" style="color:var(--brand);"></i> Collect cash on delivery.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
(function() {
    var input = document.getElementById('photoInput');
    var grid = document.getElementById('photoPreviewGrid');
    var dropZone = document.getElementById('photoDropZone');
    var files = [];
    var MAX = 5;

    function renderPreviews() {
        grid.innerHTML = '';
        files.forEach(function(f, idx) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var item = document.createElement('div');
                item.className = 'photo-preview-item';
                item.innerHTML = '<img src="' + e.target.result + '" alt="preview">' +
                    '<button type="button" class="photo-preview-remove" data-idx="' + idx + '">&times;</button>';
                grid.appendChild(item);
            };
            reader.readAsDataURL(f);
        });
    }

    function addFiles(newFiles) {
        Array.from(newFiles).forEach(function(f) {
            if (files.length < MAX && f.type.startsWith('image/')) files.push(f);
        });
        var dt = new DataTransfer();
        files.forEach(function(f) { dt.items.add(f); });
        input.files = dt.files;
        renderPreviews();
    }

    input.addEventListener('change', function() { addFiles(this.files); });

    grid.addEventListener('click', function(e) {
        var btn = e.target.closest('[data-idx]');
        if (!btn) return;
        files.splice(parseInt(btn.dataset.idx, 10), 1);
        var dt = new DataTransfer();
        files.forEach(function(f) { dt.items.add(f); });
        input.files = dt.files;
        renderPreviews();
    });

    dropZone.addEventListener('dragover', function(e) { e.preventDefault(); dropZone.classList.add('drag-over'); });
    dropZone.addEventListener('dragleave', function() { dropZone.classList.remove('drag-over'); });
    dropZone.addEventListener('drop', function(e) {
        e.preventDefault(); dropZone.classList.remove('drag-over');
        addFiles(e.dataTransfer.files);
    });
})();
</script>
