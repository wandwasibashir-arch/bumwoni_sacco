<?php

declare(strict_types=1);

use App\Helpers\Csrf;

function resetPasswordEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password | Bumwoni SACCO</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #111111;
        }

        .auth-card {
            width: 100%;
            max-width: 440px;
            padding: 32px;
            background: #ffffff;
            border-radius: 10px;
            box-shadow: 0 5px 25px rgba(0, 0, 0, .08);
        }

        .brand {
            text-align: center;
            margin-bottom: 25px;
        }

        .brand h2 {
            margin: 0 0 8px;
            color: #0054A6;
        }

        .brand p {
            margin: 0;
            color: #666666;
            font-size: 14px;
        }

        h3 {
            margin-bottom: 10px;
        }

        .description {
            color: #666666;
            font-size: 14px;
            line-height: 1.6;
        }

        label {
            display: block;
            margin: 20px 0 8px;
            font-weight: 600;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #d5dbe3;
            border-radius: 6px;
            font-size: 15px;
        }

        input:focus {
            outline: none;
            border-color: #0054A6;
            box-shadow: 0 0 0 2px rgba(0, 84, 166, .1);
        }

        button {
            width: 100%;
            margin-top: 22px;
            padding: 13px;
            border: none;
            border-radius: 6px;
            background: #0054A6;
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }

        button:hover {
            background: #003f80;
        }

        .message {
            padding: 12px;
            margin: 15px 0;
            border-radius: 6px;
            font-size: 14px;
            line-height: 1.5;
        }

        .error {
            color: #842029;
            background: #f8d7da;
        }

        .success {
            color: #0f5132;
            background: #d1e7dd;
        }

        .back-link {
            display: block;
            margin-top: 20px;
            text-align: center;
            color: #0054A6;
            text-decoration: none;
            font-size: 14px;
        }

        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

<div class="auth-card">

    <div class="brand">
        <h2>BUMWONI SACCO</h2>
        <p>Co-operative Saving and Credit Society Ltd.</p>
    </div>

    <?php if (empty($tokenValid)): ?>

        <h3>Invalid or expired link</h3>

        <div class="message error">
            This password reset link is invalid, expired or has already
            been used. Please request another password reset link.
        </div>

        <a href="/forgot-password" class="back-link">
            Request Another Reset Link
        </a>

    <?php else: ?>

        <h3>Set a New Password</h3>

        <p class="description">
            Choose a new password containing at least 12 characters.
        </p>

        <?php if (!empty($error)): ?>
            <div class="message error">
                <?= resetPasswordEscape($error) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="message success">
                <?= resetPasswordEscape($success) ?>
            </div>
        <?php endif; ?>

        <form action="/reset-password" method="POST">
            <?= Csrf::field() ?>

            <input
                type="hidden"
                name="token"
                value="<?= resetPasswordEscape($token) ?>"
            >

            <label for="new_password">New Password</label>

            <input
                type="password"
                id="new_password"
                name="new_password"
                minlength="12"
                autocomplete="new-password"
                required
            >

            <label for="password_confirmation">
                Confirm New Password
            </label>

            <input
                type="password"
                id="password_confirmation"
                name="password_confirmation"
                minlength="12"
                autocomplete="new-password"
                required
            >

            <button type="submit">
                Reset Password
            </button>
        </form>

    <?php endif; ?>

    <a href="/login" class="back-link">
        Back to Login
    </a>

</div>

</body>
</html>
