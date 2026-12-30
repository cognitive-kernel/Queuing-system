<?php
declare(strict_types=1);

namespace Queue\Service;

use DateTimeImmutable;
use DateTimeZone;
use Queue\Domain\BookingPrice;
use Queue\Domain\BookingRequest;
use Queue\Infrastructure\Database;
use Queue\Repository\BookingRepository;
use Queue\Repository\ProviderAvailabilityRepository;
use Queue\Repository\QueueTicketRepository;
use Queue\Repository\ResourceAvailabilityRepository;
use Throwable;

/**
 * An in-person visit is still a capacity-owning, tenant-scoped booking.
 * It never records an unverified payment and does not bypass the schedule,
 * service, provider or physical-resource constraints.
 */
final class WalkInBookingService
{
    public function __construct(private readonly Database $db) {}

    /** @return array{booking_id:int,reference:string,arrived:bool,fee_irr:int,public_number:?string} */
    public function create(int $org,array $input): array
    {
        $actor=\requireReception($org);
        $rawPhone=$input['walkin_phone']??null;
        $mobile=is_string($rawPhone)?\phone($rawPhone):null;
        $first=$input['walkin_first']??'';
        $last=$input['walkin_last']??'';
        $first=is_string($first)?trim($first):'';
        $last=is_string($last)?trim($last):'';
        $date=$input['walkin_date']??'';
        $date=is_string($date)?$date:'';
        $token=$input['request_token']??null;
        $now=new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran'));
        $arrive=($input['attend_now']??null)==='1';
        if(!$mobile || !\validDate($date) || $date<$now->format('Y-m-d')
           || !is_string($token) || !preg_match('/^[a-f0-9]{64}$/D',$token)
           || mb_strlen($first)>90 || mb_strlen($last)>90
           || ($arrive && $date!==$now->format('Y-m-d'))) {
            \abort(422,'اطلاعات مشتری، تاریخ یا شناسه درخواست معتبر نیست.');
        }

        $service=null;$provider=null;$resource=null;$time=$input['time']??'';
        $selection=$input['selection']??null;
        if($selection!==null){
            if(!is_string($selection)
               || !preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]\\|([1-9][0-9]*)\\|([1-9][0-9]*)\\|(0|[1-9][0-9]*)$/D',$selection,$m)){
                \abort(422,'خدمت، ارائه‌دهنده یا زمان نامعتبر است.');
            }
            $time=substr($selection,0,5);$service=(int)$m[2];$provider=(int)$m[3];
            $resource=$m[4]==='0'?null:(int)$m[4];
        }
        if(!is_string($time) || !\validTime($time))\abort(422,'زمان رزرو نامعتبر است.');

        $pdo=$this->db->connection();
        $pdo->beginTransaction();
        try{
            $repo=new BookingRepository($this->db);
            if(!$repo->lockOrganization($org))\abort(403,'واحد فعال یا معتبر نیست.');
            $existing=$this->db->query(
                'SELECT w.organization_id,w.created_by,u.phone,s.slot_date,s.start_time,
                        b.id booking_id,b.reference_code,b.fee_irr,b.service_id,b.provider_id,b.resource_id,
                        q.public_number,w.arrived_on_create
                 FROM reception_walkin_bookings w
                 JOIN bookings b ON b.id=w.booking_id
                 JOIN users u ON u.id=b.customer_id
                 JOIN slots s ON s.id=b.slot_id
                 LEFT JOIN queue_tickets q ON q.booking_id=b.id
                 WHERE w.request_token=? FOR UPDATE',[$token]
            )->fetch();
            if($existing){
                if((int)$existing['organization_id']!==$org
                   || (int)$existing['created_by']!==(int)$actor['id']
                   || $existing['phone']!==$mobile
                   || $existing['slot_date']!==$date
                   || substr($existing['start_time'],0,5)!==$time
                   || ($existing['service_id']===null?null:(int)$existing['service_id'])!==$service
                   || ($existing['provider_id']===null?null:(int)$existing['provider_id'])!==$provider
                   || ($existing['resource_id']===null?null:(int)$existing['resource_id'])!==$resource
                   || (bool)$existing['arrived_on_create']!==$arrive) {
                    \abort(409,'شناسه درخواست قبلاً برای اطلاعات دیگری استفاده شده است.');
                }
                $pdo->commit();
                return [
                    'booking_id'=>(int)$existing['booking_id'],
                    'reference'=>$existing['reference_code'],
                    'arrived'=>(bool)$existing['arrived_on_create'],
                    'fee_irr'=>(int)$existing['fee_irr'],
                    'public_number'=>$existing['public_number'],
                ];
            }

            // Customer identity is resolved by unique normalized mobile.
            // Never overwrite or disclose the existing account's profile.
            $customer=$this->db->query(
                'SELECT id,is_active FROM users WHERE phone=? FOR UPDATE',[$mobile]
            )->fetch();
            if($customer){
                if(!(int)$customer['is_active'])\abort(409,'پرونده این شماره غیرفعال است.');
                $customerId=(int)$customer['id'];
            }else{
                if(mb_strlen($first)<2 || mb_strlen($last)<2)
                    \abort(422,'برای مشتری جدید نام و نام خانوادگی الزامی است.');
                // No predictable/default password or implicit login. The customer
                // can establish credentials through the normal verified recovery.
                $randomPassword=bin2hex(random_bytes(32));
                try{
                    $this->db->query(
                        'INSERT INTO users(username,phone,first_name,last_name,password_hash)
                         VALUES(?,?,?,?,?)',
                        [$mobile,$mobile,$first,$last,password_hash($randomPassword,PASSWORD_DEFAULT)]
                    );
                }catch(\PDOException $e){
                    if($e->getCode()==='23000')\abort(409,'شماره موبایل هم‌زمان ثبت شد؛ دوباره جست‌وجو کنید.');
                    throw $e;
                }
                $customerId=(int)$pdo->lastInsertId();
            }

            $selected=null;
            foreach(\availableSlots($org,$date) as $slot){
                if($slot['start']===$time){$selected=$slot;break;}
            }
            if(!$selected || (int)$selected['remaining']<1)
                \abort(409,'برای این ساعت ظرفیت آزاد وجود ندارد.');
            $request=new BookingRequest($org,$customerId,$date,$time,$service,$provider,$resource);
            $choice=$repo->selectedService($service,$provider,$org);
            if($choice && (int)$choice['duration_minutes']!==
                (int)((strtotime('1970-01-01 '.$selected['end'].' UTC')
                       -strtotime('1970-01-01 '.$time.' UTC'))/60)){
                \abort(409,'مدت خدمت با زمان انتخابی سازگار نیست.');
            }
            $resources=new ResourceAvailabilityRepository($this->db);
            if($choice){
                $resources->qualified($org,(int)$choice['service_id'],$resource);
                if($resource!==null && !$resources->available($resource,0,$date,$time,$selected['end']))
                    \abort(409,'منبع خدمت در این ساعت ظرفیت ندارد.');
                if(!(new ProviderAvailabilityRepository($this->db))->available(
                    (int)$choice['provider_id'],0,$date,$time,$selected['end']
                ))\abort(409,'ارائه‌دهنده در این ساعت ظرفیت ندارد.');
            }elseif($resource!==null){
                \abort(422,'منبع بدون انتخاب خدمت معتبر نیست.');
            }
            $policy=(new \Queue\Repository\BookingPricePolicyRepository($this->db))->forOrganization($org);
            $fee=(int)($choice['fee_irr']??$selected['price_irr']);
            // Booking fee is the full service liability. No PSP charge, fake
            // payment proof or accepted cash is recorded by the receptionist.
            $price=BookingPrice::calculate($fee,$fee===0?'free':$policy['mode'],$policy['percent']);
            $slotId=$repo->slot($request,$selected);
            if($repo->exists($slotId,$customerId)||$repo->hasActivePayment($slotId,$customerId))
                \abort(409,'برای این مشتری در همین ساعت نوبت فعال وجود دارد.');
            if(!$repo->reserveCapacity($slotId))\abort(409,'ظرفیت این ساعت تکمیل شده است.');
            $reference=strtoupper(bin2hex(random_bytes(8)));
            $bookingId=$repo->insert($slotId,$customerId,(int)$price['total_irr'],$reference,$service,$provider,$resource);
            if($choice)$repo->recordProviderAssignment($bookingId,$choice,(int)$actor['id'],$org);
            $repo->recordResourceAssignment(
                $bookingId, $org, null, $resource, (int)$actor['id'], 'manual'
            );
            $this->db->query(
                'INSERT INTO reception_walkin_bookings
                 (booking_id,organization_id,created_by,request_token,arrived_on_create)
                 VALUES(?,?,?,?,?)',
                [$bookingId,$org,(int)$actor['id'],$token,$arrive?1:0]
            );
            $publicNumber=null;
            if($arrive){
                $this->db->query(
                    "INSERT INTO booking_receptions
                     (booking_id,attendance,service_fee_irr,arrived_at,updated_by)
                     VALUES(?,'arrived',?,UTC_TIMESTAMP(),?)",
                    [$bookingId,(int)$price['total_irr'],(int)$actor['id']]
                );
                (new QueueTicketRepository($this->db))->admit($org,$bookingId,(int)$actor['id']);
                $publicNumber=(string)$this->db->query(
                    'SELECT public_number FROM queue_tickets WHERE booking_id=?',[$bookingId]
                )->fetchColumn();
            }
            $repo->enqueueNotification($bookingId,'created',$date,$time);
            if(!$arrive)$repo->scheduleReminder($bookingId);
            \audit('reception.walkin_created',$org,[
                'booking'=>$bookingId,'arrived'=>$arrive,'fee_irr'=>$fee,
            ]);
            $pdo->commit();
            return ['booking_id'=>$bookingId,'reference'=>$reference,'arrived'=>$arrive,
                    'fee_irr'=>(int)$price['total_irr'],'public_number'=>$publicNumber];
        }catch(Throwable $e){
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }
}
