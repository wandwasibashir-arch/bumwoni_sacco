<?php

declare(strict_types=1);

$e = static fn ($value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);
?>

<style>
.role-form-page { max-width: 850px; color: #172033; }
.role-form-header { margin-bottom: 22px; }
.role-form-header h1 { margin: 0 0 6px; font-size: 24px; }
.role-form-header p { color: #64748b; margin: 0; }
.role-form-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 24px;
}
.role-form-group { margin-bottom: 20px; }
.role-form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    font-size: 14px;
}
.role-form-group input,
.role-form-group textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 11px 13px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font: inherit;
}
.role-form-group textarea { min-height: 110px; resize: vertical; }
.role-form-help { font-size: 12px; color: #64748b; margin-top: 6px; }
.role-form-actions {
    display: flex;
    gap: 10px;
    align-items: center;
    margin-top: 24px;
}
.role-submit, .role-cancel {
    display: inline-block;
    padding: 10px 16px;
    border-radius: 7px;
    text-decoration: none;
    border: 0;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
}
.role-submit { background: #0054A6; color: #fff; }
.role-cancel { background: #f1f5f9; color: #334155; }
</style>

<div class="role-form-page">
    <div class="role-form-header">
        <h1>Create Role</h1>
        <p>Create a role and assign its permissions after saving.</p>
    </div>

    <div class="role-form-card">
        <form method="POST" action="/roles">
            <?= \App\Helpers\Csrf::field() ?>

            <div class="role-form-group">
                <label for="role_name">Role Name *</label>

                <input
                    type="text"
                    id="role_name"
                    name="role_name"
                    maxlength="100"
                    placeholder="e.g. Internal Control Officer"
                    required
                >

                <div class="role-form-help">
                    Enter a unique name for this role.
                </div>
            </div>

            <div class="role-form-group">
                <label for="description">Description</label>

                <textarea
                    id="description"
                    name="description"
                    maxlength="255"
                    placeholder="Describe the responsibilities of this role."
                ></textarea>
            </div>

            <div class="role-form-actions">
                <button type="submit" class="role-submit">
                    Create Role
                </button>

                <a href="/roles" class="role-cancel">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
