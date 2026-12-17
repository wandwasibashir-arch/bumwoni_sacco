<?php

declare(strict_types=1);

$roles = $roles ?? [];

$e = static fn ($value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);
?>

<style>
.roles-page { color: #172033; }
.roles-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}
.roles-header h1 { margin: 0 0 6px; font-size: 24px; }
.roles-header p { margin: 0; color: #64748b; }
.roles-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    overflow: hidden;
}
.roles-table { width: 100%; border-collapse: collapse; }
.roles-table th, .roles-table td {
    padding: 14px 16px;
    text-align: left;
    border-bottom: 1px solid #edf0f4;
    vertical-align: middle;
}
.roles-table th {
    background: #f8fafc;
    color: #475569;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: .04em;
}
.roles-table td { font-size: 14px; }
.roles-table tr:last-child td { border-bottom: 0; }
.role-name { font-weight: 700; color: #172033; }
.role-description { color: #64748b; margin-top: 4px; }
.role-count {
    display: inline-block;
    background: #eff6ff;
    color: #0054A6;
    padding: 5px 10px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 12px;
}
.role-system {
    display: inline-block;
    background: #fef3c7;
    color: #92400e;
    padding: 4px 8px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}
.role-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.role-actions a, .roles-button {
    display: inline-block;
    text-decoration: none;
    border-radius: 7px;
    padding: 8px 12px;
    font-size: 12px;
    font-weight: 600;
}
.role-link { color: #0054A6; background: #eff6ff; }
.role-edit { color: #475569; background: #f1f5f9; }
.role-permissions { color: #fff; background: #0054A6; }
.roles-button { background: #0054A6; color: #fff; }
.roles-empty { padding: 30px; text-align: center; color: #64748b; }
@media(max-width: 760px) {
    .roles-card { overflow-x: auto; }
    .roles-table { min-width: 720px; }
}
</style>

<div class="roles-page">
    <div class="roles-header">
        <div>
            <h1>Roles & Permissions</h1>
            <p>Manage system roles and control access to SACCO operations.</p>
        </div>

        <a href="/roles/create" class="roles-button">
            + Create Role
        </a>
    </div>

    <div class="roles-card">
        <?php if (empty($roles)): ?>
            <div class="roles-empty">
                No roles have been registered.
            </div>
        <?php else: ?>
            <table class="roles-table">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Users</th>
                        <th>Permissions</th>
                        <th>Type</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($roles as $role): ?>
                        <?php
                        $roleId = (int) ($role['role_id'] ?? 0);
                        $isSystemRole = (bool) ($role['is_system_role'] ?? false);
                        ?>

                        <tr>
                            <td>
                                <div class="role-name">
                                    <?= $e($role['role_name'] ?? '') ?>
                                </div>

                                <div class="role-description">
                                    <?= $e($role['description'] ?? 'No description provided.') ?>
                                </div>
                            </td>

                            <td>
                                <span class="role-count">
                                    <?= number_format((int) ($role['user_count'] ?? 0)) ?>
                                </span>
                            </td>

                            <td>
                                <span class="role-count">
                                    <?= number_format((int) ($role['permission_count'] ?? 0)) ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($isSystemRole): ?>
                                    <span class="role-system">SYSTEM ROLE</span>
                                <?php else: ?>
                                    <span>Custom role</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="role-actions">
                                    <a class="role-link"
                                       href="/roles/<?= $roleId ?>">
                                        View
                                    </a>

                                    <a class="role-edit"
                                       href="/roles/<?= $roleId ?>/edit">
                                        Edit
                                    </a>

                                    <a class="role-permissions"
                                       href="/roles/<?= $roleId ?>/permissions">
                                        Permissions
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
