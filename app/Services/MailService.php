<?php

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;

class MailService
{
    public function notifyAdminSignup(array $user): void
    {
        $subject = 'New Trade signup: ' . ($user['name'] ?? 'User');
        $body = $this->signupTemplate($user);
        $this->send(config('app.admin_email'), $subject, $body);
    }

    public function sendEmailVerification(array $user, string $token): void
    {
        $subject = 'Verify your Trade account';
        $body = $this->verificationTemplate($user, $token);
        $this->send((string) ($user['email'] ?? ''), $subject, $body);
    }

    public function sendPasswordReset(array $user, string $token): void
    {
        $subject = 'Reset your Trade password';
        $body = $this->passwordResetTemplate($user, $token);
        $this->send((string) ($user['email'] ?? ''), $subject, $body);
    }

    public function sendListingReport(array $ad, array $report, array $reporter): void
    {
        $subject = 'Listing report: #' . ($ad['id'] ?? '') . ' - ' . ($ad['title'] ?? 'Ad');
        $body = '<h2>Listing Report Submitted</h2>'
            . '<p><strong>Listing ID:</strong> ' . e((string) ($ad['id'] ?? '')) . '</p>'
            . '<p><strong>Listing title:</strong> ' . e($ad['title'] ?? '') . '</p>'
            . '<p><strong>Report reason:</strong> ' . e($report['reason'] ?? '') . '</p>'
            . '<p><strong>Reporter user ID:</strong> ' . e((string) ($reporter['id'] ?? '')) . '</p>'
            . '<p><strong>Timestamp:</strong> ' . e($report['created_at'] ?? date('Y-m-d H:i:s')) . '</p>';

        if (!empty($report['message'])) {
            $body .= '<p><strong>Details:</strong> ' . nl2br(e($report['message'])) . '</p>';
        }

        $this->send(config('app.admin_email'), $subject, $body);
    }

    public function send(string $to, string $subject, string $html): void
    {
        $mailConfig = config('mail');

        try {
            if (($mailConfig['driver'] ?? 'log') === 'smtp' && class_exists(PHPMailer::class)) {
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = $mailConfig['host'];
                $mail->SMTPAuth = true;
                $mail->Username = $mailConfig['username'];
                $mail->Password = $mailConfig['password'];
                $mail->SMTPSecure = $mailConfig['encryption'];
                $mail->Port = (int) $mailConfig['port'];
                $fromAddress = (string) ($mailConfig['from'] ?? $mailConfig['mail_from'] ?? $mailConfig['username'] ?? config('app.mail_from', 'noreply@example.com'));
                $fromName = (string) ($mailConfig['from_name'] ?? $mailConfig['mail_from_name'] ?? config('app.mail_from_name', config('app.name', 'Trade')));
                $mail->setFrom($fromAddress, $fromName);
                $mail->addAddress($to);
                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body = $html;
                $mail->send();
                return;
            }
        } catch (\Throwable $exception) {
            $this->logMail($to, $subject . ' (SMTP failed: ' . $exception->getMessage() . ')', $html);
            return;
        }

        $this->logMail($to, $subject, $html);
    }

    private function signupTemplate(array $user): string
    {
        return '<h2>New user signup</h2>'
            . '<p><strong>Name:</strong> ' . e($user['name'] ?? '') . '</p>'
            . '<p><strong>Email:</strong> ' . e($user['email'] ?? '') . '</p>'
            . '<p><strong>Mobile:</strong> ' . e($user['mobile'] ?? '') . '</p>'
            . '<p><strong>City:</strong> ' . e($user['city'] ?? '') . '</p>';
    }

    private function verificationTemplate(array $user, string $token): string
    {
        $link = $this->verificationUrl($token);

        return '<h2>Verify your Trade Account</h2>'
            . '<p>Hi ' . e($user['name'] ?? 'User') . ',</p>'
            . '<p>Please click the link below to activate your account. This link will remain valid for 24 hours.</p>'
            . '<p><a href="' . e($link) . '" style="display:inline-block;padding:10px 16px;background:#111827;color:#ffffff;text-decoration:none;border-radius:6px;">Verify Email</a></p>'
            . '<p>If the button does not work, please copy and paste this link into your browser:</p>'
            . '<p>' . e($link) . '</p>';
    }

    private function passwordResetTemplate(array $user, string $token): string
    {
        $link = $this->passwordResetUrl($token);

        return '<h2>Reset your Trade password</h2>'
            . '<p>Hi ' . e($user['name'] ?? 'User') . ',</p>'
            . '<p>We received a request to reset your password. This link will remain valid for 30 minutes and can be used once.</p>'
            . '<p><a href="' . e($link) . '" style="display:inline-block;padding:10px 16px;background:#111827;color:#ffffff;text-decoration:none;border-radius:6px;">Reset Password</a></p>'
            . '<p>If you did not request a password reset, you can safely ignore this email.</p>'
            . '<p>If the button does not work, please copy and paste this link into your browser:</p>'
            . '<p>' . e($link) . '</p>';
    }

    private function passwordResetUrl(string $token): string
    {
        return $this->absoluteUrl('/reset-password/' . rawurlencode($token));
    }
    private function verificationUrl(string $token): string
    {
        return $this->absoluteUrl('/verify-email?token=' . urlencode($token));
    }

    private function absoluteUrl(string $path): string
    {
        return absolute_url($path);
    }

    private function logMail(string $to, string $subject, string $html): void
    {
        $dir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $path = $dir . '/mail.log';
        $entry = '[' . date('Y-m-d H:i:s') . "] To: {$to} | Subject: {$subject}\n" . strip_tags($html) . "\n\n";
        file_put_contents($path, $entry, FILE_APPEND);
    }
}
