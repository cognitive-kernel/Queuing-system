<?php
declare(strict_types=1);
namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Repository\BookingRepository;
use Queue\Payment\ZarinpalGateway;
use Queue\Security\IntegrationSecret;
use Throwable;

final class PaymentConfirmationService
{
    public function __construct(private readonly Database $db,private readonly BookingRepository $bookings,private readonly ZarinpalGateway $gateway){}

    /**
     * Called only with the organization, payment intent and slot rows locked.
     * A completed bank charge is no longer a capacity hold even if the
     * appointment needs financial/manual reconciliation.
     */
    private function recordVerifiedReview(array $intent,string $reference,array|false $slot): void
    {
        $this->db->query(
            "UPDATE booking_payment_intents SET status='review',
             provider_reference=?,paid_at=COALESCE(paid_at,UTC_TIMESTAMP())
             WHERE id=?",
            [$reference,$intent['id']]
        );
        if ($slot && (int)$slot['booked_count']>0) {
            if (!$this->bookings->releaseCapacity((int)$slot['id'])) {
                throw new \RuntimeException('Verified payment hold capacity release failed');
            }
        }
    }

    public function confirm(string $token,string $authority): int
    {
        if(!preg_match('/^[a-f0-9]{64}$/D',$token)||!preg_match('/^[A-Za-z0-9]{36}$/D',$authority))throw new \InvalidArgumentException('Invalid callback');
        $row=$this->db->query('SELECT * FROM booking_payment_intents WHERE public_token=? AND authority=?',[$token,$authority])->fetch();
        if(!$row)throw new \DomainException('Payment not found');
        if($row['status']==='paid')return (int)$row['booking_id'];
        if($row['paid_at']!==null)throw new \DomainException('Payment already verified; operator resolution required');
        if(!in_array($row['status'],['awaiting','review'],true))throw new \DomainException('Payment not ready');
        $merchant=IntegrationSecret::decrypt($row['merchant_snapshot'],(int)$row['organization_id'],'payment-intent:'.$token);
        if($this->db->query("UPDATE booking_payment_intents SET status='verifying' WHERE id=? AND status IN ('awaiting','review')",[$row['id']])->rowCount()!==1)throw new \DomainException('Verification already running');
        $connection=$this->db->connection();
        try{
            $reference=$this->gateway->verify($merchant,(int)$row['payable_irr'],$authority);
            $connection->beginTransaction();
            // Lock in the same order as booking/hold creation (organization,
            // then payment intent and slot) to reduce lock inversion deadlocks.
            $organization=$this->db->query('SELECT o.is_active,COALESCE(p.is_active,1) AS parent_active FROM organizations o LEFT JOIN organizations p ON p.id=o.parent_id WHERE o.id=? FOR UPDATE',[$row['organization_id']])->fetch();
            $locked=$this->db->query('SELECT * FROM booking_payment_intents WHERE id=? FOR UPDATE',[$row['id']])->fetch();
            if(!$locked||$locked['status']!=='verifying')throw new \RuntimeException('Payment state changed');
            $slot=$this->db->query('SELECT * FROM slots WHERE id=? AND organization_id=? FOR UPDATE',[$locked['slot_id'],$locked['organization_id']])->fetch();
            if(!$slot||$slot['booked_count']<1||$this->bookings->exists((int)$slot['id'],(int)$locked['customer_id'])){
                // The gateway has already verified the charge: persist the proof
                // instead of retrying verification or silently losing the money.
                $this->recordVerifiedReview($locked,$reference,$slot);
                $connection->commit();
                throw new \DomainException('Verified payment requires booking reconciliation');
            }
            $customerActive=$this->db->query('SELECT is_active FROM users WHERE id=?',[$locked['customer_id']])->fetchColumn();
            $start=new \DateTimeImmutable($slot['slot_date'].' '.$slot['start_time'],new \DateTimeZone('Asia/Tehran'));
            if(!$organization||!(int)$organization['is_active']||!(int)$organization['parent_active']||!(int)$customerActive||$start->getTimestamp()<=time()){
                $this->recordVerifiedReview($locked,$reference,$slot);
                $connection->commit();
                throw new \DomainException('Verified payment requires operator resolution');
            }
            // Provider checks are enforced at settlement, retaining the already verified bank amount.
            $choice=null;
            if ($locked['service_id']!==null || $locked['provider_id']!==null) {
                $choiceValid=true;
                try {
                    $choice=$this->bookings->selectedService(
                        $locked['service_id']===null?null:(int)$locked['service_id'],
                        $locked['provider_id']===null?null:(int)$locked['provider_id'],
                        (int)$locked['organization_id']
                    );
                    if (!$choice || (int)$choice['duration_minutes'] !== (int)((strtotime('1970-01-01 '.$slot['end_time'].' UTC')-strtotime('1970-01-01 '.$slot['start_time'].' UTC'))/60)
                        || !(new \Queue\Repository\ProviderAvailabilityRepository($this->db))->available((int)$choice['provider_id'],0,$slot['slot_date'],$slot['start_time'],$slot['end_time'],(int)$locked['id'])) {
                        throw new \DomainException('Provider unavailable');
                    }
                } catch (\Throwable $exception) {
                    $choiceValid=false;
                }
                if (!$choiceValid) {
                    $this->recordVerifiedReview($locked,$reference,$slot);
                    $connection->commit();
                    throw new \DomainException('Verified payment requires provider reconciliation');
                }
            }
            $resourceValid=true;
            try {
                $resourceId=$locked['resource_id']===null?null:(int)$locked['resource_id'];
                $resources=new \Queue\Repository\ResourceAvailabilityRepository($this->db);
                if ($choice) {
                    $resources->qualified((int)$locked['organization_id'],(int)$choice['service_id'],$resourceId);
                    if ($resourceId!==null && !$resources->available(
                        $resourceId,0,$slot['slot_date'],$slot['start_time'],$slot['end_time'],(int)$locked['id']
                    )) {
                        $resourceValid=false;
                    }
                } elseif ($resourceId!==null) {
                    $resourceValid=false;
                }
            } catch (\Throwable $exception) {
                $resourceValid=false;
            }
            if (!$resourceValid) {
                $this->recordVerifiedReview($locked,$reference,$slot);
                $connection->commit();
                throw new \DomainException('Verified payment requires resource reconciliation');
            }
            $booking=$this->bookings->insert((int)$slot['id'],(int)$locked['customer_id'],(int)$locked['total_irr'],strtoupper(bin2hex(random_bytes(8))),$choice?(int)$choice['service_id']:null,$choice?(int)$choice['provider_id']:null,$resourceId);
            if ($choice) $this->bookings->recordProviderAssignment($booking,$choice,(int)$locked['customer_id'],(int)$locked['organization_id']);
            $this->db->query("UPDATE booking_payment_intents SET status='paid',booking_id=?,provider_reference=?,paid_at=UTC_TIMESTAMP() WHERE id=?",[$booking,$reference,$locked['id']]);
            $this->bookings->enqueueNotification($booking,'created',$slot['slot_date'],$slot['start_time']);
            $this->bookings->scheduleReminder($booking);
            $connection->commit();
            return $booking;
        }catch(Throwable $e){
            if($connection->inTransaction())$connection->rollBack();
            $this->db->query("UPDATE booking_payment_intents SET status='review' WHERE id=? AND status='verifying'",[$row['id']]);
            throw $e;
        }
    }
}
