
<div class="page-header">
    <div>
        <h2>Reset Password</h2>
        <p>
            Set a temporary password for
            <strong><?= htmlspecialchars($user['full_name']) ?></strong>.
            The user must change it at their next login.
        </p>
    </div>

    <a href="/users/<?= (int) $user['user_id'] ?>" class="btn btn-light">
        Back to User
    </a>
</div>

<?php if ($message = \App\Helpers\Session::getFlash('error')): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars((string) $message) ?>
    </div>
<?php endif; ?>

<form
    method="POST"
    action="/users/<?= (int) $user['user_id'] ?>/reset-password"
    class="form-card"
>
    <?= \App\Helpers\Csrf::field() ?>

    <div class="form-group">
        <label for="password">New Temporary Password</label>
        <input
            type="password"
            id="password"
            name="password"
            minlength="10"
            autocomplete="new-password"
            required
        >
    </div>

    <div class="form-group">
        <label for="password_confirmation">Confirm Password</label>
        <input
            type="password"
            id="password_confirmation"
            name="password_confirmation"
            minlength="10"
            autocomplete="new-password"
            required
        >
    </div>

    <div class="form-actions">
        <a href="/users/<?= (int) $user['user_id'] ?>" class="btn btn-light">
            Cancel
        </a>

        <button type="submit" class="btn btn-primary">
            Reset Password
        </button>
    </div>
</form>
