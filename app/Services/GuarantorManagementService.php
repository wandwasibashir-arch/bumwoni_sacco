<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use PDO;
use RuntimeException;
use InvalidArgumentException;
use Throwable;

final class GuarantorManagementService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * List guarantees with loan and member information.
     */
    public function getAll(
        string $search = '',
        string $status = '',
        int $loanId = 0
    ): array {
        $sql = "
            SELECT
                lg.*,

                m.member_id,
                m.membership_number,
                m.first_name,
                m.middle_name,
                m.last_name,
                m.phone,
                m.email,
                m.status AS member_status,

                TRIM(CONCAT_WS(' ',
                    NULLIF(m.first_name, ''),
                    NULLIF(m.middle_name, ''),
                    NULLIF(m.last_name, '')
                )) AS guarantor_name,

                l.loan_number,
                l.loan_status,
                l.approved_principal,
                l.outstanding_principal,
                l.accrued_interest,

                sa.savings_account_id,
                sa.account_number,
                sa.ledger_balance,
                sa.reserved_balance,
                sa.available_balance

            FROM loan_guarantors lg

            INNER JOIN members m
                ON m.member_id = lg.guarantor_member_id

            INNER JOIN loans l
                ON l.loan_id = lg.loan_id

            LEFT JOIN savings_accounts sa
                ON sa.member_id = lg.guarantor_member_id

            WHERE 1 = 1
        ";

        $params = [];

        if (trim($search) !== '') {
            $sql .= "
                AND (
                    m.membership_number LIKE :search1
                    OR m.first_name LIKE :search2
                    OR m.middle_name LIKE :search3
                    OR m.last_name LIKE :search4
                    OR m.phone LIKE :search5
                    OR l.loan_number LIKE :search6
                    OR CONCAT_WS(' ',
                        m.first_name,
                        m.middle_name,
                        m.last_name
                    ) LIKE :search7
                )
            ";

            $term = '%' . trim($search) . '%';

            $params['search1'] = $term;
            $params['search2'] = $term;
            $params['search3'] = $term;
            $params['search4'] = $term;
            $params['search5'] = $term;
            $params['search6'] = $term;
            $params['search7'] = $term;
        }

        if ($status !== '') {
            $allowed = [
                'ACTIVE',
                'RELEASED',
                'CALLED',
                'CANCELLED'
            ];

            if (in_array($status, $allowed, true)) {
                $sql .= " AND lg.guarantee_status = :status";
                $params['status'] = $status;
            }
        }

        if ($loanId > 0) {
            $sql .= " AND lg.loan_id = :loan_id";
            $params['loan_id'] = $loanId;
        }

        $sql .= "
            ORDER BY
                lg.created_at DESC,
                lg.loan_guarantor_id DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get one guarantee.
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                lg.*,

                m.member_id,
                m.membership_number,
                m.first_name,
                m.middle_name,
                m.last_name,
                m.phone,
                m.email,
                m.status AS member_status,

                TRIM(CONCAT_WS(' ',
                    NULLIF(m.first_name, ''),
                    NULLIF(m.middle_name, ''),
                    NULLIF(m.last_name, '')
                )) AS guarantor_name,

                l.loan_number,
                l.borrower_id,
                l.loan_status,
                l.approved_principal,
                l.outstanding_principal,
                l.accrued_interest,

                sa.savings_account_id,
                sa.account_number,
                sa.ledger_balance,
                sa.reserved_balance,
                sa.available_balance

            FROM loan_guarantors lg

            INNER JOIN members m
                ON m.member_id = lg.guarantor_member_id

            INNER JOIN loans l
                ON l.loan_id = lg.loan_id

            LEFT JOIN savings_accounts sa
                ON sa.member_id = lg.guarantor_member_id

            WHERE lg.loan_guarantor_id = :id
            LIMIT 1
        ");

        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $row['reservation_events'] = $this->getReservationEvents($id);

        return $row;
    }

    /**
     * Get available active loans.
     */
    public function getLoans(): array
    {
        $stmt = $this->db->query("
            SELECT
                loan_id,
                loan_number,
                borrower_id,
                approved_principal,
                outstanding_principal,
                loan_status
            FROM loans
            WHERE loan_status IN (
                'APPROVED',
                'PARTIALLY_DISBURSED',
                'ACTIVE',
                'OVERDUE'
            )
            ORDER BY created_at DESC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get eligible members.
     */
    public function getEligibleMembers(): array
    {
        $stmt = $this->db->query("
            SELECT
                m.member_id,
                m.membership_number,
                m.first_name,
                m.middle_name,
                m.last_name,
                m.phone,

                TRIM(CONCAT_WS(' ',
                    NULLIF(m.first_name, ''),
                    NULLIF(m.middle_name, ''),
                    NULLIF(m.last_name, '')
                )) AS guarantor_name,

                sa.savings_account_id,
                sa.account_number,
                sa.ledger_balance,
                sa.reserved_balance,
                sa.available_balance

            FROM members m

            LEFT JOIN savings_accounts sa
                ON sa.member_id = m.member_id

            WHERE m.status = 'ACTIVE'

            ORDER BY m.first_name, m.last_name
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create a guarantee against an existing loan.
     */
    public function create(
        array $data,
        int $performedBy
    ): int {
        $loanId = (int) ($data['loan_id'] ?? 0);
        $memberId = (int) ($data['guarantor_member_id'] ?? 0);
        $amount = (float) ($data['guaranteed_amount'] ?? 0);

        if ($loanId <= 0 || $memberId <= 0 || $amount <= 0) {
            throw new InvalidArgumentException(
                'Select a valid loan, guarantor and guarantee amount.'
            );
        }

        $this->db->beginTransaction();

        try {
            $loanStmt = $this->db->prepare("
                SELECT *
                FROM loans
                WHERE loan_id = :id
                FOR UPDATE
            ");

            $loanStmt->execute(['id' => $loanId]);
            $loan = $loanStmt->fetch(PDO::FETCH_ASSOC);

            if (!$loan) {
                throw new RuntimeException('Selected loan was not found.');
            }

            if (!in_array(
                $loan['loan_status'],
                ['APPROVED', 'PARTIALLY_DISBURSED', 'ACTIVE', 'OVERDUE'],
                true
            )) {
                throw new RuntimeException(
                    'A guarantee cannot be added to this loan status.'
                );
            }

            if ($amount > (float) $loan['approved_principal']) {
                throw new InvalidArgumentException(
                    'The guarantee cannot exceed the approved loan principal.'
                );
            }

            $memberStmt = $this->db->prepare("
                SELECT member_id, status
                FROM members
                WHERE member_id = :id
                FOR UPDATE
            ");

            $memberStmt->execute(['id' => $memberId]);
            $member = $memberStmt->fetch(PDO::FETCH_ASSOC);

            if (!$member || $member['status'] !== 'ACTIVE') {
                throw new RuntimeException(
                    'Only active SACCO members can act as guarantors.'
                );
            }

            $existingStmt = $this->db->prepare("
                SELECT loan_guarantor_id
                FROM loan_guarantors
                WHERE loan_id = :loan_id
                  AND guarantor_member_id = :member_id
                LIMIT 1
            ");

            $existingStmt->execute([
                'loan_id' => $loanId,
                'member_id' => $memberId
            ]);

            if ($existingStmt->fetch()) {
                throw new RuntimeException(
                    'This member is already recorded as a guarantor for this loan.'
                );
            }

            $stmt = $this->db->prepare("
                INSERT INTO loan_guarantors (
                    loan_id,
                    guarantor_member_id,
                    guaranteed_amount,
                    consent_status,
                    verification_status,
                    reserved_amount,
                    guarantee_status
                ) VALUES (
                    :loan_id,
                    :member_id,
                    :amount,
                    'PENDING',
                    'PENDING',
                    0.00,
                    'ACTIVE'
                )
            ");

            $stmt->execute([
                'loan_id' => $loanId,
                'member_id' => $memberId,
                'amount' => number_format($amount, 2, '.', '')
            ]);

            $id = (int) $this->db->lastInsertId();

            $this->db->commit();

            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Record consent.
     */
    public function updateConsent(
        int $id,
        string $consent
    ): void {
        if (!in_array(
            $consent,
            ['CONSENTED', 'DECLINED', 'WITHDRAWN'],
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid guarantor consent status.'
            );
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                SELECT *
                FROM loan_guarantors
                WHERE loan_guarantor_id = :id
                FOR UPDATE
            ");

            $stmt->execute(['id' => $id]);
            $guarantee = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$guarantee) {
                throw new RuntimeException('Guarantee record not found.');
            }

            if ($guarantee['guarantee_status'] !== 'ACTIVE') {
                throw new RuntimeException(
                    'This guarantee is no longer active.'
                );
            }

            if (
                $guarantee['consent_status'] === 'CONSENTED'
                && $consent !== 'CONSENTED'
                && (float) $guarantee['reserved_amount'] > 0
            ) {
                throw new RuntimeException(
                    'Release the reserved amount before changing consent.'
                );
            }

            $update = $this->db->prepare("
                UPDATE loan_guarantors
                SET consent_status = :consent
                WHERE loan_guarantor_id = :id
            ");

            $update->execute([
                'consent' => $consent,
                'id' => $id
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
     * Verify a guarantee.
     */
    public function verify(
        int $id,
        int $verifiedBy,
        string $decision
    ): void {
        if (!in_array($decision, ['VERIFIED', 'REJECTED'], true)) {
            throw new InvalidArgumentException(
                'Invalid verification decision.'
            );
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                SELECT *
                FROM loan_guarantors
                WHERE loan_guarantor_id = :id
                FOR UPDATE
            ");

            $stmt->execute(['id' => $id]);
            $guarantee = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$guarantee) {
                throw new RuntimeException('Guarantee record not found.');
            }

            if ($guarantee['guarantee_status'] !== 'ACTIVE') {
                throw new RuntimeException(
                    'Only active guarantees can be verified.'
                );
            }

            if (
                $decision === 'VERIFIED'
                && $guarantee['consent_status'] !== 'CONSENTED'
            ) {
                throw new RuntimeException(
                    'The guarantor must consent before verification.'
                );
            }

            if (
                $decision === 'REJECTED'
                && (float) $guarantee['reserved_amount'] > 0
            ) {
                throw new RuntimeException(
                    'Release the reservation before rejecting this guarantee.'
                );
            }

            $update = $this->db->prepare("
                UPDATE loan_guarantors
                SET
                    verification_status = :decision,
                    verified_by = :user_id,
                    verified_at = CURRENT_TIMESTAMP
                WHERE loan_guarantor_id = :id
            ");

            $update->execute([
                'decision' => $decision,
                'user_id' => $verifiedBy,
                'id' => $id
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
     * Reserve savings against an approved guarantee.
     */
    public function reserveSavings(
        int $guaranteeId,
        int $savingsAccountId,
        float $amount,
        int $performedBy,
        string $reason = ''
    ): void {
        if ($amount <= 0) {
            throw new InvalidArgumentException(
                'Reservation amount must be greater than zero.'
            );
        }

        $this->db->beginTransaction();

        try {
            $guaranteeStmt = $this->db->prepare("
                SELECT *
                FROM loan_guarantors
                WHERE loan_guarantor_id = :id
                FOR UPDATE
            ");

            $guaranteeStmt->execute(['id' => $guaranteeId]);
            $guarantee = $guaranteeStmt->fetch(PDO::FETCH_ASSOC);

            if (!$guarantee) {
                throw new RuntimeException('Guarantee not found.');
            }

            if (
                $guarantee['consent_status'] !== 'CONSENTED'
                || $guarantee['verification_status'] !== 'VERIFIED'
                || $guarantee['guarantee_status'] !== 'ACTIVE'
            ) {
                throw new RuntimeException(
                    'Only consented, verified and active guarantees can reserve savings.'
                );
            }

            $accountStmt = $this->db->prepare("
                SELECT *
                FROM savings_accounts
                WHERE savings_account_id = :account_id
                FOR UPDATE
            ");

            $accountStmt->execute([
                'account_id' => $savingsAccountId
            ]);

            $account = $accountStmt->fetch(PDO::FETCH_ASSOC);

            if (!$account) {
                throw new RuntimeException('Savings account not found.');
            }

            if (
                (int) $account['member_id']
                !== (int) $guarantee['guarantor_member_id']
            ) {
                throw new RuntimeException(
                    'The savings account does not belong to this guarantor.'
                );
            }

            if ($account['status'] !== 'ACTIVE') {
                throw new RuntimeException(
                    'Only active savings accounts can be used for reservations.'
                );
            }

            $currentReserved = (float) $account['reserved_balance'];
            $ledger = (float) $account['ledger_balance'];
            $minimum = (float) $account['minimum_balance'];

            $availableForReservation = max(
                0,
                $ledger - $currentReserved - $minimum
            );

            if ($amount > $availableForReservation) {
                throw new RuntimeException(
                    'Insufficient savings available for this reservation.'
                );
            }

            $newReserved = $currentReserved + $amount;

            $newGuaranteeReserved =
                (float) $guarantee['reserved_amount'] + $amount;

            if (
                $newGuaranteeReserved >
                (float) $guarantee['guaranteed_amount']
            ) {
                throw new RuntimeException(
                    'Reservation cannot exceed the guaranteed amount.'
                );
            }

            $accountUpdate = $this->db->prepare("
                UPDATE savings_accounts
                SET reserved_balance = :reserved
                WHERE savings_account_id = :id
            ");

            $accountUpdate->execute([
                'reserved' => number_format($newReserved, 2, '.', ''),
                'id' => $savingsAccountId
            ]);

            $guaranteeUpdate = $this->db->prepare("
                UPDATE loan_guarantors
                SET reserved_amount = :reserved
                WHERE loan_guarantor_id = :id
            ");

            $guaranteeUpdate->execute([
                'reserved' => number_format(
                    $newGuaranteeReserved,
                    2,
                    '.',
                    ''
                ),
                'id' => $guaranteeId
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
                    :guarantee_id,
                    :account_id,
                    :event_type,
                    :amount,
                    :before_balance,
                    :after_balance,
                    :reason,
                    :performed_by
                )
            ");

            $event->execute([
                'guarantee_id' => $guaranteeId,
                'account_id' => $savingsAccountId,
                'event_type' => $currentReserved > 0
                    ? 'INCREASE'
                    : 'RESERVE',
                'amount' => number_format($amount, 2, '.', ''),
                'before_balance' => number_format(
                    $currentReserved,
                    2,
                    '.',
                    ''
                ),
                'after_balance' => number_format(
                    $newReserved,
                    2,
                    '.',
                    ''
                ),
                'reason' => trim($reason) !== ''
                    ? trim($reason)
                    : 'Guarantor savings reservation',
                'performed_by' => $performedBy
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
     * Release all or part of a reservation.
     */
    public function releaseSavings(
        int $guaranteeId,
        float $amount,
        int $performedBy,
        string $reason = ''
    ): void {
        if ($amount <= 0) {
            throw new InvalidArgumentException(
                'Release amount must be greater than zero.'
            );
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                SELECT *
                FROM loan_guarantors
                WHERE loan_guarantor_id = :id
                FOR UPDATE
            ");

            $stmt->execute(['id' => $guaranteeId]);
            $guarantee = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$guarantee) {
                throw new RuntimeException('Guarantee not found.');
            }

            $reserved = (float) $guarantee['reserved_amount'];

            if ($amount > $reserved) {
                throw new RuntimeException(
                    'Release amount exceeds the reserved amount.'
                );
            }

            /*
             * Lock and retrieve the reservation event history.
             * This avoids relying on FOR UPDATE with GROUP BY/HAVING.
             */
            $eventsStmt = $this->db->prepare("
                SELECT
                    savings_account_id,
                    event_type,
                    amount
                FROM guarantee_reservation_events
                WHERE loan_guarantor_id = :id
                ORDER BY
                    savings_account_id,
                    guarantee_reservation_event_id
                FOR UPDATE
            ");

            $eventsStmt->execute(['id' => $guaranteeId]);

            $accountBalances = [];

            foreach ($eventsStmt->fetchAll(PDO::FETCH_ASSOC) as $eventRow) {
                $accountId = (int) $eventRow['savings_account_id'];

                if (!isset($accountBalances[$accountId])) {
                    $accountBalances[$accountId] = 0.0;
                }

                $eventAmount = (float) $eventRow['amount'];

                if (in_array(
                    $eventRow['event_type'],
                    ['RESERVE', 'INCREASE'],
                    true
                )) {
                    $accountBalances[$accountId] += $eventAmount;
                } elseif (in_array(
                    $eventRow['event_type'],
                    ['PARTIAL_RELEASE', 'FULL_RELEASE'],
                    true
                )) {
                    $accountBalances[$accountId] -= $eventAmount;
                }
            }

            $accountBalances = array_filter(
                $accountBalances,
                static fn(float $balance): bool => $balance > 0.0001
            );

            ksort($accountBalances);

            $remaining = $amount;
            $releasedTotal = 0.0;

            foreach ($accountBalances as $accountId => $accountReserved) {
                if ($remaining <= 0.0001) {
                    break;
                }

                $release = min($remaining, $accountReserved);

                $accountStmt = $this->db->prepare("
                    SELECT reserved_balance
                    FROM savings_accounts
                    WHERE savings_account_id = :id
                    FOR UPDATE
                ");

                $accountStmt->execute(['id' => $accountId]);
                $account = $accountStmt->fetch(PDO::FETCH_ASSOC);

                if (!$account) {
                    throw new RuntimeException(
                        'A reserved savings account could not be found.'
                    );
                }

                $before = (float) $account['reserved_balance'];

                if ($release > $before) {
                    throw new RuntimeException(
                        'The savings reservation ledger does not match the account balance.'
                    );
                }

                $after = $before - $release;

                $updateAccount = $this->db->prepare("
                    UPDATE savings_accounts
                    SET reserved_balance = :balance
                    WHERE savings_account_id = :id
                ");

                $updateAccount->execute([
                    'balance' => number_format($after, 2, '.', ''),
                    'id' => $accountId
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
                        :guarantee_id,
                        :account_id,
                        :event_type,
                        :amount,
                        :before_balance,
                        :after_balance,
                        :reason,
                        :performed_by
                    )
                ");

                $event->execute([
                    'guarantee_id' => $guaranteeId,
                    'account_id' => $accountId,
                    'event_type' => $release >= $accountReserved
                        ? 'FULL_RELEASE'
                        : 'PARTIAL_RELEASE',
                    'amount' => number_format($release, 2, '.', ''),
                    'before_balance' => number_format(
                        $before,
                        2,
                        '.',
                        ''
                    ),
                    'after_balance' => number_format(
                        $after,
                        2,
                        '.',
                        ''
                    ),
                    'reason' => trim($reason) !== ''
                        ? trim($reason)
                        : 'Guarantor savings reservation release',
                    'performed_by' => $performedBy
                ]);

                $remaining -= $release;
                $releasedTotal += $release;
            }

            if (round($remaining, 2) !== 0.00) {
                throw new RuntimeException(
                    'The reservation event history is insufficient to release the requested amount.'
                );
            }

            $newReserved = $reserved - $releasedTotal;

            $updateGuarantee = $this->db->prepare("
                UPDATE loan_guarantors
                SET reserved_amount = :reserved
                WHERE loan_guarantor_id = :id
            ");

            $updateGuarantee->execute([
                'reserved' => number_format($newReserved, 2, '.', ''),
                'id' => $guaranteeId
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
     * Release a guarantee only after the loan is fully settled
     * or cancelled with no outstanding balances.
     */
    public function releaseGuarantee(
        int $id,
        int $performedBy
    ): void {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                SELECT
                    lg.*,
                    l.loan_status,
                    l.outstanding_principal,
                    l.accrued_interest
                FROM loan_guarantors lg
                INNER JOIN loans l
                    ON l.loan_id = lg.loan_id
                WHERE lg.loan_guarantor_id = :id
                FOR UPDATE
            ");

            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new RuntimeException('Guarantee not found.');
            }

            if ($row['guarantee_status'] === 'RELEASED') {
                throw new RuntimeException(
                    'This guarantee has already been released.'
                );
            }

            if ((float) $row['reserved_amount'] > 0) {
                throw new RuntimeException(
                    'Release the reserved savings before releasing the guarantee.'
                );
            }

            if (!in_array(
                $row['loan_status'],
                ['SETTLED', 'CANCELLED'],
                true
            )) {
                throw new RuntimeException(
                    'The guarantee can only be released after the loan is settled or cancelled.'
                );
            }

            if (
                (float) $row['outstanding_principal'] > 0.001
                || (float) $row['accrued_interest'] > 0.001
            ) {
                throw new RuntimeException(
                    'The loan still has outstanding principal or accrued interest.'
                );
            }

            $update = $this->db->prepare("
                UPDATE loan_guarantors
                SET guarantee_status = 'RELEASED'
                WHERE loan_guarantor_id = :id
            ");

            $update->execute(['id' => $id]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Reservation event history.
     */
    public function getReservationEvents(int $id): array
    {
        $stmt = $this->db->prepare("
            SELECT
                e.*,
                sa.account_number,
                u.full_name AS performed_by_name
            FROM guarantee_reservation_events e
            INNER JOIN savings_accounts sa
                ON sa.savings_account_id = e.savings_account_id
            LEFT JOIN users u
                ON u.user_id = e.performed_by
            WHERE e.loan_guarantor_id = :id
            ORDER BY
                e.created_at DESC,
                e.guarantee_reservation_event_id DESC
        ");

        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Summary cards.
     */
    public function getSummary(): array
    {
        $stmt = $this->db->query("
            SELECT
                COUNT(*) AS total_guarantees,

                SUM(
                    CASE
                        WHEN guarantee_status = 'ACTIVE'
                        THEN 1 ELSE 0
                    END
                ) AS active_guarantees,

                SUM(
                    CASE
                        WHEN consent_status = 'PENDING'
                        THEN 1 ELSE 0
                    END
                ) AS pending_consent,

                COALESCE(SUM(reserved_amount), 0) AS total_reserved

            FROM loan_guarantors
        ");

        $result = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total_guarantees' => (int) ($result['total_guarantees'] ?? 0),
            'active_guarantees' => (int) ($result['active_guarantees'] ?? 0),
            'pending_consent' => (int) ($result['pending_consent'] ?? 0),
            'total_reserved' => (float) ($result['total_reserved'] ?? 0)
        ];
    }
}
