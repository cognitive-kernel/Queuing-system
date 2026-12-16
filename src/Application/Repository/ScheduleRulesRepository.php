<?php
declare(strict_types=1);
namespace Queue\Repository;
use Queue\Infrastructure\Database;
final class ScheduleRulesRepository {
    public function __construct(private readonly Database $database) {}
    public function insertWeeklyRule(int $org,int $day,string $start,string $end,int $mins,int $cap,string $price): void {
        $pdo=$this->database->connection();$pdo->beginTransaction();
        try {
            $this->lockOrganization($org);
            if($this->database->query('SELECT 1 FROM weekly_hours WHERE organization_id=? AND weekday=? AND start_time<? AND end_time>?',[$org,$day,$end,$start])->fetchColumn())\abort(409,'بازه کاری با قانون قبلی هم‌پوشانی دارد.');
            $this->database->query('INSERT INTO weekly_hours(organization_id,weekday,start_time,end_time,slot_minutes,capacity,price_irr) VALUES(?,?,?,?,?,?,?)',[$org,$day,$start,$end,$mins,$cap,$price]);
            $pdo->commit();
        }catch(\Throwable $error){if($pdo->inTransaction())$pdo->rollBack();throw $error;}
    }
    public function upsertDateOverride(int $org,string $date,int $closed,string $start,string $end,int $mins,int $cap,string $price): void {
        $pdo=$this->database->connection();$pdo->beginTransaction();
        try {
            $this->lockOrganization($org);
            $this->database->query('INSERT INTO date_overrides(organization_id,work_date,is_closed,start_time,end_time,slot_minutes,capacity,price_irr) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE is_closed=VALUES(is_closed),start_time=VALUES(start_time),end_time=VALUES(end_time),slot_minutes=VALUES(slot_minutes),capacity=VALUES(capacity),price_irr=VALUES(price_irr)',[$org,$date,$closed,$closed?null:$start,$closed?null:$end,$closed?null:$mins,$closed?null:$cap,$closed?null:$price]);
            $pdo->commit();
        }catch(\Throwable $error){if($pdo->inTransaction())$pdo->rollBack();throw $error;}
    }
    public function deleteWeeklyRule(int $org,int $id): void {
        $pdo=$this->database->connection();$pdo->beginTransaction();
        try {
            $this->lockOrganization($org);
            $this->database->query('DELETE FROM weekly_hours WHERE id=? AND organization_id=?',[$id,$org]);
            $pdo->commit();
        }catch(\Throwable $error){if($pdo->inTransaction())$pdo->rollBack();throw $error;}
    }
    private function lockOrganization(int $org): void {
        if($this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)\abort(404,'مجموعه یافت نشد.');
    }
}
