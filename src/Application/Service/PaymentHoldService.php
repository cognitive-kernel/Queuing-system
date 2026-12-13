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
        $parent = $this->bookings->parentForLock($request->organizationId);
        $db->beginTransaction();
        try {
            if(!$this->bookings->lockOrganization($request->organizationId, $parent)) \abort(404,'مجموعه غیرفعال است.');
            $selected=null;
            foreach(($this->availability)($request->organizationId,$request->date) as $slot){
                if($slot['start']===$request->time){$selected=$slot;break;}
            }
            if(!$selected||$selected['remaining']<1)\abort(409,'ظرفیت تکمیل است.');
            $policy=($this->policy)($request->organizationId);
            $price=BookingPrice::calculate((int)$selected['price_irr'],$policy['mode'],$policy['percent']);
            if($price['payable_irr']===0)\abort(409,'این نوبت نیاز به پرداخت ندارد.');
            $gateway=($this->gateway)($request->organizationId,'payment');
            if($gateway['provider']!=='zarinpal')\abort(503,'درگاه پرداخت آماده نیست.');
            $slot=$this->bookings->slot($request,$selected);
            if($this->bookings->exists($slot,$request->customerId)||$this->database->query("SELECT 1 FROM booking_payment_intents WHERE slot_id=? AND customer_id=? AND status IN ('held','requesting','awaiting','verifying','review')",[$slot,$request->customerId])->fetchColumn())\abort(409,'نوبت یا پرداخت فعال وجود دارد.');
            if(!$this->bookings->reserveCapacity($slot))\abort(409,'ظرفیت تکمیل است.');
            $token=$this->payments->create($request->organizationId,$request->customerId,$slot,$price,$gateway);
            $db->commit();
            return $token;
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
