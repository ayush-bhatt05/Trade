<section class="auth-section" style="padding:40px 16px;">
    <div class="auth-card wide">
        <div style="text-align:center;margin-bottom:28px;">
            <div style="display:inline-grid;place-items:center;width:56px;height:56px;border-radius:16px;background:var(--brand-light);margin-bottom:16px;">
                <i class="fa fa-user-plus" style="font-size:1.3rem;color:var(--brand);"></i>
            </div>
            <p class="eyebrow">Join Trade</p>
            <h1 style="margin-bottom:4px;">Create Account</h1>
            <p style="color:var(--muted);font-size:.9rem;margin:0;">Free forever. Start buying and selling today.</p>
        </div>

        <form method="post" action="<?= route_url('/signup') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label"><i class="fa fa-user" style="margin-right:6px;color:var(--muted);"></i>Full Name</label>
                    <input name="name" value="<?= e(old('name')) ?>"
                           class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                           placeholder="John Doe" required>
                    <div class="invalid-feedback"><?= e($errors['name'] ?? 'Name is required.') ?></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label"><i class="fa fa-envelope-o" style="margin-right:6px;color:var(--muted);"></i>Email Address</label>
                    <input type="email" name="email" value="<?= e(old('email')) ?>"
                           class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                           placeholder="you@example.com" required>
                    <div class="invalid-feedback"><?= e($errors['email'] ?? 'Valid email is required.') ?></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label"><i class="fa fa-lock" style="margin-right:6px;color:var(--muted);"></i>Password</label>
                    <div style="position:relative;">
                        <input type="password" name="password" id="regPassword"
                               class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                               placeholder="Min 8 characters" minlength="8" required>
                        <button type="button" onclick="togglePass('regPassword',this)"
                                style="position:absolute;right:12px;top:50%;transform:translateY(-50%);border:none;background:none;color:var(--muted);cursor:pointer;padding:0;">
                            <i class="fa fa-eye"></i>
                        </button>
                    </div>
                    <div class="invalid-feedback"><?= e($errors['password'] ?? 'Password must be at least 8 characters.') ?></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label"><i class="fa fa-lock" style="margin-right:6px;color:var(--muted);"></i>Confirm Password</label>
                    <input type="password" name="confirm_password"
                           class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                           placeholder="Repeat your password" required>
                    <div class="invalid-feedback"><?= e($errors['confirm_password'] ?? 'Passwords must match.') ?></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label"><i class="fa fa-phone" style="margin-right:6px;color:var(--muted);"></i>Mobile Number</label>
                    <input name="mobile" value="<?= e(old('mobile')) ?>"
                           class="form-control <?= isset($errors['mobile']) ? 'is-invalid' : '' ?>"
                           placeholder="10-digit mobile number" required>
                    <div class="invalid-feedback"><?= e($errors['mobile'] ?? 'Enter a valid 10-digit number.') ?></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label"><i class="fa fa-map-marker" style="margin-right:6px;color:var(--muted);"></i>City</label>
                    <input name="city" value="<?= e(old('city')) ?>"
                           class="form-control <?= isset($errors['city']) ? 'is-invalid' : '' ?>"
                           placeholder="Your city" required>
                    <div class="invalid-feedback"><?= e($errors['city'] ?? 'City is required.') ?></div>
                </div>
            </div>

            <div class="form-check mt-4">
                <input class="form-check-input" type="checkbox" id="terms" required>
                <label class="form-check-label" for="terms" style="font-size:.875rem;color:var(--ink-soft);">
                    I agree to the <a href="#" style="color:var(--brand);font-weight:600;">Terms of Service</a> and <a href="#" style="color:var(--brand);font-weight:600;">Privacy Policy</a>
                </label>
                <div class="invalid-feedback">You must accept the terms to continue.</div>
            </div>

            <button class="btn btn-brand w-100 mt-4" type="submit" style="height:48px;font-size:.975rem;">
                <i class="fa fa-user-plus"></i> Create Free Account
            </button>
        </form>

        <div style="text-align:center;margin-top:20px;padding-top:20px;border-top:1px solid var(--line);">
            <p style="color:var(--muted);font-size:.875rem;margin:0;">
                Already have an account?
                <a href="<?= route_url('/login') ?>" style="color:var(--brand);font-weight:600;">Sign in</a>
            </p>
        </div>
    </div>
</section>

<script>
function togglePass(id, btn) {
    var input = document.getElementById(id);
    var icon = btn.querySelector('i');
    if (input.type === 'password') { input.type = 'text'; icon.className = 'fa fa-eye-slash'; }
    else { input.type = 'password'; icon.className = 'fa fa-eye'; }
}
</script>
