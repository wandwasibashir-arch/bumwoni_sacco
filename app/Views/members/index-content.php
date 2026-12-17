
<?php

use App\Helpers\Session;
use App\Helpers\Csrf;
use App\Services\PermissionService;

$success = Session::getFlash('success');
$error = Session::getFlash('error');

$currentUser = Session::get('user', []);

$userId = (int) (Session::get('user_id') ?? 0);

if ($userId < 1 && is_array($currentUser)) {
    $userId = (int) ($currentUser['user_id'] ?? 0);
}

if ($userId < 1) {
    $userId = (int) ($_SESSION['user_id'] ?? 0);
}

$permissionService = new PermissionService();

$canApproveMembers = $userId > 0
    && $permissionService->userHasPermission($userId, 'members.approve');

$canRegisterMembers = $userId > 0
    && $permissionService->userHasPermission($userId, 'members.create');

function memberEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<div class="members-header">
    <div>
        <h1>Members Register</h1>
        <p>Manage registered Bumwoni SACCO members.</p>
    </div>

    <?php if ($canRegisterMembers): ?>
        <a href="/members/create" class="btn-primary">
            + Register Member
        </a>
    <?php endif; ?>
</div>

<?php if ($success): ?>
    <div class="member-alert success">
        <?= memberEscape($success) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="member-alert danger">
        <?= memberEscape($error) ?>
    </div>
<?php endif; ?>

<div class="member-panel">

    <form method="GET" action="/members" class="member-filters">

        <input
            type="search"
            name="search"
            placeholder="Search name, phone, NIN or membership number..."
            value="<?= memberEscape($search) ?>"
        >

        <select name="status">
            <option value="">All statuses</option>

            <?php foreach (
                ['PENDING', 'ACTIVE', 'DORMANT', 'SUSPENDED', 'EXITED', 'DECEASED']
                as $item
            ): ?>
                <option
                    value="<?= memberEscape($item) ?>"
                    <?= $status === $item ? 'selected' : '' ?>
                >
                    <?= memberEscape($item) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn-primary">
            Search
        </button>

        <a href="/members" class="btn-light">
            Reset
        </a>

    </form>

    <div class="table-responsive">

        <table class="members-table">

            <thead>
                <tr>
                    <th>Membership No.</th>
                    <th>Member Name</th>
                    <th>Phone</th>
                    <th>Gender</th>
                    <th>Registration Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($members)): ?>

                    <tr>
                        <td colspan="7" class="empty-state">
                            No members found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($members as $member): ?>

                        <tr>

                            <td>
                                <strong>
                                    <?= memberEscape($member['membership_number']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= memberEscape(trim(
                                    $member['first_name'] . ' ' .
                                    ($member['middle_name'] ?? '') . ' ' .
                                    $member['last_name']
                                )) ?>
                            </td>

                            <td>
                                <?= memberEscape($member['phone']) ?>
                            </td>

                            <td>
                                <?= memberEscape($member['gender']) ?>
                            </td>

                            <td>
                                <?= memberEscape($member['registration_date']) ?>
                            </td>

                            <td>
                                <span class="member-status <?= strtolower(memberEscape($member['status'])) ?>">
                                    <?= memberEscape($member['status']) ?>
                                </span>
                            </td>

                            <td>
                                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">

                                    <a
                                        class="table-action"
                                        href="/members/<?= (int) $member['member_id'] ?>"
                                    >
                                        View
                                    </a>

                                    <?php if (
                                        $canApproveMembers &&
                                        strtoupper((string) $member['status']) === 'PENDING'
                                    ): ?>

                                        <form
                                            method="POST"
                                            action="/members/<?= (int) $member['member_id'] ?>/approve"
                                            onsubmit="return confirm('Are you sure you want to approve this member?');"
                                        >
                                            <?= Csrf::field() ?>

                                            <button
                                                type="submit"
                                                class="btn-primary"
                                                style="padding:7px 12px;font-size:12px;"
                                            >
                                                Approve
                                            </button>
                                        </form>

                                    <?php endif; ?>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <div class="table-summary">
        Showing <?= count($members) ?> member(s)
    </div>

</div>
