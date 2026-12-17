
<?php

use App\Helpers\Session;
use App\Services\PermissionService;

$guarantors = $guarantors ?? [];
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

$canAddGuarantor = false;

if ($userId > 0) {
    $hasCreatePermission = $permissionService->userHasPermission(
        $userId,
        'guarantors.create'
    );

    $isAccountant = $permissionService->userHasRole(
        $userId,
        'Accountant'
    );

    $canAddGuarantor = $hasCreatePermission && !$isAccountant;
}

$statusColors = [
    'ACTIVE' => 'success',
    'RELEASED' => 'secondary',
    'CALLED' => 'danger',
    'CANCELLED' => 'secondary',
    'PENDING' => 'warning',
    'CONSENTED' => 'success',
    'DECLINED' => 'danger',
    'WITHDRAWN' => 'secondary',
    'VERIFIED' => 'success',
    'REJECTED' => 'danger',
];
?>

<style>
.guarantors-page{--g-blue:#0054A6;--g-magenta:#E6007E;--g-gold:#FFD100;--g-green:#009639;color:#172033}
.guarantors-page .page-header{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:22px;flex-wrap:wrap}
.guarantors-page .page-header h2{margin:0;font-size:24px;font-weight:750}
.guarantors-page .page-header p{margin:5px 0 0;color:#64748b}
.guarantors-page .primary-btn{display:inline-flex;align-items:center;justify-content:center;padding:10px 16px;background:var(--g-blue);color:#fff;text-decoration:none;border-radius:8px;font-weight:650}
.guarantors-page .filter-card,.guarantors-page .table-card{background:#fff;border:1px solid #e5eaf1;border-radius:12px;padding:18px;margin-bottom:18px}
.guarantors-page .filters{display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:12px;align-items:end}
.guarantors-page label{display:block;font-size:13px;font-weight:650;margin-bottom:6px;color:#344054}
.guarantors-page input,.guarantors-page select{width:100%;min-height:41px;border:1px solid #d8dee8;border-radius:7px;padding:9px 11px;background:#fff}
.guarantors-page .filter-btn{min-height:41px;padding:0 17px;border:0;border-radius:7px;background:#0054A6;color:#fff;font-weight:650;cursor:pointer}
.guarantors-page .table-wrap{overflow-x:auto}
.guarantors-page table{width:100%;border-collapse:collapse;min-width:850px}
.guarantors-page th{background:#f6f8fb;color:#475467;text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.04em}
.guarantors-page th,.guarantors-page td{padding:13px 12px;border-bottom:1px solid #edf0f4;vertical-align:middle}
.guarantors-page td{font-size:13px}
.guarantors-page .badge{display:inline-block;padding:5px 9px;border-radius:20px;font-size:11px;font-weight:750;background:#eef2f6;color:#475467}
.guarantors-page .badge.success{background:#e7f7ee;color:#167344}
.guarantors-page .badge.warning{background:#fff6d8;color:#8a6500}
.guarantors-page .badge.danger{background:#fdeaea;color:#b42318}
.guarantors-page .badge.secondary{background:#eef0f3;color:#667085}
.guarantors-page .view-link{color:#0054A6;font-weight:700;text-decoration:none}
.guarantors-page .empty-state{text-align:center;padding:35px 15px;color:#667085}
@media(max-width:760px){.guarantors-page .filters{grid-template-columns:1fr 1fr}.guarantors-page .filters .search-field{grid-column:1/-1}}
@media(max-width:480px){.guarantors-page .filters{grid-template-columns:1fr}}
</style>

<div class="guarantors-page">
    <div class="page-header">
        <div>
            <h2>Guarantor Management</h2>
            <p>Manage guarantor consent, verification and savings reservations.</p>
        </div>

        <?php if ($canAddGuarantor): ?>
            <a class="primary-btn" href="/guarantors/create">+ Add Guarantor</a>
        <?php endif; ?>
    </div>

    <div class="filter-card">
        <form method="GET" action="/guarantors" class="filters">
            <div class="search-field">
                <label for="search">Search</label>
                <input id="search" type="search" name="search"
                       value="<?= $e($search) ?>"
                       placeholder="Member, guarantor or loan number">
            </div>

            <div>
                <label for="status">Guarantee status</label>
                <select name="status" id="status">
                    <option value="">All statuses</option>
                    <?php foreach (['ACTIVE','RELEASED','CALLED','CANCELLED'] as $item): ?>
                        <option value="<?= $e($item) ?>" <?= $status === $item ? 'selected' : '' ?>>
                            <?= $e(ucwords(strtolower($item))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="loan_id">Loan ID</label>
                <input type="number" min="1" id="loan_id" name="loan_id"
                       value="<?= $e($loanId ?: '') ?>" placeholder="Optional">
            </div>

            <button class="filter-btn" type="submit">Filter</button>
        </form>
    </div>

    <div class="table-card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Guarantor</th>
                        <th>Membership No.</th>
                        <th>Loan</th>
                        <th>Guaranteed</th>
                        <th>Reserved</th>
                        <th>Consent</th>
                        <th>Verification</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$guarantors): ?>
                    <tr>
                        <td colspan="9" class="empty-state">
                            No guarantor records found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($guarantors as $item): ?>
                        <?php
                        $guaranteeStatus = strtoupper((string) ($item['guarantee_status'] ?? 'PENDING'));
                        $consentStatus = strtoupper((string) ($item['consent_status'] ?? 'PENDING'));
                        $verificationStatus = strtoupper((string) ($item['verification_status'] ?? 'PENDING'));
                        ?>
                        <tr>
                            <td>
                                <strong><?= $e($item['guarantor_name'] ?? $item['full_name'] ?? 'Unknown member') ?></strong>
                                <div style="color:#667085;margin-top:3px"><?= $e($item['phone'] ?? '') ?></div>
                            </td>
                            <td><?= $e($item['membership_number'] ?? '—') ?></td>
                            <td><?= $e($item['loan_number'] ?? ('Loan #' . ($item['loan_id'] ?? ''))) ?></td>
                            <td>UGX <?= number_format((float) ($item['guaranteed_amount'] ?? 0), 2) ?></td>
                            <td>UGX <?= number_format((float) ($item['reserved_amount'] ?? 0), 2) ?></td>
                            <td><span class="badge <?= $e($statusColors[$consentStatus] ?? 'secondary') ?>"><?= $e($consentStatus) ?></span></td>
                            <td><span class="badge <?= $e($statusColors[$verificationStatus] ?? 'secondary') ?>"><?= $e($verificationStatus) ?></span></td>
                            <td><span class="badge <?= $e($statusColors[$guaranteeStatus] ?? 'secondary') ?>"><?= $e($guaranteeStatus) ?></span></td>
                            <td><a class="view-link" href="/guarantors/<?= (int) $item['loan_guarantor_id'] ?>">View details</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
