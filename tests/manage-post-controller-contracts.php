<?php
declare(strict_types=1);

$source=file_get_contents(dirname(__DIR__).'/src/Application/Controller/ManagePostController.php');
if(!is_string($source)) throw new RuntimeException('M01 POST controller is missing');
foreach([
 'referral_policy_save','absence_case_contact','specialty_create','resource_create',
 'provider_service_save','service_create','break_create','provider_create',
 'display_create','display_edit','display_revoke','OrganizationManagementService'
] as $contract){
 if(!str_contains($source,$contract)) throw new RuntimeException('M01 POST contract missing: '.$contract);
}
foreach([
 'rateLimit(\'manage\',80,3600,(string)$manager[\'id\'])','checkCsrf()',
 'ProviderManagementService','ProviderSpecialtyManagementService',
 'BookableResourceManagementService','ServiceTypeManagementService',
 'OrganizationBreakManagementService','QueueDisplayManagementService'
] as $contract){
 if(!str_contains($source,$contract)) throw new RuntimeException('M01 mutation guard/delegation missing: '.$contract);
}
echo "M01 manager POST dispatch and owned mutation contracts passed\n";
