<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** M13: manager-guarded display and provider-scoped read queries. */
final class QueueDisplaysRepository
{
    public function __construct(private readonly Database $database) {}
    public static function fromCurrentConnection(): self {return new self(new Database(\db()));}

    public function providers(int $org): array {
        \requireManage($org);
        return $this->database->query('SELECT id,full_name FROM service_providers WHERE organization_id=? AND active=1 ORDER BY full_name,id',[$org])->fetchAll();
    }
    public function displays(int $org): array {
        \requireManage($org);
        return $this->database->query('SELECT id,title,mode,active,refresh_seconds,slide_seconds,announcement_seconds FROM queue_displays WHERE organization_id=? ORDER BY id DESC',[$org])->fetchAll();
    }
    public function providerAssignments(int $org): array {
        \requireManage($org);
        $rows=$this->database->query('SELECT dp.display_id,dp.provider_id FROM queue_display_providers dp JOIN queue_displays d ON d.id=dp.display_id WHERE d.organization_id=? AND d.active=1 ORDER BY dp.sort_order,dp.provider_id',[$org])->fetchAll();
        $assignments=[];
        foreach($rows as $row)$assignments[(int)$row['display_id']][]=(int)$row['provider_id'];
        return $assignments;
    }
}
