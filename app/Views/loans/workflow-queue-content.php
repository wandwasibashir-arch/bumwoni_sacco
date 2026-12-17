
<?php

use App\Helpers\Settings;

$success = \App\Helpers\Session::getFlash('success');
$error = \App\Helpers\Session::getFlash('error');

function loanWorkflowQueueEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<div class="page-header loan-workflow-header">
    <div>
        <h1>Loan Assessment Queue</h1>
        <p>Review applications, assess eligibility and manage loan approvals.</p>
    </div>
    <a href="/loans" class="btn btn-secondary">Loan Applications</a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= loanWorkflowQueueEscape($success) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= loanWorkflowQueueEscape($error) ?></div>
<?php endif; ?>

<div class="loan-workflow-panel">
    <form method="GET" action="/loans/workflow" class="loan-workflow-filters">
        <input
            type="text"
            name="search"
            value="<?= loanWorkflowQueueEscape($search ?? '') ?>"
            placeholder="Search application, borrower or phone"
        >

        <select name="status">
            <?php
            $statuses = [
                'SUBMITTED' => 'Submitted',
                'UNDER_REVIEW' => 'Under Review',
                'APPROVED' => 'Approved',
                'REJECTED' => 'Rejected',
                'CONVERTED' => 'Converted to Loan'
            ];
            ?>
            <?php foreach ($statuses as $value => $label): ?>
                <option value="<?= $value ?>"
                    <?= ($status ?? 'SUBMITTED') === $value ? 'selected' : '' ?>>
                    <?= $label ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="/loans/workflow" class="btn btn-secondary">Reset</a>
    </form>
</div>

<div class="loan-workflow-panel">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Application No.</th>
                    <th>Borrower</th>
                    <th>Type</th>
                    <th>Loan Product</th>
                    <th>Requested Amount</th>
                    <th>Term</th>
                    <th>Application Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($applications)): ?>
                    <tr>
                        <td colspan="9" class="empty-state">
                            No loan applications found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($applications as $app): ?>
                        <tr>
                            <td>
                                <strong><?= loanWorkflowQueueEscape($app['application_number']) ?></strong>
                            </td>
                            <td>
                                <?= loanWorkflowQueueEscape($app['borrower_name']) ?>
                                <small><?= loanWorkflowQueueEscape($app['phone']) ?></small>
                            </td>
                            <td><?= loanWorkflowQueueEscape($app['borrower_type']) ?></td>
                            <td><?= loanWorkflowQueueEscape($app['product_name']) ?></td>
                            <td><?= loanWorkflowQueueEscape(Settings::money((float) $app['requested_amount'])) ?></td>
                            <td><?= (int) $app['requested_term_months'] ?> months</td>
                            <td>
                                <?= loanWorkflowQueueEscape(
                                    !empty($app['application_date'])
                                        ? date(Settings::dateFormat(), strtotime($app['application_date']))
                                        : ''
                                ) ?>
                            </td>
                            <td>
                                <span class="loan-status status-<?= strtolower(loanWorkflowQueueEscape($app['application_status'])) ?>">
                                    <?= loanWorkflowQueueEscape(str_replace('_', ' ', $app['application_status'])) ?>
                                </span>
                            </td>
                            <td>
                                <a
                                    class="btn btn-sm btn-primary"
                                    href="/loans/workflow/<?= (int) $app['loan_application_id'] ?>"
                                >
                                    Review
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
