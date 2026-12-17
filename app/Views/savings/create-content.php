
<?php
use App\Helpers\Settings;

$success = \App\Helpers\Session::getFlash('success');
$error = \App\Helpers\Session::getFlash('error');

function savingsCreateEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<div class="members-header">
    <div>
        <h1>Open Savings Account</h1>
        <p>Create a savings account for an active SACCO member.</p>
    </div>
    <a href="/savings" class="btn-light">← Back to Savings</a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= savingsCreateEscape($success) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= savingsCreateEscape($error) ?></div>
<?php endif; ?>

<div class="member-panel">
    <form method="POST" action="/savings/store">
        <?= \App\Helpers\Csrf::field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label for="member_id">Select Active Member *</label>
                <select name="member_id" id="member_id" required>
                    <option value="">Choose a member</option>
                    <?php foreach ($members as $member): ?>
                        <option value="<?= (int) $member['member_id'] ?>">
                            <?= savingsCreateEscape(
                                $member['membership_number'] . ' - ' .
                                $member['first_name'] . ' ' .
                                ($member['middle_name'] ?? '') . ' ' .
                                $member['last_name'] . ' (' .
                                $member['phone'] . ')'
                            ) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <?php if (empty($members)): ?>
                    <small>All active members already have savings accounts, or there are no active members.</small>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="opened_date">Account Opening Date *</label>
                <input
                    type="date"
                    name="opened_date"
                    id="opened_date"
                    value="<?= date('Y-m-d') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Minimum Balance</label>
                <input
                    type="text"
                    value="<?= savingsCreateEscape(Settings::money(20000)) ?>"
                    readonly
                >
                <small>The system applies the configured minimum balance.</small>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-primary" <?= empty($members) ? 'disabled' : '' ?>>
                Open Account
            </button>
            <a href="/savings" class="btn-light">Cancel</a>
        </div>
    </form>
</div>
