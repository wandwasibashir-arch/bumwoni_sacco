
<?php

use App\Helpers\Settings;

$e = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$money = static fn ($v): string => Settings::money((float) ($v ?? 0));

?>
<div class="page-header">
    <div><h1>Loan Repayments</h1><p>Receive and track repayments for active loans.</p></div>
    <a class="btn btn-outline" href="/loans">Back to Loans</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= $e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= $e($error) ?></div><?php endif; ?>

<div class="card" style="padding:18px;margin-bottom:18px">
    <form method="get" action="/loans/repayments" class="toolbar">
        <input type="search" name="search" value="<?= $e($search ?? '') ?>" placeholder="Search loan number, borrower or phone">
        <button class="btn btn-primary" type="submit">Search</button>
    </form>
</div>

<div class="card" style="padding:0;overflow:hidden">
    <div class="table-responsive"><table class="table">
        <thead><tr><th>Loan</th><th>Borrower</th><th>Type</th><th>Principal Balance</th><th>Interest Due</th><th>Total Due</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php if (empty($loans)): ?><tr><td colspan="8" class="text-center">No open loans found.</td></tr><?php else: ?>
            <?php foreach ($loans as $loan): $name = trim(implode(' ', array_filter([$loan['first_name'], $loan['middle_name'], $loan['last_name']]))); ?>
            <tr>
                <td><strong><?= $e($loan['loan_number']) ?></strong><br><small><?= $e($loan['application_number']) ?></small></td>
                <td><?= $e($name) ?><br><small><?= $e($loan['phone']) ?></small></td>
                <td><?= $e(str_replace('_', ' ', $loan['borrower_type'])) ?></td>
                <td><?= $e($money($loan['outstanding_principal'])) ?></td>
                <td><?= $e($money($loan['accrued_interest'])) ?></td>
                <td><strong><?= $e($money((float)$loan['outstanding_principal'] + (float)$loan['accrued_interest'])) ?></strong></td>
                <td><span class="status-badge"><?= $e($loan['loan_status']) ?></span></td>
                <td class="actions"><a class="btn btn-sm btn-primary" href="/loans/<?= (int)$loan['loan_id'] ?>/repay">Receive Payment</a> <a class="btn btn-sm btn-outline" href="/loans/<?= (int)$loan['loan_id'] ?>/statement">Statement</a>
                    <form method="post" action="/loans/interest/accrue" style="display:inline" onsubmit="return confirm('Accrue all interest now due for this loan?')">
                        <input type="hidden" name="_token" value="<?= $e($csrfToken ?? '') ?>"><input type="hidden" name="loan_id" value="<?= (int)$loan['loan_id'] ?>">
                        <button class="btn btn-sm btn-outline" type="submit">Accrue Interest</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table></div>
</div>
