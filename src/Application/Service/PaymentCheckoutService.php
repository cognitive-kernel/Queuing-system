<?php
declare(strict_types=1);
namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Payment\ZarinpalGateway;
use Queue\Security\IntegrationSecret;
use Throwable;

final class PaymentCheckoutService
{
    public function __construct(private readonly Database $db,private readonly ZarinpalGateway $gateway){}

    public function start(string $token,int $customer,string $callbackBase): string
    {
        if(!preg_match('/^[a-f0-9]{64}$/D',$token))throw new \InvalidArgumentException('Invalid token');
        $row=$this->db->query("SELECT * FROM booking_payment_intents WHERE public_token=? AND customer_id=? AND status='held' AND expires_at>UTC_TIMESTAMP()",[$token,$customer])->fetch();
        if(!$row)throw new \DomainException('Payment unavailable');
        $merchant=IntegrationSecret::decrypt($row['merchant_snapshot'],(int)$row['organization_id'],'payment-intent:'.$token);
        if($this->db->query("UPDATE booking_payment_intents SET status='requesting' WHERE id=? AND status='held' AND expires_at>UTC_TIMESTAMP()",[$row['id']])->rowCount()!==1)throw new \DomainException('Payment already started');
        try{
            $authority=$this->gateway->request($merchant,(int)$row['payable_irr'],$callbackBase.(str_contains($callbackBase,'?')?'&':'?').'token='.$token);
            if($this->db->query("UPDATE booking_payment_intents SET status='awaiting',authority=? WHERE id=? AND status='requesting'",[$authority,$row['id']])->rowCount()!==1)throw new \RuntimeException('Payment state changed');
            return $this->gateway->redirectUrl($authority);
        }catch(Throwable $e){
            $this->db->query("UPDATE booking_payment_intents SET status='review' WHERE id=? AND status='requesting'",[$row['id']]);
            throw $e;
        }
    }
}
