<?php

declare(strict_types=1);

$users = $users ?? [];
$roles = $roles ?? [];
$search = $search ?? '';
$status = strtoupper((string) ($status ?? ''));
$roleId = (int) ($roleId ?? 0);

$canCreate = !empty($canCreate);
$canUpdate = !empty($canUpdate);
$canManageStatus = !empty($canManageStatus);
$canResetPassword = !empty($canResetPassword);

$totalUsers = count($users);
$activeUsers = 0;
$inactiveUsers = 0;
$lockedUsers = 0;

foreach ($users as $user) {
    $userStatus = strtoupper((string) ($user['status'] ?? ''));

    if ($userStatus === 'ACTIVE') {
        $activeUsers++;
    } elseif ($userStatus === 'INACTIVE') {
        $inactiveUsers++;
    } elseif ($userStatus === 'LOCKED') {
        $lockedUsers++;
    }
}

$successMessage = \App\Helpers\Session::getFlash('success');
$errorMessage = \App\Helpers\Session::getFlash('error');

?>

<style>
.users-page {
    --users-blue: #0054A6;
    --users-magenta: #E6007E;
    --users-green: #009639;
    --users-gold: #FFD100;
    --users-dark: #172033;
    --users-muted: #64748b;
    --users-border: #e5eaf1;

    width: 100%;
    color: var(--users-dark);
}

.users-page * {
    box-sizing: border-box;
}

/* Header */

.users-page .users-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 18px;
    flex-wrap: wrap;
    margin-bottom: 23px;
}

.users-page .users-heading h2 {
    margin: 0 0 6px;
    font-size: 25px;
    font-weight: 750;
    color: var(--users-dark);
}

.users-page .users-heading p {
    margin: 0;
    color: var(--users-muted);
    font-size: 13px;
}

.users-page .users-btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    min-height: 39px;
    padding: 9px 15px;
    border: 1px solid transparent;
    border-radius: 7px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: 0.2s ease;
    white-space: nowrap;
}

.users-page .users-btn:hover {
    transform: translateY(-1px);
    opacity: 0.9;
}

.users-page .users-btn-primary {
    background: var(--users-blue);
    color: #fff;
}

.users-page .users-btn-light {
    background: #fff;
    color: var(--users-dark);
    border-color: var(--users-border);
}

.users-page .users-btn-sm {
    min-height: 31px;
    padding: 6px 10px;
    font-size: 11px;
}

/* Alerts */

.users-page .users-alert {
    padding: 13px 16px;
    border-radius: 8px;
    margin-bottom: 17px;
    font-size: 13px;
}

.users-page .users-alert-success {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    color: #166534;
}

.users-page .users-alert-danger {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #991b1b;
}

/* Statistics */

.users-page .users-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 21px;
}

.users-page .users-stat-card {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 17px;
    background: #fff;
    border: 1px solid var(--users-border);
    border-radius: 10px;
    min-width: 0;
}

.users-page .users-stat-icon {
    width: 43px;
    height: 43px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    font-size: 18px;
    font-weight: 800;
}

.users-page .stat-blue {
    background: #eaf3ff;
    color: var(--users-blue);
}

.users-page .stat-green {
    background: #eaf8ef;
    color: var(--users-green);
}

.users-page .stat-gold {
    background: #fff8d9;
    color: #987000;
}

.users-page .stat-red {
    background: #feecec;
    color: #dc2626;
}

.users-page .users-stat-info {
    min-width: 0;
}

.users-page .users-stat-info small {
    display: block;
    color: var(--users-muted);
    font-size: 11px;
    font-weight: 600;
    margin-bottom: 5px;
}

.users-page .users-stat-info strong {
    display: block;
    color: var(--users-dark);
    font-size: 21px;
    font-weight: 800;
}

/* Filter section */

.users-page .users-filter-panel {
    padding: 19px;
    margin-bottom: 20px;
    background: #fff;
    border: 1px solid var(--users-border);
    border-radius: 10px;
}

.users-page .users-filter-heading {
    margin-bottom: 15px;
}

.users-page .users-filter-heading h3 {
    margin: 0 0 5px;
    font-size: 14px;
    font-weight: 750;
}

.users-page .users-filter-heading p {
    margin: 0;
    color: var(--users-muted);
    font-size: 11px;
}

.users-page .users-filter-grid {
    display: grid;
    grid-template-columns: minmax(220px, 1.5fr) repeat(2, minmax(150px, 1fr)) auto;
    gap: 13px;
    align-items: end;
}

.users-page .users-field label {
    display: block;
    margin-bottom: 7px;
    color: #475569;
    font-size: 11px;
    font-weight: 700;
}

.users-page .users-field input,
.users-page .users-field select {
    width: 100%;
    height: 41px;
    padding: 0 12px;
    border: 1px solid #dce3ed;
    border-radius: 7px;
    outline: none;
    background: #fff;
    color: var(--users-dark);
    font-family: inherit;
    font-size: 12px;
    transition: border-color 0.2s, box-shadow 0.2s;
}

.users-page .users-field input:focus,
.users-page .users-field select:focus {
    border-color: var(--users-blue);
    box-shadow: 0 0 0 3px rgba(0, 84, 166, 0.09);
}

.users-page .users-filter-actions {
    display: flex;
    gap: 8px;
}

/* Table */

.users-page .users-table-panel {
    background: #fff;
    border: 1px solid var(--users-border);
    border-radius: 10px;
    overflow: hidden;
}

.users-page .users-table-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 18px 20px;
    border-bottom: 1px solid var(--users-border);
}

.users-page .users-table-header h3 {
    margin: 0 0 5px;
    font-size: 14px;
    font-weight: 750;
}

.users-page .users-table-header p {
    margin: 0;
    color: var(--users-muted);
    font-size: 11px;
}

.users-page .users-count {
    display: inline-flex;
    align-items: center;
    padding: 6px 10px;
    border-radius: 20px;
    background: #eaf3ff;
    color: var(--users-blue);
    font-size: 11px;
    font-weight: 750;
}

.users-page .users-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.users-page .users-table {
    width: 100%;
    min-width: 900px;
    border-collapse: collapse;
    text-align: left;
}

.users-page .users-table thead th {
    padding: 13px 15px;
    background: #f8fafc;
    border-bottom: 1px solid var(--users-border);
    color: #64748b;
    font-size: 10px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: 0.45px;
    white-space: nowrap;
}

.users-page .users-table tbody td {
    padding: 14px 15px;
    border-bottom: 1px solid #edf0f5;
    color: #334155;
    font-size: 12px;
    vertical-align: middle;
}

.users-page .users-table tbody tr:last-child td {
    border-bottom: 0;
}

.users-page .users-table tbody tr:hover {
    background: #fafcff;
}

/* User identity */

.users-page .users-identity {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 175px;
}

.users-page .users-avatar {
    width: 36px;
    height: 36px;
    min-width: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 9px;
    background: #eaf3ff;
    color: var(--users-blue);
    font-size: 12px;
    font-weight: 800;
}

.users-page .users-identity strong {
    display: block;
    color: var(--users-dark);
    font-size: 12px;
    font-weight: 750;
}

.users-page .users-subtext {
    display: block;
    margin-top: 4px;
    color: var(--users-muted);
    font-size: 10px;
    line-height: 1.5;
}

/* Roles */

.users-page .users-role-text {
    display: inline-block;
    max-width: 190px;
    padding: 5px 8px;
    border-radius: 5px;
    background: #f1f5f9;
    color: #475569;
    font-size: 10px;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

/* Status */

.users-page .users-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 800;
}

.users-page .users-status::before {
    content: "";
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

.users-page .users-status-active {
    color: #15803d;
    background: #dcfce7;
}

.users-page .users-status-inactive {
    color: #b91c1c;
    background: #fee2e2;
}

.users-page .users-status-locked {
    color: #92400e;
    background: #fef3c7;
}

/* Actions */

.users-page .users-actions {
    display: flex;
    align-items: center;
    gap: 6px;
}

.users-page .users-action-view {
    background: #eaf3ff;
    color: var(--users-blue);
}

.users-page .users-action-edit {
    background: #fdf0f7;
    color: #b51b69;
}

.users-page .users-action-reset {
    background: #fff8d9;
    color: #856500;
}

/* Empty state */

.users-page .users-empty {
    padding: 55px 20px !important;
    text-align: center;
}

.users-page .users-empty-icon {
    width: 52px;
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 13px;
    border-radius: 13px;
    background: #eaf3ff;
    color: var(--users-blue);
    font-size: 23px;
}

.users-page .users-empty strong {
    display: block;
    margin-bottom: 6px;
    color: var(--users-dark);
    font-size: 13px;
}

.users-page .users-empty span {
    color: var(--users-muted);
    font-size: 11px;
}

/* Responsive */

@media (max-width: 1050px) {
    .users-page .users-filter-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .users-page .users-filter-actions {
        grid-column: 1 / -1;
    }

    .users-page .users-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .users-page .users-heading h2 {
        font-size: 21px;
    }

    .users-page .users-header {
        align-items: flex-start;
    }

    .users-page .users-header > a {
        width: 100%;
    }

    .users-page .users-stats {
        gap: 10px;
    }

    .users-page .users-stat-card {
        padding: 12px;
        gap: 9px;
    }

    .users-page .users-stat-icon {
        width: 35px;
        height: 35px;
    }

    .users-page .users-stat-info strong {
        font-size: 17px;
    }

    .users-page .users-filter-grid {
        grid-template-columns: 1fr;
    }

    .users-page .users-filter-actions {
        grid-column: auto;
    }

    .users-page .users-filter-actions .users-btn {
        flex: 1;
    }

    .users-page .users-table-header {
        padding: 15px;
    }
}

@media (max-width: 360px) {
    .users-page .users-stats {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="users-page">

    <!-- Page heading -->
    <div class="users-header">

        <div class="users-heading">
            <h2>User Management</h2>
            <p>
                Manage SACCO staff accounts, system roles and account access.
            </p>
        </div>

        <?php if ($canCreate): ?>
            <a href="/users/create" class="users-btn users-btn-primary">
                + Create New User
            </a>
        <?php endif; ?>

    </div>

    <!-- Notifications -->
    <?php if ($successMessage): ?>
        <div class="users-alert users-alert-success">
            ✓ <?= htmlspecialchars((string) $successMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
        <div class="users-alert users-alert-danger">
            ⚠ <?= htmlspecialchars((string) $errorMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="users-stats">

        <div class="users-stat-card">
            <div class="users-stat-icon stat-blue">♙</div>
            <div class="users-stat-info">
                <small>Users Found</small>
                <strong><?= $totalUsers ?></strong>
            </div>
        </div>

        <div class="users-stat-card">
            <div class="users-stat-icon stat-green">✓</div>
            <div class="users-stat-info">
                <small>Active Users</small>
                <strong><?= $activeUsers ?></strong>
            </div>
        </div>

        <div class="users-stat-card">
            <div class="users-stat-icon stat-gold">◷</div>
            <div class="users-stat-info">
                <small>Inactive Users</small>
                <strong><?= $inactiveUsers ?></strong>
            </div>
        </div>

        <div class="users-stat-card">
            <div class="users-stat-icon stat-red">!</div>
            <div class="users-stat-info">
                <small>Locked Users</small>
                <strong><?= $lockedUsers ?></strong>
            </div>
        </div>

    </div>

    <!-- Search and filters -->
    <section class="users-filter-panel">

        <div class="users-filter-heading">
            <h3>Search & Filter Users</h3>
            <p>Find accounts using personal details, status or assigned role.</p>
        </div>

        <form method="GET" action="/users">

            <div class="users-filter-grid">

                <div class="users-field">
                    <label for="search">Search users</label>

                    <input
                        type="search"
                        name="search"
                        id="search"
                        value="<?= htmlspecialchars((string) $search, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Name, username, email or phone..."
                    >
                </div>

                <div class="users-field">
                    <label for="status">Account Status</label>

                    <select name="status" id="status">
                        <option value="">All statuses</option>

                        <option value="ACTIVE" <?= $status === 'ACTIVE' ? 'selected' : '' ?>>
                            Active
                        </option>

                        <option value="INACTIVE" <?= $status === 'INACTIVE' ? 'selected' : '' ?>>
                            Inactive
                        </option>

                        <option value="LOCKED" <?= $status === 'LOCKED' ? 'selected' : '' ?>>
                            Locked
                        </option>
                    </select>
                </div>

                <div class="users-field">
                    <label for="role_id">System Role</label>

                    <select name="role_id" id="role_id">
                        <option value="0">All roles</option>

                        <?php foreach ($roles as $role): ?>
                            <option
                                value="<?= (int) $role['role_id'] ?>"
                                <?= $roleId === (int) $role['role_id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars(
                                    (string) $role['role_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="users-filter-actions">

                    <button type="submit" class="users-btn users-btn-primary">
                        Search
                    </button>

                    <a href="/users" class="users-btn users-btn-light">
                        Clear
                    </a>

                </div>

            </div>

        </form>

    </section>

    <!-- Users table -->
    <section class="users-table-panel">

        <div class="users-table-header">

            <div>
                <h3>System User Accounts</h3>
                <p>Registered staff accounts and their system access.</p>
            </div>

            <span class="users-count">
                <?= $totalUsers ?> account(s)
            </span>

        </div>

        <div class="users-table-wrap">

            <table class="users-table">

                <thead>
                    <tr>
                        <th>User</th>
                        <th>Username</th>
                        <th>Contact Information</th>
                        <th>Assigned Roles</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($users)): ?>

                        <tr>
                            <td colspan="7" class="users-empty">

                                <div class="users-empty-icon">♙</div>

                                <strong>No user accounts found</strong>

                                <span>
                                    Try changing your search terms or filters.
                                </span>

                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($users as $user): ?>

                            <?php
                            $userId = (int) ($user['user_id'] ?? 0);
                            $fullName = (string) ($user['full_name'] ?? 'Unknown User');
                            $username = (string) ($user['username'] ?? '');
                            $userStatus = strtoupper(
                                (string) ($user['status'] ?? 'INACTIVE')
                            );

                            $statusClass = match ($userStatus) {
                                'ACTIVE' => 'active',
                                'LOCKED' => 'locked',
                                default => 'inactive',
                            };

                            $nameParts = preg_split('/\s+/', trim($fullName));
                            $initials = '';

                            foreach (array_slice($nameParts ?: [], 0, 2) as $part) {
                                $initials .= strtoupper(substr($part, 0, 1));
                            }

                            $initials = $initials ?: 'U';

                            $lastLogin = !empty($user['last_login_at'])
                                ? date('d M Y, h:i A', strtotime($user['last_login_at']))
                                : 'Never logged in';

                            $createdAt = !empty($user['created_at'])
                                ? date('d M Y', strtotime($user['created_at']))
                                : '—';

                            ?>

                            <tr>

                                <!-- User -->
                                <td>

                                    <div class="users-identity">

                                        <div class="users-avatar">
                                            <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
                                        </div>

                                        <div>
                                            <strong>
                                                <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>
                                            </strong>

                                            <?php if ((int) ($user['must_change_password'] ?? 0) === 1): ?>
                                                <small class="users-subtext">
                                                    Password change required
                                                </small>
                                            <?php else: ?>
                                                <small class="users-subtext">
                                                    Created: <?= htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8') ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>

                                    </div>

                                </td>

                                <!-- Username -->
                                <td>
                                    <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <!-- Contact -->
                                <td>

                                    <?= htmlspecialchars(
                                        (string) ($user['email'] ?? '—'),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                    <small class="users-subtext">
                                        <?= htmlspecialchars(
                                            (string) ($user['phone'] ?? ''),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </small>

                                </td>

                                <!-- Roles -->
                                <td>
                                    <span class="users-role-text">
                                        <?= htmlspecialchars(
                                            (string) ($user['role_names'] ?: 'No role assigned'),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </span>
                                </td>

                                <!-- Status -->
                                <td>
                                    <span class="users-status users-status-<?= $statusClass ?>">
                                        <?= htmlspecialchars($userStatus, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>

                                <!-- Last login -->
                                <td>
                                    <?= htmlspecialchars($lastLogin, ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <!-- Actions -->
                                <td>

                                    <div class="users-actions">

                                        <a
                                            href="/users/<?= $userId ?>"
                                            class="users-btn users-btn-sm users-action-view"
                                        >
                                            View
                                        </a>

                                        <?php if ($canUpdate): ?>
                                            <a
                                                href="/users/<?= $userId ?>/edit"
                                                class="users-btn users-btn-sm users-action-edit"
                                            >
                                                Edit
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($canResetPassword): ?>
                                            <a
                                                href="/users/<?= $userId ?>/reset-password"
                                                class="users-btn users-btn-sm users-action-reset"
                                            >
                                                Reset
                                            </a>
                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>
