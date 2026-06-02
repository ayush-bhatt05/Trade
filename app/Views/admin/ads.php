<div class="admin-content">
    <div class="admin-grid">
        <!-- Create/Edit Form -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2><i class="fa fa-plus-circle" style="color:var(--brand);margin-right:8px;"></i>Create Ad</h2>
            </div>
            <div class="admin-card-body">
                <form method="post" action="<?= route_url('/admin/ads/save') ?>" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= e(old('id')) ?>">
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input name="title" value="<?= e(old('title')) ?>"
                               class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
                               placeholder="Ad title" required>
                        <div class="invalid-feedback"><?= e($errors['title'] ?? 'Title is required.') ?></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>" required>
                            <option value="">Select category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= e($category['name']) ?>"><?= e($category['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback"><?= e($errors['category'] ?? 'Category is required.') ?></div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Price (Rs.)</label>
                            <div class="input-group">
                                <span class="input-group-text">Rs.</span>
                                <input name="price" value="<?= e(old('price')) ?>"
                                       class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                                       placeholder="0" required>
                            </div>
                            <div class="invalid-feedback"><?= e($errors['price'] ?? 'Price is required.') ?></div>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Location</label>
                            <input name="location" value="<?= e(old('location')) ?>"
                                   class="form-control <?= isset($errors['location']) ? 'is-invalid' : '' ?>"
                                   placeholder="City, Area" required>
                            <div class="invalid-feedback"><?= e($errors['location'] ?? 'Location is required.') ?></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" rows="4"
                                  class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                                  placeholder="Describe the item..." required><?= e(old('description')) ?></textarea>
                        <div class="invalid-feedback"><?= e($errors['description'] ?? 'Description is required.') ?></div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="hidden">Hidden</option>
                        </select>
                    </div>
                    <button class="btn btn-brand w-100" type="submit">
                        <i class="fa fa-save"></i> Save Ad
                    </button>
                </form>
            </div>
        </div>

        <!-- All Ads List -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2><i class="fa fa-list-alt" style="color:var(--teal);margin-right:8px;"></i>All Ads
                    <span style="color:var(--muted);font-size:.8rem;font-weight:500;margin-left:6px;">(<?= count($ads) ?>)</span>
                </h2>
            </div>
            <div class="list-stack" style="max-height:600px;overflow-y:auto;">
                <?php if (!$ads): ?>
                    <div style="padding:40px;text-align:center;color:var(--muted);">
                        <i class="fa fa-list-alt" style="font-size:2rem;margin-bottom:12px;display:block;color:var(--muted-light);"></i>
                        No ads yet.
                    </div>
                <?php else: ?>
                    <?php foreach ($ads as $ad): ?>
                        <div class="manage-row">
                            <a class="admin-ad-link" href="<?= route_url('/admin/ad/' . (int) $ad['id']) ?>">
                                <?php if (!empty($ad['images'])): ?>
                                    <img class="admin-ad-row-thumb"
                                         src="<?= asset_url('uploads/ads/' . e($ad['images'][count($ad['images']) - 1])) ?>"
                                         alt="<?= e($ad['title']) ?>">
                                <?php else: ?>
                                    <span class="admin-ad-row-empty"><i class="fa fa-image"></i></span>
                                <?php endif; ?>
                                <div style="flex:1;min-width:0;">
                                    <strong style="display:block;font-size:.875rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                        <?= e($ad['title']) ?>
                                    </strong>
                                    <small style="color:var(--muted);">
                                        <?= e($ad['category'] ?? '—') ?> &bull; Rs. <?= e(number_format((float)$ad['price'], 0)) ?>
                                    </small>
                                </div>
                                <span class="status-pill status-<?= e($ad['status'] ?? 'active') ?>" style="flex-shrink:0;">
                                    <?= e($ad['status'] ?? 'active') ?>
                                </span>
                            </a>
                            <form method="post" action="<?= route_url('/admin/ads/delete') ?>"
                                  onsubmit="return confirm('Delete this ad permanently?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($ad['id']) ?>">
                                <button class="btn btn-outline-danger btn-sm" type="submit" title="Delete">
                                    <i class="fa fa-trash-o"></i>
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
