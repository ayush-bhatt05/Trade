<footer class="site-footer">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-4">
                <div class="footer-brand">
                    <span class="footer-brand-icon"><i class="fa fa-exchange"></i></span>
                    <?= e(config('app.name')) ?>
                </div>
                <p class="footer-tagline">India's trusted classifieds marketplace. Buy, sell, and discover great deals near you.</p>
            </div>
            <div class="col-6 col-lg-2">
                <p class="footer-heading">Browse</p>
                <div class="footer-links">
                    <a href="<?= route_url('/') ?>">Home</a>
                    <a href="http://trades.com/blog/" target="_blank">Blog</a>
                    <a href="<?= category_url('Electronics') ?>">Electronics</a>
                    <a href="<?= category_url('Vehicles') ?>">Vehicles</a>
                    <a href="<?= category_url('Property') ?>">Property</a>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <p class="footer-heading">Account</p>
                <div class="footer-links">
                    <a href="<?= route_url('/login') ?>">Sign In</a>
                    <a href="<?= route_url('/signup') ?>">Register</a>
                    <a href="<?= route_url('/post-ad') ?>">Post Ad</a>
                    <a href="<?= route_url('/profile') ?>">My Profile</a>
                </div>
            </div>
            <div class="col-lg-4">
                <p class="footer-heading">Stay Safe</p>
                <p style="font-size:.85rem;color:rgba(255,255,255,.5);line-height:1.7;">
                    Always meet in public places. Never share personal financial information. Verify items before payment.
                </p>
                <div style="display:flex;gap:10px;margin-top:16px;">
                    <span style="padding:8px 16px;border:1px solid rgba(255,255,255,.1);border-radius:6px;font-size:.78rem;color:rgba(255,255,255,.4);">
                        <i class="fa fa-shield"></i> Safe & Secure
                    </span>
                    <span style="padding:8px 16px;border:1px solid rgba(255,255,255,.1);border-radius:6px;font-size:.78rem;color:rgba(255,255,255,.4);">
                        <i class="fa fa-check-circle"></i> Verified Sellers
                    </span>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= e(config('app.name')) ?>. All rights reserved.</span>
            <div style="display:flex;gap:16px;">
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Service</a>
                <a href="#">Help</a>
            </div>
        </div>
    </div>
</footer>
