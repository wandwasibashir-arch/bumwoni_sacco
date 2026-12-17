
<?php
use App\Helpers\Settings;

$error = \App\Helpers\Session::getFlash('error');

function loanApplicationCreateEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$borrowers = $borrowers ?? [];
$products = $products ?? [];
$currencyCode = Settings::currencyCode();
?>

<div class="loan-application-page">

    <div class="page-header">
        <div>
            <h1>New Loan Application</h1>
            <p>Record a borrower loan request for assessment and approval.</p>
        </div>

        <a href="/loans" class="btn btn-secondary">Back to Applications</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= loanApplicationCreateEscape($error) ?>
        </div>
    <?php endif; ?>

    <div class="loan-application-card">

        <div class="loan-form-heading">
            <div>
                <h2>Application Details</h2>
                <p>Complete all required fields below.</p>
            </div>
            <span class="required-note">* Required fields</span>
        </div>

        <?php if (empty($borrowers)): ?>
            <div class="alert alert-warning">
                No active borrowers are registered.
                <a href="/borrowers/create">Register a borrower</a> before continuing.
            </div>
        <?php endif; ?>

        <?php if (empty($products)): ?>
            <div class="alert alert-warning">
                No active loan products are available.
                <a href="/loan-products/create">Create a loan product</a> before continuing.
            </div>
        <?php endif; ?>

        <form method="POST" action="/loans/applications/store" id="loanApplicationForm">

            <?= \App\Helpers\Csrf::field() ?>

            <div class="loan-form-section">
                <h3>Borrower and Loan Product</h3>

                <div class="loan-form-grid">

                    <div class="form-group">
                        <label for="borrowerId">Borrower <span>*</span></label>

                        <select name="borrower_id" id="borrowerId" required>
                            <option value="">-- Select Borrower --</option>

                            <?php foreach ($borrowers as $borrower): ?>
                                <option value="<?= (int) $borrower['borrower_id'] ?>">
                                    <?= loanApplicationCreateEscape(
                                        trim(
                                            ($borrower['first_name'] ?? '') . ' ' .
                                            ($borrower['middle_name'] ?? '') . ' ' .
                                            ($borrower['last_name'] ?? '')
                                        )
                                    ) ?>
                                    — <?= loanApplicationCreateEscape($borrower['borrower_type'] ?? '') ?>
                                    — <?= loanApplicationCreateEscape($borrower['phone'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <?php if (empty($borrowers)): ?>
                            <small class="field-warning">
                                <a href="/borrowers/create">Register a borrower</a>
                            </small>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="loanProduct">Loan Product <span>*</span></label>

                        <select name="loan_product_id" id="loanProduct" required>
                            <option value="">-- Select Loan Product --</option>

                            <?php foreach ($products as $product): ?>
                                <option
                                    value="<?= (int) $product['loan_product_id'] ?>"
                                    data-min="<?= loanApplicationCreateEscape($product['min_amount']) ?>"
                                    data-max="<?= loanApplicationCreateEscape($product['max_amount'] ?? '') ?>"
                                    data-min-term="<?= (int) $product['min_term_months'] ?>"
                                    data-max-term="<?= (int) $product['max_term_months'] ?>"
                                >
                                    <?= loanApplicationCreateEscape($product['product_name']) ?>
                                    (<?= loanApplicationCreateEscape($product['borrower_type']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <?php if (empty($products)): ?>
                            <small class="field-warning">
                                <a href="/loan-products/create">Create a loan product</a>
                            </small>
                        <?php endif; ?>
                    </div>

                </div>
            </div>

            <div class="loan-form-section">
                <h3>Loan Amount and Repayment</h3>

                <div class="loan-form-grid">

                    <div class="form-group">
                        <label for="requestedAmount">
                            Requested Amount (<?= loanApplicationCreateEscape($currencyCode) ?>) <span>*</span>
                        </label>

                        <input
                            type="number"
                            name="requested_amount"
                            id="requestedAmount"
                            min="1"
                            step="0.01"
                            placeholder="Enter requested amount"
                            required
                        >

                        <small id="amountGuidance" class="field-guidance">
                            Select a loan product to view its amount limits.
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="requestedTerm">Requested Term (Months) <span>*</span></label>

                        <input
                            type="number"
                            name="requested_term_months"
                            id="requestedTerm"
                            min="1"
                            step="1"
                            placeholder="Enter repayment period"
                            required
                        >

                        <small id="termGuidance" class="field-guidance">
                            Select a loan product to view its term limits.
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="repaymentMethod">Repayment Method <span>*</span></label>

                        <select name="proposed_repayment_method" id="repaymentMethod" required>
                            <option value="SCHEDULED_EQUAL_INSTALLMENTS">
                                Scheduled Equal Instalments
                            </option>
                            <option value="FLEXIBLE">Flexible Repayment</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="applicationDate">Application Date <span>*</span></label>

                        <input
                            type="date"
                            name="application_date"
                            id="applicationDate"
                            value="<?= date('Y-m-d') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="applicationChannel">Application Channel <span>*</span></label>

                        <select name="application_channel" id="applicationChannel" required>
                            <option value="SELF">Self Application</option>
                            <option value="LOAN_OFFICER_ASSISTED">Loan Officer Assisted</option>
                        </select>
                    </div>

                </div>
            </div>

            <div class="loan-form-section loan-purpose-section">
                <h3>Purpose of the Loan</h3>

                <div class="form-group loan-purpose-group">
                    <label for="loanPurpose">Explain how the loan will be used <span>*</span></label>

                    <textarea
                        id="loanPurpose"
                        name="purpose"
                        rows="5"
                        maxlength="1000"
                        required
                        placeholder="Describe what the borrower intends to use the loan for. For example: business expansion, school fees, agriculture, medical expenses..."
                    ></textarea>

                    <small>
                        Provide a clear explanation to help the loan officer assess the application.
                    </small>
                </div>
            </div>

            <div class="loan-application-notice">
                <strong>Important information</strong>
                <p>
                    Submitting this application does not mean the loan has been approved.
                    The application will undergo assessment and the required approval process.
                    Member eligibility is checked against current savings and outstanding loans.
                </p>
            </div>

            <div class="loan-form-actions">
                <button
                    type="submit"
                    class="btn btn-primary"
                    <?= empty($borrowers) || empty($products) ? 'disabled' : '' ?>
                >
                    Submit Loan Application
                </button>

                <a href="/loans" class="btn btn-secondary">Cancel</a>
            </div>

        </form>
    </div>
</div>

<script>
(function () {
    const product = document.getElementById('loanProduct');
    const amount = document.getElementById('requestedAmount');
    const term = document.getElementById('requestedTerm');

    const amountGuidance = document.getElementById('amountGuidance');
    const termGuidance = document.getElementById('termGuidance');

    const currencyCode = <?= json_encode($currencyCode, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    if (!product || !amount || !term) {
        return;
    }

    product.addEventListener('change', function () {
        const selected = product.options[product.selectedIndex];

        if (!selected || !selected.value) {
            amountGuidance.textContent =
                'Select a loan product to view its amount limits.';

            termGuidance.textContent =
                'Select a loan product to view its term limits.';

            amount.removeAttribute('min');
            amount.removeAttribute('max');
            term.removeAttribute('min');
            term.removeAttribute('max');

            return;
        }

        const min = selected.dataset.min;
        const max = selected.dataset.max;
        const minTerm = selected.dataset.minTerm;
        const maxTerm = selected.dataset.maxTerm;

        amount.min = min;

        if (max !== '') {
            amount.max = max;
        } else {
            amount.removeAttribute('max');
        }

        term.min = minTerm;
        term.max = maxTerm;

        amountGuidance.textContent =
            'Allowed amount: ' +
            currencyCode + ' ' +
            Number(min).toLocaleString() +
            (max !== ''
                ? ' to ' + currencyCode + ' ' + Number(max).toLocaleString()
                : ' and above');

        termGuidance.textContent =
            'Allowed term: ' + minTerm +
            ' to ' + maxTerm + ' months.';

        // Clear previously entered values outside the selected product limits.
        if (amount.value !== '' &&
            (Number(amount.value) < Number(min) ||
            (max !== '' && Number(amount.value) > Number(max)))) {
            amount.value = '';
        }

        if (term.value !== '' &&
            (Number(term.value) < Number(minTerm) ||
            Number(term.value) > Number(maxTerm))) {
            term.value = '';
        }
    });
})();
</script>
