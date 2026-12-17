<?php

declare(strict_types=1);

use App\Helpers\Csrf;

$requests = $requests ?? [];

$e = static fn($value): string =>
    htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>

<div class="members-header">
    <div>
        <h1>Pending Member Exit Requests</h1>
        <p>Review member exit requests and confirm that all financial obligations have been settled.</p>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="/members" class="btn-light">
            ← Back to Members
        </a>

        <a href="/members/exited" class="btn-light">
            Exited Members
        </a>
    </div>
</div>

<div class="member-panel">

    <?php if (empty($requests)): ?>

        <div class="detail-section">
            <h3>No Pending Exit Requests</h3>
            <p class="form-help">
                There are currently no member exit requests awaiting review.
            </p>
        </div>

    <?php else: ?>

        <div class="detail-section">
            <h3>Exit Requests (<?= count($requests) ?>)</h3>

            <div style="overflow-x:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Membership No.</th>
                            <th>Member Name</th>
                            <th>Phone</th>
                            <th>Exit Reason</th>
                            <th>Requested By</th>
                            <th>Request Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($requests as $request): ?>
                            <tr>
                                <td>
                                    <strong>
                                        <?= $e($request['membership_number']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= $e(
                                        trim(
                                            ($request['first_name'] ?? '') . ' ' .
                                            ($request['middle_name'] ?? '') . ' ' .
                                            ($request['last_name'] ?? '')
                                        )
                                    ) ?>
                                </td>

                                <td><?= $e($request['phone']) ?></td>

                                <td style="min-width:180px;max-width:280px;white-space:normal;">
                                    <?= nl2br($e($request['exit_reason'])) ?>
                                </td>

                                <td>
                                    <?= $e($request['requested_by_name'] ?? $request['requested_by']) ?>
                                </td>

                                <td>
                                    <?= $e($request['requested_at']) ?>
                                </td>

                                <td style="min-width:230px;">
                                    <div style="display:flex;gap:8px;flex-wrap:wrap;">

                                        <a
                                            href="/members/<?= (int) $request['member_id'] ?>"
                                            class="btn-light"
                                        >
                                            View Member
                                        </a>

                                        <form
                                            method="POST"
                                            action="/members/exit-requests/<?= (int) $request['exit_request_id'] ?>/complete"
                                            onsubmit="return confirm('Complete this member exit? This will close eligible savings accounts and mark the member as EXITED. Ensure all clearance requirements have been satisfied.');"
                                        >
                                            <?= Csrf::field() ?>

                                            <button
                                                type="submit"
                                                class="btn-primary"
                                            >
                                                Complete Exit
                                            </button>
                                        </form>

                                        <button
                                            type="button"
                                            class="btn-light"
                                            onclick="document.getElementById('reject-exit-<?= (int) $request['exit_request_id'] ?>').style.display='block';"
                                        >
                                            Reject
                                        </button>
                                    </div>

                                    <form
                                        id="reject-exit-<?= (int) $request['exit_request_id'] ?>"
                                        method="POST"
                                        action="/members/exit-requests/<?= (int) $request['exit_request_id'] ?>/reject"
                                        style="display:none;margin-top:12px;"
                                        onsubmit="return confirm('Are you sure you want to reject this exit request?');"
                                    >
                                        <?= Csrf::field() ?>

                                        <div class="form-group">
                                            <label for="review-notes-<?= (int) $request['exit_request_id'] ?>">
                                                Reason for rejection
                                            </label>

                                            <textarea
                                                name="review_notes"
                                                id="review-notes-<?= (int) $request['exit_request_id'] ?>"
                                                rows="2"
                                                maxlength="500"
                                                required
                                                placeholder="Enter the reason for rejection..."
                                            ></textarea>
                                        </div>

                                        <button type="submit" class="btn-primary">
                                            Confirm Rejection
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php endif; ?>

</div>
