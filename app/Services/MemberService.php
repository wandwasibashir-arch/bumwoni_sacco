<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use PDO;
use Exception;
use Throwable;

class MemberService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Get all members with optional search and status filters.
     */
    public function getAll(string $search = '', string $status = ''): array
    {
        $sql = "
            SELECT
                member_id,
                membership_number,
                first_name,
                middle_name,
                last_name,
                phone,
                nin,
                gender,
                business_sector,
                registration_date,
                status
            FROM members
            WHERE 1 = 1
        ";

        $params = [];

        if ($search !== '') {
            $sql .= "
                AND (
                    membership_number LIKE :search_membership
                    OR first_name LIKE :search_first
                    OR middle_name LIKE :search_middle
                    OR last_name LIKE :search_last
                    OR phone LIKE :search_phone
                    OR nin LIKE :search_nin
                )
            ";

            $searchValue = '%' . $search . '%';

            $params['search_membership'] = $searchValue;
            $params['search_first'] = $searchValue;
            $params['search_middle'] = $searchValue;
            $params['search_last'] = $searchValue;
            $params['search_phone'] = $searchValue;
            $params['search_nin'] = $searchValue;
        }

        if ($status !== '') {
            $sql .= " AND status = :filter_status";
            $params['filter_status'] = $status;
        }

        $sql .= " ORDER BY member_id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find a member and their next-of-kin records.
     */
    public function findById(int $memberId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM members
            WHERE member_id = :member_id
            LIMIT 1
        ");

        $stmt->execute(['member_id' => $memberId]);

        $member = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$member) {
            return null;
        }

        $kinStmt = $this->db->prepare("
            SELECT *
            FROM member_next_of_kin
            WHERE member_id = :member_id
            ORDER BY is_primary DESC, next_of_kin_id ASC
        ");

        $kinStmt->execute(['member_id' => $memberId]);

        $member['next_of_kin'] = $kinStmt->fetchAll(PDO::FETCH_ASSOC);

        return $member;
    }

    /**
     * Get the primary next of kin for a member.
     */
    public function getPrimaryNextOfKin(int $memberId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM member_next_of_kin
            WHERE member_id = :member_id
            ORDER BY is_primary DESC, next_of_kin_id ASC
            LIMIT 1
        ");

        $stmt->execute([
            'member_id' => $memberId
        ]);

        $kin = $stmt->fetch(PDO::FETCH_ASSOC);

        return $kin ?: null;
    }

    /**
     * Register a new member.
     */
    public function create(array $data, int $userId): int
    {
        $required = [
            'first_name',
            'last_name',
            'phone',
            'registration_date'
        ];

        foreach ($required as $field) {
            if (empty(trim($data[$field] ?? ''))) {
                throw new Exception(
                    ucfirst(str_replace('_', ' ', $field)) . ' is required.'
                );
            }
        }

        $nin = trim($data['nin'] ?? '');

        if ($nin !== '') {
            $check = $this->db->prepare("
                SELECT member_id
                FROM members
                WHERE nin = :nin
                LIMIT 1
            ");

            $check->execute(['nin' => $nin]);

            if ($check->fetch()) {
                throw new Exception(
                    'A member with this National ID already exists.'
                );
            }
        }

        $kinName = trim($data['kin_full_name'] ?? '');
        $kinRelationship = trim($data['kin_relationship'] ?? '');
        $kinPhone = trim($data['kin_phone'] ?? '');

        $hasKinInformation = (
            $kinName !== '' ||
            $kinRelationship !== '' ||
            $kinPhone !== ''
        );

        if (
            $hasKinInformation &&
            ($kinName === '' || $kinRelationship === '' || $kinPhone === '')
        ) {
            throw new Exception(
                'Complete the next-of-kin name, relationship and phone number.'
            );
        }

        $this->db->beginTransaction();

        try {
            $temporaryNumber = 'TMP-' . bin2hex(random_bytes(12));

            $stmt = $this->db->prepare("
                INSERT INTO members (
                    membership_number,
                    first_name,
                    middle_name,
                    last_name,
                    nin,
                    phone,
                    alternative_phone,
                    email,
                    gender,
                    date_of_birth,
                    business_sector,
                    occupation,
                    physical_address,
                    village,
                    parish,
                    sub_county,
                    district,
                    registration_date,
                    status,
                    registered_by
                ) VALUES (
                    :membership_number,
                    :first_name,
                    :middle_name,
                    :last_name,
                    :nin,
                    :phone,
                    :alternative_phone,
                    :email,
                    :gender,
                    :date_of_birth,
                    :business_sector,
                    :occupation,
                    :physical_address,
                    :village,
                    :parish,
                    :sub_county,
                    :district,
                    :registration_date,
                    'PENDING',
                    :registered_by
                )
            ");

            $stmt->execute([
                'membership_number' => $temporaryNumber,
                'first_name' => trim($data['first_name']),
                'middle_name' => $this->nullable($data['middle_name'] ?? null),
                'last_name' => trim($data['last_name']),
                'nin' => $this->nullable($nin),
                'phone' => trim($data['phone']),
                'alternative_phone' => $this->nullable($data['alternative_phone'] ?? null),
                'email' => $this->nullable($data['email'] ?? null),
                'gender' => $data['gender'] ?? 'NOT_STATED',
                'date_of_birth' => $this->nullable($data['date_of_birth'] ?? null),
                'business_sector' => $this->nullable($data['business_sector'] ?? null),
                'occupation' => $this->nullable($data['occupation'] ?? null),
                'physical_address' => $this->nullable($data['physical_address'] ?? null),
                'village' => $this->nullable($data['village'] ?? null),
                'parish' => $this->nullable($data['parish'] ?? null),
                'sub_county' => $this->nullable($data['sub_county'] ?? null),
                'district' => $this->nullable($data['district'] ?? null),
                'registration_date' => $data['registration_date'],
                'registered_by' => $userId
            ]);

            $memberId = (int) $this->db->lastInsertId();

            $membershipNumber = 'BSC-' .
                date('Y', strtotime($data['registration_date'])) .
                '-' . str_pad((string) $memberId, 6, '0', STR_PAD_LEFT);

            $update = $this->db->prepare("
                UPDATE members
                SET membership_number = :membership_number
                WHERE member_id = :member_id
            ");

            $update->execute([
                'membership_number' => $membershipNumber,
                'member_id' => $memberId
            ]);

            if ($hasKinInformation) {
                $kin = $this->db->prepare("
                    INSERT INTO member_next_of_kin (
                        member_id,
                        full_name,
                        relationship,
                        phone,
                        alternative_phone,
                        address,
                        is_primary
                    ) VALUES (
                        :member_id,
                        :full_name,
                        :relationship,
                        :phone,
                        :alternative_phone,
                        :address,
                        1
                    )
                ");

                $kin->execute([
                    'member_id' => $memberId,
                    'full_name' => $kinName,
                    'relationship' => $kinRelationship,
                    'phone' => $kinPhone,
                    'alternative_phone' => $this->nullable($data['kin_alternative_phone'] ?? null),
                    'address' => $this->nullable($data['kin_address'] ?? null)
                ]);
            }

            $this->db->commit();

            return $memberId;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Update existing member information.
     */
    public function update(int $memberId, array $data): void
    {
        $required = [
            'first_name',
            'last_name',
            'phone'
        ];

        foreach ($required as $field) {
            if (empty(trim($data[$field] ?? ''))) {
                throw new Exception(
                    ucfirst(str_replace('_', ' ', $field)) . ' is required.'
                );
            }
        }

        $nin = trim($data['nin'] ?? '');

        if ($nin !== '') {
            $check = $this->db->prepare("
                SELECT member_id
                FROM members
                WHERE nin = :nin
                AND member_id != :member_id
                LIMIT 1
            ");

            $check->execute([
                'nin' => $nin,
                'member_id' => $memberId
            ]);

            if ($check->fetch()) {
                throw new Exception(
                    'Another member is already registered with this National ID.'
                );
            }
        }

        $kinName = trim($data['kin_full_name'] ?? '');
        $kinRelationship = trim($data['kin_relationship'] ?? '');
        $kinPhone = trim($data['kin_phone'] ?? '');

        $hasKinInformation = (
            $kinName !== '' ||
            $kinRelationship !== '' ||
            $kinPhone !== ''
        );

        if (
            $hasKinInformation &&
            ($kinName === '' || $kinRelationship === '' || $kinPhone === '')
        ) {
            throw new Exception(
                'Complete the next-of-kin name, relationship and phone number.'
            );
        }

        $this->db->beginTransaction();

        try {
            $lock = $this->db->prepare("
                SELECT member_id
                FROM members
                WHERE member_id = :member_id
                FOR UPDATE
            ");

            $lock->execute(['member_id' => $memberId]);

            if (!$lock->fetch()) {
                throw new Exception('Member not found.');
            }

            $stmt = $this->db->prepare("
                UPDATE members SET
                    first_name = :first_name,
                    middle_name = :middle_name,
                    last_name = :last_name,
                    nin = :nin,
                    phone = :phone,
                    alternative_phone = :alternative_phone,
                    email = :email,
                    gender = :gender,
                    date_of_birth = :date_of_birth,
                    business_sector = :business_sector,
                    occupation = :occupation,
                    physical_address = :physical_address,
                    village = :village,
                    parish = :parish,
                    sub_county = :sub_county,
                    district = :district
                WHERE member_id = :member_id
            ");

            $stmt->execute([
                'first_name' => trim($data['first_name']),
                'middle_name' => $this->nullable($data['middle_name'] ?? null),
                'last_name' => trim($data['last_name']),
                'nin' => $this->nullable($nin),
                'phone' => trim($data['phone']),
                'alternative_phone' => $this->nullable($data['alternative_phone'] ?? null),
                'email' => $this->nullable($data['email'] ?? null),
                'gender' => $data['gender'] ?? 'NOT_STATED',
                'date_of_birth' => $this->nullable($data['date_of_birth'] ?? null),
                'business_sector' => $this->nullable($data['business_sector'] ?? null),
                'occupation' => $this->nullable($data['occupation'] ?? null),
                'physical_address' => $this->nullable($data['physical_address'] ?? null),
                'village' => $this->nullable($data['village'] ?? null),
                'parish' => $this->nullable($data['parish'] ?? null),
                'sub_county' => $this->nullable($data['sub_county'] ?? null),
                'district' => $this->nullable($data['district'] ?? null),
                'member_id' => $memberId
            ]);

            if ($hasKinInformation) {
                $kinStmt = $this->db->prepare("
                    SELECT next_of_kin_id
                    FROM member_next_of_kin
                    WHERE member_id = :member_id
                    ORDER BY is_primary DESC, next_of_kin_id ASC
                    LIMIT 1
                    FOR UPDATE
                ");

                $kinStmt->execute(['member_id' => $memberId]);

                $existingKin = $kinStmt->fetch(PDO::FETCH_ASSOC);

                if ($existingKin) {
                    $updateKin = $this->db->prepare("
                        UPDATE member_next_of_kin SET
                            full_name = :full_name,
                            relationship = :relationship,
                            phone = :phone,
                            alternative_phone = :alternative_phone,
                            address = :address
                        WHERE next_of_kin_id = :next_of_kin_id
                    ");

                    $updateKin->execute([
                        'full_name' => $kinName,
                        'relationship' => $kinRelationship,
                        'phone' => $kinPhone,
                        'alternative_phone' => $this->nullable($data['kin_alternative_phone'] ?? null),
                        'address' => $this->nullable($data['kin_address'] ?? null),
                        'next_of_kin_id' => $existingKin['next_of_kin_id']
                    ]);
                } else {
                    $insertKin = $this->db->prepare("
                        INSERT INTO member_next_of_kin (
                            member_id,
                            full_name,
                            relationship,
                            phone,
                            alternative_phone,
                            address,
                            is_primary
                        ) VALUES (
                            :member_id,
                            :full_name,
                            :relationship,
                            :phone,
                            :alternative_phone,
                            :address,
                            1
                        )
                    ");

                    $insertKin->execute([
                        'member_id' => $memberId,
                        'full_name' => $kinName,
                        'relationship' => $kinRelationship,
                        'phone' => $kinPhone,
                        'alternative_phone' => $this->nullable($data['kin_alternative_phone'] ?? null),
                        'address' => $this->nullable($data['kin_address'] ?? null)
                    ]);
                }
            }

            $this->db->commit();

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /* =========================================================
       MEMBER EXIT MODULE
       ========================================================= */

    /**
     * Submit a member exit request.
     *
     * Member remains ACTIVE until the exit is fully completed.
     */
    public function requestExit(
        int $memberId,
        int $requestedBy,
        string $reason
    ): int {
        $reason = trim($reason);

        if ($memberId < 1 || $requestedBy < 1) {
            throw new Exception('Invalid member or user.');
        }

        if ($reason === '') {
            throw new Exception('Please provide a reason for the member exit.');
        }

        if (mb_strlen($reason) > 500) {
            throw new Exception('The exit reason cannot exceed 500 characters.');
        }

        $this->db->beginTransaction();

        try {
            $memberStmt = $this->db->prepare("
                SELECT member_id, status
                FROM members
                WHERE member_id = :member_id
                FOR UPDATE
            ");

            $memberStmt->execute(['member_id' => $memberId]);

            $member = $memberStmt->fetch(PDO::FETCH_ASSOC);

            if (!$member) {
                throw new Exception('Member not found.');
            }

            if ($member['status'] !== 'ACTIVE') {
                throw new Exception(
                    'Only active members can submit an exit request.'
                );
            }

            $pendingStmt = $this->db->prepare("
                SELECT exit_request_id
                FROM member_exit_requests
                WHERE member_id = :member_id
                  AND request_status = 'PENDING'
                LIMIT 1
            ");

            $pendingStmt->execute(['member_id' => $memberId]);

            if ($pendingStmt->fetch()) {
                throw new Exception(
                    'This member already has a pending exit request.'
                );
            }

            $insert = $this->db->prepare("
                INSERT INTO member_exit_requests (
                    member_id,
                    exit_reason,
                    request_status,
                    requested_by
                ) VALUES (
                    :member_id,
                    :exit_reason,
                    'PENDING',
                    :requested_by
                )
            ");

            $insert->execute([
                'member_id' => $memberId,
                'exit_reason' => $reason,
                'requested_by' => $requestedBy
            ]);

            $requestId = (int) $this->db->lastInsertId();

            $this->db->commit();

            return $requestId;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Get all pending member exit requests.
     */
    public function getPendingExitRequests(): array
    {
        $stmt = $this->db->query("
            SELECT
                er.*,
                m.membership_number,
                m.first_name,
                m.middle_name,
                m.last_name,
                m.phone
            FROM member_exit_requests er
            INNER JOIN members m
                ON m.member_id = er.member_id
            WHERE er.request_status = 'PENDING'
            ORDER BY er.requested_at ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get exit request history for one member.
     */
    public function getMemberExitHistory(int $memberId): array
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM member_exit_requests
            WHERE member_id = :member_id
            ORDER BY requested_at DESC
        ");

        $stmt->execute(['member_id' => $memberId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get all completed exits.
     */
    public function getExitedMembers(): array
    {
        $stmt = $this->db->query("
            SELECT
                m.member_id,
                m.membership_number,
                m.first_name,
                m.middle_name,
                m.last_name,
                m.phone,
                m.exit_date,
                m.exit_reason,
                er.exit_request_id,
                er.completed_at,
                er.completed_by
            FROM members m
            LEFT JOIN member_exit_requests er
                ON er.member_id = m.member_id
                AND er.request_status = 'COMPLETED'
            WHERE m.status = 'EXITED'
            ORDER BY m.exit_date DESC, m.member_id DESC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Check financial clearance for a member.
     *
     * This method is read-only.
     */
    public function getExitClearance(int $memberId): array
    {
        $memberStmt = $this->db->prepare("
            SELECT member_id, status
            FROM members
            WHERE member_id = :member_id
        ");

        $memberStmt->execute(['member_id' => $memberId]);

        $member = $memberStmt->fetch(PDO::FETCH_ASSOC);

        if (!$member) {
            throw new Exception('Member not found.');
        }

        $loansStmt = $this->db->prepare("
            SELECT
                loan_id,
                loan_number,
                loan_status,
                outstanding_principal,
                accrued_interest
            FROM loans
            WHERE borrower_id = :member_id
              AND loan_status IN (
                  'APPROVED',
                  'PARTIALLY_DISBURSED',
                  'ACTIVE',
                  'OVERDUE',
                  'WRITTEN_OFF'
              )
              AND (
                  outstanding_principal > 0
                  OR accrued_interest > 0
                  OR loan_status = 'WRITTEN_OFF'
              )
            ORDER BY loan_id DESC
        ");

        $loansStmt->execute(['member_id' => $memberId]);

        $outstandingLoans = $loansStmt->fetchAll(PDO::FETCH_ASSOC);

        $guaranteesStmt = $this->db->prepare("
            SELECT
                lg.loan_guarantor_id,
                lg.loan_id,
                lg.guaranteed_amount,
                lg.reserved_amount,
                lg.consent_status,
                lg.verification_status,
                lg.guarantee_status,
                l.loan_number,
                l.loan_status,
                l.outstanding_principal,
                l.accrued_interest
            FROM loan_guarantors lg
            INNER JOIN loans l
                ON l.loan_id = lg.loan_id
            WHERE lg.guarantor_member_id = :member_id
              AND lg.guarantee_status IN ('ACTIVE', 'CALLED')
              AND (
                  l.outstanding_principal > 0
                  OR l.accrued_interest > 0
                  OR l.loan_status IN (
                      'APPROVED',
                      'PARTIALLY_DISBURSED',
                      'ACTIVE',
                      'OVERDUE',
                      'WRITTEN_OFF'
                  )
              )
            ORDER BY lg.loan_guarantor_id DESC
        ");

        $guaranteesStmt->execute(['member_id' => $memberId]);

        $activeGuarantees = $guaranteesStmt->fetchAll(PDO::FETCH_ASSOC);

        $savingsStmt = $this->db->prepare("
            SELECT
                savings_account_id,
                account_number,
                status,
                ledger_balance,
                reserved_balance,
                available_balance
            FROM savings_accounts
            WHERE member_id = :member_id
            ORDER BY savings_account_id DESC
        ");

        $savingsStmt->execute(['member_id' => $memberId]);

        $savingsAccounts = $savingsStmt->fetchAll(PDO::FETCH_ASSOC);

        $issues = [];

        if (!empty($outstandingLoans)) {
            $issues[] = 'The member has outstanding loan obligations.';
        }

        if (!empty($activeGuarantees)) {
            $issues[] = 'The member is still guaranteeing another borrower.';
        }

        foreach ($savingsAccounts as $account) {
            if (
                (float) $account['ledger_balance'] > 0 ||
                (float) $account['reserved_balance'] > 0
            ) {
                $issues[] = 'The member has unsettled or reserved savings.';
                break;
            }
        }

        return [
            'member' => $member,
            'loans' => $outstandingLoans,
            'guarantees' => $activeGuarantees,
            'savings_accounts' => $savingsAccounts,
            'issues' => array_values(array_unique($issues)),
            'is_clear' => empty($issues)
        ];
    }

    /**
     * Reject a pending exit request.
     */
    public function rejectExitRequest(
        int $requestId,
        int $reviewedBy,
        string $notes
    ): void {
        if ($requestId < 1 || $reviewedBy < 1) {
            throw new Exception('Invalid exit request or reviewer.');
        }

        $notes = trim($notes);

        if ($notes === '') {
            throw new Exception('Please provide a reason for rejecting the exit request.');
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                SELECT exit_request_id
                FROM member_exit_requests
                WHERE exit_request_id = :request_id
                  AND request_status = 'PENDING'
                FOR UPDATE
            ");

            $stmt->execute(['request_id' => $requestId]);

            if (!$stmt->fetch()) {
                throw new Exception('Pending exit request not found.');
            }

            $update = $this->db->prepare("
                UPDATE member_exit_requests
                SET
                    request_status = 'REJECTED',
                    reviewed_by = :reviewed_by,
                    reviewed_at = NOW(),
                    review_notes = :review_notes
                WHERE exit_request_id = :request_id
                  AND request_status = 'PENDING'
            ");

            $update->execute([
                'reviewed_by' => $reviewedBy,
                'review_notes' => $notes,
                'request_id' => $requestId
            ]);

            $this->db->commit();

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Complete an approved member exit.
     *
     * This operation requires:
     * - A pending exit request.
     * - No outstanding loans or interest.
     * - No active guarantees.
     * - No savings balance or reserved funds.
     *
     * The savings accounts and member are closed in one transaction.
     */
    public function completeExitRequest(
        int $requestId,
        int $completedBy
    ): void {
        if ($requestId < 1 || $completedBy < 1) {
            throw new Exception('Invalid exit request or user.');
        }

        $this->db->beginTransaction();

        try {
            $requestStmt = $this->db->prepare("
                SELECT
                    exit_request_id,
                    member_id,
                    exit_reason,
                    request_status
                FROM member_exit_requests
                WHERE exit_request_id = :request_id
                FOR UPDATE
            ");

            $requestStmt->execute(['request_id' => $requestId]);

            $request = $requestStmt->fetch(PDO::FETCH_ASSOC);

            if (!$request) {
                throw new Exception('Exit request not found.');
            }

            if ($request['request_status'] !== 'PENDING') {
                throw new Exception('This exit request is no longer pending.');
            }

            $memberId = (int) $request['member_id'];

            $memberStmt = $this->db->prepare("
                SELECT member_id, status
                FROM members
                WHERE member_id = :member_id
                FOR UPDATE
            ");

            $memberStmt->execute(['member_id' => $memberId]);

            $member = $memberStmt->fetch(PDO::FETCH_ASSOC);

            if (!$member || $member['status'] !== 'ACTIVE') {
                throw new Exception('Member is not active or could not be found.');
            }

            /*
             * Lock savings accounts before checking their balances.
             */
            $accountLock = $this->db->prepare("
                SELECT
                    savings_account_id,
                    account_number,
                    status,
                    ledger_balance,
                    reserved_balance
                FROM savings_accounts
                WHERE member_id = :member_id
                ORDER BY savings_account_id ASC
                FOR UPDATE
            ");

            $accountLock->execute(['member_id' => $memberId]);

            $accounts = $accountLock->fetchAll(PDO::FETCH_ASSOC);

            /*
             * Check outstanding borrower loans.
             */
            $loanCheck = $this->db->prepare("
                SELECT
                    loan_number,
                    loan_status,
                    outstanding_principal,
                    accrued_interest
                FROM loans
                WHERE borrower_id = :member_id
                  AND (
                      outstanding_principal > 0
                      OR accrued_interest > 0
                      OR loan_status = 'WRITTEN_OFF'
                  )
                FOR UPDATE
            ");

            $loanCheck->execute(['member_id' => $memberId]);

            if ($loanCheck->fetch()) {
                throw new Exception(
                    'Exit cannot be completed. The member still has outstanding loan principal, interest or a written-off loan requiring review.'
                );
            }

            /*
             * Check active guarantees against unsettled loans.
             */
            $guaranteeCheck = $this->db->prepare("
                SELECT lg.loan_guarantor_id
                FROM loan_guarantors lg
                INNER JOIN loans l
                    ON l.loan_id = lg.loan_id
                WHERE lg.guarantor_member_id = :member_id
                  AND lg.guarantee_status IN ('ACTIVE', 'CALLED')
                  AND (
                      l.outstanding_principal > 0
                      OR l.accrued_interest > 0
                      OR l.loan_status IN (
                          'APPROVED',
                          'PARTIALLY_DISBURSED',
                          'ACTIVE',
                          'OVERDUE',
                          'WRITTEN_OFF'
                      )
                  )
                LIMIT 1
                FOR UPDATE
            ");

            $guaranteeCheck->execute(['member_id' => $memberId]);

            if ($guaranteeCheck->fetch()) {
                throw new Exception(
                    'Exit cannot be completed. The member is still guaranteeing an unsettled loan.'
                );
            }

            /*
             * Ensure every savings account has been financially settled.
             */
            foreach ($accounts as $account) {
                if (
                    (float) $account['ledger_balance'] > 0 ||
                    (float) $account['reserved_balance'] > 0
                ) {
                    throw new Exception(
                        'Exit cannot be completed. Savings account ' .
                        $account['account_number'] .
                        ' still has a balance or reserved funds.'
                    );
                }

                if ($account['status'] === 'CLOSED') {
                    continue;
                }

                if ($account['status'] === 'REJECTED') {
                    continue;
                }

                if (!in_array(
                    $account['status'],
                    ['ACTIVE', 'DORMANT', 'FROZEN', 'PENDING'],
                    true
                )) {
                    throw new Exception(
                        'A savings account has an unsupported status and needs review.'
                    );
                }
            }

            /*
             * Close savings accounts after clearance.
             */
            $closeAccounts = $this->db->prepare("
                UPDATE savings_accounts
                SET
                    status = 'CLOSED',
                    closed_at = NOW(),
                    closed_by = :closed_by
                WHERE member_id = :member_id
                  AND status IN (
                      'ACTIVE',
                      'DORMANT',
                      'FROZEN',
                      'PENDING'
                  )
                  AND ledger_balance = 0
                  AND reserved_balance = 0
            ");

            $closeAccounts->execute([
                'closed_by' => $completedBy,
                'member_id' => $memberId
            ]);

            /*
             * Mark the member as EXITED.
             */
            $exitMember = $this->db->prepare("
                UPDATE members
                SET
                    status = 'EXITED',
                    exit_date = CURDATE(),
                    exit_reason = :exit_reason
                WHERE member_id = :member_id
                  AND status = 'ACTIVE'
            ");

            $exitMember->execute([
                'exit_reason' => $request['exit_reason'],
                'member_id' => $memberId
            ]);

            if ($exitMember->rowCount() !== 1) {
                throw new Exception(
                    'Member status could not be updated. Please try again.'
                );
            }

            /*
             * Record completed exit.
             */
            $completeRequest = $this->db->prepare("
                UPDATE member_exit_requests
                SET
                    request_status = 'COMPLETED',
                    reviewed_by = :reviewed_by,
                    reviewed_at = NOW(),
                    completed_by = :completed_by,
                    completed_at = NOW()
                WHERE exit_request_id = :request_id
                  AND request_status = 'PENDING'
            ");

            $completeRequest->execute([
                'reviewed_by' => $completedBy,
                'completed_by' => $completedBy,
                'request_id' => $requestId
            ]);

            if ($completeRequest->rowCount() !== 1) {
                throw new Exception(
                    'Exit request could not be completed.'
                );
            }

            $this->db->commit();

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Convert empty values to NULL.
     */
    private function nullable($value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }
}
