<?php
$captchaRefreshPath = '/login';
if (!empty($redirect)) {
    $captchaRefreshPath .= '?redirect=' . urlencode($redirect);
}
?>

<section class="auth-section">
    <div class="auth-card">
        <div style="text-align:center;margin-bottom:28px;">
            <div style="display:inline-grid;place-items:center;width:56px;height:56px;border-radius:16px;background:var(--brand);margin-bottom:16px;">
                <i class="fa fa-exchange" style="font-size:1.4rem;color:white;"></i>
            </div>
            <p class="eyebrow">Welcome back</p>
            <h1 style="margin-bottom:0;">Sign In</h1>
        </div>

        <form method="post" action="<?= route_url('/login') ?>" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <?php if (!empty($redirect)): ?>
                <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
            <?php endif; ?>
            <div class="mb-3">
                <label class="form-label"><i class="fa fa-envelope-o" style="margin-right:6px;color:var(--muted);"></i>Email address</label>
                <input type="email" name="email" value="<?= e(old('email')) ?>"
                       class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                       placeholder="you@example.com" required>
                <div class="invalid-feedback"><?= e($errors['email'] ?? 'Email is required.') ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="fa fa-lock" style="margin-right:6px;color:var(--muted);"></i>Password</label>
                <div style="position:relative;">
                    <input type="password" name="password" id="loginPassword"
                           class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                           placeholder="Enter your password" required>
                    <button type="button" onclick="togglePass('loginPassword',this)"
                            style="position:absolute;right:12px;top:50%;transform:translateY(-50%);border:none;background:none;color:var(--muted);cursor:pointer;padding:0;">
                        <i class="fa fa-eye"></i>
                    </button>
                </div>
                <div class="invalid-feedback"><?= e($errors['password'] ?? 'Password is required.') ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="fa fa-shield" style="margin-right:6px;color:var(--muted);"></i>Security code</label>
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:10px;">
                    <img src="<?= e($captchaImage ?? '') ?>" alt="Security code" width="180" height="58"
                         style="max-width:180px;width:100%;height:58px;border:1.5px solid var(--line);border-radius:12px;background:#fff;">
                    <a href="<?= e(route_url($captchaRefreshPath)) ?>" style="color:var(--brand);font-size:.875rem;font-weight:600;text-decoration:none;">Refresh</a>
                </div>
                <input type="text" name="captcha" inputmode="text" autocomplete="off" autocapitalize="characters" maxlength="5"
                       class="form-control <?= isset($errors['captcha']) ? 'is-invalid' : '' ?>"
                       placeholder="Enter the code shown" required>
                <div class="invalid-feedback"><?= e($errors['captcha'] ?? 'Security code is required.') ?></div>
            </div>
            <div style="text-align:right;margin:-4px 0 18px;">
                <a href="<?= route_url('/forgot-password') ?>" style="color:var(--brand);font-size:.875rem;font-weight:600;text-decoration:none;">Forgot Password?</a>
            </div>
            <button class="btn btn-brand w-100" type="submit">
                <i class="fa fa-sign-in"></i> Sign In
            </button>
        </form>

        <div style="text-align:center;margin-top:20px;padding-top:20px;border-top:1px solid var(--line);">
            <p style="color:var(--muted);font-size:.875rem;margin:0;">
                Don't have an account?
                <a href="<?= route_url('/signup') ?>" style="color:var(--brand);font-weight:600;">Create one free</a>
            </p>
        </div>

        <div class="demo-note">
            <i class="fa fa-info-circle"></i>
            Demo admin: <strong>admin@trade.local</strong> / <strong>Admin@12345</strong>
        </div>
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
</script>
