<?php

declare(strict_types=1);

$role = $role ?? [];

$e = static fn ($value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$roleId = (int) ($role['role_id'] ?? 0);
$isSystemRole = (bool) ($role['is_system_role'] ?? false);
?>

<style>
.role-edit-page {
    max-width: 850px;
    color: #172033;
}

.role-edit-header {
    margin-bottom: 22px;
}

.role-edit-header h1 {
    margin: 0 0 6px;
    font-size: 24px;
}

.role-edit-header p {
    color: #64748b;
    margin: 0;
}

.role-edit-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 24px;
}

.role-edit-group {
    margin-bottom: 20px;
}

.role-edit-group label {
    display: block;
    font-weight: 600;
    font-size: 14px;
    margin-bottom: 8px;
}

.role-edit-group input,
.role-edit-group textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 11px 13px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font: inherit;
}

.role-edit-group textarea {
    min-height: 110px;
    resize: vertical;
}

.role-edit-notice {
    background: #fffbeb;
    border: 1px solid #fde68a;
    color: #92400e;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 18px;
    font-size: 13px;
}

.role-edit-actions {
    display: flex;
    gap: 10px;
    margin-top: 24px;
    flex-wrap: wrap;
}

.role-edit-submit,
.role-edit-cancel {
    padding: 10px 16px;
    border-radius: 7px;
    border: 0;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}

.role-edit-submit {
    background: #0054A6;
    color: #fff;
}

.role-edit-cancel {
    background: #f1f5f9;
    color: #334155;
}
</style>

<div class="role-edit-page">

    <div class="role-edit-header">
        <h1>Edit Role</h1>
        <p>Update the role's name and description.</p>
    </div>

    <div class="role-edit-card">

        <?php if ($isSystemRole): ?>
            <div class="role-edit-notice">
                This is a system role. Its identity is protected.
                You can update its description, but its role name cannot
                be changed.
            </div>
        <?php endif; ?>

        <form
            method="POST"
            action="/roles/<?= $roleId ?>/update"
        >

            <?= \App\Helpers\Csrf::field() ?>

            <div class="role-edit-group">
                <label for="role_name">Role Name *</label>

                <input
                    type="text"
                    id="role_name"
                    name="role_name"
                    maxlength="100"
                    value="<?= $e($role['role_name'] ?? '') ?>"
                    <?= $isSystemRole ? 'readonly' : '' ?>
                    required
                >
            </div>

            <div class="role-edit-group">
                <label for="description">Description</label>

                <textarea
                    id="description"
                    name="description"
                    maxlength="255"
                ><?= $e($role['description'] ?? '') ?></textarea>
            </div>

            <div class="role-edit-actions">

                <button
                    type="submit"
                    class="role-edit-submit"
                >
                    Save Changes
                </button>

                <a
                    href="/roles/<?= $roleId ?>"
                    class="role-edit-cancel"
                >
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>
