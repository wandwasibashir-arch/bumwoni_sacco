
<?php
$loans = $loans ?? [];
$members = $members ?? [];
$e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>

<style>
.guarantor-form-page{max-width:900px;margin:0 auto;color:#172033}
.guarantor-form-page .form-heading{margin-bottom:22px}
.guarantor-form-page .form-heading h2{margin:0;font-size:24px}
.guarantor-form-page .form-heading p{margin:6px 0;color:#667085}
.guarantor-form-page .form-card{background:#fff;border:1px solid #e5eaf1;border-radius:12px;padding:24px}
.guarantor-form-page .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}
.guarantor-form-page .field.full{grid-column:1/-1}
.guarantor-form-page label{display:block;font-size:13px;font-weight:650;margin-bottom:7px;color:#344054}
.guarantor-form-page input,.guarantor-form-page select,.guarantor-form-page textarea{width:100%;box-sizing:border-box;border:1px solid #d8dee8;border-radius:8px;padding:11px 12px;font:inherit;background:#fff}
.guarantor-form-page input,.guarantor-form-page select{min-height:43px}
.guarantor-form-page textarea{min-height:95px;resize:vertical}
.guarantor-form-page .hint{font-size:12px;color:#667085;margin-top:5px}
.guarantor-form-page .notice{padding:13px 15px;border-radius:8px;background:#fff8df;color:#725500;font-size:13px;margin-bottom:20px}
.guarantor-form-page .actions{display:flex;gap:10px;justify-content:flex-end;margin-top:24px;flex-wrap:wrap}
.guarantor-form-page .btn{padding:11px 18px;border-radius:8px;text-decoration:none;border:0;font-weight:700;cursor:pointer}
.guarantor-form-page .btn-primary{background:#0054A6;color:#fff}
.guarantor-form-page .btn-light{background:#eef2f6;color:#344054}
@media(max-width:650px){.guarantor-form-page .form-grid{grid-template-columns:1fr}.guarantor-form-page .field.full{grid-column:auto}.guarantor-form-page .form-card{padding:17px}}
</style>

<div class="guarantor-form-page">
    <div class="form-heading">
        <h2>Add Loan Guarantor</h2>
        <p>Register a SACCO member who has agreed to guarantee an existing loan.</p>
    </div>

    <div class="form-card">
        <div class="notice">
            Only active SACCO members should be selected as guarantors. Consent and verification must be completed before savings can be reserved.
        </div>

        <form method="POST" action="/guarantors">
            <?= \App\Helpers\Csrf::field() ?>

            <div class="form-grid">
                <div class="field full">
                    <label for="loan_id">Loan</label>
                    <select id="loan_id" name="loan_id" required>
                        <option value="">Select loan</option>
                        <?php foreach ($loans as $loan): ?>
                            <option value="<?= (int) $loan['loan_id'] ?>">
                                <?= $e($loan['loan_number'] ?? ('Loan #' . $loan['loan_id'])) ?>
                                — <?= $e($loan['borrower_name'] ?? 'Borrower') ?>
                                — UGX <?= number_format((float) ($loan['outstanding_principal'] ?? $loan['approved_principal'] ?? 0), 2) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!$loans): ?>
                        <div class="hint">No eligible approved or active loans were found.</div>
                    <?php endif; ?>
                </div>

                <div class="field full">
                    <label for="guarantor_member_id">Guarantor member</label>
                    <select id="guarantor_member_id" name="guarantor_member_id" required>
                        <option value="">Select active member</option>
                        <?php foreach ($members as $member): ?>
                            <option value="<?= (int) $member['member_id'] ?>">
                                <?= $e($member['membership_number'] ?? '') ?>
                                — <?= $e(trim(($member['first_name'] ?? '') . ' ' . ($member['middle_name'] ?? '') . ' ' . ($member['last_name'] ?? ''))) ?>
                                — <?= $e($member['phone'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!$members): ?>
                        <div class="hint">No active members are currently available.</div>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="guaranteed_amount">Guaranteed amount (UGX)</label>
                    <input type="number" id="guaranteed_amount" name="guaranteed_amount"
                           min="1" step="0.01" required placeholder="e.g. 500000">
                </div>

                <div class="field">
                    <label>Initial consent status</label>
                    <input type="text" value="PENDING — to be recorded separately" readonly>
                    <div class="hint">Do not mark consent as given without the member's confirmation.</div>
                </div>
            </div>

            <div class="actions">
                <a href="/guarantors" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-primary" <?= (!$loans || !$members) ? 'disabled' : '' ?>>
                    Save Guarantor
                </button>
            </div>
        </form>
    </div>
</div>
