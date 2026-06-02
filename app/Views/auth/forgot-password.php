<section class="auth-section">
    <div class="auth-card">
        <div style="text-align:center;margin-bottom:28px;">
            <div style="display:inline-grid;place-items:center;width:56px;height:56px;border-radius:16px;background:var(--brand-light);margin-bottom:16px;">
                <i class="fa fa-envelope-o" style="font-size:1.35rem;color:var(--brand);"></i>
            </div>
            <p class="eyebrow">Password help</p>
            <h1 style="margin-bottom:8px;">Forgot Password</h1>
            <p style="color:var(--muted);font-size:.9rem;margin:0;">Enter your email and we will send a reset link.</p>
        </div>

        <form method="post" action="<?= route_url('/forgot-password') ?>" class="needs-validation auth-loading-form" novalidate>
            <?= csrf_field() ?>
            <div class="mb-4">
                <label class="form-label"><i class="fa fa-envelope-o" style="margin-right:6px;color:var(--muted);"></i>Email address</label>
                <input type="email" name="email" value="<?= e(old('email')) ?>"
                       class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                       placeholder="you@example.com" required>
                <div class="invalid-feedback"><?= e($errors['email'] ?? 'Enter a valid email address.') ?></div>
            </div>

            <button class="btn btn-brand w-100" type="submit" data-loading-text="Sending...">
                <i class="fa fa-paper-plane-o"></i> Send Reset Link
            </button>
        </form>

        <div style="text-align:center;margin-top:20px;padding-top:20px;border-top:1px solid var(--line);">
            <p style="color:var(--muted);font-size:.875rem;margin:0;">
                Remembered your password?
                <a href="<?= route_url('/login') ?>" style="color:var(--brand);font-weight:600;">Sign in</a>
            </p>
        </div>
    </div>
</section>

<script>
document.querySelectorAll('.auth-loading-form').forEach(function (form) {
    form.addEventListener('submit', function () {
        if (!form.checkValidity()) { return; }
        var button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        button.innerHTML = '<i class="fa fa-spinner fa-spin"></i> ' + (button.dataset.loadingText || 'Please wait...');
    });
});
</script>