<div class="admin-content">
    <div class="admin-grid">
        <!-- Create Form -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2><i class="fa fa-plus-circle" style="color:var(--brand);margin-right:8px;"></i>Add Category</h2>
            </div>
            <div class="admin-card-body">
                <form method="post" action="<?= route_url('/admin/categories/save') ?>"
                      enctype="multipart/form-data" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= e(old('id')) ?>">
                    <div class="mb-3">
                        <label class="form-label">Category Name</label>
                        <input name="name" value="<?= e(old('name')) ?>"
                               class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                               placeholder="e.g. Electronics" required>
                        <div class="invalid-feedback"><?= e($errors['name'] ?? 'Name is required.') ?></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category Icon</label>
                        <input type="file" name="icon_file"
                               class="form-control <?= isset($errors['icon_file']) ? 'is-invalid' : '' ?>"
                               accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml">
                        <div class="invalid-feedback"><?= e($errors['icon_file'] ?? 'Upload a valid icon.') ?></div>
                        <input type="hidden" name="icon" value="<?= e(old('icon', 'assets/images/icon/1.png')) ?>">
                        <div class="form-text">PNG, SVG recommended. 64×64px or larger.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subcategories</label>
                        <input name="subcategories" value="<?= e(old('subcategories')) ?>"
                               class="form-control" placeholder="Cars, Bikes, Trucks">
                        <div class="form-text">Comma-separated list.</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="hidden">Hidden</option>
                        </select>
                    </div>
                    <button class="btn btn-brand w-100" type="submit">
                        <i class="fa fa-save"></i> Save Category
                    </button>
                </form>
            </div>
        </div>

        <!-- All Categories -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2><i class="fa fa-tags" style="color:var(--teal);margin-right:8px;"></i>All Categories
                    <span style="color:var(--muted);font-size:.8rem;font-weight:500;margin-left:6px;">(<?= count($categories) ?>)</span>
                </h2>
            </div>
            <div class="list-stack">
                <?php if (!$categories): ?>
                    <div style="padding:40px;text-align:center;color:var(--muted);">
                        <i class="fa fa-tags" style="font-size:2rem;margin-bottom:12px;display:block;color:var(--muted-light);"></i>
                        No categories yet.
                    </div>
                <?php else: ?>
                    <?php foreach ($categories as $category): ?>
                        <div class="manage-row">
                            <img src="<?= asset(e($category['icon'] ?? 'assets/images/icon/1.png')) ?>"
                                 alt="" style="width:44px;height:44px;object-fit:contain;border-radius:var(--radius-sm);background:var(--brand-light);padding:6px;flex-shrink:0;">
                            <div style="flex:1;min-width:0;">
                                <strong style="display:block;font-size:.9rem;"><?= e($category['name']) ?></strong>
                                <small style="color:var(--muted);">
                                    <?= e(implode(', ', array_slice($category['subcategories'] ?? [], 0, 3))) ?>
                                    <?php if (count($category['subcategories'] ?? []) > 3): ?>
                                        <em>+<?= count($category['subcategories']) - 3 ?> more</em>
                                    <?php endif; ?>
                                </small>
                            </div>
                            <form method="post" action="<?= route_url('/admin/categories/delete') ?>"
                                  onsubmit="return confirm('Delete this category?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($category['id']) ?>">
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
