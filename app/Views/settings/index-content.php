<?php

declare(strict_types=1);

$settings = $settings ?? [];

$e = static fn($value): string =>
    htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$get = static fn(string $key, string $default = ''): string =>
    (string) ($settings[$key] ?? $default);
?>

<style>
.system-settings-page {
    color: #172033;
}

.system-settings-page .settings-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

.system-settings-page .settings-header h2 {
    margin: 0 0 5px;
    font-size: 23px;
    font-weight: 750;
}

.system-settings-page .settings-header p {
    margin: 0;
    color: #64748b;
    font-size: 13px;
}

.system-settings-page .settings-section {
    background: #fff;
    border: 1px solid #e5eaf1;
    border-radius: 12px;
    margin-bottom: 20px;
    overflow: hidden;
}

.system-settings-page .section-heading {
    padding: 17px 20px;
    border-bottom: 1px solid #edf0f5;
    display: flex;
    align-items: center;
    gap: 12px;
}

.system-settings-page .section-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: grid;
    place-items: center;
    background: #fff0f7;
    color: #E6007E;
    font-size: 17px;
    font-weight: 800;
}

.system-settings-page .section-heading h3 {
    margin: 0;
    font-size: 15px;
    font-weight: 750;
}

.system-settings-page .section-heading p {
    margin: 4px 0 0;
    font-size: 12px;
    color: #718096;
}

.system-settings-page .section-body {
    padding: 20px;
}

.system-settings-page .settings-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.system-settings-page .field {
    min-width: 0;
}

.system-settings-page .field.full {
    grid-column: 1 / -1;
}

.system-settings-page .field label {
    display: block;
    margin-bottom: 7px;
    color: #344054;
    font-size: 12px;
    font-weight: 700;
}

.system-settings-page .field input,
.system-settings-page .field select,
.system-settings-page .field textarea {
    width: 100%;
    min-height: 42px;
    padding: 10px 12px;
    border: 1px solid #d9e0e9;
    border-radius: 8px;
    background: #fff;
    color: #172033;
    font-size: 13px;
    outline: none;
    box-sizing: border-box;
}

.system-settings-page .field textarea {
    min-height: 85px;
    resize: vertical;
}

.system-settings-page .field input:focus,
.system-settings-page .field select:focus,
.system-settings-page .field textarea:focus {
    border-color: #0054A6;
    box-shadow: 0 0 0 3px rgba(0,84,166,.09);
}

.system-settings-page .field small {
    display: block;
    margin-top: 5px;
    color: #8993a3;
    font-size: 11px;
}

.system-settings-page .logo-preview {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-top: 10px;
    padding: 12px;
    border: 1px dashed #d9e0e9;
    border-radius: 9px;
    background: #fafbfc;
}

.system-settings-page .logo-preview img {
    max-width: 75px;
    max-height: 65px;
    object-fit: contain;
}

.system-settings-page .settings-actions {
    position: sticky;
    bottom: 0;
    z-index: 5;
    display: flex;
    justify-content: flex-end;
    padding: 14px 0;
    background: rgba(248,250,252,.96);
    border-top: 1px solid #e5eaf1;
    backdrop-filter: blur(8px);
}

.system-settings-page .save-button {
    border: 0;
    border-radius: 8px;
    padding: 12px 22px;
    background: #0054A6;
    color: #fff;
    font-weight: 750;
    font-size: 13px;
    cursor: pointer;
}

.system-settings-page .save-button:hover {
    background: #003f80;
}

.system-settings-page .notice {
    padding: 12px 15px;
    border-radius: 8px;
    background: #eff6ff;
    color: #174a7c;
    border: 1px solid #d5e7fa;
    font-size: 12px;
    margin-bottom: 18px;
}

@media(max-width: 700px) {
    .system-settings-page .settings-grid {
        grid-template-columns: 1fr;
    }

    .system-settings-page .field.full {
        grid-column: auto;
    }

    .system-settings-page .section-body {
        padding: 15px;
    }
}
</style>

<div class="system-settings-page">

    <div class="settings-header">
        <div>
            <h2>System Settings</h2>
            <p>Configure the general operation and identity of Bumwoni SACCO.</p>
        </div>
    </div>

    <div class="notice">
        Changes made here affect system-wide display preferences and receipt
        information. They do not automatically modify existing loans,
        savings accounts or financial transactions.
    </div>

    <form method="POST" action="/settings">

        <?= \App\Helpers\Csrf::field() ?>

        <!-- GENERAL SETTINGS -->
        <section class="settings-section">

            <div class="section-heading">
                <div class="section-icon">G</div>
                <div>
                    <h3>General Settings</h3>
                    <p>Application identity, currency and regional preferences.</p>
                </div>
            </div>

            <div class="section-body">
                <div class="settings-grid">

                    <div class="field">
                        <label for="app_name">Application Name</label>
                        <input
                            type="text"
                            id="app_name"
                            name="settings[app_name]"
                            value="<?= $e($get('app_name', 'Bumwoni SACCO')) ?>"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="currency_code">Currency Code</label>
                        <select id="currency_code" name="settings[currency_code]">
                            <option value="UGX" <?= $get('currency_code', 'UGX') === 'UGX' ? 'selected' : '' ?>>UGX - Uganda Shillings</option>
                            <option value="USD" <?= $get('currency_code') === 'USD' ? 'selected' : '' ?>>USD - US Dollar</option>
                            <option value="KES" <?= $get('currency_code') === 'KES' ? 'selected' : '' ?>>KES - Kenya Shillings</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="currency_symbol">Currency Display Symbol</label>
                        <input
                            type="text"
                            id="currency_symbol"
                            name="settings[currency_symbol]"
                            value="<?= $e($get('currency_symbol', 'UGX')) ?>"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="date_format">Date Format</label>
                        <select id="date_format" name="settings[date_format]">
                            <option value="d/m/Y" <?= $get('date_format', 'd/m/Y') === 'd/m/Y' ? 'selected' : '' ?>>DD/MM/YYYY</option>
                            <option value="Y-m-d" <?= $get('date_format') === 'Y-m-d' ? 'selected' : '' ?>>YYYY-MM-DD</option>
                            <option value="m/d/Y" <?= $get('date_format') === 'm/d/Y' ? 'selected' : '' ?>>MM/DD/YYYY</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="timezone">System Timezone</label>
                        <input
                            type="text"
                            id="timezone"
                            name="settings[timezone]"
                            value="<?= $e($get('timezone', 'Africa/Kampala')) ?>"
                            required
                        >
                        <small>Recommended: Africa/Kampala</small>
                    </div>

                </div>
            </div>
        </section>

        <!-- ORGANIZATION DETAILS -->
        <section class="settings-section">

            <div class="section-heading">
                <div class="section-icon">O</div>
                <div>
                    <h3>Organization Details</h3>
                    <p>Official SACCO information used in the application and receipts.</p>
                </div>
            </div>

            <div class="section-body">
                <div class="settings-grid">

                    <div class="field full">
                        <label for="organization_name">Registered Organization Name</label>
                        <input
                            type="text"
                            id="organization_name"
                            name="settings[organization_name]"
                            value="<?= $e($get('organization_name', 'BUMWONI CO-OPERATIVE SAVING AND CREDIT SOCIETY LTD')) ?>"
                            required
                        >
                    </div>

                    <div class="field full">
                        <label for="organization_address">Postal Address</label>
                        <input
                            type="text"
                            id="organization_address"
                            name="settings[organization_address]"
                            value="<?= $e($get('organization_address', 'P.O.BOX 335, Mbale, Uganda')) ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="organization_phone">Primary Telephone</label>
                        <input
                            type="text"
                            id="organization_phone"
                            name="settings[organization_phone]"
                            value="<?= $e($get('organization_phone')) ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="organization_phone_2">Alternative Telephone</label>
                        <input
                            type="text"
                            id="organization_phone_2"
                            name="settings[organization_phone_2]"
                            value="<?= $e($get('organization_phone_2')) ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="organization_email">Official Email</label>
                        <input
                            type="email"
                            id="organization_email"
                            name="settings[organization_email]"
                            value="<?= $e($get('organization_email')) ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="organization_logo">Logo Path</label>
                        <input
                            type="text"
                            id="organization_logo"
                            name="settings[organization_logo]"
                            value="<?= $e($get('organization_logo', '/assets/images/logo.png')) ?>"
                        >
                        <small>Path to the existing SACCO logo.</small>

                        <div class="logo-preview">
                            <img
                                src="<?= $e($get('organization_logo', '/assets/images/logo.png')) ?>"
                                alt="SACCO logo preview"
                                onerror="this.style.display='none'"
                            >
                            <span>Current organization logo</span>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- RECEIPT SETTINGS -->
        <section class="settings-section">

            <div class="section-heading">
                <div class="section-icon">R</div>
                <div>
                    <h3>Receipt Settings</h3>
                    <p>Configure the information displayed on printed payment receipts.</p>
                </div>
            </div>

            <div class="section-body">
                <div class="settings-grid">

                    <div class="field">
                        <label for="receipt_title">Receipt Heading</label>
                        <input
                            type="text"
                            id="receipt_title"
                            name="settings[receipt_title]"
                            value="<?= $e($get('receipt_title', 'OFFICIAL PAYMENT RECEIPT')) ?>"
                        >
                    </div>

                    <div class="field">
                        <label for="receipt_paper_width">Thermal Paper Width</label>
                        <select
                            id="receipt_paper_width"
                            name="settings[receipt_paper_width]"
                        >
                            <option value="58" <?= $get('receipt_paper_width', '80') === '58' ? 'selected' : '' ?>>58mm</option>
                            <option value="80" <?= $get('receipt_paper_width', '80') === '80' ? 'selected' : '' ?>>80mm</option>
                        </select>
                    </div>

                    <div class="field full">
                        <label for="receipt_footer">Receipt Footer Message</label>
                        <textarea
                            id="receipt_footer"
                            name="settings[receipt_footer]"
                        ><?= $e($get('receipt_footer', 'Thank you for banking with Bumwoni SACCO.')) ?></textarea>
                    </div>

                </div>
            </div>
        </section>

        <div class="settings-actions">
            <button type="submit" class="save-button">
                Save System Settings
            </button>
        </div>

    </form>
</div>
