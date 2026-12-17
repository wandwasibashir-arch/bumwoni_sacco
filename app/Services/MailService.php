<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Env;
use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

final class MailService
{
    /**
     * Send a password recovery email.
     */
    public function sendPasswordResetEmail(
        string $recipientEmail,
        string $recipientName,
        string $resetLink
    ): void {
        if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid recipient email address.');
        }

        if (!filter_var($resetLink, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Invalid password reset link.');
        }

        $host = trim((string) Env::get('MAIL_HOST', ''));
        $username = trim((string) Env::get('MAIL_USERNAME', ''));
        $password = (string) Env::get('MAIL_PASSWORD', '');
        $fromAddress = trim((string) Env::get('MAIL_FROM_ADDRESS', ''));
        $fromName = trim((string) Env::get('MAIL_FROM_NAME', 'Bumwoni SACCO'));

        $port = Env::int('MAIL_PORT', 587);
        $encryption = strtolower(
            trim((string) Env::get('MAIL_ENCRYPTION', 'tls'))
        );

        if (
            $host === '' ||
            $username === '' ||
            $password === '' ||
            $fromAddress === ''
        ) {
            throw new RuntimeException(
                'SMTP configuration is incomplete. Please check your .env file.'
            );
        }

        if (!filter_var($fromAddress, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid SMTP sender email address.');
        }

        if (!in_array($encryption, ['tls', 'ssl'], true)) {
            throw new RuntimeException('Invalid SMTP encryption setting.');
        }

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();

            $mail->Host = $host;
            $mail->SMTPAuth = true;
            $mail->Username = $username;
            $mail->Password = $password;
            $mail->Port = $port;

            if ($encryption === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            }

            $mail->CharSet = 'UTF-8';

            $mail->setFrom($fromAddress, $fromName);
            $mail->addAddress($recipientEmail, $recipientName);

            /*
             * Embed the SACCO logo directly into the email.
             */
            $logoPath = BASE_PATH . '/public/assets/images/logo.png';

            if (!is_file($logoPath)) {
                $logoPath = BASE_PATH . '/assets/images/logo.png';
            }

            $logoHtml = '';

            if (is_file($logoPath)) {
                $mail->addEmbeddedImage(
                    $logoPath,
                    'bumwoni_sacco_logo',
                    'bumwoni-logo.png',
                    'base64',
                    'image/png'
                );

                $logoHtml = '
                    <img
                        src="cid:bumwoni_sacco_logo"
                        alt="Bumwoni SACCO Logo"
                        width="110"
                        style="display:block;width:110px;max-width:100%;height:auto;margin:0 auto 15px;"
                    >
                ';
            } else {
                error_log(
                    'Bumwoni SACCO email logo not found: ' . $logoPath
                );
            }

            $mail->isHTML(true);
            $mail->Subject = 'Password Reset - Bumwoni SACCO';

            $safeName = htmlspecialchars(
                $recipientName !== '' ? $recipientName : 'User',
                ENT_QUOTES,
                'UTF-8'
            );

            $safeLink = htmlspecialchars(
                $resetLink,
                ENT_QUOTES,
                'UTF-8'
            );

            $currentYear = date('Y');

            $mail->Body = '
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1">
                    <title>Password Reset - Bumwoni SACCO</title>
                </head>

                <body style="margin:0;padding:20px;background:#f4f6f9;font-family:Arial,sans-serif;color:#111111;">

                    <div style="max-width:600px;margin:20px auto;background:#ffffff;border-radius:8px;overflow:hidden;">

                        <div style="padding:30px 25px 20px;text-align:center;border-bottom:3px solid #E6007E;">

                            ' . $logoHtml . '

                            <h2 style="margin:0 0 8px;color:#0054A6;font-size:23px;">
                                BUMWONI SACCO
                            </h2>

                            <p style="margin:0;color:#666666;font-size:13px;">
                                Co-operative Saving and Credit Society Ltd.
                            </p>

                        </div>

                        <div style="padding:30px 25px;">

                            <h3 style="color:#0054A6;margin-top:0;">
                                Password Reset Request
                            </h3>

                            <p>Hello ' . $safeName . ',</p>

                            <p style="line-height:1.7;">
                                We received a request to reset your
                                Bumwoni SACCO system password.
                            </p>

                            <p style="line-height:1.7;">
                                Click the button below to choose a new password.
                            </p>

                            <div style="text-align:center;margin:30px 0;">

                                <a href="' . $safeLink . '"
                                   style="background:#0054A6;color:#ffffff;padding:14px 25px;text-decoration:none;border-radius:5px;display:inline-block;font-weight:bold;font-size:14px;">
                                    Reset My Password
                                </a>

                            </div>

                            <p style="font-size:14px;line-height:1.7;">
                                <strong>Important:</strong>
                                This password reset link expires after
                                30 minutes and can only be used once.
                            </p>

                            <p style="font-size:14px;line-height:1.7;">
                                If you did not request a password reset,
                                you can safely ignore this email.
                                Your existing password will remain unchanged.
                            </p>

                        </div>

                        <div style="background:#f4f6f9;padding:22px 25px;text-align:center;border-top:1px solid #e5e7eb;">

                            <p style="margin:0 0 8px;color:#0054A6;font-size:12px;font-weight:bold;">
                                BUMWONI CO-OPERATIVE SAVING AND CREDIT SOCIETY LTD.
                            </p>

                            <p style="margin:0 0 8px;color:#666666;font-size:12px;line-height:1.6;">
                                P.O. BOX 335, Mbale, Uganda
                            </p>

                            <p style="margin:0;color:#777777;font-size:11px;line-height:1.6;">
                                &copy; ' . $currentYear . ' Bumwoni SACCO.
                                All rights reserved.
                            </p>

                            <p style="margin:8px 0 0;color:#999999;font-size:11px;">
                                Secure SACCO Management System
                            </p>

                        </div>

                    </div>

                </body>
                </html>
            ';

            $mail->AltBody =
                "Hello {$recipientName},\n\n" .
                "We received a request to reset your Bumwoni SACCO password.\n\n" .
                "Use this link to reset your password:\n" .
                $resetLink . "\n\n" .
                "This link expires after 30 minutes and can only be used once.\n\n" .
                "If you did not request this, ignore this email.\n\n" .
                "BUMWONI CO-OPERATIVE SAVING AND CREDIT SOCIETY LTD.\n" .
                "P.O. BOX 335, Mbale, Uganda\n" .
                "Copyright " . $currentYear . " Bumwoni SACCO. All rights reserved.";

            $mail->send();

        } catch (MailException $exception) {
            error_log(
                'Password recovery email failed: ' .
                $exception->getMessage()
            );

            throw new RuntimeException(
                'Unable to send the password recovery email. Please try again later.'
            );
        }
    }
}
