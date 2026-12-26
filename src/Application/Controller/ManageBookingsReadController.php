<?php
declare(strict_types=1);

namespace Queue\Controller;

use Queue\Infrastructure\Database;

/** Own the manager-bookings read model and view rendering separately from mutations. */
final class ManageBookingsReadController
{
    public function __construct(private readonly Database $database)
    {
    }

    public function render(int $org): void
    {
         $tehranToday=(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d');
         $date=(string)($_GET['date']??$tehranToday);if(!\validDate($date))\abort(422,'تاریخ نامعتبر');
         $slots=\availableSlots($org,$date,$this->database);
         $calendarDays=[];
         $base=new \DateTimeImmutable($date,new \DateTimeZone('Asia/Tehran'));
         for($i=0;$i<7;$i++){
          $day=$base->modify('+'.$i.' days')->format('Y-m-d');
          $calendarDays[$day]=\availableSlots($org,$day,$this->database);
         }
         $rows=(new \Queue\Repository\ManagedBookingsRepository($this->database))->forOrganization($org);
         $resourceAvailability=new \Queue\Repository\ResourceAvailabilityRepository($this->database);
         foreach($rows as &$bookingRow){
          $bookingRow['resource_required']=!empty($bookingRow['service_id'])
           && $resourceAvailability->requiresResource($org,(int)$bookingRow['service_id']);
          $bookingRow['resource_options']=$bookingRow['resource_required']
           ? $resourceAvailability->choices($org,(int)$bookingRow['service_id'],(int)$bookingRow['id'],$bookingRow['slot_date'],$bookingRow['start_time'],$bookingRow['end_time'])
           : [];
         }unset($bookingRow);
         $providers=(new \Queue\Repository\ProvidersRepository($this->database))->managedProviders($org);

         $current=\currentUser($this->database);
         $transferDestinationOptions=$current
             ? (new \Queue\Repository\CrossUnitServiceMappingRepository($this->database))
                 ->destinationOptions(\managingOrgs((int)$current['id'],$this->database),$org)
             : [];
         $transferDestinationOptions=array_values(array_filter($transferDestinationOptions,static fn(array $option):bool=>!empty($option['services'])));
         $transferMatcher=new \Queue\Service\CrossUnitServiceMatcher($this->database);
         $transferChoicesByService=[];
         foreach($rows as &$bookingRow){
          $sourceService=(int)($bookingRow['service_id']??0);
          if($sourceService<1){
           $bookingRow['transfer_destinations']=[];
           continue;
          }
          if(!array_key_exists($sourceService,$transferChoicesByService)){
           $choices=[];
           foreach($transferDestinationOptions as $destination){
            try{
             $match=$transferMatcher->resolve($org,$sourceService,(int)$destination['organization_id']);
            }catch(\RuntimeException $error){
             if($error->getCode()===404)continue;
             throw $error;
            }
            if($match['status']!=='matched'||!is_array($match['destination']))continue;
            $destinationServiceId=(int)$match['destination']['service_id'];
            foreach($destination['services'] as $serviceOption){
             if((int)$serviceOption['service_id']!==$destinationServiceId)continue;
             $choices[]=[
              'organization_id'=>(int)$destination['organization_id'],
              'organization_name'=>(string)$destination['organization_name'],
              'service_name'=>(string)$serviceOption['service_name'],
              'providers'=>$serviceOption['providers']??[],
              'resources'=>$serviceOption['resources']??[],
             ];
             break;
            }
           }
           $transferChoicesByService[$sourceService]=$choices;
          }
          $bookingRow['transfer_destinations']=$transferChoicesByService[$sourceService];
         }unset($bookingRow);

         $referralPolicy=(new \Queue\Repository\ReferralPoliciesRepository($this->database))->policy($org);
         $notifications=(new \Queue\Repository\BookingNotificationsRepository($this->database))->forOrganization($org);
         $receptionDate=(string)($_GET['reception_date']??(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Tehran')))->format('Y-m-d'));
         if(!\validDate($receptionDate))\abort(422,'تاریخ پذیرش نامعتبر');
         $receptionRows=(new \Queue\Repository\ReceptionBookingListRepository($this->database))->forDate($org,$receptionDate);
         $accountRepository=new \Queue\Repository\ReceptionAccountRepository($this->database);
         $allReceptionAccounts=$accountRepository->allForOrganization($org);
         $receptionAccounts=$accountRepository->activeAccounts($org);
         $approvalService=new \Queue\Service\DiscountApprovalService($this->database);
         $discountPolicy=$approvalService->policy($org);
         $discountLimit=$discountPolicy['max_percent'];
         $discountDirectLimit=$discountPolicy['direct_percent'];
         $pendingDiscountRequests=$approvalService->requests($org);

         $assignedOperators=(new \Queue\Service\ReceptionOperatorRoleService($this->database))->assigned($org);
         $receiptCorrections=new \Queue\Service\ManualReceiptCorrectionService($this->database);
         $manualReceipts=$receiptCorrections->history($org);
         $pendingManualReviews=(new \Queue\Service\ManualReceiptReviewService($this->database))->pending($org);
         $statementLines=(new \Queue\Service\BankStatementImportService($this->database))->lines($org);
         $statementDisputes=(new \Queue\Service\BankStatementDisputeService($this->database))->queue($org);
         $refundObligations=(new \Queue\Service\RefundObligationSettlementService($this->database))->queue($org);
         $receiptService=new \Queue\Service\IssuedReceiptService($this->database);
         $receptionService=new \Queue\Service\ReceptionService($this->database);
         foreach($receptionRows as &$entry){
          $entry['balance']=$receptionService->balance((int)$entry['id'],(int)($entry['service_fee_irr']??$entry['fee_irr']));
          $entry['issued_receipts']=$receiptService->listForManager($org,(int)$entry['id']);
         }unset($entry);
         require dirname(__DIR__, 2).'/views/manage-bookings.php';
    }
}
