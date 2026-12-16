<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;

/** M20: module-owned subscription reads and privileged actions. */
final class SubscriptionAdministrationService
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new Database(\db()));
    }

public function retryPayment(int $id): bool {
    \superadmin();
    $row=$this->database->query("SELECT token,authority FROM subscription_payments WHERE id=? AND status IN ('awaiting','review') AND authority IS NOT NULL",[$id])->fetch();
    if(!$row)\abort(409,'تراکنش قابل بررسی نیست.');
    return (new \Queue\Service\SubscriptionService($this->database,new \Queue\Payment\ZarinpalGateway()))->confirm($row['token'],$row['authority']);
}
public function exportPayments(bool $refunds,array $period): never {
    \superadmin();
    [$where,$params]=\Queue\Domain\SubscriptionPeriod::where('p.created_at',$period);
    [$refundWhere,$refundParams]=\Queue\Domain\SubscriptionPeriod::where('r.recorded_at',$period);
    $rows=$this->database->query("SELECT p.id,o.name,p.months,p.amount_irr,p.status,p.created_at,p.paid_at,p.provider_reference,p.previous_until,p.extended_until,COALESCE(r.refunded,0),CASE WHEN p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL THEN p.amount_irr-COALESCE(r.refunded,0) ELSE 0 END FROM subscription_payments p JOIN organizations o ON o.id=p.organization_id LEFT JOIN (SELECT payment_id,SUM(amount_irr) AS refunded FROM subscription_refunds GROUP BY payment_id) r ON r.payment_id=p.id WHERE 1=1 $where ORDER BY p.id DESC",$params);
    if($refunds)$rows=$this->database->query("SELECT r.id,r.payment_id,o.name,r.amount_irr,r.external_reference,r.reason,r.actor_id,r.recorded_at FROM subscription_refunds r JOIN subscription_payments p ON p.id=r.payment_id JOIN organizations o ON o.id=p.organization_id WHERE 1=1 $refundWhere ORDER BY r.id DESC",$refundParams);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="'.($refunds?'subscription-refunds.csv':'subscription-payments.csv').'"');
    header('Cache-Control: no-store');
    $out=fopen('php://output','w');
    fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,$refunds?['شناسه استرداد','شناسه پرداخت','شرکت','ریال','مرجع بانکی','علت','شناسه عامل','ثبت UTC']:['شناسه','شرکت','ماه','ریال','وضعیت','ثبت UTC','پرداخت UTC','مرجع بانکی','پایان قبلی','پایان جدید','استرداد ریال','خالص تاییدشده ریال'],',','"','');
    while($row=$rows->fetch(\PDO::FETCH_NUM)){
        $row=array_map(static function($v): string {
            $s=(string)$v;
            return preg_match('/^[\s\x00-\x1f]*[=+\-@]|^[\t\r\n]/u',$s)?"'".$s:$s;
        },$row);
        fputcsv($out,$row,',','"','');
    }
    fclose($out);exit;
}

public function recordRefund(array $input): void {
    \superadmin();
    $actor=(int)\currentUser()['id'];
    $id=filter_var($input['payment_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $amount=filter_var($input['amount_irr']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000000000000]]);
    $reference=trim((string)($input['external_reference']??''));
    $reason=trim((string)($input['reason']??''));
    if(!$id||!$amount||!preg_match('/^[A-Za-z0-9_.-]{3,128}$/D',$reference)||mb_strlen($reason)<3||mb_strlen($reason)>250||($input['confirmed_external']??'')!=='1')\abort(422,'اطلاعات استرداد یا تایید بانکی نامعتبر است.');
    $pdo=$this->database->connection();$pdo->beginTransaction();
    try{
        $org=$this->database->query('SELECT organization_id FROM subscription_payments WHERE id=?',[$id])->fetchColumn();
        if(!$org)\abort(404,'تراکنش یافت نشد.');
        $this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
        $p=$this->database->query('SELECT * FROM subscription_payments WHERE id=? FOR UPDATE',[$id])->fetch();
        if(!$p||$p['paid_at']===null||$p['provider_reference']===null)\abort(409,'پرداخت تایید نشده است.');
        $prior=(int)$this->database->query('SELECT COALESCE(SUM(amount_irr),0) FROM subscription_refunds WHERE payment_id=?',[$id])->fetchColumn();
        if($amount>(int)$p['amount_irr']-$prior)\abort(409,'مبلغ بیش از مانده قابل استرداد است.');
        if($this->database->query('SELECT id FROM subscription_refunds WHERE payment_id=? AND external_reference=?',[$id,$reference])->fetchColumn())\abort(409,'مرجع استرداد تکراری است.');
        $this->database->query('INSERT INTO subscription_refunds(payment_id,amount_irr,external_reference,reason,actor_id,recorded_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP())',[$id,$amount,$reference,$reason,$actor]);
        if($p['status']==='review'&&$prior+$amount===(int)$p['amount_irr'])$this->database->query("UPDATE subscription_payments SET status='closed' WHERE id=?",[$id]);
        \audit('subscription.refund_recorded',(int)$org,['payment_id'=>$id,'amount_irr'=>$amount,'external_reference'=>$reference,'reason'=>$reason]);
        $pdo->commit();
    }catch(\Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

public function attachAuthority(array $input): void {
    \superadmin();
    $id=filter_var($input['payment_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $authority=$input['authority']??null;
    $evidence=$input['evidence']??null;
    if(!$id||!is_string($authority)||!preg_match('/^[A-Za-z0-9]{36}$/D',$authority)||!is_string($evidence)||mb_strlen(trim($evidence))<5||mb_strlen($evidence)>250||($input['matched_provider_record']??'')!=='1')\abort(422,'شناسه درگاه یا مستند تطبیق نامعتبر است.');
    $pdo=$this->database->connection();$pdo->beginTransaction();
    try{
        $org=$this->database->query('SELECT organization_id FROM subscription_payments WHERE id=?',[$id])->fetchColumn();
        if(!$org)\abort(404,'پرداخت یافت نشد.');
        $this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
        $changed=$this->database->query("UPDATE subscription_payments SET authority=?,status='review' WHERE id=? AND status='review' AND authority IS NULL AND paid_at IS NULL AND provider_reference IS NULL AND created_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE)",[$authority,$id])->rowCount();
        if($changed!==1)\abort(409,'پرداخت قابل تطبیق نیست.');
        \audit('subscription.authority_attached',(int)$org,['payment_id'=>$id,'evidence'=>trim($evidence)]);
        $pdo->commit();
    }catch(\Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

}
