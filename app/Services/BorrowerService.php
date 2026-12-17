<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use PDO;
use InvalidArgumentException;
use RuntimeException;

class BorrowerService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function getAll(string $search = '', string $type = '', string $status = ''): array
    {
        $sql = "
            SELECT b.*,
                   m.membership_number,
                   CONCAT_WS(' ', b.first_name, b.middle_name, b.last_name) AS borrower_name
            FROM borrowers b
            LEFT JOIN members m ON m.member_id = b.member_id
            WHERE 1=1
        ";

        $params = [];

        if ($search !== '') {
            $sql .= " AND (
                b.first_name LIKE :first_name
                OR b.last_name LIKE :last_name
                OR b.phone LIKE :phone
                OR b.nin LIKE :nin
                OR m.membership_number LIKE :membership
            )";

            $term = "%{$search}%";
            $params = [
                'first_name' => $term,
                'last_name' => $term,
                'phone' => $term,
                'nin' => $term,
                'membership' => $term,
            ];
        }

        if (in_array($type, ['MEMBER', 'NON_MEMBER'], true)) {
            $sql .= " AND b.borrower_type = :type";
            $params['type'] = $type;
        }

        if (in_array($status, ['ACTIVE', 'BLOCKED', 'INACTIVE'], true)) {
            $sql .= " AND b.status = :status";
            $params['status'] = $status;
        }

        $sql .= " ORDER BY b.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMembersAvailableForBorrowerRegistration(): array
    {
        $stmt = $this->db->query(
            "SELECT m.member_id, m.membership_number,
                    m.first_name, m.middle_name, m.last_name, m.phone
             FROM members m
             LEFT JOIN borrowers b ON b.member_id = m.member_id
             WHERE m.status = 'ACTIVE'
               AND b.borrower_id IS NULL
             ORDER BY m.first_name, m.last_name"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT b.*, m.membership_number
             FROM borrowers b
             LEFT JOIN members m ON m.member_id = b.member_id
             WHERE b.borrower_id = :id
             LIMIT 1"
        );

        $stmt->execute(['id' => $id]);
        $borrower = $stmt->fetch(PDO::FETCH_ASSOC);

        return $borrower ?: null;
    }

    public function registerMember(int $memberId, int $userId): int
    {
        $stmt = $this->db->prepare(
            "SELECT member_id, first_name, middle_name, last_name,
                    nin, phone, alternative_phone, email, gender,
                    business_sector, occupation, physical_address, status
             FROM members
             WHERE member_id = :id
             LIMIT 1"
        );
        $stmt->execute(['id' => $memberId]);
        $member = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$member || $member['status'] !== 'ACTIVE') {
            throw new RuntimeException('Only active SACCO members can be registered as borrowers.');
        }

        $existing = $this->db->prepare(
            "SELECT borrower_id FROM borrowers WHERE member_id = :member_id LIMIT 1"
        );
        $existing->execute(['member_id' => $memberId]);

        $existingId = $existing->fetchColumn();

        if ($existingId) {
            return (int) $existingId;
        }

        $insert = $this->db->prepare(
            "INSERT INTO borrowers (
                borrower_type, member_id, first_name, middle_name, last_name,
                nin, phone, alternative_phone, email, gender,
                business_sector, occupation, physical_address, registered_by, status
             ) VALUES (
                'MEMBER', :member_id, :first_name, :middle_name, :last_name,
                :nin, :phone, :alternative_phone, :email, :gender,
                :business_sector, :occupation, :physical_address, :registered_by, 'ACTIVE'
             )"
        );

        try {
            $insert->execute([
                'member_id' => $memberId,
                'first_name' => $member['first_name'],
                'middle_name' => $member['middle_name'],
                'last_name' => $member['last_name'],
                'nin' => $member['nin'],
                'phone' => $member['phone'],
                'alternative_phone' => $member['alternative_phone'],
                'email' => $member['email'],
                'gender' => $member['gender'],
                'business_sector' => $member['business_sector'],
                'occupation' => $member['occupation'],
                'physical_address' => $member['physical_address'],
                'registered_by' => $userId,
            ]);
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                throw new RuntimeException(
                    'This member is already registered as a borrower, or their NIN is already in use.'
                );
            }

            throw $e;
        }

        return (int) $this->db->lastInsertId();
    }

    public function registerNonMember(array $data, int $userId): int
    {
        $firstName = trim((string) ($data['first_name'] ?? ''));
        $lastName = trim((string) ($data['last_name'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $nin = trim((string) ($data['nin'] ?? ''));

        if ($firstName === '' || $lastName === '' || $phone === '') {
            throw new InvalidArgumentException(
                'First name, last name and phone number are required.'
            );
        }

        $gender = strtoupper(trim((string) ($data['gender'] ?? 'NOT_STATED')));
        if (!in_array($gender, ['MALE', 'FEMALE', 'OTHER', 'NOT_STATED'], true)) {
            $gender = 'NOT_STATED';
        }

        $stmt = $this->db->prepare(
            "INSERT INTO borrowers (
                borrower_type, member_id, first_name, middle_name, last_name,
                nin, phone, alternative_phone, email, gender,
                business_sector, occupation, physical_address, registered_by, status
             ) VALUES (
                'NON_MEMBER', NULL, :first_name, :middle_name, :last_name,
                :nin, :phone, :alternative_phone, :email, :gender,
                :business_sector, :occupation, :physical_address, :registered_by, 'ACTIVE'
             )"
        );

        try {
            $stmt->execute([
                'first_name' => $firstName,
                'middle_name' => $this->nullable($data['middle_name'] ?? null),
                'last_name' => $lastName,
                'nin' => $nin !== '' ? $nin : null,
                'phone' => $phone,
                'alternative_phone' => $this->nullable($data['alternative_phone'] ?? null),
                'email' => $this->nullable($data['email'] ?? null),
                'gender' => $gender,
                'business_sector' => $this->nullable($data['business_sector'] ?? null),
                'occupation' => $this->nullable($data['occupation'] ?? null),
                'physical_address' => $this->nullable($data['physical_address'] ?? null),
                'registered_by' => $userId,
            ]);
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                throw new RuntimeException('That NIN is already registered.');
            }

            throw $e;
        }

        return (int) $this->db->lastInsertId();
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }
}
