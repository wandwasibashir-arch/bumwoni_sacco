<?php

$e = static fn ($v): string => htmlspecialchars(
    (string) ($v ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$success = \App\Helpers\Session::getFlash('success');
$error = \App\Helpers\Session::getFlash('error');
?>

<div class="page-header">
    <div>
        <h1>Open Cash Session</h1>
        <p>Record the physical opening cash available in your till.</p>
    </div>

    <a href="/cash-management" class="btn btn-light">
        Back to Cash Management
    </a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= $e($success) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= $e($error) ?></div>
<?php endif; ?>

<?php if (!empty($existingSession)): ?>

    <div class="cash-active-notice">
        <div>
            <strong>You already have an open cash session.</strong>
            <p>
                <?= $e($existingSession['account_name']) ?>
                · Session #<?= (int) $existingSession['cash_session_id'] ?>
            </p>
        </div>

        <a
            href="/cash-management/sessions/<?= (int) $existingSession['cash_session_id'] ?>"
            class="btn btn-primary"
        >
            View Session
        </a>
    </div>

<?php else: ?>

    <div class="cash-form-card">
        <div class="cash-form-heading">
            <h2>Opening Cash Details</h2>
            <p>
                Count the actual cash in the till before beginning transactions.
            </p>
        </div>

        <?php if (empty($accounts)): ?>

            <div class="alert alert-warning">
                No active cash accounts are available. Ask the system administrator
                to configure a cash account and link it to the appropriate ledger account.
            </div>

        <?php else: ?>

            <form method="POST" action="/cash-management/open">

                <?= \App\Helpers\Csrf::field() ?>

                <div class="form-group">
                    <label for="cash_account_id">
                        Cash Account <span class="required">*</span>
                    </label>

                    <select
                        name="cash_account_id"
                        id="cash_account_id"
                        required
                    >
                        <option value="">Select cash account</option>

                        <?php foreach ($accounts as $account): ?>
                            <option value="<?= (int) $account['cash_account_id'] ?>">
                                <?= $e($account['account_name']) ?>
                                <?php if (!empty($account['account_reference'])): ?>
                                    — <?= $e($account['account_reference']) ?>
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="opening_balance">
                        Opening Cash Balance (UGX)
                        <span class="required">*</span>
                    </label>

                    <input
                        type="number"
                        name="opening_balance"
                        id="opening_balance"
                        min="0"
                        step="0.01"
                        value="0.00"
                        required
                    >

                    <small>
                        Enter the amount physically counted in the till.
                        Do not enter an estimated or unverified amount.
                    </small>
                </div>

                <div class="cash-opening-warning">
                    <strong>Important:</strong>
                    Once opened, this session will be used to track cash
                    received and cash paid out until you close it.
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        Open Cash Session
                    </button>

                    <a href="/cash-management" class="btn btn-light">
                        Cancel
                    </a>
                </div>

            </form>

        <?php endif; ?>
    </div>

<?php endif; ?>
