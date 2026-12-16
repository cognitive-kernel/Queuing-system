<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/** M19: historical tariff versions and bounded organization tariff management. */
final class TariffsRepository {
 public function __construct(private readonly Database $database) {}
 public static function fromCurrentConnection(): self {return new self(new Database(\db()));}
 public function applicable(int $org,string $date): array {
  return $this->database->query('SELECT * FROM organization_tariffs WHERE organization_id=? AND valid_from<=? AND valid_to>=? ORDER BY id DESC',[$org,$date,$date])->fetchAll();
 }
 public function forManagement(int $org): array {
  \requireManage($org);
  return $this->database->query('SELECT * FROM organization_tariffs WHERE organization_id=? ORDER BY id DESC LIMIT 100',[$org])->fetchAll();
 }
 public function create(int $org,array $input): void {
  \requireManage($org);
  $from=$input['valid_from']??null;$to=$input['valid_to']??null;
  $start=$input['start']??null;$end=$input['end']??null;$day=$input['weekday']??'';
  $fee=filter_var($input['fee']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>1000000000000]]);
  if(!is_string($from)||!is_string($to)||!\validDate($from)||!\validDate($to)||$from>$to
   ||$from<(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d')
   ||!is_string($start)||!is_string($end)||!\validTime($start)||!\validTime($end)||$start>=$end
   ||($day!==''&&!in_array($day,['0','1','2','3','4','5','6'],true))||$fee===false)\abort(422,'تعرفه نامعتبر است.');
  $pdo=$this->database->connection();$pdo->beginTransaction();
  try{
   $this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
   $this->database->query('INSERT INTO organization_tariffs(organization_id,valid_from,valid_to,weekday,start_time,end_time,fee_irr) VALUES(?,?,?,?,?,?,?)',[$org,$from,$to,$day===''?null:(int)$day,$start,$end,$fee]);
   \audit('tariff.created',$org,['tariff_id'=>(int)$pdo->lastInsertId()]);
   $pdo->commit();
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
 }
}
