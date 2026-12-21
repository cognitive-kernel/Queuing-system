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

$entry=file_get_contents(dirname(__DIR__).'/src/Application/Controller/ManageController.php');
if(!str_contains($source,'private readonly Database $database')
 || !str_contains($entry,'private readonly \\Closure $databaseFactory')
 || !str_contains($entry,'ManagePostController($database)')
 || str_contains($source,'fromCurrentConnection()')
 || str_contains($source,'\\db()')
 || str_contains($source,'new \\Queue\\Infrastructure\\Database')){
 throw new RuntimeException('M01 POST controller must use the route-injected database');
}
foreach(['ReferralPoliciesRepository($this->database)','ProviderAbsenceContactService($this->database)',
 'ProviderSpecialtyManagementService($this->database)','BookableResourceManagementService($this->database)',
 'ProviderServiceAssignmentService($this->database)','ServiceTypeManagementService($this->database)',
 'OrganizationBreakManagementService($this->database)','ProviderManagementService($this->database)',
 'QueueDisplayManagementService($this->database)','OrganizationManagementService($this->database)'] as $dependency){
 if(!str_contains($source,$dependency)) throw new RuntimeException('M01 POST dependency must reuse shared database: '.$dependency);
}

echo "M01 manager POST dispatch, injected database and owned mutation contracts passed\n";
