<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;
use Throwable;

/** M01: saved integration configuration, with credential-preserving upsert. */
final class IntegrationsRepository {
 public function __construct(private readonly Database $database) {}
 public static function fromCurrentConnection(): self {return new self(new Database(\db()));}
 public function settings(int $org): array {
  \requireManage($org);
  return $this->database->query('SELECT sms_provider,sms_sender,payment_provider,booking_mode,deposit_percent,sms_secret IS NOT NULL AS sms_saved,payment_secret IS NOT NULL AS payment_saved FROM organization_integrations WHERE organization_id=?',[$org])->fetch() ?: ['sms_provider'=>'inherit','sms_sender'=>'','payment_provider'=>'inherit','booking_mode'=>'inherit','deposit_percent'=>30,'sms_saved'=>0,'payment_saved'=>0];
 }
 public function persist(int $org,array $v): void {
  \requireManage($org);
  $pdo=$this->database->connection();$pdo->beginTransaction();
  try{
   $this->database->query('INSERT INTO organization_integrations(organization_id,sms_provider,sms_sender,payment_provider,booking_mode,deposit_percent,sms_secret,payment_secret) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE sms_provider=VALUES(sms_provider),sms_sender=VALUES(sms_sender),payment_provider=VALUES(payment_provider),booking_mode=VALUES(booking_mode),deposit_percent=VALUES(deposit_percent),sms_secret=COALESCE(VALUES(sms_secret),sms_secret),payment_secret=COALESCE(VALUES(payment_secret),payment_secret)',[$org,...$v]);
   \audit('organization.integrations.updated',$org);
   $pdo->commit();
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
 }
}
