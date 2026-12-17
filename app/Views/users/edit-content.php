
<div class="page-header">
    <div>
        <h2>Edit System User</h2>
        <p>Update the user's account details and assigned roles.</p>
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

<?php require BASE_PATH . '/app/Views/users/partials/form.php'; ?>
