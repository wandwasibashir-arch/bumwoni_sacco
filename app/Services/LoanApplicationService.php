<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use PDO;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class LoanApplicationService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function getAll(string $search = '', string $status = ''): array
    {
        $sql = "
            SELECT la.*,
                   CONCAT_WS(' ', b.first_name, b.middle_name, b.last_name) AS borrower_name,
                   b.borrower_type,
                   b.phone,
                   lp.product_name,
                   lp.product_code
            FROM loan_applications la
            INNER JOIN borrowers b ON b.borrower_id = la.borrower_id
            INNER JOIN loan_products lp ON lp.loan_product_id = la.loan_product_id
            WHERE 1=1
        ";

        $params = [];

        if ($search !== '') {
            $sql .= " AND (
                la.application_number LIKE :application_number
                OR b.first_name LIKE :first_name
                OR b.last_name LIKE :last_name
                OR b.phone LIKE :phone
            )";

            $term = "%{$search}%";
            $params = [
                'application_number' => $term,
                'first_name' => $term,
                'last_name' => $term,
                'phone' => $term,
            ];
        }

        if ($status !== '') {
            $allowed = [
                'DRAFT', 'SUBMITTED', 'UNDER_REVIEW',
                'APPROVED', 'REJECTED', 'CANCELLED', 'CONVERTED',
            ];

            if (in_array($status, $allowed, true)) {
                $sql .= " AND la.application_status = :status";
                $params['status'] = $status;
            }
        }

        $sql .= " ORDER BY la.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getFormData(): array
    {
        $borrowers = $this->db->query(
            "SELECT borrower_id, borrower_type, first_name, middle_name,
                    last_name, phone, status
             FROM borrowers
             WHERE status = 'ACTIVE'
             ORDER BY first_name, last_name"
        )->fetchAll(PDO::FETCH_ASSOC);

        $products = $this->db->query(
            "SELECT * FROM loan_products
             WHERE is_active = 1
             ORDER BY product_name"
        )->fetchAll(PDO::FETCH_ASSOC);

        return [
            'borrowers' => $borrowers,
            'products' => $products,
        ];
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT la.*,
                    b.borrower_type, b.member_id, b.first_name,
                    b.middle_name, b.last_name, b.phone, b.nin,
                    lp.product_code, lp.product_name,
                    lp.member_monthly_rate, lp.non_member_monthly_rate,
                    lp.requires_guarantors, lp.min_guarantors,
                    lp.max_guarantors, lp.requires_security
             FROM loan_applications la
             INNER JOIN borrowers b ON b.borrower_id = la.borrower_id
             INNER JOIN loan_products lp ON lp.loan_product_id = la.loan_product_id
             WHERE la.loan_application_id = :id
             LIMIT 1"
        );

        $stmt->execute(['id' => $id]);
        $application = $stmt->fetch(PDO::FETCH_ASSOC);

        return $application ?: null;
    }

    public function create(array $data, int $userId): int
    {
        $borrowerId = (int) ($data['borrower_id'] ?? 0);
        $productId = (int) ($data['loan_product_id'] ?? 0);
        $amount = (float) ($data['requested_amount'] ?? 0);
        $term = (int) ($data['requested_term_months'] ?? 0);
        $method = strtoupper(trim((string) ($data['proposed_repayment_method'] ?? '')));
        $purpose = trim((string) ($data['purpose'] ?? ''));
        $channel = strtoupper(trim((string) ($data['application_channel'] ?? 'SELF')));
        $applicationDate = trim((string) ($data['application_date'] ?? date('Y-m-d')));

        if ($borrowerId < 1 || $productId < 1) {
            throw new InvalidArgumentException('Select a borrower and a loan product.');
        }

        if ($amount <= 0 || $term < 1 || $purpose === '') {
            throw new InvalidArgumentException(
                'Enter a valid amount, loan term and loan purpose.'
            );
        }

        if (!in_array($method, ['SCHEDULED_EQUAL_INSTALLMENTS', 'FLEXIBLE'], true)) {
            throw new InvalidArgumentException('Select a valid repayment method.');
        }

        if (!in_array($channel, ['SELF', 'LOAN_OFFICER_ASSISTED'], true)) {
            $channel = 'SELF';
        }

        $date = \DateTime::createFromFormat('Y-m-d', $applicationDate);
        if (!$date || $date->format('Y-m-d') !== $applicationDate) {
            throw new InvalidArgumentException('Enter a valid application date.');
        }

        $this->db->beginTransaction();

        try {
            $borrowerStmt = $this->db->prepare(
                "SELECT * FROM borrowers
                 WHERE borrower_id = :id
                 FOR UPDATE"
            );
            $borrowerStmt->execute(['id' => $borrowerId]);
            $borrower = $borrowerStmt->fetch(PDO::FETCH_ASSOC);

            if (!$borrower || $borrower['status'] !== 'ACTIVE') {
                throw new RuntimeException('The selected borrower is not active.');
            }

            $productStmt = $this->db->prepare(
                "SELECT * FROM loan_products
                 WHERE loan_product_id = :id AND is_active = 1
                 FOR UPDATE"
            );
            $productStmt->execute(['id' => $productId]);
            $product = $productStmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                throw new RuntimeException('The selected loan product is unavailable.');
            }

            if (
                $product['borrower_type'] !== 'BOTH' &&
                $product['borrower_type'] !== $borrower['borrower_type']
            ) {
                throw new RuntimeException(
                    'This loan product is not available for this borrower type.'
                );
            }

            if ($amount < (float) $product['min_amount']) {
                throw new RuntimeException(
                    'The requested amount is below this product’s minimum.'
                );
            }

            if (
                $product['max_amount'] !== null &&
                $amount > (float) $product['max_amount']
            ) {
                throw new RuntimeException(
                    'The requested amount exceeds this product’s maximum.'
                );
            }

            if (
                $term < (int) $product['min_term_months'] ||
                $term > (int) $product['max_term_months']
            ) {
                throw new RuntimeException(
                    'The requested term is outside this product’s allowed term range.'
                );
            }

            if ($borrower['borrower_type'] === 'MEMBER') {
                $this->validateMemberEligibility($borrower, $product, $amount);
            }

            $applicationNumber = $this->generateApplicationNumber();

            $insert = $this->db->prepare(
                "INSERT INTO loan_applications (
                    application_number, borrower_id, loan_product_id,
                    requested_amount, requested_term_months,
                    proposed_repayment_method, purpose, application_date,
                    application_channel, application_status, submitted_by
                 ) VALUES (
                    :application_number, :borrower_id, :loan_product_id,
                    :requested_amount, :requested_term_months,
                    :repayment_method, :purpose, :application_date,
                    :application_channel, 'SUBMITTED', :submitted_by
                 )"
            );

            $insert->execute([
                'application_number' => $applicationNumber,
                'borrower_id' => $borrowerId,
                'loan_product_id' => $productId,
                'requested_amount' => $amount,
                'requested_term_months' => $term,
                'repayment_method' => $method,
                'purpose' => $purpose,
                'application_date' => $applicationDate,
                'application_channel' => $channel,
                'submitted_by' => $userId,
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

    private function validateMemberEligibility(
        array $borrower,
        array $product,
        float $requestedAmount
    ): void {
        $memberId = (int) $borrower['member_id'];

        $memberStmt = $this->db->prepare(
            "SELECT member_id, status
             FROM members
             WHERE member_id = :id
             FOR UPDATE"
        );
        $memberStmt->execute(['id' => $memberId]);
        $member = $memberStmt->fetch(PDO::FETCH_ASSOC);

        if (!$member || $member['status'] !== 'ACTIVE') {
            throw new RuntimeException('The borrower’s SACCO membership is not active.');
        }

        $savingsStmt = $this->db->prepare(
            "SELECT savings_account_id, ledger_balance, reserved_balance,
                    available_balance, status
             FROM savings_accounts
             WHERE member_id = :member_id
             LIMIT 1
             FOR UPDATE"
        );
        $savingsStmt->execute(['member_id' => $memberId]);
        $savings = $savingsStmt->fetch(PDO::FETCH_ASSOC);

        if (!$savings || $savings['status'] !== 'ACTIVE') {
            throw new RuntimeException(
                'This member must have an active savings account before applying.'
            );
        }

        $activeLoanStmt = $this->db->prepare(
            "SELECT loan_id
             FROM loans
             WHERE borrower_id = :borrower_id
               AND loan_status IN (
                    'APPROVED', 'PARTIALLY_DISBURSED',
                    'ACTIVE', 'OVERDUE'
               )
             LIMIT 1"
        );
        $activeLoanStmt->execute(['borrower_id' => $borrowerId = (int) $borrower['borrower_id']]);

        if ($activeLoanStmt->fetchColumn()) {
            throw new RuntimeException(
                'This borrower already has an outstanding loan.'
            );
        }

        $multiplier = (float) $product['member_savings_multiplier'];
        $borrowingLimit = (float) $savings['ledger_balance'] * $multiplier;

        if ($requestedAmount > $borrowingLimit) {
            throw new RuntimeException(
                'The requested amount exceeds the member’s savings-based borrowing limit of UGX ' .
                number_format($borrowingLimit, 2) . '.'
            );
        }
    }

    private function generateApplicationNumber(): string
    {
        return 'BLA-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }
}
