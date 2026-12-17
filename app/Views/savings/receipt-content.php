<?php

declare(strict_types=1);

use App\Helpers\Settings;

if (!function_exists('savingsReceiptEscape')) {
    function savingsReceiptEscape($value): string
    {
        return htmlspecialchars(
            (string) ($value ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

$receiptType = strtoupper((string) ($receipt['receipt_type'] ?? 'PAYMENT'));
$isDeposit = stripos($receiptType, 'DEPOSIT') !== false;

$transactionLabel = $isDeposit
    ? 'SAVINGS DEPOSIT'
    : 'SAVINGS WITHDRAWAL';

/*
|--------------------------------------------------------------------------
| DATABASE-BACKED ORGANIZATION SETTINGS
|--------------------------------------------------------------------------
*/

$organizationName = Settings::organizationName();

$organizationAddress = Settings::get(
    'organization_address',
    'P.O.BOX 335, Mbale, Uganda'
);

$phone1 = Settings::get('organization_phone', '0775672293');
$phone2 = Settings::get('organization_phone_2', '0777460983');

$phoneNumbers = array_filter([$phone1, $phone2]);
$telephone = implode(' / ', $phoneNumbers);

$logo = Settings::logo();

$receiptTitle = Settings::get(
    'receipt_title',
    'OFFICIAL PAYMENT RECEIPT'
);

$receiptFooter = Settings::get(
    'receipt_footer',
    'Thank you for banking with Bumwoni SACCO.'
);

$paperWidth = Settings::get('receipt_paper_width', '80');
$paperWidth = in_array($paperWidth, ['58', '80'], true)
    ? (int) $paperWidth
    : 80;

$contentWidth = $paperWidth - 4;

$currency = Settings::currencySymbol();

/*
|--------------------------------------------------------------------------
| DATE AND AMOUNT FORMATTING
|--------------------------------------------------------------------------
*/

$issuedAt = $receipt['issued_at'] ?? null;

try {
    $dateObject = $issuedAt
        ? new DateTimeImmutable((string) $issuedAt)
        : new DateTimeImmutable();

    $formattedDate = $dateObject->format(
        Settings::dateFormat() . ' H:i:s'
    );
} catch (Throwable) {
    $formattedDate = (string) $issuedAt;
}

$amount = Settings::money($receipt['amount'] ?? 0);
$balanceBefore = Settings::money($receipt['balance_before'] ?? 0);
$balanceAfter = Settings::money($receipt['balance_after'] ?? 0);

?>

<div class="receipt-container">

    <div class="receipt">

        <!-- OFFICIAL SACCO HEADER -->
        <div class="receipt-header">

            <div class="receipt-branding">

                <div class="receipt-logo-container">
                    <img
                        src="<?= savingsReceiptEscape($logo) ?>"
                        alt="<?= savingsReceiptEscape($organizationName) ?> Logo"
                        class="receipt-logo"
                        onerror="this.onerror=null;this.src='/assets/images/logo.png';"
                    >
                </div>

                <div class="receipt-organization">

                    <h2>
                        <?= savingsReceiptEscape($organizationName) ?>
                    </h2>

                    <p>
                        <?= savingsReceiptEscape($organizationAddress) ?>
                    </p>

                    <?php if ($telephone !== ''): ?>
                        <p>
                            TEL: <?= savingsReceiptEscape($telephone) ?>
                        </p>
                    <?php endif; ?>

                    <?php
                    $email = Settings::get('organization_email', '');
                    ?>

                    <?php if ($email !== ''): ?>
                        <p>
                            EMAIL: <?= savingsReceiptEscape($email) ?>
                        </p>
                    <?php endif; ?>

                </div>

            </div>

            <div class="receipt-divider"></div>

            <h3><?= savingsReceiptEscape($receiptTitle) ?></h3>

            <span class="receipt-type">
                <?= savingsReceiptEscape($transactionLabel) ?>
            </span>

        </div>

        <!-- RECEIPT DETAILS -->
        <div class="receipt-section">

            <div class="receipt-row">
                <span>Receipt No.</span>
                <strong>
                    <?= savingsReceiptEscape($receipt['receipt_number'] ?? '') ?>
                </strong>
            </div>

            <div class="receipt-row">
                <span>Date &amp; Time</span>
                <strong>
                    <?= savingsReceiptEscape($formattedDate) ?>
                </strong>
            </div>

            <div class="receipt-row">
                <span>Member Name</span>
                <strong>
                    <?= savingsReceiptEscape($receipt['issued_to_name'] ?? '') ?>
                </strong>
            </div>

            <div class="receipt-row">
                <span>Membership No.</span>
                <strong>
                    <?= savingsReceiptEscape($receipt['membership_number'] ?? '') ?>
                </strong>
            </div>

            <div class="receipt-row">
                <span>Account No.</span>
                <strong>
                    <?= savingsReceiptEscape($receipt['account_number'] ?? '') ?>
                </strong>
            </div>

        </div>

        <div class="receipt-divider"></div>

        <!-- TRANSACTION DETAILS -->
        <div class="receipt-section">

            <h4>TRANSACTION DETAILS</h4>

            <div class="receipt-row">
                <span>Transaction Type</span>
                <strong>
                    <?= savingsReceiptEscape($receipt['receipt_type'] ?? '') ?>
                </strong>
            </div>

            <div class="receipt-row">
                <span>Transaction Ref.</span>
                <strong>
                    <?= savingsReceiptEscape($receipt['transaction_reference'] ?? '') ?>
                </strong>
            </div>

            <div class="receipt-row">
                <span>Payment Method</span>
                <strong>
                    <?= savingsReceiptEscape($receipt['payment_method'] ?? '') ?>
                </strong>
            </div>

            <?php if (!empty($receipt['external_reference'])): ?>
                <div class="receipt-row">
                    <span>External Ref.</span>
                    <strong>
                        <?= savingsReceiptEscape($receipt['external_reference']) ?>
                    </strong>
                </div>
            <?php endif; ?>

        </div>

        <div class="receipt-divider"></div>

        <!-- TRANSACTION AMOUNT -->
        <div class="receipt-amount">

            <span>
                <?= $isDeposit ? 'AMOUNT RECEIVED' : 'AMOUNT WITHDRAWN' ?>
            </span>

            <strong><?= savingsReceiptEscape($amount) ?></strong>

        </div>

        <!-- ACCOUNT BALANCES -->
        <div class="receipt-section">

            <div class="receipt-row">
                <span>Balance Before</span>
                <strong><?= savingsReceiptEscape($balanceBefore) ?></strong>
            </div>

            <div class="receipt-row">
                <span>Balance After</span>
                <strong><?= savingsReceiptEscape($balanceAfter) ?></strong>
            </div>

        </div>

        <div class="receipt-divider"></div>

        <!-- CASHIER INFORMATION -->
        <div class="receipt-section">

            <div class="receipt-row">
                <span>Served By</span>
                <strong>
                    <?= savingsReceiptEscape($receipt['issued_by_name'] ?? '') ?>
                </strong>
            </div>

        </div>

        <!-- SIGNATURE -->
        <div class="receipt-signature">
            <p>Authorized Signature</p>
            <div></div>
        </div>

        <!-- RECEIPT FOOTER -->
        <div class="receipt-bottom">

            <strong>THANK YOU!</strong>

            <p><?= savingsReceiptEscape($receiptFooter) ?></p>

        </div>

    </div>

    <!-- SCREEN ACTIONS -->
    <div class="receipt-actions">

        <button type="button" class="btn-primary" onclick="window.print()">
            Print Receipt
        </button>

        <a href="/savings" class="btn-light">
            Savings Accounts
        </a>

    </div>

</div>

<style>
.receipt-container {
    max-width: 520px;
    margin: 20px auto;
}

.receipt {
    width: 100%;
    box-sizing: border-box;
    background: #fff;
    color: #111;
    border: 1px solid #ddd;
    padding: 20px;
    font-family: Arial, sans-serif;
    box-shadow: 0 3px 15px rgba(0,0,0,.06);
}

.receipt-header {
    width: 100%;
}

.receipt-branding {
    display: flex;
    align-items: center;
    gap: 9px;
    width: 100%;
}

.receipt-logo-container {
    flex: 0 0 75px;
    display: flex;
    justify-content: center;
    align-items: center;
}

.receipt-logo {
    width: 75px;
    height: 75px;
    object-fit: contain;
}

.receipt-organization {
    flex: 1;
    min-width: 0;
    text-align: left;
}

.receipt-organization h2 {
    color: #0054A6;
    font-size: 13px;
    line-height: 1.3;
    font-weight: 800;
    margin: 0 0 5px;
}

.receipt-organization p {
    font-size: 9px;
    line-height: 1.4;
    margin: 2px 0;
    color: #111;
    overflow-wrap: anywhere;
}

.receipt-header h3 {
    font-size: 14px;
    text-align: center;
    margin: 12px 0 7px;
    color: #0054A6;
    letter-spacing: .5px;
}

.receipt-type {
    display: block;
    text-align: center;
    font-size: 10px;
    font-weight: bold;
    margin: 5px auto;
}

.receipt-divider {
    border-top: 1px dashed #777;
    margin: 12px 0;
}

.receipt-section {
    margin: 12px 0;
}

.receipt-section h4 {
    font-size: 10px;
    color: #0054A6;
    margin: 0 0 9px;
}

.receipt-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 8px;
    margin: 8px 0;
    font-size: 10px;
    line-height: 1.4;
}

.receipt-row span {
    color: #444;
    flex: 0 0 40%;
}

.receipt-row strong {
    flex: 1;
    text-align: right;
    overflow-wrap: anywhere;
    font-weight: bold;
}

.receipt-amount {
    text-align: center;
    margin: 14px 0;
    padding: 11px 5px;
    border-top: 1px dashed #777;
    border-bottom: 1px dashed #777;
}

.receipt-amount span {
    display: block;
    font-size: 10px;
    font-weight: bold;
    margin-bottom: 6px;
}

.receipt-amount strong {
    display: block;
    font-size: 17px;
    color: #111;
}

.receipt-signature {
    margin-top: 18px;
}

.receipt-signature p {
    font-size: 9px;
    margin: 0;
}

.receipt-signature div {
    width: 55%;
    border-bottom: 1px solid #777;
    margin-top: 20px;
}

.receipt-bottom {
    text-align: center;
    margin-top: 17px;
    padding-top: 10px;
    border-top: 1px dashed #777;
}

.receipt-bottom strong {
    font-size: 12px;
}

.receipt-bottom p {
    font-size: 9px;
    margin: 5px 0;
    line-height: 1.4;
}

.receipt-actions {
    display: flex;
    gap: 10px;
    margin-top: 15px;
}

.receipt-actions a,
.receipt-actions button {
    flex: 1;
    text-align: center;
}

/* THERMAL PRINTING */

@media print {

    * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    html,
    body {
        width: <?= $paperWidth ?>mm !important;
        min-width: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        background: #fff !important;
    }

    body * {
        visibility: hidden !important;
    }

    .receipt,
    .receipt * {
        visibility: visible !important;
    }

    .receipt-container {
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        width: <?= $contentWidth ?>mm !important;
        max-width: <?= $contentWidth ?>mm !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .receipt {
        width: <?= $contentWidth ?>mm !important;
        max-width: <?= $contentWidth ?>mm !important;
        box-sizing: border-box !important;
        padding: 2mm !important;
        margin: 0 !important;
        border: none !important;
        box-shadow: none !important;
        font-family: Arial, sans-serif !important;
    }

    .receipt-branding {
        gap: 2mm;
    }

    .receipt-logo-container {
        flex-basis: 17mm;
    }

    .receipt-logo {
        width: 17mm;
        height: 17mm;
    }

    .receipt-organization h2 {
        font-size: 9pt;
    }

    .receipt-organization p {
        font-size: 6.5pt;
    }

    .receipt-header h3 {
        font-size: 10pt;
    }

    .receipt-row {
        font-size: 8pt;
        margin: 2mm 0;
    }

    .receipt-amount strong {
        font-size: 13pt;
    }

    .receipt-actions {
        display: none !important;
    }

    @page {
        size: <?= $paperWidth ?>mm auto;
        margin: 0;
    }
}
</style>
