<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use PDO;
use Exception;
use Throwable;

class MemberApprovalService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function approve(int $memberId, int $approvedBy): void
    {
        if ($memberId < 1 || $approvedBy < 1) {
            throw new Exception('Invalid member or user account.');
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                SELECT member_id, status
                FROM members
                WHERE member_id = :member_id
                FOR UPDATE
            ");

            $stmt->execute([
                'member_id' => $memberId
            ]);

            $member = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$member) {
                throw new Exception('Member record was not found.');
            }

            if ($member['status'] !== 'PENDING') {
                throw new Exception(
                    'Only pending members can be approved.'
                );
            }

            $update = $this->db->prepare("
                UPDATE members
                SET
                    status = 'ACTIVE',
                    approved_by = :approved_by,
                    approved_at = CURRENT_TIMESTAMP
                WHERE member_id = :member_id
                  AND status = 'PENDING'
            ");

            $update->execute([
                'approved_by' => $approvedBy,
                'member_id' => $memberId
            ]);

            if ($update->rowCount() !== 1) {
                throw new Exception(
                    'Member approval could not be completed.'
                );
            }

            $this->db->commit();

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}
