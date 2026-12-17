<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use DateTimeImmutable;
use PDO;
use RuntimeException;
use Throwable;

final class InterestAccrualService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * Public read-only preview.
     *
     * This method does not insert accruals, update balances,
     * or create journal entries.
     */
    public function previewLoan(
        int $loanId,
        string $asOfDate
    ): array {
        if ($loanId < 1) {
            throw new RuntimeException('Invalid loan ID.');
        }

        $asOfDate = $this->validDate($asOfDate);

        $loan = $this->getLoanForAccrual($loanId);

        if (!$loan) {
            throw new RuntimeException('Loan record was not found.');
        }

        $rate = (float) $loan['interest_rate_monthly'];

        if (!is_finite($rate) || $rate < 0) {
            throw new RuntimeException('Invalid monthly interest rate.');
        }

        if (in_array(
            $loan['loan_status'],
            ['SETTLED', 'CANCELLED', 'WRITTEN_OFF'],
            true
        )) {
            return [
                'loan_id' => $loanId,
                'as_of_date' => $asOfDate,
                'periods' => [],
                'total_interest' => 0.00,
                'message' => 'This loan is not open for interest accrual.',
            ];
        }

        $tranches = $this->getActiveTranches($loanId);

        $periods = [];
        $totalInterest = 0.00;

        foreach ($tranches as $tranche) {
            $firstDate = $this->validDate(
                $tranche['first_interest_date']
            );

            $nextDate = $this->validDate(
                $tranche['next_interest_date']
            );

            if ($nextDate < $firstDate) {
                throw new RuntimeException(
                    'A tranche has an invalid interest date.'
                );
            }

            while ($nextDate <= $asOfDate) {
                $periodStart = $this->previousPeriodStart(
                    $firstDate,
                    $nextDate
                );

                $existing = $this->findExistingAccrual(
                    (int) $tranche['loan_disbursement_id'],
                    $periodStart
                );

                $principal = $this->principalAtDate(
                    (int) $tranche['loan_disbursement_id'],
                    (float) $tranche['original_principal'],
                    $nextDate
                );

                $interest = round(
                    $principal * ($rate / 100),
                    2
                );

                $periods[] = [
                    'loan_disbursement_id' =>
                        (int) $tranche['loan_disbursement_id'],

                    'disbursement_reference' =>
                        $tranche['disbursement_reference'],

                    'period_start' => $periodStart,
                    'accrual_date' => $nextDate,

                    'principal_basis' => $principal,
                    'monthly_rate' => $rate,
                    'interest_amount' => $interest,

                    'existing_status' =>
                        $existing['status'] ?? null,

                    'action' => $existing
                        ? 'ALREADY_RECORDED'
                        : 'NEW_ACCRUAL',
                ];

                if (!$existing) {
                    $totalInterest = round(
                        $totalInterest + $interest,
                        2
                    );
                }

                $nextDate = $this->nextAnniversary(
                    $firstDate,
                    $nextDate
                );
            }
        }

        return [
            'loan_id' => $loanId,
            'loan_number' => $loan['loan_number'],
            'as_of_date' => $asOfDate,
            'monthly_rate' => $rate,
            'periods' => $periods,
            'total_interest' => $totalInterest,
            'message' => 'Preview only. No financial records were changed.',
        ];
    }

    /**
     * Standalone accrual operation.
     */
    public function accrueLoan(
        int $loanId,
        int $userId,
        ?string $asOfDate = null
    ): array {
        if ($loanId < 1 || $userId < 1) {
            throw new RuntimeException(
                'A valid loan and user are required.'
            );
        }

        $date = $this->validDate(
            $asOfDate ?? date('Y-m-d')
        );

        $this->db->beginTransaction();

        try {
            $result = $this->accrueLoanWithinTransaction(
                $loanId,
                $userId,
                $date
            );

            $this->db->commit();

            return $result;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Called by LoanRepaymentService inside its transaction.
     */
    public function accrueLoanWithinTransaction(
        int $loanId,
        int $userId,
        string $asOfDate
    ): array {
        if (!$this->db->inTransaction()) {
            throw new RuntimeException(
                'Interest accrual requires an active database transaction.'
            );
        }

        if ($loanId < 1 || $userId < 1) {
            throw new RuntimeException(
                'A valid loan and user are required.'
            );
        }

        $asOfDate = $this->validDate($asOfDate);

        $loan = $this->getLoanForAccrual($loanId, true);

        if (!$loan) {
            throw new RuntimeException('Loan record was not found.');
        }

        if (in_array(
            $loan['loan_status'],
            ['SETTLED', 'CANCELLED', 'WRITTEN_OFF'],
            true
        )) {
            return [
                'periods' => 0,
                'interest' => 0.00,
            ];
        }

        $rate = (float) $loan['interest_rate_monthly'];

        if (!is_finite($rate) || $rate < 0) {
            throw new RuntimeException(
                'The loan has an invalid monthly interest rate.'
            );
        }

        $tranches = $this->getActiveTranches($loanId, true);

        $periodsPosted = 0;
        $totalInterest = 0.00;

        $insert = $this->db->prepare(
            "INSERT INTO loan_interest_accruals
            (
                loan_id,
                loan_disbursement_id,
                period_start,
                accrual_date,
                principal_basis,
                monthly_rate,
                interest_amount,
                status,
                calculated_by
            )
            VALUES
            (
                :loan_id,
                :disbursement_id,
                :period_start,
                :accrual_date,
                :principal,
                :rate,
                :interest,
                'POSTED',
                :user_id
            )"
        );

        $updateTranche = $this->db->prepare(
            "UPDATE loan_disbursement_balances
             SET next_interest_date = :next_date
             WHERE loan_disbursement_balance_id = :id"
        );

        $updateLoan = $this->db->prepare(
            "UPDATE loans
             SET accrued_interest = accrued_interest + :interest
             WHERE loan_id = :id"
        );

        foreach ($tranches as $tranche) {
            $firstDate = $this->validDate(
                $tranche['first_interest_date']
            );

            $nextDate = $this->validDate(
                $tranche['next_interest_date']
            );

            if ($nextDate < $firstDate) {
                throw new RuntimeException(
                    'A tranche has an invalid next interest date.'
                );
            }

            $tranchePeriods = 0;

            while ($nextDate <= $asOfDate) {
                $periodStart = $this->previousPeriodStart(
                    $firstDate,
                    $nextDate
                );

                /*
                 * Protect against duplicate accruals.
                 *
                 * The database also has a unique key on:
                 * loan_disbursement_id + period_start.
                 */
                $existing = $this->findExistingAccrual(
                    (int) $tranche['loan_disbursement_id'],
                    $periodStart
                );

                if ($existing) {
                    if ($existing['status'] === 'REVERSED') {
                        throw new RuntimeException(
                            'An accrual for tranche '
                            . $tranche['disbursement_reference']
                            . ' and period '
                            . $periodStart
                            . ' has been reversed. It requires accounting review.'
                        );
                    }

                    /*
                     * Already posted. Do not add the interest
                     * to the loan balance a second time.
                     */
                    $nextDate = $this->nextAnniversary(
                        $firstDate,
                        $nextDate
                    );

                    $updateTranche->execute([
                        'next_date' => $nextDate,
                        'id' => (int) $tranche[
                            'loan_disbursement_balance_id'
                        ],
                    ]);

                    continue;
                }

                /*
                 * Reconstruct principal outstanding immediately
                 * before this anniversary.
                 *
                 * Repayments dated on the anniversary itself are
                 * excluded because accrual is processed before
                 * repayment allocation on that date.
                 */
                $principal = $this->principalAtDate(
                    (int) $tranche['loan_disbursement_id'],
                    (float) $tranche['original_principal'],
                    $nextDate
                );

                $interest = round(
                    $principal * ($rate / 100),
                    2
                );

                $insert->execute([
                    'loan_id' => $loanId,
                    'disbursement_id' =>
                        (int) $tranche['loan_disbursement_id'],
                    'period_start' => $periodStart,
                    'accrual_date' => $nextDate,
                    'principal' => number_format(
                        $principal,
                        2,
                        '.',
                        ''
                    ),
                    'rate' => number_format(
                        $rate,
                        4,
                        '.',
                        ''
                    ),
                    'interest' => number_format(
                        $interest,
                        2,
                        '.',
                        ''
                    ),
                    'user_id' => $userId,
                ]);

                $accrualId = (int) $this->db->lastInsertId();

                if ($interest > 0) {
                    $this->postAccrualJournal(
                        $accrualId,
                        $loanId,
                        $userId,
                        $nextDate,
                        $interest
                    );

                    $updateLoan->execute([
                        'interest' => number_format(
                            $interest,
                            2,
                            '.',
                            ''
                        ),
                        'id' => $loanId,
                    ]);
                }

                $periodsPosted++;
                $tranchePeriods++;

                $totalInterest = round(
                    $totalInterest + $interest,
                    2
                );

                $nextDate = $this->nextAnniversary(
                    $firstDate,
                    $nextDate
                );

                $updateTranche->execute([
                    'next_date' => $nextDate,
                    'id' => (int) $tranche[
                        'loan_disbursement_balance_id'
                    ],
                ]);
            }
        }

        return [
            'periods' => $periodsPosted,
            'interest' => $totalInterest,
        ];
    }

    /**
     * Retrieve loan and optionally lock it.
     */
    private function getLoanForAccrual(
        int $loanId,
        bool $lock = false
    ): ?array {
        $sql = "SELECT
                    loan_id,
                    loan_number,
                    accrued_interest,
                    interest_rate_monthly,
                    loan_status
                FROM loans
                WHERE loan_id = :id";

        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $loanId]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Retrieve active posted tranches.
     */
    private function getActiveTranches(
        int $loanId,
        bool $lock = false
    ): array {
        $sql = "SELECT
                    b.loan_disbursement_balance_id,
                    b.loan_disbursement_id,
                    b.original_principal,
                    b.outstanding_principal,
                    b.first_interest_date,
                    b.next_interest_date,
                    b.status,
                    d.disbursement_reference,
                    d.disbursement_date
                FROM loan_disbursement_balances b
                INNER JOIN loan_disbursements d
                    ON d.loan_disbursement_id =
                        b.loan_disbursement_id
                WHERE b.loan_id = :loan_id
                  AND b.status = 'ACTIVE'
                  AND d.status = 'POSTED'
                ORDER BY
                    d.disbursement_date ASC,
                    d.loan_disbursement_id ASC";

        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['loan_id' => $loanId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Calculate principal outstanding immediately before
     * the supplied anniversary date.
     *
     * Original principal less posted principal repayments
     * recorded strictly before the anniversary date.
     */
    private function principalAtDate(
        int $disbursementId,
        float $originalPrincipal,
        string $anniversaryDate
    ): float {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(ta.amount), 0)
             FROM transaction_allocations ta
             INNER JOIN financial_transactions ft
                ON ft.financial_transaction_id =
                    ta.financial_transaction_id
             WHERE ta.loan_disbursement_id = :disbursement_id
               AND ta.allocation_type = 'LOAN_PRINCIPAL'
               AND ft.transaction_type = 'LOAN_REPAYMENT'
               AND ft.status = 'POSTED'
               AND ft.transaction_date < :anniversary_date"
        );

        $stmt->execute([
            'disbursement_id' => $disbursementId,
            'anniversary_date' => $anniversaryDate . ' 00:00:00',
        ]);

        $principalPaid = (float) $stmt->fetchColumn();

        $principal = round(
            $originalPrincipal - $principalPaid,
            2
        );

        if ($principal < -0.01) {
            throw new RuntimeException(
                'Historical principal calculations produced a negative balance. Review the repayment allocations.'
            );
        }

        return max(0.00, $principal);
    }

    /**
     * Find an existing accrual for a tranche and period.
     */
    private function findExistingAccrual(
        int $disbursementId,
        string $periodStart
    ): ?array {
        $stmt = $this->db->prepare(
            "SELECT
                loan_interest_accrual_id,
                status,
                interest_amount
             FROM loan_interest_accruals
             WHERE loan_disbursement_id = :disbursement_id
               AND period_start = :period_start
             LIMIT 1"
        );

        $stmt->execute([
            'disbursement_id' => $disbursementId,
            'period_start' => $periodStart,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Post monthly interest journal.
     *
     * Debit: 1210 Interest Receivable
     * Credit: 4100 Loan Interest Income
     */
    private function postAccrualJournal(
        int $accrualId,
        int $loanId,
        int $userId,
        string $date,
        float $amount
    ): void {
        $receivable = $this->accountId('1210', 'ASSET');
        $income = $this->accountId('4100', 'INCOME');

        $periodId = $this->openAccountingPeriod($date);

        $journalNumber =
            'JINT-' .
            date('Ymd', strtotime($date)) .
            '-' .
            str_pad(
                (string) $accrualId,
                8,
                '0',
                STR_PAD_LEFT
            );

        $header = $this->db->prepare(
            "INSERT INTO journal_entries
            (
                journal_number,
                accounting_period_id,
                entry_date,
                description,
                source_type,
                source_id,
                status,
                created_by,
                posted_by,
                posted_at
            )
            VALUES
            (
                :number,
                :period,
                :date,
                :description,
                'LOAN_INTEREST_ACCRUAL',
                :source_id,
                'POSTED',
                :created_by,
                :posted_by,
                CURRENT_TIMESTAMP
            )"
        );

        $header->execute([
            'number' => $journalNumber,
            'period' => $periodId,
            'date' => $date,
            'description' =>
                'Monthly interest accrued for loan #' . $loanId,
            'source_id' => $accrualId,
            'created_by' => $userId,
            'posted_by' => $userId,
        ]);

        $journalId = (int) $this->db->lastInsertId();

        $this->insertJournalLine(
            $journalId,
            $receivable,
            'Interest receivable',
            $amount,
            0,
            $loanId
        );

        $this->insertJournalLine(
            $journalId,
            $income,
            'Loan interest income',
            0,
            $amount,
            $loanId
        );
    }

    private function insertJournalLine(
        int $journalId,
        int $accountId,
        string $description,
        float $debit,
        float $credit,
        int $loanId
    ): void {
        $stmt = $this->db->prepare(
            "INSERT INTO journal_entry_lines
            (
                journal_entry_id,
                chart_account_id,
                line_description,
                debit_amount,
                credit_amount,
                loan_id
            )
            VALUES
            (
                :journal_id,
                :account_id,
                :description,
                :debit,
                :credit,
                :loan_id
            )"
        );

        $stmt->execute([
            'journal_id' => $journalId,
            'account_id' => $accountId,
            'description' => $description,
            'debit' => number_format($debit, 2, '.', ''),
            'credit' => number_format($credit, 2, '.', ''),
            'loan_id' => $loanId,
        ]);
    }

    private function accountId(
        string $code,
        string $type
    ): int {
        $stmt = $this->db->prepare(
            "SELECT chart_account_id
             FROM chart_of_accounts
             WHERE account_code = :code
               AND account_type = :type
               AND is_active = 1
             LIMIT 1"
        );

        $stmt->execute([
            'code' => $code,
            'type' => $type,
        ]);

        $id = (int) $stmt->fetchColumn();

        if ($id < 1) {
            throw new RuntimeException(
                'Required chart account ' . $code .
                ' is missing or inactive.'
            );
        }

        return $id;
    }

    private function openAccountingPeriod(string $date): int
    {
        $stmt = $this->db->prepare(
            "SELECT accounting_period_id
             FROM accounting_periods
             WHERE status = 'OPEN'
               AND start_date <= :period_start
               AND end_date >= :period_end
             ORDER BY start_date DESC
             LIMIT 1
             FOR UPDATE"
        );

        $stmt->execute([
            'period_start' => $date,
            'period_end' => $date,
        ]);

        $id = (int) $stmt->fetchColumn();

        if ($id < 1) {
            throw new RuntimeException(
                'No open accounting period covers ' . $date .
                '. Open the accounting period before posting interest.'
            );
        }

        return $id;
    }

    private function validDate(string $date): string
    {
        $parsed = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date
        );

        if (
            !$parsed ||
            $parsed->format('Y-m-d') !== $date
        ) {
            throw new RuntimeException(
                'Invalid date. Use YYYY-MM-DD.'
            );
        }

        return $date;
    }

    private function previousPeriodStart(
        string $firstDate,
        string $currentDueDate
    ): string {
        $first = new DateTimeImmutable($firstDate);
        $due = new DateTimeImmutable($currentDueDate);

        if ($due <= $first) {
            return $firstDate;
        }

        $monthDiff =
            (
                (int) $due->format('Y')
                - (int) $first->format('Y')
            ) * 12
            +
            (
                (int) $due->format('n')
                - (int) $first->format('n')
            );

        if ($monthDiff <= 1) {
            return $firstDate;
        }

        return $this->anniversaryAtOffset(
            $firstDate,
            $monthDiff - 1
        );
    }

    private function nextAnniversary(
        string $firstDate,
        string $currentDueDate
    ): string {
        $first = new DateTimeImmutable($firstDate);
        $current = new DateTimeImmutable($currentDueDate);

        $offset =
            (
                (int) $current->format('Y')
                - (int) $first->format('Y')
            ) * 12
            +
            (
                (int) $current->format('n')
                - (int) $first->format('n')
            )
            + 1;

        return $this->anniversaryAtOffset(
            $firstDate,
            $offset
        );
    }

    private function anniversaryAtOffset(
        string $firstDate,
        int $months
    ): string {
        $first = new DateTimeImmutable($firstDate);

        $targetMonth = $first
            ->modify('first day of this month')
            ->modify('+' . $months . ' months');

        $day = min(
            (int) $first->format('j'),
            (int) $targetMonth->format('t')
        );

        return $targetMonth
            ->setDate(
                (int) $targetMonth->format('Y'),
                (int) $targetMonth->format('n'),
                $day
            )
            ->format('Y-m-d');
    }
}
