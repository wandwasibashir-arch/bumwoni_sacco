
<?php
$success = \App\Helpers\Session::getFlash('success');
$error = \App\Helpers\Session::getFlash('error');

function loanProductCreateEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<div class="page-header">
    <div>
        <h1>Create Loan Product</h1>
        <p>Set the terms and eligibility requirements for this loan product.</p>
    </div>
    <a href="/loan-products" class="loan-back-button">
    <span>&larr;</span>
    Back to Loan Products
</a>
</div>

<?php if ($success): ?><div class="alert alert-success"><?= loanProductCreateEscape($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= loanProductCreateEscape($error) ?></div><?php endif; ?>

<div class="content-card">
    <form method="POST" action="/loan-products/store">
        <?= \App\Helpers\Csrf::field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label>Product Code *</label>
                <input type="text" name="product_code" maxlength="30" required placeholder="e.g. PERSONAL">
            </div>
            <div class="form-group">
                <label>Product Name *</label>
                <input type="text" name="product_name" maxlength="120" required placeholder="e.g. Personal Loan">
            </div>
            <div class="form-group">
                <label>Available To *</label>
                <select name="borrower_type" required>
                    <option value="BOTH">Members and Non-members</option>
                    <option value="MEMBER">Members only</option>
                    <option value="NON_MEMBER">Non-members only</option>
                </select>
            </div>
            <div class="form-group">
                <label>Minimum Amount (UGX) *</label>
                <input type="number" name="min_amount" min="0" step="0.01" value="0" required>
            </div>
            <div class="form-group">
                <label>Maximum Amount (UGX)</label>
                <input type="number" name="max_amount" min="0" step="0.01" placeholder="Leave blank for no maximum">
            </div>
            <div class="form-group">
                <label>Minimum Term (Months) *</label>
                <input type="number" name="min_term_months" min="1" value="1" required>
            </div>
            <div class="form-group">
                <label>Maximum Term (Months) *</label>
                <input type="number" name="max_term_months" min="1" value="24" required>
            </div>
            <div class="form-group">
                <label>Member Monthly Interest Rate (%) *</label>
                <input type="number" name="member_monthly_rate" min="0" step="0.0001" value="10" required>
            </div>
            <div class="form-group">
                <label>Non-member Monthly Interest Rate (%) *</label>
                <input type="number" name="non_member_monthly_rate" min="0" step="0.0001" value="20" required>
            </div>
            <div class="form-group">
                <label>Member Savings Multiplier *</label>
                <input type="number" name="member_savings_multiplier" min="0" step="0.0001" value="3" required>
                <small>For example, 3 means up to three times the member's savings.</small>
            </div>
            <div class="form-group">
                <label>Minimum Guarantors</label>
                <input type="number" name="min_guarantors" min="0" max="2" value="1">
            </div>
            <div class="form-group">
                <label>Maximum Guarantors</label>
                <input type="number" name="max_guarantors" min="0" max="2" value="2">
            </div>
        </div>

        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="requires_guarantors" value="1" checked>
                Guarantors are required
            </label>
        </div>

        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="requires_security" value="1" checked>
                Security/collateral is required
            </label>
        </div>

        <div class="alert alert-info">
            Interest method is reducing balance and repayment frequency is monthly.
            These are fixed by the current SACCO database design.
        </div>

        <button type="submit" class="btn btn-primary">Save Loan Product</button>
        <a href="/loan-products" class="btn btn-secondary">Cancel</a>
    </form>
</div>
