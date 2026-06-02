<section class="auth-section">
    <div class="auth-card">
        <div style="text-align:center;margin-bottom:28px;">
            <div style="display:inline-grid;place-items:center;width:56px;height:56px;border-radius:16px;background:var(--brand);margin-bottom:16px;">
                <i class="fa fa-lock" style="font-size:1.4rem;color:white;"></i>
            </div>
            <p class="eyebrow">Secure reset</p>
            <h1 style="margin-bottom:8px;">Reset Password</h1>
            <p style="color:var(--muted);font-size:.9rem;margin:0;">Choose a new password for your account.</p>
        </div>

        <?php if (!empty($errors['token'])): ?>
            <div class="alert alert-danger">
                <i class="fa fa-exclamation-circle"></i>
                <?= e($errors['token']) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= route_url('/reset-password') ?>" class="needs-validation auth-loading-form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token ?? '') ?>">

            <div class="mb-3">
                <label class="form-label"><i class="fa fa-lock" style="margin-right:6px;color:var(--muted);"></i>New Password</label>
                <div style="position:relative;">
                    <input type="password" name="password" id="resetPassword"
                           class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                           placeholder="Min 8 characters" minlength="8" required>
                    <button type="button" onclick="togglePass('resetPassword',this)"
                            style="position:absolute;right:12px;top:50%;transform:translateY(-50%);border:none;background:none;color:var(--muted);cursor:pointer;padding:0;">
                        <i class="fa fa-eye"></i>
                    </button>
                </div>
                <div class="invalid-feedback"><?= e($errors['password'] ?? 'Password must be at least 8 characters.') ?></div>
            </div>

            <div class="mb-4">
                <label class="form-label"><i class="fa fa-lock" style="margin-right:6px;color:var(--muted);"></i>Confirm Password</label>
                <input type="password" name="confirm_password"
                       class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                       placeholder="Repeat your new password" required>
                <div class="invalid-feedback"><?= e($errors['confirm_password'] ?? 'Passwords must match.') ?></div>
            </div>

            <button class="btn btn-brand w-100" type="submit" data-loading-text="Resetting...">
                <i class="fa fa-check-circle"></i> Reset Password
            </button>
        </form>
    </div>
</section>

<script>
function togglePass(id, btn) {
    var input = document.getElementById(id);
    var icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fa fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fa fa-eye';
    }
}

document.querySelectorAll('.auth-loading-form').forEach(function (form) {
    form.addEventListener('submit', function () {
        if (!form.checkValidity()) { return; }
        var button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        button.innerHTML = '<i class="fa fa-spinner fa-spin"></i> ' + (button.dataset.loadingText || 'Please wait...');
    });
});
</script>