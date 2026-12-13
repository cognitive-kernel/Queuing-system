<?php
declare(strict_types=1);
namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Payment\PaymentGateway;
use Queue\Security\IntegrationSecret;
use Throwable;

final class PaymentCheckoutService
{
    public function __construct(private readonly Database $db,private readonly PaymentGateway $gateway){}

    public function start(string $token,int $customer,string $callbackBase): string
    {
        if(!preg_match('/^[a-f0-9]{64}$/D',$token))throw new \InvalidArgumentException('Invalid token');
        $row=$this->db->query("SELECT * FROM booking_payment_intents WHERE public_token=? AND customer_id=? AND status='held' AND expires_at>UTC_TIMESTAMP()",[$token,$customer])->fetch();
        if(!$row)throw new \DomainException('Payment unavailable');
        if($row['purpose']==='topup') {
            $booking=$this->db->query(
                'SELECT b.status,b.customer_id,b.slot_id,b.fee_irr,s.slot_date,s.start_time
                 FROM bookings b JOIN slots s ON s.id=b.slot_id
                 WHERE b.id=? AND s.organization_id=?',
                [$row['booking_id'],$row['organization_id']]
            )->fetch();
            if(!$booking || $booking['status']!=='confirmed'
                || (int)$booking['customer_id']!==$customer
                || (int)$booking['slot_id']!==(int)$row['slot_id'])
                throw new \DomainException('Top-up appointment changed');
            $start=new \DateTimeImmutable(
                $booking['slot_date'].' '.$booking['start_time'],
                new \DateTimeZone('Asia/Tehran')
            );
            if($start->getTimestamp()<=time() ||
               (int)$row['payable_irr']>(int)(new ReceptionService($this->db))
                   ->balance((int)$row['booking_id'],(int)$booking['fee_irr'])['balance_irr']) {
                throw new \DomainException('Top-up balance or appointment changed');
            }
        }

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
