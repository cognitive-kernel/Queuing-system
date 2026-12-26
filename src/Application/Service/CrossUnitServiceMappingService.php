<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Throwable;

/** Persist manager-approved cross-unit mappings with immutable before/after history. */
final class CrossUnitServiceMappingService
{
    public function __construct(private readonly Database $database) {}

    public function save(
        int $sourceOrganization,
        int $sourceService,
        int $destinationOrganization,
        int $destinationService,
        string $reason = ''
    ): void {
        $actor = \requireManage($sourceOrganization);
        \requireManage($destinationOrganization);
        if ($sourceOrganization < 1 || $destinationOrganization < 1
            || $sourceOrganization === $destinationOrganization
            || $sourceService < 1 || $destinationService < 1) {
            \abort(422, 'اطلاعات تطبیق خدمت نامعتبر است.');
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
                    \abort(404, 'یکی از واحدها یافت نشد یا غیرفعال است.');
                }
            }

            if (!$this->database->query(
                'SELECT id FROM service_types WHERE id=? AND organization_id=? AND active=1 FOR UPDATE',
                [$sourceService, $sourceOrganization]
            )->fetchColumn()) {
                \abort(404, 'خدمت مبدأ فعال یافت نشد.');
            }
            if (!$this->database->query(
                'SELECT id FROM service_types WHERE id=? AND organization_id=? AND active=1 FOR UPDATE',
                [$destinationService, $destinationOrganization]
            )->fetchColumn()) {
                \abort(404, 'خدمت مقصد فعال یافت نشد.');
            }

            $existing = $this->database->query(
                'SELECT id,destination_service_id
                 FROM organization_service_mappings
                 WHERE source_organization_id=? AND source_service_id=? AND destination_organization_id=?
                 FOR UPDATE',
                [$sourceOrganization, $sourceService, $destinationOrganization]
            )->fetch();

            if (!$existing) {
                $this->database->query(
                    'INSERT INTO organization_service_mappings
                        (source_organization_id,source_service_id,destination_organization_id,destination_service_id,mapping_method,created_by)
                     VALUES(?,?,?,?,\'manual\',?)',
                    [$sourceOrganization, $sourceService, $destinationOrganization, $destinationService, (int)$actor['id']]
                );
                $mappingId = (int)$pdo->lastInsertId();
                $previousDestinationService = null;
                $changeType = 'created';
                $historyReason = self::mappingReason($reason, false);
            } else {
                $mappingId = (int)$existing['id'];
                $previousDestinationService = (int)$existing['destination_service_id'];
                if ($previousDestinationService === $destinationService) {
                    $pdo->commit();
                    return;
                }
                $historyReason = self::mappingReason($reason, true);
                $changeType = 'updated';
                // Keep created_by immutable; changed_by belongs to the history event.
                $this->database->query(
                    'UPDATE organization_service_mappings
                     SET destination_service_id=?,mapping_method=\'manual\',updated_at=UTC_TIMESTAMP()
                     WHERE id=?',
                    [$destinationService, $mappingId]
                );
            }

            $this->database->query(
                'INSERT INTO organization_service_mapping_history
                    (mapping_id,source_organization_id,source_service_id,destination_organization_id,
                     previous_destination_service_id,new_destination_service_id,change_type,reason,changed_by)
                 VALUES(?,?,?,?,?,?,?,?,?)',
                [$mappingId,$sourceOrganization,$sourceService,$destinationOrganization,
                 $previousDestinationService,$destinationService,$changeType,$historyReason,(int)$actor['id']]
            );
            \audit('cross_unit_service_mapping.saved', $sourceOrganization, [
                'mapping_id'=>$mappingId,
                'source_service_id'=>$sourceService,
                'destination_organization_id'=>$destinationOrganization,
                'previous_destination_service_id'=>$previousDestinationService,
                'new_destination_service_id'=>$destinationService,
                'change_type'=>$changeType,
                'reason'=>$historyReason,
                'mapping_method'=>'manual',
            ]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public function remove(
        int $sourceOrganization,
        int $sourceService,
        int $destinationOrganization,
        string $reason = ''
    ): void {
        $actor = \requireManage($sourceOrganization);
        \requireManage($destinationOrganization);
        if ($sourceOrganization < 1 || $destinationOrganization < 1
            || $sourceOrganization === $destinationOrganization || $sourceService < 1) {
            \abort(422, 'اطلاعات تطبیق نامعتبر است.');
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
                    \abort(404, 'یکی از واحدها یافت نشد.');
                }
            }

            $mapping = $this->database->query(
                'SELECT id,destination_service_id FROM organization_service_mappings
                 WHERE source_organization_id=? AND source_service_id=? AND destination_organization_id=?
                 FOR UPDATE',
                [$sourceOrganization, $sourceService, $destinationOrganization]
            )->fetch();

            if ($mapping) {
                $historyReason = self::mappingReason($reason, true);
                $mappingId = (int)$mapping['id'];
                $previousDestinationService = (int)$mapping['destination_service_id'];
                $this->database->query(
                    'INSERT INTO organization_service_mapping_history
                        (mapping_id,source_organization_id,source_service_id,destination_organization_id,
                         previous_destination_service_id,new_destination_service_id,change_type,reason,changed_by)
                     VALUES(?,?,?,?,?,NULL,\'removed\',?,?)',
                    [$mappingId,$sourceOrganization,$sourceService,$destinationOrganization,
                     $previousDestinationService,$historyReason,(int)$actor['id']]
                );
                $this->database->query(
                    'DELETE FROM organization_service_mappings WHERE id=?',
                    [$mappingId]
                );
                \audit('cross_unit_service_mapping.removed', $sourceOrganization, [
                    'mapping_id'=>$mappingId,
                    'source_service_id'=>$sourceService,
                    'destination_organization_id'=>$destinationOrganization,
                    'previous_destination_service_id'=>$previousDestinationService,
                    'new_destination_service_id'=>null,
                    'change_type'=>'removed',
                    'reason'=>$historyReason,
                ]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    private static function mappingReason(string $reason, bool $required): ?string
    {
        $reason = trim($reason);
        $length = preg_match_all('/./us', $reason);
        if ($length === false || $length > 500 || ($required && $length < 5)
            || (!$required && $length > 0 && $length < 5)) {
            \abort(422, 'علت اصلاح یا حذف تطبیق باید بین ۵ تا ۵۰۰ نویسه باشد.');
        }
        return $reason === '' ? null : $reason;
    }
}
