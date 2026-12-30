<?php
declare(strict_types=1);
namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Repository\BookingRepository;
use Queue\Payment\PaymentGateway;
use Queue\Security\IntegrationSecret;
use Throwable;

final class PaymentConfirmationService
{
    public function __construct(private readonly Database $db,private readonly BookingRepository $bookings,private readonly PaymentGateway $gateway){}

    /**
     * Called only with the organization, payment intent and slot rows locked.
     * A completed bank charge is no longer a capacity hold even if the
     * appointment needs financial/manual reconciliation.
     */
    private function recordVerifiedReview(array $intent,string $reference,array|false $slot): void
    {
        // booked_count is a shared counter, not proof that this intent
        // owns one of those positions. Consult the explicitly tracked hold
        // ownership while the payment and organization are locked.
        $owner=$this->db->query(
            'SELECT slot_id,purpose,capacity_reserved FROM booking_payment_intents WHERE id=? FOR UPDATE',
            [$intent['id']]
        )->fetch();
        if(!$owner)throw new \RuntimeException('Payment hold not found');
        if($owner['purpose']==='booking' && (int)$owner['capacity_reserved']===1) {
            if(!$slot || (int)$slot['id']!==(int)$owner['slot_id'] ||
               !$this->bookings->releaseCapacity((int)$owner['slot_id'])) {
                throw new \RuntimeException('Owned payment hold cannot be released safely');
            }
        }
        // The bank proof and hold-ownership transition must commit together.
        $this->db->query(
            "UPDATE booking_payment_intents SET status='review',capacity_reserved=0,
             provider_reference=?,paid_at=COALESCE(paid_at,UTC_TIMESTAMP())
             WHERE id=?",
            [$reference,$intent['id']]
        );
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
        // Lease each external bank request. Recovery may supersede an old
        // request, but its eventual callback must never settle a newer claim.
        $claim=bin2hex(random_bytes(16));
        if($this->db->query(
            "UPDATE booking_payment_intents SET status='verifying',verification_claim=?
             WHERE id=? AND status IN ('awaiting','review')
             AND paid_at IS NULL AND provider_reference IS NULL",
            [$claim,$row['id']]
        )->rowCount()!==1)throw new \DomainException('Verification already running');
        $connection=$this->db->connection();
        try{
            $reference=$this->gateway->verify($merchant,(int)$row['payable_irr'],$authority);
            // Persist the provider's verified response *before* taking the
            // organization lock. Even a superseded request remains evidence
            // for manual reconciliation, not authority to create a booking.
            if(!is_string($reference)||$reference===''||strlen($reference)>128)
                throw new \RuntimeException('Invalid provider reference');
            $this->db->query(
                'INSERT INTO booking_payment_verification_evidence
                 (payment_id,verification_claim,provider_reference) VALUES(?,?,?)',
                [$row['id'],$claim,$reference]
            );
            $connection->beginTransaction();
            // Lock in the same order as booking/hold creation (organization,
            // then payment intent and slot) to reduce lock inversion deadlocks.
            $organization=$this->db->query('SELECT o.is_active,COALESCE(p.is_active,1) AS parent_active FROM organizations o LEFT JOIN organizations p ON p.id=o.parent_id WHERE o.id=? FOR UPDATE',[$row['organization_id']])->fetch();
            $locked=$this->db->query('SELECT * FROM booking_payment_intents WHERE id=? FOR UPDATE',[$row['id']])->fetch();
            if(!$locked||$locked['status']!=='verifying'||!hash_equals($claim,(string)($locked['verification_claim']??'')))throw new \DomainException('Verification claim superseded; provider evidence preserved');
            // A top-up has no capacity reservation. An externally verified
            // charge is attached to the existing booking or held for manual
            // review; it must never insert another booking or release a slot.
            if ($locked['purpose']==='topup') {
                $booking=$this->db->query(
                    'SELECT b.id,b.status,b.customer_id,b.slot_id,b.fee_irr,s.organization_id,
                            s.slot_date,s.start_time
                     FROM bookings b JOIN slots s ON s.id=b.slot_id
                     WHERE b.id=? AND s.organization_id=? FOR UPDATE',
                    [$locked['booking_id'],$locked['organization_id']]
                )->fetch();
                $valid=$booking && $booking['status']==='confirmed'
                    && (int)$booking['customer_id']===(int)$locked['customer_id']
                    && (int)$booking['slot_id']===(int)$locked['slot_id'];
                if($valid){
                    $start=new \DateTimeImmutable(
                        $booking['slot_date'].' '.$booking['start_time'],
                        new \DateTimeZone('Asia/Tehran')
                    );
                    $valid=$start->getTimestamp()>time();
                }
                if($valid){
                    $balance=(new ReceptionService($this->db))->balance(
                        (int)$booking['id'],(int)$booking['fee_irr']
                    );
                    $valid=(int)$locked['payable_irr']>0
                        && (int)$locked['payable_irr']<=(int)$balance['balance_irr'];
                }
                if(!$valid){
                    $this->db->query(
                        "UPDATE booking_payment_intents SET status='review',
                         paid_at=UTC_TIMESTAMP(),provider_reference=? WHERE id=?",
                        [$reference,$locked['id']]
                    );
                    $connection->commit();
                    throw new \DomainException('Verified top-up needs operator reconciliation');
                }
                $this->db->query(
                    "UPDATE booking_payment_intents
                     SET status='paid',capacity_reserved=0,paid_at=UTC_TIMESTAMP(),provider_reference=?
                     WHERE id=?",[$reference,$locked['id']]
                );
                $connection->commit();
                return (int)$booking['id'];
            }

            $slot=$this->db->query('SELECT * FROM slots WHERE id=? AND organization_id=? FOR UPDATE',[$locked['slot_id'],$locked['organization_id']])->fetch();
            if(!$slot||$slot['booked_count']<1||(int)$locked['capacity_reserved']!==1
                ||$this->bookings->exists((int)$slot['id'],(int)$locked['customer_id'])){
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
            $this->bookings->recordResourceAssignment(
                $booking, (int)$locked['organization_id'], null, $resourceId,
                (int)$locked['customer_id'], 'automatic'
            );
            $this->db->query("UPDATE booking_payment_intents SET status='paid',booking_id=?,capacity_reserved=0,provider_reference=?,paid_at=UTC_TIMESTAMP() WHERE id=?",[$booking,$reference,$locked['id']]);
            $this->bookings->enqueueNotification($booking,'created',$slot['slot_date'],$slot['start_time']);
            $this->bookings->scheduleReminder($booking);
            $connection->commit();
            return $booking;
        }catch(Throwable $e){
            if($connection->inTransaction())$connection->rollBack();
            // A stale callback must not demote or overwrite another worker's
            // newer lease after a recovery or competing callback.
            $this->db->query(
                "UPDATE booking_payment_intents SET status='review'
                 WHERE id=? AND status='verifying' AND verification_claim=?",
                [$row['id'],$claim]
            );
            throw $e;
        }
    }
}
