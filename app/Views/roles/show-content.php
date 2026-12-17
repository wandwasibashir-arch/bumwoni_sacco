<?php

declare(strict_types=1);

$role = $role ?? [];
$permissionGroups = $permissionGroups ?? [];
$assignedPermissionIds = $assignedPermissionIds ?? [];

$e = static fn ($value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$roleId = (int) ($role['role_id'] ?? 0);
?>

<style>
.role-detail-page { color: #172033; }
.role-detail-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}
.role-detail-header h1 { margin: 0 0 5px; font-size: 24px; }
.role-detail-header p { margin: 0; color: #64748b; }
.role-detail-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.role-detail-actions a {
    padding: 9px 13px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
}
.role-primary { background: #0054A6; color: #fff; }
.role-secondary { background: #f1f5f9; color: #334155; }
.role-info-card, .role-permission-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
}
.role-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit,minmax(180px,1fr));
    gap: 20px;
}
.role-info-label {
    color: #64748b;
    font-size: 12px;
    margin-bottom: 6px;
}
.role-info-value { font-weight: 700; }
.role-permission-card h3 { margin: 0 0 14px; font-size: 16px; }
.role-permission-list {
    display: grid;
    grid-template-columns: repeat(auto-fit,minmax(230px,1fr));
    gap: 10px;
}
.role-permission-item {
    background: #f8fafc;
    border: 1px solid #edf0f4;
    padding: 11px;
    border-radius: 7px;
}
.role-permission-item strong { display: block; font-size: 13px; }
.role-permission-item small { color: #64748b; overflow-wrap: anywhere; }
.role-no-permissions { color: #64748b; padding: 10px 0; }
</style>

<div class="role-detail-page">
    <div class="role-detail-header">
        <div>
            <h1><?= $e($role['role_name'] ?? 'Role Details') ?></h1>
            <p><?= $e($role['description'] ?? '') ?></p>
        </div>

        <div class="role-detail-actions">
            <a href="/roles" class="role-secondary">Back to Roles</a>

            <a href="/roles/<?= $roleId ?>/edit" class="role-secondary">
                Edit Role
            </a>

            <a href="/roles/<?= $roleId ?>/permissions" class="role-primary">
                Manage Permissions
            </a>
        </div>
    </div>

    <div class="role-info-card">
        <div class="role-info-grid">
            <div>
                <div class="role-info-label">Role Name</div>
                <div class="role-info-value">
                    <?= $e($role['role_name'] ?? '') ?>
                </div>
            </div>

            <div>
                <div class="role-info-label">Assigned Users</div>
                <div class="role-info-value">
                    <?= number_format((int) ($role['user_count'] ?? 0)) ?>
                </div>
            </div>

            <div>
                <div class="role-info-label">Assigned Permissions</div>
                <div class="role-info-value">
                    <?= number_format((int) ($role['permission_count'] ?? count($assignedPermissionIds))) ?>
                </div>
            </div>

            <div>
                <div class="role-info-label">Role Type</div>
                <div class="role-info-value">
                    <?= !empty($role['is_system_role']) ? 'System Role' : 'Custom Role' ?>
                </div>
            </div>
        </div>
    </div>

    <h2>Assigned Permissions</h2>

    <?php if (empty($assignedPermissionIds)): ?>
        <div class="role-permission-card">
            <div class="role-no-permissions">
                No permissions have been assigned to this role.
            </div>
        </div>
    <?php else: ?>

        <?php foreach ($permissionGroups as $moduleName => $permissions): ?>
            <?php
            $assignedInGroup = array_filter(
                $permissions,
                static fn ($permission): bool =>
                    in_array(
                        (int) ($permission['permission_id'] ?? 0),
                        array_map('intval', $assignedPermissionIds),
                        true
                    )
            );
            ?>

            <?php if (!empty($assignedInGroup)): ?>
                <div class="role-permission-card">
                    <h3><?= $e(ucwords(str_replace('_', ' ', (string) $moduleName))) ?></h3>

                    <div class="role-permission-list">
                        <?php foreach ($assignedInGroup as $permission): ?>
                            <div class="role-permission-item">
                                <strong>
                                    <?= $e($permission['permission_key'] ?? '') ?>
                                </strong>

                                <small>
                                    <?= $e($permission['description'] ?? '') ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

    <?php endif; ?>
</div>
