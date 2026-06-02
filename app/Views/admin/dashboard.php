<div class="admin-content">
    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card admin-stat">
            <div class="admin-stat-icon brand"><i class="fa fa-users"></i></div>
            <span><?= count($users) ?></span>
            <p>Total Users</p>
        </div>
        <div class="stat-card admin-stat">
            <div class="admin-stat-icon warning"><i class="fa fa-clock-o"></i></div>
            <span><?= count(array_filter($users, fn($u) => ($u['status'] ?? '') === 'pending')) ?></span>
            <p>Pending Verifications</p>
        </div>
        <div class="stat-card admin-stat">
            <div class="admin-stat-icon teal"><i class="fa fa-tags"></i></div>
            <span><?= count($categories) ?></span>
            <p>Categories</p>
        </div>
        <div class="stat-card admin-stat">
            <div class="admin-stat-icon success"><i class="fa fa-list-alt"></i></div>
            <span><?= count($ads) ?></span>
            <p>Total Ads</p>
        </div>
    </div>

    <div class="admin-grid">
        <!-- Recent Users -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2><i class="fa fa-users" style="color:var(--brand);margin-right:8px;"></i>Recent Users</h2>
                <a class="btn btn-outline-secondary btn-sm" href="<?= route_url('/admin/users') ?>">View All</a>
            </div>
            <div class="list-stack">
                <?php foreach (array_slice(array_reverse($users), 0, 6) as $u): ?>
                    <div class="manage-row">
                        <span class="profile-avatar" style="width:36px;height:36px;font-size:.85rem;flex-shrink:0;">
                            <?= e(strtoupper(substr((string)($u['name'] ?? 'U'), 0, 1))) ?>
                        </span>
                        <div style="flex:1;min-width:0;">
                            <strong><?= e($u['name']) ?></strong>
                            <small><?= e($u['email']) ?></small>
                        </div>
                        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;">
                            <span class="badge <?= $u['role'] === 'admin' ? 'bg-dark' : 'text-bg-light' ?>" style="<?= $u['role'] !== 'admin' ? 'color:var(--muted)!important;' : '' ?>">
                                <?= e($u['role']) ?>
                            </span>
                            <span class="status-pill <?= ($u['status'] ?? 'active') === 'active' ? 'status-active' : 'status-pending' ?>">
                                <?= e($u['status'] ?? 'active') ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Recent Ads -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2><i class="fa fa-list-alt" style="color:var(--teal);margin-right:8px;"></i>Recent Ads</h2>
                <a class="btn btn-outline-secondary btn-sm" href="<?= route_url('/admin/ads') ?>">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Ad</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice(array_reverse($ads), 0, 8) as $ad): ?>
                            <tr>
                                <td>
                                    <a href="<?= ad_url($ad) ?>"
                                       target="_blank" style="font-weight:600;color:var(--ink);text-decoration:none;">
                                        <?= e(mb_strimwidth($ad['title'], 0, 36, '…')) ?>
                                    </a>
                                    <div style="font-size:.75rem;color:var(--muted);"><?= e($ad['location']) ?></div>
                                </td>
                                <td>
                                    <span class="badge" style="background:var(--line-soft)!important;color:var(--muted)!important;">
                                        <?= e($ad['category'] ?? '—') ?>
                                    </span>
                                </td>
                                <td style="font-weight:700;color:var(--brand);">
                                    Rs. <?= e(number_format((float)$ad['price'], 0)) ?>
                                </td>
                                <td>
                                    <span class="status-pill status-<?= e($ad['status'] ?? 'active') ?>">
                                        <?= e($ad['status'] ?? 'active') ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h2><i class="fa fa-bolt" style="color:var(--warning);margin-right:8px;"></i>Quick Actions</h2>
        </div>
        <div class="admin-card-body">
            <div class="d-flex gap-3 flex-wrap">
                <a class="btn btn-brand" href="<?= route_url('/admin/users') ?>">
                    <i class="fa fa-users"></i> Manage Users
                </a>
                <a class="btn btn-sell" href="<?= route_url('/admin/categories') ?>">
                    <i class="fa fa-tags"></i> Manage Categories
                </a>
                <a class="btn btn-outline-secondary" href="<?= route_url('/admin/ads') ?>">
                    <i class="fa fa-list-alt"></i> Manage Ads
                </a>
                <a class="btn btn-outline-secondary" href="<?= route_url('/admin/settings') ?>">
                    <i class="fa fa-cog"></i> Settings
                </a>
            </div>
        </div>
    </div>
</div>
