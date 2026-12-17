
<?php

$success = \App\Helpers\Session::getFlash('success');
$error = \App\Helpers\Session::getFlash('error');

function borrowerIndexEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

?>

<div class="borrowers-page">

    <div class="borrowers-header">
        <div class="borrowers-heading">
            <div class="borrowers-heading-icon">
                <span>👥</span>
            </div>
            <div>
                <h1>Borrowers Register</h1>
                <p>Manage members and non-members eligible to apply for loans.</p>
            </div>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="borrower-alert success">
            <?= borrowerIndexEscape($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="borrower-alert error">
            <?= borrowerIndexEscape($error) ?>
        </div>
    <?php endif; ?>

    <!-- Register information -->
    <div class="borrowers-intro-card">
        <div>
            <h2>Borrower Management</h2>
            <p>
                View registered borrowers, check their eligibility records
                and access individual borrower profiles.
            </p>
        </div>
        <div class="borrowers-intro-icon">B</div>
    </div>

    <!-- Search and filters -->
    <div class="borrowers-content-card">

        <div class="borrowers-card-heading">
            <div>
                <h3>Registered Borrowers</h3>
                <p>Search and filter the borrower register.</p>
            </div>
            <span class="borrowers-record-label">Borrower Records</span>
        </div>

        <form method="GET" action="/borrowers" class="borrowers-filter-form">

            <div class="borrower-search-field">
                <label for="borrowerSearch">Search borrowers</label>
                <input
                    type="search"
                    id="borrowerSearch"
                    name="search"
                    placeholder="Name, phone, NIN or membership number"
                    value="<?= borrowerIndexEscape($search ?? '') ?>"
                >
            </div>

            <div class="borrower-filter-field">
                <label for="borrowerType">Borrower Type</label>
                <select name="type" id="borrowerType">
                    <option value="">All borrower types</option>
                    <option value="MEMBER" <?= ($type ?? '') === 'MEMBER' ? 'selected' : '' ?>>Members</option>
                    <option value="NON_MEMBER" <?= ($type ?? '') === 'NON_MEMBER' ? 'selected' : '' ?>>Non-members</option>
                </select>
            </div>

            <div class="borrower-filter-field">
                <label for="borrowerStatus">Account Status</label>
                <select name="status" id="borrowerStatus">
                    <option value="">All statuses</option>
                    <option value="ACTIVE" <?= ($status ?? '') === 'ACTIVE' ? 'selected' : '' ?>>Active</option>
                    <option value="BLOCKED" <?= ($status ?? '') === 'BLOCKED' ? 'selected' : '' ?>>Blocked</option>
                    <option value="INACTIVE" <?= ($status ?? '') === 'INACTIVE' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>

            <div class="borrower-filter-actions">
                <button type="submit" class="borrower-filter-button">
                    <span>⌕</span> Filter
                </button>
                <a href="/borrowers" class="borrower-reset-button">Reset</a>
            </div>

        </form>

        <!-- Borrowers table -->
        <div class="borrowers-table-container">
            <table class="borrowers-table">
                <thead>
                    <tr>
                        <th>Borrower</th>
                        <th>Borrower Type</th>
                        <th>Membership No.</th>
                        <th>Phone</th>
                        <th>NIN</th>
                        <th>Occupation</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($borrowers)): ?>

                    <tr>
                        <td colspan="8">
                            <div class="borrowers-empty-state">
                                <div class="borrowers-empty-icon">👥</div>
                                <h3>No borrowers found</h3>
                                <p>
                                    No borrower records match your search.
                                    Adjust your filters and try again.
                                </p>
                            </div>
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($borrowers as $borrower): ?>

                        <?php
                        $borrowerType = (string) ($borrower['borrower_type'] ?? '');
                        $borrowerStatus = (string) ($borrower['status'] ?? '');

                        $typeClass = $borrowerType === 'MEMBER'
                            ? 'member'
                            : 'non-member';

                        $statusClass = strtolower(
                            preg_replace('/[^a-zA-Z0-9]+/', '-', $borrowerStatus)
                        );
                        ?>

                        <tr>
                            <td>
                                <div class="borrower-name-cell">
                                    <div class="borrower-avatar">
                                        <?= borrowerIndexEscape(
                                            strtoupper(substr(trim($borrower['borrower_name'] ?? 'B'), 0, 1))
                                        ) ?>
                                    </div>
                                    <strong>
                                        <?= borrowerIndexEscape($borrower['borrower_name']) ?>
                                    </strong>
                                </div>
                            </td>

                            <td>
                                <span class="borrower-type-badge <?= $typeClass ?>">
                                    <?= borrowerIndexEscape(
                                        ucwords(strtolower(str_replace('_', ' ', $borrowerType)))
                                    ) ?>
                                </span>
                            </td>

                            <td>
                                <?= borrowerIndexEscape($borrower['membership_number'] ?? '—') ?>
                            </td>

                            <td>
                                <?= borrowerIndexEscape($borrower['phone'] ?? '—') ?>
                            </td>

                            <td>
                                <?= borrowerIndexEscape($borrower['nin'] ?: '—') ?>
                            </td>

                            <td>
                                <?= borrowerIndexEscape($borrower['occupation'] ?: '—') ?>
                            </td>

                            <td>
                                <span class="borrower-status-badge status-<?= borrowerIndexEscape($statusClass) ?>">
                                    <?= borrowerIndexEscape(
                                        ucwords(strtolower(str_replace('_', ' ', $borrowerStatus)))
                                    ) ?>
                                </span>
                            </td>

                            <td>
                                <a
                                    class="borrower-view-button"
                                    href="/borrowers/<?= (int) $borrower['borrower_id'] ?>"
                                >
                                    View Details
                                    <span>→</span>
                                </a>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>
            </table>
        </div>

        <?php if (!empty($borrowers)): ?>
            <div class="borrowers-table-footer">
                <span>
                    Showing <?= count($borrowers) ?> borrower record(s)
                </span>
            </div>
        <?php endif; ?>

    </div>

</div>
