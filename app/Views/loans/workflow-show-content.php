<?php

use App\Helpers\Settings;

$success = \App\Helpers\Session::getFlash('success');
$error = \App\Helpers\Session::getFlash('error');

function loanWorkflowShowEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$money = static fn ($value): string => Settings::money((float) ($value ?? 0));

$formatDate = static function ($value): string {
    if (empty($value)) {
        return '';
    }

    $timestamp = strtotime((string) $value);

    return $timestamp !== false
        ? date(Settings::dateFormat(), $timestamp)
        : '';
};

$currencyCode = Settings::currencyCode();

$loanId = (int) ($application['loan_id'] ?? 0);
$applicationId = (int) $application['loan_application_id'];
$approved = $loanId > 0;
$requiresGuarantors = (int) $application['requires_guarantors'] === 1;
$requiresSecurity = (int) $application['requires_security'] === 1;

$verifiedGuarantors = count(array_filter(
    $application['guarantors'],
    fn($g) => $g['verification_status'] === 'VERIFIED'
));

$verifiedSecurities = count(array_filter(
    $application['securities'],
    fn($s) => $s['security_status'] === 'VERIFIED'
));

$remaining = $approved
    ? max(0, (float) $application['approved_principal'] - (float) $application['total_disbursed'])
    : 0;
?>

<div class="page-header loan-workflow-header">
    <div>
        <h1>Loan Assessment</h1>
        <p>Application <?= loanWorkflowShowEscape($application['application_number']) ?></p>
    </div>
    <a href="/loans/workflow" class="btn btn-secondary">Back to Queue</a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= loanWorkflowShowEscape($success) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= loanWorkflowShowEscape($error) ?></div>
<?php endif; ?>

<div class="loan-workflow-panel">
    <h3>Application Information</h3>

    <div class="loan-detail-grid">
        <div>
            <label>Borrower</label>
            <strong>
                <?= loanWorkflowShowEscape(trim(
                    $application['first_name'] . ' ' .
                    ($application['middle_name'] ?? '') . ' ' .
                    $application['last_name']
                )) ?>
            </strong>
        </div>
        <div>
            <label>Borrower Type</label>
            <strong><?= loanWorkflowShowEscape($application['borrower_type']) ?></strong>
        </div>
        <div>
            <label>Phone</label>
            <strong><?= loanWorkflowShowEscape($application['phone']) ?></strong>
        </div>
        <div>
            <label>NIN</label>
            <strong><?= loanWorkflowShowEscape($application['nin'] ?? 'Not provided') ?></strong>
        </div>
        <div>
            <label>Loan Product</label>
            <strong><?= loanWorkflowShowEscape($application['product_name']) ?></strong>
        </div>
        <div>
            <label>Requested Amount</label>
            <strong><?= loanWorkflowShowEscape($money($application['requested_amount'])) ?></strong>
        </div>
        <div>
            <label>Requested Term</label>
            <strong><?= (int) $application['requested_term_months'] ?> months</strong>
        </div>
        <div>
            <label>Repayment Method</label>
            <strong><?= loanWorkflowShowEscape(str_replace('_', ' ', $application['proposed_repayment_method'])) ?></strong>
        </div>
        <div>
            <label>Application Date</label>
            <strong><?= loanWorkflowShowEscape($formatDate($application['application_date'])) ?></strong>
        </div>
        <div>
            <label>Application Status</label>
            <strong><?= loanWorkflowShowEscape(str_replace('_', ' ', $application['application_status'])) ?></strong>
        </div>
    </div>

    <div class="loan-purpose">
        <label>Loan Purpose</label>
        <p><?= nl2br(loanWorkflowShowEscape($application['purpose'])) ?></p>
    </div>
</div>

<?php if (!$approved && in_array($application['application_status'], ['SUBMITTED', 'UNDER_REVIEW'], true)): ?>

    <?php if ($application['application_status'] === 'SUBMITTED'): ?>
        <div class="loan-workflow-panel">
            <h3>Assessment</h3>
            <p>Move this application into the assessment process before making a decision.</p>
            <form method="POST" action="/loans/workflow/<?= $applicationId ?>/review">
                <?= \App\Helpers\Csrf::field() ?>
                <button type="submit" class="btn btn-primary">Start Assessment</button>
            </form>
        </div>
    <?php endif; ?>

    <div class="loan-workflow-panel">
        <h3>Loan Decision</h3>
        <p>Only a user assigned the Loan Officer role can approve or reject an application.</p>

        <form method="POST" action="/loans/workflow/<?= $applicationId ?>/decide" class="loan-workflow-form">
            <?= \App\Helpers\Csrf::field() ?>

            <div class="form-grid">
                <div class="form-group">
                    <label>Decision</label>
                    <select name="decision" required>
                        <option value="APPROVED">Approve</option>
                        <option value="REJECTED">Reject</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Approved Amount (<?= loanWorkflowShowEscape($currencyCode) ?>)</label>
                    <input
                        type="number"
                        name="approved_amount"
                        min="1"
                        step="0.01"
                        value="<?= loanWorkflowShowEscape($application['requested_amount']) ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Approved Term (Months)</label>
                    <input
                        type="number"
                        name="approved_term_months"
                        min="1"
                        value="<?= (int) $application['requested_term_months'] ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Monthly Interest Rate (%)</label>
                    <input
                        type="number"
                        name="interest_rate_monthly"
                        min="0"
                        step="0.0001"
                        value="<?= $application['borrower_type'] === 'MEMBER'
                            ? loanWorkflowShowEscape($application['member_monthly_rate'])
                            : loanWorkflowShowEscape($application['non_member_monthly_rate']) ?>"
                    >
                </div>
            </div>

            <div class="form-group">
                <label>Assessment / Decision Notes</label>
                <textarea name="decision_notes" rows="3" placeholder="Enter assessment findings and decision reasons"></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Submit Decision</button>
        </form>
    </div>

    <div class="loan-workflow-panel">
        <h3>Cancel Loan Application</h3>
        <p>
            Use this option when the borrower withdraws the application
            or the application should no longer proceed.
            A cancelled application cannot be approved or disbursed.
        </p>

        <form
            method="POST"
            action="/loans/workflow/<?= $applicationId ?>/cancel"
            class="loan-workflow-form"
            onsubmit="return confirm('Are you sure you want to cancel this loan application? This action cannot be undone.');"
        >
            <?= \App\Helpers\Csrf::field() ?>

            <div class="form-group">
                <label>Reason for Cancellation</label>
                <textarea
                    name="cancellation_reason"
                    rows="3"
                    required
                    maxlength="1000"
                    placeholder="Enter the reason for cancelling this application"
                ></textarea>
            </div>

            <button type="submit" class="btn btn-danger">
                Cancel Application
            </button>
        </form>
    </div>

<?php endif; ?>

<?php if ($approved): ?>

    <div class="loan-workflow-panel">
        <h3>Loan Account Summary</h3>

        <div class="loan-detail-grid">
            <div>
                <label>Loan Number</label>
                <strong><?= loanWorkflowShowEscape($application['loan_number']) ?></strong>
            </div>
            <div>
                <label>Approved Principal</label>
                <strong><?= loanWorkflowShowEscape($money($application['approved_principal'])) ?></strong>
            </div>
            <div>
                <label>Total Disbursed</label>
                <strong><?= loanWorkflowShowEscape($money($application['total_disbursed'])) ?></strong>
            </div>
            <div>
                <label>Remaining Approval</label>
                <strong><?= loanWorkflowShowEscape($money($remaining)) ?></strong>
            </div>
            <div>
                <label>Outstanding Principal</label>
                <strong><?= loanWorkflowShowEscape($money($application['outstanding_principal'])) ?></strong>
            </div>
            <div>
                <label>Accrued Interest</label>
                <strong><?= loanWorkflowShowEscape($money($application['accrued_interest'])) ?></strong>
            </div>
            <div>
                <label>Monthly Interest Rate</label>
                <strong><?= number_format((float) $application['interest_rate_monthly'], 4) ?>%</strong>
            </div>
            <div>
                <label>Loan Status</label>
                <strong><?= loanWorkflowShowEscape($application['loan_status']) ?></strong>
            </div>
        </div>
    </div>

    <div class="loan-workflow-panel">
        <h3>Guarantors</h3>

        <p>
            Verified: <?= $verifiedGuarantors ?>
            <?php if ($requiresGuarantors): ?>
                / <?= (int) $application['min_guarantors'] ?> required
            <?php else: ?>
                (Optional for this product)
            <?php endif; ?>
        </p>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Guarantor</th>
                        <th>Membership No.</th>
                        <th>Phone</th>
                        <th>Guaranteed Amount</th>
                        <th>Consent</th>
                        <th>Verification</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($application['guarantors'] as $g): ?>
                        <tr>
                            <td><?= loanWorkflowShowEscape($g['guarantor_name']) ?></td>
                            <td><?= loanWorkflowShowEscape($g['membership_number']) ?></td>
                            <td><?= loanWorkflowShowEscape($g['phone']) ?></td>
                            <td><?= loanWorkflowShowEscape($money($g['guaranteed_amount'])) ?></td>
                            <td><?= loanWorkflowShowEscape($g['consent_status']) ?></td>
                            <td><?= loanWorkflowShowEscape($g['verification_status']) ?></td>
                            <td>
                                <?php if ($g['verification_status'] === 'PENDING'): ?>
                                    <form method="POST" action="/loans/guarantors/<?= (int) $g['loan_guarantor_id'] ?>/verify">
                                        <?= \App\Helpers\Csrf::field() ?>
                                        <input type="hidden" name="application_id" value="<?= $applicationId ?>">
                                        <button class="btn btn-sm btn-primary" type="submit">Verify & Reserve</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($application['guarantors'])): ?>
                        <tr><td colspan="7">No guarantors have been registered.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h4>Add Guarantor</h4>
        <form method="POST" action="/loans/<?= $loanId ?>/guarantors" class="loan-workflow-form">
            <?= \App\Helpers\Csrf::field() ?>
            <input type="hidden" name="application_id" value="<?= $applicationId ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label>Active SACCO Member</label>
                    <select name="guarantor_member_id" required>
                        <option value="">Select guarantor</option>
                        <?php foreach ($eligibleGuarantors as $member): ?>
                            <option value="<?= (int) $member['member_id'] ?>">
                                <?= loanWorkflowShowEscape($member['full_name']) ?>
                                — <?= loanWorkflowShowEscape($member['membership_number']) ?>
                                (Available <?= loanWorkflowShowEscape($money($member['available_balance'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Guaranteed Amount (<?= loanWorkflowShowEscape($currencyCode) ?>)</label>
                    <input type="number" name="guaranteed_amount" min="1" step="0.01" required>
                </div>
            </div>
            <p class="form-hint">Confirm that the guarantor has provided consent before registering them.</p>
            <button type="submit" class="btn btn-primary">Add Guarantor</button>
        </form>
    </div>

    <div class="loan-workflow-panel">
        <h3>Loan Securities</h3>
        <p>Verified securities: <?= $verifiedSecurities ?></p>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Owner</th>
                        <th>Estimated Value</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($application['securities'] as $security): ?>
                        <tr>
                            <td><?= loanWorkflowShowEscape($security['security_type']) ?></td>
                            <td><?= loanWorkflowShowEscape($security['description']) ?></td>
                            <td><?= loanWorkflowShowEscape($security['owner_name']) ?></td>
                            <td><?= loanWorkflowShowEscape($money($security['estimated_value'])) ?></td>
                            <td><?= loanWorkflowShowEscape($security['security_status']) ?></td>
                            <td>
                                <?php if ($security['security_status'] === 'PLEDGED'): ?>
                                    <form method="POST" action="/loans/securities/<?= (int) $security['loan_security_id'] ?>/verify">
                                        <?= \App\Helpers\Csrf::field() ?>
                                        <input type="hidden" name="application_id" value="<?= $applicationId ?>">
                                        <input type="text" name="verification_notes" placeholder="Verification notes">
                                        <button class="btn btn-sm btn-primary" type="submit">Verify</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($application['securities'])): ?>
                        <tr><td colspan="6">No securities have been registered.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h4>Add Security</h4>
        <form method="POST" action="/loans/<?= $loanId ?>/securities" class="loan-workflow-form">
            <?= \App\Helpers\Csrf::field() ?>
            <input type="hidden" name="application_id" value="<?= $applicationId ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label>Security Type</label>
                    <select name="security_type" required>
                        <option value="">Select type</option>
                        <option value="LAND_TITLE">Land Title</option>
                        <option value="HOUSEHOLD_PROPERTY">Household Property</option>
                        <option value="BUSINESS_ASSET">Business Asset</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Owner Name</label>
                    <input type="text" name="owner_name" required>
                </div>
                <div class="form-group">
                    <label>Estimated Value (<?= loanWorkflowShowEscape($currencyCode) ?>)</label>
                    <input type="number" name="estimated_value" min="0" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Location</label>
                    <input type="text" name="location_description">
                </div>
                <div class="form-group">
                    <label>Identification / Document Reference</label>
                    <input type="text" name="identification_reference">
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="3" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Add Security</button>
        </form>
    </div>

    <div class="loan-workflow-panel">
        <h3>Disbursement</h3>
        <p>Remaining approved amount: <strong><?= loanWorkflowShowEscape($money($remaining)) ?></strong></p>

        <?php if ($remaining > 0): ?>
            <form method="POST" action="/loans/<?= $loanId ?>/disburse" class="loan-workflow-form">
                <?= \App\Helpers\Csrf::field() ?>
                <input type="hidden" name="application_id" value="<?= $applicationId ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label>Disbursement Amount (<?= loanWorkflowShowEscape($currencyCode) ?>)</label>
                        <input type="number" name="amount" min="0.01" max="<?= $remaining ?>" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Disbursement Date</label>
                        <input type="date" name="disbursement_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Payment Method</label>
                        <select name="payment_method" required>
                            <option value="CASH">Cash</option>
                            <option value="BANK_TRANSFER">Bank Transfer</option>
                            <option value="MOBILE_MONEY">Mobile Money</option>
                            <option value="CHEQUE">Cheque</option>
                            <option value="OTHER">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Payment Reference</label>
                        <input type="text" name="destination_reference">
                    </div>
                </div>

                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" rows="2"></textarea>
                </div>

                <button type="submit" class="btn btn-primary"
                    onclick="return confirm('Post this loan disbursement?')">
                    Record Disbursement
                </button>
            </form>
        <?php else: ?>
            <p class="loan-complete-message">The full approved amount has been disbursed.</p>
        <?php endif; ?>
    </div>

    <div class="loan-workflow-panel">
        <h3>Disbursement History</h3>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>Processed By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($application['disbursements'] as $d): ?>
                        <tr>
                            <td><?= loanWorkflowShowEscape($d['disbursement_reference']) ?></td>
                            <td><?= loanWorkflowShowEscape($formatDate($d['disbursement_date'])) ?></td>
                            <td><?= loanWorkflowShowEscape($money($d['amount'])) ?></td>
                            <td><?= loanWorkflowShowEscape($d['payment_method']) ?></td>
                            <td><?= loanWorkflowShowEscape($d['status']) ?></td>
                            <td><?= loanWorkflowShowEscape($d['disbursed_by_name']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($application['disbursements'])): ?>
                        <tr><td colspan="6">No disbursements recorded yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="loan-workflow-panel">
        <h3>Repayment Schedule</h3>

        <?php if (($application['repayment_method'] ?? '') === 'FLEXIBLE'): ?>

            <?php
            $outstandingPrincipal = (float) ($application['outstanding_principal'] ?? 0);
            $accruedInterest = (float) ($application['accrued_interest'] ?? 0);
            $monthlyRate = (float) ($application['interest_rate_monthly'] ?? 0);
            $maturityDate = $application['maturity_date'] ?? null;

            $monthlyInterestEstimate = round(
                $outstandingPrincipal * ($monthlyRate / 100),
                2
            );

            $remainingMonths = 0;

            if ($outstandingPrincipal > 0 && !empty($maturityDate)) {
                try {
                    $today = new DateTimeImmutable(date('Y-m-d'));
                    $maturity = new DateTimeImmutable($maturityDate);

                    if ($maturity > $today) {
                        $difference = $today->diff($maturity);

                        $remainingMonths =
                            ($difference->y * 12)
                            + $difference->m
                            + ($difference->d > 0 ? 1 : 0);
                    }
                } catch (Throwable $e) {
                    $remainingMonths = 0;
                }
            }

            $projectedFutureInterest = round(
                $monthlyInterestEstimate * $remainingMonths,
                2
            );

            $estimatedTotalRepayment = round(
                $outstandingPrincipal
                + $accruedInterest
                + $projectedFutureInterest,
                2
            );
            ?>

            <?php if ($outstandingPrincipal <= 0): ?>

                <div class="alert alert-info">
                    No outstanding principal is currently available for repayment projection.
                </div>

            <?php else: ?>

                <div class="alert alert-info">
                    <strong>Flexible repayment arrangement</strong>
                    <p>
                        The borrower may repay principal at any time. Monthly interest
                        is calculated on the outstanding principal. Any remaining
                        principal must be cleared by the maturity date.
                    </p>
                </div>

                <div class="loan-detail-grid">
                    <div>
                        <label>Outstanding Principal</label>
                        <strong><?= loanWorkflowShowEscape($money($outstandingPrincipal)) ?></strong>
                    </div>

                    <div>
                        <label>Monthly Interest Rate</label>
                        <strong><?= number_format($monthlyRate, 4) ?>%</strong>
                    </div>

                    <div>
                        <label>Estimated Monthly Interest</label>
                        <strong><?= loanWorkflowShowEscape($money($monthlyInterestEstimate)) ?></strong>
                    </div>

                    <div>
                        <label>Accrued Unpaid Interest</label>
                        <strong><?= loanWorkflowShowEscape($money($accruedInterest)) ?></strong>
                    </div>

                    <div>
                        <label>Remaining Term</label>
                        <strong><?= $remainingMonths ?> month(s)</strong>
                    </div>

                    <div>
                        <label>Maturity Date</label>
                        <strong>
                            <?= !empty($maturityDate)
                                ? loanWorkflowShowEscape($formatDate($maturityDate))
                                : 'Not yet set' ?>
                        </strong>
                    </div>
                </div>

                <div class="loan-detail-grid" style="margin-top:20px;">
                    <div>
                        <label>Projected Future Interest</label>
                        <strong><?= loanWorkflowShowEscape($money($projectedFutureInterest)) ?></strong>
                    </div>

                    <div>
                        <label>Estimated Total Repayment</label>
                        <strong style="color:#0054A6;font-size:20px;">
                            <?= loanWorkflowShowEscape($money($estimatedTotalRepayment)) ?>
                        </strong>
                    </div>
                </div>

                <h4 style="margin-top:25px;">Illustrative Monthly Interest Projection</h4>

                <?php if ($remainingMonths > 0): ?>

                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Period</th>
                                    <th>Projected Principal</th>
                                    <th>Estimated Interest</th>
                                    <th>Projected Balance</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php
                                $projectedDate = new DateTimeImmutable(
                                    !empty($application['next_interest_date'])
                                        && $application['next_interest_date'] > date('Y-m-d')
                                        ? $application['next_interest_date']
                                        : date('Y-m-d')
                                );

                                for ($month = 1; $month <= $remainingMonths; $month++):
                                    $projectedDate = $projectedDate->modify('+1 month');

                                    $projectedBalance = round(
                                        $outstandingPrincipal
                                        + ($monthlyInterestEstimate * $month)
                                        + $accruedInterest,
                                        2
                                    );
                                ?>
                                    <tr>
                                        <td>Month <?= $month ?></td>
                                        <td><?= loanWorkflowShowEscape($money($outstandingPrincipal)) ?></td>
                                        <td><?= loanWorkflowShowEscape($money($monthlyInterestEstimate)) ?></td>
                                        <td><?= loanWorkflowShowEscape($money($projectedBalance)) ?></td>
                                    </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>

                <?php else: ?>

                    <p>
                        The loan has reached its maturity date or has no remaining
                        projection period. The outstanding principal and accrued
                        interest above should be reviewed for settlement.
                    </p>

                <?php endif; ?>

                <div class="alert alert-warning" style="margin-top:20px;">
                    <strong>Projection Notice:</strong>
                    The figures above are estimates based on the current outstanding
                    principal and assume no further principal repayments before maturity.
                    Actual interest is calculated monthly on the outstanding principal
                    and will decrease as repayments are made. Projected future interest
                    is not yet accrued and is not currently due.
                </div>

            <?php endif; ?>

        <?php else: ?>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Installment</th>
                            <th>Due Date</th>
                            <th>Opening Principal</th>
                            <th>Principal Due</th>
                            <th>Interest Due</th>
                            <th>Total Due</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($application['schedules'] as $schedule): ?>
                            <tr>
                                <td><?= (int) $schedule['installment_number'] ?></td>

                                <td>
                                    <?= loanWorkflowShowEscape($formatDate($schedule['due_date'])) ?>
                                </td>

                                <td><?= loanWorkflowShowEscape($money($schedule['opening_principal'])) ?></td>

                                <td><?= loanWorkflowShowEscape($money($schedule['principal_due'])) ?></td>

                                <td><?= loanWorkflowShowEscape($money($schedule['interest_due'])) ?></td>

                                <td><?= loanWorkflowShowEscape($money($schedule['total_due'])) ?></td>

                                <td>
                                    <?= loanWorkflowShowEscape($schedule['installment_status']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($application['schedules'])): ?>
                            <tr>
                                <td colspan="7">
                                    No schedule has been generated yet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
    </div>

<?php endif; ?>

<div class="loan-workflow-panel">
    <h3>Decision History</h3>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Decision</th>
                    <th>Approved Amount</th>
                    <th>Term</th>
                    <th>Monthly Rate</th>
                    <th>Notes</th>
                    <th>Decided By</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($application['approvals'] as $decision): ?>
                    <tr>
                        <td><?= loanWorkflowShowEscape($decision['decision']) ?></td>
                        <td>
                            <?= $decision['approved_amount'] !== null
                                ? loanWorkflowShowEscape($money($decision['approved_amount']))
                                : '—' ?>
                        </td>
                        <td><?= $decision['approved_term_months'] ?? '—' ?></td>
                        <td><?= $decision['interest_rate_monthly'] ?? '—' ?></td>
                        <td><?= loanWorkflowShowEscape($decision['decision_notes']) ?></td>
                        <td><?= loanWorkflowShowEscape($decision['decided_by_name']) ?></td>
                        <td><?= loanWorkflowShowEscape($formatDate($decision['decided_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($application['approvals'])): ?>
                    <tr><td colspan="7">No decisions recorded.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
