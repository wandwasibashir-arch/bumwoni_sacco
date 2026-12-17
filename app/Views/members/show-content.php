<?php

declare(strict_types=1);

use App\Helpers\Session;
use App\Helpers\Csrf;
use App\Services\PermissionService;

function memberDetailEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$currentUser = Session::get('user', []);

$userId = (int) (
    Session::get('user_id')
    ?? (is_array($currentUser) ? ($currentUser['user_id'] ?? 0) : 0)
);

$permissionService = new PermissionService();

$canEditMember = $userId > 0
    && $permissionService->userHasPermission($userId, 'members.edit');

$canRequestExit = $userId > 0
    && $permissionService->userHasPermission($userId, 'members.exit.request');

$fullName = trim(
    $member['first_name'] . ' ' .
    ($member['middle_name'] ?? '') . ' ' .
    $member['last_name']
);

$exitHistory = $exitHistory ?? [];

$hasPendingExit = false;

foreach ($exitHistory as $exitRecord) {
    if (($exitRecord['request_status'] ?? '') === 'PENDING') {
        $hasPendingExit = true;
        break;
    }
}
?>

<div class="members-header">
    <div>
        <h1>Member Details</h1>
        <p>Membership number: <?= memberDetailEscape($member['membership_number']) ?></p>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <?php if ($canEditMember): ?>
            <a href="/members/<?= (int) $member['member_id'] ?>/edit"
               class="btn-primary">
                Edit Member
            </a>
        <?php endif; ?>

        <a href="/members" class="btn-light">
            ← Back to Members
        </a>
    </div>
</div>

<div class="member-panel">
    <div class="member-profile">
        <div class="profile-avatar">
            <?= strtoupper(substr($member['first_name'], 0, 1)) ?>
        </div>

        <div>
            <h2><?= memberDetailEscape($fullName) ?></h2>
            <p><?= memberDetailEscape($member['membership_number']) ?></p>
            <span class="member-status <?= strtolower($member['status']) ?>">
                <?= memberDetailEscape($member['status']) ?>
            </span>
        </div>
    </div>

    <?php if ($canRequestExit && $member['status'] === 'ACTIVE'): ?>
        <div class="detail-section">
            <h3>Member Exit</h3>

            <?php if ($hasPendingExit): ?>
                <p class="form-help">
                    This member already has a pending exit request awaiting management review.
                </p>
            <?php else: ?>
                <p class="form-help">
                    Submit an exit request for management review. The member's savings
                    account will only be closed after all outstanding obligations
                    and balances have been cleared.
                </p>

                <form method="POST"
                      action="/members/<?= (int) $member['member_id'] ?>/request-exit"
                      onsubmit="return confirm('Are you sure you want to submit this member exit request?');">

                    <?= Csrf::field() ?>

                    <div class="form-group">
                        <label for="exit_reason">Reason for leaving</label>
                        <textarea
                            name="exit_reason"
                            id="exit_reason"
                            rows="3"
                            maxlength="500"
                            required
                            placeholder="Enter the reason for the member's exit..."
                        ></textarea>
                    </div>

                    <button type="submit" class="btn-primary">
                        Request Member Exit
                    </button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="detail-section">
        <h3>Personal Information</h3>

        <div class="detail-grid">
            <div><label>First Name</label><strong><?= memberDetailEscape($member['first_name']) ?></strong></div>
            <div><label>Middle Name</label><strong><?= memberDetailEscape($member['middle_name'] ?? '-') ?></strong></div>
            <div><label>Last Name</label><strong><?= memberDetailEscape($member['last_name']) ?></strong></div>
            <div><label>National ID</label><strong><?= memberDetailEscape($member['nin'] ?? '-') ?></strong></div>
            <div><label>Gender</label><strong><?= memberDetailEscape($member['gender']) ?></strong></div>
            <div><label>Date of Birth</label><strong><?= memberDetailEscape($member['date_of_birth'] ?? '-') ?></strong></div>
        </div>
    </div>

    <div class="detail-section">
        <h3>Contact Information</h3>

        <div class="detail-grid">
            <div><label>Phone</label><strong><?= memberDetailEscape($member['phone']) ?></strong></div>
            <div><label>Alternative Phone</label><strong><?= memberDetailEscape($member['alternative_phone'] ?? '-') ?></strong></div>
            <div><label>Email</label><strong><?= memberDetailEscape($member['email'] ?? '-') ?></strong></div>
            <div><label>Business Sector</label><strong><?= memberDetailEscape($member['business_sector'] ?? '-') ?></strong></div>
            <div><label>Occupation</label><strong><?= memberDetailEscape($member['occupation'] ?? '-') ?></strong></div>
            <div><label>Physical Address</label><strong><?= memberDetailEscape($member['physical_address'] ?? '-') ?></strong></div>
            <div><label>Village</label><strong><?= memberDetailEscape($member['village'] ?? '-') ?></strong></div>
            <div><label>Parish</label><strong><?= memberDetailEscape($member['parish'] ?? '-') ?></strong></div>
            <div><label>Sub-county</label><strong><?= memberDetailEscape($member['sub_county'] ?? '-') ?></strong></div>
            <div><label>District</label><strong><?= memberDetailEscape($member['district'] ?? '-') ?></strong></div>
            <div><label>Registration Date</label><strong><?= memberDetailEscape($member['registration_date']) ?></strong></div>
        </div>
    </div>

    <div class="detail-section">
        <h3>Next of Kin</h3>

        <?php if (!empty($member['next_of_kin'])): ?>
            <?php foreach ($member['next_of_kin'] as $kin): ?>
                <div class="kin-card">
                    <strong><?= memberDetailEscape($kin['full_name']) ?></strong>
                    <p>Relationship: <?= memberDetailEscape($kin['relationship']) ?></p>
                    <p>Phone: <?= memberDetailEscape($kin['phone']) ?></p>
                    <p>Alternative phone: <?= memberDetailEscape($kin['alternative_phone'] ?? '-') ?></p>
                    <p>Address: <?= memberDetailEscape($kin['address'] ?? '-') ?></p>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="form-help">No next-of-kin information recorded.</p>
        <?php endif; ?>
    </div>

    <?php if (!empty($exitHistory)): ?>
        <div class="detail-section">
            <h3>Member Exit History</h3>

            <?php foreach ($exitHistory as $exitRecord): ?>
                <div class="kin-card">
                    <strong>
                        <?= memberDetailEscape($exitRecord['request_status']) ?>
                    </strong>

                    <p>
                        Reason:
                        <?= memberDetailEscape($exitRecord['exit_reason']) ?>
                    </p>

                    <p>
                        Requested:
                        <?= memberDetailEscape($exitRecord['requested_at']) ?>
                    </p>

                    <?php if (!empty($exitRecord['review_notes'])): ?>
                        <p>
                            Review notes:
                            <?= memberDetailEscape($exitRecord['review_notes']) ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
