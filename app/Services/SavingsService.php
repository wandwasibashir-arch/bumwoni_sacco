<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use PDO;
use Exception;
use RuntimeException;
use Throwable;

class SavingsService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function getAccounts(string $search = '', string $status = ''): array
    {
        $sql = "
            SELECT
                sa.*,
                m.membership_number,
                m.first_name,
                m.middle_name,
                m.last_name,
                m.phone
            FROM savings_accounts sa
            INNER JOIN members m ON m.member_id = sa.member_id
            WHERE 1 = 1
        ";

        $params = [];

        if ($search !== '') {
            $sql .= "
                AND (
                    sa.account_number LIKE :account_number
                    OR m.membership_number LIKE :membership_number
                    OR m.first_name LIKE :first_name
                    OR m.last_name LIKE :last_name
                    OR m.phone LIKE :phone
                )
            ";

            $value = '%' . $search . '%';

            $params = [
                'account_number' => $value,
                'membership_number' => $value,
                'first_name' => $value,
                'last_name' => $value,
                'phone' => $value,
            ];
        }

        if ($status !== '') {
            $sql .= " AND sa.status = :status";
            $params['status'] = $status;
        }

        $sql .= " ORDER BY sa.savings_account_id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retrieve active members who do not yet have savings accounts.
     */
    public function getMembersWithoutAccounts(): array
    {
        $stmt = $this->db->query("
            SELECT
                m.member_id,
                m.membership_number,
                m.first_name,
                m.middle_name,
                m.last_name,
                m.phone
            FROM members m
            LEFT JOIN savings_accounts sa ON sa.member_id = m.member_id
            WHERE m.status = 'ACTIVE'
              AND sa.savings_account_id IS NULL
            ORDER BY m.first_name, m.last_name
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create a savings account application.
     *
     * New accounts remain PENDING until approved by an authorized
     * SACCO Manager or System Administrator.
     */
    public function openAccount(int $memberId, string $openedDate): int
    {
        if ($memberId < 1 || $openedDate === '') {
            throw new Exception(
                'Select a member and provide the account opening date.'
            );
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $openedDate);

        if (!$date || $date->format('Y-m-d') !== $openedDate) {
            throw new Exception('Provide a valid account opening date.');
        }

        $this->db->beginTransaction();

        try {
            $memberStmt = $this->db->prepare("
                SELECT member_id, status
                FROM members
                WHERE member_id = :member_id
                FOR UPDATE
            ");

            $memberStmt->execute([
                'member_id' => $memberId,
            ]);

            $member = $memberStmt->fetch(PDO::FETCH_ASSOC);

            if (!$member || $member['status'] !== 'ACTIVE') {
                throw new Exception(
                    'Only active members can apply for savings accounts.'
                );
            }

            $existing = $this->db->prepare("
                SELECT savings_account_id
                FROM savings_accounts
                WHERE member_id = :member_id
                LIMIT 1
            ");

            $existing->execute([
                'member_id' => $memberId,
            ]);

            if ($existing->fetch()) {
                throw new Exception(
                    'This member already has a savings account or pending application.'
                );
            }

            $minimumBalance = $this->getMinimumBalance();

            $temporaryNumber = 'TMP-' . bin2hex(random_bytes(12));

            $stmt = $this->db->prepare("
                INSERT INTO savings_accounts (
                    member_id,
                    account_number,
                    opened_date,
                    minimum_balance,
                    ledger_balance,
                    reserved_balance,
                    status
                ) VALUES (
                    :member_id,
                    :account_number,
                    :opened_date,
                    :minimum_balance,
                    0.00,
                    0.00,
                    'PENDING'
                )
            ");

            $stmt->execute([
                'member_id' => $memberId,
                'account_number' => $temporaryNumber,
                'opened_date' => $openedDate,
                'minimum_balance' => $minimumBalance,
            ]);

            $accountId = (int) $this->db->lastInsertId();

            $accountNumber = 'BSA-' .
                $date->format('Y') .
                '-' . str_pad((string) $accountId, 6, '0', STR_PAD_LEFT);

            $update = $this->db->prepare("
                UPDATE savings_accounts
                SET account_number = :account_number
                WHERE savings_account_id = :account_id
            ");

            $update->execute([
                'account_number' => $accountNumber,
                'account_id' => $accountId,
            ]);

            $this->db->commit();

            return $accountId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Retrieve savings accounts awaiting manager approval.
     */
    public function getPendingAccounts(): array
    {
        $stmt = $this->db->query("
            SELECT
                sa.*,
                m.membership_number,
                m.first_name,
                m.middle_name,
                m.last_name,
                m.phone
            FROM savings_accounts sa
            INNER JOIN members m
                ON m.member_id = sa.member_id
            WHERE sa.status = 'PENDING'
            ORDER BY sa.created_at ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

/**
 * Retrieve rejected savings account applications.
 */
public function getRejectedAccounts(): array
{
    $stmt = $this->db->query("
        SELECT
            sa.*,
            m.membership_number,
            m.first_name,
            m.middle_name,
            m.last_name,
            m.phone
        FROM savings_accounts sa
        INNER JOIN members m
            ON m.member_id = sa.member_id
        WHERE sa.status = 'REJECTED'
        ORDER BY sa.reviewed_at DESC, sa.savings_account_id DESC
    ");

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Return a rejected savings account application to pending review.
 *
 * The account is not activated by this operation.
 */
public function reconsiderAccount(
    int $accountId,
    int $reconsideredBy
): void {
    if ($accountId < 1 || $reconsideredBy < 1) {
        throw new Exception('Invalid account or reviewing user.');
    }

    $this->db->beginTransaction();

    try {
        $stmt = $this->db->prepare("
            SELECT savings_account_id, status
            FROM savings_accounts
            WHERE savings_account_id = :account_id
            FOR UPDATE
        ");

        $stmt->execute([
            'account_id' => $accountId,
        ]);

        $account = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$account) {
            throw new Exception('Savings account not found.');
        }

        if ($account['status'] !== 'REJECTED') {
            throw new Exception(
                'Only rejected savings account applications can be reconsidered.'
            );
        }

        $update = $this->db->prepare("
            UPDATE savings_accounts
            SET status = 'PENDING'
            WHERE savings_account_id = :account_id
              AND status = 'REJECTED'
        ");

        $update->execute([
            'account_id' => $accountId,
        ]);

        if ($update->rowCount() !== 1) {
            throw new RuntimeException(
                'The application could not be reconsidered. Please refresh and try again.'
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
     * Approve or reject a pending savings account application.
     *
     * APPROVE changes the account status to ACTIVE.
     * REJECT changes the account status to REJECTED.
     */
    public function reviewAccount(
        int $accountId,
        int $reviewedBy,
        string $decision,
        string $notes = ''
    ): void {
        $decision = strtoupper(trim($decision));
        $notes = trim($notes);

        if ($accountId < 1 || $reviewedBy < 1) {
            throw new Exception(
                'Invalid account or reviewing user.'
            );
        }

        if (!in_array($decision, ['APPROVE', 'REJECT'], true)) {
            throw new Exception(
                'Invalid savings account review decision.'
            );
        }

        if (mb_strlen($notes) > 500) {
            throw new Exception(
                'Review notes cannot exceed 500 characters.'
            );
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                SELECT
                    savings_account_id,
                    status
                FROM savings_accounts
                WHERE savings_account_id = :account_id
                FOR UPDATE
            ");

            $stmt->execute([
                'account_id' => $accountId,
            ]);

            $account = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$account) {
                throw new Exception('Savings account not found.');
            }

            if ($account['status'] !== 'PENDING') {
                throw new Exception(
                    'Only pending savings accounts can be reviewed.'
                );
            }

            $newStatus = $decision === 'APPROVE'
                ? 'ACTIVE'
                : 'REJECTED';

            $update = $this->db->prepare("
                UPDATE savings_accounts
                SET
                    status = :status,
                    reviewed_by = :reviewed_by,
                    reviewed_at = CURRENT_TIMESTAMP,
                    review_notes = :review_notes
                WHERE savings_account_id = :account_id
                  AND status = 'PENDING'
            ");

            $update->execute([
                'status' => $newStatus,
                'reviewed_by' => $reviewedBy,
                'review_notes' => $notes !== '' ? $notes : null,
                'account_id' => $accountId,
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException(
                    'The account could not be reviewed. Please refresh and try again.'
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
     * Retrieve one savings account and its transaction history.
     */
    public function findAccount(int $accountId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                sa.*,
                m.membership_number,
                m.first_name,
                m.middle_name,
                m.last_name,
                m.phone,
                m.alternative_phone
            FROM savings_accounts sa
            INNER JOIN members m ON m.member_id = sa.member_id
            WHERE sa.savings_account_id = :account_id
            LIMIT 1
        ");

        $stmt->execute([
            'account_id' => $accountId,
        ]);

        $account = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$account) {
            return null;
        }

        $account['transactions'] = $this->getTransactions($accountId);

        return $account;
    }

    /**
     * Retrieve savings account transaction history.
     */
    public function getTransactions(int $accountId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                st.*,
                u.full_name AS processed_by_name
            FROM savings_transactions st
            LEFT JOIN users u ON u.user_id = st.processed_by
            WHERE st.savings_account_id = :account_id
            ORDER BY st.transaction_at DESC, st.savings_transaction_id DESC
        ");

        $stmt->execute([
            'account_id' => $accountId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Process a savings deposit or withdrawal.
     *
     * Transactions are only permitted on ACTIVE savings accounts.
     */
    public function postTransaction(
        int $accountId,
        string $type,
        float $amount,
        string $paymentMethod,
        string $description,
        int $userId,
        ?string $externalReference = null
    ): int {
        $type = strtoupper(trim($type));
        $paymentMethod = strtoupper(trim($paymentMethod));

        if (!in_array($type, ['DEPOSIT', 'WITHDRAWAL'], true)) {
            throw new Exception('Invalid savings transaction type.');
        }

        if (!is_finite($amount) || $amount <= 0) {
            throw new Exception('Enter a valid amount greater than zero.');
        }

        $allowedMethods = [
            'CASH',
            'BANK_TRANSFER',
            'MOBILE_MONEY',
            'CHEQUE',
            'OTHER',
        ];

        if (!in_array($paymentMethod, $allowedMethods, true)) {
            throw new Exception('Select a valid payment method.');
        }

        if ($userId < 1) {
            throw new Exception(
                'Your session has expired. Please log in again.'
            );
        }

        $amount = round($amount, 2);

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                SELECT
                    sa.*,
                    m.member_id,
                    m.first_name,
                    m.middle_name,
                    m.last_name,
                    m.phone,
                    m.status AS member_status
                FROM savings_accounts sa
                INNER JOIN members m ON m.member_id = sa.member_id
                WHERE sa.savings_account_id = :account_id
                FOR UPDATE
            ");

            $stmt->execute([
                'account_id' => $accountId,
            ]);

            $account = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$account) {
                throw new Exception('Savings account not found.');
            }

            if ($account['status'] !== 'ACTIVE') {
                throw new Exception(
                    'Transactions are only allowed on active savings accounts. This account may still be awaiting approval.'
                );
            }

            if ($account['member_status'] !== 'ACTIVE') {
                throw new Exception(
                    'The member is not active. Transactions are not allowed.'
                );
            }

            $before = (float) $account['ledger_balance'];
            $reserved = (float) $account['reserved_balance'];
            $minimum = (float) $account['minimum_balance'];

            if ($type === 'DEPOSIT') {
                $after = round($before + $amount, 2);
                $financialType = 'SAVINGS_DEPOSIT';
                $receiptType = 'DEPOSIT';
                $referencePrefix = 'SD';
            } else {
                $after = round($before - $amount, 2);
                $financialType = 'SAVINGS_WITHDRAWAL';
                $receiptType = 'WITHDRAWAL';
                $referencePrefix = 'SW';

                if ($after < 0) {
                    throw new Exception('Insufficient savings balance.');
                }

                $availableAfter = round($after - $reserved, 2);

                if ($availableAfter < $minimum) {
                    throw new Exception(
                        'Withdrawal rejected. The account must retain at least UGX '
                        . number_format($minimum, 2)
                        . ' after accounting for reserved guarantor savings.'
                    );
                }
            }

            $memberName = trim(
                $account['first_name'] . ' ' .
                ($account['middle_name'] ?? '') . ' ' .
                $account['last_name']
            );

            $reference = $referencePrefix . '-' .
                date('YmdHis') . '-' .
                strtoupper(bin2hex(random_bytes(3)));

            $financial = $this->db->prepare("
                INSERT INTO financial_transactions (
                    transaction_reference,
                    transaction_type,
                    member_id,
                    amount,
                    payment_method,
                    external_reference,
                    transaction_date,
                    description,
                    status,
                    processed_by,
                    posted_at
                ) VALUES (
                    :reference,
                    :type,
                    :member_id,
                    :amount,
                    :payment_method,
                    :external_reference,
                    CURRENT_TIMESTAMP,
                    :description,
                    'POSTED',
                    :processed_by,
                    CURRENT_TIMESTAMP
                )
            ");

            $financial->execute([
                'reference' => $reference,
                'type' => $financialType,
                'member_id' => $account['member_id'],
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'external_reference' => $this->nullable($externalReference),
                'description' => $this->nullable($description),
                'processed_by' => $userId,
            ]);

            $financialId = (int) $this->db->lastInsertId();

            /*
             * Record physical cash movement in the shared drawer.
             * Non-cash payment methods do not affect the cash drawer.
             */
            if ($paymentMethod === 'CASH') {
                $movementType = $type === 'DEPOSIT'
                    ? 'CASH_IN'
                    : 'CASH_OUT';

                $this->recordSharedDrawerMovement(
                    $financialId,
                    $userId,
                    $movementType,
                    $amount,
                    'Savings ' . strtolower($type) . ' - ' . $reference
                );
            }

            $balanceUpdate = $this->db->prepare("
                UPDATE savings_accounts
                SET ledger_balance = :balance
                WHERE savings_account_id = :account_id
            ");

            $balanceUpdate->execute([
                'balance' => $after,
                'account_id' => $accountId,
            ]);

            $savings = $this->db->prepare("
                INSERT INTO savings_transactions (
                    savings_account_id,
                    financial_transaction_id,
                    transaction_reference,
                    transaction_type,
                    amount,
                    balance_before,
                    balance_after,
                    description,
                    transaction_status,
                    processed_by,
                    transaction_at
                ) VALUES (
                    :account_id,
                    :financial_id,
                    :reference,
                    :type,
                    :amount,
                    :balance_before,
                    :balance_after,
                    :description,
                    'POSTED',
                    :processed_by,
                    CURRENT_TIMESTAMP
                )
            ");

            $savings->execute([
                'account_id' => $accountId,
                'financial_id' => $financialId,
                'reference' => $reference,
                'type' => $type,
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'description' => $this->nullable($description),
                'processed_by' => $userId,
            ]);

            $receiptNumber = 'BSC-' .
                date('Ymd') . '-' .
                str_pad((string) $financialId, 7, '0', STR_PAD_LEFT);

            $receipt = $this->db->prepare("
                INSERT INTO receipts (
                    receipt_number,
                    financial_transaction_id,
                    issued_to_name,
                    issued_to_phone,
                    receipt_type,
                    amount,
                    issued_by
                ) VALUES (
                    :receipt_number,
                    :financial_id,
                    :issued_to_name,
                    :phone,
                    :receipt_type,
                    :amount,
                    :issued_by
                )
            ");

            $receipt->execute([
                'receipt_number' => $receiptNumber,
                'financial_id' => $financialId,
                'issued_to_name' => $memberName,
                'phone' => $account['phone'],
                'receipt_type' => $receiptType,
                'amount' => $amount,
                'issued_by' => $userId,
            ]);

            $receiptId = (int) $this->db->lastInsertId();

            $this->db->commit();

            return $receiptId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Record a cash movement against the shared open drawer.
     *
     * This method uses the same PDO connection and transaction as
     * the savings transaction that called it.
     */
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
                'The shared cash drawer is not open. An authorized officer must open it before processing cash transactions.'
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

    /**
     * Retrieve a savings receipt.
     */
    public function findReceipt(int $receiptId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                r.*,
                ft.transaction_reference,
                ft.payment_method,
                ft.external_reference,
                ft.description,
                ft.transaction_date,
                u.full_name AS issued_by_name,
                st.transaction_type AS savings_transaction_type,
                st.balance_before,
                st.balance_after,
                sa.account_number,
                m.membership_number,
                m.phone AS member_phone
            FROM receipts r
            INNER JOIN financial_transactions ft
                ON ft.financial_transaction_id = r.financial_transaction_id
            INNER JOIN savings_transactions st
                ON st.financial_transaction_id = ft.financial_transaction_id
            INNER JOIN savings_accounts sa
                ON sa.savings_account_id = st.savings_account_id
            INNER JOIN members m ON m.member_id = sa.member_id
            INNER JOIN users u ON u.user_id = r.issued_by
            WHERE r.receipt_id = :receipt_id
            LIMIT 1
        ");

        $stmt->execute([
            'receipt_id' => $receiptId,
        ]);

        $receipt = $stmt->fetch(PDO::FETCH_ASSOC);

        return $receipt ?: null;
    }

    /**
     * Retrieve the configured minimum savings balance.
     */
    private function getMinimumBalance(): float
    {
        $stmt = $this->db->prepare("
            SELECT setting_value
            FROM system_settings
            WHERE setting_key = 'minimum_savings_balance'
            LIMIT 1
        ");

        $stmt->execute();

        $value = $stmt->fetchColumn();

        return $value !== false ? (float) $value : 20000.00;
    }

    private function nullable($value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }
}
