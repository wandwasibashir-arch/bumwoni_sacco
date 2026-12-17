
<?php

use App\Helpers\Session;
use App\Services\PermissionService;

$success = Session::getFlash('success');
$error = Session::getFlash('error');

$currentUser = Session::get('user', []);
$userId = (int) (
    Session::get('user_id') ??
    (is_array($currentUser) ? ($currentUser['user_id'] ?? 0) : 0)
);

$permissionService = new PermissionService();

$canApplyForLoan = $userId > 0
    && $permissionService->userHasPermission($userId, 'loans.apply');

function borrowerShowEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$borrowerName = trim(
    ($borrower['first_name'] ?? '') . ' ' .
    ($borrower['middle_name'] ?? '') . ' ' .
    ($borrower['last_name'] ?? '')
);

$borrowerType = (string) ($borrower['borrower_type'] ?? '');
$borrowerStatus = (string) ($borrower['status'] ?? '');

$typeLabel = ucwords(strtolower(str_replace('_', ' ', $borrowerType)));
$statusLabel = ucwords(strtolower(str_replace('_', ' ', $borrowerStatus)));

$statusClass = strtolower(
    preg_replace('/[^a-zA-Z0-9]+/', '-', $borrowerStatus)
);

$initial = strtoupper(substr($borrowerName ?: 'B', 0, 1));
?>

<div class="borrower-profile-page">

    <div class="borrower-profile-header">
        <div class="borrower-profile-heading">
            <div class="borrower-profile-avatar">
                <?= borrowerShowEscape($initial) ?>
            </div>

            <div>
                <h1>Borrower Profile</h1>
                <p>View borrower registration and contact information.</p>
            </div>
        </div>

        <div class="borrower-profile-actions">

            <?php if ($canApplyForLoan): ?>
                <a href="/loans/applications/create" class="borrower-profile-primary">
                    + New Loan Application
                </a>
            <?php endif; ?>

            <a href="/borrowers" class="borrower-profile-back">
                &larr; Back to Borrowers
            </a>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="borrower-profile-alert success">
            <?= borrowerShowEscape($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="borrower-profile-alert error">
            <?= borrowerShowEscape($error) ?>
        </div>
    <?php endif; ?>

    <!-- Profile overview -->
    <div class="borrower-profile-overview">

        <div class="borrower-profile-identity">
            <div class="borrower-profile-large-avatar">
                <?= borrowerShowEscape($initial) ?>
            </div>

            <div>
                <h2><?= borrowerShowEscape($borrowerName) ?></h2>

                <p>
                    <?= borrowerShowEscape(
                        $borrower['membership_number'] ?? 'Non-member applicant'
                    ) ?>
                </p>

                <div class="borrower-profile-tags">
                    <span class="borrower-profile-type <?= $borrowerType === 'MEMBER' ? 'member' : 'non-member' ?>">
                        <?= borrowerShowEscape($typeLabel) ?>
                    </span>

                    <span class="borrower-profile-status status-<?= borrowerShowEscape($statusClass) ?>">
                        <?= borrowerShowEscape($statusLabel) ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="borrower-profile-reference">
            <span>Borrower ID</span>
            <strong>#<?= (int) $borrower['borrower_id'] ?></strong>
        </div>

    </div>

    <!-- Personal details -->
    <div class="borrower-profile-card">

        <div class="borrower-profile-section-heading">
            <div>
                <h3>Personal Information</h3>
                <p>Borrower's personal identification details.</p>
            </div>
            <span>01</span>
        </div>

        <div class="borrower-profile-grid">

            <div class="borrower-profile-field">
                <span>Full Name</span>
                <strong><?= borrowerShowEscape($borrowerName) ?></strong>
            </div>

            <div class="borrower-profile-field">
                <span>Borrower Type</span>
                <strong><?= borrowerShowEscape($typeLabel) ?></strong>
            </div>

            <div class="borrower-profile-field">
                <span>Gender</span>
                <strong><?= borrowerShowEscape(
                    ucwords(strtolower(str_replace('_', ' ', $borrower['gender'] ?? '')))
                    ?: '—'
                ) ?></strong>
            </div>

            <div class="borrower-profile-field">
                <span>National Identification Number</span>
                <strong><?= borrowerShowEscape($borrower['nin'] ?: '—') ?></strong>
            </div>

            <div class="borrower-profile-field">
                <span>Membership Number</span>
                <strong><?= borrowerShowEscape($borrower['membership_number'] ?? 'Not a SACCO member') ?></strong>
            </div>

            <div class="borrower-profile-field">
                <span>Registration Date</span>
                <strong><?= borrowerShowEscape($borrower['created_at'] ?? '—') ?></strong>
            </div>

        </div>
    </div>

    <!-- Contact information -->
    <div class="borrower-profile-card">

        <div class="borrower-profile-section-heading">
            <div>
                <h3>Contact Information</h3>
                <p>Phone numbers and communication details.</p>
            </div>
            <span>02</span>
        </div>

        <div class="borrower-profile-grid">

            <div class="borrower-profile-field">
                <span>Primary Phone Number</span>
                <strong><?= borrowerShowEscape($borrower['phone'] ?: '—') ?></strong>
            </div>

            <div class="borrower-profile-field">
                <span>Alternative Phone Number</span>
                <strong><?= borrowerShowEscape($borrower['alternative_phone'] ?: '—') ?></strong>
            </div>

            <div class="borrower-profile-field">
                <span>Email Address</span>
                <strong><?= borrowerShowEscape($borrower['email'] ?: '—') ?></strong>
            </div>

            <div class="borrower-profile-field">
                <span>Physical Address</span>
                <strong><?= borrowerShowEscape($borrower['physical_address'] ?: '—') ?></strong>
            </div>

        </div>
    </div>

    <!-- Employment information -->
    <div class="borrower-profile-card">

        <div class="borrower-profile-section-heading">
            <div>
                <h3>Occupation and Business Information</h3>
                <p>Borrower's occupation and business sector details.</p>
            </div>
            <span>03</span>
        </div>

        <div class="borrower-profile-grid">

            <div class="borrower-profile-field">
                <span>Occupation</span>
                <strong><?= borrowerShowEscape($borrower['occupation'] ?: '—') ?></strong>
            </div>

            <div class="borrower-profile-field">
                <span>Business Sector</span>
                <strong><?= borrowerShowEscape($borrower['business_sector'] ?: '—') ?></strong>
            </div>

        </div>
    </div>

    <div class="borrower-profile-bottom-actions">
        <a href="/borrowers" class="borrower-profile-back">
            &larr; Back to Borrowers Register
        </a>

        <?php if ($canApplyForLoan): ?>
            <a href="/loans/applications/create" class="borrower-profile-primary">
                + Create Loan Application
            </a>
        <?php endif; ?>
    </div>

</div>
