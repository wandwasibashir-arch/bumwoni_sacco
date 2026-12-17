
<?php
$success = \App\Helpers\Session::getFlash('success');
$error = \App\Helpers\Session::getFlash('error');

function loanProductEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<div class="loan-products-page">

    <div class="page-header">
        <div>
            <h1>Loan Products</h1>
            <p>Configure loan types, interest rates, limits and requirements.</p>
        </div>

        <a href="/loan-products/create" class="btn btn-primary">
            + New Loan Product
        </a>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= loanProductEscape($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= loanProductEscape($error) ?>
        </div>
    <?php endif; ?>

    <div class="content-card loan-products-card">

        <div class="loan-products-card-header">
            <div>
                <h2>Registered Loan Products</h2>
                <p>Manage the loan products offered by Bumwoni SACCO.</p>
            </div>

            <span class="loan-product-count">
                <?= is_array($products ?? null) ? count($products) : 0 ?> Products
            </span>
        </div>

        <form method="GET" action="/loan-products" class="filter-form loan-product-filter">
            <input
                type="search"
                name="search"
                placeholder="Search by code or product name..."
                value="<?= loanProductEscape($search ?? '') ?>"
            >

            <select name="status">
                <option value="">All statuses</option>
                <option value="ACTIVE" <?= ($status ?? '') === 'ACTIVE' ? 'selected' : '' ?>>Active</option>
                <option value="INACTIVE" <?= ($status ?? '') === 'INACTIVE' ? 'selected' : '' ?>>Inactive</option>
            </select>

            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="/loan-products" class="btn btn-secondary">Reset</a>
        </form>

        <div class="table-responsive loan-products-table-wrapper">
            <table class="data-table loan-products-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Product</th>
                        <th>Borrower Type</th>
                        <th>Member Rate</th>
                        <th>Non-member Rate</th>
                        <th>Amount Range</th>
                        <th>Term</th>
                        <th>Guarantors</th>
                        <th>Security</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="11" class="loan-products-empty">
                            <div class="empty-state">
                                <span class="empty-state-icon">▤</span>
                                <h3>No loan products found</h3>
                                <p>Create a loan product to start configuring SACCO lending services.</p>
                                <a href="/loan-products/create" class="btn btn-primary">
                                    + Create Loan Product
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td>
                                <span class="product-code">
                                    <?= loanProductEscape($product['product_code']) ?>
                                </span>
                            </td>

                            <td>
                                <strong><?= loanProductEscape($product['product_name']) ?></strong>
                            </td>

                            <td>
                                <?= loanProductEscape(str_replace('_', ' ', $product['borrower_type'])) ?>
                            </td>

                            <td>
                                <?= number_format((float) $product['member_monthly_rate'], 2) ?>%
                            </td>

                            <td>
                                <?= number_format((float) $product['non_member_monthly_rate'], 2) ?>%
                            </td>

                            <td class="amount-range">
                                <strong>UGX <?= number_format((float) $product['min_amount']) ?></strong>
                                <span>
                                    <?= $product['max_amount'] === null
                                        ? 'No maximum'
                                        : 'UGX ' . number_format((float) $product['max_amount']) ?>
                                </span>
                            </td>

                            <td>
                                <?= (int) $product['min_term_months'] ?>
                                –
                                <?= (int) $product['max_term_months'] ?> months
                            </td>

                            <td>
                                <?= (int) $product['requires_guarantors'] === 1
                                    ? (int) $product['min_guarantors'] . '–' . (int) $product['max_guarantors']
                                    : 'Not required' ?>
                            </td>

                            <td>
                                <?= (int) $product['requires_security'] === 1
                                    ? 'Required'
                                    : 'Not required' ?>
                            </td>

                            <td>
                                <span class="status-badge <?= (int) $product['is_active'] === 1
                                    ? 'status-active'
                                    : 'status-inactive' ?>">
                                    <?= (int) $product['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>

                            <td>
                                <div class="loan-product-actions">
                                    <a
                                        href="/loan-products/<?= (int) $product['loan_product_id'] ?>/edit"
                                        class="btn btn-sm btn-secondary"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        action="/loan-products/<?= (int) $product['loan_product_id'] ?>/status"
                                        onsubmit="return confirm('Change this product status?');"
                                    >
                                        <?= \App\Helpers\Csrf::field() ?>

                                        <input
                                            type="hidden"
                                            name="is_active"
                                            value="<?= (int) $product['is_active'] === 1 ? '0' : '1' ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-sm <?= (int) $product['is_active'] === 1
                                                ? 'btn-danger'
                                                : 'btn-success' ?>"
                                        >
                                            <?= (int) $product['is_active'] === 1
                                                ? 'Deactivate'
                                                : 'Activate' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
