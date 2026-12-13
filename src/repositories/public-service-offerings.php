<?php
declare(strict_types=1);

/**
 * Public, tenant-scoped service/provider choices for a given schedule date.
 * The booking and payment services repeat all checks inside their transaction:
 * this listing is only a preview, not a capacity reservation.
 */
function publicBookingOfferings(int $org, string $date, array $slots, array $policy): array
{
    $db=new \Queue\Infrastructure\Database(db());
    $offerings=$db->query(
        "SELECT s.id AS service_id,s.name AS service_name,s.duration_minutes,
                p.id AS provider_id,p.full_name,p.job_title,p.location_label,
                (SELECT GROUP_CONCAT(sp.name ORDER BY sp.name SEPARATOR '، ')
                 FROM provider_specialty_assignments psa
                 JOIN provider_specialties sp ON sp.id=psa.specialty_id
                    AND sp.organization_id=psa.organization_id AND sp.active=1
                 WHERE psa.organization_id=p.organization_id AND psa.provider_id=p.id) AS specialties,
                COALESCE(ps.fee_override_irr,s.fee_irr) AS fee_irr
         FROM service_types s
         JOIN provider_services ps ON ps.service_id=s.id AND ps.active=1
         JOIN service_providers p ON p.id=ps.provider_id AND p.active=1
         WHERE s.organization_id=? AND p.organization_id=? AND s.active=1
         ORDER BY s.name,p.full_name,s.id,p.id",[$org,$org]
    )->fetchAll();

    $capacity=new \Queue\Repository\ProviderAvailabilityRepository($db);
    $options=[];
    foreach($slots as $slot){
        if ((int)$slot['remaining']<1) continue;
        $duration=(int)((strtotime('1970-01-01 '.$slot['end'].' UTC')-
            strtotime('1970-01-01 '.$slot['start'].' UTC'))/60);
        foreach($offerings as $offering){
            if ((int)$offering['duration_minutes']!==$duration) continue;
            $provider=(int)$offering['provider_id'];
            if (!$capacity->available($provider,0,$date,$slot['start'],$slot['end'])) continue;
            $fee=(int)$offering['fee_irr'];
            try{
                $price=\Queue\Domain\BookingPrice::calculate(
                    $fee,$fee===0?'free':$policy['mode'],(int)$policy['percent']
                );
            }catch(\DomainException | \InvalidArgumentException $exception){continue;}
            $payable=(int)$price['payable_irr'];
            $options[]=[
                'time'=>$slot['start'],
                'service_id'=>(int)$offering['service_id'],
                'provider_id'=>$provider,
                'service_name'=>$offering['service_name'],
                'provider_name'=>$offering['full_name'],
                'specialties'=>$offering['specialties']?:($offering['job_title']?:''),
                'room'=>$offering['location_label'],
                'duration'=>$duration,
                'price'=>$price,
                'checkout_available'=>$payable===0 || config('PAYMENT_ENABLED','0')==='1'
            ];
        }
    }
    return $options;
}
