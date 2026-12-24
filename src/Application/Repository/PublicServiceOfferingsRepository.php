<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

final class PublicServiceOfferingsRepository
{
    public function __construct(private readonly Database $database) {}

    /**
     * Public, tenant-scoped service/provider choices for a given schedule date.
     * The booking and payment services repeat all checks inside their transaction:
     * this listing is only a preview, not a capacity reservation.
     */
    public function publicBookingOfferings(int $org, string $date, array $slots, array $policy): array
    {
        $db=$this->database;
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
             ORDER BY s.name,COALESCE(ps.fee_override_irr,s.fee_irr),p.full_name,p.id",[$org,$org]
        )->fetchAll();

        $capacity=new \Queue\Repository\ProviderAvailabilityRepository($db);
        $resourceCapacity=new \Queue\Repository\ResourceAvailabilityRepository($db);
        $resourceRows=$db->query(
            'SELECT rs.service_id,r.id AS resource_id,r.name AS resource_name
             FROM resource_services rs JOIN bookable_resources r
               ON r.id=rs.resource_id AND r.organization_id=rs.organization_id
             WHERE rs.organization_id=? AND r.active=1 ORDER BY r.name,r.id',[$org]
        )->fetchAll();
        $resourcesByService=[];
        foreach($resourceRows as $resourceRow){
            $resourcesByService[(int)$resourceRow['service_id']][]=$resourceRow;
        }
        $options=[];
        $selected=[];
        $requirements=[];
        foreach($slots as $slot){
            if ((int)$slot['remaining']<1) continue;
            $duration=(int)((strtotime('1970-01-01 '.$slot['end'].' UTC')-
                strtotime('1970-01-01 '.$slot['start'].' UTC'))/60);
            foreach($offerings as $offering){
                if ((int)$offering['duration_minutes']!==$duration) continue;
                $selectionKey=$slot['start'].'|'.(int)$offering['service_id'];
                if (isset($selected[$selectionKey])) continue;
                $provider=(int)$offering['provider_id'];
                if (!$capacity->available($provider,0,$date,$slot['start'],$slot['end'])) continue;
                $fee=(int)$offering['fee_irr'];
                try{
                    $price=\Queue\Domain\BookingPrice::calculate(
                        $fee,$fee===0?'free':$policy['mode'],(int)$policy['percent']
                    );
                }catch(\DomainException | \InvalidArgumentException $exception){continue;}
                $payable=(int)$price['payable_irr'];
                $serviceResources=$resourcesByService[(int)$offering['service_id']]??[];
                // An inactive-only resource service must not fall through to a
                // resource-free reservation.
                $requiresResource=$requirements[(int)$offering['service_id']] ??= $resourceCapacity->requiresResource($org,(int)$offering['service_id']);
                if ($requiresResource && !$serviceResources) continue;
                $choices=$requiresResource?$serviceResources:[['resource_id'=>null,'resource_name'=>'']];
                foreach($choices as $resourceChoice){
                    $resourceId=$resourceChoice['resource_id']===null?null:(int)$resourceChoice['resource_id'];
                    if($resourceId!==null && !$resourceCapacity->available($resourceId,0,$date,$slot['start'],$slot['end']))continue;
                $options[]=[
                    'time'=>$slot['start'],
                    'service_id'=>(int)$offering['service_id'],
                    'provider_id'=>$provider,
                    'resource_id'=>$resourceId,
                    'resource_name'=>$resourceChoice['resource_name'],
                    'service_name'=>$offering['service_name'],
                    'provider_name'=>$offering['full_name'],
                    'specialties'=>$offering['specialties']?:($offering['job_title']?:''),
                    'room'=>$offering['location_label'],
                    'duration'=>$duration,
                    'price'=>$price,
                    'checkout_available'=>$payable===0 || config('PAYMENT_ENABLED','0')==='1'
                ];
                $selected[$selectionKey]=true;
                break;
                }
            }
        }
        return $options;
    }
}
