<?php

declare(strict_types=1);

$members = $members ?? [];

$e = static fn($value): string =>
    htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>

<div class="members-header">
    <div>
        <h1>Exited Members</h1>
        <p>Members who have completed the SACCO exit process.</p>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="/members" class="btn-light">
            ← Back to Members
        </a>

        <a href="/members/pending-exits" class="btn-light">
            Pending Exit Requests
        </a>
    </div>
</div>

<div class="member-panel">
    <div class="detail-section">
        <h3>Exited Members (<?= count($members) ?>)</h3>

        <?php if (empty($members)): ?>

            <p class="form-help">
                No members have completed the exit process.
            </p>

        <?php else: ?>

            <div style="overflow-x:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Membership No.</th>
                            <th>Member Name</th>
                            <th>Phone</th>
                            <th>Exit Date</th>
                            <th>Exit Reason</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($members as $member): ?>
                            <tr>
                                <td>
                                    <strong>
                                        <?= $e($member['membership_number']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= $e(
                                        trim(
                                            ($member['first_name'] ?? '') . ' ' .
                                            ($member['middle_name'] ?? '') . ' ' .
                                            ($member['last_name'] ?? '')
                                        )
                                    ) ?>
                                </td>

                                <td><?= $e($member['phone']) ?></td>

                                <td>
                                    <?= $e($member['exit_date'] ?? '-') ?>
                                </td>

                                <td style="min-width:180px;max-width:280px;white-space:normal;">
                                    <?= nl2br($e($member['exit_reason'] ?? '-')) ?>
                                </td>

                                <td>
                                    <a
                                        href="/members/<?= (int) $member['member_id'] ?>"
                                        class="btn-light"
                                    >
                                        View Member
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
    </div>
</div>
