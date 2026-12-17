<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use RuntimeException;

final class TellerTransactionHistoryService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /*
    |--------------------------------------------------------------------------
    | SEARCH TELLERS
    |--------------------------------------------------------------------------
    */

    public function searchTellers(string $search = ''): array
    {
        $sql = "
            SELECT
                u.user_id,
                u.full_name AS teller_name,
                u.username,
                u.email,
                u.phone,
                u.status
            FROM users u
            WHERE EXISTS (
                SELECT 1
                FROM cash_movements cm
                WHERE cm.processed_by = u.user_id
                  AND cm.collection_batch_id IS NOT NULL
            )
        ";

        $params = [];

        if (trim($search) !== '') {
            $sql .= "
                AND (
                    u.full_name LIKE :search_name
                    OR u.username LIKE :search_username
                )
            ";

            $term = '%' . trim($search) . '%';

            $params['search_name'] = $term;
            $params['search_username'] = $term;
        }

        $sql .= "
            ORDER BY u.full_name ASC
            LIMIT 100
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------------------------------
    | GET INDIVIDUAL TELLER
    |--------------------------------------------------------------------------
    */

    public function getTeller(int $tellerId): ?array
    {
        if ($tellerId <= 0) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT
                user_id,
                full_name AS teller_name,
                username,
                email,
                phone,
                status
            FROM users
            WHERE user_id = :user_id
            LIMIT 1
        ");

        $stmt->execute([
            'user_id' => $tellerId,
        ]);

        $teller = $stmt->fetch(PDO::FETCH_ASSOC);

        return $teller ?: null;
    }

    /*
    |--------------------------------------------------------------------------
    | GET TELLER TRANSACTION HISTORY
    |--------------------------------------------------------------------------
    |
    | Returns:
    | - Teller information
    | - Transactions grouped by collection batch
    | - Batch-level cash totals
    | - Overall cash totals
    |
    | Confirmation status:
    | ALL       = confirmed and unconfirmed
    | OPEN      = unconfirmed batches
    | CONFIRMED = confirmed batches
    |
    */

    public function getTellerHistory(
        int $tellerId,
        string $dateFrom = '',
        string $dateTo = '',
        string $confirmationStatus = 'ALL'
    ): array {
        if ($tellerId <= 0) {
            throw new InvalidArgumentException(
                'A valid teller must be selected.'
            );
        }

        $confirmationStatus = strtoupper(trim($confirmationStatus));

        if (!in_array(
            $confirmationStatus,
            ['ALL', 'OPEN', 'CONFIRMED'],
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid collection confirmation status.'
            );
        }

        $dateFrom = trim($dateFrom);
        $dateTo = trim($dateTo);

        if ($dateFrom !== '') {
            $this->validateDate($dateFrom);
        }

        if ($dateTo !== '') {
            $this->validateDate($dateTo);
        }

        if (
            $dateFrom !== ''
            && $dateTo !== ''
            && $dateFrom > $dateTo
        ) {
            throw new InvalidArgumentException(
                'The start date cannot be later than the end date.'
            );
        }

        $teller = $this->getTeller($tellerId);

        if ($teller === null) {
            throw new RuntimeException(
                'The selected teller could not be found.'
            );
        }

        $where = [
            'cm.processed_by = :teller_id',
            'cm.collection_batch_id IS NOT NULL',
            'ccb.cashier_user_id = :batch_teller_id',
        ];

        $params = [
            'teller_id' => $tellerId,
            'batch_teller_id' => $tellerId,
        ];

        if ($dateFrom !== '') {
            $where[] = 'cm.created_at >= :date_from';

            $params['date_from'] = $dateFrom . ' 00:00:00';
        }

        if ($dateTo !== '') {
            $where[] = 'cm.created_at < :date_to';

            $params['date_to'] = (
                new DateTimeImmutable($dateTo)
            )->modify('+1 day')->format('Y-m-d 00:00:00');
        }

        if ($confirmationStatus !== 'ALL') {
            $where[] = 'ccb.status = :confirmation_status';

            $params['confirmation_status'] = $confirmationStatus;
        }

        $whereSql = implode("\n AND ", $where);

        $sql = "
            SELECT
                /* CASH MOVEMENT */
                cm.cash_movement_id,
                cm.cash_session_id,
                cm.collection_batch_id,
                cm.financial_transaction_id,
                cm.movement_type,
                cm.amount AS cash_amount,
                cm.description AS cash_description,
                cm.created_at AS movement_date,

                /* COLLECTION BATCH */
                ccb.period_number,
                ccb.status AS confirmation_status,
                ccb.opened_at AS batch_opened_at,
                ccb.confirmed_at,
                ccb.confirmation_notes,

                ccb.total_cash_received AS confirmed_cash_received,
                ccb.total_cash_paid AS confirmed_cash_paid,
                ccb.net_cash AS confirmed_net_cash,

                /* CASHIER */
                cashier.user_id AS cashier_user_id,
                cashier.full_name AS cashier_name,

                /* ACCOUNTANT WHO CONFIRMED */
                confirmer.user_id AS confirmed_by,
                confirmer.full_name AS confirmed_by_name,

                /* FINANCIAL TRANSACTION */
                ft.transaction_reference,
                ft.transaction_type,
                ft.amount AS financial_amount,
                ft.payment_method,
                ft.external_reference,
                ft.transaction_date,
                ft.description AS transaction_description,
                ft.status AS transaction_status,
                ft.processed_by AS financial_processed_by,
                ft.approved_by,
                ft.posted_at,
                ft.created_at AS financial_created_at,

                /* CUSTOMER / MEMBER */
                COALESCE(
                    NULLIF(
                        TRIM(CONCAT_WS(
                            ' ',
                            direct_member.first_name,
                            direct_member.middle_name,
                            direct_member.last_name
                        )),
                        ''
                    ),
                    NULLIF(
                        TRIM(CONCAT_WS(
                            ' ',
                            borrower.first_name,
                            borrower.middle_name,
                            borrower.last_name
                        )),
                        ''
                    )
                ) AS customer_name,

                COALESCE(
                    direct_member.membership_number,
                    borrower_member.membership_number
                ) AS membership_number,

                borrower.borrower_id,
                borrower.borrower_type,

                /* SAVINGS TRANSACTION */
                st.savings_transaction_id,
                st.transaction_type AS savings_transaction_type,
                st.balance_before,
                st.balance_after,
                st.transaction_status AS savings_transaction_status,
                st.transaction_at AS savings_transaction_date,

                sa.savings_account_id,
                sa.account_number AS savings_account_number,

                /* LOAN DISBURSEMENT */
                ld.loan_disbursement_id,
                ld.disbursement_reference,
                ld.disbursement_date,
                ld.payment_method AS disbursement_payment_method,
                ld.status AS disbursement_status,

                /* LOAN INFORMATION */
                loan_record.loan_id,
                loan_record.loan_number,
                loan_record.loan_status,
                loan_record.outstanding_principal,
                loan_product.product_name AS loan_product_name,

                /* REPAYMENT ALLOCATIONS */
                COALESCE(
                    allocations.interest_amount,
                    0
                ) AS allocated_interest,

                COALESCE(
                    allocations.principal_amount,
                    0
                ) AS allocated_principal,

                COALESCE(
                    allocations.other_amount,
                    0
                ) AS allocated_other

            FROM cash_movements cm

            INNER JOIN cashier_collection_batches ccb
                ON ccb.collection_batch_id = cm.collection_batch_id

            LEFT JOIN users cashier
                ON cashier.user_id = cm.processed_by

            LEFT JOIN users confirmer
                ON confirmer.user_id = ccb.confirmed_by

            LEFT JOIN financial_transactions ft
                ON ft.financial_transaction_id =
                   cm.financial_transaction_id

            LEFT JOIN borrowers borrower
                ON borrower.borrower_id = ft.borrower_id

            LEFT JOIN members direct_member
                ON direct_member.member_id = ft.member_id

            LEFT JOIN members borrower_member
                ON borrower_member.member_id = borrower.member_id

            LEFT JOIN savings_transactions st
                ON st.financial_transaction_id =
                   ft.financial_transaction_id

            LEFT JOIN savings_accounts sa
                ON sa.savings_account_id = st.savings_account_id

            LEFT JOIN loan_disbursements ld
                ON ld.financial_transaction_id =
                   ft.financial_transaction_id

            LEFT JOIN (
                SELECT
                    ta.financial_transaction_id,

                    MAX(ta.loan_id) AS loan_id,

                    SUM(
                        CASE
                            WHEN ta.allocation_type = 'LOAN_INTEREST'
                            THEN ta.amount
                            ELSE 0
                        END
                    ) AS interest_amount,

                    SUM(
                        CASE
                            WHEN ta.allocation_type = 'LOAN_PRINCIPAL'
                            THEN ta.amount
                            ELSE 0
                        END
                    ) AS principal_amount,

                    SUM(
                        CASE
                            WHEN ta.allocation_type NOT IN (
                                'LOAN_INTEREST',
                                'LOAN_PRINCIPAL'
                            )
                            THEN ta.amount
                            ELSE 0
                        END
                    ) AS other_amount

                FROM transaction_allocations ta

                GROUP BY ta.financial_transaction_id

            ) allocations
                ON allocations.financial_transaction_id =
                   ft.financial_transaction_id

            LEFT JOIN loans loan_record
                ON loan_record.loan_id = COALESCE(
                    ld.loan_id,
                    allocations.loan_id
                )

            LEFT JOIN loan_products loan_product
                ON loan_product.loan_product_id =
                   loan_record.loan_product_id

            WHERE {$whereSql}

            ORDER BY
                ccb.opened_at DESC,
                ccb.period_number DESC,
                cm.created_at DESC,
                cm.cash_movement_id DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->groupTransactionsByBatch(
            $teller,
            $rows
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GROUP TRANSACTIONS BY COLLECTION BATCH
    |--------------------------------------------------------------------------
    */

    private function groupTransactionsByBatch(
        array $teller,
        array $rows
    ): array {
        $batches = [];

        $overallTotals = [
            'transaction_count' => 0,
            'cash_received' => 0.00,
            'cash_paid' => 0.00,
            'net_cash' => 0.00,
        ];

        foreach ($rows as $row) {
            $batchId = (int) $row['collection_batch_id'];

            if (!isset($batches[$batchId])) {
                $batches[$batchId] = [
                    'collection_batch_id' => $batchId,
                    'cash_session_id' => (int) $row['cash_session_id'],
                    'period_number' => (int) $row['period_number'],

                    'status' => $row['confirmation_status'],
                    'confirmation_status' => $row['confirmation_status'],

                    'opened_at' => $row['batch_opened_at'],
                    'confirmed_at' => $row['confirmed_at'],
                    'confirmed_by' => $row['confirmed_by'],
                    'confirmed_by_name' => $row['confirmed_by_name'],
                    'confirmation_notes' => $row['confirmation_notes'],

                    'transactions' => [],

                    'totals' => [
                        'transaction_count' => 0,
                        'cash_received' => 0.00,
                        'cash_paid' => 0.00,
                        'net_cash' => 0.00,
                    ],
                ];
            }

            $amount = (float) $row['cash_amount'];

            $movementType = strtoupper(
                (string) $row['movement_type']
            );

            if (in_array(
                $movementType,
                ['CASH_IN', 'OPENING_FLOAT'],
                true
            )) {
                $batches[$batchId]['totals']['cash_received'] += $amount;
            } elseif (in_array(
                $movementType,
                ['CASH_OUT', 'CLOSING_ADJUSTMENT'],
                true
            )) {
                $batches[$batchId]['totals']['cash_paid'] += $amount;
            }

            $batches[$batchId]['totals']['transaction_count']++;

            $batches[$batchId]['totals']['net_cash'] =
                $batches[$batchId]['totals']['cash_received']
                - $batches[$batchId]['totals']['cash_paid'];

            $batches[$batchId]['transactions'][] = $row;

            $overallTotals['transaction_count']++;

            if (in_array(
                $movementType,
                ['CASH_IN', 'OPENING_FLOAT'],
                true
            )) {
                $overallTotals['cash_received'] += $amount;
            } elseif (in_array(
                $movementType,
                ['CASH_OUT', 'CLOSING_ADJUSTMENT'],
                true
            )) {
                $overallTotals['cash_paid'] += $amount;
            }
        }

        $overallTotals['net_cash'] =
            $overallTotals['cash_received']
            - $overallTotals['cash_paid'];

        /*
         * Round totals for consistent monetary display.
         */
        foreach ($batches as &$batch) {
            $batch['totals']['cash_received'] = round(
                $batch['totals']['cash_received'],
                2
            );

            $batch['totals']['cash_paid'] = round(
                $batch['totals']['cash_paid'],
                2
            );

            $batch['totals']['net_cash'] = round(
                $batch['totals']['net_cash'],
                2
            );
        }

        unset($batch);

        $overallTotals['cash_received'] = round(
            $overallTotals['cash_received'],
            2
        );

        $overallTotals['cash_paid'] = round(
            $overallTotals['cash_paid'],
            2
        );

        $overallTotals['net_cash'] = round(
            $overallTotals['net_cash'],
            2
        );

        return [
            'teller' => $teller,
            'batches' => array_values($batches),
            'totals' => $overallTotals,
            'transaction_count' => $overallTotals['transaction_count'],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATE DATE
    |--------------------------------------------------------------------------
    */

    private function validateDate(string $date): void
    {
        $parsed = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date
        );

        $errors = DateTimeImmutable::getLastErrors();

        if (
            $parsed === false
            || $parsed->format('Y-m-d') !== $date
            || (
                $errors !== false
                && (
                    $errors['warning_count'] > 0
                    || $errors['error_count'] > 0
                )
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid date supplied. Use YYYY-MM-DD format.'
            );
        }
    }
}
