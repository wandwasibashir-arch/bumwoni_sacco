<?php

declare(strict_types=1);

$status = strtoupper((string) ($user['status'] ?? 'INACTIVE'));
$userId = (int) ($user['user_id'] ?? 0);

$currentUserId = (int) \App\Helpers\Session::get('user_id');
$isOwnAccount = $currentUserId === $userId;

$fullName = (string) ($user['full_name'] ?? 'Unknown User');
$username = (string) ($user['username'] ?? '');
$email = (string) ($user['email'] ?? '');
$phone = (string) ($user['phone'] ?? '');

$roles = $user['roles'] ?? [];

$mustChangePassword = (int) ($user['must_change_password'] ?? 0) === 1;

$lastLogin = !empty($user['last_login_at'])
    ? date('d M Y, h:i A', strtotime($user['last_login_at']))
    : 'Never logged in';

$createdAt = !empty($user['created_at'])
    ? date('d M Y, h:i A', strtotime($user['created_at']))
    : 'Not available';

$statusClass = match ($status) {
    'ACTIVE' => 'active',
    'LOCKED' => 'locked',
    default => 'inactive',
};

$initials = '';

$nameParts = preg_split('/\s+/', trim($fullName));

foreach (array_slice($nameParts ?: [], 0, 2) as $part) {
    $initials .= strtoupper(substr($part, 0, 1));
}

$initials = $initials ?: 'U';

$successMessage = \App\Helpers\Session::getFlash('success');
$errorMessage = \App\Helpers\Session::getFlash('error');

?>

<style>
.user-details-page {
    --user-blue: #0054A6;
    --user-magenta: #E6007E;
    --user-green: #009639;
    --user-gold: #FFD100;
    --user-dark: #172033;
    --user-muted: #64748b;
    --user-border: #e5eaf1;
    --user-bg: #f5f7fb;

    width: 100%;
    color: var(--user-dark);
}

.user-details-page * {
    box-sizing: border-box;
}

.user-details-page .user-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 24px;
}

.user-details-page .user-heading h2 {
    margin: 0 0 6px;
    font-size: 25px;
    font-weight: 750;
    color: var(--user-dark);
}

.user-details-page .user-heading p {
    margin: 0;
    color: var(--user-muted);
    font-size: 13px;
}

.user-details-page .user-header-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.user-details-page .user-btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    min-height: 40px;
    padding: 10px 16px;
    border-radius: 7px;
    border: 1px solid transparent;
    text-decoration: none;
    font-size: 13px;
    font-weight: 650;
    cursor: pointer;
    transition: 0.2s ease;
}

.user-details-page .user-btn:hover {
    transform: translateY(-1px);
    opacity: 0.92;
}

.user-details-page .user-btn-primary {
    background: var(--user-blue);
    color: #fff;
}

.user-details-page .user-btn-light {
    background: #fff;
    border-color: var(--user-border);
    color: var(--user-dark);
}

.user-details-page .user-btn-danger {
    background: #dc2626;
    color: #fff;
}

.user-details-page .user-btn-success {
    background: var(--user-green);
    color: #fff;
}

.user-details-page .user-alert {
    padding: 13px 16px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 13px;
    font-weight: 550;
}

.user-details-page .user-alert-success {
    color: #166534;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
}

.user-details-page .user-alert-danger {
    color: #991b1b;
    background: #fef2f2;
    border: 1px solid #fecaca;
}

/* Profile banner */

.user-details-page .user-profile-banner {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 25px;
    margin-bottom: 22px;
    background: #fff;
    border: 1px solid var(--user-border);
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(15, 23, 42, 0.035);
}

.user-details-page .user-avatar {
    width: 76px;
    height: 76px;
    min-width: 76px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 15px;
    background: linear-gradient(135deg, #0054A6, #087bd4);
    color: #fff;
    font-size: 25px;
    font-weight: 800;
}

.user-details-page .user-profile-info {
    flex: 1;
    min-width: 0;
}

.user-details-page .user-profile-info h3 {
    margin: 0 0 6px;
    font-size: 20px;
    font-weight: 750;
    color: var(--user-dark);
}

.user-details-page .user-profile-info p {
    margin: 0;
    font-size: 13px;
    color: var(--user-muted);
}

.user-details-page .user-profile-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    margin-top: 12px;
}

.user-details-page .user-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 11px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 750;
    letter-spacing: 0.3px;
}

.user-details-page .user-status::before {
    content: "";
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: currentColor;
}

.user-details-page .user-status.active {
    background: #dcfce7;
    color: #15803d;
}

.user-details-page .user-status.inactive {
    background: #fee2e2;
    color: #b91c1c;
}

.user-details-page .user-status.locked {
    background: #fef3c7;
    color: #92400e;
}

.user-details-page .user-profile-id {
    color: var(--user-muted);
    font-size: 12px;
}

/* Summary cards */

.user-details-page .user-summary-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 22px;
}

.user-details-page .user-summary-card {
    display: flex;
    align-items: center;
    gap: 14px;
    min-height: 95px;
    padding: 18px;
    background: #fff;
    border: 1px solid var(--user-border);
    border-radius: 10px;
}

.user-details-page .user-summary-icon {
    width: 43px;
    height: 43px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border-radius: 10px;
    font-size: 19px;
    font-weight: 800;
}

.user-details-page .icon-blue {
    background: #eaf3ff;
    color: var(--user-blue);
}

.user-details-page .icon-green {
    background: #eaf8ef;
    color: var(--user-green);
}

.user-details-page .icon-gold {
    background: #fff8d9;
    color: #9a7300;
}

.user-details-page .user-summary-card small {
    display: block;
    margin-bottom: 5px;
    color: var(--user-muted);
    font-size: 11px;
    font-weight: 600;
}

.user-details-page .user-summary-card strong {
    display: block;
    color: var(--user-dark);
    font-size: 15px;
    font-weight: 750;
}

/* Information sections */

.user-details-page .user-content-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(280px, 0.85fr);
    gap: 18px;
    align-items: start;
}

.user-details-page .user-panel {
    min-width: 0;
    background: #fff;
    border: 1px solid var(--user-border);
    border-radius: 11px;
    overflow: hidden;
    margin-bottom: 18px;
}

.user-details-page .user-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 17px 20px;
    border-bottom: 1px solid var(--user-border);
}

.user-details-page .user-panel-header h3 {
    margin: 0;
    font-size: 14px;
    font-weight: 750;
    color: var(--user-dark);
}

.user-details-page .user-panel-body {
    padding: 8px 20px 16px;
}

.user-details-page .user-detail-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 15px;
    padding: 14px 0;
    border-bottom: 1px solid #f0f2f6;
}

.user-details-page .user-detail-row:last-child {
    border-bottom: 0;
}

.user-details-page .user-detail-row dt {
    color: var(--user-muted);
    font-size: 12px;
    font-weight: 550;
}

.user-details-page .user-detail-row dd {
    margin: 0;
    max-width: 60%;
    text-align: right;
    color: var(--user-dark);
    font-size: 12px;
    font-weight: 650;
    overflow-wrap: anywhere;
}

.user-details-page .user-value-muted {
    color: var(--user-muted) !important;
    font-weight: 500 !important;
}

/* Roles */

.user-details-page .user-role-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 17px 20px;
}

.user-details-page .user-role-item {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 12px;
    background: #f8faff;
    border: 1px solid #e8eef8;
    border-radius: 8px;
}

.user-details-page .user-role-icon {
    width: 34px;
    height: 34px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    background: #eaf3ff;
    color: var(--user-blue);
    font-size: 15px;
}

.user-details-page .user-role-item strong {
    font-size: 12px;
    font-weight: 700;
}

.user-details-page .user-empty {
    padding: 22px 20px;
    color: var(--user-muted);
    text-align: center;
    font-size: 12px;
}

/* Password and status management */

.user-details-page .user-action-body {
    padding: 19px 20px;
}

.user-details-page .user-action-body p {
    margin: 0 0 15px;
    color: var(--user-muted);
    font-size: 12px;
    line-height: 1.7;
}

.user-details-page .user-password-notice {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px;
    margin-bottom: 14px;
    background: #fff9e5;
    border: 1px solid #f5e4a4;
    border-radius: 8px;
    color: #805d00;
    font-size: 12px;
    line-height: 1.6;
}

.user-details-page .user-management-panel {
    border-left: 4px solid var(--user-magenta);
}

.user-details-page .user-password-panel {
    border-left: 4px solid var(--user-blue);
}

.user-details-page .user-divider {
    border: 0;
    border-top: 1px solid var(--user-border);
    margin: 0;
}

@media (max-width: 900px) {
    .user-details-page .user-content-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 650px) {
    .user-details-page .user-summary-grid {
        grid-template-columns: 1fr;
    }

    .user-details-page .user-profile-banner {
        align-items: flex-start;
        padding: 18px;
    }

    .user-details-page .user-avatar {
        width: 58px;
        height: 58px;
        min-width: 58px;
        font-size: 20px;
    }

    .user-details-page .user-profile-info h3 {
        font-size: 17px;
    }

    .user-details-page .user-page-header {
        align-items: flex-start;
    }

    .user-details-page .user-header-actions {
        width: 100%;
    }

    .user-details-page .user-btn {
        flex: 1;
    }

    .user-details-page .user-panel-body {
        padding-left: 15px;
        padding-right: 15px;
    }
}

@media (max-width: 400px) {
    .user-details-page .user-profile-banner {
        flex-direction: column;
    }

    .user-details-page .user-detail-row {
        flex-direction: column;
        gap: 6px;
    }

    .user-details-page .user-detail-row dd {
        max-width: 100%;
        text-align: left;
    }
}
</style>

<div class="user-details-page">

    <!-- Page heading -->
    <div class="user-page-header">
        <div class="user-heading">
            <h2>User Account</h2>
            <p>Manage system user information, roles and account access.</p>
        </div>

        <div class="user-header-actions">
            <a href="/users" class="user-btn user-btn-light">
                ← Back to Users
            </a>

            <?php if (!empty($canUpdate)): ?>
                <a href="/users/<?= $userId ?>/edit"
                   class="user-btn user-btn-primary">
                    ✎ Edit User
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Notifications -->
    <?php if ($successMessage): ?>
        <div class="user-alert user-alert-success">
            ✓ <?= htmlspecialchars((string) $successMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
        <div class="user-alert user-alert-danger">
            ⚠ <?= htmlspecialchars((string) $errorMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- User profile -->
    <section class="user-profile-banner">

        <div class="user-avatar">
            <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
        </div>

        <div class="user-profile-info">
            <h3><?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></h3>

            <p>
                @<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <div class="user-profile-meta">
                <span class="user-status <?= $statusClass ?>">
                    <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                </span>

                <span class="user-profile-id">
                    User ID: #<?= $userId ?>
                </span>
            </div>
        </div>

    </section>

    <!-- Summary cards -->
    <div class="user-summary-grid">

        <div class="user-summary-card">
            <div class="user-summary-icon icon-blue">♙</div>
            <div>
                <small>Assigned Roles</small>
                <strong><?= count($roles) ?> Role(s)</strong>
            </div>
        </div>

        <div class="user-summary-card">
            <div class="user-summary-icon icon-green">✓</div>
            <div>
                <small>Account Status</small>
                <strong><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
        </div>

        <div class="user-summary-card">
            <div class="user-summary-icon icon-gold">⌚</div>
            <div>
                <small>Last Login</small>
                <strong><?= htmlspecialchars($lastLogin, ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
        </div>

    </div>

    <!-- Main content -->
    <div class="user-content-grid">

        <!-- Account information -->
        <div>

            <section class="user-panel">

                <div class="user-panel-header">
                    <h3>Personal & Account Information</h3>
                </div>

                <div class="user-panel-body">

                    <dl>

                        <div class="user-detail-row">
                            <dt>Full Name</dt>
                            <dd><?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>

                        <div class="user-detail-row">
                            <dt>Username</dt>
                            <dd><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>

                        <div class="user-detail-row">
                            <dt>Email Address</dt>
                            <dd class="<?= $email === '' ? 'user-value-muted' : '' ?>">
                                <?= htmlspecialchars($email !== '' ? $email : 'Not provided', ENT_QUOTES, 'UTF-8') ?>
                            </dd>
                        </div>

                        <div class="user-detail-row">
                            <dt>Phone Number</dt>
                            <dd class="<?= $phone === '' ? 'user-value-muted' : '' ?>">
                                <?= htmlspecialchars($phone !== '' ? $phone : 'Not provided', ENT_QUOTES, 'UTF-8') ?>
                            </dd>
                        </div>

                        <div class="user-detail-row">
                            <dt>Account Status</dt>
                            <dd>
                                <span class="user-status <?= $statusClass ?>">
                                    <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </dd>
                        </div>

                        <div class="user-detail-row">
                            <dt>Password Change Required</dt>
                            <dd>
                                <?= $mustChangePassword ? 'Yes' : 'No' ?>
                            </dd>
                        </div>

                        <div class="user-detail-row">
                            <dt>Last Login</dt>
                            <dd><?= htmlspecialchars($lastLogin, ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>

                        <div class="user-detail-row">
                            <dt>Account Created</dt>
                            <dd><?= htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>

                    </dl>

                </div>

            </section>

            <!-- Password management -->
            <?php if (!empty($canResetPassword)): ?>

                <section class="user-panel user-password-panel">

                    <div class="user-panel-header">
                        <h3>Password Management</h3>
                    </div>

                    <div class="user-action-body">

                        <?php if ($mustChangePassword): ?>
                            <div class="user-password-notice">
                                ⚠ This account is currently required to change its password at the next login.
                            </div>
                        <?php endif; ?>

                        <p>
                            Reset this user's password if they have forgotten
                            their credentials or require a new temporary password.
                            They will be required to change it at their next login.
                        </p>

                        <a href="/users/<?= $userId ?>/reset-password"
                           class="user-btn user-btn-primary">
                            Reset User Password
                        </a>

                    </div>

                </section>

            <?php endif; ?>

        </div>

        <!-- Roles and account controls -->
        <div>

            <section class="user-panel">

                <div class="user-panel-header">
                    <h3>Assigned System Roles</h3>
                </div>

                <?php if (!empty($roles)): ?>

                    <div class="user-role-list">

                        <?php foreach ($roles as $role): ?>

                            <div class="user-role-item">

                                <div class="user-role-icon">♙</div>

                                <div>
                                    <strong>
                                        <?= htmlspecialchars(
                                            (string) ($role['role_name'] ?? 'Unnamed Role'),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </strong>
                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="user-empty">
                        No system roles have been assigned to this account.
                    </div>

                <?php endif; ?>

            </section>

            <!-- Account status management -->
            <?php if (!empty($canManageStatus) && !$isOwnAccount): ?>

                <section class="user-panel user-management-panel">

                    <div class="user-panel-header">
                        <h3>Account Access Management</h3>
                    </div>

                    <div class="user-action-body">

                        <?php if ($status === 'ACTIVE'): ?>

                            <p>
                                This account is currently active. Deactivating it
                                will prevent the user from signing in.
                            </p>

                        <?php elseif ($status === 'LOCKED'): ?>

                            <p>
                                This account is locked. Activating it will allow
                                the user to sign in again, subject to the login
                                security checks.
                            </p>

                        <?php else: ?>

                            <p>
                                This account is currently inactive. Activating it
                                will allow the user to sign in again.
                            </p>

                        <?php endif; ?>

                        <form
                            method="POST"
                            action="/users/<?= $userId ?>/status"
                            onsubmit="return confirm('Are you sure you want to <?= $status === 'ACTIVE' ? 'deactivate' : 'activate' ?> this user account?');"
                        >

                            <?= \App\Helpers\Csrf::field() ?>

                            <input
                                type="hidden"
                                name="status"
                                value="<?= $status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE' ?>"
                            >

                            <button
                                type="submit"
                                class="user-btn <?= $status === 'ACTIVE' ? 'user-btn-danger' : 'user-btn-success' ?>"
                            >
                                <?= $status === 'ACTIVE' ? 'Deactivate Account' : 'Activate Account' ?>
                            </button>

                        </form>

                    </div>

                </section>

            <?php elseif ($isOwnAccount): ?>

                <section class="user-panel">

                    <div class="user-action-body">
                        <p>
                            You are viewing your own account. Self-deactivation
                            is not available from this page.
                        </p>
                    </div>

                </section>

            <?php endif; ?>

        </div>

    </div>

</div>
