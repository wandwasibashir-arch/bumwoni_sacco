<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use PDO;
use InvalidArgumentException;
use RuntimeException;

class LoanProductService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function getAll(string $search = '', string $status = ''): array
    {
        $sql = "SELECT * FROM loan_products WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $sql .= " AND (product_code LIKE :code OR product_name LIKE :name)";
            $params['code'] = "%{$search}%";
            $params['name'] = "%{$search}%";
        }

        if ($status === 'ACTIVE' || $status === 'INACTIVE') {
            $sql .= " AND is_active = :active";
            $params['active'] = $status === 'ACTIVE' ? 1 : 0;
        }

        $sql .= " ORDER BY product_name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActive(): array
    {
        $stmt = $this->db->query(
            "SELECT loan_product_id, product_code, product_name,
                    borrower_type, min_amount, max_amount,
                    min_term_months, max_term_months,
                    member_monthly_rate, non_member_monthly_rate,
                    requires_guarantors, min_guarantors,
                    max_guarantors, requires_security
             FROM loan_products
             WHERE is_active = 1
             ORDER BY product_name"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM loan_products WHERE loan_product_id = :id LIMIT 1"
        );
        $stmt->execute(['id' => $id]);

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        return $product ?: null;
    }

    public function create(array $data): int
    {
        $values = $this->validate($data);

        $stmt = $this->db->prepare(
            "INSERT INTO loan_products (
                product_code, product_name, borrower_type,
                member_monthly_rate, non_member_monthly_rate,
                min_amount, max_amount,
                min_term_months, max_term_months,
                member_savings_multiplier,
                requires_guarantors, min_guarantors, max_guarantors,
                requires_security, interest_method, repayment_frequency,
                is_active
            ) VALUES (
                :product_code, :product_name, :borrower_type,
                :member_monthly_rate, :non_member_monthly_rate,
                :min_amount, :max_amount,
                :min_term_months, :max_term_months,
                :member_savings_multiplier,
                :requires_guarantors, :min_guarantors, :max_guarantors,
                :requires_security, 'REDUCING_BALANCE', 'MONTHLY', 1
            )"
        );

        try {
            $stmt->execute($values);
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                throw new RuntimeException(
                    'That product code is already in use.'
                );
            }

            throw $e;
        }

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        if (!$this->findById($id)) {
            throw new RuntimeException('Loan product not found.');
        }

        $values = $this->validate($data);
        $values['id'] = $id;

        $stmt = $this->db->prepare(
            "UPDATE loan_products SET
                product_code = :product_code,
                product_name = :product_name,
                borrower_type = :borrower_type,
                member_monthly_rate = :member_monthly_rate,
                non_member_monthly_rate = :non_member_monthly_rate,
                min_amount = :min_amount,
                max_amount = :max_amount,
                min_term_months = :min_term_months,
                max_term_months = :max_term_months,
                member_savings_multiplier = :member_savings_multiplier,
                requires_guarantors = :requires_guarantors,
                min_guarantors = :min_guarantors,
                max_guarantors = :max_guarantors,
                requires_security = :requires_security
             WHERE loan_product_id = :id"
        );

        try {
            $stmt->execute($values);
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                throw new RuntimeException(
                    'That product code is already assigned to another product.'
                );
            }

            throw $e;
        }
    }

    public function setStatus(int $id, bool $active): void
    {
        $stmt = $this->db->prepare(
            "UPDATE loan_products
             SET is_active = :active
             WHERE loan_product_id = :id"
        );

        $stmt->execute([
            'active' => $active ? 1 : 0,
            'id' => $id,
        ]);

        if ($stmt->rowCount() === 0 && !$this->findById($id)) {
            throw new RuntimeException('Loan product not found.');
        }
    }

    private function validate(array $data): array
    {
        $code = strtoupper(trim((string) ($data['product_code'] ?? '')));
        $name = trim((string) ($data['product_name'] ?? ''));
        $borrowerType = strtoupper(trim((string) ($data['borrower_type'] ?? 'BOTH')));

        $allowedTypes = ['MEMBER', 'NON_MEMBER', 'BOTH'];

        if ($code === '' || $name === '') {
            throw new InvalidArgumentException(
                'Product code and product name are required.'
            );
        }

        if (!in_array($borrowerType, $allowedTypes, true)) {
            throw new InvalidArgumentException('Invalid borrower type.');
        }

        $memberRate = (float) ($data['member_monthly_rate'] ?? 10);
        $nonMemberRate = (float) ($data['non_member_monthly_rate'] ?? 20);
        $minAmount = (float) ($data['min_amount'] ?? 0);
        $maxAmountInput = trim((string) ($data['max_amount'] ?? ''));
        $maxAmount = $maxAmountInput === '' ? null : (float) $maxAmountInput;
        $minTerm = (int) ($data['min_term_months'] ?? 1);
        $maxTerm = (int) ($data['max_term_months'] ?? 24);
        $multiplier = (float) ($data['member_savings_multiplier'] ?? 3);
        $requiresGuarantors = isset($data['requires_guarantors']) ? 1 : 0;
        $minGuarantors = (int) ($data['min_guarantors'] ?? 1);
        $maxGuarantors = (int) ($data['max_guarantors'] ?? 2);
        $requiresSecurity = isset($data['requires_security']) ? 1 : 0;

        if ($memberRate < 0 || $nonMemberRate < 0) {
            throw new InvalidArgumentException('Interest rates cannot be negative.');
        }

        if ($minAmount < 0 || ($maxAmount !== null && $maxAmount < $minAmount)) {
            throw new InvalidArgumentException('Check the minimum and maximum loan amounts.');
        }

        if ($minTerm < 1 || $maxTerm < $minTerm) {
            throw new InvalidArgumentException('Check the minimum and maximum loan terms.');
        }

        if ($multiplier < 0) {
            throw new InvalidArgumentException('Savings multiplier cannot be negative.');
        }

        if (
            $minGuarantors < 0 ||
            $maxGuarantors < $minGuarantors ||
            $maxGuarantors > 2
        ) {
            throw new InvalidArgumentException(
                'A product can require a maximum of two guarantors.'
            );
        }

        if (!$requiresGuarantors) {
            $minGuarantors = 0;
            $maxGuarantors = 0;
        } elseif ($minGuarantors < 1) {
            throw new InvalidArgumentException(
                'Set at least one required guarantor or disable guarantors.'
            );
        }

        return [
            'product_code' => $code,
            'product_name' => $name,
            'borrower_type' => $borrowerType,
            'member_monthly_rate' => $memberRate,
            'non_member_monthly_rate' => $nonMemberRate,
            'min_amount' => $minAmount,
            'max_amount' => $maxAmount,
            'min_term_months' => $minTerm,
            'max_term_months' => $maxTerm,
            'member_savings_multiplier' => $multiplier,
            'requires_guarantors' => $requiresGuarantors,
            'min_guarantors' => $minGuarantors,
            'max_guarantors' => $maxGuarantors,
            'requires_security' => $requiresSecurity,
        ];
    }
}
