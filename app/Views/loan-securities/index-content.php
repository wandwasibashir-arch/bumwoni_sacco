
<?php

use App\Helpers\Session;
use App\Services\PermissionService;

$securities = $securities ?? [];
$search = $search ?? '';
$status = $status ?? '';
$loanId = $loanId ?? 0;

$e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$currentUser = Session::get('user', []);

$userId = (int) (
    Session::get('user_id')
    ?? (is_array($currentUser) ? ($currentUser['user_id'] ?? 0) : 0)
);

$permissionService = new PermissionService();

$canRegisterSecurity = false;

if ($userId > 0) {
    $hasCreatePermission = $permissionService->userHasPermission(
        $userId,
        'loan_securities.create'
    );

    $isAccountant = $permissionService->userHasRole(
        $userId,
        'Accountant'
    );

    $canRegisterSecurity = $hasCreatePermission && !$isAccountant;
}

$statusColors = [
    'PLEDGED' => 'warning',
    'VERIFIED' => 'success',
    'RELEASED' => 'secondary',
    'REALIZED' => 'danger',
    'REJECTED' => 'danger',
];
?>

<style>
.loan-securities-page{color:#172033}
.loan-securities-page .header{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:22px}
.loan-securities-page h2{margin:0;font-size:24px;font-weight:750}
.loan-securities-page .muted{color:#667085;font-size:13px;margin-top:5px}
.loan-securities-page .primary{display:inline-block;padding:10px 16px;border-radius:8px;background:#0054A6;color:#fff;text-decoration:none;font-weight:700}
.loan-securities-page .panel{background:#fff;border:1px solid #e5eaf1;border-radius:12px;padding:18px;margin-bottom:18px}
.loan-securities-page .filters{display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:12px;align-items:end}
.loan-securities-page label{display:block;font-size:13px;font-weight:650;margin-bottom:6px}
.loan-securities-page input,.loan-securities-page select{width:100%;box-sizing:border-box;min-height:41px;padding:9px 11px;border:1px solid #d8dee8;border-radius:7px;background:#fff}
.loan-securities-page button{height:41px;padding:0 18px;border:0;border-radius:7px;background:#0054A6;color:#fff;font-weight:700;cursor:pointer}
.loan-securities-page .table-wrap{overflow-x:auto}
.loan-securities-page table{width:100%;border-collapse:collapse;min-width:850px}
.loan-securities-page th,.loan-securities-page td{padding:13px 12px;border-bottom:1px solid #edf0f4;text-align:left;font-size:13px}
.loan-securities-page th{background:#f6f8fb;color:#475467;text-transform:uppercase;font-size:11px;letter-spacing:.04em}
.loan-securities-page .badge{display:inline-block;border-radius:20px;padding:5px 9px;background:#eef2f6;font-size:11px;font-weight:750}
.loan-securities-page .badge.success{background:#e7f7ee;color:#167344}
.loan-securities-page .badge.warning{background:#fff6d8;color:#8a6500}
.loan-securities-page .badge.danger{background:#fdeaea;color:#b42318}
.loan-securities-page .badge.secondary{background:#eef0f3;color:#667085}
.loan-securities-page .link{color:#0054A6;font-weight:700;text-decoration:none}
.loan-securities-page .empty{text-align:center;padding:35px;color:#667085}
@media(max-width:750px){.loan-securities-page .filters{grid-template-columns:1fr 1fr}.loan-securities-page .filters .search{grid-column:1/-1}}
@media(max-width:480px){.loan-securities-page .filters{grid-template-columns:1fr}}
</style>

<div class="loan-securities-page">
    <div class="header">
        <div>
            <h2>Loan Security Management</h2>
            <div class="muted">Register, verify, document and release assets pledged against loans.</div>
        </div>

        <?php if ($canRegisterSecurity): ?>
            <a href="/loan-securities/create" class="primary">+ Register Security</a>
        <?php endif; ?>
    </div>

    <div class="panel">
        <form method="GET" action="/loan-securities" class="filters">
            <div class="search">
                <label for="search">Search</label>
                <input type="search" name="search" id="search"
                       value="<?= $e($search) ?>"
                       placeholder="Loan number, owner or asset description">
            </div>

            <div>
                <label for="status">Security status</label>
                <select name="status" id="status">
                    <option value="">All statuses</option>
                    <?php foreach (['PLEDGED','VERIFIED','RELEASED','REALIZED','REJECTED'] as $item): ?>
                        <option value="<?= $e($item) ?>" <?= $status === $item ? 'selected' : '' ?>>
                            <?= $e(ucwords(strtolower($item))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="loan_id">Loan ID</label>
                <input type="number" name="loan_id" id="loan_id" min="1"
                       value="<?= $e($loanId ?: '') ?>" placeholder="Optional">
            </div>

            <button type="submit">Filter</button>
        </form>
    </div>

    <div class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Loan</th>
                        <th>Security type</th>
                        <th>Description</th>
                        <th>Owner</th>
                        <th>Estimated value</th>
                        <th>Ownership</th>
                        <th>Status</th>
                        <th>Documents</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$securities): ?>
                    <tr><td colspan="9" class="empty">No loan security records found.</td></tr>
                <?php else: ?>
                    <?php foreach ($securities as $item): ?>
                        <?php $itemStatus = strtoupper((string) ($item['security_status'] ?? 'PLEDGED')); ?>
                        <tr>
                            <td><strong><?= $e($item['loan_number'] ?? ('Loan #' . ($item['loan_id'] ?? ''))) ?></strong></td>
                            <td><?= $e(str_replace('_', ' ', $item['security_type'] ?? '')) ?></td>
                            <td><?= $e($item['description'] ?? '—') ?></td>
                            <td><?= $e($item['owner_name'] ?? '—') ?></td>
                            <td>UGX <?= number_format((float) ($item['estimated_value'] ?? 0), 2) ?></td>
                            <td><?= !empty($item['ownership_verified']) ? 'Verified' : 'Pending' ?></td>
                            <td><span class="badge <?= $e($statusColors[$itemStatus] ?? 'secondary') ?>"><?= $e($itemStatus) ?></span></td>
                            <td><?= (int) ($item['document_count'] ?? 0) ?></td>
                            <td><a class="link" href="/loan-securities/<?= (int) $item['loan_security_id'] ?>">View details</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
