<?php

declare(strict_types=1);

use App\Helpers\Csrf;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Change Password | Bumwoni SACCO</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #F4F6F9;
            font-family: Arial, sans-serif;
            color: #263445;
        }

        .card {
            width: 100%;
            max-width: 440px;
            padding: 32px;
            background: #fff;
            border-radius: 13px;
            box-shadow: 0 10px 35px rgba(23,50,77,.08);
        }

        h1 { color: #17324D; font-size: 22px; }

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
        }

        button {
            width: 100%;
            margin-top: 22px;
            padding: 13px;
            border: 0;
            border-radius: 7px;
            color: white;
            background: #17324D;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
        }

        button:hover {
            background: #245B8F;
        }

        .error {
            padding: 12px;
            color: #a52828;
            background: #fff0f0;
            border-radius: 7px;
        }

        p { color: #718096; font-size: 13px; }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 22px;
        }

        .form-actions button {
            margin-top: 0;
        }

        .cancel-button {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 50%;
            padding: 13px;
            border: 1px solid #dce3eb;
            border-radius: 7px;
            background: #fff;
            color: #263445;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .cancel-button:hover {
            background: #F4F6F9;
        }

        .login-button {
            width: 50%;
        }

        @media (max-width: 380px) {
            .card {
                padding: 24px 18px;
            }

            .form-actions {
                flex-direction: column;
            }

            .cancel-button,
            .login-button {
                width: 100%;
            }
        }
    </style>
</head>
<body>
<div class="card">
    <h1>Change your password</h1>
    <p>Please choose a new password with at least 12 characters.</p>

    <?php if (!empty($error)): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="/change-password">
        <?= Csrf::field() ?>

        <label for="current_password">Current password</label>
        <input type="password" id="current_password"
               name="current_password" required
               autocomplete="current-password">

        <label for="new_password">New password</label>
        <input type="password" id="new_password"
               name="new_password" minlength="12"
               required autocomplete="new-password">

        <label for="password_confirmation">Confirm new password</label>
        <input type="password" id="password_confirmation"
               name="password_confirmation" minlength="12"
               required autocomplete="new-password">

        <button type="submit">Update Password</button>

        <div class="form-actions">
            <a href="/login" class="cancel-button">
                Cancel
            </a>

            <a href="/login" class="cancel-button login-button">
                Login
            </a>
        </div>
    </form>
</div>
</body>
</html>
