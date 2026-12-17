
<div class="user-create-page">

    <style>
        .user-create-page {
            --uc-blue: #0054A6;
            --uc-magenta: #E6007E;
            --uc-green: #009639;
            --uc-dark: #172033;
            --uc-muted: #64748b;
            --uc-border: #e5eaf1;
        }

        .user-create-page .uc-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }

        .user-create-page .uc-header h2 {
            margin: 0 0 6px;
            font-size: 24px;
            font-weight: 750;
            color: var(--uc-dark);
        }

        .user-create-page .uc-header p {
            margin: 0;
            color: var(--uc-muted);
            font-size: 13px;
        }

        .user-create-page .uc-back {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 39px;
            padding: 9px 15px;
            background: #fff;
            border: 1px solid var(--uc-border);
            border-radius: 7px;
            color: var(--uc-dark);
            font-size: 12px;
            font-weight: 650;
            text-decoration: none;
        }

        .user-create-page .uc-back:hover {
            background: #f8fafc;
        }

        .user-create-page .uc-alert {
            padding: 13px 16px;
            margin-bottom: 18px;
            border-radius: 8px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            font-size: 13px;
        }
    </style>

    <div class="uc-header">
        <div>
            <h2>Create System User</h2>
            <p>
                Create a login account and configure the staff member's
                SACCO system access.
            </p>
        </div>

        <a href="/users" class="uc-back">
            ← Back to Users
        </a>
    </div>

    <?php if ($message = \App\Helpers\Session::getFlash('error')): ?>
        <div class="uc-alert">
            ⚠ <?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php require BASE_PATH . '/app/Views/users/partials/form.php'; ?>

</div>
