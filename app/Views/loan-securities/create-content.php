
<?php
$loans = $loans ?? [];
$e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>

<style>
.security-create-page{max-width:950px;margin:0 auto;color:#172033}
.security-create-page .heading{margin-bottom:20px}
.security-create-page h2{font-size:24px;margin:0}
.security-create-page .muted{font-size:13px;color:#667085;margin-top:6px}
.security-create-page .panel{background:#fff;border:1px solid #e5eaf1;border-radius:12px;padding:24px}
.security-create-page .notice{background:#fff8df;color:#725500;padding:13px 15px;border-radius:8px;font-size:13px;margin-bottom:20px}
.security-create-page .grid{display:grid;grid-template-columns:1fr 1fr;gap:17px}
.security-create-page .field.full{grid-column:1/-1}
.security-create-page label{display:block;font-size:13px;font-weight:700;margin-bottom:7px;color:#344054}
.security-create-page input,.security-create-page select,.security-create-page textarea{width:100%;box-sizing:border-box;border:1px solid #d8dee8;border-radius:8px;padding:11px 12px;font:inherit;background:#fff}
.security-create-page input,.security-create-page select{min-height:43px}
.security-create-page textarea{min-height:90px;resize:vertical}
.security-create-page .hint{font-size:12px;color:#667085;margin-top:5px}
.security-create-page .actions{display:flex;justify-content:flex-end;gap:10px;margin-top:24px;flex-wrap:wrap}
.security-create-page .btn{border:0;border-radius:8px;padding:11px 18px;text-decoration:none;font-weight:700;cursor:pointer}
.security-create-page .primary{background:#0054A6;color:#fff}
.security-create-page .light{background:#eef2f6;color:#344054}
@media(max-width:650px){.security-create-page .grid{grid-template-columns:1fr}.security-create-page .field.full{grid-column:auto}.security-create-page .panel{padding:17px}}
</style>

<div class="security-create-page">
    <div class="heading">
        <h2>Register Loan Security</h2>
        <div class="muted">Record an asset pledged to secure an existing loan.</div>
    </div>

    <div class="panel">
        <div class="notice">
            Register accurate asset details and ownership information. Upload supporting documents after saving the security record. Verification must be completed before the asset is treated as verified security.
        </div>

        <form method="POST" action="/loan-securities">
            <?= \App\Helpers\Csrf::field() ?>

            <div class="grid">
                <div class="field full">
                    <label for="loan_id">Loan</label>
                    <select name="loan_id" id="loan_id" required>
                        <option value="">Select loan</option>
                        <?php foreach ($loans as $loan): ?>
                            <option value="<?= (int) $loan['loan_id'] ?>">
                                <?= $e($loan['loan_number'] ?? ('Loan #' . $loan['loan_id'])) ?>
                                — <?= $e($loan['borrower_name'] ?? 'Borrower') ?>
                                — Outstanding: UGX <?= number_format((float) ($loan['outstanding_principal'] ?? 0), 2) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!$loans): ?>
                        <div class="hint">No eligible loans were found.</div>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="security_type">Security type</label>
                    <select name="security_type" id="security_type" required>
                        <option value="">Select type</option>
                        <option value="LAND_TITLE">Land title</option>
                        <option value="HOUSEHOLD_PROPERTY">Household property</option>
                        <option value="BUSINESS_ASSET">Business asset</option>
                    </select>
                </div>

                <div class="field">
                    <label for="owner_name">Registered / declared owner name</label>
                    <input type="text" name="owner_name" id="owner_name" maxlength="160" required>
                </div>

                <div class="field full">
                    <label for="description">Asset description</label>
                    <textarea name="description" id="description" required
                              placeholder="Describe the asset, condition, identifying features and any relevant details"></textarea>
                </div>

                <div class="field">
                    <label for="estimated_value">Estimated value (UGX)</label>
                    <input type="number" name="estimated_value" id="estimated_value"
                           min="0.01" step="0.01" required>
                </div>

                <div class="field">
                    <label for="valuation_date">Valuation date</label>
                    <input type="date" name="valuation_date" id="valuation_date">
                </div>

                <div class="field full">
                    <label for="location_description">Asset location</label>
                    <textarea name="location_description" id="location_description"
                              maxlength="500" placeholder="District, sub-county, village or physical location"></textarea>
                </div>

                <div class="field full">
                    <label for="identification_reference">Identification reference</label>
                    <input type="text" name="identification_reference" id="identification_reference"
                           maxlength="150" placeholder="e.g. land title number, serial number or asset reference">
                    <div class="hint">Enter a reference where applicable. Do not enter sensitive access credentials.</div>
                </div>
            </div>

            <div class="actions">
                <a href="/loan-securities" class="btn light">Cancel</a>
                <button type="submit" class="btn primary" <?= !$loans ? 'disabled' : '' ?>>
                    Save Security
                </button>
            </div>
        </form>
    </div>
</div>
