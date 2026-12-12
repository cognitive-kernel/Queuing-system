<?php
declare(strict_types=1);
namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Payment\ZarinpalGateway;
use Queue\Security\IntegrationSecret;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final class SubscriptionService
{
    public function __construct(private readonly Database $db,private readonly ZarinpalGateway $gateway){}

    public function start(int $org,int $user,int $months,int $expected): string
    {
        \Queue\Domain\SubscriptionTerm::end((new DateTimeImmutable('today',new DateTimeZone('Asia/Tehran')))->format('Y-m-d'),$months);
        $merchant=\config('SUBSCRIPTION_MERCHANT_ID');
        $callback=\config('SUBSCRIPTION_CALLBACK_URL');
        if(\config('SUBSCRIPTION_ENABLED','0')!=='1'||!preg_match('/^[a-f0-9-]{36}$/iD',$merchant)||!filter_var($callback,FILTER_VALIDATE_URL)||parse_url($callback,PHP_URL_SCHEME)!=='https'||parse_url($callback,PHP_URL_FRAGMENT)!==null)\abort(503,'درگاه اشتراک آماده نیست.');
        $pdo=$this->db->connection();$pdo->beginTransaction();
        try{
            $company=$this->db->query("SELECT o.* FROM organizations o JOIN organization_users u ON u.organization_id=o.id WHERE o.id=? AND o.parent_id IS NULL AND u.user_id=? AND u.role='manager' FOR UPDATE",[$org,$user])->fetch();
            if(!$company||!$company['manual_enabled']||$company['valid_until']===null)\abort(403,'خرید اشتراک برای این شرکت مجاز نیست.');
            if($this->db->query("SELECT id FROM subscription_payments WHERE organization_id=? AND status IN ('requesting','awaiting','review') LIMIT 1",[$org])->fetchColumn())\abort(409,'ابتدا پرداخت قبلی را تعیین تکلیف کنید.');
            $plan=$this->db->query('SELECT price_irr FROM subscription_plans WHERE months=? AND active=1 FOR UPDATE',[$months])->fetchColumn();
            if(!$plan||(int)$plan!==$expected)\abort(409,'قیمت پلن تغییر کرده است؛ صفحه را تازه کنید.');
            $token=bin2hex(random_bytes(32));
            $snapshot=IntegrationSecret::encrypt($merchant,$org,'subscription:'.$token);
            $this->db->query('INSERT INTO subscription_payments(organization_id,user_id,months,amount_irr,token,merchant_snapshot) VALUES(?,?,?,?,?,?)',[$org,$user,$months,$expected,$token,$snapshot]);
            $id=(int)$pdo->lastInsertId();$pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        try{
            $authority=$this->gateway->request($merchant,$expected,$callback.(str_contains($callback,'?')?'&':'?').'token='.$token);
            $this->db->query("UPDATE subscription_payments SET authority=?,status='awaiting' WHERE id=? AND status='requesting'",[$authority,$id]);
            return $this->gateway->redirectUrl($authority);
        }catch(Throwable $e){
            $this->db->query("UPDATE subscription_payments SET status='review' WHERE id=? AND status='requesting'",[$id]);
            \abort(503,'نتیجه درخواست پرداخت نامشخص است.');
        }
    }

    public function confirm(string $token,string $authority): bool
    {
        $row=$this->db->query('SELECT * FROM subscription_payments WHERE token=? AND authority=?',[$token,$authority])->fetch();
        if(!$row)return false;
        if($row['status']==='paid')return true;
        if($row['paid_at']!==null || !in_array($row['status'],['awaiting','review'],true))return false;
        $merchant=IntegrationSecret::decrypt($row['merchant_snapshot'],(int)$row['organization_id'],'subscription:'.$token);
        $claimed=$this->db->query("UPDATE subscription_payments SET last_attempt_at=UTC_TIMESTAMP() WHERE id=? AND paid_at IS NULL AND status IN ('awaiting','review') AND (last_attempt_at IS NULL OR last_attempt_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 60 SECOND))",[$row['id']])->rowCount();
        if($claimed!==1)return false;
        try{$reference=$this->gateway->verify($merchant,(int)$row['amount_irr'],$authority);}
        catch(Throwable $e){
            $this->db->query("UPDATE subscription_payments SET status='review' WHERE id=? AND status='awaiting'",[$row['id']]);
            throw $e;
        }
        $pdo=$this->db->connection();$pdo->beginTransaction();
        try{
            $org=$this->db->query('SELECT * FROM organizations WHERE id=? FOR UPDATE',[$row['organization_id']])->fetch();
            $payment=$this->db->query('SELECT * FROM subscription_payments WHERE id=? FOR UPDATE',[$row['id']])->fetch();
            if($payment['status']==='paid'){$pdo->commit();return true;}
            if($payment['paid_at']!==null || !in_array($payment['status'],['awaiting','review'],true))throw new \RuntimeException('Payment state changed during verification');
            if(!$org||$org['valid_until']===null){
                $this->db->query("UPDATE subscription_payments SET status='review',provider_reference=?,paid_at=UTC_TIMESTAMP() WHERE id=?",[$reference,$row['id']]);
                $this->captureReceipt((int)$row['id']);
                $pdo->commit();return false;
            }
            $today=new DateTimeImmutable('today',new DateTimeZone('Asia/Tehran'));
            $start=max($today->format('Y-m-d'),$org['valid_from']??'',$org['valid_until']>=$today->format('Y-m-d')?(new DateTimeImmutable($org['valid_until']))->modify('+1 day')->format('Y-m-d'):'');
            $end=\Queue\Domain\SubscriptionTerm::end($start,(int)$payment['months']);
            $this->db->query('UPDATE organizations SET valid_from=COALESCE(valid_from,?),valid_until=?,is_active=manual_enabled WHERE id=?',[$start,$end,$org['id']]);
            $this->db->query("UPDATE subscription_payments SET status='paid',provider_reference=?,paid_at=UTC_TIMESTAMP(),previous_until=?,extended_until=? WHERE id=?",[$reference,$org['valid_until'],$end,$payment['id']]);
            $this->captureReceipt((int)$payment['id']);
            $pdo->commit();return true;
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }

    private function captureReceipt(int $id): void
    {
        $this->db->query('INSERT INTO subscription_receipts(payment_id,company_name,months,amount_irr,provider_reference,paid_at,previous_until,extended_until,captured_at) SELECT p.id,o.name,p.months,p.amount_irr,p.provider_reference,p.paid_at,p.previous_until,p.extended_until,UTC_TIMESTAMP() FROM subscription_payments p JOIN organizations o ON o.id=p.organization_id WHERE p.id=? AND p.paid_at IS NOT NULL AND p.provider_reference IS NOT NULL',[$id]);
    }
}
