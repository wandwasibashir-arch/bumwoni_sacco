<?php
$success = \App\Helpers\Session::getFlash('success');
$error = \App\Helpers\Session::getFlash('error');

function memberFormEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<div class="members-header">
    <div>
        <h1>Register New Member</h1>
        <p>Enter the member's personal, contact and next-of-kin details.</p>
    </div>

    <a href="/members" class="btn-light">← Back to Members</a>
</div>

<?php if ($error): ?>
    <div class="member-alert danger">
        <?= memberFormEscape($error) ?>
    </div>
<?php endif; ?>

<div class="member-panel">
    <form action="/members/store" method="POST">
        <?= \App\Helpers\Csrf::field() ?>

        <div class="form-section">
            <h3>Personal Information</h3>

            <div class="form-grid">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" required maxlength="80">
                </div>

                <div class="form-group">
                    <label>Middle Name</label>
                    <input type="text" name="middle_name" maxlength="80">
                </div>

                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" required maxlength="80">
                </div>

                <div class="form-group">
                    <label>National ID Number (NIN)</label>
                    <input type="text" name="nin" maxlength="30">
                </div>

                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender">
                        <option value="NOT_STATED">Prefer not to state</option>
                        <option value="MALE">Male</option>
                        <option value="FEMALE">Female</option>
                        <option value="OTHER">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="date_of_birth">
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3>Contact Information</h3>

            <div class="form-grid">
                <div class="form-group">
                    <label>Primary Phone *</label>
                    <input type="tel" name="phone" required maxlength="30">
                </div>

                <div class="form-group">
                    <label>Alternative Phone</label>
                    <input type="tel" name="alternative_phone" maxlength="30">
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" maxlength="190">
                </div>

                <div class="form-group">
                    <label>Business Sector</label>
                    <input type="text" name="business_sector" maxlength="120">
                </div>

                <div class="form-group">
                    <label>Occupation</label>
                    <input type="text" name="occupation" maxlength="120">
                </div>

                <div class="form-group">
                    <label>Physical Address</label>
                    <input type="text" name="physical_address" maxlength="255">
                </div>

                <div class="form-group">
                    <label>Village</label>
                    <input type="text" name="village" maxlength="120">
                </div>

                <div class="form-group">
                    <label>Parish</label>
                    <input type="text" name="parish" maxlength="120">
                </div>

                <div class="form-group">
                    <label>Sub-county</label>
                    <input type="text" name="sub_county" maxlength="120">
                </div>

                <div class="form-group">
                    <label>District</label>
                    <input type="text" name="district" maxlength="120">
                </div>

                <div class="form-group">
                    <label>Registration Date *</label>
                    <input type="date" name="registration_date"
                           value="<?= date('Y-m-d') ?>" required>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3>Next of Kin</h3>
            <p class="form-help">Optional, but recommended.</p>

            <div class="form-grid">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="kin_full_name" maxlength="160">
                </div>

                <div class="form-group">
                    <label>Relationship</label>
                    <input type="text" name="kin_relationship" maxlength="80"
                           placeholder="e.g. Spouse, Parent, Child">
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="kin_phone" maxlength="30">
                </div>

                <div class="form-group">
                    <label>Alternative Phone</label>
                    <input type="tel" name="kin_alternative_phone" maxlength="30">
                </div>

                <div class="form-group full-width">
                    <label>Address</label>
                    <input type="text" name="kin_address" maxlength="255">
                </div>
            </div>
        </div>

        <div class="form-note">
            <strong>Membership status:</strong> The new registration will be
            saved as PENDING until membership approval is implemented.
        </div>

        <div class="form-actions">
            <a href="/members" class="btn-light">Cancel</a>
            <button type="submit" class="btn-primary">
                Register Member
            </button>
        </div>
    </form>
</div>
