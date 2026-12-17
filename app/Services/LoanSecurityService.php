<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use PDO;
use RuntimeException;
use InvalidArgumentException;
use Throwable;

final class LoanSecurityService
{
    private PDO $db;

    private const SECURITY_TYPES = [
        'LAND_TITLE',
        'HOUSEHOLD_PROPERTY',
        'BUSINESS_ASSET'
    ];

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * List securities.
     */
    public function getAll(
        string $search = '',
        string $status = '',
        int $loanId = 0
    ): array {
        $sql = "
            SELECT
                s.*,
                l.loan_number,
                l.loan_status,
                l.approved_principal,
                l.outstanding_principal,
                COUNT(d.security_document_id) AS document_count,
                verifier.full_name AS verified_by_name,
                releaser.full_name AS released_by_name
            FROM loan_securities s
            INNER JOIN loans l
                ON l.loan_id = s.loan_id
            LEFT JOIN security_documents d
                ON d.loan_security_id = s.loan_security_id
            LEFT JOIN users verifier
                ON verifier.user_id = s.verified_by
            LEFT JOIN users releaser
                ON releaser.user_id = s.released_by
            WHERE 1 = 1
        ";

        $params = [];

        if ($search !== '') {
            $sql .= "
                AND (
                    s.owner_name LIKE :search1
                    OR s.description LIKE :search2
                    OR s.identification_reference LIKE :search3
                    OR l.loan_number LIKE :search4
                )
            ";

            $term = '%' . $search . '%';

            $params['search1'] = $term;
            $params['search2'] = $term;
            $params['search3'] = $term;
            $params['search4'] = $term;
        }

        $allowedStatuses = [
            'PLEDGED',
            'VERIFIED',
            'RELEASED',
            'REALIZED',
            'REJECTED'
        ];

        if (in_array($status, $allowedStatuses, true)) {
            $sql .= " AND s.security_status = :status";
            $params['status'] = $status;
        }

        if ($loanId > 0) {
            $sql .= " AND s.loan_id = :loan_id";
            $params['loan_id'] = $loanId;
        }

        $sql .= "
            GROUP BY s.loan_security_id
            ORDER BY s.created_at DESC,
                     s.loan_security_id DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get one security and its documents.
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                s.*,
                l.loan_number,
                l.loan_status,
                l.approved_principal,
                l.outstanding_principal,
                l.accrued_interest,
                verifier.full_name AS verified_by_name,
                releaser.full_name AS released_by_name
            FROM loan_securities s
            INNER JOIN loans l
                ON l.loan_id = s.loan_id
            LEFT JOIN users verifier
                ON verifier.user_id = s.verified_by
            LEFT JOIN users releaser
                ON releaser.user_id = s.released_by
            WHERE s.loan_security_id = :id
            LIMIT 1
        ");

        $stmt->execute(['id' => $id]);

        $security = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$security) {
            return null;
        }

        $security['documents'] = $this->getDocuments($id);

        return $security;
    }

    /**
     * Get loans eligible for security registration.
     */
    public function getLoans(): array
    {
        $stmt = $this->db->query("
            SELECT
                loan_id,
                loan_number,
                approved_principal,
                outstanding_principal,
                loan_status
            FROM loans
            WHERE loan_status IN (
                'APPROVED',
                'PARTIALLY_DISBURSED',
                'ACTIVE',
                'OVERDUE'
            )
            ORDER BY created_at DESC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create a pledged security.
     */
    public function create(array $data): int
    {
        $loanId = (int) ($data['loan_id'] ?? 0);
        $type = strtoupper(trim((string) ($data['security_type'] ?? '')));
        $description = trim((string) ($data['description'] ?? ''));
        $ownerName = trim((string) ($data['owner_name'] ?? ''));
        $value = (float) ($data['estimated_value'] ?? 0);

        if ($loanId <= 0) {
            throw new InvalidArgumentException('Select a valid loan.');
        }

        if (!in_array($type, self::SECURITY_TYPES, true)) {
            throw new InvalidArgumentException('Select a valid security type.');
        }

        if ($description === '' || $ownerName === '') {
            throw new InvalidArgumentException(
                'Security description and owner name are required.'
            );
        }

        if ($value <= 0) {
            throw new InvalidArgumentException(
                'Estimated security value must be greater than zero.'
            );
        }

        $this->db->beginTransaction();

        try {
            $loanStmt = $this->db->prepare("
                SELECT loan_id, loan_status
                FROM loans
                WHERE loan_id = :id
                FOR UPDATE
            ");

            $loanStmt->execute(['id' => $loanId]);
            $loan = $loanStmt->fetch(PDO::FETCH_ASSOC);

            if (!$loan) {
                throw new RuntimeException('Selected loan was not found.');
            }

            if (!in_array(
                $loan['loan_status'],
                ['APPROVED', 'PARTIALLY_DISBURSED', 'ACTIVE', 'OVERDUE'],
                true
            )) {
                throw new RuntimeException(
                    'Security cannot be added to a loan in its current status.'
                );
            }

            $stmt = $this->db->prepare("
                INSERT INTO loan_securities (
                    loan_id,
                    security_type,
                    description,
                    owner_name,
                    estimated_value,
                    valuation_date,
                    location_description,
                    identification_reference,
                    ownership_verified,
                    verification_notes,
                    security_status
                ) VALUES (
                    :loan_id,
                    :security_type,
                    :description,
                    :owner_name,
                    :estimated_value,
                    :valuation_date,
                    :location_description,
                    :identification_reference,
                    0,
                    NULL,
                    'PLEDGED'
                )
            ");

            $stmt->execute([
                'loan_id' => $loanId,
                'security_type' => $type,
                'description' => $description,
                'owner_name' => $ownerName,
                'estimated_value' => number_format($value, 2, '.', ''),
                'valuation_date' => $this->nullableDate(
                    $data['valuation_date'] ?? null
                ),
                'location_description' => $this->nullableString(
                    $data['location_description'] ?? null
                ),
                'identification_reference' => $this->nullableString(
                    $data['identification_reference'] ?? null
                )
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

    /**
     * Update an existing security before it is released or realized.
     */
    public function update(int $id, array $data): void
    {
        $security = $this->getById($id);

        if (!$security) {
            throw new RuntimeException('Security record not found.');
        }

        if (in_array(
            $security['security_status'],
            ['RELEASED', 'REALIZED'],
            true
        )) {
            throw new RuntimeException(
                'Released or realized securities cannot be edited.'
            );
        }

        $type = strtoupper(trim((string) ($data['security_type'] ?? '')));
        $description = trim((string) ($data['description'] ?? ''));
        $ownerName = trim((string) ($data['owner_name'] ?? ''));
        $value = (float) ($data['estimated_value'] ?? 0);

        if (!in_array($type, self::SECURITY_TYPES, true)) {
            throw new InvalidArgumentException('Invalid security type.');
        }

        if ($description === '' || $ownerName === '' || $value <= 0) {
            throw new InvalidArgumentException(
                'Provide a valid description, owner and estimated value.'
            );
        }

        $stmt = $this->db->prepare("
            UPDATE loan_securities
            SET
                security_type = :type,
                description = :description,
                owner_name = :owner,
                estimated_value = :value,
                valuation_date = :valuation_date,
                location_description = :location,
                identification_reference = :reference
            WHERE loan_security_id = :id
              AND security_status IN ('PLEDGED', 'VERIFIED')
        ");

        $stmt->execute([
            'type' => $type,
            'description' => $description,
            'owner' => $ownerName,
            'value' => number_format($value, 2, '.', ''),
            'valuation_date' => $this->nullableDate(
                $data['valuation_date'] ?? null
            ),
            'location' => $this->nullableString(
                $data['location_description'] ?? null
            ),
            'reference' => $this->nullableString(
                $data['identification_reference'] ?? null
            ),
            'id' => $id
        ]);
    }

    /**
     * Verify security ownership.
     */
    public function verify(
        int $id,
        int $verifiedBy,
        string $decision,
        string $notes = ''
    ): void {
        if (!in_array($decision, ['VERIFIED', 'REJECTED'], true)) {
            throw new InvalidArgumentException(
                'Invalid security verification decision.'
            );
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                SELECT *
                FROM loan_securities
                WHERE loan_security_id = :id
                FOR UPDATE
            ");

            $stmt->execute(['id' => $id]);
            $security = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$security) {
                throw new RuntimeException('Security record not found.');
            }

            if (!in_array(
                $security['security_status'],
                ['PLEDGED', 'VERIFIED'],
                true
            )) {
                throw new RuntimeException(
                    'This security cannot be verified in its current status.'
                );
            }

            $update = $this->db->prepare("
                UPDATE loan_securities
                SET
                    security_status = :decision,
                    ownership_verified = :ownership_verified,
                    verification_notes = :notes,
                    verified_by = :verified_by,
                    verified_at = CURRENT_TIMESTAMP
                WHERE loan_security_id = :id
            ");

            $update->execute([
                'decision' => $decision,
                'ownership_verified' => $decision === 'VERIFIED' ? 1 : 0,
                'notes' => trim($notes) !== '' ? trim($notes) : null,
                'verified_by' => $verifiedBy,
                'id' => $id
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Release security only after the loan is settled or cancelled.
     */
    public function release(int $id, int $releasedBy): void
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                SELECT
                    s.*,
                    l.loan_status,
                    l.outstanding_principal,
                    l.accrued_interest
                FROM loan_securities s
                INNER JOIN loans l
                    ON l.loan_id = s.loan_id
                WHERE s.loan_security_id = :id
                FOR UPDATE
            ");

            $stmt->execute(['id' => $id]);
            $security = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$security) {
                throw new RuntimeException('Security record not found.');
            }

            if (in_array(
                $security['security_status'],
                ['RELEASED', 'REALIZED', 'REJECTED'],
                true
            )) {
                throw new RuntimeException(
                    'This security is already closed or rejected.'
                );
            }

            if (!in_array(
                $security['loan_status'],
                ['SETTLED', 'CANCELLED'],
                true
            )) {
                throw new RuntimeException(
                    'Security can only be released after the loan is settled or cancelled.'
                );
            }

            $update = $this->db->prepare("
                UPDATE loan_securities
                SET
                    security_status = 'RELEASED',
                    released_by = :released_by,
                    released_at = CURRENT_TIMESTAMP
                WHERE loan_security_id = :id
            ");

            $update->execute([
                'released_by' => $releasedBy,
                'id' => $id
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Mark a security as realized.
     *
     * This records its status only. It does not post cash or
     * accounting transactions.
     */
    public function markRealized(int $id): void
    {
        $stmt = $this->db->prepare("
            UPDATE loan_securities
            SET security_status = 'REALIZED'
            WHERE loan_security_id = :id
              AND security_status IN ('PLEDGED', 'VERIFIED')
        ");

        $stmt->execute(['id' => $id]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException(
                'Security could not be marked as realized.'
            );
        }
    }

    /**
     * Register document metadata after the controller has securely
     * stored and validated the uploaded file.
     */
    public function addDocument(
        int $securityId,
        array $file,
        string $documentType,
        string $storagePath,
        int $uploadedBy
    ): int {
        $security = $this->getById($securityId);

        if (!$security) {
            throw new RuntimeException('Security record not found.');
        }

        if (in_array(
            $security['security_status'],
            ['RELEASED', 'REALIZED', 'REJECTED'],
            true
        )) {
            throw new RuntimeException(
                'Documents cannot be added to a closed security record.'
            );
        }

        $stmt = $this->db->prepare("
            INSERT INTO security_documents (
                loan_security_id,
                document_type,
                original_file_name,
                stored_file_name,
                storage_path,
                mime_type,
                file_size_bytes,
                uploaded_by
            ) VALUES (
                :security_id,
                :document_type,
                :original_name,
                :stored_name,
                :storage_path,
                :mime_type,
                :file_size,
                :uploaded_by
            )
        ");

        $stmt->execute([
            'security_id' => $securityId,
            'document_type' => $documentType,
            'original_name' => $file['original_name'],
            'stored_name' => $file['stored_name'],
            'storage_path' => $storagePath,
            'mime_type' => $file['mime_type'],
            'file_size' => (int) $file['file_size'],
            'uploaded_by' => $uploadedBy
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Retrieve security documents.
     */
    public function getDocuments(int $securityId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                d.*,
                u.full_name AS uploaded_by_name
            FROM security_documents d
            LEFT JOIN users u
                ON u.user_id = d.uploaded_by
            WHERE d.loan_security_id = :id
            ORDER BY d.uploaded_at DESC,
                     d.security_document_id DESC
        ");

        $stmt->execute(['id' => $securityId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get an individual document.
     */
    public function getDocument(int $documentId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                d.*,
                s.loan_id,
                s.security_status
            FROM security_documents d
            INNER JOIN loan_securities s
                ON s.loan_security_id = d.loan_security_id
            WHERE d.security_document_id = :id
            LIMIT 1
        ");

        $stmt->execute(['id' => $documentId]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Dashboard summary.
     */
    public function getSummary(): array
    {
        $stmt = $this->db->query("
            SELECT
                COUNT(*) AS total_securities,
                SUM(
                    CASE
                        WHEN security_status = 'PLEDGED'
                        THEN 1 ELSE 0
                    END
                ) AS pending_verification,
                SUM(
                    CASE
                        WHEN security_status = 'VERIFIED'
                        THEN 1 ELSE 0
                    END
                ) AS verified_securities,
                SUM(
                    CASE
                        WHEN security_status = 'RELEASED'
                        THEN 1 ELSE 0
                    END
                ) AS released_securities,
                SUM(estimated_value) AS total_estimated_value
            FROM loan_securities
        ");

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total_securities' => (int) ($row['total_securities'] ?? 0),
            'pending_verification' => (int) ($row['pending_verification'] ?? 0),
            'verified_securities' => (int) ($row['verified_securities'] ?? 0),
            'released_securities' => (int) ($row['released_securities'] ?? 0),
            'total_estimated_value' => (float) ($row['total_estimated_value'] ?? 0)
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value !== '' ? $value : null;
    }

    private function nullableDate(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException(
                'Enter a valid valuation date.'
            );
        }

        return $value;
    }
}
