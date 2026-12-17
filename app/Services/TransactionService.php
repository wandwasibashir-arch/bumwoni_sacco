<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use PDO;

final class TransactionService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * Return filtered financial transactions.
     */
    public function getTransactions(array $filters = []): array
    {
        $where = [];
        $params = [];

        $search = trim((string) ($filters['search'] ?? ''));
        $type = trim((string) ($filters['type'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $fromDate = trim((string) ($filters['from_date'] ?? ''));
        $toDate = trim((string) ($filters['to_date'] ?? ''));

        if ($search !== '') {
            $where[] = "(
                ft.transaction_reference LIKE :search_reference
                OR ft.external_reference LIKE :search_external
                OR ft.description LIKE :search_description
                OR CONCAT_WS(' ', m.first_name, m.middle_name, m.last_name)
                    LIKE :search_member
                OR CONCAT_WS(' ', b.first_name, b.middle_name, b.last_name)
                    LIKE :search_borrower
                OR m.membership_number LIKE :search_membership
                OR borrower_member.membership_number LIKE :search_borrower_membership
                OR b.phone LIKE :search_phone
            )";

            $term = '%' . $search . '%';

            $params['search_reference'] = $term;
            $params['search_external'] = $term;
            $params['search_description'] = $term;
            $params['search_member'] = $term;
            $params['search_borrower'] = $term;
            $params['search_membership'] = $term;
            $params['search_borrower_membership'] = $term;
            $params['search_phone'] = $term;
        }

        $allowedTypes = [
            'SAVINGS_DEPOSIT',
            'SAVINGS_WITHDRAWAL',
            'LOAN_DISBURSEMENT',
            'LOAN_REPAYMENT',
            'FEE_COLLECTION',
            'EXPENSE',
            'MANUAL_JOURNAL',
            'REVERSAL',
            'OTHER',
        ];

        if ($type !== '' && in_array($type, $allowedTypes, true)) {
            $where[] = 'ft.transaction_type = :transaction_type';
            $params['transaction_type'] = $type;
        }

        $allowedStatuses = [
            'PENDING',
            'POSTED',
            'REVERSED',
            'FAILED',
        ];

        if ($status !== '' && in_array($status, $allowedStatuses, true)) {
            $where[] = 'ft.status = :transaction_status';
            $params['transaction_status'] = $status;
        }

        if ($fromDate !== '' && $this->validDate($fromDate)) {
            $where[] = 'ft.transaction_date >= :from_date';
            $params['from_date'] = $fromDate . ' 00:00:00';
        }

        if ($toDate !== '' && $this->validDate($toDate)) {
            $where[] = 'ft.transaction_date < :to_date';
            $params['to_date'] = date(
                'Y-m-d',
                strtotime($toDate . ' +1 day')
            ) . ' 00:00:00';
        }

        $whereSql = $where
            ? 'WHERE ' . implode(' AND ', $where)
            : '';

        $sql = "
            SELECT
                ft.financial_transaction_id,
                ft.transaction_reference,
                ft.transaction_type,
                ft.amount,
                ft.payment_method,
                ft.external_reference,
                ft.transaction_date,
                ft.description,
                ft.status,
                ft.posted_at,

                ft.member_id,
                ft.borrower_id,

                COALESCE(
                    m.membership_number,
                    borrower_member.membership_number
                ) AS membership_number,

                COALESCE(
                    NULLIF(
                        CONCAT_WS(
                            ' ',
                            m.first_name,
                            m.middle_name,
                            m.last_name
                        ),
                        ''
                    ),
                    NULLIF(
                        CONCAT_WS(
                            ' ',
                            b.first_name,
                            b.middle_name,
                            b.last_name
                        ),
                        ''
                    ),
                    'Walk-in / Unspecified'
                ) AS customer_name,

                COALESCE(m.phone, b.phone) AS customer_phone,

                processor.full_name AS processed_by_name,
                approver.full_name AS approved_by_name,

                r.receipt_number

            FROM financial_transactions ft

            LEFT JOIN members m
                ON m.member_id = ft.member_id

            LEFT JOIN borrowers b
                ON b.borrower_id = ft.borrower_id

            LEFT JOIN members borrower_member
                ON borrower_member.member_id = b.member_id

            LEFT JOIN users processor
                ON processor.user_id = ft.processed_by

            LEFT JOIN users approver
                ON approver.user_id = ft.approved_by

            LEFT JOIN receipts r
                ON r.financial_transaction_id =
                   ft.financial_transaction_id

            {$whereSql}

            ORDER BY
                ft.transaction_date DESC,
                ft.financial_transaction_id DESC

            LIMIT 300
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Dashboard summary for financial transaction records.
     */
    public function getSummary(): array
    {
        $sql = "
            SELECT
                COUNT(*) AS total_transactions,

                COALESCE(
                    SUM(
                        CASE
                            WHEN status = 'POSTED'
                            THEN amount
                            ELSE 0
                        END
                    ),
                    0
                ) AS posted_amount,

                COALESCE(
                    SUM(
                        CASE
                            WHEN status = 'PENDING'
                            THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) AS pending_count,

                COALESCE(
                    SUM(
                        CASE
                            WHEN status = 'REVERSED'
                            THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) AS reversed_count,

                COALESCE(
                    SUM(
                        CASE
                            WHEN DATE(transaction_date) = CURRENT_DATE()
                            THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) AS today_count

            FROM financial_transactions
        ";

        return $this->db
            ->query($sql)
            ->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Get one transaction and its related customer information.
     */
    public function getTransaction(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                ft.*,

                COALESCE(
                    m.membership_number,
                    borrower_member.membership_number
                ) AS membership_number,

                COALESCE(
                    NULLIF(
                        CONCAT_WS(
                            ' ',
                            m.first_name,
                            m.middle_name,
                            m.last_name
                        ),
                        ''
                    ),
                    NULLIF(
                        CONCAT_WS(
                            ' ',
                            b.first_name,
                            b.middle_name,
                            b.last_name
                        ),
                        ''
                    ),
                    'Walk-in / Unspecified'
                ) AS customer_name,

                COALESCE(m.phone, b.phone) AS customer_phone,

                b.borrower_type,

                processor.full_name AS processed_by_name,
                approver.full_name AS approved_by_name,

                r.receipt_id,
                r.receipt_number,
                r.receipt_type,
                r.issued_to_name,
                r.issued_to_phone,
                r.issued_at

            FROM financial_transactions ft

            LEFT JOIN members m
                ON m.member_id = ft.member_id

            LEFT JOIN borrowers b
                ON b.borrower_id = ft.borrower_id

            LEFT JOIN members borrower_member
                ON borrower_member.member_id = b.member_id

            LEFT JOIN users processor
                ON processor.user_id = ft.processed_by

            LEFT JOIN users approver
                ON approver.user_id = ft.approved_by

            LEFT JOIN receipts r
                ON r.financial_transaction_id =
                   ft.financial_transaction_id

            WHERE ft.financial_transaction_id = :id

            LIMIT 1
        ");

        $stmt->execute(['id' => $id]);

        $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$transaction) {
            return null;
        }

        $transaction['allocations'] =
            $this->getAllocations($id);

        $transaction['savings_details'] =
            $this->getSavingsDetails($id);

        $transaction['disbursement_details'] =
            $this->getDisbursementDetails($id);

        $transaction['reversal_details'] =
            $this->getReversalDetails($id);

        $transaction['audit_logs'] =
            $this->getAuditLogs($id);

        return $transaction;
    }

    /**
     * Get loan repayment allocations.
     */
    private function getAllocations(int $id): array
    {
        $stmt = $this->db->prepare("
            SELECT
                ta.transaction_allocation_id,
                ta.loan_id,
                ta.loan_disbursement_id,
                ta.allocation_type,
                ta.amount,
                ta.allocation_order,

                l.loan_number,

                ld.disbursement_reference

            FROM transaction_allocations ta

            LEFT JOIN loans l
                ON l.loan_id = ta.loan_id

            LEFT JOIN loan_disbursements ld
                ON ld.loan_disbursement_id =
                   ta.loan_disbursement_id

            WHERE ta.financial_transaction_id = :id

            ORDER BY
                ta.allocation_order ASC,
                ta.transaction_allocation_id ASC
        ");

        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get related savings transaction details.
     */
    private function getSavingsDetails(int $id): array
    {
        $stmt = $this->db->prepare("
            SELECT
                st.savings_transaction_id,
                st.savings_account_id,
                st.transaction_reference,
                st.transaction_type,
                st.amount,
                st.balance_before,
                st.balance_after,
                st.transaction_status,
                st.transaction_at,

                sa.account_number,
                m.membership_number,

                CONCAT_WS(
                    ' ',
                    m.first_name,
                    m.middle_name,
                    m.last_name
                ) AS member_name

            FROM savings_transactions st

            INNER JOIN savings_accounts sa
                ON sa.savings_account_id =
                   st.savings_account_id

            INNER JOIN members m
                ON m.member_id = sa.member_id

            WHERE st.financial_transaction_id = :id
        ");

        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get related loan disbursement details.
     */
    private function getDisbursementDetails(int $id): array
    {
        $stmt = $this->db->prepare("
            SELECT
                ld.loan_disbursement_id,
                ld.loan_id,
                ld.disbursement_reference,
                ld.amount AS disbursed_amount,
                ld.disbursement_date,
                ld.status,
                l.loan_number

            FROM loan_disbursements ld

            INNER JOIN loans l
                ON l.loan_id = ld.loan_id

            WHERE ld.financial_transaction_id = :id
        ");

        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get reversal information.
     */
    private function getReversalDetails(int $id): array
    {
        $stmt = $this->db->prepare("
            SELECT
                tr.transaction_reversal_id,
                tr.original_transaction_id,
                tr.reversal_transaction_id,
                tr.reversal_reason,
                tr.reversed_at,
                u.full_name AS reversed_by_name

            FROM transaction_reversals tr

            INNER JOIN users u
                ON u.user_id = tr.reversed_by

            WHERE
                tr.original_transaction_id = :original_id
                OR tr.reversal_transaction_id = :reversal_id
        ");

        $stmt->execute([
            'original_id' => $id,
            'reversal_id' => $id,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get audit history for this financial transaction.
     */
    private function getAuditLogs(int $id): array
    {
        $stmt = $this->db->prepare("
            SELECT
                al.audit_log_id,
                al.user_id,
                al.action_type,
                al.table_name,
                al.record_id,
                al.old_values,
                al.new_values,
                al.reason,
                al.ip_address,
                al.created_at,
                u.full_name AS user_name

            FROM audit_logs al

            LEFT JOIN users u
                ON u.user_id = al.user_id

            WHERE
                al.table_name = 'financial_transactions'
                AND al.record_id = :record_id

            ORDER BY al.created_at DESC
            LIMIT 100
        ");

        $stmt->execute([
            'record_id' => (string) $id,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Validate date filter input.
     */
    private function validDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false
            && $parsed->format('Y-m-d') === $date;
    }
}
