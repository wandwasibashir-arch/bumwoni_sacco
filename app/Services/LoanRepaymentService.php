<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use DateTimeImmutable;
use PDO;
use RuntimeException;
use Throwable;

final class LoanRepaymentService
{
    private PDO $db;
    private InterestAccrualService $interestService;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
        $this->interestService = new InterestAccrualService($this->db);
    }

    public function getLoans(string $search = ''): array
    {
        $sql = "SELECT l.loan_id, l.loan_number, l.loan_status,
                       l.outstanding_principal, l.accrued_interest,
                       l.interest_rate_monthly, l.repayment_method,
                       b.borrower_type, b.first_name, b.middle_name,
                       b.last_name, b.phone, a.application_number
                FROM loans l
                INNER JOIN borrowers b ON b.borrower_id = l.borrower_id
                INNER JOIN loan_applications a
                    ON a.loan_application_id = l.loan_application_id
                WHERE l.loan_status IN
                    ('ACTIVE','OVERDUE','PARTIALLY_DISBURSED')";

        $params = [];

        if (trim($search) !== '') {
            $sql .= " AND (
                l.loan_number LIKE :loan_number
                OR a.application_number LIKE :application_number
                OR b.first_name LIKE :first_name
                OR b.last_name LIKE :last_name
                OR b.phone LIKE :phone
            )";

            $term = '%' . trim($search) . '%';

            $params = [
                'loan_number' => $term,
                'application_number' => $term,
                'first_name' => $term,
                'last_name' => $term,
                'phone' => $term,
            ];
        }

        $sql .= ' ORDER BY l.updated_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getLoan(int $loanId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT l.*, b.borrower_type, b.member_id,
                    b.first_name, b.middle_name, b.last_name,
                    b.phone, b.alternative_phone,
                    a.application_number, p.product_name
             FROM loans l
             INNER JOIN borrowers b ON b.borrower_id = l.borrower_id
             INNER JOIN loan_applications a
                ON a.loan_application_id = l.loan_application_id
             INNER JOIN loan_products p
                ON p.loan_product_id = l.loan_product_id
             WHERE l.loan_id = :id
             LIMIT 1"
        );

        $stmt->execute(['id' => $loanId]);

        $loan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$loan) {
            return null;
        }

        $loan['tranches'] = $this->getTranches($loanId);
        $loan['repayments'] = $this->getRepayments($loanId);
        $loan['cash_accounts'] = $this->getCashAccounts();

        $loan['flexible_projection'] =
            $loan['repayment_method'] === 'FLEXIBLE'
                ? $this->getFlexibleRepaymentProjection($loanId)
                : null;

        return $loan;
    }

    public function getTranches(int $loanId): array
    {
        $stmt = $this->db->prepare(
            "SELECT b.*, d.disbursement_reference,
                    d.disbursement_date,
                    d.amount AS disbursed_amount
             FROM loan_disbursement_balances b
             INNER JOIN loan_disbursements d
                ON d.loan_disbursement_id = b.loan_disbursement_id
             WHERE b.loan_id = :id
             ORDER BY d.disbursement_date ASC,
                      d.loan_disbursement_id ASC"
        );

        $stmt->execute(['id' => $loanId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Flexible repayment projection.
     * This method does not post interest or change balances.
     */
    public function getFlexibleRepaymentProjection(
        int $loanId,
        ?string $asOfDate = null
    ): array {
        $stmt = $this->db->prepare(
            "SELECT loan_id, loan_number, repayment_method,
                    outstanding_principal, accrued_interest,
                    interest_rate_monthly, maturity_date, loan_status
             FROM loans
             WHERE loan_id = :id
             LIMIT 1"
        );

        $stmt->execute(['id' => $loanId]);

        $loan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$loan) {
            throw new RuntimeException('Loan record was not found.');
        }

        if ($loan['repayment_method'] !== 'FLEXIBLE') {
            return [
                'rows' => [],
                'current_monthly_interest' => 0.0,
                'projected_future_interest' => 0.0,
                'outstanding_principal' => 0.0,
                'accrued_interest' => 0.0,
                'estimated_total_repayment' => 0.0,
                'maturity_date' => $loan['maturity_date'],
                'projection_date' => $asOfDate ?? date('Y-m-d'),
                'assumption' => '',
            ];
        }

        $today = $asOfDate ?? date('Y-m-d');

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $today);

        if (!$date || $date->format('Y-m-d') !== $today) {
            throw new RuntimeException('Invalid projection date.');
        }

        $principal = round(
            (float) $loan['outstanding_principal'],
            2
        );

        $accruedInterest = round(
            (float) $loan['accrued_interest'],
            2
        );

        $monthlyRate = (float) $loan['interest_rate_monthly'];
        $maturityDate = $loan['maturity_date'];

        $currentMonthlyInterest = round(
            $principal * ($monthlyRate / 100),
            2
        );

        $rows = [];
        $projectedFutureInterest = 0.0;

        if (
            $principal > 0 &&
            $maturityDate !== null &&
            $maturityDate !== ''
        ) {
            $maturity = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $maturityDate
            );

            if (
                !$maturity ||
                $maturity->format('Y-m-d') !== $maturityDate
            ) {
                throw new RuntimeException(
                    'The loan maturity date is invalid.'
                );
            }

            $tranches = $this->getTranches($loanId);

            foreach ($tranches as $tranche) {
                $tranchePrincipal = round(
                    (float) $tranche['outstanding_principal'],
                    2
                );

                if (
                    $tranchePrincipal <= 0 ||
                    $tranche['status'] !== 'ACTIVE' ||
                    empty($tranche['first_interest_date']) ||
                    empty($tranche['next_interest_date'])
                ) {
                    continue;
                }

                $anchor = DateTimeImmutable::createFromFormat(
                    '!Y-m-d',
                    $tranche['first_interest_date']
                );

                $nextDue = DateTimeImmutable::createFromFormat(
                    '!Y-m-d',
                    $tranche['next_interest_date']
                );

                if (!$anchor || !$nextDue) {
                    continue;
                }

                $anchorMonth =
                    ((int) $anchor->format('Y') * 12)
                    + (int) $anchor->format('n');

                $nextMonth =
                    ((int) $nextDue->format('Y') * 12)
                    + (int) $nextDue->format('n');

                $periodIndex = max(
                    1,
                    $nextMonth - $anchorMonth
                );

                $dueDate = $nextDue;

                while (
                    $dueDate <= $maturity &&
                    $periodIndex <= 600
                ) {
                    $interest = round(
                        $tranchePrincipal * ($monthlyRate / 100),
                        2
                    );

                    $dateKey = $dueDate->format('Y-m-d');

                    if (!isset($rows[$dateKey])) {
                        $rows[$dateKey] = [
                            'due_date' => $dateKey,
                            'estimated_principal' => 0.0,
                            'estimated_interest' => 0.0,
                            'status' => $dateKey <= $today
                                ? 'ACCRUAL_PENDING'
                                : 'PROJECTED',
                        ];
                    }

                    $rows[$dateKey]['estimated_principal'] = round(
                        $rows[$dateKey]['estimated_principal']
                            + $tranchePrincipal,
                        2
                    );

                    $rows[$dateKey]['estimated_interest'] = round(
                        $rows[$dateKey]['estimated_interest']
                            + $interest,
                        2
                    );

                    $projectedFutureInterest = round(
                        $projectedFutureInterest + $interest,
                        2
                    );

                    $periodIndex++;

                    $dueDate = $this->addMonthsToAnchor(
                        $anchor,
                        $periodIndex
                    );
                }
            }
        }

        ksort($rows);

        $rows = array_values($rows);

        return [
            'rows' => $rows,
            'current_monthly_interest' => $currentMonthlyInterest,
            'projected_future_interest' => $projectedFutureInterest,
            'outstanding_principal' => $principal,
            'accrued_interest' => $accruedInterest,
            'estimated_total_repayment' => round(
                $principal + $accruedInterest + $projectedFutureInterest,
                2
            ),
            'maturity_date' => $maturityDate,
            'projection_date' => $today,
            'assumption' =>
                'No further principal repayments before maturity.',
        ];
    }

    private function addMonthsToAnchor(
        DateTimeImmutable $anchor,
        int $months
    ): DateTimeImmutable {
        $year = (int) $anchor->format('Y');
        $month = (int) $anchor->format('n');
        $day = (int) $anchor->format('j');

        $absoluteMonth = ($year * 12) + ($month - 1) + $months;

        $targetYear = intdiv($absoluteMonth, 12);
        $targetMonth = ($absoluteMonth % 12) + 1;

        $firstDay = new DateTimeImmutable(
            sprintf('%04d-%02d-01', $targetYear, $targetMonth)
        );

        $lastDay = (int) $firstDay->format('t');

        return $anchor->setDate(
            $targetYear,
            $targetMonth,
            min($day, $lastDay)
        );
    }

    public function getRepayments(int $loanId): array
    {
        $stmt = $this->db->prepare(
            "SELECT ft.financial_transaction_id,
                    ft.transaction_reference,
                    ft.amount, ft.payment_method,
                    ft.external_reference, ft.transaction_date,
                    ft.description,
                    u.full_name AS processed_by,
                    r.receipt_id, r.receipt_number,
                    COALESCE(SUM(
                        CASE
                            WHEN ta.allocation_type = 'LOAN_INTEREST'
                            THEN ta.amount ELSE 0
                        END
                    ), 0) AS interest_paid,
                    COALESCE(SUM(
                        CASE
                            WHEN ta.allocation_type = 'LOAN_PRINCIPAL'
                            THEN ta.amount ELSE 0
                        END
                    ), 0) AS principal_paid
             FROM financial_transactions ft
             INNER JOIN transaction_allocations ta
                ON ta.financial_transaction_id =
                    ft.financial_transaction_id
             LEFT JOIN receipts r
                ON r.financial_transaction_id =
                    ft.financial_transaction_id
             LEFT JOIN users u ON u.user_id = ft.processed_by
             WHERE ft.transaction_type = 'LOAN_REPAYMENT'
               AND ft.status = 'POSTED'
               AND ta.loan_id = :loan_id
             GROUP BY ft.financial_transaction_id,
                      ft.transaction_reference,
                      ft.amount, ft.payment_method,
                      ft.external_reference, ft.transaction_date,
                      ft.description, u.full_name,
                      r.receipt_id, r.receipt_number
             ORDER BY ft.transaction_date DESC"
        );

        $stmt->execute(['loan_id' => $loanId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCashAccounts(): array
    {
        $stmt = $this->db->query(
            "SELECT cash_account_id, account_name,
                    account_type, chart_account_id
             FROM cash_accounts
             WHERE is_active = 1
               AND chart_account_id IS NOT NULL
             ORDER BY account_name"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function recordRepayment(
        int $loanId,
        float $amount,
        int $cashAccountId,
        string $paymentMethod,
        ?string $externalReference,
        string $paymentDate,
        int $userId,
        ?string $notes = null
    ): array {
        if (
            $loanId < 1 ||
            $cashAccountId < 1 ||
            $userId < 1 ||
            !is_finite($amount) ||
            $amount <= 0
        ) {
            throw new RuntimeException(
                'Enter a valid loan, payment account and amount.'
            );
        }

        $amount = round($amount, 2);

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $paymentDate
        );

        if (
            !$date ||
            $date->format('Y-m-d') !== $paymentDate ||
            $paymentDate > date('Y-m-d')
        ) {
            throw new RuntimeException(
                'Payment date must be a valid date and cannot be in the future.'
            );
        }

        $allowedMethods = [
            'CASH',
            'BANK_TRANSFER',
            'MOBILE_MONEY',
            'CHEQUE',
            'OTHER',
        ];

        if (!in_array($paymentMethod, $allowedMethods, true)) {
            throw new RuntimeException(
                'Select a valid payment method.'
            );
        }

        $this->db->beginTransaction();

        try {
            /*
             * Borrower details are retrieved together with the loan.
             */
            $loanStmt = $this->db->prepare(
                "SELECT
                    l.*,
                    b.borrower_type,
                    b.member_id,
                    b.first_name,
                    b.middle_name,
                    b.last_name,
                    b.phone,
                    b.alternative_phone
                 FROM loans l
                 INNER JOIN borrowers b
                    ON b.borrower_id = l.borrower_id
                 WHERE l.loan_id = :id
                 LIMIT 1
                 FOR UPDATE"
            );

            $loanStmt->execute(['id' => $loanId]);

            $loan = $loanStmt->fetch(PDO::FETCH_ASSOC);

            if (!$loan) {
                throw new RuntimeException(
                    'Loan record was not found.'
                );
            }

            if (!in_array(
                $loan['loan_status'],
                ['ACTIVE', 'OVERDUE', 'PARTIALLY_DISBURSED'],
                true
            )) {
                throw new RuntimeException(
                    'This loan is not open for repayment.'
                );
            }

            // Accrue interest due before allocating the payment.
            $accrual = $this->interestService
                ->accrueLoanWithinTransaction(
                    $loanId,
                    $userId,
                    $paymentDate
                );

            // Re-fetch the locked loan and borrower details.
            $loanStmt->execute(['id' => $loanId]);

            $loan = $loanStmt->fetch(PDO::FETCH_ASSOC);

            if (!$loan) {
                throw new RuntimeException(
                    'Loan record could not be reloaded.'
                );
            }

            $principalOutstanding = round(
                (float) $loan['outstanding_principal'],
                2
            );

            $interestOutstanding = round(
                (float) $loan['accrued_interest'],
                2
            );

            $totalOutstanding = round(
                $principalOutstanding + $interestOutstanding,
                2
            );

            if ($amount > $totalOutstanding + 0.001) {
                throw new RuntimeException(
                    'Payment exceeds the total outstanding principal and accrued interest (UGX '
                    . number_format($totalOutstanding, 2) . ').'
                );
            }

            $cashStmt = $this->db->prepare(
                'SELECT cash_account_id, account_name,
                        account_type, chart_account_id
                 FROM cash_accounts
                 WHERE cash_account_id = :id
                   AND is_active = 1
                 FOR UPDATE'
            );

            $cashStmt->execute(['id' => $cashAccountId]);

            $cashAccount = $cashStmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$cashAccount ||
                (int) $cashAccount['chart_account_id'] < 1
            ) {
                throw new RuntimeException(
                    'The selected payment account is inactive or has no linked chart-of-account.'
                );
            }

            $expectedType = match ($paymentMethod) {
                'CASH' => 'CASH',
                'BANK_TRANSFER', 'CHEQUE' => 'BANK',
                'MOBILE_MONEY' => 'MOBILE_MONEY',
                default => $cashAccount['account_type'],
            };

            if ($cashAccount['account_type'] !== $expectedType) {
                throw new RuntimeException(
                    'The selected cash/bank account does not match the payment method.'
                );
            }

            $borrowerName = trim(implode(' ', array_filter([
                $loan['first_name'] ?? '',
                $loan['middle_name'] ?? '',
                $loan['last_name'] ?? '',
            ])));

            if ($borrowerName === '') {
                $borrowerName = 'Borrower';
            }

            $borrowerPhone = trim(
                (string) (
                    $loan['phone']
                    ?: $loan['alternative_phone']
                    ?: ''
                )
            );

            $transactionReference =
                'LRP-' .
                date('Ymd', strtotime($paymentDate)) .
                '-' .
                strtoupper(bin2hex(random_bytes(4)));

            $transactionDate = $paymentDate . ' ' . date('H:i:s');

            $transaction = $this->db->prepare(
                "INSERT INTO financial_transactions
                 (transaction_reference, transaction_type,
                  borrower_id, member_id, amount, payment_method,
                  external_reference, transaction_date,
                  description, status, processed_by, approved_by,
                  posted_at)
                 VALUES
                 (:reference, 'LOAN_REPAYMENT',
                  :borrower_id, :member_id, :amount, :method,
                  :external_reference, :transaction_date,
                  :description, 'POSTED', :processed_by,
                  :approved_by, CURRENT_TIMESTAMP)"
            );

            $transaction->execute([
                'reference' => $transactionReference,
                'borrower_id' => (int) $loan['borrower_id'],
                'member_id' => $loan['member_id'] !== null
                    ? (int) $loan['member_id']
                    : null,
                'amount' => number_format($amount, 2, '.', ''),
                'method' => $paymentMethod,
                'external_reference' => $externalReference ?: null,
                'transaction_date' => $transactionDate,
                'description' => $notes
                    ?: 'Loan repayment for ' . $loan['loan_number'],
                'processed_by' => $userId,
                'approved_by' => $userId,
            ]);

            $transactionId = (int) $this->db->lastInsertId();

            // Allocate accrued interest first.
            $remaining = $amount;

            $interestPaid = min(
                $remaining,
                $interestOutstanding
            );

            $remaining = round(
                $remaining - $interestPaid,
                2
            );

            $principalPaid = min(
                $remaining,
                $principalOutstanding
            );

            $remaining = round(
                $remaining - $principalPaid,
                2
            );

            if ($remaining > 0.001) {
                throw new RuntimeException(
                    'Unable to allocate the full repayment. No records were posted.'
                );
            }

            $allocation = $this->db->prepare(
                'INSERT INTO transaction_allocations
                 (financial_transaction_id, loan_id,
                  loan_disbursement_id, allocation_type,
                  amount, allocation_order)
                 VALUES
                 (:transaction_id, :loan_id,
                  :disbursement_id, :type,
                  :amount, :allocation_order)'
            );

            $order = 1;

            if ($interestPaid > 0) {
                $allocation->execute([
                    'transaction_id' => $transactionId,
                    'loan_id' => $loanId,
                    'disbursement_id' => null,
                    'type' => 'LOAN_INTEREST',
                    'amount' => number_format(
                        $interestPaid,
                        2,
                        '.',
                        ''
                    ),
                    'allocation_order' => $order++,
                ]);
            }

            // FIFO: oldest posted disbursement first.
            $tranches = $this->db->prepare(
                "SELECT b.loan_disbursement_balance_id,
                        b.loan_disbursement_id,
                        b.outstanding_principal,
                        d.disbursement_date
                 FROM loan_disbursement_balances b
                 INNER JOIN loan_disbursements d
                    ON d.loan_disbursement_id =
                        b.loan_disbursement_id
                 WHERE b.loan_id = :loan_id
                   AND b.status = 'ACTIVE'
                   AND d.status = 'POSTED'
                 ORDER BY d.disbursement_date ASC,
                          d.loan_disbursement_id ASC
                 FOR UPDATE"
            );

            $tranches->execute(['loan_id' => $loanId]);

            $trancheRows = $tranches->fetchAll(PDO::FETCH_ASSOC);

            $updateTranche = $this->db->prepare(
                "UPDATE loan_disbursement_balances
                 SET outstanding_principal = :new_balance,
                     status = CASE
                        WHEN :balance_for_status <= 0
                        THEN 'SETTLED'
                        ELSE 'ACTIVE'
                     END
                 WHERE loan_disbursement_balance_id = :id"
            );

            $principalLeft = $principalPaid;

            foreach ($trancheRows as $tranche) {
                if ($principalLeft <= 0) {
                    break;
                }

                $before = round(
                    (float) $tranche['outstanding_principal'],
                    2
                );

                if ($before <= 0) {
                    continue;
                }

                $part = min($principalLeft, $before);

                $after = round($before - $part, 2);

                $formattedAfter = number_format(
                    $after,
                    2,
                    '.',
                    ''
                );

                $updateTranche->execute([
                    'new_balance' => $formattedAfter,
                    'balance_for_status' => $formattedAfter,
                    'id' => (int) $tranche[
                        'loan_disbursement_balance_id'
                    ],
                ]);

                $allocation->execute([
                    'transaction_id' => $transactionId,
                    'loan_id' => $loanId,
                    'disbursement_id' =>
                        (int) $tranche['loan_disbursement_id'],
                    'type' => 'LOAN_PRINCIPAL',
                    'amount' => number_format(
                        $part,
                        2,
                        '.',
                        ''
                    ),
                    'allocation_order' => $order++,
                ]);

                $principalLeft = round(
                    $principalLeft - $part,
                    2
                );
            }

            if ($principalLeft > 0.001) {
                throw new RuntimeException(
                    'Principal could not be allocated across the disbursement tranches. No records were posted.'
                );
            }

            $newPrincipal = round(
                $principalOutstanding - $principalPaid,
                2
            );

            $newInterest = round(
                $interestOutstanding - $interestPaid,
                2
            );

            $settled = (
                $newPrincipal <= 0.001 &&
                $newInterest <= 0.001
            );

            $updateLoan = $this->db->prepare(
                "UPDATE loans
                 SET outstanding_principal = :principal,
                     accrued_interest = :interest,
                     loan_status = CASE
                        WHEN :settled = 1 THEN 'SETTLED'
                        ELSE loan_status
                     END,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE loan_id = :id"
            );

            $updateLoan->execute([
                'principal' => number_format(
                    max(0, $newPrincipal),
                    2,
                    '.',
                    ''
                ),
                'interest' => number_format(
                    max(0, $newInterest),
                    2,
                    '.',
                    ''
                ),
                'settled' => $settled ? 1 : 0,
                'id' => $loanId,
            ]);

            $this->updateSchedules(
                $loanId,
                $interestPaid,
                $principalPaid
            );

            $this->postRepaymentJournal(
                $transactionId,
                $loanId,
                $userId,
                $paymentDate,
                (int) $cashAccount['chart_account_id'],
                $interestPaid,
                $principalPaid
            );

            /*
             * Record cash through the shared cash management service.
             *
             * This uses the open shared drawer for the selected cash
             * account, regardless of which authorized user opened it.
             *
             * CashManagementService also creates/reuses a collection
             * batch for this cashier and records processed_by.
             */
            if ($cashAccount['account_type'] === 'CASH') {
                $this->recordCashMovement(
                    $cashAccountId,
                    $transactionId,
                    $userId,
                    $amount
                );
            }

            $receiptNumber =
                'BSC-LR-' .
                date('Ymd', strtotime($paymentDate)) .
                '-' .
                str_pad(
                    (string) $transactionId,
                    7,
                    '0',
                    STR_PAD_LEFT
                );

            $receipt = $this->db->prepare(
                "INSERT INTO receipts
                 (receipt_number, financial_transaction_id,
                  issued_to_name, issued_to_phone, receipt_type,
                  amount, amount_in_words, issued_by)
                 VALUES
                 (:number, :transaction_id, :name, :phone,
                  'LOAN_REPAYMENT', :amount, NULL, :user_id)"
            );

            $receipt->execute([
                'number' => $receiptNumber,
                'transaction_id' => $transactionId,
                'name' => $borrowerName,
                'phone' => $borrowerPhone !== ''
                    ? $borrowerPhone
                    : null,
                'amount' => number_format(
                    $amount,
                    2,
                    '.',
                    ''
                ),
                'user_id' => $userId,
            ]);

            $receiptId = (int) $this->db->lastInsertId();

            if ($settled) {
                $this->releaseGuarantees($loanId, $userId);
                $this->releaseSecurities($loanId, $userId);
            }

            $this->writeAudit(
                $userId,
                $loanId,
                $transactionId,
                $amount,
                $interestPaid,
                $principalPaid,
                $newPrincipal,
                $newInterest
            );

            $this->db->commit();

            return [
                'transaction_id' => $transactionId,
                'receipt_id' => $receiptId,
                'receipt_number' => $receiptNumber,
                'transaction_reference' => $transactionReference,
                'amount' => $amount,
                'interest_paid' => $interestPaid,
                'principal_paid' => $principalPaid,
                'outstanding_principal' => max(0, $newPrincipal),
                'accrued_interest' => max(0, $newInterest),
                'settled' => $settled,
                'interest_periods_accrued' => $accrual['periods'],
            ];

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    public function getReceipt(int $receiptId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT
                r.*,

                ft.transaction_reference,
                ft.payment_method,
                ft.external_reference,
                ft.transaction_date,
                ft.description,

                (
                    SELECT l.loan_number
                    FROM transaction_allocations ta
                    INNER JOIN loans l
                        ON l.loan_id = ta.loan_id
                    WHERE ta.financial_transaction_id =
                        ft.financial_transaction_id
                    LIMIT 1
                ) AS loan_number,

                b.borrower_type,

                COALESCE(
                    NULLIF(
                        TRIM(
                            CONCAT_WS(
                                ' ',
                                NULLIF(TRIM(b.first_name), ''),
                                NULLIF(TRIM(b.middle_name), ''),
                                NULLIF(TRIM(b.last_name), '')
                            )
                        ),
                        ''
                    ),
                    r.issued_to_name
                ) AS borrower_name,

                COALESCE(
                    NULLIF(TRIM(b.phone), ''),
                    NULLIF(TRIM(b.alternative_phone), ''),
                    r.issued_to_phone
                ) AS borrower_phone,

                u.full_name AS served_by,

                (
                    SELECT COALESCE(SUM(ta.amount), 0)
                    FROM transaction_allocations ta
                    WHERE ta.financial_transaction_id =
                        ft.financial_transaction_id
                      AND ta.allocation_type = 'LOAN_INTEREST'
                ) AS interest_paid,

                (
                    SELECT COALESCE(SUM(ta.amount), 0)
                    FROM transaction_allocations ta
                    WHERE ta.financial_transaction_id =
                        ft.financial_transaction_id
                      AND ta.allocation_type = 'LOAN_PRINCIPAL'
                ) AS principal_paid

            FROM receipts r

            INNER JOIN financial_transactions ft
                ON ft.financial_transaction_id =
                    r.financial_transaction_id

            LEFT JOIN borrowers b
                ON b.borrower_id = ft.borrower_id

            LEFT JOIN users u
                ON u.user_id = r.issued_by

            WHERE r.receipt_id = :id
              AND r.receipt_type = 'LOAN_REPAYMENT'

            LIMIT 1"
        );

        $stmt->execute([
            'id' => $receiptId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function getStatement(int $loanId): ?array
    {
        $loan = $this->getLoan($loanId);

        if (!$loan) {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT ft.transaction_reference,
                    ft.transaction_date, ft.amount,
                    ft.payment_method, ft.status,
                    ta.allocation_type,
                    ta.amount AS allocated_amount,
                    ta.allocation_order
             FROM financial_transactions ft
             INNER JOIN transaction_allocations ta
                ON ta.financial_transaction_id =
                    ft.financial_transaction_id
             WHERE ta.loan_id = :loan_id
               AND ft.status = 'POSTED'
             ORDER BY ft.transaction_date ASC,
                      ta.allocation_order ASC"
        );

        $stmt->execute(['loan_id' => $loanId]);

        $loan['statement_lines'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $loan;
    }

    private function postRepaymentJournal(
        int $transactionId,
        int $loanId,
        int $userId,
        string $date,
        int $cashChartId,
        float $interest,
        float $principal
    ): void {
        $periodStmt = $this->db->prepare(
            "SELECT accounting_period_id
             FROM accounting_periods
             WHERE status = 'OPEN'
               AND start_date <= :period_start_date
               AND end_date >= :period_end_date
             ORDER BY start_date DESC
             LIMIT 1
             FOR UPDATE"
        );

        $periodStmt->execute([
            'period_start_date' => $date,
            'period_end_date' => $date,
        ]);

        $periodId = (int) $periodStmt->fetchColumn();

        if ($periodId < 1) {
            throw new RuntimeException(
                'No open accounting period covers the repayment date.'
            );
        }

        $portfolioId = $this->accountId('1200', 'ASSET');
        $interestReceivableId = $this->accountId('1210', 'ASSET');

        $total = round($interest + $principal, 2);

        if ($total <= 0) {
            throw new RuntimeException(
                'Repayment allocations are empty.'
            );
        }

        $number =
            'JLR-' .
            date('Ymd', strtotime($date)) .
            '-' .
            str_pad(
                (string) $transactionId,
                8,
                '0',
                STR_PAD_LEFT
            );

        $header = $this->db->prepare(
            "INSERT INTO journal_entries
             (journal_number, accounting_period_id,
              financial_transaction_id, entry_date,
              description, source_type, source_id,
              status, created_by, posted_by, posted_at)
             VALUES
             (:number, :period, :transaction_id,
              :date, :description, 'LOAN_REPAYMENT',
              :source_id, 'POSTED', :created_by,
              :posted_by, CURRENT_TIMESTAMP)"
        );

        $header->execute([
            'number' => $number,
            'period' => $periodId,
            'transaction_id' => $transactionId,
            'date' => $date,
            'description' => 'Loan repayment for loan #' . $loanId,
            'source_id' => $transactionId,
            'created_by' => $userId,
            'posted_by' => $userId,
        ]);

        $journalId = (int) $this->db->lastInsertId();

        $this->journalLine(
            $journalId,
            $cashChartId,
            'Cash/bank received',
            $total,
            0,
            $loanId
        );

        if ($interest > 0) {
            $this->journalLine(
                $journalId,
                $interestReceivableId,
                'Accrued loan interest collected',
                0,
                $interest,
                $loanId
            );
        }

        if ($principal > 0) {
            $this->journalLine(
                $journalId,
                $portfolioId,
                'Loan principal recovered',
                0,
                $principal,
                $loanId
            );
        }
    }

    private function journalLine(
        int $journalId,
        int $accountId,
        string $description,
        float $debit,
        float $credit,
        int $loanId
    ): void {
        $stmt = $this->db->prepare(
            'INSERT INTO journal_entry_lines
             (journal_entry_id, chart_account_id,
              line_description, debit_amount,
              credit_amount, loan_id)
             VALUES
             (:journal, :account, :description,
              :debit, :credit, :loan)'
        );

        $stmt->execute([
            'journal' => $journalId,
            'account' => $accountId,
            'description' => $description,
            'debit' => number_format($debit, 2, '.', ''),
            'credit' => number_format($credit, 2, '.', ''),
            'loan' => $loanId,
        ]);
    }

    private function accountId(string $code, string $type): int
    {
        $stmt = $this->db->prepare(
            'SELECT chart_account_id
             FROM chart_of_accounts
             WHERE account_code = :code
               AND account_type = :type
               AND is_active = 1
             LIMIT 1'
        );

        $stmt->execute([
            'code' => $code,
            'type' => $type,
        ]);

        $id = (int) $stmt->fetchColumn();

        if ($id < 1) {
            throw new RuntimeException(
                'Required chart account ' . $code .
                ' is missing or inactive. Run the repayment accounting setup SQL first.'
            );
        }

        return $id;
    }

    /**
     * Record a cash repayment through the shared cash drawer service.
     *
     * The shared drawer may have been opened by a Manager or Accountant.
     * The current cashier is still recorded as the person processing
     * the transaction and receives an individual collection batch.
     *
     * This method participates in the existing repayment transaction.
     */
    private function recordCashMovement(
        int $cashAccountId,
        int $transactionId,
        int $userId,
        float $amount
    ): void {
        $cashManagement = new CashManagementService($this->db);

        $cashManagement->recordCashMovement(
            $cashAccountId,
            $transactionId,
            $userId,
            'CASH_IN',
            $amount,
            'Loan repayment received'
        );
    }

    private function updateSchedules(
        int $loanId,
        float $interestPaid,
        float $principalPaid
    ): void {
        $stmt = $this->db->prepare(
            "SELECT loan_schedule_id, interest_due,
                    principal_due, interest_paid, principal_paid
             FROM loan_schedules
             WHERE loan_id = :loan_id
               AND installment_status IN
                   ('PENDING','PARTIALLY_PAID','OVERDUE')
             ORDER BY due_date ASC, installment_number ASC
             FOR UPDATE"
        );

        $stmt->execute(['loan_id' => $loanId]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $interestLeft = $interestPaid;
        $principalLeft = $principalPaid;

        $update = $this->db->prepare(
            "UPDATE loan_schedules
             SET interest_paid = :interest_paid,
                 principal_paid = :principal_paid,
                 installment_status = :status,
                 paid_at = CASE
                    WHEN :is_paid = 1
                    THEN CURRENT_TIMESTAMP
                    ELSE paid_at
                 END
             WHERE loan_schedule_id = :id"
        );

        foreach ($rows as $row) {
            $iDue = max(
                0,
                round(
                    (float) $row['interest_due']
                    - (float) $row['interest_paid'],
                    2
                )
            );

            $pDue = max(
                0,
                round(
                    (float) $row['principal_due']
                    - (float) $row['principal_paid'],
                    2
                )
            );

            $iPart = min($interestLeft, $iDue);
            $interestLeft = round($interestLeft - $iPart, 2);

            $pPart = min($principalLeft, $pDue);
            $principalLeft = round($principalLeft - $pPart, 2);

            if ($iPart <= 0 && $pPart <= 0) {
                continue;
            }

            $newI = round(
                (float) $row['interest_paid'] + $iPart,
                2
            );

            $newP = round(
                (float) $row['principal_paid'] + $pPart,
                2
            );

            $isPaid = round($newI + $newP, 2) >= round(
                (float) $row['interest_due']
                + (float) $row['principal_due'],
                2
            );

            $update->execute([
                'interest_paid' => number_format($newI, 2, '.', ''),
                'principal_paid' => number_format($newP, 2, '.', ''),
                'status' => $isPaid ? 'PAID' : 'PARTIALLY_PAID',
                'is_paid' => $isPaid ? 1 : 0,
                'id' => (int) $row['loan_schedule_id'],
            ]);
        }
    }

    private function releaseGuarantees(
        int $loanId,
        int $userId
    ): void {
        $stmt = $this->db->prepare(
            "SELECT g.loan_guarantor_id,
                    g.guarantor_member_id,
                    g.reserved_amount,
                    sa.savings_account_id,
                    sa.reserved_balance
             FROM loan_guarantors g
             INNER JOIN savings_accounts sa
                ON sa.member_id = g.guarantor_member_id
             WHERE g.loan_id = :loan_id
               AND g.guarantee_status = 'ACTIVE'
               AND g.verification_status = 'VERIFIED'
               AND g.reserved_amount > 0
             FOR UPDATE"
        );

        $stmt->execute(['loan_id' => $loanId]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $release = round(
                (float) $row['reserved_amount'],
                2
            );

            $before = round(
                (float) $row['reserved_balance'],
                2
            );

            if ($release <= 0) {
                continue;
            }

            if ($before + 0.001 < $release) {
                throw new RuntimeException(
                    'A guarantor savings reservation is inconsistent. Settlement was cancelled; reconcile the reservation before proceeding.'
                );
            }

            $after = round($before - $release, 2);

            $updateSavings = $this->db->prepare(
                'UPDATE savings_accounts
                 SET reserved_balance = :balance
                 WHERE savings_account_id = :id'
            );

            $updateSavings->execute([
                'balance' => number_format($after, 2, '.', ''),
                'id' => (int) $row['savings_account_id'],
            ]);

            $event = $this->db->prepare(
                "INSERT INTO guarantee_reservation_events
                 (loan_guarantor_id, savings_account_id,
                  event_type, amount, balance_before,
                  balance_after, reason, performed_by)
                 VALUES
                 (:guarantor, :savings, 'FULL_RELEASE',
                  :amount, :before, :after,
                  'Loan fully settled', :user_id)"
            );

            $event->execute([
                'guarantor' => (int) $row['loan_guarantor_id'],
                'savings' => (int) $row['savings_account_id'],
                'amount' => number_format($release, 2, '.', ''),
                'before' => number_format($before, 2, '.', ''),
                'after' => number_format($after, 2, '.', ''),
                'user_id' => $userId,
            ]);

            $updateGuarantor = $this->db->prepare(
                "UPDATE loan_guarantors
                 SET reserved_amount = 0,
                     guarantee_status = 'RELEASED'
                 WHERE loan_guarantor_id = :id"
            );

            $updateGuarantor->execute([
                'id' => (int) $row['loan_guarantor_id'],
            ]);
        }

        $this->db->prepare(
            "UPDATE loan_guarantors
             SET guarantee_status = 'RELEASED'
             WHERE loan_id = :loan_id
               AND guarantee_status = 'ACTIVE'"
        )->execute(['loan_id' => $loanId]);
    }

    private function releaseSecurities(
        int $loanId,
        int $userId
    ): void {
        $stmt = $this->db->prepare(
            "UPDATE loan_securities
             SET security_status = 'RELEASED',
                 released_by = :user_id,
                 released_at = CURRENT_TIMESTAMP
             WHERE loan_id = :loan_id
               AND security_status IN ('PLEDGED','VERIFIED')"
        );

        $stmt->execute([
            'user_id' => $userId,
            'loan_id' => $loanId,
        ]);
    }

    private function writeAudit(
        int $userId,
        int $loanId,
        int $transactionId,
        float $amount,
        float $interest,
        float $principal,
        float $newPrincipal,
        float $newInterest
    ): void {
        $stmt = $this->db->prepare(
            "INSERT INTO audit_logs
             (user_id, action_type, table_name, record_id,
              old_values, new_values, reason, ip_address, user_agent)
             VALUES
             (:user_id, 'LOAN_REPAYMENT_POSTED', 'loans',
              :record_id, :old_values, :new_values,
              :reason, :ip, :agent)"
        );

        $stmt->execute([
            'user_id' => $userId,
            'record_id' => (string) $loanId,
            'old_values' => json_encode(
                ['loan_id' => $loanId],
                JSON_THROW_ON_ERROR
            ),
            'new_values' => json_encode([
                'transaction_id' => $transactionId,
                'amount' => $amount,
                'interest_paid' => $interest,
                'principal_paid' => $principal,
                'outstanding_principal' => $newPrincipal,
                'accrued_interest' => $newInterest,
            ], JSON_THROW_ON_ERROR),
            'reason' => 'Loan repayment posted.',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'agent' => substr(
                (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
                0,
                500
            ),
        ]);
    }
}
