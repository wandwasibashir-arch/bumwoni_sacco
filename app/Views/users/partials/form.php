<?php

$user = $user ?? [];
$roles = $roles ?? [];
$isEdit = $isEdit ?? false;
$formAction = $formAction ?? '/users';

$selectedRoleIds = array_map(
    'intval',
    $user['role_ids'] ?? []
);

$roleDescriptions = [
    'System Administrator' =>
        'Full system configuration, user management, security settings and administration.',

    'SACCO Manager' =>
        'Oversees SACCO operations, staff activities and general management.',

    'Loan Officer' =>
        'Assesses loan applications, manages borrowers and handles loan approval workflows.',

    'Accountant' =>
        'Manages financial records, accounting activities, reports and cash oversight.',

    'Cashier' =>
        'Processes authorized cash transactions, deposits, withdrawals and repayments.',

    'Records Officer' =>
        'Manages member registration, borrower records and member information.',

    'Auditor' =>
        'Reviews authorized financial records, transactions and audit information.'
];

$roleIcons = [
    'System Administrator' => '⚙',
    'SACCO Manager' => '▦',
    'Loan Officer' => '▤',
    'Accountant' => '▥',
    'Cashier' => '▣',
    'Records Officer' => '▤',
    'Auditor' => '◉',
];

?>

<style>
.user-form-page {
    --uf-blue: #0054A6;
    --uf-magenta: #E6007E;
    --uf-green: #009639;
    --uf-dark: #172033;
    --uf-muted: #64748b;
    --uf-border: #e5eaf1;

    width: 100%;
    color: var(--uf-dark);
}

.user-form-page * {
    box-sizing: border-box;
}

/* Main form */

.user-form-page .uf-card {
    background: #fff;
    border: 1px solid var(--uf-border);
    border-radius: 11px;
    overflow: hidden;
}

.user-form-page .uf-section {
    padding: 23px;
    border-bottom: 1px solid var(--uf-border);
}

.user-form-page .uf-section:last-of-type {
    border-bottom: 0;
}

.user-form-page .uf-section-heading {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 21px;
}

.user-form-page .uf-section-number {
    width: 34px;
    height: 34px;
    min-width: 34px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #eaf3ff;
    color: var(--uf-blue);
    border-radius: 9px;
    font-size: 13px;
    font-weight: 800;
}

.user-form-page .uf-section-heading h3 {
    margin: 0 0 5px;
    font-size: 14px;
    font-weight: 750;
}

.user-form-page .uf-section-heading p {
    margin: 0;
    color: var(--uf-muted);
    font-size: 11px;
    line-height: 1.6;
}

/* Fields */

.user-form-page .uf-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.user-form-page .uf-field label {
    display: block;
    margin-bottom: 7px;
    color: #475569;
    font-size: 11px;
    font-weight: 700;
}

.user-form-page .uf-required {
    color: #dc2626;
}

.user-form-page .uf-field input {
    display: block;
    width: 100%;
    height: 43px;
    padding: 0 12px;
    border: 1px solid #dce3ed;
    border-radius: 7px;
    outline: none;
    background: #fff;
    color: var(--uf-dark);
    font-family: inherit;
    font-size: 12px;
    transition: 0.2s ease;
}

.user-form-page .uf-field input:focus {
    border-color: var(--uf-blue);
    box-shadow: 0 0 0 3px rgba(0, 84, 166, 0.09);
}

.user-form-page .uf-field small {
    display: block;
    margin-top: 7px;
    color: var(--uf-muted);
    font-size: 10px;
    line-height: 1.5;
}

/* Role selection header */

.user-form-page .uf-role-section {
    background: #fcfdff;
}

.user-form-page .uf-role-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 17px;
}

.user-form-page .uf-role-toolbar h4 {
    margin: 0 0 5px;
    color: var(--uf-dark);
    font-size: 13px;
    font-weight: 750;
}

.user-form-page .uf-role-toolbar p {
    margin: 0;
    color: var(--uf-muted);
    font-size: 11px;
}

.user-form-page .uf-role-counter {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 11px;
    border-radius: 20px;
    background: #eaf3ff;
    color: var(--uf-blue);
    font-size: 11px;
    font-weight: 750;
    white-space: nowrap;
}

/* Role cards */

.user-form-page .uf-role-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 13px;
}

.user-form-page .uf-role-option {
    position: relative;
    display: flex;
    align-items: flex-start;
    gap: 12px;
    min-width: 0;
    min-height: 112px;
    padding: 16px;
    background: #fff;
    border: 1px solid #dfe6ef;
    border-radius: 9px;
    cursor: pointer;
    transition: border-color 0.2s ease, background 0.2s ease,
                box-shadow 0.2s ease, transform 0.2s ease;
}

.user-form-page .uf-role-option:hover {
    border-color: #8bb6df;
    background: #f8fbff;
    transform: translateY(-1px);
}

.user-form-page .uf-role-option.selected {
    border: 1.5px solid var(--uf-blue);
    background: #f0f7ff;
    box-shadow: 0 0 0 2px rgba(0, 84, 166, 0.06);
}

.user-form-page .uf-role-option input {
    width: 17px;
    height: 17px;
    min-width: 17px;
    margin: 3px 0 0;
    accent-color: var(--uf-blue);
    cursor: pointer;
}

.user-form-page .uf-role-icon {
    width: 38px;
    height: 38px;
    min-width: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #eef4fb;
    border-radius: 9px;
    color: var(--uf-blue);
    font-size: 17px;
}

.user-form-page .uf-role-option.selected .uf-role-icon {
    background: var(--uf-blue);
    color: #fff;
}

.user-form-page .uf-role-content {
    flex: 1;
    min-width: 0;
}

.user-form-page .uf-role-content strong {
    display: block;
    margin-bottom: 6px;
    color: var(--uf-dark);
    font-size: 12px;
    font-weight: 750;
}

.user-form-page .uf-role-content small {
    display: block;
    color: var(--uf-muted);
    font-size: 10px;
    line-height: 1.6;
}

.user-form-page .uf-role-check {
    display: none;
    position: absolute;
    top: 9px;
    right: 10px;
    color: var(--uf-green);
    font-size: 12px;
    font-weight: 800;
}

.user-form-page .uf-role-option.selected .uf-role-check {
    display: block;
}

/* Selection information */

.user-form-page .uf-role-notice {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 13px;
    margin-top: 16px;
    background: #fff9e5;
    border: 1px solid #f5e4a4;
    border-radius: 8px;
    color: #805d00;
    font-size: 11px;
    line-height: 1.7;
}

.user-form-page .uf-role-notice strong {
    display: block;
    margin-bottom: 2px;
}

/* Actions */

.user-form-page .uf-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
    padding: 18px 23px;
    background: #fafbfd;
    border-top: 1px solid var(--uf-border);
}

.user-form-page .uf-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 41px;
    padding: 10px 17px;
    border-radius: 7px;
    border: 1px solid transparent;
    text-decoration: none;
    font-family: inherit;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: 0.2s ease;
}

.user-form-page .uf-btn:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}

.user-form-page .uf-btn-light {
    color: var(--uf-dark);
    background: #fff;
    border-color: var(--uf-border);
}

.user-form-page .uf-btn-primary {
    color: #fff;
    background: var(--uf-blue);
}

/* Responsive */

@media (max-width: 750px) {
    .user-form-page .uf-role-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 550px) {
    .user-form-page .uf-section {
        padding: 17px;
    }

    .user-form-page .uf-grid {
        grid-template-columns: 1fr;
        gap: 14px;
    }

    .user-form-page .uf-actions {
        padding: 15px;
    }

    .user-form-page .uf-actions .uf-btn {
        flex: 1;
    }

    .user-form-page .uf-role-option {
        min-height: 100px;
    }
}
</style>

<div class="user-form-page">

    <form method="POST"
          action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>"
          class="uf-card"
          id="userManagementForm">

        <?= \App\Helpers\Csrf::field() ?>

        <!-- Section 1: Personal information -->
        <section class="uf-section">

            <div class="uf-section-heading">
                <div class="uf-section-number">01</div>

                <div>
                    <h3>Personal & Login Information</h3>
                    <p>
                        Enter the staff member's personal details
                        and system login credentials.
                    </p>
                </div>
            </div>

            <div class="uf-grid">

                <div class="uf-field">
                    <label for="full_name">
                        Full Name <span class="uf-required">*</span>
                    </label>

                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        maxlength="160"
                        value="<?= htmlspecialchars(
                            (string) ($user['full_name'] ?? ''),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        placeholder="Enter full name"
                        autocomplete="name"
                        required
                    >
                </div>

                <div class="uf-field">
                    <label for="username">
                        Username <span class="uf-required">*</span>
                    </label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        maxlength="60"
                        value="<?= htmlspecialchars(
                            (string) ($user['username'] ?? ''),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        placeholder="Enter login username"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="uf-field">
                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="190"
                        value="<?= htmlspecialchars(
                            (string) ($user['email'] ?? ''),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        placeholder="example@email.com"
                        autocomplete="email"
                    >
                </div>

                <div class="uf-field">
                    <label for="phone">Phone Number</label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        maxlength="30"
                        value="<?= htmlspecialchars(
                            (string) ($user['phone'] ?? ''),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        placeholder="Enter phone number"
                        autocomplete="tel"
                    >
                </div>

                <?php if (!$isEdit): ?>

                    <div class="uf-field">
                        <label for="password">
                            Initial Password <span class="uf-required">*</span>
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            minlength="10"
                            autocomplete="new-password"
                            placeholder="Enter initial password"
                            required
                        >

                        <small>
                            Minimum 10 characters. The user must change
                            this password at their first login.
                        </small>
                    </div>

                <?php endif; ?>

            </div>

        </section>

        <!-- Section 2: System roles -->
        <section class="uf-section uf-role-section">

            <div class="uf-section-heading">

                <div class="uf-section-number">02</div>

                <div>
                    <h3>System Roles & Access Control</h3>

                    <p>
                        Select the responsibilities this staff member
                        will perform within Bumwoni SACCO.
                    </p>
                </div>

            </div>

            <div class="uf-role-toolbar">

                <div>
                    <h4>Available System Roles</h4>

                    <p>
                        Select one or more roles where appropriate.
                    </p>
                </div>

                <div class="uf-role-counter" id="selectedRoleCounter"
                     aria-live="polite">
                    0 roles selected
                </div>

            </div>

            <div class="uf-role-grid" id="systemRoleGrid">

                <?php foreach ($roles as $role): ?>

                    <?php
                    $roleId = (int) $role['role_id'];
                    $roleName = (string) $role['role_name'];

                    $description = trim(
                        (string) ($role['description'] ?? '')
                    );

                    if ($description === '') {
                        $description = $roleDescriptions[$roleName]
                            ?? 'Access to authorized SACCO system functions associated with this role.';
                    }

                    $icon = $roleIcons[$roleName] ?? '♙';

                    $isSelected = in_array(
                        $roleId,
                        $selectedRoleIds,
                        true
                    );
                    ?>

                    <label class="uf-role-option <?= $isSelected ? 'selected' : '' ?>">

                        <input
                            type="checkbox"
                            name="role_ids[]"
                            value="<?= $roleId ?>"
                            <?= $isSelected ? 'checked' : '' ?>
                        >

                        <span class="uf-role-icon">
                            <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>
                        </span>

                        <span class="uf-role-content">

                            <strong>
                                <?= htmlspecialchars(
                                    $roleName,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </strong>

                            <small>
                                <?= htmlspecialchars(
                                    $description,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </small>

                        </span>

                        <span class="uf-role-check">✓</span>

                    </label>

                <?php endforeach; ?>

            </div>

            <?php if (empty($roles)): ?>

                <div class="uf-role-notice">
                    <span>⚠</span>

                    <div>
                        <strong>No system roles available</strong>
                        No roles were returned from the database.
                        Please configure system roles before creating users.
                    </div>
                </div>

            <?php else: ?>

                <div class="uf-role-notice">
                    <span>ⓘ</span>

                    <div>
                        <strong>Important: Role assignment controls access</strong>

                        Each role provides a predefined set of permissions.
                        Assign only the roles necessary for the staff member's
                        responsibilities. Multiple roles combine their
                        granted permissions.
                    </div>
                </div>

            <?php endif; ?>

        </section>

        <!-- Form actions -->
        <div class="uf-actions">

            <a href="/users" class="uf-btn uf-btn-light">
                Cancel
            </a>

            <button
                type="submit"
                class="uf-btn uf-btn-primary"
                <?= empty($roles) ? 'disabled' : '' ?>
            >
                <?= $isEdit ? 'Save Changes' : 'Create System User' ?>
            </button>

        </div>

    </form>

</div>

<script>
(function () {
    const grid = document.getElementById('systemRoleGrid');
    const counter = document.getElementById('selectedRoleCounter');

    if (!grid || !counter) {
        return;
    }

    const checkboxes = grid.querySelectorAll(
        'input[type="checkbox"][name="role_ids[]"]'
    );

    function updateRoleSelection() {
        let selected = 0;

        checkboxes.forEach(function (checkbox) {
            const card = checkbox.closest('.uf-role-option');

            if (checkbox.checked) {
                selected++;
                card.classList.add('selected');
            } else {
                card.classList.remove('selected');
            }
        });

        counter.textContent = selected +
            (selected === 1 ? ' role selected' : ' roles selected');
    }

    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', updateRoleSelection);
    });

    updateRoleSelection();
})();
</script>
