<?php

declare(strict_types=1);

use App\Helpers\Settings;
use App\Helpers\Session;
use App\Helpers\Csrf;
use App\Services\PermissionService;

/*
|--------------------------------------------------------------------------
| LOGGED-IN USER DETAILS
|--------------------------------------------------------------------------
*/

$currentUser = Session::get('user', []);

if (!is_array($currentUser)) {
    $currentUser = [];
}

$userId = (int) (
    Session::get('user_id')
    ?? $currentUser['user_id']
    ?? ($_SESSION['user_id'] ?? 0)
);

$displayName = trim((string) (
    $currentUser['full_name']
    ?? $_SESSION['user_name']
    ?? $_SESSION['username']
    ?? $currentUser['username']
    ?? 'User'
));

$username = trim((string) (
    $currentUser['username']
    ?? $_SESSION['username']
    ?? ''
));

$email = trim((string) (
    $currentUser['email']
    ?? $_SESSION['user_email']
    ?? ''
));

$phone = trim((string) (
    $currentUser['phone']
    ?? $currentUser['phone_number']
    ?? $_SESSION['user_phone']
    ?? ''
));

$accountStatus = trim((string) (
    $currentUser['status']
    ?? $_SESSION['user_status']
    ?? 'ACTIVE'
));

$organizationName = Settings::organizationName();

/*
|--------------------------------------------------------------------------
| ASSIGNED SYSTEM ROLES
|--------------------------------------------------------------------------
*/

$userRoles = [];

if ($userId > 0) {
    try {
        $permissionService = new PermissionService();
        $userRoles = $permissionService->userRoles($userId);
    } catch (Throwable $exception) {
        error_log(
            'Topbar role retrieval error: ' . $exception->getMessage()
        );
    }
}

$displayRole = !empty($userRoles)
    ? implode(', ', $userRoles)
    : 'System User';

$initial = strtoupper(
    substr($displayName !== '' ? $displayName : 'U', 0, 1)
);

?>

<header class="topbar">

    <div class="topbar-heading">

        <button
            type="button"
            class="mobile-menu-toggle"
            id="mobileMenuToggle"
            aria-label="Open navigation menu"
            aria-controls="appSidebar"
            aria-expanded="false"
        >
            <span></span>
            <span></span>
            <span></span>
        </button>

        <div class="topbar-title">
            <h2><?= e($pageTitle ?? 'Dashboard') ?></h2>
            <p>Welcome to <?= e($organizationName) ?></p>
        </div>

    </div>

    <div class="topbar-user">

        <details class="user-dropdown">

            <summary class="user-dropdown-toggle">

                <div class="user-avatar">
                    <?= e($initial) ?>
                </div>

                <div class="user-details">
                    <strong><?= e($displayName) ?></strong>
                    <span><?= e($displayRole) ?></span>
                </div>

                <span class="user-dropdown-arrow">⌄</span>

            </summary>

            <div class="user-dropdown-menu">

                <div class="user-dropdown-header">

                    <div class="user-avatar user-avatar-large">
                        <?= e($initial) ?>
                    </div>

                    <div>
                        <strong><?= e($displayName) ?></strong>
                        <span><?= e($displayRole) ?></span>
                    </div>

                </div>

                <div class="user-dropdown-divider"></div>

                <div class="user-dropdown-section">

                    <h4>Account Details</h4>

                    <?php if ($username !== ''): ?>
                        <div class="user-info-row">
                            <span>Username</span>
                            <strong><?= e($username) ?></strong>
                        </div>
                    <?php endif; ?>

                    <?php if ($email !== ''): ?>
                        <div class="user-info-row">
                            <span>Email Address</span>
                            <strong><?= e($email) ?></strong>
                        </div>
                    <?php endif; ?>

                    <?php if ($phone !== ''): ?>
                        <div class="user-info-row">
                            <span>Phone Number</span>
                            <strong><?= e($phone) ?></strong>
                        </div>
                    <?php endif; ?>

                    <div class="user-info-row">
                        <span>Account Status</span>
                        <strong><?= e($accountStatus) ?></strong>
                    </div>

                    <div class="user-info-row">
                        <span>System Role</span>
                        <strong><?= e($displayRole) ?></strong>
                    </div>

                </div>

                <div class="user-dropdown-divider"></div>

                <a href="/change-password" class="user-dropdown-link">
                    <span>🔒</span>
                    Change Password
                </a>

                <div class="user-dropdown-divider"></div>

                <form method="POST" action="/logout">
                    <?= Csrf::field() ?>

                    <button
                        type="submit"
                        class="user-dropdown-logout"
                    >
                        <span>↪</span>
                        Sign Out
                    </button>
                </form>

            </div>

        </details>

    </div>

</header>

<style>
    .topbar-heading {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .mobile-menu-toggle {
        display: none;
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        gap: 5px;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        background: #fff;
        cursor: pointer;
    }

    .mobile-menu-toggle span {
        display: block;
        width: 19px;
        height: 2px;
        border-radius: 2px;
        background: #0054A6;
    }

    .topbar-title {
        min-width: 0;
    }

    .user-dropdown {
        position: relative;
    }

    .user-dropdown-toggle {
        display: flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
        list-style: none;
    }

    .user-dropdown-toggle::-webkit-details-marker {
        display: none;
    }

    .user-dropdown-arrow {
        font-size: 20px;
        color: #666;
        transition: transform 0.2s ease;
    }

    .user-dropdown[open] .user-dropdown-arrow {
        transform: rotate(180deg);
    }

    .user-dropdown-menu {
        position: absolute;
        top: calc(100% + 12px);
        right: 0;
        width: 300px;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
        z-index: 1000;
        padding: 15px;
    }

    .user-dropdown-header {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .user-dropdown-header strong {
        display: block;
        color: #111;
        font-size: 14px;
    }

    .user-dropdown-header span {
        display: block;
        color: #0054A6;
        font-size: 12px;
        margin-top: 4px;
    }

    .user-avatar-large {
        width: 42px;
        height: 42px;
        flex-shrink: 0;
    }

    .user-dropdown-divider {
        height: 1px;
        background: #e5e7eb;
        margin: 13px 0;
    }

    .user-dropdown-section h4 {
        font-size: 12px;
        color: #777;
        margin: 0 0 10px;
        text-transform: uppercase;
    }

    .user-info-row {
        display: flex;
        flex-direction: column;
        gap: 3px;
        margin-bottom: 10px;
    }

    .user-info-row span {
        font-size: 11px;
        color: #777;
    }

    .user-info-row strong {
        font-size: 13px;
        color: #222;
        overflow-wrap: anywhere;
    }

    .user-dropdown-link,
    .user-dropdown-logout {
        display: flex;
        align-items: center;
        gap: 10px;
        width: 100%;
        padding: 10px;
        border-radius: 6px;
        font-size: 13px;
        text-decoration: none;
        cursor: pointer;
    }

    .user-dropdown-link {
        color: #222;
    }

    .user-dropdown-link:hover {
        background: #f3f4f6;
    }

    .user-dropdown-logout {
        border: none;
        background: transparent;
        color: #dc2626;
        text-align: left;
        font-family: inherit;
    }

    .user-dropdown-logout:hover {
        background: #fef2f2;
    }

    .user-dropdown form {
        margin: 0;
    }

    @media (max-width: 600px) {
        .user-dropdown-menu {
            position: fixed;
            top: 75px;
            right: 10px;
            left: 10px;
            width: auto;
            max-height: calc(100vh - 90px);
            overflow-y: auto;
        }

        .user-details {
            max-width: 125px;
        }

        .user-details strong,
        .user-details span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
    }
</style>
