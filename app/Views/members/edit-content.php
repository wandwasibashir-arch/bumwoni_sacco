<?php

function memberEditEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$kin = $kin ?? [];
?>

<div class="members-header">
    <div>
        <h1>Edit Member Information</h1>
        <p>Update the member's personal, contact and next-of-kin details.</p>
    </div>

    <a href="/members/<?= (int) $member['member_id'] ?>" class="btn-light">
        ← Cancel
    </a>
</div>

<div class="member-panel">

    <form method="POST"
          action="/members/<?= (int) $member['member_id'] ?>/update"
          class="member-form">

        <?= \App\Helpers\Csrf::field() ?>

        <div class="detail-section">
            <h3>Membership Information</h3>

            <div class="form-grid">
                <div class="form-group">
                    <label>Membership Number</label>
                    <input type="text"
                           value="<?= memberEditEscape($member['membership_number']) ?>"
                           readonly>
                    <small class="form-help">Membership number cannot be changed.</small>
                </div>

                <div class="form-group">
                    <label>Registration Date</label>
                    <input type="date"
                           value="<?= memberEditEscape($member['registration_date']) ?>"
                           readonly>
                </div>

                <div class="form-group">
                    <label>Membership Status</label>
                    <input type="text"
                           value="<?= memberEditEscape($member['status']) ?>"
                           readonly>
                    <small class="form-help">Membership status is managed separately.</small>
                </div>
            </div>
        </div>

        <div class="detail-section">
            <h3>Personal Information</h3>

            <div class="form-grid">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" required
                           value="<?= memberEditEscape($member['first_name']) ?>">
                </div>

                <div class="form-group">
                    <label>Middle Name</label>
                    <input type="text" name="middle_name"
                           value="<?= memberEditEscape($member['middle_name']) ?>">
                </div>

                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" required
                           value="<?= memberEditEscape($member['last_name']) ?>">
                </div>

                <div class="form-group">
                    <label>National ID (NIN)</label>
                    <input type="text" name="nin"
                           value="<?= memberEditEscape($member['nin']) ?>">
                </div>

                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender">
                        <?php foreach (['MALE', 'FEMALE', 'OTHER', 'NOT_STATED'] as $gender): ?>
                            <option value="<?= $gender ?>"
                                <?= $member['gender'] === $gender ? 'selected' : '' ?>>
                                <?= memberEditEscape(str_replace('_', ' ', $gender)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="date_of_birth"
                           value="<?= memberEditEscape($member['date_of_birth']) ?>">
                </div>
            </div>
        </div>

        <div class="detail-section">
            <h3>Contact Information</h3>

            <div class="form-grid">
                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="tel" name="phone" required
                           value="<?= memberEditEscape($member['phone']) ?>">
                </div>

                <div class="form-group">
                    <label>Alternative Phone</label>
                    <input type="tel" name="alternative_phone"
                           value="<?= memberEditEscape($member['alternative_phone']) ?>">
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email"
                           value="<?= memberEditEscape($member['email']) ?>">
                </div>

                <div class="form-group">
                    <label>Business Sector</label>
                    <input type="text" name="business_sector"
                           value="<?= memberEditEscape($member['business_sector']) ?>">
                </div>

                <div class="form-group">
                    <label>Occupation</label>
                    <input type="text" name="occupation"
                           value="<?= memberEditEscape($member['occupation']) ?>">
                </div>

                <div class="form-group">
                    <label>Physical Address</label>
                    <input type="text" name="physical_address"
                           value="<?= memberEditEscape($member['physical_address']) ?>">
                </div>

                <div class="form-group">
                    <label>Village</label>
                    <input type="text" name="village"
                           value="<?= memberEditEscape($member['village']) ?>">
                </div>

                <div class="form-group">
                    <label>Parish</label>
                    <input type="text" name="parish"
                           value="<?= memberEditEscape($member['parish']) ?>">
                </div>

                <div class="form-group">
                    <label>Sub-county</label>
                    <input type="text" name="sub_county"
                           value="<?= memberEditEscape($member['sub_county']) ?>">
                </div>

                <div class="form-group">
                    <label>District</label>
                    <input type="text" name="district"
                           value="<?= memberEditEscape($member['district']) ?>">
                </div>
            </div>
        </div>

        <div class="detail-section">
            <h3>Next-of-Kin Information</h3>
            <p class="form-help">
                Leave these fields blank to preserve the existing next-of-kin information.
            </p>

            <div class="form-grid">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="kin_full_name"
                           value="<?= memberEditEscape($kin['full_name'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Relationship</label>
                    <input type="text" name="kin_relationship"
                           value="<?= memberEditEscape($kin['relationship'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="kin_phone"
                           value="<?= memberEditEscape($kin['phone'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Alternative Phone</label>
                    <input type="tel" name="kin_alternative_phone"
                           value="<?= memberEditEscape($kin['alternative_phone'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Address</label>
                    <input type="text" name="kin_address"
                           value="<?= memberEditEscape($kin['address'] ?? '') ?>">
                </div>
            </div>
        </div>

        <div class="form-actions">
            <a href="/members/<?= (int) $member['member_id'] ?>" class="btn-light">
                Cancel
            </a>

            <button type="submit" class="btn-primary">
                Save Changes
            </button>
        </div>

    </form>
</div>
