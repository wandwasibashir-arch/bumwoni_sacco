<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use DateTimeImmutable;
use PDO;
use InvalidArgumentException;

final class ReportsService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * Available reports.
     */
    public function getAvailableReports(): array
    {
        return [
            'overview' => 'Reports Dashboard',
            'members' => 'Member Registration Report',
            'savings' => 'Savings Transactions Report',
            'loans' => 'Loan Portfolio Report',
            'repayments' => 'Loan Repayments Report',
            'overdue' => 'Overdue Loans Report',
            'transactions' => 'Financial Transactions Report',
            'cash' => 'Cash Drawer & Collections Report',
        ];
    }

    /**
     * Get overall reports dashboard figures.
     */
    public function getOverview(): array
    {
        $members = $this->db->query("
            SELECT
                COUNT(*) AS total_members,
                SUM(status = 'ACTIVE') AS active_members,
                SUM(status = 'PENDING') AS pending_members,
                SUM(status = 'EXITED') AS exited_members
            FROM members
        ")->fetch(PDO::FETCH_ASSOC) ?: [];

        $savings = $this->db->query("
            SELECT
                COUNT(*) AS savings_accounts,
                COALESCE(SUM(ledger_balance), 0) AS total_savings,
                COALESCE(SUM(reserved_balance), 0) AS reserved_savings,
                COALESCE(SUM(available_balance), 0) AS available_savings
            FROM savings_accounts
            WHERE status <> 'CLOSED'
        ")->fetch(PDO::FETCH_ASSOC) ?: [];

        $loans = $this->db->query("
            SELECT
                COUNT(*) AS total_loans,
                SUM(
                    CASE
                        WHEN loan_status IN (
                            'ACTIVE',
                            'OVERDUE',
                            'PARTIALLY_DISBURSED'
                        )
                        THEN 1 ELSE 0
                    END
                ) AS active_loans,
                COALESCE(SUM(total_disbursed), 0) AS total_disbursed,
                COALESCE(SUM(outstanding_principal), 0) AS outstanding_principal,
                COALESCE(SUM(accrued_interest), 0) AS accrued_interest
            FROM loans
            WHERE loan_status <> 'CANCELLED'
        ")->fetch(PDO::FETCH_ASSOC) ?: [];

        $transactions = $this->db->query("
            SELECT
                COUNT(*) AS total_transactions,

                COALESCE(
                    SUM(
                        CASE
                            WHEN transaction_type = 'SAVINGS_DEPOSIT'
                            THEN amount ELSE 0
                        END
                    ), 0
                ) AS savings_deposits,

                COALESCE(
                    SUM(
                        CASE
                            WHEN transaction_type = 'SAVINGS_WITHDRAWAL'
                            THEN amount ELSE 0
                        END
                    ), 0
                ) AS savings_withdrawals,

                COALESCE(
                    SUM(
                        CASE
                            WHEN transaction_type = 'LOAN_REPAYMENT'
                            THEN amount ELSE 0
                        END
                    ), 0
                ) AS loan_repayments,

                COALESCE(
                    SUM(
                        CASE
                            WHEN transaction_type = 'LOAN_DISBURSEMENT'
                            THEN amount ELSE 0
                        END
                    ), 0
                ) AS loan_disbursements

            FROM financial_transactions
            WHERE status = 'POSTED'
        ")->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'members' => $members,
            'savings' => $savings,
            'loans' => $loans,
            'transactions' => $transactions,
        ];
    }

    /**
     * Generate a selected report.
     */
    public function getReport(
        string $type,
        string $fromDate,
        string $toDate
    ): array {
        if (
            !isset($this->getAvailableReports()[$type]) ||
            $type === 'overview'
        ) {
            throw new InvalidArgumentException('Invalid report selected.');
        }

        $fromDate = $this->validateDate($fromDate);
        $toDate = $this->validateDate($toDate);

        if ($fromDate > $toDate) {
            throw new InvalidArgumentException(
                'The start date cannot be after the end date.'
            );
        }

        return match ($type) {
            'members' => $this->membersReport($fromDate, $toDate),
            'savings' => $this->savingsReport($fromDate, $toDate),
            'loans' => $this->loansReport($fromDate, $toDate),
            'repayments' => $this->repaymentsReport($fromDate, $toDate),
            'overdue' => $this->overdueReport($fromDate, $toDate),
            'transactions' => $this->transactionsReport($fromDate, $toDate),
            'cash' => $this->cashReport($fromDate, $toDate),
            default => throw new InvalidArgumentException('Unsupported report.')
        };
    }

    /**
     * Member registration report.
     */
    private function membersReport(string $from, string $to): array
    {
        $stmt = $this->db->prepare("
            SELECT
                m.membership_number,
                CONCAT_WS(
                    ' ',
                    m.first_name,
                    m.middle_name,
                    m.last_name
                ) AS member_name,
                m.phone,
                m.gender,
                m.business_sector,
                m.registration_date,
                m.status

            FROM members m

            WHERE m.registration_date >= :from_date
              AND m.registration_date < DATE_ADD(:to_date, INTERVAL 1 DAY)

            ORDER BY m.registration_date DESC, m.member_id DESC
            LIMIT 1000
        ");

        $stmt->execute([
            'from_date' => $from,
            'to_date' => $to,
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'title' => 'Member Registration Report',
            'description' => 'Members registered within the selected period.',
            'columns' => [
                'membership_number' => 'Membership No.',
                'member_name' => 'Member Name',
                'phone' => 'Phone',
                'gender' => 'Gender',
                'business_sector' => 'Business Sector',
                'registration_date' => 'Registration Date',
                'status' => 'Status',
            ],
            'rows' => $rows,
            'summary' => [
                'Total records' => count($rows),
            ],
        ];
    }

    /**
     * Savings transactions report.
     */
    private function savingsReport(string $from, string $to): array
    {
        $stmt = $this->db->prepare("
            SELECT
                st.transaction_reference,
                m.membership_number,
                CONCAT_WS(
                    ' ',
                    m.first_name,
                    m.middle_name,
                    m.last_name
                ) AS member_name,
                sa.account_number,
                st.transaction_type,
                st.amount,
                st.balance_before,
                st.balance_after,
                st.transaction_status,
                st.transaction_at,
                u.full_name AS processed_by

            FROM savings_transactions st

            INNER JOIN savings_accounts sa
                ON sa.savings_account_id = st.savings_account_id

            INNER JOIN members m
                ON m.member_id = sa.member_id

            LEFT JOIN users u
                ON u.user_id = st.processed_by

            WHERE st.transaction_at >= :from_date
              AND st.transaction_at < DATE_ADD(:to_date, INTERVAL 1 DAY)

            ORDER BY st.transaction_at DESC,
                     st.savings_transaction_id DESC
        ");

        $stmt->execute([
            'from_date' => $from,
            'to_date' => $to,
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $totals = $this->fetchSavingsTotals($from, $to);

        return [
            'title' => 'Savings Transactions Report',
            'description' => 'Savings deposits, withdrawals and account balances.',
            'columns' => [
                'transaction_reference' => 'Reference',
                'membership_number' => 'Membership No.',
                'member_name' => 'Member',
                'account_number' => 'Account No.',
                'transaction_type' => 'Type',
                'amount' => 'Amount',
                'balance_before' => 'Balance Before',
                'balance_after' => 'Balance After',
                'transaction_status' => 'Status',
                'transaction_at' => 'Date',
                'processed_by' => 'Processed By',
            ],
            'rows' => $rows,
            'summary' => [
                'Total records' => count($rows),
            ],
            'financial_summary' => $totals,
        ];
    }

    /**
     * Savings transaction totals.
     */
    private function fetchSavingsTotals(string $from, string $to): array
    {
        $stmt = $this->db->prepare("
            SELECT
                COALESCE(
                    SUM(
                        CASE
                            WHEN transaction_type = 'DEPOSIT'
                             AND transaction_status = 'POSTED'
                            THEN amount ELSE 0
                        END
                    ), 0
                ) AS deposits,

                COALESCE(
                    SUM(
                        CASE
                            WHEN transaction_type = 'WITHDRAWAL'
                             AND transaction_status = 'POSTED'
                            THEN amount ELSE 0
                        END
                    ), 0
                ) AS withdrawals

            FROM savings_transactions

            WHERE transaction_at >= :from_date
              AND transaction_at < DATE_ADD(:to_date, INTERVAL 1 DAY)
        ");

        $stmt->execute([
            'from_date' => $from,
            'to_date' => $to,
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Loan portfolio report.
     */
    private function loansReport(string $from, string $to): array
    {
        $stmt = $this->db->prepare("
            SELECT
                l.loan_number,
                CONCAT_WS(
                    ' ',
                    b.first_name,
                    b.middle_name,
                    b.last_name
                ) AS borrower_name,
                b.phone,
                m.membership_number,
                lp.product_name,
                l.approved_principal,
                l.total_disbursed,
                l.outstanding_principal,
                l.accrued_interest,
                l.interest_rate_monthly,
                l.repayment_method,
                l.approval_date,
                l.maturity_date,
                l.loan_status

            FROM loans l

            INNER JOIN borrowers b
                ON b.borrower_id = l.borrower_id

            LEFT JOIN members m
                ON m.member_id = b.member_id

            INNER JOIN loan_products lp
                ON lp.loan_product_id = l.loan_product_id

            WHERE l.approval_date >= :from_date
              AND l.approval_date < DATE_ADD(:to_date, INTERVAL 1 DAY)

            ORDER BY l.approval_date DESC, l.loan_id DESC
            LIMIT 1000
        ");

        $stmt->execute([
            'from_date' => $from,
            'to_date' => $to,
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'title' => 'Loan Portfolio Report',
            'description' => 'Loans approved during the selected period.',
            'columns' => [
                'loan_number' => 'Loan No.',
                'borrower_name' => 'Borrower',
                'membership_number' => 'Membership No.',
                'phone' => 'Phone',
                'product_name' => 'Loan Product',
                'approved_principal' => 'Approved Principal',
                'total_disbursed' => 'Disbursed',
                'outstanding_principal' => 'Outstanding Principal',
                'accrued_interest' => 'Accrued Interest',
                'interest_rate_monthly' => 'Monthly Rate (%)',
                'repayment_method' => 'Repayment Method',
                'approval_date' => 'Approval Date',
                'maturity_date' => 'Maturity Date',
                'loan_status' => 'Status',
            ],
            'rows' => $rows,
            'summary' => [
                'Total loans' => count($rows),
                'Approved principal' => array_sum(
                    array_column($rows, 'approved_principal')
                ),
                'Total disbursed' => array_sum(
                    array_column($rows, 'total_disbursed')
                ),
                'Outstanding principal' => array_sum(
                    array_column($rows, 'outstanding_principal')
                ),
                'Accrued interest' => array_sum(
                    array_column($rows, 'accrued_interest')
                ),
            ],
        ];
    }

    /**
     * Loan repayments report.
     */
    private function repaymentsReport(string $from, string $to): array
    {
        $stmt = $this->db->prepare("
            SELECT
                ft.transaction_reference,
                ft.transaction_date,
                ft.amount,
                ft.payment_method,
                ft.status,

                l.loan_number,

                CONCAT_WS(
                    ' ',
                    b.first_name,
                    b.middle_name,
                    b.last_name
                ) AS borrower_name,

                m.membership_number,

                COALESCE(
                    SUM(
                        CASE
                            WHEN ta.allocation_type = 'LOAN_INTEREST'
                            THEN ta.amount ELSE 0
                        END
                    ), 0
                ) AS interest_paid,

                COALESCE(
                    SUM(
                        CASE
                            WHEN ta.allocation_type = 'LOAN_PRINCIPAL'
                            THEN ta.amount ELSE 0
                        END
                    ), 0
                ) AS principal_paid

            FROM financial_transactions ft

            LEFT JOIN borrowers b
                ON b.borrower_id = ft.borrower_id

            LEFT JOIN members m
                ON m.member_id = COALESCE(
                    ft.member_id,
                    b.member_id
                )

            LEFT JOIN transaction_allocations ta
                ON ta.financial_transaction_id =
                   ft.financial_transaction_id

            LEFT JOIN loans l
                ON l.loan_id = ta.loan_id

            WHERE ft.transaction_type = 'LOAN_REPAYMENT'
              AND ft.status = 'POSTED'
              AND ft.transaction_date >= :from_date
              AND ft.transaction_date < DATE_ADD(:to_date, INTERVAL 1 DAY)

            GROUP BY
                ft.financial_transaction_id,
                ft.transaction_reference,
                ft.transaction_date,
                ft.amount,
                ft.payment_method,
                ft.status,
                l.loan_number,
                b.first_name,
                b.middle_name,
                b.last_name,
                m.membership_number

            ORDER BY ft.transaction_date DESC
            LIMIT 1000
        ");

        $stmt->execute([
            'from_date' => $from,
            'to_date' => $to,
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'title' => 'Loan Repayments Report',
            'description' => 'Posted loan repayments and their interest/principal allocations.',
            'columns' => [
                'transaction_reference' => 'Reference',
                'transaction_date' => 'Date',
                'loan_number' => 'Loan No.',
                'borrower_name' => 'Borrower',
                'membership_number' => 'Membership No.',
                'amount' => 'Total Paid',
                'interest_paid' => 'Interest Paid',
                'principal_paid' => 'Principal Paid',
                'payment_method' => 'Payment Method',
                'status' => 'Status',
            ],
            'rows' => $rows,
            'summary' => [
                'Total repayments' => count($rows),
                'Total received' => array_sum(array_column($rows, 'amount')),
                'Interest received' => array_sum(array_column($rows, 'interest_paid')),
                'Principal received' => array_sum(array_column($rows, 'principal_paid')),
            ],
        ];
    }

    /**
     * Overdue loans report.
     */
    private function overdueReport(string $from, string $to): array
    {
        $stmt = $this->db->prepare("
            SELECT
                l.loan_number,
                CONCAT_WS(
                    ' ',
                    b.first_name,
                    b.middle_name,
                    b.last_name
                ) AS borrower_name,
                b.phone,
                m.membership_number,
                l.maturity_date,
                l.outstanding_principal,
                l.accrued_interest,
                COUNT(s.loan_schedule_id) AS overdue_installments,

                COALESCE(
                    SUM(
                        GREATEST(
                            s.total_due - s.principal_paid - s.interest_paid,
                            0
                        )
                    ), 0
                ) AS overdue_installment_amount,

                MIN(s.due_date) AS earliest_overdue_date

            FROM loans l

            INNER JOIN borrowers b
                ON b.borrower_id = l.borrower_id

            LEFT JOIN members m
                ON m.member_id = b.member_id

            INNER JOIN loan_schedules s
                ON s.loan_id = l.loan_id

            WHERE s.due_date < CURRENT_DATE()
              AND s.due_date >= :from_date
              AND s.due_date < DATE_ADD(:to_date, INTERVAL 1 DAY)
              AND s.installment_status NOT IN ('PAID', 'CANCELLED')
              AND l.loan_status IN ('ACTIVE', 'OVERDUE')

            GROUP BY
                l.loan_id,
                l.loan_number,
                b.first_name,
                b.middle_name,
                b.last_name,
                b.phone,
                m.membership_number,
                l.maturity_date,
                l.outstanding_principal,
                l.accrued_interest

            HAVING overdue_installment_amount > 0

            ORDER BY earliest_overdue_date ASC
            LIMIT 1000
        ");

        $stmt->execute([
            'from_date' => $from,
            'to_date' => $to,
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'title' => 'Overdue Loans Report',
            'description' => 'Unpaid loan instalments whose due dates have passed.',
            'columns' => [
                'loan_number' => 'Loan No.',
                'borrower_name' => 'Borrower',
                'membership_number' => 'Membership No.',
                'phone' => 'Phone',
                'earliest_overdue_date' => 'Oldest Due Date',
                'overdue_installments' => 'Overdue Instalments',
                'overdue_installment_amount' => 'Overdue Amount',
                'outstanding_principal' => 'Outstanding Principal',
                'accrued_interest' => 'Accrued Interest',
                'maturity_date' => 'Maturity Date',
            ],
            'rows' => $rows,
            'summary' => [
                'Overdue loans' => count($rows),
                'Overdue instalment amount' => array_sum(
                    array_column($rows, 'overdue_installment_amount')
                ),
                'Outstanding principal' => array_sum(
                    array_column($rows, 'outstanding_principal')
                ),
            ],
        ];
    }

    /**
     * Financial transactions report.
     */
    private function transactionsReport(string $from, string $to): array
    {
        $stmt = $this->db->prepare("
            SELECT
                ft.transaction_reference,
                ft.transaction_type,
                ft.transaction_date,
                ft.amount,
                ft.payment_method,
                ft.external_reference,
                ft.status,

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

                COALESCE(
                    m.membership_number,
                    borrower_member.membership_number
                ) AS membership_number,

                processor.full_name AS processed_by

            FROM financial_transactions ft

            LEFT JOIN members m
                ON m.member_id = ft.member_id

            LEFT JOIN borrowers b
                ON b.borrower_id = ft.borrower_id

            LEFT JOIN members borrower_member
                ON borrower_member.member_id = b.member_id

            LEFT JOIN users processor
                ON processor.user_id = ft.processed_by

            WHERE ft.transaction_date >= :from_date
              AND ft.transaction_date < DATE_ADD(:to_date, INTERVAL 1 DAY)

            ORDER BY ft.transaction_date DESC
            LIMIT 1000
        ");

        $stmt->execute([
            'from_date' => $from,
            'to_date' => $to,
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'title' => 'Financial Transactions Report',
            'description' => 'Financial transactions recorded during the selected period.',
            'columns' => [
                'transaction_reference' => 'Reference',
                'transaction_type' => 'Transaction Type',
                'transaction_date' => 'Date',
                'customer_name' => 'Customer',
                'membership_number' => 'Membership No.',
                'amount' => 'Amount',
                'payment_method' => 'Payment Method',
                'external_reference' => 'External Reference',
                'status' => 'Status',
                'processed_by' => 'Processed By',
            ],
            'rows' => $rows,
            'summary' => [
                'Total records' => count($rows),
                'Posted amount' => array_sum(
                    array_map(
                        static fn (array $row): float =>
                            ($row['status'] ?? '') === 'POSTED'
                                ? (float) $row['amount']
                                : 0.0,
                        $rows
                    )
                ),
            ],
        ];
    }

    /**
     * Cash drawer and teller collection report.
     *
     * This report deliberately does not use cash_reconciliations.
     *
     * A cash session represents the shared physical cash drawer.
     * Collection batches represent individual cashier collection
     * periods within that shared drawer.
     *
     * Confirming a collection batch does not close the cash session.
     */
    private function cashReport(string $from, string $to): array
    {
        /*
         * Shared cash drawer sessions.
         *
         * teller_user_id is the user who opened the shared drawer.
         * It is not necessarily the cashier who processed movements.
         *
         * All cash movements are included, including historical
         * movements that do not have a collection_batch_id.
         */
        $stmt = $this->db->prepare("
            SELECT
                cs.cash_session_id,
                ca.account_name,

                opener.full_name AS opened_by,

                COALESCE(cs.opening_balance, 0) AS opening_balance,

                COALESCE(m.total_received, 0) AS total_cash_received,
                COALESCE(m.total_paid, 0) AS total_cash_paid,

                (
                    COALESCE(cs.opening_balance, 0)
                    + COALESCE(m.total_received, 0)
                    - COALESCE(m.total_paid, 0)
                ) AS expected_cash_balance,

                cs.opened_at,
                cs.closed_at,

                CASE
                    WHEN cs.status = 'RECONCILED' THEN 'CLOSED'
                    ELSE cs.status
                END AS session_status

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

                GROUP BY cash_session_id
            ) m
                ON m.cash_session_id = cs.cash_session_id

            WHERE cs.opened_at >= :from_date
              AND cs.opened_at < DATE_ADD(:to_date, INTERVAL 1 DAY)

            ORDER BY
                cs.opened_at DESC,
                cs.cash_session_id DESC

            LIMIT 1000
        ");

        $stmt->execute([
            'from_date' => $from,
            'to_date' => $to,
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        /*
         * Teller collection batches.
         *
         * Confirmed batches use their saved confirmation totals.
         * Open batches use their live movement totals.
         *
         * This is separate from the shared drawer session balance.
         */
        $batchStmt = $this->db->prepare("
            SELECT
                COUNT(*) AS total_batches,

                SUM(
                    CASE
                        WHEN cb.status = 'OPEN' THEN 1
                        ELSE 0
                    END
                ) AS open_batches,

                SUM(
                    CASE
                        WHEN cb.status = 'CONFIRMED' THEN 1
                        ELSE 0
                    END
                ) AS confirmed_batches,

                COALESCE(
                    SUM(
                        CASE
                            WHEN cb.status = 'CONFIRMED'
                            THEN cb.total_cash_received
                            ELSE COALESCE(m.total_received, 0)
                        END
                    ), 0
                ) AS collection_cash_received,

                COALESCE(
                    SUM(
                        CASE
                            WHEN cb.status = 'CONFIRMED'
                            THEN cb.total_cash_paid
                            ELSE COALESCE(m.total_paid, 0)
                        END
                    ), 0
                ) AS collection_cash_paid,

                COALESCE(
                    SUM(
                        CASE
                            WHEN cb.status = 'CONFIRMED'
                            THEN cb.net_cash
                            ELSE (
                                COALESCE(m.total_received, 0)
                                - COALESCE(m.total_paid, 0)
                            )
                        END
                    ), 0
                ) AS collection_net_cash

            FROM cashier_collection_batches cb

            INNER JOIN cash_sessions cs
                ON cs.cash_session_id = cb.cash_session_id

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
            ) m
                ON m.collection_batch_id = cb.collection_batch_id

            WHERE cb.opened_at >= :from_date
              AND cb.opened_at < DATE_ADD(:to_date, INTERVAL 1 DAY)
        ");

        $batchStmt->execute([
            'from_date' => $from,
            'to_date' => $to,
        ]);

        $collectionSummary = $batchStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        /*
         * Normalize empty aggregate values.
         */
        $collectionSummary = array_merge([
            'total_batches' => 0,
            'open_batches' => 0,
            'confirmed_batches' => 0,
            'collection_cash_received' => 0,
            'collection_cash_paid' => 0,
            'collection_net_cash' => 0,
        ], $collectionSummary);

        /*
         * Normalize legacy session status for display.
         * No historical database records are changed.
         */
        foreach ($rows as &$row) {
            if (($row['session_status'] ?? '') === 'RECONCILED') {
                $row['session_status'] = 'CLOSED';
            }
        }
        unset($row);

        return [
            'title' => 'Cash Drawer & Teller Collections Report',

            'description' =>
                'Shared cash drawer sessions and individual teller collection periods. ' .
                'Confirming a teller collection does not close the shared cash drawer.',

            'columns' => [
                'cash_session_id' => 'Drawer Session',
                'account_name' => 'Cash Account',
                'opened_by' => 'Opened By',
                'opening_balance' => 'Opening Balance',
                'total_cash_received' => 'Cash Received',
                'total_cash_paid' => 'Cash Paid',
                'expected_cash_balance' => 'Expected Cash Balance',
                'session_status' => 'Drawer Status',
                'opened_at' => 'Opened',
                'closed_at' => 'Closed',
            ],

            'rows' => $rows,

            'summary' => [
                'Total drawer sessions' => count($rows),

                'Cash received' => array_sum(
                    array_map(
                        static fn (array $row): float =>
                            (float) ($row['total_cash_received'] ?? 0),
                        $rows
                    )
                ),

                'Cash paid' => array_sum(
                    array_map(
                        static fn (array $row): float =>
                            (float) ($row['total_cash_paid'] ?? 0),
                        $rows
                    )
                ),

                'Expected cash balance' => array_sum(
                    array_map(
                        static fn (array $row): float =>
                            (float) ($row['expected_cash_balance'] ?? 0),
                        $rows
                    )
                ),
            ],

            'collection_summary' => $collectionSummary,
        ];
    }

    /**
     * Validate report date.
     */
    private function validateDate(string $date): string
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (
            !$parsed ||
            $parsed->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                'Please provide valid report dates.'
            );
        }

        return $date;
    }
}
