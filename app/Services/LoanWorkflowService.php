<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use PDO;
use RuntimeException;
use Throwable;
use DateTimeImmutable;

class LoanWorkflowService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function getQueue(string $search = '', string $status = 'SUBMITTED'): array
    {
        $sql = "
            SELECT la.*,
                   CONCAT_WS(' ', b.first_name, b.middle_name, b.last_name) borrower_name,
                   b.borrower_type, b.phone,
                   lp.product_name, lp.product_code,
                   u.full_name assessor_name,
                   l.loan_id, l.loan_number, l.loan_status
            FROM loan_applications la
            JOIN borrowers b ON b.borrower_id = la.borrower_id
            JOIN loan_products lp ON lp.loan_product_id = la.loan_product_id
            LEFT JOIN users u ON u.user_id = la.assessed_by
            LEFT JOIN loans l ON l.loan_application_id = la.loan_application_id
            WHERE 1=1
        ";

        $params = [];

        if ($status !== '' && in_array($status, [
            'SUBMITTED',
            'UNDER_REVIEW',
            'APPROVED',
            'REJECTED',
            'CONVERTED',
            'CANCELLED'
        ], true)) {
            $sql .= " AND la.application_status = :status";
            $params['status'] = $status;
        }

        if ($search !== '') {
            $sql .= " AND (
                la.application_number LIKE :app
                OR b.first_name LIKE :first
                OR b.last_name LIKE :last
                OR b.phone LIKE :phone
                OR lp.product_name LIKE :product
            )";

            $term = '%' . $search . '%';

            $params += [
                'app' => $term,
                'first' => $term,
                'last' => $term,
                'phone' => $term,
                'product' => $term,
            ];
        }

        $sql .= " ORDER BY la.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findApplication(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                la.*,

                b.borrower_type,
                b.member_id,
                b.first_name,
                b.middle_name,
                b.last_name,
                b.phone,
                b.nin,

                lp.product_name,
                lp.product_code,
                lp.member_monthly_rate,
                lp.non_member_monthly_rate,
                lp.requires_guarantors,
                lp.min_guarantors,
                lp.max_guarantors,
                lp.requires_security,

                l.loan_id,
                l.loan_number,
                l.approved_principal,
                l.total_disbursed,
                l.outstanding_principal,
                l.accrued_interest,
                l.interest_rate_monthly,
                l.repayment_method,
                l.term_months,
                l.first_disbursement_date,
                l.next_interest_date,
                l.maturity_date,
                l.loan_status

            FROM loan_applications la

            JOIN borrowers b
                ON b.borrower_id = la.borrower_id

            JOIN loan_products lp
                ON lp.loan_product_id = la.loan_product_id

            LEFT JOIN loans l
                ON l.loan_application_id = la.loan_application_id

            WHERE la.loan_application_id = :id
            LIMIT 1
        ");

        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        if (empty($row['repayment_method'])) {
            $row['repayment_method'] =
                $row['proposed_repayment_method'] ?? null;
        }

        if (!empty($row['loan_id'])) {
            $loanId = (int) $row['loan_id'];

            $row['guarantors'] = $this->getGuarantors($loanId);
            $row['securities'] = $this->getSecurities($loanId);
            $row['disbursements'] = $this->getDisbursements($loanId);
            $row['schedules'] = $this->getSchedules($loanId);
            $row['approvals'] = $this->getApprovals($id);
        } else {
            $row['guarantors'] = [];
            $row['securities'] = [];
            $row['disbursements'] = [];
            $row['schedules'] = [];
            $row['approvals'] = $this->getApprovals($id);
        }

        return $row;
    }

    public function markUnderReview(int $applicationId, int $userId): void
    {
        $stmt = $this->db->prepare("
            UPDATE loan_applications
            SET application_status = 'UNDER_REVIEW',
                assessed_by = :user,
                assessed_at = NOW()
            WHERE loan_application_id = :id
              AND application_status = 'SUBMITTED'
        ");

        $stmt->execute([
            'user' => $userId,
            'id' => $applicationId
        ]);

        if ($stmt->rowCount() < 1) {
            throw new RuntimeException(
                'This application is no longer awaiting assessment.'
            );
        }
    }

    /**
     * Cancel an application that has not yet been approved.
     *
     * Only SUBMITTED and UNDER_REVIEW applications may be cancelled.
     * An application with an existing loan account cannot be cancelled.
     */
    public function cancelApplication(
        int $applicationId,
        int $userId,
        string $reason
    ): void {
        $reason = trim($reason);

        if ($applicationId < 1) {
            throw new RuntimeException('Invalid loan application.');
        }

        if ($userId < 1) {
            throw new RuntimeException('Unable to identify the user performing this action.');
        }

        if ($reason === '') {
            throw new RuntimeException('A cancellation reason is required.');
        }

        if (mb_strlen($reason) > 1000) {
            throw new RuntimeException('The cancellation reason cannot exceed 1,000 characters.');
        }

        $this->db->beginTransaction();

        try {
            // Lock the application to prevent simultaneous processing.
            $stmt = $this->db->prepare("
                SELECT loan_application_id, application_status
                FROM loan_applications
                WHERE loan_application_id = :id
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute(['id' => $applicationId]);

            $application = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$application) {
                throw new RuntimeException('Loan application not found.');
            }

            if (!in_array(
                $application['application_status'],
                ['SUBMITTED', 'UNDER_REVIEW'],
                true
            )) {
                throw new RuntimeException(
                    'Only submitted or under-review applications can be cancelled.'
                );
            }

            // Never cancel an application that already has a loan account.
            $loanCheck = $this->db->prepare("
                SELECT loan_id
                FROM loans
                WHERE loan_application_id = :application
                LIMIT 1
                FOR UPDATE
            ");

            $loanCheck->execute([
                'application' => $applicationId
            ]);

            if ($loanCheck->fetchColumn()) {
                throw new RuntimeException(
                    'This application already has a loan account. It cannot be cancelled here.'
                );
            }

            // Preserve any existing assessment notes.
            $update = $this->db->prepare("
                UPDATE loan_applications
                SET application_status = 'CANCELLED',
                    assessed_by = :user,
                    assessed_at = NOW(),
                    assessment_notes = CONCAT(
                        COALESCE(NULLIF(assessment_notes, ''), ''),
                        CASE
                            WHEN assessment_notes IS NULL
                                 OR assessment_notes = ''
                            THEN ''
                            ELSE CHAR(10)
                        END,
                        'Cancellation reason: ',
                        :reason
                    )
                WHERE loan_application_id = :id
                  AND application_status IN ('SUBMITTED', 'UNDER_REVIEW')
            ");

            $update->execute([
                'user' => $userId,
                'reason' => $reason,
                'id' => $applicationId
            ]);

            if ($update->rowCount() < 1) {
                throw new RuntimeException(
                    'The application could not be cancelled. Please refresh and try again.'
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

    public function decide(
        int $applicationId,
        int $userId,
        string $decision,
        float $amount,
        int $term,
        float $rate,
        string $notes
    ): int {
        if (!in_array($decision, ['APPROVED', 'REJECTED'], true)) {
            throw new RuntimeException('Invalid application decision.');
        }

        $this->assertLoanOfficer($userId);

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                SELECT la.*, b.borrower_type, b.member_id,
                       lp.member_monthly_rate, lp.non_member_monthly_rate,
                       lp.min_amount, lp.max_amount,
                       lp.min_term_months, lp.max_term_months,
                       lp.member_savings_multiplier
                FROM loan_applications la
                JOIN borrowers b ON b.borrower_id = la.borrower_id
                JOIN loan_products lp ON lp.loan_product_id = la.loan_product_id
                WHERE la.loan_application_id = :id
                FOR UPDATE
            ");

            $stmt->execute(['id' => $applicationId]);

            $app = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$app) {
                throw new RuntimeException('Application not found.');
            }

            if (!in_array(
                $app['application_status'],
                ['SUBMITTED', 'UNDER_REVIEW'],
                true
            )) {
                throw new RuntimeException(
                    'This application has already been processed.'
                );
            }

            if ($decision === 'REJECTED') {
                $this->insertApproval(
                    $applicationId,
                    'REJECTED',
                    null,
                    null,
                    null,
                    $notes,
                    $userId
                );

                $update = $this->db->prepare("
                    UPDATE loan_applications
                    SET application_status = 'REJECTED',
                        assessed_by = :user,
                        assessed_at = NOW(),
                        assessment_notes = :notes
                    WHERE loan_application_id = :id
                ");

                $update->execute([
                    'user' => $userId,
                    'notes' => $notes,
                    'id' => $applicationId
                ]);

                $this->db->commit();

                return 0;
            }

            if ($amount <= 0 || $term < 1 || $rate < 0) {
                throw new RuntimeException(
                    'Enter valid approval amount, term and interest rate.'
                );
            }

            if ($amount < (float) $app['min_amount']) {
                throw new RuntimeException(
                    'Approved amount is below the product minimum.'
                );
            }

            if (
                $app['max_amount'] !== null &&
                $amount > (float) $app['max_amount']
            ) {
                throw new RuntimeException(
                    'Approved amount exceeds the product maximum.'
                );
            }

            if (
                $term < (int) $app['min_term_months'] ||
                $term > (int) $app['max_term_months']
            ) {
                throw new RuntimeException(
                    'Approved term is outside the product limits.'
                );
            }

            if ($amount > (float) $app['requested_amount']) {
                throw new RuntimeException(
                    'Approved amount cannot exceed the requested amount.'
                );
            }

            if ($app['borrower_type'] === 'MEMBER') {
                $this->checkMemberBorrowingLimit(
                    (int) $app['member_id'],
                    $amount,
                    (float) $app['member_savings_multiplier']
                );
            }

            $active = $this->db->prepare("
                SELECT loan_id FROM loans
                WHERE borrower_id = :borrower
                  AND loan_status IN (
                    'APPROVED','PARTIALLY_DISBURSED','ACTIVE','OVERDUE'
                  )
                LIMIT 1
                FOR UPDATE
            ");

            $active->execute([
                'borrower' => $app['borrower_id']
            ]);

            if ($active->fetchColumn()) {
                throw new RuntimeException(
                    'This borrower already has an outstanding loan.'
                );
            }

            $loanNumber = 'BLO-' . date('Ymd') . '-' .
                strtoupper(bin2hex(random_bytes(3)));

            $insert = $this->db->prepare("
                INSERT INTO loans (
                    loan_number,
                    loan_application_id,
                    borrower_id,
                    loan_product_id,
                    approved_principal,
                    total_disbursed,
                    outstanding_principal,
                    accrued_interest,
                    interest_rate_monthly,
                    interest_method,
                    repayment_method,
                    repayment_frequency,
                    term_months,
                    approval_date,
                    loan_status,
                    approved_by,
                    approved_at,
                    created_by
                ) VALUES (
                    :number,
                    :application,
                    :borrower,
                    :product,
                    :principal,
                    0,
                    0,
                    0,
                    :rate,
                    'REDUCING_BALANCE',
                    :method,
                    'MONTHLY',
                    :term,
                    CURDATE(),
                    'APPROVED',
                    :approver,
                    NOW(),
                    :creator
                )
            ");

            $insert->execute([
                'number' => $loanNumber,
                'application' => $applicationId,
                'borrower' => $app['borrower_id'],
                'product' => $app['loan_product_id'],
                'principal' => $amount,
                'rate' => $rate,
                'method' => $app['proposed_repayment_method'],
                'term' => $term,
                'approver' => $userId,
                'creator' => $userId,
            ]);

            $loanId = (int) $this->db->lastInsertId();

            $this->insertApproval(
                $applicationId,
                'APPROVED',
                $amount,
                $term,
                $rate,
                $notes,
                $userId
            );

            $update = $this->db->prepare("
                UPDATE loan_applications
                SET application_status = 'APPROVED',
                    assessed_by = :user,
                    assessed_at = NOW(),
                    assessment_notes = :notes
                WHERE loan_application_id = :id
            ");

            $update->execute([
                'user' => $userId,
                'notes' => $notes,
                'id' => $applicationId
            ]);

            $this->db->commit();

            return $loanId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    private function insertApproval(
        int $applicationId,
        string $decision,
        ?float $amount,
        ?int $term,
        ?float $rate,
        string $notes,
        int $userId
    ): void {
        $stmt = $this->db->prepare("
            INSERT INTO loan_approvals (
                loan_application_id,
                decision,
                approved_amount,
                approved_term_months,
                interest_rate_monthly,
                decision_notes,
                decided_by
            ) VALUES (
                :application,
                :decision,
                :amount,
                :term,
                :rate,
                :notes,
                :user
            )
        ");

        $stmt->execute([
            'application' => $applicationId,
            'decision' => $decision,
            'amount' => $amount,
            'term' => $term,
            'rate' => $rate,
            'notes' => $notes !== '' ? $notes : null,
            'user' => $userId
        ]);
    }

    private function checkMemberBorrowingLimit(
        int $memberId,
        float $amount,
        float $multiplier
    ): void {
        $stmt = $this->db->prepare("
            SELECT ledger_balance, status
            FROM savings_accounts
            WHERE member_id = :member
            FOR UPDATE
        ");

        $stmt->execute(['member' => $memberId]);

        $account = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$account || $account['status'] !== 'ACTIVE') {
            throw new RuntimeException(
                'Member must have an active savings account.'
            );
        }

        $limit = (float) $account['ledger_balance'] * $multiplier;

        if ($amount > $limit) {
            throw new RuntimeException(
                'Approved amount exceeds the member borrowing limit of UGX ' .
                number_format($limit, 2)
            );
        }
    }

    public function addGuarantor(
        int $loanId,
        int $memberId,
        float $amount
    ): void {
        if ($memberId < 1 || $amount <= 0) {
            throw new RuntimeException(
                'Select a valid guarantor and guaranteed amount.'
            );
        }

        $stmt = $this->db->prepare("
            SELECT l.loan_id, l.borrower_id, l.approved_principal,
                   b.member_id borrower_member_id,
                   lp.max_guarantors, lp.requires_guarantors
            FROM loans l
            JOIN borrowers b ON b.borrower_id = l.borrower_id
            JOIN loan_products lp ON lp.loan_product_id = l.loan_product_id
            WHERE l.loan_id = :id
            FOR UPDATE
        ");

        $stmt->execute(['id' => $loanId]);

        $loan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$loan) {
            throw new RuntimeException('Loan account not found.');
        }

        if (
            $loan['borrower_member_id'] !== null &&
            (int) $loan['borrower_member_id'] === $memberId
        ) {
            throw new RuntimeException(
                'A borrower cannot guarantee their own loan.'
            );
        }

        $count = $this->db->prepare("
            SELECT COUNT(*) FROM loan_guarantors
            WHERE loan_id = :loan
              AND guarantee_status = 'ACTIVE'
        ");

        $count->execute(['loan' => $loanId]);

        if ((int) $count->fetchColumn() >= (int) $loan['max_guarantors']) {
            throw new RuntimeException(
                'The maximum number of guarantors has been reached.'
            );
        }

        $member = $this->db->prepare("
            SELECT member_id FROM members
            WHERE member_id = :member
              AND status = 'ACTIVE'
        ");

        $member->execute(['member' => $memberId]);

        if (!$member->fetchColumn()) {
            throw new RuntimeException(
                'Guarantor must be an active SACCO member.'
            );
        }

        $already = $this->db->prepare("
            SELECT loan_guarantor_id FROM loan_guarantors
            WHERE loan_id = :loan
              AND guarantor_member_id = :member
        ");

        $already->execute([
            'loan' => $loanId,
            'member' => $memberId
        ]);

        if ($already->fetchColumn()) {
            throw new RuntimeException(
                'This member is already listed as a guarantor.'
            );
        }

        $stmt = $this->db->prepare("
            INSERT INTO loan_guarantors (
                loan_id,
                guarantor_member_id,
                guaranteed_amount,
                consent_status,
                verification_status,
                guarantee_status
            ) VALUES (
                :loan,
                :member,
                :amount,
                'CONSENTED',
                'PENDING',
                'ACTIVE'
            )
        ");

        $stmt->execute([
            'loan' => $loanId,
            'member' => $memberId,
            'amount' => $amount
        ]);
    }

    public function verifyGuarantor(int $guarantorId, int $userId): void
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                SELECT g.*, m.status member_status,
                       sa.savings_account_id, sa.ledger_balance,
                       sa.reserved_balance, sa.minimum_balance,
                       sa.available_balance, sa.status account_status
                FROM loan_guarantors g
                JOIN members m ON m.member_id = g.guarantor_member_id
                JOIN savings_accounts sa ON sa.member_id = m.member_id
                WHERE g.loan_guarantor_id = :id
                FOR UPDATE
            ");

            $stmt->execute(['id' => $guarantorId]);

            $g = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$g) {
                throw new RuntimeException(
                    'Guarantor or savings account not found.'
                );
            }

            if ($g['consent_status'] !== 'CONSENTED') {
                throw new RuntimeException(
                    'Guarantor consent must be confirmed first.'
                );
            }

            if (
                $g['member_status'] !== 'ACTIVE' ||
                $g['account_status'] !== 'ACTIVE'
            ) {
                throw new RuntimeException(
                    'Guarantor must have active membership and savings.'
                );
            }

            if ($g['verification_status'] === 'VERIFIED') {
                throw new RuntimeException(
                    'This guarantor has already been verified.'
                );
            }

            $activeCount = $this->db->prepare("
                SELECT COUNT(*) FROM loan_guarantors
                WHERE guarantor_member_id = :member
                  AND guarantee_status = 'ACTIVE'
                  AND verification_status = 'VERIFIED'
            ");

            $activeCount->execute([
                'member' => $g['guarantor_member_id']
            ]);

            if ((int) $activeCount->fetchColumn() >= 2) {
                throw new RuntimeException(
                    'This member already guarantees two active loans.'
                );
            }

            $availableForGuarantee =
                (float) $g['ledger_balance']
                - (float) $g['reserved_balance']
                - (float) $g['minimum_balance'];

            if ((float) $g['guaranteed_amount'] > $availableForGuarantee) {
                throw new RuntimeException(
                    'Insufficient unreserved savings after protecting the minimum balance. ' .
                    'Available for guarantee: UGX ' .
                    number_format(max(0, $availableForGuarantee), 2)
                );
            }

            $before = (float) $g['reserved_balance'];
            $amount = (float) $g['guaranteed_amount'];
            $after = $before + $amount;

            $update = $this->db->prepare("
                UPDATE savings_accounts
                SET reserved_balance = :balance
                WHERE savings_account_id = :account
            ");

            $update->execute([
                'balance' => $after,
                'account' => $g['savings_account_id']
            ]);

            $update = $this->db->prepare("
                UPDATE loan_guarantors
                SET reserved_amount = guaranteed_amount,
                    verification_status = 'VERIFIED',
                    verified_by = :user,
                    verified_at = NOW()
                WHERE loan_guarantor_id = :id
            ");

            $update->execute([
                'user' => $userId,
                'id' => $guarantorId
            ]);

            $event = $this->db->prepare("
                INSERT INTO guarantee_reservation_events (
                    loan_guarantor_id,
                    savings_account_id,
                    event_type,
                    amount,
                    balance_before,
                    balance_after,
                    reason,
                    performed_by
                ) VALUES (
                    :guarantor,
                    :account,
                    'RESERVE',
                    :amount,
                    :before,
                    :after,
                    :reason,
                    :user
                )
            ");

            $event->execute([
                'guarantor' => $guarantorId,
                'account' => $g['savings_account_id'],
                'amount' => $amount,
                'before' => $before,
                'after' => $after,
                'reason' => 'Loan guarantee reservation',
                'user' => $userId
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    public function addSecurity(
        int $loanId,
        string $type,
        string $description,
        string $owner,
        float $value,
        string $location,
        string $reference
    ): void {
        $types = [
            'LAND_TITLE',
            'HOUSEHOLD_PROPERTY',
            'BUSINESS_ASSET'
        ];

        if (!in_array($type, $types, true)) {
            throw new RuntimeException('Select a valid security type.');
        }

        if ($description === '' || $owner === '' || $value < 0) {
            throw new RuntimeException(
                'Enter the security description, owner and valid value.'
            );
        }

        $loan = $this->db->prepare("
            SELECT loan_id FROM loans WHERE loan_id = :id
        ");

        $loan->execute(['id' => $loanId]);

        if (!$loan->fetchColumn()) {
            throw new RuntimeException('Loan account not found.');
        }

        $stmt = $this->db->prepare("
            INSERT INTO loan_securities (
                loan_id,
                security_type,
                description,
                owner_name,
                estimated_value,
                location_description,
                identification_reference,
                security_status
            ) VALUES (
                :loan,
                :type,
                :description,
                :owner,
                :value,
                :location,
                :reference,
                'PLEDGED'
            )
        ");

        $stmt->execute([
            'loan' => $loanId,
            'type' => $type,
            'description' => $description,
            'owner' => $owner,
            'value' => $value,
            'location' => $location !== '' ? $location : null,
            'reference' => $reference !== '' ? $reference : null
        ]);
    }

    public function verifySecurity(
        int $securityId,
        int $userId,
        string $notes
    ): void {
        $stmt = $this->db->prepare("
            UPDATE loan_securities
            SET ownership_verified = 1,
                security_status = 'VERIFIED',
                verification_notes = :notes,
                verified_by = :user,
                verified_at = NOW()
            WHERE loan_security_id = :id
              AND security_status = 'PLEDGED'
        ");

        $stmt->execute([
            'notes' => $notes !== '' ? $notes : null,
            'user' => $userId,
            'id' => $securityId
        ]);

        if ($stmt->rowCount() < 1) {
            throw new RuntimeException(
                'Security not found or already processed.'
            );
        }
    }

    public function disburse(
        int $loanId,
        float $amount,
        string $date,
        string $method,
        string $destination,
        string $notes,
        int $userId
    ): int {
        $methods = [
            'CASH',
            'BANK_TRANSFER',
            'MOBILE_MONEY',
            'CHEQUE',
            'OTHER'
        ];

        if ($amount <= 0 || !in_array($method, $methods, true)) {
            throw new RuntimeException(
                'Enter a valid disbursement amount and payment method.'
            );
        }

        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (!$d || $d->format('Y-m-d') !== $date || $date > date('Y-m-d')) {
            throw new RuntimeException('Enter a valid disbursement date.');
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                SELECT l.*, la.application_status,
                       lp.requires_guarantors, lp.min_guarantors,
                       lp.requires_security
                FROM loans l
                JOIN loan_applications la
                    ON la.loan_application_id = l.loan_application_id
                JOIN loan_products lp
                    ON lp.loan_product_id = l.loan_product_id
                WHERE l.loan_id = :id
                FOR UPDATE
            ");

            $stmt->execute(['id' => $loanId]);

            $loan = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$loan) {
                throw new RuntimeException('Loan account not found.');
            }

            if (!in_array(
                $loan['loan_status'],
                ['APPROVED', 'PARTIALLY_DISBURSED', 'ACTIVE'],
                true
            )) {
                throw new RuntimeException(
                    'This loan is not available for disbursement.'
                );
            }

            $remaining =
                (float) $loan['approved_principal'] -
                (float) $loan['total_disbursed'];

            if ($amount > $remaining) {
                throw new RuntimeException(
                    'Amount exceeds the remaining approved balance of UGX ' .
                    number_format($remaining, 2)
                );
            }

            if ((int) $loan['requires_guarantors'] === 1) {
                $g = $this->db->prepare("
                    SELECT COUNT(*) FROM loan_guarantors
                    WHERE loan_id = :loan
                      AND verification_status = 'VERIFIED'
                      AND consent_status = 'CONSENTED'
                      AND guarantee_status = 'ACTIVE'
                ");

                $g->execute(['loan' => $loanId]);

                if ((int) $g->fetchColumn() < (int) $loan['min_guarantors']) {
                    throw new RuntimeException(
                        'Required guarantors have not all been verified.'
                    );
                }
            }

            if ((int) $loan['requires_security'] === 1) {
                $s = $this->db->prepare("
                    SELECT COUNT(*) FROM loan_securities
                    WHERE loan_id = :loan
                      AND security_status = 'VERIFIED'
                      AND ownership_verified = 1
                ");

                $s->execute(['loan' => $loanId]);

                if ((int) $s->fetchColumn() < 1) {
                    throw new RuntimeException(
                        'At least one verified security is required.'
                    );
                }
            }

            $ref = 'LBD-' . date('Ymd') . '-' .
                strtoupper(bin2hex(random_bytes(3)));

            $tx = $this->db->prepare("
                INSERT INTO financial_transactions (
                    transaction_reference,
                    transaction_type,
                    borrower_id,
                    amount,
                    payment_method,
                    external_reference,
                    transaction_date,
                    description,
                    status,
                    processed_by,
                    approved_by,
                    posted_at
                ) VALUES (
                    :reference,
                    'LOAN_DISBURSEMENT',
                    :borrower,
                    :amount,
                    :method,
                    :external,
                    :date,
                    :description,
                    'POSTED',
                    :user,
                    :user2,
                    NOW()
                )
            ");

            $tx->execute([
                'reference' => $ref,
                'borrower' => $loan['borrower_id'],
                'amount' => $amount,
                'method' => $method,
                'external' => $destination !== '' ? $destination : null,
                'date' => $date . ' 00:00:00',
                'description' => 'Loan disbursement ' . $loan['loan_number'],
                'user' => $userId,
                'user2' => $userId
            ]);

            $transactionId = (int) $this->db->lastInsertId();

            if ($method === 'CASH') {
                $this->recordSharedDrawerMovement(
                    $transactionId,
                    $userId,
                    'CASH_OUT',
                    $amount,
                    'Loan disbursement - ' . $loan['loan_number']
                );
            }

            $insert = $this->db->prepare("
                INSERT INTO loan_disbursements (
                    loan_id,
                    financial_transaction_id,
                    disbursement_reference,
                    amount,
                    disbursement_date,
                    payment_method,
                    destination_reference,
                    disbursed_by,
                    approved_by,
                    status,
                    notes
                ) VALUES (
                    :loan,
                    :transaction,
                    :reference,
                    :amount,
                    :date,
                    :method,
                    :destination,
                    :user,
                    :approver,
                    'POSTED',
                    :notes
                )
            ");

            $insert->execute([
                'loan' => $loanId,
                'transaction' => $transactionId,
                'reference' => $ref,
                'amount' => $amount,
                'date' => $date,
                'method' => $method,
                'destination' => $destination !== '' ? $destination : null,
                'user' => $userId,
                'approver' => $userId,
                'notes' => $notes !== '' ? $notes : null
            ]);

            $disbursementId = (int) $this->db->lastInsertId();

            $nextDate = $this->nextAnniversary($date);

            $balance = $this->db->prepare("
                INSERT INTO loan_disbursement_balances (
                    loan_disbursement_id,
                    loan_id,
                    original_principal,
                    outstanding_principal,
                    first_interest_date,
                    next_interest_date,
                    status
                ) VALUES (
                    :disbursement,
                    :loan,
                    :original_amount,
                    :outstanding_amount,
                    :first_date,
                    :next_date,
                    'ACTIVE'
                )
            ");

            $balance->execute([
                'disbursement' => $disbursementId,
                'loan' => $loanId,
                'original_amount' => $amount,
                'outstanding_amount' => $amount,
                'first_date' => $date,
                'next_date' => $nextDate
            ]);

            $newTotal = (float) $loan['total_disbursed'] + $amount;

            $newStatus = $newTotal >= (float) $loan['approved_principal']
                ? 'ACTIVE'
                : 'PARTIALLY_DISBURSED';

            $update = $this->db->prepare("
                UPDATE loans
                SET total_disbursed = :total,
                    outstanding_principal = outstanding_principal + :amount,
                    first_disbursement_date = COALESCE(first_disbursement_date, :date),
                    next_interest_date = CASE
                        WHEN next_interest_date IS NULL
                             OR next_interest_date > :next
                        THEN :next2
                        ELSE next_interest_date
                    END,
                    maturity_date = DATE_ADD(
                        COALESCE(first_disbursement_date, :date2),
                        INTERVAL term_months MONTH
                    ),
                    loan_status = :status
                WHERE loan_id = :loan
            ");

            $update->execute([
                'total' => $newTotal,
                'amount' => $amount,
                'date' => $date,
                'next' => $nextDate,
                'next2' => $nextDate,
                'date2' => $date,
                'status' => $newStatus,
                'loan' => $loanId
            ]);

            $this->db->prepare("
                UPDATE loan_applications
                SET application_status = 'CONVERTED'
                WHERE loan_application_id = :id
            ")->execute([
                'id' => $loan['loan_application_id']
            ]);

            $this->rebuildSchedule($loanId);

            $this->db->commit();

            return $disbursementId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    private function rebuildSchedule(int $loanId): void
    {
        $loanStmt = $this->db->prepare("
            SELECT * FROM loans WHERE loan_id = :id
        ");

        $loanStmt->execute(['id' => $loanId]);

        $loan = $loanStmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$loan ||
            $loan['repayment_method'] !== 'SCHEDULED_EQUAL_INSTALLMENTS'
        ) {
            return;
        }

        $paid = $this->db->prepare("
            SELECT COUNT(*) FROM loan_schedules
            WHERE loan_id = :loan
              AND (principal_paid > 0 OR interest_paid > 0)
        ");

        $paid->execute(['loan' => $loanId]);

        if ((int) $paid->fetchColumn() > 0) {
            return;
        }

        $this->db->prepare("
            DELETE FROM loan_schedules WHERE loan_id = :id
        ")->execute(['id' => $loanId]);

        $principal = (float) $loan['total_disbursed'];

        if ($principal <= 0) {
            return;
        }

        $term = (int) $loan['term_months'];
        $monthlyPrincipal = round($principal / $term, 2);
        $opening = $principal;
        $firstDate = $loan['first_disbursement_date'];

        for ($i = 1; $i <= $term; $i++) {
            $principalDue = $i === $term
                ? $opening
                : min($monthlyPrincipal, $opening);

            $interestDue = round(
                $opening * ((float) $loan['interest_rate_monthly'] / 100),
                2
            );

            $dueDate = $this->addMonths($firstDate, $i);

            $insert = $this->db->prepare("
                INSERT INTO loan_schedules (
                    loan_id,
                    installment_number,
                    due_date,
                    opening_principal,
                    principal_due,
                    interest_due,
                    total_due
                ) VALUES (
                    :loan,
                    :number,
                    :due,
                    :opening,
                    :principal,
                    :interest,
                    :total
                )
            ");

            $insert->execute([
                'loan' => $loanId,
                'number' => $i,
                'due' => $dueDate,
                'opening' => $opening,
                'principal' => $principalDue,
                'interest' => $interestDue,
                'total' => $principalDue + $interestDue
            ]);

            $opening -= $principalDue;
        }
    }

    private function nextAnniversary(string $date): string
    {
        return $this->addMonths($date, 1);
    }

    private function addMonths(string $date, int $months): string
    {
        $base = new DateTimeImmutable($date);
        $day = (int) $base->format('d');

        $target = $base
            ->modify('first day of this month')
            ->modify("+{$months} months");

        $lastDay = (int) $target->format('t');

        return $target->setDate(
            (int) $target->format('Y'),
            (int) $target->format('m'),
            min($day, $lastDay)
        )->format('Y-m-d');
    }

    private function recordSharedDrawerMovement(
        int $financialTransactionId,
        int $userId,
        string $movementType,
        float $amount,
        string $description
    ): void {
        $stmt = $this->db->query("
            SELECT cash_account_id
            FROM cash_sessions
            WHERE status = 'OPEN'
            ORDER BY cash_session_id DESC
            LIMIT 1
            FOR UPDATE
        ");

        $cashAccountId = $stmt->fetchColumn();

        if (!$cashAccountId) {
            throw new RuntimeException(
                'The shared cash drawer is not open. Open the cash drawer before making a cash disbursement.'
            );
        }

        $cashManagement = new CashManagementService($this->db);

        $cashManagement->recordCashMovement(
            (int) $cashAccountId,
            $financialTransactionId,
            $userId,
            $movementType,
            $amount,
            $description
        );
    }

    private function assertLoanOfficer(int $userId): void
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM user_roles ur
            INNER JOIN roles r
                ON r.role_id = ur.role_id
            WHERE ur.user_id = :user_id
              AND r.role_name IN (
                  'Loan Officer',
                  'System Administrator'
              )
        ");

        $stmt->execute([
            'user_id' => $userId
        ]);

        if ((int) $stmt->fetchColumn() < 1) {
            throw new RuntimeException(
                'You are not authorized to approve or reject loan applications.'
            );
        }
    }

    public function getGuarantors(int $loanId): array
    {
        $stmt = $this->db->prepare("
            SELECT g.*,
                   CONCAT_WS(' ', m.first_name, m.middle_name, m.last_name) guarantor_name,
                   m.membership_number,
                   m.phone
            FROM loan_guarantors g
            JOIN members m ON m.member_id = g.guarantor_member_id
            WHERE g.loan_id = :loan
            ORDER BY g.created_at
        ");

        $stmt->execute(['loan' => $loanId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSecurities(int $loanId): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM loan_securities
            WHERE loan_id = :loan
            ORDER BY created_at DESC
        ");

        $stmt->execute(['loan' => $loanId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDisbursements(int $loanId): array
    {
        $stmt = $this->db->prepare("
            SELECT d.*, u.full_name disbursed_by_name
            FROM loan_disbursements d
            JOIN users u ON u.user_id = d.disbursed_by
            WHERE d.loan_id = :loan
            ORDER BY d.disbursement_date DESC,
                     d.loan_disbursement_id DESC
        ");

        $stmt->execute(['loan' => $loanId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSchedules(int $loanId): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM loan_schedules
            WHERE loan_id = :loan
            ORDER BY installment_number
        ");

        $stmt->execute(['loan' => $loanId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getApprovals(int $applicationId): array
    {
        $stmt = $this->db->prepare("
            SELECT a.*, u.full_name decided_by_name
            FROM loan_approvals a
            JOIN users u ON u.user_id = a.decided_by
            WHERE a.loan_application_id = :id
            ORDER BY a.decided_at DESC
        ");

        $stmt->execute(['id' => $applicationId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getEligibleGuarantors(): array
    {
        return $this->db->query("
            SELECT m.member_id,
                   m.membership_number,
                   CONCAT_WS(' ', m.first_name, m.middle_name, m.last_name) full_name,
                   m.phone,
                   sa.available_balance,
                   sa.minimum_balance
            FROM members m
            JOIN savings_accounts sa ON sa.member_id = m.member_id
            WHERE m.status = 'ACTIVE'
              AND sa.status = 'ACTIVE'
            ORDER BY m.first_name, m.last_name
        ")->fetchAll(PDO::FETCH_ASSOC);
    }
}
