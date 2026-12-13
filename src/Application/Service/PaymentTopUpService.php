<?php
declare(strict_types=1);
namespace Queue\Service;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Queue\Infrastructure\Database;
use Queue\Repository\PaymentIntentRepository;
use Throwable;

/**
 * Creates an additional bank charge for an existing appointment.
 * It never allocates a slot and rejects unresolved concurrent payments.
 */
final class PaymentTopUpService
{
    public function __construct(
        private readonly Database $db,
        private readonly PaymentIntentRepository $payments,
        private readonly Closure $gateway
    ) {}

    public function create(int $bookingId,int $customerId): string
    {
        if($bookingId<1||$customerId<1) \abort(422,'شناسه نوبت نامعتبر است.');
        $row=$this->db->query(
            'SELECT s.organization_id FROM bookings b JOIN slots s ON s.id=b.slot_id
             WHERE b.id=? AND b.customer_id=?',
            [$bookingId,$customerId]
        )->fetch();
        if(!$row) \abort(404,'نوبت متعلق به این حساب نیست.');
        $org=(int)$row['organization_id'];
        $pdo=$this->db->connection();
        $pdo->beginTransaction();
        try {
            // Lock in parent, organization, booking order used by mutations.
            $parent=$this->db->query('SELECT parent_id FROM organizations WHERE id=?',[$org])->fetchColumn();
            if($parent===false)\abort(404,'واحد وجود ندارد.');
            if($parent!==null && !$this->db->query(
                'SELECT id FROM organizations WHERE id=? AND is_active=1 FOR UPDATE',[$parent]
            )->fetchColumn())\abort(409,'مجموعه فعال نیست.');
            if(!$this->db->query(
                'SELECT id FROM organizations WHERE id=? AND is_active=1 FOR UPDATE',[$org]
            )->fetchColumn())\abort(409,'واحد فعال نیست.');
            $booking=$this->db->query(
                'SELECT b.id,b.status,b.customer_id,b.slot_id,b.fee_irr,s.slot_date,s.start_time
                 FROM bookings b JOIN slots s ON s.id=b.slot_id
                 WHERE b.id=? AND b.customer_id=? AND s.organization_id=? FOR UPDATE',
                [$bookingId,$customerId,$org]
            )->fetch();
            if(!$booking||$booking['status']!=='confirmed')\abort(409,'نوبت قابل پرداخت نیست.');
            $start=new DateTimeImmutable($booking['slot_date'].' '.$booking['start_time'],new DateTimeZone('Asia/Tehran'));
            if($start<=new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))
                \abort(409,'زمان نوبت گذشته است.');
            if($this->db->query(
                "SELECT id FROM booking_payment_intents
                 WHERE booking_id=? AND status IN ('held','requesting','awaiting','verifying','review')
                 LIMIT 1",[$bookingId]
            )->fetchColumn()!==false)\abort(409,'یک پرداخت باز یا نیازمند بررسی وجود دارد.');
            if($this->db->query(
                "SELECT id FROM booking_payment_intents
                 WHERE slot_id=? AND customer_id=? AND booking_id IS NULL
                   AND status='review' LIMIT 1",
                [$booking['slot_id'],$customerId]
            )->fetchColumn()!==false)\abort(409,'پرداخت قبلی نیازمند بررسی است.');
            $balance=(new ReceptionService($this->db))->balance($bookingId,(int)$booking['fee_irr']);
            $due=(int)$balance['balance_irr'];
            if($due<1)\abort(409,'مانده‌ای برای پرداخت وجود ندارد.');
            $gateway=($this->gateway)($org,'payment');
            $token=$this->payments->createTopUp(
                $org,$customerId,$bookingId,(int)$booking['slot_id'],
                (int)$booking['fee_irr'],$due,$gateway
            );
            $pdo->commit();
            return $token;
        }catch(Throwable $e){
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }
}
