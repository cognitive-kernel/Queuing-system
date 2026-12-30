<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;

/**
 * Resolves a source service in another unit.
 * A persisted manual mapping takes precedence; otherwise service code is
 * matched first and a normalized exact name is the fallback.
 */
final class CrossUnitServiceMatcher
{
    public function __construct(private readonly Database $database) {}

    public function resolve(int $sourceOrganization, int $sourceService, int $destinationOrganization): array
    {
        if ($sourceOrganization < 1 || $sourceService < 1 || $destinationOrganization < 1
            || $sourceOrganization === $destinationOrganization) {
            \abort(422, 'واحد یا خدمت مقصد نامعتبر است.');
        }

        $source = $this->database->query(
            'SELECT id, organization_id, name, service_code, duration_minutes
             FROM service_types
             WHERE id=? AND organization_id=? AND active=1',
            [$sourceService, $sourceOrganization]
        )->fetch();
        if (!$source) {
            \abort(404, 'خدمت مبدأ یافت نشد.');
        }

        // A saved manual choice is authoritative while its destination is
        // active. A disabled or stale target falls through to deterministic
        // automatic matching so stale configuration does not block customers.
        $manual = $this->database->query(
            'SELECT m.id AS mapping_id,d.id AS service_id,d.name,d.service_code,
                    d.duration_minutes,d.fee_irr,d.active
             FROM organization_service_mappings m
             LEFT JOIN service_types d
               ON d.id=m.destination_service_id
              AND d.organization_id=m.destination_organization_id
             WHERE m.source_organization_id=? AND m.source_service_id=?
               AND m.destination_organization_id=?',
            [$sourceOrganization, $sourceService, $destinationOrganization]
        )->fetch();
        if ($manual && (int)($manual['active'] ?? 0)) {
            return ['status'=>'matched','method'=>'manual','source'=>$source,'destination'=>$manual];
        }
        // A disabled manual target must not disable automatic matching for
        // the customer. Continue with the same deterministic code/name rules;
        // ambiguous matches still require an administrator decision.

        if (is_string($source['service_code']) && trim($source['service_code']) !== '') {
            $byCode = $this->database->query(
                'SELECT id AS service_id,name,service_code,duration_minutes,fee_irr
                 FROM service_types
                 WHERE organization_id=? AND active=1
                   AND UPPER(TRIM(service_code))=?',
                [$destinationOrganization, mb_strtoupper(trim($source['service_code']), 'UTF-8')]
            )->fetchAll();
            if (count($byCode) === 1) {
                return ['status'=>'matched','method'=>'code','source'=>$source,'destination'=>$byCode[0]];
            }
            if (count($byCode) > 1) {
                return ['status'=>'ambiguous','method'=>'code','source'=>$source,'destination'=>null];
            }
        }

        $candidates = $this->database->query(
            'SELECT id AS service_id,name,service_code,duration_minutes,fee_irr
             FROM service_types WHERE organization_id=? AND active=1',
            [$destinationOrganization]
        )->fetchAll();
        $sourceName = self::normalizeName((string)$source['name']);
        $matches = array_values(array_filter(
            $candidates,
            static fn(array $candidate): bool => self::normalizeName((string)$candidate['name']) === $sourceName
        ));

        if (count($matches) === 1) {
            return ['status'=>'matched','method'=>'name','source'=>$source,'destination'=>$matches[0]];
        }
        return [
            'status'=>count($matches) > 1 ? 'ambiguous' : 'unmatched',
            'method'=>'name',
            'source'=>$source,
            'destination'=>null,
        ];
    }

    private static function normalizeName(string $name): string
    {
        $name = strtr(trim($name), ['ي'=>'ی','ك'=>'ک']);
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;
        return mb_strtolower($name, 'UTF-8');
    }
}
