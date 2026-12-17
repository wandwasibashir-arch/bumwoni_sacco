
<?php
$guarantor = $guarantor ?? [];
$events = $events ?? [];

$e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$consent = strtoupper((string) ($guarantor['consent_status'] ?? 'PENDING'));
$verification = strtoupper((string) ($guarantor['verification_status'] ?? 'PENDING'));
$guaranteeStatus = strtoupper((string) ($guarantor['guarantee_status'] ?? 'ACTIVE'));

$canReserve = $consent === 'CONSENTED'
    && $verification === 'VERIFIED'
    && $guaranteeStatus === 'ACTIVE';

$canRelease = (float) ($guarantor['reserved_amount'] ?? 0) > 0
    && $guaranteeStatus === 'ACTIVE';
?>

<style>
.guarantor-detail-page{color:#172033}
.guarantor-detail-page .top{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:20px}
.guarantor-detail-page h2{margin:0;font-size:23px}
.guarantor-detail-page .muted{color:#667085;font-size:13px;margin-top:5px}
.guarantor-detail-page .btn{display:inline-block;text-decoration:none;border:0;border-radius:7px;padding:10px 14px;font-weight:700;cursor:pointer;font-size:13px}
.guarantor-detail-page .blue{background:#0054A6;color:#fff}
.guarantor-detail-page .light{background:#eef2f6;color:#344054}
.guarantor-detail-page .red{background:#b42318;color:#fff}
.guarantor-detail-page .green{background:#009639;color:#fff}
.guarantor-detail-page .grid{display:grid;grid-template-columns:repeat(3,1fr);gap:15px;margin-bottom:18px}
.guarantor-detail-page .card{background:#fff;border:1px solid #e5eaf1;border-radius:11px;padding:18px;margin-bottom:18px}
.guarantor-detail-page .metric-label{font-size:12px;color:#667085}
.guarantor-detail-page .metric-value{font-size:21px;font-weight:800;margin-top:7px}
.guarantor-detail-page .section-title{font-size:16px;font-weight:750;margin:0 0 15px}
.guarantor-detail-page .details{display:grid;grid-template-columns:1fr 1fr;gap:15px}
.guarantor-detail-page .detail-label{font-size:12px;color:#667085;margin-bottom:4px}
.guarantor-detail-page .detail-value{font-weight:650;overflow-wrap:anywhere}
.guarantor-detail-page .badge{display:inline-block;padding:5px 9px;border-radius:20px;font-size:11px;font-weight:750;background:#eef2f6}
.guarantor-detail-page .badge.success{background:#e7f7ee;color:#167344}
.guarantor-detail-page .badge.warning{background:#fff6d8;color:#8a6500}
.guarantor-detail-page .badge.danger{background:#fdeaea;color:#b42318}
.guarantor-detail-page .forms{display:grid;grid-template-columns:repeat(2,1fr);gap:15px}
.guarantor-detail-page form label{display:block;font-size:12px;font-weight:700;margin:10px 0 6px}
.guarantor-detail-page input,.guarantor-detail-page select,.guarantor-detail-page textarea{width:100%;box-sizing:border-box;padding:10px;border:1px solid #d8dee8;border-radius:7px}
.guarantor-detail-page textarea{min-height:65px;resize:vertical}
.guarantor-detail-page table{width:100%;border-collapse:collapse;min-width:650px}
.guarantor-detail-page th,.guarantor-detail-page td{padding:11px;border-bottom:1px solid #edf0f4;text-align:left;font-size:12px}
.guarantor-detail-page th{background:#f6f8fb;color:#475467;text-transform:uppercase}
.guarantor-detail-page .table-wrap{overflow-x:auto}
.guarantor-detail-page .notice{background:#fff8df;color:#725500;border-radius:8px;padding:12px;font-size:13px;margin-bottom:14px}
@media(max-width:800px){.guarantor-detail-page .grid{grid-template-columns:1fr 1fr}.guarantor-detail-page .forms{grid-template-columns:1fr}}
@media(max-width:550px){.guarantor-detail-page .grid,.guarantor-detail-page .details{grid-template-columns:1fr}}
</style>

<div class="guarantor-detail-page">
    <div class="top">
        <div>
            <h2>Guarantor Details</h2>
            <div class="muted">
                <?= $e($guarantor['guarantor_name'] ?? $guarantor['full_name'] ?? 'Guarantor') ?>
                · Loan <?= $e($guarantor['loan_number'] ?? ('#' . ($guarantor['loan_id'] ?? ''))) ?>
            </div>
        </div>
        <a href="/guarantors" class="btn light">← Back to guarantors</a>
    </div>

    <div class="grid">
        <div class="card">
            <div class="metric-label">Guaranteed amount</div>
            <div class="metric-value">UGX <?= number_format((float) ($guarantor['guaranteed_amount'] ?? 0), 2) ?></div>
        </div>
        <div class="card">
            <div class="metric-label">Reserved savings</div>
            <div class="metric-value">UGX <?= number_format((float) ($guarantor['reserved_amount'] ?? 0), 2) ?></div>
        </div>
        <div class="card">
            <div class="metric-label">Guarantee status</div>
            <div style="margin-top:10px"><span class="badge"><?= $e($guaranteeStatus) ?></span></div>
        </div>
    </div>

    <div class="card">
        <h3 class="section-title">Guarantor and loan information</h3>
        <div class="details">
            <div><div class="detail-label">Guarantor name</div><div class="detail-value"><?= $e($guarantor['guarantor_name'] ?? $guarantor['full_name'] ?? '—') ?></div></div>
            <div><div class="detail-label">Membership number</div><div class="detail-value"><?= $e($guarantor['membership_number'] ?? '—') ?></div></div>
            <div><div class="detail-label">Phone</div><div class="detail-value"><?= $e($guarantor['phone'] ?? '—') ?></div></div>
            <div><div class="detail-label">Loan number</div><div class="detail-value"><?= $e($guarantor['loan_number'] ?? '—') ?></div></div>
            <div><div class="detail-label">Consent</div><div class="detail-value"><?= $e($consent) ?></div></div>
            <div><div class="detail-label">Verification</div><div class="detail-value"><?= $e($verification) ?></div></div>
            <div><div class="detail-label">Verified by</div><div class="detail-value"><?= $e($guarantor['verified_by_name'] ?? '—') ?></div></div>
            <div><div class="detail-label">Verified at</div><div class="detail-value"><?= $e($guarantor['verified_at'] ?? '—') ?></div></div>
            <div><div class="detail-label">Record created</div><div class="detail-value"><?= $e($guarantor['created_at'] ?? '—') ?></div></div>
        </div>
    </div>

    <div class="card">
        <h3 class="section-title">Consent and verification</h3>
        <div class="forms">
            <form method="POST" action="/guarantors/<?= (int) $guarantor['loan_guarantor_id'] ?>/consent">
                <?= \App\Helpers\Csrf::field() ?>
                <strong>Record guarantor consent</strong>
                <label for="consent_status">Consent decision</label>
                <select name="consent_status" id="consent_status" required>
                    <option value="CONSENTED">Consented</option>
                    <option value="DECLINED">Declined</option>
                    <option value="WITHDRAWN">Withdrawn</option>
                </select>
                <button class="btn blue" style="margin-top:12px" type="submit">Save consent</button>
            </form>

            <form method="POST" action="/guarantors/<?= (int) $guarantor['loan_guarantor_id'] ?>/verify">
                <?= \App\Helpers\Csrf::field() ?>
                <strong>Verify guarantor eligibility</strong>
                <label for="verification_status">Verification decision</label>
                <select name="verification_status" id="verification_status" required>
                    <option value="VERIFIED">Verified</option>
                    <option value="REJECTED">Rejected</option>
                </select>
                <label for="verification_notes">Verification notes</label>
                <textarea name="verification_notes" id="verification_notes" placeholder="Record the verification findings"></textarea>
                <button class="btn green" style="margin-top:12px" type="submit">Save verification</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h3 class="section-title">Savings reservation management</h3>

        <?php if (!$canReserve): ?>
            <div class="notice">
                A reservation can only be made after the guarantor has consented, has been verified and the guarantee remains active.
            </div>
        <?php endif; ?>

        <div class="forms">
            <form method="POST" action="/guarantors/<?= (int) $guarantor['loan_guarantor_id'] ?>/reserve">
                <?= \App\Helpers\Csrf::field() ?>
                <strong>Initial reservation</strong>
                <label for="reserve_amount">Amount (UGX)</label>
                <input type="number" name="amount" id="reserve_amount" min="0.01" step="0.01" required>
                <label for="reserve_reason">Reason</label>
                <textarea name="reason" id="reserve_reason" placeholder="Reason for reservation"></textarea>
                <button class="btn blue" type="submit" style="margin-top:12px" <?= !$canReserve ? 'disabled' : '' ?>>
                    Reserve savings
                </button>
            </form>

            <form method="POST" action="/guarantors/<?= (int) $guarantor['loan_guarantor_id'] ?>/increase-reservation">
                <?= \App\Helpers\Csrf::field() ?>
                <strong>Increase reservation</strong>
                <label for="increase_amount">Additional amount (UGX)</label>
                <input type="number" name="amount" id="increase_amount" min="0.01" step="0.01" required>
                <label for="increase_reason">Reason</label>
                <textarea name="reason" id="increase_reason" placeholder="Reason for increase"></textarea>
                <button class="btn blue" type="submit" style="margin-top:12px" <?= !$canReserve ? 'disabled' : '' ?>>
                    Increase reservation
                </button>
            </form>

            <form method="POST" action="/guarantors/<?= (int) $guarantor['loan_guarantor_id'] ?>/release">
                <?= \App\Helpers\Csrf::field() ?>
                <strong>Release reserved savings</strong>
                <label for="release_amount">Amount to release (UGX)</label>
                <input type="number" name="amount" id="release_amount" min="0.01" max="<?= $e($guarantor['reserved_amount'] ?? 0) ?>" step="0.01" required>
                <label for="release_reason">Reason</label>
                <textarea name="reason" id="release_reason" placeholder="Reason for release"></textarea>
                <button class="btn red" type="submit" style="margin-top:12px" <?= !$canRelease ? 'disabled' : '' ?>>
                    Release reservation
                </button>
            </form>
        </div>
    </div>

    <div class="card">
        <h3 class="section-title">Reservation event history</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Event</th>
                        <th>Amount</th>
                        <th>Balance before</th>
                        <th>Balance after</th>
                        <th>Reason</th>
                        <th>Performed by</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$events): ?>
                    <tr><td colspan="7">No reservation events recorded.</td></tr>
                <?php else: ?>
                    <?php foreach ($events as $event): ?>
                        <tr>
                            <td><?= $e($event['created_at'] ?? '—') ?></td>
                            <td><?= $e($event['event_type'] ?? '—') ?></td>
                            <td>UGX <?= number_format((float) ($event['amount'] ?? 0), 2) ?></td>
                            <td>UGX <?= number_format((float) ($event['balance_before'] ?? 0), 2) ?></td>
                            <td>UGX <?= number_format((float) ($event['balance_after'] ?? 0), 2) ?></td>
                            <td><?= $e($event['reason'] ?? '—') ?></td>
                            <td><?= $e($event['performed_by_name'] ?? $event['performed_by'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
