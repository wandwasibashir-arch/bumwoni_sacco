<?php

declare(strict_types=1);

use App\Helpers\Csrf;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Initial Setup | Bumwoni SACCO</title>

    <style>
        :root {
            --navy: #17324D;
            --blue: #245B8F;
            --teal: #168C8C;
            --light: #F4F6F9;
            --text: #263445;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: var(--light);
            font-family: Arial, sans-serif;
            color: var(--text);
        }

        .container {
            width: 100%;
            max-width: 520px;
            background: white;
            padding: 35px;
            border-radius: 14px;
            box-shadow: 0 10px 35px rgba(23,50,77,.08);
        }

        .brand {
            text-align: center;
            margin-bottom: 25px;
        }

        .brand img {
            width: 85px;
            height: 85px;
            object-fit: contain;
        }

        h1 {
            font-size: 22px;
            color: var(--navy);
            margin-bottom: 8px;
        }

        p {
            color: #718096;
            font-size: 14px;
            line-height: 1.6;
        }

        label {
            display: block;
            margin: 17px 0 7px;
            font-size: 13px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #dce3eb;
            border-radius: 7px;
            font-size: 14px;
        }

        input:focus {
            outline: 2px solid rgba(22,140,140,.2);
            border-color: var(--teal);
        }

        button {
            width: 100%;
            margin-top: 24px;
            padding: 14px;
            border: none;
            border-radius: 7px;
            background: var(--navy);
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover { background: var(--blue); }

        .error {
            padding: 12px;
            background: #fff0f0;
            color: #a52828;
            border-radius: 7px;
            font-size: 13px;
        }

        .notice {
            padding: 12px;
            background: #eaf5f5;
            border-left: 4px solid var(--teal);
            font-size: 13px;
            line-height: 1.6;
        }

        @media(max-width:480px) {
            .container { padding: 24px 20px; }
        }
    </style>
</head>

<body>
<div class="container">

    <div class="brand">
        <img src="/assets/images/logo.png" alt="Bumwoni SACCO">
        <h1>Bumwoni SACCO</h1>
        <p>Initial System Administrator Setup</p>
    </div>

    <div class="notice">
        Create the first administrator account. This account will
        have access to system administration and configuration.
    </div>

    <?php if (!empty($error)): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="/setup">
        <?= Csrf::field() ?>

        <label for="full_name">Full name *</label>
        <input type="text" id="full_name" name="full_name" required>

        <label for="username">Username *</label>
        <input type="text" id="username" name="username"
               autocomplete="username" required>

        <label for="email">Email address</label>
        <input type="email" id="email" name="email">

        <label for="phone">Phone number</label>
        <input type="text" id="phone" name="phone">

        <label for="password">Password *</label>
        <input type="password" id="password" name="password"
               minlength="12" autocomplete="new-password" required>

        <label for="password_confirmation">Confirm password *</label>
        <input type="password" id="password_confirmation"
               name="password_confirmation"
               minlength="12" autocomplete="new-password" required>

        <button type="submit">Create Administrator Account</button>
    </form>

</div>
</body>
</html>
