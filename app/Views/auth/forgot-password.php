<?php

declare(strict_types=1);

use App\Helpers\Csrf;

function forgotPasswordEscape(mixed $value): string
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
    <title>Forgot Password | Bumwoni SACCO</title>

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

        .brand-logo {
            display: block;
            width: 100px;
            height: 100px;
            object-fit: contain;
            margin: 0 auto 15px;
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
            line-height: 1.6;
            font-size: 14px;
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
            margin-top: 20px;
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

        .footer {
            margin-top: 25px;
            padding-top: 18px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            color: #777777;
            font-size: 12px;
            line-height: 1.6;
        }

        .footer strong {
            color: #0054A6;
        }
    </style>
</head>

<body>

<div class="auth-card">

    <div class="brand">
        <img
            src="/assets/images/logo.png"
            alt="Bumwoni SACCO Logo"
            class="brand-logo"
        >

        <h2>BUMWONI SACCO</h2>
        <p>Co-operative Saving and Credit Society Ltd.</p>
    </div>

    <h3>Forgot your password?</h3>

    <p class="description">
        Enter the email address associated with your system account.
        If an active account matches, we will send you a password
        reset link.
    </p>

    <?php if (!empty($error)): ?>
        <div class="message error">
            <?= forgotPasswordEscape($error) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="message success">
            <?= forgotPasswordEscape($success) ?>
        </div>
    <?php endif; ?>

    <form action="/forgot-password" method="POST">
        <?= Csrf::field() ?>

        <label for="email">Email Address</label>

        <input
            type="email"
            id="email"
            name="email"
            placeholder="Enter your registered email"
            maxlength="190"
            autocomplete="email"
            required
        >

        <button type="submit">
            Send Password Reset Link
        </button>
    </form>

    <a href="/login" class="back-link">
        Back to Login
    </a>

    <div class="footer">
        <strong>BUMWONI CO-OPERATIVE SAVING AND CREDIT SOCIETY LTD.</strong>
        <br>
        P.O. BOX 335, Mbale, Uganda
        <br>
        &copy; <?= date('Y') ?> Bumwoni SACCO. All rights reserved.
        <br>
        
    </div>

</div>

</body>
</html>
