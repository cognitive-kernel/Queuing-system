<?php
declare(strict_types=1);
namespace Queue\Service;

use Queue\Domain\BookingRequest;
use Queue\Domain\BookingPrice;
use Queue\Infrastructure\Database;
use Queue\Repository\BookingRepository;
use Queue\Repository\PaymentIntentRepository;
use Closure;
use Throwable;

final class PaymentHoldService
{
    public function __construct(private readonly Database $database,private readonly BookingRepository $bookings,private readonly PaymentIntentRepository $payments,private readonly Closure $availability,private readonly Closure $policy,private readonly Closure $gateway) {}

    public function hold(BookingRequest $request): string
    {
        $db=$this->database->connection();
        $db->beginTransaction();
        try {
            if(!$this->bookings->lockOrganization($request->organizationId)) \abort(404,'مجموعه غیرفعال است.');
            $selected=null;
            foreach(($this->availability)($request->organizationId,$request->date) as $slot){
                if($slot['start']===$request->time){$selected=$slot;break;}
            }
            if(!$selected||$selected['remaining']<1)\abort(409,'ظرفیت تکمیل است.');
            $policy=($this->policy)($request->organizationId);
            $choice=$this->bookings->selectedService($request->serviceId,$request->providerId,$request->organizationId);
            if ($choice && (int)$choice['duration_minutes'] !== (int)((strtotime('1970-01-01 '.$selected['end'].' UTC')-strtotime('1970-01-01 '.$request->time.' UTC'))/60)) \abort(409,'مدت خدمت با بازه نوبت سازگار نیست.');
            $resources=new \Queue\Repository\ResourceAvailabilityRepository($this->database);
            if ($choice) {
                $resources->qualified($request->organizationId,(int)$choice['service_id'],$request->resourceId);
                if ($request->resourceId!==null && !$resources->available($request->resourceId,0,$request->date,$request->time,$selected['end'])) {
                    \abort(409,'منبع انتخاب‌شده در این زمان ظرفیت ندارد.');
                }
            } elseif ($request->resourceId!==null) {
                \abort(422,'منبع بدون انتخاب خدمت معتبر نیست.');
            }
            $price=BookingPrice::calculate((int)($choice['fee_irr']??$selected['price_irr']),$policy['mode'],$policy['percent']);
            if($price['payable_irr']===0)\abort(409,'این نوبت نیاز به پرداخت ندارد.');
            $gateway=($this->gateway)($request->organizationId,'payment');
            if($gateway['provider']!=='zarinpal')\abort(503,'درگاه پرداخت آماده نیست.');
            if ($choice && !(new \Queue\Repository\ProviderAvailabilityRepository($this->database))->available((int)$choice['provider_id'],0,$request->date,$request->time,$selected['end'])) \abort(409,'ارائه‌دهنده ظرفیت ندارد.');
            $slot=$this->bookings->slot($request,$selected);
            if($this->bookings->exists($slot,$request->customerId)||$this->database->query("SELECT 1 FROM booking_payment_intents WHERE slot_id=? AND customer_id=? AND purpose='booking' AND status IN ('held','requesting','awaiting','verifying','review')",[$slot,$request->customerId])->fetchColumn())\abort(409,'نوبت یا پرداخت فعال وجود دارد.');
            if(!$this->bookings->reserveCapacity($slot))\abort(409,'ظرفیت تکمیل است.');
            $token=$this->payments->create($request->organizationId,$request->customerId,$slot,$price,$gateway,$request->serviceId,$request->providerId,$request->resourceId);
            $db->commit();
            return $token;
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
