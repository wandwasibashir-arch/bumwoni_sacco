<?php

declare(strict_types=1);

$security = $security ?? [];
$documents = $security['documents'] ?? [];

$e = static fn($value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$securityId = (int) ($security['loan_security_id'] ?? 0);
$status = strtoupper((string) ($security['security_status'] ?? 'PLEDGED'));

$isClosed = in_array(
    $status,
    ['RELEASED', 'REALIZED', 'REJECTED'],
    true
);

$securityTypes = [
    'LAND_TITLE' => 'Land Title',
    'HOUSEHOLD_PROPERTY' => 'Household Property',
    'BUSINESS_ASSET' => 'Business Asset',
];

?>

<style>
.security-detail-page{color:#172033}
.security-detail-page .top{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:20px}
.security-detail-page h2{margin:0;font-size:23px}
.security-detail-page .muted{color:#667085;font-size:13px;margin-top:5px}
.security-detail-page .btn{display:inline-block;padding:10px 14px;border:0;border-radius:7px;text-decoration:none;font-weight:700;font-size:13px;cursor:pointer}
.security-detail-page .blue{background:#0054A6;color:#fff}
.security-detail-page .green{background:#009639;color:#fff}
.security-detail-page .red{background:#b42318;color:#fff}
.security-detail-page .light{background:#eef2f6;color:#344054}
.security-detail-page .panel{background:#fff;border:1px solid #e5eaf1;border-radius:11px;padding:19px;margin-bottom:18px}
.security-detail-page .metrics{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:18px}
.security-detail-page .metric-label{font-size:12px;color:#667085}
.security-detail-page .metric-value{font-size:20px;font-weight:800;margin-top:7px}
.security-detail-page .section-title{font-size:16px;font-weight:750;margin:0 0 16px}
.security-detail-page .details{display:grid;grid-template-columns:1fr 1fr;gap:17px}
.security-detail-page .detail-label{font-size:12px;color:#667085;margin-bottom:5px}
.security-detail-page .detail-value{font-size:14px;font-weight:650;overflow-wrap:anywhere}
.security-detail-page .badge{display:inline-block;padding:5px 10px;border-radius:20px;font-size:11px;font-weight:750;background:#eef2f6}
.security-detail-page .badge.success{background:#e7f7ee;color:#167344}
.security-detail-page .badge.warning{background:#fff6d8;color:#8a6500}
.security-detail-page .badge.danger{background:#fdeaea;color:#b42318}
.security-detail-page .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.security-detail-page label{display:block;font-size:12px;font-weight:700;margin:10px 0 6px}
.security-detail-page input,.security-detail-page select,.security-detail-page textarea{width:100%;box-sizing:border-box;padding:10px;border:1px solid #d8dee8;border-radius:7px;background:#fff;color:#172033}
.security-detail-page textarea{min-height:75px;resize:vertical}
.security-detail-page .table-wrap{overflow-x:auto}
.security-detail-page table{width:100%;border-collapse:collapse;min-width:650px}
.security-detail-page th,.security-detail-page td{padding:12px;border-bottom:1px solid #edf0f4;text-align:left;font-size:12px}
.security-detail-page th{background:#f6f8fb;color:#475467;text-transform:uppercase}
.security-detail-page .notice{padding:12px;background:#fff8df;color:#725500;border-radius:8px;font-size:13px;margin-bottom:14px}
.security-detail-page .doc-link{color:#0054A6;font-weight:700;text-decoration:none}
.security-detail-page .actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px}
.security-detail-page .btn:hover{opacity:.9}
@media(max-width:750px){
    .security-detail-page .metrics{grid-template-columns:1fr 1fr}
    .security-detail-page .form-grid{grid-template-columns:1fr}
}
@media(max-width:520px){
    .security-detail-page .metrics,
    .security-detail-page .details{grid-template-columns:1fr}
}
</style>

<div class="security-detail-page">

    <div class="top">
        <div>
            <h2>Loan Security Details</h2>
            <div class="muted">
                <?= $e(str_replace('_', ' ', $security['security_type'] ?? 'Security')) ?>
                ·
                <?= $e($security['loan_number'] ?? ('Loan #' . ($security['loan_id'] ?? ''))) ?>
            </div>
        </div>

        <a href="/loan-securities" class="btn light">
            ← Back to securities
        </a>
    </div>

    <!-- SUMMARY -->
    <div class="metrics">

        <div class="panel">
            <div class="metric-label">Estimated value</div>
            <div class="metric-value">
                UGX <?= number_format((float) ($security['estimated_value'] ?? 0), 2) ?>
            </div>
        </div>

        <div class="panel">
            <div class="metric-label">Security status</div>
            <div style="margin-top:10px">
                <span class="badge <?= $status === 'VERIFIED' ? 'success' : ($status === 'REJECTED' ? 'danger' : 'warning') ?>">
                    <?= $e($status) ?>
                </span>
            </div>
        </div>

        <div class="panel">
            <div class="metric-label">Ownership verification</div>
            <div class="metric-value">
                <?= !empty($security['ownership_verified']) ? 'Verified' : 'Not verified' ?>
            </div>
        </div>

    </div>

    <!-- ASSET INFORMATION -->
    <div class="panel">

        <h3 class="section-title">Asset information</h3>

        <div class="details">

            <div>
                <div class="detail-label">Loan number</div>
                <div class="detail-value">
                    <?= $e($security['loan_number'] ?? '—') ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Security type</div>
                <div class="detail-value">
                    <?= $e($securityTypes[$security['security_type'] ?? ''] ?? '—') ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Owner name</div>
                <div class="detail-value">
                    <?= $e($security['owner_name'] ?? '—') ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Estimated value</div>
                <div class="detail-value">
                    UGX <?= number_format((float) ($security['estimated_value'] ?? 0), 2) ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Valuation date</div>
                <div class="detail-value">
                    <?= $e($security['valuation_date'] ?? '—') ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Identification reference</div>
                <div class="detail-value">
                    <?= $e($security['identification_reference'] ?? '—') ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Location</div>
                <div class="detail-value">
                    <?= $e($security['location_description'] ?? '—') ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Created</div>
                <div class="detail-value">
                    <?= $e($security['created_at'] ?? '—') ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Verified by</div>
                <div class="detail-value">
                    <?= $e($security['verified_by_name'] ?? '—') ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Verified at</div>
                <div class="detail-value">
                    <?= $e($security['verified_at'] ?? '—') ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Released by</div>
                <div class="detail-value">
                    <?= $e($security['released_by_name'] ?? '—') ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Released at</div>
                <div class="detail-value">
                    <?= $e($security['released_at'] ?? '—') ?>
                </div>
            </div>

            <div style="grid-column:1/-1">
                <div class="detail-label">Description</div>
                <div class="detail-value">
                    <?= nl2br($e($security['description'] ?? '')) ?>
                </div>
            </div>

            <div style="grid-column:1/-1">
                <div class="detail-label">Verification notes</div>
                <div class="detail-value">
                    <?= nl2br($e($security['verification_notes'] ?? '—')) ?>
                </div>
            </div>

        </div>
    </div>

    <!-- UPDATE SECURITY -->
    <?php if (!$isClosed): ?>

        <div class="panel">

            <h3 class="section-title">Update security information</h3>

            <form method="POST"
                  action="/loan-securities/<?= $securityId ?>/update">

                <?= \App\Helpers\Csrf::field() ?>

                <div class="form-grid">

                    <div>
                        <label for="security_type">Security type</label>

                        <select name="security_type" id="security_type" required>
                            <?php foreach ($securityTypes as $value => $label): ?>
                                <option value="<?= $e($value) ?>"
                                    <?= ($security['security_type'] ?? '') === $value ? 'selected' : '' ?>>
                                    <?= $e($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="owner_name">Owner name</label>

                        <input
                            type="text"
                            id="owner_name"
                            name="owner_name"
                            maxlength="160"
                            value="<?= $e($security['owner_name'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div>
                        <label for="estimated_value">Estimated value (UGX)</label>

                        <input
                            type="number"
                            id="estimated_value"
                            name="estimated_value"
                            min="0.01"
                            step="0.01"
                            value="<?= $e($security['estimated_value'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div>
                        <label for="valuation_date">Valuation date</label>

                        <input
                            type="date"
                            id="valuation_date"
                            name="valuation_date"
                            value="<?= $e($security['valuation_date'] ?? '') ?>"
                        >
                    </div>

                    <div>
                        <label for="identification_reference">
                            Identification reference
                        </label>

                        <input
                            type="text"
                            id="identification_reference"
                            name="identification_reference"
                            maxlength="150"
                            value="<?= $e($security['identification_reference'] ?? '') ?>"
                        >
                    </div>

                    <div style="grid-column:1/-1">
                        <label for="description">Description</label>

                        <textarea
                            id="description"
                            name="description"
                            required
                        ><?= $e($security['description'] ?? '') ?></textarea>
                    </div>

                    <div style="grid-column:1/-1">
                        <label for="location_description">
                            Location description
                        </label>

                        <textarea
                            id="location_description"
                            name="location_description"
                            maxlength="500"
                        ><?= $e($security['location_description'] ?? '') ?></textarea>
                    </div>

                </div>

                <div class="actions">
                    <button type="submit" class="btn blue">
                        Update security
                    </button>
                </div>

            </form>
        </div>

    <?php endif; ?>

    <!-- OWNERSHIP VERIFICATION -->
    <div class="panel">

        <h3 class="section-title">Ownership verification</h3>

        <?php if ($isClosed): ?>

            <div class="notice">
                This security record is <?= $e(strtolower($status)) ?>.
                Verification changes are unavailable.
            </div>

        <?php else: ?>

            <form method="POST"
                  action="/loan-securities/<?= $securityId ?>/verify">

                <?= \App\Helpers\Csrf::field() ?>

                <label for="decision">Verification decision</label>

                <select name="decision" id="decision" required>
                    <option value="VERIFIED">
                        Ownership verified
                    </option>

                    <option value="REJECTED">
                        Ownership rejected
                    </option>
                </select>

                <label for="verification_notes">Verification notes</label>

                <textarea
                    name="verification_notes"
                    id="verification_notes"
                    placeholder="Record how ownership was checked and the findings"
                ><?= $e($security['verification_notes'] ?? '') ?></textarea>

                <div class="actions">
                    <button type="submit" class="btn green">
                        Save verification
                    </button>
                </div>

            </form>

        <?php endif; ?>

    </div>

    <!-- SECURITY DOCUMENTS -->
    <div class="panel">

        <h3 class="section-title">Security documents</h3>

        <?php if (!$isClosed): ?>

            <form method="POST"
                  action="/loan-securities/<?= $securityId ?>/documents"
                  enctype="multipart/form-data">

                <?= \App\Helpers\Csrf::field() ?>

                <div class="form-grid">

                    <div>
                        <label for="document_type">Document type</label>

                        <input
                            type="text"
                            name="document_type"
                            id="document_type"
                            maxlength="80"
                            required
                            placeholder="e.g. Land title copy"
                        >
                    </div>

                    <div>
                        <label for="document">
                            Select document (PDF, JPEG or PNG; max 5 MB)
                        </label>

                        <input
                            type="file"
                            name="document"
                            id="document"
                            accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                            required
                        >
                    </div>

                </div>

                <div class="actions">
                    <button type="submit" class="btn blue">
                        Upload document
                    </button>
                </div>

            </form>

        <?php endif; ?>

        <div class="table-wrap" style="margin-top:18px">

            <table>

                <thead>
                    <tr>
                        <th>Document type</th>
                        <th>Original filename</th>
                        <th>File type</th>
                        <th>Size</th>
                        <th>Uploaded by</th>
                        <th>Upload date</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!$documents): ?>

                    <tr>
                        <td colspan="7">
                            No supporting documents uploaded.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($documents as $document): ?>

                        <tr>

                            <td>
                                <?= $e($document['document_type'] ?? '—') ?>
                            </td>

                            <td>
                                <?= $e($document['original_file_name'] ?? '—') ?>
                            </td>

                            <td>
                                <?= $e($document['mime_type'] ?? '—') ?>
                            </td>

                            <td>
                                <?= number_format(
                                    ((int) ($document['file_size_bytes'] ?? 0)) / 1024,
                                    1
                                ) ?> KB
                            </td>

                            <td>
                                <?= $e(
                                    $document['uploaded_by_name']
                                    ?? $document['uploaded_by']
                                    ?? '—'
                                ) ?>
                            </td>

                            <td>
                                <?= $e($document['uploaded_at'] ?? '—') ?>
                            </td>

                            <td>
                                <a
                                    class="doc-link"
                                    href="/loan-security-documents/<?= (int) ($document['security_document_id'] ?? 0) ?>/download"
                                >
                                    Download
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <!-- RELEASE SECURITY -->
    <div class="panel">

        <h3 class="section-title">Release security</h3>

        <?php if ($status === 'RELEASED'): ?>

            <div class="notice">
                This security has already been released.
            </div>

        <?php elseif ($status === 'REALIZED'): ?>

            <div class="notice">
                This security has been marked as realized.
                Review the related loan and accounting records.
            </div>

        <?php elseif ($status === 'REJECTED'): ?>

            <div class="notice">
                This security was rejected and cannot be released.
            </div>

        <?php else: ?>

            <div class="notice">
                Release should only happen after the secured loan has been
                settled or cancelled. A written-off loan must not
                automatically release pledged security.
            </div>

            <form
                method="POST"
                action="/loan-securities/<?= $securityId ?>/release"
                onsubmit="return confirm('Are you sure you want to release this security?');"
            >

                <?= \App\Helpers\Csrf::field() ?>

                <button type="submit" class="btn red">
                    Release security
                </button>

            </form>

        <?php endif; ?>

    </div>

</div>
