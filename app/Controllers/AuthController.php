<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\User;
use App\Services\MailService;

class AuthController extends Controller
{
    private const LOGIN_CAPTCHA_SESSION_KEY = '_login_captcha_code_hash';

    public function login(): void
    {
        $this->view('auth/login', [
            'title' => 'Login',
            'redirect' => $this->safeRedirectPath((string) ($_GET['redirect'] ?? '')),
            'captchaImage' => $this->refreshLoginCaptcha(),
        ]);
    }

    public function authenticate(): void
    {
        $this->verifyCsrf();
        $_SESSION['_old'] = $_POST;
        $errors = Validator::validate($_POST, [
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $captchaAnswer = trim((string) ($_POST['captcha'] ?? ''));
        if ($captchaAnswer === '') {
            $errors['captcha'] = 'Security code is required.';
        } elseif (!$this->isLoginCaptchaValid($captchaAnswer)) {
            $errors['captcha'] = 'Incorrect security code.';
        }

        if (!$errors) {
            $users = new User();
            $user = $users->findByEmail($_POST['email'] ?? '');
            $passwordIsValid = $user && password_verify($_POST['password'] ?? '', $user['password'] ?? '');

            if ($passwordIsValid) {
                if ($user['status'] === 'blocked') {
                    $errors['email'] = 'This account is blocked. Contact support.';
                } elseif ($user['status'] === 'pending') {
                    if (!empty($user['email_verified_at'])) {
                        $users->update((int) $user['id'], ['status' => 'active']);
                        if (Auth::attempt($_POST['email'], $_POST['password'])) {
                            $this->clearLoginCaptcha();
                            flash('success', 'Login successful.');
                            $this->redirectAfterLogin();
                            return;
                        }
                    }
                    $errors['email'] = 'Please verify your email first. Verification link was sent to your email.';
                } elseif (Auth::attempt($_POST['email'], $_POST['password'])) {
                    $this->clearLoginCaptcha();
                    flash('success', 'Login successful.');
                    $this->redirectAfterLogin();
                    return;
                }
            }
        }

        if (!(count($errors) === 1 && isset($errors['captcha']))) {
            $errors['email'] = $errors['email'] ?? 'Incorrect Email or Password.';
        }

        $this->view('auth/login', [
            'title' => 'Login',
            'errors' => $errors,
            'redirect' => $this->safeRedirectPath((string) ($_POST['redirect'] ?? '')),
            'captchaImage' => $this->refreshLoginCaptcha(),
        ]);
    }

    public function signup(): void
    {
        $this->view('auth/signup', ['title' => 'Signup']);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $_SESSION['_old'] = $_POST;
        $errors = Validator::validate($_POST, [
            'name' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8'],
            'confirm_password' => ['required'],
            'mobile' => ['required'],
            'city' => ['required'],
        ]);

        if (($_POST['password'] ?? '') !== ($_POST['confirm_password'] ?? '')) {
            $errors['confirm_password'] = 'Password does not matched.';
        }

        $users = new User();
        if ($users->findByEmail($_POST['email'] ?? '')) {
            $errors['email'] = 'This email is already taken.';
        }

        if ($errors) {
            $this->view('auth/signup', ['title' => 'Signup', 'errors' => $errors]);
            return;
        }

        $verificationToken = bin2hex(random_bytes(32));
        $user = $users->create([
            'name' => trim($_POST['name']),
            'email' => trim($_POST['email']),
            'password' => password_hash($_POST['password'], PASSWORD_DEFAULT),
            'mobile' => trim($_POST['mobile']),
            'city' => trim($_POST['city']),
            'role' => 'user',
            'status' => 'pending',
            'email_verification_token' => $verificationToken,
            'email_verification_expires_at' => date('Y-m-d H:i:s', time() + 86400),
        ]);

        (new MailService())->sendEmailVerification($user, $verificationToken);
        unset($_SESSION['_old']);
        flash('success', 'Signup Successfully. Verification link was sent to your email. Verify your email and login.');
        $this->redirect('/login');
    }

    public function verifyEmail(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        if ($token === '') {
            flash('error', 'Verification token missing.');
            $this->redirect('/login');
        }

        $users = new User();
        $user = $users->findByVerificationToken($token);

        if (!$user) {
            flash('error', 'Verification link is invalid or has already been used. Please log in.');
            $this->redirect('/login');
        }

        $expiresAt = strtotime((string) ($user['email_verification_expires_at'] ?? ''));
        if ($expiresAt && $expiresAt < time()) {
            flash('error', 'Verification link expired. Please sign up again or contact support.');
            $this->redirect('/login');
        }

        $users->markEmailVerified((int) $user['id']);

        flash('success', 'Email verified successfully! You can now log in.');
        $this->redirect('/login');
    }

    public function forgotPassword(): void
    {
        $this->view('auth/forgot-password', ['title' => 'Forgot Password']);
    }

    public function sendPasswordReset(): void
    {
        $this->verifyCsrf();
        $_SESSION['_old'] = $_POST;

        $errors = Validator::validate($_POST, [
            'email' => ['required', 'email'],
        ]);

        if ($errors) {
            $this->view('auth/forgot-password', ['title' => 'Forgot Password', 'errors' => $errors]);
            return;
        }

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $users = new User();
        $user = $users->findByEmail($email);

        if ($user && ($user['status'] ?? '') !== 'blocked') {
            $token = bin2hex(random_bytes(32));
            $users->storePasswordResetToken(
                (int) $user['id'],
                hash('sha256', $token),
                date('Y-m-d H:i:s', time() + 1800)
            );

            (new MailService())->sendPasswordReset($user, $token);
        }

        unset($_SESSION['_old']);
        flash('success', 'If an account exists for that email, a password reset link has been sent. The link expires in 30 minutes.');
        $this->redirect('/forgot-password');
    }

    public function resetPassword(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));

        if ($token === '') {
            flash('error', 'Password reset token missing. Please request a new link.');
            $this->redirect('/forgot-password');
        }

        $this->view('auth/reset-password', [
            'title' => 'Reset Password',
            'token' => $token,
        ]);
    }

    public function updatePassword(): void
    {
        $this->verifyCsrf();

        $token = trim((string) ($_POST['token'] ?? ''));
        $errors = Validator::validate($_POST, [
            'token' => ['required'],
            'password' => ['required', 'min:8'],
            'confirm_password' => ['required'],
        ]);

        if (($_POST['password'] ?? '') !== ($_POST['confirm_password'] ?? '')) {
            $errors['confirm_password'] = 'Password does not matched.';
        }

        $users = new User();
        $user = $errors ? null : $users->findByPasswordResetToken(hash('sha256', $token));

        if (!$errors && !$user) {
            $errors['token'] = 'This reset link is invalid or has expired. Please request a new one.';
        }

        if ($errors) {
            $this->view('auth/reset-password', [
                'title' => 'Reset Password',
                'token' => $token,
                'errors' => $errors,
            ]);
            return;
        }

        $users->updatePassword((int) $user['id'], password_hash((string) $_POST['password'], PASSWORD_DEFAULT));

        flash('success', 'Password reset successful. You can now log in with your new password.');
        $this->redirect('/login');
    }

    public function logout(): void
    {
        $this->verifyCsrf();
        Auth::logout();
        flash('success', 'Logout successful.');
        $this->redirect('/');
    }

    private function redirectAfterLogin(): void
    {
        if (Auth::isAdmin()) {
            $this->redirect('/admin');
        }

        $redirect = $this->safeRedirectPath((string) ($_POST['redirect'] ?? ''));
        if ($redirect !== '') {
            header('Location: ' . route_url($redirect));
            exit;
        }

        $this->redirect('/');
    }

    private function safeRedirectPath(string $redirect): string
    {
        $redirect = trim($redirect);

        if ($redirect === '' || str_starts_with($redirect, 'http://') || str_starts_with($redirect, 'https://') || str_starts_with($redirect, '//')) {
            return '';
        }

        return $redirect;
    }

    private function refreshLoginCaptcha(): string
    {
        $code = $this->generateLoginCaptchaCode();
        $_SESSION[self::LOGIN_CAPTCHA_SESSION_KEY] = hash('sha256', $code);

        return $this->renderLoginCaptchaImage($code);
    }

    private function isLoginCaptchaValid(string $answer): bool
    {
        $expected = $_SESSION[self::LOGIN_CAPTCHA_SESSION_KEY] ?? null;
        $answer = strtoupper(preg_replace('/\s+/', '', $answer) ?? '');

        return is_string($expected) && $answer !== '' && hash_equals($expected, hash('sha256', $answer));
    }

    private function clearLoginCaptcha(): void
    {
        unset($_SESSION[self::LOGIN_CAPTCHA_SESSION_KEY]);
    }

    private function generateLoginCaptchaCode(): string
    {
        $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';

        for ($i = 0; $i < 5; $i++) {
            $code .= $characters[random_int(0, strlen($characters) - 1)];
        }

        return $code;
    }

    private function renderLoginCaptchaImage(string $code): string
    {
        $width = 180;
        $height = 58;
        $seed = random_int(1, 9999);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '">';
        $svg .= '<defs><linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff7f2"/><stop offset="1" stop-color="#ffe2d4"/></linearGradient><filter id="warp"><feTurbulence type="fractalNoise" baseFrequency=".018" numOctaves="2" seed="' . $seed . '"/><feDisplacementMap in="SourceGraphic" scale="1.8"/></filter></defs>';
        $svg .= '<rect width="100%" height="100%" rx="12" fill="url(#bg)"/>';

        for ($i = 0; $i < 9; $i++) {
            $x1 = random_int(0, $width);
            $y1 = random_int(0, $height);
            $x2 = random_int(0, $width);
            $y2 = random_int(0, $height);
            $opacity = random_int(14, 30) / 100;
            $svg .= '<line x1="' . $x1 . '" y1="' . $y1 . '" x2="' . $x2 . '" y2="' . $y2 . '" stroke="#f05a28" stroke-width="1" opacity="' . $opacity . '"/>';
        }

        for ($i = 0; $i < 45; $i++) {
            $cx = random_int(2, $width - 2);
            $cy = random_int(2, $height - 2);
            $radius = random_int(1, 2);
            $opacity = random_int(16, 38) / 100;
            $svg .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $radius . '" fill="#222222" opacity="' . $opacity . '"/>';
        }

        $colors = ['#1f2937', '#7c2d12', '#9a3412', '#111827', '#334155'];
        $svg .= '<g filter="url(#warp)">';
        for ($i = 0; $i < strlen($code); $i++) {
            $char = htmlspecialchars($code[$i], ENT_QUOTES, 'UTF-8');
            $x = 21 + ($i * 29) + random_int(-2, 2);
            $y = 39 + random_int(-4, 4);
            $rotation = random_int(-14, 14);
            $color = $colors[array_rand($colors)];
            $svg .= '<text x="' . $x . '" y="' . $y . '" transform="rotate(' . $rotation . ' ' . $x . ' ' . $y . ')" font-family="Arial,Verdana,sans-serif" font-size="28" font-weight="700" fill="' . $color . '">' . $char . '</text>';
        }
        $svg .= '</g>';
        $svg .= '<path d="M8 34 C42 18,70 50,105 29 S151 19,172 38" fill="none" stroke="#f05a28" stroke-width="2" opacity=".55"/>';
        $svg .= '</svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
