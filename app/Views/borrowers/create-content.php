
<?php

$error = \App\Helpers\Session::getFlash('error');

function borrowerCreateEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<div class="borrower-create-page">

    <div class="borrower-create-header">
        <div class="borrower-create-title">
            <div class="borrower-create-icon">+</div>
            <div>
                <h1>Register Borrower</h1>
                <p>Register an existing SACCO member or a non-member applicant.</p>
            </div>
        </div>

        <a href="/borrowers" class="borrower-create-back">
            <span>&larr;</span>
            Back to Borrowers
        </a>
    </div>

    <?php if ($error): ?>
        <div class="borrower-create-alert">
            <?= borrowerCreateEscape($error) ?>
        </div>
    <?php endif; ?>

    <div class="borrower-create-info">
        <div class="borrower-info-icon">i</div>
        <div>
            <strong>Borrower Registration</strong>
            <p>
                Select whether the applicant is an existing SACCO member or a
                non-member. The registration fields will adjust accordingly.
            </p>
        </div>
    </div>

    <div class="borrower-create-card">

        <div class="borrower-form-heading">
            <div>
                <h2>Borrower Information</h2>
                <p>Fields marked with * are required.</p>
            </div>
            <span class="borrower-form-step">01</span>
        </div>

        <form method="POST" action="/borrowers/store" id="borrowerForm">
            <?= \App\Helpers\Csrf::field() ?>

            <!-- Borrower type -->
            <div class="borrower-type-section">
                <label for="borrowerType" class="borrower-field-label">
                    Borrower Type <span>*</span>
                </label>

                <select name="borrower_type" id="borrowerType" class="borrower-form-control" required>
                    <option value="">Select borrower type</option>
                    <option value="MEMBER">Existing SACCO Member</option>
                    <option value="NON_MEMBER">Non-member Applicant</option>
                </select>

                <small>Select the applicant's registration category.</small>
            </div>

            <!-- Existing member -->
            <div id="memberFields" class="borrower-conditional-section" style="display:none;">

                <div class="borrower-subsection-heading">
                    <div class="borrower-subsection-icon">M</div>
                    <div>
                        <h3>Existing Member Details</h3>
                        <p>Select an active SACCO member to register as a borrower.</p>
                    </div>
                </div>

                <div class="borrower-form-group">
                    <label for="memberId" class="borrower-field-label">
                        Select Active Member <span>*</span>
                    </label>

                    <select name="member_id" id="memberId" class="borrower-form-control">
                        <option value="">Select a member</option>

                        <?php foreach ($members as $member): ?>
                            <option value="<?= (int) $member['member_id'] ?>">
                                <?= borrowerCreateEscape($member['membership_number']) ?> —
                                <?= borrowerCreateEscape(trim(
                                    $member['first_name'] . ' ' .
                                    $member['middle_name'] . ' ' .
                                    $member['last_name']
                                )) ?>
                                (<?= borrowerCreateEscape($member['phone']) ?>)
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <?php if (empty($members)): ?>
                        <small>
                            All active members may already be registered as borrowers,
                            or there are currently no eligible active members.
                        </small>
                    <?php else: ?>
                        <small>Only available active members are displayed.</small>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Non-member -->
            <div id="nonMemberFields" class="borrower-conditional-section" style="display:none;">

                <div class="borrower-subsection-heading">
                    <div class="borrower-subsection-icon">N</div>
                    <div>
                        <h3>Non-member Personal Details</h3>
                        <p>Enter the personal information of the applicant.</p>
                    </div>
                </div>

                <div class="borrower-form-grid">

                    <div class="borrower-form-group">
                        <label for="firstName" class="borrower-field-label">
                            First Name <span>*</span>
                        </label>
                        <input type="text" name="first_name" id="firstName"
                               class="borrower-form-control" placeholder="Enter first name">
                    </div>

                    <div class="borrower-form-group">
                        <label class="borrower-field-label">Middle Name</label>
                        <input type="text" name="middle_name"
                               class="borrower-form-control" placeholder="Enter middle name">
                    </div>

                    <div class="borrower-form-group">
                        <label for="lastName" class="borrower-field-label">
                            Last Name <span>*</span>
                        </label>
                        <input type="text" name="last_name" id="lastName"
                               class="borrower-form-control" placeholder="Enter last name">
                    </div>

                    <div class="borrower-form-group">
                        <label class="borrower-field-label">NIN</label>
                        <input type="text" name="nin"
                               class="borrower-form-control" placeholder="Enter NIN">
                    </div>

                    <div class="borrower-form-group">
                        <label for="phone" class="borrower-field-label">
                            Phone Number <span>*</span>
                        </label>
                        <input type="text" name="phone" id="phone"
                               class="borrower-form-control" placeholder="Enter phone number">
                    </div>

                    <div class="borrower-form-group">
                        <label class="borrower-field-label">Alternative Phone</label>
                        <input type="text" name="alternative_phone"
                               class="borrower-form-control" placeholder="Alternative phone number">
                    </div>

                    <div class="borrower-form-group">
                        <label class="borrower-field-label">Email Address</label>
                        <input type="email" name="email"
                               class="borrower-form-control" placeholder="example@email.com">
                    </div>

                    <div class="borrower-form-group">
                        <label class="borrower-field-label">Gender</label>
                        <select name="gender" class="borrower-form-control">
                            <option value="NOT_STATED">Not stated</option>
                            <option value="MALE">Male</option>
                            <option value="FEMALE">Female</option>
                            <option value="OTHER">Other</option>
                        </select>
                    </div>

                    <div class="borrower-form-group">
                        <label class="borrower-field-label">Business Sector</label>
                        <input type="text" name="business_sector"
                               class="borrower-form-control" placeholder="e.g. Agriculture, Trade">
                    </div>

                    <div class="borrower-form-group">
                        <label class="borrower-field-label">Occupation</label>
                        <input type="text" name="occupation"
                               class="borrower-form-control" placeholder="Enter occupation">
                    </div>

                    <div class="borrower-form-group borrower-full-width">
                        <label class="borrower-field-label">Physical Address</label>
                        <input type="text" name="physical_address"
                               class="borrower-form-control" placeholder="Enter physical address">
                    </div>

                </div>
            </div>

            <div class="borrower-form-actions">
                <button type="submit" class="borrower-submit-button">
                    Register Borrower
                    <span>→</span>
                </button>

                <a href="/borrowers" class="borrower-cancel-button">
                    Cancel
                </a>
            </div>

        </form>
    </div>

</div>

<script>
(function () {
    const type = document.getElementById('borrowerType');
    const memberFields = document.getElementById('memberFields');
    const nonMemberFields = document.getElementById('nonMemberFields');

    const memberId = document.getElementById('memberId');
    const firstName = document.getElementById('firstName');
    const lastName = document.getElementById('lastName');
    const phone = document.getElementById('phone');

    function updateFields() {
        const isMember = type.value === 'MEMBER';
        const isNonMember = type.value === 'NON_MEMBER';

        memberFields.style.display = isMember ? 'block' : 'none';
        nonMemberFields.style.display = isNonMember ? 'block' : 'none';

        memberId.required = isMember;
        firstName.required = isNonMember;
        lastName.required = isNonMember;
        phone.required = isNonMember;

        // Prevent hidden fields from blocking form submission.
        memberId.disabled = !isMember;

        firstName.disabled = !isNonMember;
        lastName.disabled = !isNonMember;
        phone.disabled = !isNonMember;

        if (!isMember) {
            memberId.value = '';
        }
    }

    type.addEventListener('change', updateFields);
    updateFields();
})();
</script>
