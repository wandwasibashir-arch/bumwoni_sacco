<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use PDO;
use InvalidArgumentException;
use RuntimeException;

final class SystemSettingsService
{
    private PDO $db;

    private const ALLOWED_SETTINGS = [
        'app_name',
        'currency_code',
        'currency_symbol',
        'date_format',
        'timezone',

        'organization_name',
        'organization_address',
        'organization_phone',
        'organization_phone_2',
        'organization_email',
        'organization_logo',

        'receipt_title',
        'receipt_footer',
        'receipt_paper_width',
    ];

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT
                setting_key,
                setting_value,
                setting_group,
                setting_type,
                description,
                updated_at
             FROM system_settings
             ORDER BY setting_group, setting_key"
        );

        $settings = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        return $settings;
    }

    public function getGrouped(): array
    {
        $stmt = $this->db->query(
            "SELECT
                setting_key,
                setting_value,
                setting_group,
                setting_type,
                description,
                updated_at
             FROM system_settings
             ORDER BY setting_group, setting_key"
        );

        $groups = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $groups[$row['setting_group']][] = $row;
        }

        return $groups;
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT setting_value
             FROM system_settings
             WHERE setting_key = :setting_key
             LIMIT 1"
        );

        $stmt->execute([
            'setting_key' => $key,
        ]);

        $value = $stmt->fetchColumn();

        return $value === false ? $default : (string) $value;
    }

    public function updateMany(array $data, int $updatedBy): void
    {
        $this->validateSettings($data);

        if ($updatedBy <= 0) {
            throw new InvalidArgumentException(
                'Invalid user performing this update.'
            );
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "UPDATE system_settings
                 SET setting_value = :setting_value,
                     updated_by = :updated_by,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE setting_key = :setting_key"
            );

            foreach ($data as $key => $value) {
                $stmt->execute([
                    'setting_value' => $value,
                    'updated_by' => $updatedBy,
                    'setting_key' => $key,
                ]);

                if ($stmt->rowCount() === 0) {
                    $check = $this->db->prepare(
                        "SELECT COUNT(*)
                         FROM system_settings
                         WHERE setting_key = :setting_key"
                    );

                    $check->execute([
                        'setting_key' => $key,
                    ]);

                    if ((int) $check->fetchColumn() === 0) {
                        throw new RuntimeException(
                            "Setting does not exist: {$key}"
                        );
                    }
                }
            }

            $this->db->commit();

        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    private function validateSettings(array &$data): void
    {
        foreach ($data as $key => $value) {
            if (!in_array($key, self::ALLOWED_SETTINGS, true)) {
                throw new InvalidArgumentException(
                    "Unsupported setting: {$key}"
                );
            }

            $value = trim((string) ($value ?? ''));

            if (mb_strlen($value) > 2000) {
                throw new InvalidArgumentException(
                    "The value for {$key} is too long."
                );
            }

            $data[$key] = $value;
        }

        $required = [
            'app_name' => 'Application name',
            'organization_name' => 'Organization name',
            'currency_code' => 'Currency code',
        ];

        foreach ($required as $key => $label) {
            if (isset($data[$key]) && $data[$key] === '') {
                throw new InvalidArgumentException(
                    "{$label} cannot be empty."
                );
            }
        }

        if (
            isset($data['organization_email']) &&
            $data['organization_email'] !== '' &&
            !filter_var($data['organization_email'], FILTER_VALIDATE_EMAIL)
        ) {
            throw new InvalidArgumentException(
                'Enter a valid organization email address.'
            );
        }

        if (
            isset($data['receipt_paper_width']) &&
            !in_array($data['receipt_paper_width'], ['58', '80'], true)
        ) {
            throw new InvalidArgumentException(
                'Receipt paper width must be 58mm or 80mm.'
            );
        }

        if (isset($data['timezone'])) {
            try {
                new \DateTimeZone($data['timezone']);
            } catch (\Throwable) {
                throw new InvalidArgumentException(
                    'Enter a valid system timezone.'
                );
            }
        }

        if (
            isset($data['date_format']) &&
            !in_array(
                $data['date_format'],
                ['d/m/Y', 'Y-m-d', 'm/d/Y'],
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid date format selected.'
            );
        }

        if (
            isset($data['currency_code']) &&
            !preg_match('/^[A-Z]{3}$/', $data['currency_code'])
        ) {
            throw new InvalidArgumentException(
                'Currency code must contain three uppercase letters.'
            );
        }
    }
}
