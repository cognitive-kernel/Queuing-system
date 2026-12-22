<?php
declare(strict_types=1);

namespace Queue\\Service;

use Queue\\Infrastructure\\Database;
use Throwable;

/** Persist a manager-approved service mapping between two units. */
final class CrossUnitServiceMappingService
{
    public function __construct(private readonly Database $database) {}

    public function save(int $sourceOrganization, int $sourceService, int $destinationOrganization, int $destinationService): void
    {
        $actor = \\requireManage($sourceOrganization);
        \\requireManage($destinationOrganization);
        if ($sourceOrganization < 1 || $destinationOrganization < 1
            || $sourceOrganization === $destinationOrganization
            || $sourceService < 1 || $destinationService < 1) {
            \\abort(422, 'اطلاعات تطبیق خدمت نامعتبر است.');
        }

        $pdo = $this->database->connection();
        $pdo->beginTransaction();
        try {
            $organizations = [$sourceOrganization, $destinationOrganization];
            sort($organizations, SORT_NUMERIC);
            foreach ($organizations as $organization) {
                if (!$this->database->query(
                    'SELECT id FROM organizations WHERE id=? AND is_active=1 FOR UPDATE',
                    [$organization]
                )->fetchColumn()) {
                    \\abort(404, 'یکی از واحدها یافت نشد یا غیرفعال است.');
                }
            }

            if (!$this->database->query(
                'SELECT id FROM service_types WHERE id=? AND organization_id=? AND active=1 FOR UPDATE',
                [$sourceService, $sourceOrganization]
            )->fetchColumn()) {
                \\abort(404, 'خدمت مبدأ فعال یافت نشد.');
            }
            if (!$this->database->query(
                'SELECT id FROM service_types WHERE id=? AND organization_id=? AND active=1 FOR UPDATE',
                [$destinationService, $destinationOrganization]
            )->fetchColumn()) {
                \\abort(404, 'خدمت مقصد فعال یافت نشد.');
            }

            $this->database->query(
                'INSERT INTO organization_service_mappings
                    (source_organization_id,source_service_id,destination_organization_id,destination_service_id,mapping_method,created_by)
                 VALUES(?,?,?,?,\\'manual\\',?)
                 ON DUPLICATE KEY UPDATE
                    destination_service_id=VALUES(destination_service_id),
                    mapping_method=\\'manual\\',
                    created_by=VALUES(created_by),
                    updated_at=UTC_TIMESTAMP()',
                [$sourceOrganization, $sourceService, $destinationOrganization, $destinationService, (int)$actor['id']]
            );
            \\audit('cross_unit_service_mapping.saved', $sourceOrganization, [
                'source_service_id'=>$sourceService,
                'destination_organization_id'=>$destinationOrganization,
                'destination_service_id'=>$destinationService,
                'mapping_method'=>'manual',
            ]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public function remove(int $sourceOrganization, int $sourceService, int $destinationOrganization): void
    {
        \\requireManage($sourceOrganization);
        \\requireManage($destinationOrganization);
        if ($sourceOrganization < 1 || $destinationOrganization < 1
            || $sourceOrganization === $destinationOrganization || $sourceService < 1) {
            \\abort(422, 'اطلاعات تطبیق خدمت نامعتبر است.');
        }

        $pdo = $this->database->connection();
        $pdo->beginTransaction();
        try {
            $organizations = [$sourceOrganization, $destinationOrganization];
            sort($organizations, SORT_NUMERIC);
            foreach ($organizations as $organization) {
                if (!$this->database->query(
                    'SELECT id FROM organizations WHERE id=? FOR UPDATE',
                    [$organization]
                )->fetchColumn()) {
                    \\abort(404, 'یکی از واحدها یافت نشد.');
                }
            }

            $mapping = $this->database->query(
                'SELECT id FROM organization_service_mappings
                 WHERE source_organization_id=? AND source_service_id=? AND destination_organization_id=?
                 FOR UPDATE',
                [$sourceOrganization, $sourceService, $destinationOrganization]
            )->fetchColumn();

            if ($mapping !== false) {
                $this->database->query(
                    'DELETE FROM organization_service_mappings WHERE id=?',
                    [(int)$mapping]
                );
                \\audit('cross_unit_service_mapping.removed', $sourceOrganization, [
                    'source_service_id'=>$sourceService,
                    'destination_organization_id'=>$destinationOrganization,
                ]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
