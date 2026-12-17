<?php

declare(strict_types=1);

use App\Helpers\Csrf;

$appName = 'Bumwoni SACCO';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | <?= htmlspecialchars($appName) ?></title>

    <style>
        :root {
            --navy: #17324D;
            --blue: #245B8F;
            --teal: #168C8C;
            --light: #F4F6F9;
            --text: #263445;
            --muted: #718096;
        }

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

            background:
                linear-gradient(
                    rgba(10, 30, 55, 0.55),
                    rgba(10, 30, 55, 0.55)
                ),
                url('/assets/images/backgroundimage.jpeg')
                center center / cover no-repeat fixed;

            font-family: Arial, sans-serif;
            color: var(--text);
        }

        .login-container {
            width: 100%;
            max-width: 430px;
            background: #fff;
            padding: 38px;
            border-radius: 16px;
            box-shadow: 0 12px 40px rgba(23, 50, 77, .2);
        }

        .brand {
            text-align: center;
            margin-bottom: 28px;
        }

        .brand img {
            width: 105px;
            height: 105px;
            object-fit: contain;
            margin-bottom: 12px;
        }

        .brand h1 {
            font-size: 21px;
            color: var(--navy);
            margin: 0 0 8px;
        }

        .brand p {
            color: var(--muted);
            font-size: 13px;
            margin: 0;
        }

        .form-group {
            margin-bottom: 19px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #dce3eb;
            border-radius: 8px;
            font-size: 15px;
            outline: none;
        }

        input:focus {
            border-color: var(--teal);
            box-shadow: 0 0 0 3px rgba(22, 140, 140, .1);
        }

        .terms-group {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.6;
        }

        .terms-group input[type="checkbox"] {
            width: 17px;
            height: 17px;
            min-width: 17px;
            margin: 2px 0 0;
            padding: 0;
            accent-color: var(--teal);
            cursor: pointer;
        }

        .terms-group label {
            margin: 0;
            font-weight: 400;
            cursor: pointer;
        }

        .terms-group a {
            color: var(--blue);
            font-weight: 600;
            text-decoration: none;
        }

        .terms-group a:hover {
            color: var(--teal);
            text-decoration: underline;
        }

        button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            background: var(--navy);
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }

        button:hover {
            background: var(--blue);
        }

        .forgot-password {
            display: block;
            margin-top: 15px;
            text-align: right;
            color: var(--blue);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }

        .forgot-password:hover {
            color: var(--teal);
            text-decoration: underline;
        }

        .error {
            background: #fff0f0;
            color: #a52828;
            border: 1px solid #f4cccc;
            padding: 12px;
            border-radius: 7px;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .footer {
            margin-top: 25px;
            text-align: center;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
        }

        @media (max-width: 480px) {
            body {
                background-attachment: scroll;
            }

            .login-container {
                padding: 27px 22px;
            }
        }
    </style>
</head>

<body>

<div class="login-container">

    <div class="brand">
        <img
            src="/assets/images/logo.png"
            alt="Bumwoni SACCO logo"
        >

        <h1>Bumwoni SACCO</h1>

        <p>
            Co-operative Savings and Credit Society Ltd
        </p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form action="/login" method="POST">

        <?= Csrf::field() ?>

        <div class="form-group">
            <label for="username">Username</label>

            <input
                type="text"
                id="username"
                name="username"
                placeholder="Enter your username"
                autocomplete="username"
                required
                autofocus
            >
        </div>

        <div class="form-group">
            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                autocomplete="current-password"
                required
            >
        </div>

        <div class="terms-group">
            <input
                type="checkbox"
                id="terms_accepted"
                name="terms_accepted"
                value="1"
                required
            >

            <label for="terms_accepted">
                I have read and agree to the
                <a href="/terms" target="_blank" rel="noopener noreferrer">
                    Terms and Conditions of Use
                </a>
                of Bumwoni SACCO.
            </label>
        </div>

        <button type="submit">
            Sign In
        </button>

        <a href="/forgot-password" class="forgot-password">
            Forgot Password?
        </a>

    </form>

    <div class="footer">
        Together for a Prosperous Future<br>
        &copy; <?= date('Y') ?> Bumwoni SACCO
    </div>

</div>

</body>
</html>
