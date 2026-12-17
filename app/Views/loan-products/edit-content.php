
<?php
$error = \App\Helpers\Session::getFlash('error');

function loanProductEditEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<div class="page-header">
    <div>
        <h1>Edit Loan Product</h1>
        <p>Update the product's lending terms and requirements.</p>
    </div>
    <a href="/loan-products" class="btn btn-secondary">Back to Products</a>
</div>

<?php if ($error): ?><div class="alert alert-danger"><?= loanProductEditEscape($error) ?></div><?php endif; ?>

<div class="content-card">
    <form method="POST" action="/loan-products/<?= (int) $product['loan_product_id'] ?>/update">
        <?= \App\Helpers\Csrf::field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label>Product Code *</label>
                <input type="text" name="product_code" maxlength="30" required
                       value="<?= loanProductEditEscape($product['product_code']) ?>">
            </div>
            <div class="form-group">
                <label>Product Name *</label>
                <input type="text" name="product_name" maxlength="120" required
                       value="<?= loanProductEditEscape($product['product_name']) ?>">
            </div>
            <div class="form-group">
                <label>Available To *</label>
                <select name="borrower_type" required>
                    <?php foreach (['BOTH' => 'Members and Non-members', 'MEMBER' => 'Members only', 'NON_MEMBER' => 'Non-members only'] as $value => $label): ?>
                        <option value="<?= $value ?>" <?= $product['borrower_type'] === $value ? 'selected' : '' ?>>
                            <?= $label ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Minimum Amount (UGX) *</label>
                <input type="number" name="min_amount" min="0" step="0.01" required
                       value="<?= loanProductEditEscape($product['min_amount']) ?>">
            </div>
            <div class="form-group">
                <label>Maximum Amount (UGX)</label>
                <input type="number" name="max_amount" min="0" step="0.01"
                       value="<?= loanProductEditEscape($product['max_amount']) ?>">
            </div>
            <div class="form-group">
                <label>Minimum Term (Months) *</label>
                <input type="number" name="min_term_months" min="1" required
                       value="<?= (int) $product['min_term_months'] ?>">
            </div>
            <div class="form-group">
                <label>Maximum Term (Months) *</label>
                <input type="number" name="max_term_months" min="1" required
                       value="<?= (int) $product['max_term_months'] ?>">
            </div>
            <div class="form-group">
                <label>Member Monthly Interest Rate (%) *</label>
                <input type="number" name="member_monthly_rate" min="0" step="0.0001" required
                       value="<?= loanProductEditEscape($product['member_monthly_rate']) ?>">
            </div>
            <div class="form-group">
                <label>Non-member Monthly Interest Rate (%) *</label>
                <input type="number" name="non_member_monthly_rate" min="0" step="0.0001" required
                       value="<?= loanProductEditEscape($product['non_member_monthly_rate']) ?>">
            </div>
            <div class="form-group">
                <label>Member Savings Multiplier *</label>
                <input type="number" name="member_savings_multiplier" min="0" step="0.0001" required
                       value="<?= loanProductEditEscape($product['member_savings_multiplier']) ?>">
            </div>
            <div class="form-group">
                <label>Minimum Guarantors</label>
                <input type="number" name="min_guarantors" min="0" max="2"
                       value="<?= (int) $product['min_guarantors'] ?>">
            </div>
            <div class="form-group">
                <label>Maximum Guarantors</label>
                <input type="number" name="max_guarantors" min="0" max="2"
                       value="<?= (int) $product['max_guarantors'] ?>">
            </div>
        </div>

        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="requires_guarantors" value="1"
                    <?= (int) $product['requires_guarantors'] === 1 ? 'checked' : '' ?>>
                Guarantors are required
            </label>
        </div>

        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="requires_security" value="1"
                    <?= (int) $product['requires_security'] === 1 ? 'checked' : '' ?>>
                Security/collateral is required
            </label>
        </div>

        <button type="submit" class="btn btn-primary">Update Product</button>
        <a href="/loan-products" class="btn btn-secondary">Cancel</a>
    </form>
</div>
