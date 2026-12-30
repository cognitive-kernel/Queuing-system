<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

final class BookableResourcesRepository
{
    public function __construct(private readonly Database $database) {}


    public function managedBookableResources(int $org): array {
        \requireManage($org);
        return $this->database->query('SELECT id,name,resource_type,capacity,active FROM bookable_resources WHERE organization_id=? ORDER BY name,id',[$org])->fetchAll();
    }
    public function managedResourceServices(int $org): array {
        \requireManage($org);
        return $this->database->query('SELECT rs.resource_id,rs.service_id,r.name AS resource_name,s.name AS service_name FROM resource_services rs JOIN bookable_resources r ON r.id=rs.resource_id AND r.organization_id=rs.organization_id JOIN service_types s ON s.id=rs.service_id AND s.organization_id=rs.organization_id WHERE rs.organization_id=? ORDER BY r.name,s.name',[$org])->fetchAll();
    }

    public function managedResourceServiceHistory(int $org): array {
        \\requireManage($org);
        return $this->database->query(
            'SELECT h.resource_id,h.service_id,r.name AS resource_name,s.name AS service_name,
                    h.change_type,h.reason,h.changed_at,
                    CONCAT(u.first_name,\' \',u.last_name) AS changed_by_name
             FROM resource_service_mapping_history h
             LEFT JOIN bookable_resources r ON r.id=h.resource_id AND r.organization_id=h.organization_id
             LEFT JOIN service_types s ON s.id=h.service_id AND s.organization_id=h.organization_id
             JOIN users u ON u.id=h.changed_by
             WHERE h.organization_id=? ORDER BY h.id DESC LIMIT 50',
            [$org]
        )->fetchAll();
    }

    public function managedResourceHours(int $org): array {
        \requireManage($org);
        return $this->database->query('SELECT h.id,h.resource_id,h.weekday,h.start_time,h.end_time FROM resource_weekly_hours h JOIN bookable_resources r ON r.id=h.resource_id AND r.organization_id=h.organization_id WHERE h.organization_id=? ORDER BY h.resource_id,h.weekday,h.start_time',[$org])->fetchAll();
    }
    public function managedResourceAbsences(int $org): array {
        \requireManage($org);
        return $this->database->query('SELECT a.id,a.resource_id,a.absence_date,a.start_time,a.end_time,a.reason FROM resource_absences a JOIN bookable_resources r ON r.id=a.resource_id AND r.organization_id=a.organization_id WHERE a.organization_id=? AND a.absence_date >= DATE_SUB(?, INTERVAL 31 DAY) ORDER BY a.absence_date DESC,a.resource_id,a.start_time',[$org,(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d')])->fetchAll();
    }

    public function managedResourceDateOpenings(int $org): array {
        \requireManage($org);
        return $this->database->query('SELECT a.id,a.resource_id,a.opening_date,a.start_time,a.end_time,a.note FROM resource_date_openings a JOIN bookable_resources r ON r.id=a.resource_id AND r.organization_id=a.organization_id WHERE a.organization_id=? AND a.opening_date >= DATE_SUB(?, INTERVAL 31 DAY) ORDER BY a.opening_date DESC,a.resource_id,a.start_time',[$org,(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d')])->fetchAll();
    }
}
