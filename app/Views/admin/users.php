<?php $csrfInput = csrf_field(); ?>

<div class="admin-content">
    <div class="admin-card">
        <!-- Search Bar -->
        <form class="admin-user-search" id="adminUserSearchForm" autocomplete="off">
            <?= $csrfInput ?>
            <div class="admin-user-search-shell">
                <div class="admin-user-search-input">
                    <input class="form-control" id="adminUserSearchQuery" name="query" placeholder="Search by name or email...">
                    <button class="admin-user-search-icon" type="submit" aria-label="Search users">
                        <i class="fa fa-search"></i>
                    </button>
                </div>
            </div>
            <div class="admin-user-search-filter">
                <select class="form-select" id="adminUserStatusFilter" name="status">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="pending">Pending</option>
                    <option value="blocked">Blocked</option>
                </select>
            </div>
        </form>

        <div class="admin-search-status" id="adminUserSearchStatus">
            Showing all <?= count($users) ?> users.
        </div>

        <div class="table-responsive">
            <table class="table align-middle admin-search-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="adminUserSearchResults">
                    <?php foreach ($users as $user): ?>
                        <?php $isFirstAdmin = (int) $user['id'] === 1; ?>
                        <tr class="<?= $isFirstAdmin ? 'table-warning ' : '' ?>admin-user-result-row"
                            data-user-row data-id="<?= e($user['id']) ?>">
                            <td><span style="font-weight:700;color:var(--muted);">#<?= e($user['id']) ?></span></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <span class="profile-avatar" style="width:34px;height:34px;font-size:.8rem;flex-shrink:0;">
                                        <?= e(strtoupper(substr((string)$user['name'], 0, 1))) ?>
                                    </span>
                                    <div>
                                        <strong style="font-size:.9rem;"><?= e($user['name']) ?></strong>
                                        <small class="d-block" style="color:var(--muted);"><?= e($user['email']) ?></small>
                                        <?php if (!empty($user['mobile'])): ?>
                                            <small style="color:var(--muted-light);"><?= e($user['mobile']) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if ($isFirstAdmin): ?>
                                    <span class="badge bg-dark mt-1"><i class="fa fa-lock"></i> Protected</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($isFirstAdmin): ?>
                                    <div class="d-flex gap-2 align-items-center flex-wrap">
                                        <span class="badge bg-dark">admin</span>
                                        <span class="status-pill status-active"><?= e($user['status']) ?></span>
                                        <small style="color:var(--muted);font-style:italic;">Cannot be changed</small>
                                    </div>
                                <?php else: ?>
                                    <form id="user-update-<?= e($user['id']) ?>" class="row g-2" method="post"
                                          action="<?= route_url('/admin/users/update') ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= e($user['id']) ?>">
                                        <input type="hidden" name="role" value="user">
                                        <div class="col-auto">
                                            <select class="form-select form-select-sm" name="status" required>
                                                <?php foreach (['active', 'pending', 'blocked'] as $s): ?>
                                                    <option value="<?= $s ?>" <?= $user['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($isFirstAdmin): ?>
                                    <span style="color:var(--muted-light);font-size:.8rem;">—</span>
                                <?php else: ?>
                                    <div class="d-flex justify-content-end gap-2">
                                        <button class="btn btn-brand btn-sm" type="submit" form="user-update-<?= e($user['id']) ?>">
                                            <i class="fa fa-save"></i> Save
                                        </button>
                                        <form class="d-inline" method="post"
                                              action="<?= route_url('/admin/users/delete') ?>"
                                              onsubmit="return confirm('Delete this user permanently?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= e($user['id']) ?>">
                                            <button class="btn btn-outline-danger btn-sm" type="submit">
                                                <i class="fa fa-trash-o"></i>
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- User Detail Modal -->
<div class="modal fade" id="userDetailModal" tabindex="-1" aria-labelledby="userDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:var(--radius-lg);border:1.5px solid var(--line);">
            <div class="modal-header" style="border-bottom:1px solid var(--line);padding:20px 24px;">
                <div>
                    <p class="eyebrow" style="margin-bottom:2px;">User Record</p>
                    <h5 class="modal-title" id="userDetailModalLabel" style="font-family:'Syne',sans-serif;">User Details</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" style="padding:24px;">
                <div id="userDetailLoading" style="color:var(--muted);padding:20px;text-align:center;">
                    <i class="fa fa-spinner fa-spin" style="font-size:1.5rem;margin-bottom:12px;display:block;"></i>
                    Loading user details...
                </div>
                <div id="userDetailContent" class="user-detail-content" hidden>
                    <div style="margin-bottom:24px;">
                        <h3 style="font-size:1rem;margin-bottom:16px;color:var(--ink-soft);">Database Details</h3>
                        <div class="detail-list" id="userDetailFields"
                             style="display:grid;grid-template-columns:1fr 1fr;gap:10px;"></div>
                    </div>
                    <div>
                        <h3 style="font-size:1rem;margin-bottom:16px;color:var(--ink-soft);">Posted Ads</h3>
                        <div id="userPostedAds"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="border-top:1px solid var(--line);padding:16px 24px;">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var searchForm = document.getElementById('adminUserSearchForm');
    var queryInput = document.getElementById('adminUserSearchQuery');
    var statusFilter = document.getElementById('adminUserStatusFilter');
    var resultsBody = document.getElementById('adminUserSearchResults');
    var statusBox = document.getElementById('adminUserSearchStatus');
    var initialRows = resultsBody.innerHTML;
    var initialCount = resultsBody.querySelectorAll('[data-user-row]').length;
    var detailModalElement = document.getElementById('userDetailModal');
    var detailModal = new bootstrap.Modal(detailModalElement);
    var detailLoading = document.getElementById('userDetailLoading');
    var detailContent = document.getElementById('userDetailContent');
    var detailFields = document.getElementById('userDetailFields');
    var postedAds = document.getElementById('userPostedAds');
    var csrfToken = searchForm.querySelector('[name="_csrf"]').value;

    var searchUrl = '<?= route_url('/admin/users/search') ?>';
    var detailUrl = '<?= route_url('/admin/users/details') ?>';
    var updateUrl = '<?= route_url('/admin/users/update') ?>';
    var deleteUrl = '<?= route_url('/admin/users/delete') ?>';
    var adDetailBaseUrl = '<?= route_url('/admin/ad') ?>';

    searchForm.addEventListener('submit', function(e) { e.preventDefault(); runSearch(); });
    queryInput.addEventListener('input', function() { if (queryInput.value.trim() === '' && statusFilter.value === '') restoreAllUsers(); });
    statusFilter.addEventListener('change', function() { if (queryInput.value.trim() === '' && statusFilter.value === '') { restoreAllUsers(); return; } runSearch(); });

    resultsBody.addEventListener('click', function(e) {
        if (e.target.closest('button, input, select, form, a')) return;
        var row = e.target.closest('[data-user-row]');
        if (row) openUserDetails(row.dataset.id);
    });

    function runSearch() {
        var query = queryInput.value.trim();
        var status = statusFilter.value;
        if (query === '' && status === '') { restoreAllUsers(); return; }
        statusBox.textContent = 'Searching...';
        resultsBody.innerHTML = '<tr><td colspan="4" style="text-align:center;padding:32px;color:var(--muted);"><i class="fa fa-spinner fa-spin"></i> Searching...</td></tr>';
        fetch(searchUrl, { method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, body:formData({_csrf:csrfToken,query:query,status:status}) })
            .then(function(r) { return r.json(); })
            .then(function(payload) {
                if (!payload.success) { renderEmpty(payload.message || 'Search failed.'); statusBox.textContent = payload.message || 'Search failed.'; return; }
                renderUsers(payload.users || [], query, status);
            })
            .catch(function() { renderEmpty('Unable to search right now.'); statusBox.textContent = 'Unable to search right now.'; });
    }

    function restoreAllUsers() { resultsBody.innerHTML = initialRows; statusBox.textContent = 'Showing all ' + initialCount + ' users.'; }

    function renderUsers(users, query, status) {
        if (!users.length) { renderEmpty('No users found.'); statusBox.textContent = 'No users matched your search.'; return; }
        statusBox.textContent = users.length + ' user' + (users.length === 1 ? '' : 's') + ' found.';
        resultsBody.innerHTML = users.map(renderUserRow).join('');
    }

    function renderUserRow(user) {
        var isFirstAdmin = parseInt(user.id, 10) === 1 || user.is_first_admin;
        var initial = escapeHtml((user.name || 'U').charAt(0).toUpperCase());
        var avatarHtml = '<span class="profile-avatar" style="width:34px;height:34px;font-size:.8rem;flex-shrink:0;">' + initial + '</span>';
        var statusHtml = isFirstAdmin
            ? '<div class="d-flex gap-2 align-items-center"><span class="badge bg-dark">admin</span><span class="status-pill status-active">' + escapeHtml(user.status) + '</span><small style="color:var(--muted);font-style:italic;">Cannot be changed</small></div>'
            : '<form id="user-update-' + user.id + '" class="row g-2" method="post" action="' + updateUrl + '"><input type="hidden" name="_csrf" value="' + escapeHtml(csrfToken) + '"><input type="hidden" name="id" value="' + user.id + '"><input type="hidden" name="role" value="user"><div class="col-auto"><select class="form-select form-select-sm" name="status" required>' + statusOption('active',user.status) + statusOption('pending',user.status) + statusOption('blocked',user.status) + '</select></div></form>';
        var actionHtml = isFirstAdmin
            ? '<span style="color:var(--muted-light);font-size:.8rem;">—</span>'
            : '<div class="d-flex justify-content-end gap-2"><button class="btn btn-brand btn-sm" type="submit" form="user-update-' + user.id + '"><i class="fa fa-save"></i> Save</button><form class="d-inline" method="post" action="' + deleteUrl + '" onsubmit="return confirm(\'Delete this user?\')"><input type="hidden" name="_csrf" value="' + escapeHtml(csrfToken) + '"><input type="hidden" name="id" value="' + user.id + '"><button class="btn btn-outline-danger btn-sm" type="submit"><i class="fa fa-trash-o"></i></button></form></div>';
        return '<tr class="' + (isFirstAdmin ? 'table-warning ' : '') + 'admin-user-result-row" data-user-row data-id="' + user.id + '">' +
            '<td><span style="font-weight:700;color:var(--muted);">#' + user.id + '</span></td>' +
            '<td><div style="display:flex;align-items:center;gap:10px;">' + avatarHtml + '<div><strong style="font-size:.9rem;">' + escapeHtml(user.name) + '</strong><small class="d-block" style="color:var(--muted);">' + escapeHtml(user.email) + '</small></div></div>' + (isFirstAdmin ? '<span class="badge bg-dark mt-1"><i class="fa fa-lock"></i> Protected</span>' : '') + '</td>' +
            '<td>' + statusHtml + '</td><td class="text-end">' + actionHtml + '</td></tr>';
    }

    function openUserDetails(userId) {
        detailLoading.hidden = false; detailLoading.textContent = 'Loading user details...'; detailContent.hidden = true;
        detailFields.innerHTML = ''; postedAds.innerHTML = ''; detailModal.show();
        fetch(detailUrl, { method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, body:formData({_csrf:csrfToken,id:userId}) })
            .then(function(r) { return r.json(); })
            .then(function(payload) {
                if (!payload.success) { detailLoading.textContent = payload.message || 'User not found.'; return; }
                renderUserDetails(payload.user || {}, payload.ads || []);
            })
            .catch(function() { detailLoading.textContent = 'Unable to load user details.'; });
    }

    function renderUserDetails(user, ads) {
        detailLoading.hidden = true; detailContent.hidden = false;
        document.getElementById('userDetailModalLabel').textContent = (user.name || 'User') + ' Details';
        detailFields.innerHTML = Object.keys(user).map(function(key) {
            return '<div style="padding:10px 14px;background:var(--soft);border-radius:var(--radius-sm);"><small style="color:var(--muted);font-weight:600;font-size:.7rem;text-transform:uppercase;letter-spacing:.06em;">' + escapeHtml(formatLabel(key)) + '</small><strong style="display:block;margin-top:2px;font-size:.9rem;">' + escapeHtml(formatValue(user[key])) + '</strong></div>';
        }).join('');
        if (!ads.length) { postedAds.innerHTML = '<div style="text-align:center;padding:32px;color:var(--muted);border:2px dashed var(--line);border-radius:var(--radius);">No posted ads.</div>'; return; }
        postedAds.innerHTML = '<div class="table-responsive"><table class="table"><thead><tr><th>ID</th><th>Ad</th><th>Category</th><th>Price</th><th>Status</th></tr></thead><tbody>' +
            ads.map(function(ad) {
                return '<tr><td style="font-weight:700;color:var(--muted);">#' + escapeHtml(ad.id) + '</td><td><strong style="font-size:.875rem;">' + escapeHtml(ad.title || '-') + '</strong><small style="display:block;color:var(--muted);">' + escapeHtml(ad.location || '') + '</small></td><td>' + escapeHtml(ad.category || '-') + '</td><td style="font-weight:700;color:var(--brand);">Rs. ' + escapeHtml(ad.price || '0') + '</td><td><span class="status-pill status-' + escapeHtml(ad.status || '') + '">' + escapeHtml(ad.status || '-') + '</span></td></tr>';
            }).join('') + '</tbody></table></div>';
    }

    function renderEmpty(msg) { resultsBody.innerHTML = '<tr><td colspan="4" style="text-align:center;padding:32px;color:var(--muted);">' + escapeHtml(msg) + '</td></tr>'; }
    function statusOption(value, selected) { return '<option value="' + value + '"' + (selected === value ? ' selected' : '') + '>' + value + '</option>'; }
    function formData(values) { var d = new FormData(); Object.keys(values).forEach(function(k) { d.append(k, values[k]); }); return d; }
    function formatLabel(v) { return v.replace(/_/g,' ').replace(/\b\w/g, function(l) { return l.toUpperCase(); }); }
    function formatValue(v) { if (v === null || v === undefined || v === '') return '-'; if (Array.isArray(v)) return v.length ? v.join(', ') : '-'; return String(v); }
    function escapeHtml(v) { return String(v === null || v === undefined ? '' : v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;'); }
});
</script>
