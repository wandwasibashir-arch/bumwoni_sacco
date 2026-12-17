<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use PDO;
use RuntimeException;
use Throwable;

final class CashManagementService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /*
    |--------------------------------------------------------------------------
    | CASH ACCOUNTS
    |--------------------------------------------------------------------------
    */

    public function getCashAccounts(): array
    {
        $stmt = $this->db->query(
            "SELECT
                ca.cash_account_id,
                ca.account_name,
                ca.account_type,
                ca.account_reference,
                ca.chart_account_id
             FROM cash_accounts ca
             INNER JOIN chart_of_accounts coa
                ON coa.chart_account_id = ca.chart_account_id
             WHERE ca.is_active = 1
               AND ca.account_type = 'CASH'
               AND coa.is_active = 1
               AND coa.account_type = 'ASSET'
             ORDER BY ca.account_name"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------------------------------
    | SHARED CASH SESSIONS
    |--------------------------------------------------------------------------
    */

    /**
     * Retrieve shared drawer sessions.
     *
     * RECONCILED is treated as CLOSED for legacy display purposes.
     * No new reconciliation workflow is supported.
     */
    public function getSessions(string $status = ''): array
    {
        $status = strtoupper(trim($status));

        if (!in_array($status, ['', 'OPEN', 'CLOSED'], true)) {
            $status = '';
        }

        $sql = "
            SELECT
                cs.cash_session_id,
                cs.cash_account_id,
                cs.teller_user_id,
                cs.opening_balance,
                cs.opened_at,
                cs.closed_at,

                CASE
                    WHEN cs.status = 'RECONCILED' THEN 'CLOSED'
                    ELSE cs.status
                END AS status,

                ca.account_name,
                opener.full_name AS opened_by,

                COALESCE(m.total_received, 0) AS total_cash_received,
                COALESCE(m.total_paid, 0) AS total_cash_paid,

                ROUND(
                    cs.opening_balance
                    + COALESCE(m.total_received, 0)
                    - COALESCE(m.total_paid, 0),
                    2
                ) AS expected_closing_balance

            FROM cash_sessions cs

            INNER JOIN cash_accounts ca
                ON ca.cash_account_id = cs.cash_account_id

            LEFT JOIN users opener
                ON opener.user_id = cs.teller_user_id

            LEFT JOIN (
                SELECT
                    cash_session_id,

                    SUM(
                        CASE
                            WHEN movement_type IN ('CASH_IN', 'OPENING_FLOAT')
                            THEN amount
                            ELSE 0
                        END
                    ) AS total_received,

                    SUM(
                        CASE
                            WHEN movement_type IN ('CASH_OUT', 'CLOSING_ADJUSTMENT')
                            THEN amount
                            ELSE 0
                        END
                    ) AS total_paid

                FROM cash_movements
                GROUP BY cash_session_id
            ) m ON m.cash_session_id = cs.cash_session_id
        ";

        $params = [];

        if ($status === 'OPEN') {
            $sql .= " WHERE cs.status = 'OPEN'";
        } elseif ($status === 'CLOSED') {
            $sql .= " WHERE cs.status IN ('CLOSED', 'RECONCILED')";
        }

        $sql .= "
            ORDER BY
                CASE WHEN cs.status = 'OPEN' THEN 0 ELSE 1 END,
                cs.opened_at DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retrieve the currently open shared drawer.
     *
     * Any authorized user can use the shared drawer.
     * The user does not have to be its opener.
     */
    public function getMyOpenSession(int $userId): ?array
    {
        if ($userId < 1) {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT
                cs.*,
                ca.account_name,
                opener.full_name AS opened_by,

                ROUND(
                    cs.opening_balance
                    + COALESCE(SUM(
                        CASE
                            WHEN cm.movement_type IN ('CASH_IN', 'OPENING_FLOAT')
                            THEN cm.amount

                            WHEN cm.movement_type IN ('CASH_OUT', 'CLOSING_ADJUSTMENT')
                            THEN -cm.amount

                            ELSE 0
                        END
                    ), 0),
                    2
                ) AS expected_balance

             FROM cash_sessions cs

             INNER JOIN cash_accounts ca
                ON ca.cash_account_id = cs.cash_account_id

             LEFT JOIN users opener
                ON opener.user_id = cs.teller_user_id

             LEFT JOIN cash_movements cm
                ON cm.cash_session_id = cs.cash_session_id

             WHERE cs.status = 'OPEN'
               AND ca.account_type = 'CASH'
               AND ca.is_active = 1

             GROUP BY cs.cash_session_id

             ORDER BY cs.opened_at DESC
             LIMIT 1"
        );

        $stmt->execute();

        $session = $stmt->fetch(PDO::FETCH_ASSOC);

        return $session ?: null;
    }

    public function getSessionIdForBatch(int $batchId): int
{
    $stmt = $this->db->prepare(
        "SELECT cash_session_id
         FROM cashier_collection_batches
         WHERE collection_batch_id = :id
         LIMIT 1"
    );

    $stmt->execute(['id' => $batchId]);

    return (int) ($stmt->fetchColumn() ?: 0);
}

    /**
     * Retrieve one drawer with its batches and movements.
     */
    public function getSession(int $sessionId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT
                cs.*,
                ca.account_name,
                opener.full_name AS opened_by,

                CASE
                    WHEN cs.status = 'RECONCILED' THEN 'CLOSED'
                    ELSE cs.status
                END AS display_status,

                ROUND(
                    cs.opening_balance
                    + COALESCE(SUM(
                        CASE
                            WHEN cm.movement_type IN ('CASH_IN', 'OPENING_FLOAT')
                            THEN cm.amount

                            WHEN cm.movement_type IN ('CASH_OUT', 'CLOSING_ADJUSTMENT')
                            THEN -cm.amount

                            ELSE 0
                        END
                    ), 0),
                    2
                ) AS expected_balance,

                COALESCE(SUM(
                    CASE
                        WHEN cm.movement_type IN ('CASH_IN', 'OPENING_FLOAT')
                        THEN cm.amount
                        ELSE 0
                    END
                ), 0) AS total_cash_received,

                COALESCE(SUM(
                    CASE
                        WHEN cm.movement_type IN ('CASH_OUT', 'CLOSING_ADJUSTMENT')
                        THEN cm.amount
                        ELSE 0
                    END
                ), 0) AS total_cash_paid

             FROM cash_sessions cs

             INNER JOIN cash_accounts ca
                ON ca.cash_account_id = cs.cash_account_id

             LEFT JOIN users opener
                ON opener.user_id = cs.teller_user_id

             LEFT JOIN cash_movements cm
                ON cm.cash_session_id = cs.cash_session_id

             WHERE cs.cash_session_id = :id

             GROUP BY cs.cash_session_id
             LIMIT 1"
        );

        $stmt->execute(['id' => $sessionId]);

        $session = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$session) {
            return null;
        }

        // Keep the existing view variable compatible.
        $session['status'] = $session['display_status'];

        $session['batches'] = $this->getCollectionBatches($sessionId);
        $session['movements'] = $this->getMovements($sessionId);

        return $session;
    }

    /**
     * Open the shared cash drawer.
     *
     * Only one OPEN drawer is permitted per cash account.
     */
    public function openSession(
        int $cashAccountId,
        float $openingBalance,
        int $userId
    ): int {
        if (
            $cashAccountId < 1 ||
            $userId < 1 ||
            !is_finite($openingBalance) ||
            $openingBalance < 0
        ) {
            throw new RuntimeException(
                'Enter a valid cash account and opening balance.'
            );
        }

        $this->db->beginTransaction();

        try {
            $accountStmt = $this->db->prepare(
                "SELECT
                    ca.cash_account_id,
                    ca.account_type,
                    ca.chart_account_id
                 FROM cash_accounts ca
                 INNER JOIN chart_of_accounts coa
                    ON coa.chart_account_id = ca.chart_account_id
                 WHERE ca.cash_account_id = :id
                   AND ca.is_active = 1
                   AND ca.account_type = 'CASH'
                   AND coa.is_active = 1
                   AND coa.account_type = 'ASSET'
                 LIMIT 1
                 FOR UPDATE"
            );

            $accountStmt->execute(['id' => $cashAccountId]);

            if (!$accountStmt->fetch(PDO::FETCH_ASSOC)) {
                throw new RuntimeException(
                    'The selected account is not an active cash account linked to an active asset ledger account.'
                );
            }

            $existingStmt = $this->db->prepare(
                "SELECT cash_session_id
                 FROM cash_sessions
                 WHERE cash_account_id = :account_id
                   AND status = 'OPEN'
                 LIMIT 1
                 FOR UPDATE"
            );

            $existingStmt->execute([
                'account_id' => $cashAccountId,
            ]);

            if ($existingStmt->fetchColumn()) {
                throw new RuntimeException(
                    'A shared cash drawer is already open for this cash account.'
                );
            }

            $userStmt = $this->db->prepare(
                "SELECT user_id
                 FROM users
                 WHERE user_id = :id
                   AND status = 'ACTIVE'
                 LIMIT 1
                 FOR UPDATE"
            );

            $userStmt->execute(['id' => $userId]);

            if (!$userStmt->fetchColumn()) {
                throw new RuntimeException(
                    'The user opening the cash drawer is inactive or does not exist.'
                );
            }

            $insert = $this->db->prepare(
                "INSERT INTO cash_sessions
                 (
                    cash_account_id,
                    teller_user_id,
                    opening_balance,
                    expected_closing_balance,
                    status,
                    opened_at
                 )
                 VALUES
                 (
                    :account_id,
                    :user_id,
                    :opening,
                    :expected,
                    'OPEN',
                    CURRENT_TIMESTAMP
                 )"
            );

            $insert->execute([
                'account_id' => $cashAccountId,
                'user_id' => $userId,
                'opening' => number_format($openingBalance, 2, '.', ''),
                'expected' => number_format($openingBalance, 2, '.', ''),
            ]);

            $sessionId = (int) $this->db->lastInsertId();

            $this->writeAudit(
                $userId,
                'CASH_DRAWER_OPENED',
                'cash_sessions',
                $sessionId,
                null,
                [
                    'cash_account_id' => $cashAccountId,
                    'opening_balance' => $openingBalance,
                    'opened_by' => $userId,
                ],
                'Shared cash drawer opened.'
            );

            $this->db->commit();

            return $sessionId;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | TELLER COLLECTION BATCHES
    |--------------------------------------------------------------------------
    */

    /**
     * Retrieve collection batches with live movement totals.
     *
     * Open batches show their current totals immediately.
     * Confirmed batches retain their confirmed snapshot.
     */
    public function getCollectionBatches(int $sessionId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                b.*,

                cashier.full_name AS cashier_name,

                confirmer.full_name AS confirmed_by_name,

                COALESCE(m.total_received, 0) AS live_cash_received,

                COALESCE(m.total_paid, 0) AS live_cash_paid,

                CASE
                    WHEN b.status = 'OPEN'
                    THEN COALESCE(m.total_received, 0)
                    ELSE b.total_cash_received
                END AS total_cash_received,

                CASE
                    WHEN b.status = 'OPEN'
                    THEN COALESCE(m.total_paid, 0)
                    ELSE b.total_cash_paid
                END AS total_cash_paid,

                CASE
                    WHEN b.status = 'OPEN'
                    THEN
                        COALESCE(m.total_received, 0)
                        - COALESCE(m.total_paid, 0)
                    ELSE b.net_cash
                END AS net_cash

             FROM cashier_collection_batches b

             INNER JOIN users cashier
                ON cashier.user_id = b.cashier_user_id

             LEFT JOIN users confirmer
                ON confirmer.user_id = b.confirmed_by

             LEFT JOIN (
                SELECT
                    collection_batch_id,

                    SUM(
                        CASE
                            WHEN movement_type = 'CASH_IN'
                            THEN amount
                            ELSE 0
                        END
                    ) AS total_received,

                    SUM(
                        CASE
                            WHEN movement_type = 'CASH_OUT'
                            THEN amount
                            ELSE 0
                        END
                    ) AS total_paid

                FROM cash_movements
                WHERE collection_batch_id IS NOT NULL
                GROUP BY collection_batch_id
             ) m ON m.collection_batch_id = b.collection_batch_id

             WHERE b.cash_session_id = :session_id

             ORDER BY
                b.opened_at DESC,
                b.collection_batch_id DESC"
        );

        $stmt->execute(['session_id' => $sessionId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find the open batch for a cashier or create the next period.
     *
     * Must run inside the transaction posting the cash movement.
     */
    private function getOrCreateOpenBatch(
        int $sessionId,
        int $userId
    ): int {
        // Lock the cashier record to serialize batch creation.
        $userLock = $this->db->prepare(
            "SELECT user_id
             FROM users
             WHERE user_id = :id
               AND status = 'ACTIVE'
             LIMIT 1
             FOR UPDATE"
        );

        $userLock->execute(['id' => $userId]);

        if (!$userLock->fetchColumn()) {
            throw new RuntimeException(
                'The cashier is inactive or does not exist.'
            );
        }

        $existing = $this->db->prepare(
            "SELECT collection_batch_id
             FROM cashier_collection_batches
             WHERE cash_session_id = :session_id
               AND cashier_user_id = :user_id
               AND status = 'OPEN'
             LIMIT 1
             FOR UPDATE"
        );

        $existing->execute([
            'session_id' => $sessionId,
            'user_id' => $userId,
        ]);

        $batchId = (int) $existing->fetchColumn();

        if ($batchId > 0) {
            return $batchId;
        }

        $nextStmt = $this->db->prepare(
            "SELECT COALESCE(MAX(period_number), 0) + 1
             FROM cashier_collection_batches
             WHERE cash_session_id = :session_id
               AND cashier_user_id = :user_id"
        );

        $nextStmt->execute([
            'session_id' => $sessionId,
            'user_id' => $userId,
        ]);

        $periodNumber = (int) $nextStmt->fetchColumn();

        $insert = $this->db->prepare(
            "INSERT INTO cashier_collection_batches
             (
                cash_session_id,
                cashier_user_id,
                period_number,
                status,
                opened_at
             )
             VALUES
             (
                :session_id,
                :user_id,
                :period,
                'OPEN',
                CURRENT_TIMESTAMP
             )"
        );

        $insert->execute([
            'session_id' => $sessionId,
            'user_id' => $userId,
            'period' => $periodNumber,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Record a physical cash movement.
     *
     * CASH_IN increases the shared drawer.
     * CASH_OUT decreases the shared drawer.
     *
     * This method must participate in the caller's transaction.
     */
    public function recordCashMovement(
        int $cashAccountId,
        int $transactionId,
        int $userId,
        string $movementType,
        float $amount,
        string $description
    ): int {
        if (
            $cashAccountId < 1 ||
            $transactionId < 1 ||
            $userId < 1 ||
            !is_finite($amount) ||
            $amount <= 0
        ) {
            throw new RuntimeException(
                'Invalid cash movement details.'
            );
        }

        if (!in_array($movementType, ['CASH_IN', 'CASH_OUT'], true)) {
            throw new RuntimeException(
                'Invalid cash movement type.'
            );
        }

        if (!$this->db->inTransaction()) {
            throw new RuntimeException(
                'Cash movements must be recorded inside the financial transaction.'
            );
        }

        /*
         * Lock the shared drawer first.
         *
         * This ensures a confirmation cannot take its final totals
         * while a cash movement is being posted.
         */
        $sessionStmt = $this->db->prepare(
            "SELECT cs.cash_session_id
             FROM cash_sessions cs
             INNER JOIN cash_accounts ca
                ON ca.cash_account_id = cs.cash_account_id
             WHERE cs.cash_account_id = :account_id
               AND cs.status = 'OPEN'
               AND ca.is_active = 1
               AND ca.account_type = 'CASH'
             ORDER BY cs.opened_at DESC
             LIMIT 1
             FOR UPDATE"
        );

        $sessionStmt->execute([
            'account_id' => $cashAccountId,
        ]);

        $sessionId = (int) $sessionStmt->fetchColumn();

        if ($sessionId < 1) {
            throw new RuntimeException(
                'The shared cash drawer is not open. Ask an Administrator or Accountant to open it before processing cash transactions.'
            );
        }

        $batchId = $this->getOrCreateOpenBatch(
            $sessionId,
            $userId
        );

        $insert = $this->db->prepare(
            "INSERT INTO cash_movements
             (
                cash_session_id,
                financial_transaction_id,
                processed_by,
                collection_batch_id,
                movement_type,
                amount,
                description,
                created_at
             )
             VALUES
             (
                :session_id,
                :transaction_id,
                :processed_by,
                :batch_id,
                :movement_type,
                :amount,
                :description,
                CURRENT_TIMESTAMP
             )"
        );

        $insert->execute([
            'session_id' => $sessionId,
            'transaction_id' => $transactionId,
            'processed_by' => $userId,
            'batch_id' => $batchId,
            'movement_type' => $movementType,
            'amount' => number_format($amount, 2, '.', ''),
            'description' => $description,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /*
    |--------------------------------------------------------------------------
    | COLLECTION CONFIRMATION
    |--------------------------------------------------------------------------
    */

    /**
     * Confirm one teller's collection period.
     *
     * The shared drawer remains OPEN.
     * Only this teller's current period is confirmed.
     */
    public function confirmCollection(
        int $batchId,
        int $accountantId,
        ?string $notes = null
    ): void {
        if ($batchId < 1 || $accountantId < 1) {
            throw new RuntimeException(
                'Invalid collection confirmation details.'
            );
        }

        $notes = $notes !== null ? trim($notes) : null;

        if ($notes === '') {
            $notes = null;
        }

        if ($notes !== null && mb_strlen($notes) > 500) {
            throw new RuntimeException(
                'Confirmation notes cannot exceed 500 characters.'
            );
        }

        $this->db->beginTransaction();

        try {
            /*
             * Verify the confirming user is active.
             * Authorization permission must also be checked by the controller.
             */
            $userStmt = $this->db->prepare(
                "SELECT user_id
                 FROM users
                 WHERE user_id = :id
                   AND status = 'ACTIVE'
                 LIMIT 1"
            );

            $userStmt->execute(['id' => $accountantId]);

            if (!$userStmt->fetchColumn()) {
                throw new RuntimeException(
                    'The confirming user is inactive or does not exist.'
                );
            }

            /*
             * Get the drawer ID first.
             */
            $drawerIdStmt = $this->db->prepare(
                "SELECT cash_session_id
                 FROM cashier_collection_batches
                 WHERE collection_batch_id = :id
                 LIMIT 1"
            );

            $drawerIdStmt->execute(['id' => $batchId]);

            $sessionId = (int) $drawerIdStmt->fetchColumn();

            if ($sessionId < 1) {
                throw new RuntimeException(
                    'The teller collection batch was not found.'
                );
            }

            /*
             * Lock order matches recordCashMovement:
             * shared drawer first, then collection batch.
             */
            $sessionLock = $this->db->prepare(
                "SELECT cash_session_id, status
                 FROM cash_sessions
                 WHERE cash_session_id = :id
                 LIMIT 1
                 FOR UPDATE"
            );

            $sessionLock->execute(['id' => $sessionId]);

            $session = $sessionLock->fetch(PDO::FETCH_ASSOC);

            if (!$session || $session['status'] !== 'OPEN') {
                throw new RuntimeException(
                    'The shared cash drawer is not open.'
                );
            }

            $batchStmt = $this->db->prepare(
                "SELECT *
                 FROM cashier_collection_batches
                 WHERE collection_batch_id = :id
                   AND cash_session_id = :session_id
                 LIMIT 1
                 FOR UPDATE"
            );

            $batchStmt->execute([
                'id' => $batchId,
                'session_id' => $sessionId,
            ]);

            $batch = $batchStmt->fetch(PDO::FETCH_ASSOC);

            if (!$batch) {
                throw new RuntimeException(
                    'The teller collection batch was not found.'
                );
            }

            if (strtoupper((string) $batch['status']) !== 'OPEN') {
                throw new RuntimeException(
                    'This collection period has already been confirmed.'
                );
            }

            /*
             * Calculate actual totals from immutable cash movements.
             */
            $totalsStmt = $this->db->prepare(
                "SELECT
                    COALESCE(SUM(
                        CASE
                            WHEN movement_type = 'CASH_IN'
                            THEN amount
                            ELSE 0
                        END
                    ), 0) AS total_received,

                    COALESCE(SUM(
                        CASE
                            WHEN movement_type = 'CASH_OUT'
                            THEN amount
                            ELSE 0
                        END
                    ), 0) AS total_paid

                 FROM cash_movements
                 WHERE collection_batch_id = :batch_id"
            );

            $totalsStmt->execute(['batch_id' => $batchId]);

            $totals = $totalsStmt->fetch(PDO::FETCH_ASSOC);

            $received = round(
                (float) ($totals['total_received'] ?? 0),
                2
            );

            $paid = round(
                (float) ($totals['total_paid'] ?? 0),
                2
            );

            $net = round($received - $paid, 2);

            /*
             * Save an immutable confirmation snapshot.
             */
            $update = $this->db->prepare(
                "UPDATE cashier_collection_batches
                 SET
                    status = 'CONFIRMED',
                    total_cash_received = :received,
                    total_cash_paid = :paid,
                    net_cash = :net,
                    confirmed_by = :confirmed_by,
                    confirmed_at = CURRENT_TIMESTAMP,
                    confirmation_notes = :notes
                 WHERE collection_batch_id = :id
                   AND status = 'OPEN'"
            );

            $update->execute([
                'received' => number_format($received, 2, '.', ''),
                'paid' => number_format($paid, 2, '.', ''),
                'net' => number_format($net, 2, '.', ''),
                'confirmed_by' => $accountantId,
                'notes' => $notes,
                'id' => $batchId,
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException(
                    'The collection period could not be confirmed. Refresh and try again.'
                );
            }

            /*
             * Audit confirmation.
             */
            $this->writeAudit(
                $accountantId,
                'TELLER_COLLECTION_CONFIRMED',
                'cashier_collection_batches',
                $batchId,
                [
                    'status' => 'OPEN',
                ],
                [
                    'status' => 'CONFIRMED',
                    'cash_session_id' => $sessionId,
                    'cashier_user_id' => (int) $batch['cashier_user_id'],
                    'period_number' => (int) $batch['period_number'],
                    'total_cash_received' => $received,
                    'total_cash_paid' => $paid,
                    'net_cash' => $net,
                    'confirmed_by' => $accountantId,
                    'confirmation_notes' => $notes,
                ],
                $notes ?: 'Teller collection period confirmed.'
            );

            $this->db->commit();

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CASH MOVEMENT REGISTER
    |--------------------------------------------------------------------------
    */

    public function getMovements(int $sessionId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                cm.*,

                ft.transaction_reference,

                cashier.full_name AS cashier_name,

                b.period_number AS collection_period,

                b.status AS collection_status

             FROM cash_movements cm

             LEFT JOIN financial_transactions ft
                ON ft.financial_transaction_id =
                    cm.financial_transaction_id

             LEFT JOIN users cashier
                ON cashier.user_id = cm.processed_by

             LEFT JOIN cashier_collection_batches b
                ON b.collection_batch_id = cm.collection_batch_id

             WHERE cm.cash_session_id = :session_id

             ORDER BY
                cm.created_at DESC,
                cm.cash_movement_id DESC"
        );

        $stmt->execute(['session_id' => $sessionId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------------------------------
    | AUDIT LOGGING
    |--------------------------------------------------------------------------
    */

    private function writeAudit(
        int $userId,
        string $action,
        string $table,
        int $recordId,
        ?array $oldValues,
        ?array $newValues,
        ?string $reason = null
    ): void {
        $stmt = $this->db->prepare(
            "INSERT INTO audit_logs
             (
                user_id,
                action_type,
                table_name,
                record_id,
                old_values,
                new_values,
                reason,
                ip_address,
                user_agent,
                created_at
             )
             VALUES
             (
                :user_id,
                :action,
                :table_name,
                :record_id,
                :old_values,
                :new_values,
                :reason,
                :ip,
                :agent,
                CURRENT_TIMESTAMP
             )"
        );

        $stmt->execute([
            'user_id' => $userId,
            'action' => $action,
            'table_name' => $table,
            'record_id' => (string) $recordId,

            'old_values' => $oldValues !== null
                ? json_encode($oldValues, JSON_THROW_ON_ERROR)
                : null,

            'new_values' => $newValues !== null
                ? json_encode($newValues, JSON_THROW_ON_ERROR)
                : null,

            'reason' => $reason,

            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,

            'agent' => substr(
                (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
                0,
                500
            ),
        ]);
    }
}
