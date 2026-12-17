<?php

declare(strict_types=1);

use App\Helpers\Settings;

$e = static fn ($v): string => htmlspecialchars(
    (string) ($v ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$money = static fn ($v): string => Settings::money((float) ($v ?? 0));

$borrowerName = trim((string) (
    $receipt['borrower_name']
    ?? $receipt['issued_to_name']
    ?? ''
));

$borrowerPhone = trim((string) (
    $receipt['borrower_phone']
    ?? $receipt['issued_to_phone']
    ?? ''
));

$receiptDate = !empty($receipt['issued_at'])
    ? date(Settings::dateFormat() . ' H:i', strtotime($receipt['issued_at']))
    : '';

$paymentMethod = str_replace(
    '_',
    ' ',
    (string) ($receipt['payment_method'] ?? '')
);

$receiptNumber = $receipt['receipt_number'] ?? '';
$loanNumber = $receipt['loan_number'] ?? '';
$transactionReference = $receipt['transaction_reference'] ?? '';
$servedBy = $receipt['served_by'] ?? '';

// Payment allocation details
$interestPaid = (float) ($receipt['interest_paid'] ?? 0);
$principalPaid = (float) ($receipt['principal_paid'] ?? 0);
$amountReceived = (float) ($receipt['amount'] ?? 0);

// System settings
$organizationName = Settings::organizationName();
$organizationAddress = Settings::get('organization_address', 'P.O.BOX 335, Mbale, Uganda');
$phone1 = Settings::get('organization_phone', '');
$phone2 = Settings::get('organization_phone_2', '');
$telephone = implode(' / ', array_filter([$phone1, $phone2]));

$logo = Settings::logo();
$receiptTitle = Settings::get('receipt_title', 'OFFICIAL PAYMENT RECEIPT');
$receiptFooter = Settings::get('receipt_footer', 'Thank you for banking with Bumwoni SACCO.');

$paperWidth = (int) Settings::get('receipt_paper_width', '80');
$paperWidth = in_array($paperWidth, [58, 80], true) ? $paperWidth : 80;
$contentWidth = $paperWidth - 4;
?>

<div class="no-print page-header">
    <div>
        <h1>Loan Repayment Receipt</h1>
        <p>Receipt <?= $e($receiptNumber) ?></p>
    </div>

    <div>
        <button
            type="button"
            class="btn btn-primary"
            onclick="window.print()"
        >
            Print Receipt
        </button>

        <a href="/loans/repayments" class="btn btn-outline">
            Back
        </a>
    </div>
</div>

<?php if (!empty($success)): ?>
    <div class="no-print alert alert-success">
        <?= $e($success) ?>
    </div>
<?php endif; ?>

<div class="thermal-receipt">

    <div class="receipt-brand">
        <img
            src="<?= $e($logo) ?>"
            alt="Bumwoni SACCO logo"
            onerror="this.style.display='none'"
        >
    </div>

    <h2><?= $e($organizationName) ?></h2>

    <p><?= $e($organizationAddress) ?></p>

    <?php if ($telephone !== ''): ?>
        <p>TEL: <?= $e($telephone) ?></p>
    <?php endif; ?>

    <div class="receipt-rule">
        <?= $e($receiptTitle) ?>
    </div>

    <div class="receipt-row">
        <span>Receipt No.</span>
        <strong><?= $e($receiptNumber) ?></strong>
    </div>

    <div class="receipt-row">
        <span>Date</span>
        <strong><?= $e($receiptDate) ?></strong>
    </div>

    <div class="receipt-row">
        <span>Loan No.</span>
        <strong><?= $e($loanNumber) ?></strong>
    </div>

    <div class="receipt-row">
        <span>Borrower</span>
        <strong><?= $e($borrowerName !== '' ? $borrowerName : 'Not available') ?></strong>
    </div>

    <div class="receipt-row">
        <span>Phone</span>
        <strong><?= $e($borrowerPhone !== '' ? $borrowerPhone : 'Not available') ?></strong>
    </div>

    <div class="receipt-row">
        <span>Payment</span>
        <strong><?= $e($paymentMethod) ?></strong>
    </div>

    <?php if (!empty($receipt['external_reference'])): ?>
        <div class="receipt-row">
            <span>Reference</span>
            <strong><?= $e($receipt['external_reference']) ?></strong>
        </div>
    <?php endif; ?>

    <hr>

    <div class="receipt-section-title">
        PAYMENT BREAKDOWN
    </div>

    <div class="receipt-row">
        <span>Interest paid</span>
        <strong><?= $money($interestPaid) ?></strong>
    </div>

    <div class="receipt-row">
        <span>Principal paid</span>
        <strong><?= $money($principalPaid) ?></strong>
    </div>

    <div class="receipt-total">
        <span>AMOUNT RECEIVED</span>
        <strong><?= $money($amountReceived) ?></strong>
    </div>

    <div class="receipt-row">
        <span>Transaction</span>
        <strong><?= $e($transactionReference) ?></strong>
    </div>

    <div class="receipt-row">
        <span>Served by</span>
        <strong><?= $e($servedBy) ?></strong>
    </div>

    <p class="receipt-thanks">
        Thank you. Keep this receipt for your records.
    </p>

    <p class="receipt-footer">
        <?= $e($receiptFooter) ?>
    </p>

</div>

<style>
.thermal-receipt {
    width: <?= $contentWidth ?>mm;
    max-width: 100%;
    margin: 20px auto;
    padding: 4mm;
    background: #fff;
    color: #111;
    font: 12px/1.4 Arial, sans-serif;
    border: 1px solid #ddd;
    box-sizing: border-box;
}

.thermal-receipt h2,
.thermal-receipt h3,
.thermal-receipt p {
    text-align: center;
    margin: 3px 0;
}

.thermal-receipt h2 {
    font-size: 15px;
    font-weight: 800;
}

.thermal-receipt h3 {
    font-size: 12px;
    font-weight: 700;
}

.receipt-brand {
    text-align: center;
    margin-bottom: 5px;
}

.receipt-brand img {
    max-width: 24mm;
    max-height: 18mm;
    object-fit: contain;
}

.receipt-rule {
    text-align: center;
    font-weight: bold;
    border-top: 1px dashed #222;
    border-bottom: 1px dashed #222;
    padding: 6px 0;
    margin: 9px 0;
}

.receipt-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 8px;
    margin: 5px 0;
}

.receipt-row span {
    flex: 0 0 auto;
}

.receipt-row strong {
    text-align: right;
    max-width: 60%;
    overflow-wrap: anywhere;
    font-weight: 700;
}

.receipt-section-title {
    font-weight: bold;
    text-align: center;
    margin: 8px 0;
    font-size: 11px;
}

.thermal-receipt hr {
    border: 0;
    border-top: 1px dashed #222;
    margin: 9px 0;
}

.receipt-total {
    border-top: 1px dashed #222;
    border-bottom: 1px dashed #222;
    padding: 8px 0;
    margin: 9px 0;
    display: flex;
    justify-content: space-between;
    gap: 8px;
    font-weight: bold;
    font-size: 14px;
}

.receipt-total strong {
    text-align: right;
}

.receipt-thanks {
    margin-top: 12px !important;
}

.receipt-footer {
    font-weight: bold;
    margin-top: 8px !important;
}

@media print {

    @page {
        size: <?= $paperWidth ?>mm auto;
        margin: 2mm;
    }

    html,
    body {
        width: <?= $paperWidth ?>mm !important;
        margin: 0 !important;
        padding: 0 !important;
        background: #fff !important;
    }

    .no-print,
    .app-sidebar,
    .sidebar,
    .app-header,
    .app-footer {
        display: none !important;
    }

    .app-container,
    .main-area,
    .page-content {
        display: block !important;
        width: <?= $paperWidth ?>mm !important;
        max-width: <?= $paperWidth ?>mm !important;
        margin: 0 !important;
        padding: 0 !important;
        box-shadow: none !important;
    }

    .thermal-receipt {
        width: <?= $contentWidth ?>mm !important;
        max-width: <?= $contentWidth ?>mm !important;
        margin: 0 auto !important;
        padding: 2mm !important;
        border: 0 !important;
        box-sizing: border-box !important;
        break-inside: avoid;
    }
}
</style>
