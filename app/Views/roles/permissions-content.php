<?php

declare(strict_types=1);

$role = $role ?? [];
$permissionGroups = $permissionGroups ?? [];
$assignedPermissionIds = array_map(
    'intval',
    $assignedPermissionIds ?? []
);

$e = static fn ($value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$roleId = (int) ($role['role_id'] ?? 0);
$isSystemAdmin = (
    (string) ($role['role_name'] ?? '') === 'System Administrator'
    && (bool) ($role['is_system_role'] ?? false)
);
?>

<style>
.role-permissions-page { color: #172033; }
.role-permissions-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}
.role-permissions-header h1 { margin: 0 0 6px; font-size: 24px; }
.role-permissions-header p { margin: 0; color: #64748b; }
.role-permissions-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.role-permissions-actions a {
    text-decoration: none;
    background: #f1f5f9;
    color: #334155;
    padding: 9px 13px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 600;
}
.role-permissions-notice {
    padding: 13px;
    background: #fffbeb;
    color: #92400e;
    border: 1px solid #fde68a;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 13px;
}
.role-permission-toolbar {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    align-items: center;
    flex-wrap: wrap;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    padding: 14px 18px;
    margin-bottom: 18px;
}
.role-permission-toolbar button {
    border: 0;
    background: #eff6ff;
    color: #0054A6;
    border-radius: 6px;
    padding: 8px 12px;
    cursor: pointer;
    font-weight: 600;
    font-size: 12px;
}
.role-permission-toolbar span { font-size: 13px; color: #64748b; }
.permission-module {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    margin-bottom: 16px;
    overflow: hidden;
}
.permission-module-header {
    padding: 14px 18px;
    background: #f8fafc;
    border-bottom: 1px solid #edf0f4;
    font-weight: 700;
    display: flex;
    justify-content: space-between;
    gap: 10px;
}
.permission-module-body {
    display: grid;
    grid-template-columns: repeat(auto-fit,minmax(260px,1fr));
    gap: 0;
}
.permission-option {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    padding: 13px 16px;
    border-bottom: 1px solid #f1f5f9;
}
.permission-option input {
    width: 16px;
    height: 16px;
    margin-top: 2px;
    accent-color: #0054A6;
}
.permission-option strong {
    display: block;
    font-size: 13px;
    overflow-wrap: anywhere;
}
.permission-option small {
    display: block;
    color: #64748b;
    margin-top: 4px;
    line-height: 1.4;
}
.permission-save-bar {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin: 22px 0;
}
.permission-save {
    border: 0;
    background: #0054A6;
    color: #fff;
    padding: 11px 18px;
    border-radius: 7px;
    font-weight: 600;
    cursor: pointer;
}
.permission-cancel {
    color: #475569;
    text-decoration: none;
    padding: 10px;
    font-size: 14px;
}
.permission-empty {
    background: #fff;
    padding: 25px;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    color: #64748b;
}
</style>

<div class="role-permissions-page">
    <div class="role-permissions-header">
        <div>
            <h1>Manage Permissions</h1>
            <p>
                Configure access for
                <strong><?= $e($role['role_name'] ?? '') ?></strong>.
            </p>
        </div>

        <div class="role-permissions-actions">
            <a href="/roles">Back to Roles</a>
            <a href="/roles/<?= $roleId ?>">View Role</a>
        </div>
    </div>

    <?php if ($isSystemAdmin): ?>
        <div class="role-permissions-notice">
            The System Administrator role has unrestricted system access.
            Its permission assignments are protected from modification.
        </div>
    <?php endif; ?>

    <?php if (empty($permissionGroups)): ?>
        <div class="permission-empty">
            No permissions have been registered in the system yet.
        </div>
    <?php else: ?>

        <form
            method="POST"
            action="/roles/<?= $roleId ?>/permissions"
        >
            <?= \App\Helpers\Csrf::field() ?>

            <div class="role-permission-toolbar">
                <span>
                    Assigned permissions:
                    <strong id="selectedPermissionCount">
                        <?= count($assignedPermissionIds) ?>
                    </strong>
                </span>

                <?php if (!$isSystemAdmin): ?>
                    <div>
                        <button type="button" id="selectAllPermissions">
                            Select All
                        </button>

                        <button type="button" id="clearAllPermissions">
                            Clear All
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <?php foreach ($permissionGroups as $moduleName => $permissions): ?>
                <section class="permission-module">
                    <div class="permission-module-header">
                        <span>
                            <?= $e(ucwords(str_replace('_', ' ', (string) $moduleName))) ?>
                        </span>

                        <span>
                            <?= count($permissions) ?> permissions
                        </span>
                    </div>

                    <div class="permission-module-body">
                        <?php foreach ($permissions as $permission): ?>
                            <?php
                            $permissionId = (int) ($permission['permission_id'] ?? 0);

                            $checked = in_array(
                                $permissionId,
                                $assignedPermissionIds,
                                true
                            );
                            ?>

                            <label class="permission-option">
                                <input
                                    type="checkbox"
                                    name="permission_ids[]"
                                    value="<?= $permissionId ?>"
                                    class="permission-checkbox"
                                    <?= $checked ? 'checked' : '' ?>
                                    <?= $isSystemAdmin ? 'disabled' : '' ?>
                                >

                                <span>
                                    <strong>
                                        <?= $e($permission['permission_key'] ?? '') ?>
                                    </strong>

                                    <small>
                                        <?= $e($permission['description'] ?? 'No description provided.') ?>
                                    </small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>

            <div class="permission-save-bar">
                <?php if (!$isSystemAdmin): ?>
                    <button type="submit" class="permission-save">
                        Save Permissions
                    </button>
                <?php endif; ?>

                <a href="/roles/<?= $roleId ?>" class="permission-cancel">
                    Cancel
                </a>
            </div>
        </form>

    <?php endif; ?>
</div>

<?php if (!$isSystemAdmin && !empty($permissionGroups)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const checkboxes = Array.from(
        document.querySelectorAll('.permission-checkbox')
    );

    const countDisplay = document.getElementById(
        'selectedPermissionCount'
    );

    const selectAll = document.getElementById(
        'selectAllPermissions'
    );

    const clearAll = document.getElementById(
        'clearAllPermissions'
    );

    function updateCount() {
        const selected = checkboxes.filter(
            checkbox => checkbox.checked
        ).length;

        if (countDisplay) {
            countDisplay.textContent = selected;
        }
    }

    if (selectAll) {
        selectAll.addEventListener('click', function () {
            checkboxes.forEach(
                checkbox => checkbox.checked = true
            );

            updateCount();
        });
    }

    if (clearAll) {
        clearAll.addEventListener('click', function () {
            checkboxes.forEach(
                checkbox => checkbox.checked = false
            );

            updateCount();
        });
    }

    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', updateCount);
    });

    updateCount();
});
</script>
<?php endif; ?>
