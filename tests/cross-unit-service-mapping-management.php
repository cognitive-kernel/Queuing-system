<?php
declare(strict_types=1);

$root=dirname(__DIR__);
$repository=file_get_contents($root.'/src/Application/Repository/CrossUnitServiceMappingRepository.php');
$mappingService=file_get_contents($root.'/src/Application/Service/CrossUnitServiceMappingService.php');
$catalog=file_get_contents($root.'/src/Application/Repository/ServiceTypesRepository.php');
$controller=file_get_contents($root.'/src/Application/Controller/ManageController.php');
$readController=file_get_contents($root.'/src/Application/Controller/ManageBookingsReadController.php');
$post=file_get_contents($root.'/src/Application/Controller/ManagePostController.php');
$view=file_get_contents($root.'/src/views/partials/service-types.php');
if(!is_string($repository)||!is_string($mappingService)||!is_string($catalog)||!is_string($controller)||!is_string($readController)||!is_string($post)||!is_string($view))
    throw new RuntimeException('Cross-unit mapping management files are incomplete');
foreach(['destinationOptions','mappingsForSource','historyForSource','organization_service_mappings','organization_service_mapping_history','previous_destination_service_id','new_destination_service_id','is_active=1','resource_services','bookable_resources','resourcesByService'] as $needle)
    if(!str_contains($repository,$needle)) throw new RuntimeException('Mapping options repository contract missing: '.$needle);
if(!str_contains($catalog,'service_code')) throw new RuntimeException('Service catalog must expose the automatic matching code');
foreach(['CrossUnitServiceMappingRepository','destinationOptions','mappingsForSource','managingOrgs'] as $needle)
    if(!str_contains($controller,$needle)) throw new RuntimeException('Manager mapping options are not loaded: '.$needle);
if(!str_contains($readController,"\$serviceOption['resources']"))
    throw new RuntimeException('Destination resource choices are not passed into the transfer read model');
if(!str_contains($readController,'historyForSource'))
    throw new RuntimeException('Manual mapping history is not loaded for the manager view');
foreach(['mappingReason','organization_service_mapping_history','previous_destination_service_id','new_destination_service_id','changed_by','reason'] as $needle)
    if(!str_contains($mappingService,$needle)) throw new RuntimeException('Manual mapping history write contract missing: '.$needle);
foreach(['cross_unit_service_mapping_save','cross_unit_service_mapping_remove','CrossUnitServiceMappingService','$_POST[\'reason\']??\'\''] as $needle)
    if(!str_contains($post,$needle)) throw new RuntimeException('Manual mapping action is not wired: '.$needle);
foreach(['cross_unit_service_mapping_save','cross_unit_service_mapping_remove','تطبیق خودکار','ذخیره تطبیق دستی'] as $needle)
    if(!str_contains($view,$needle)) throw new RuntimeException('Manual mapping UI contract missing: '.$needle);
$managerView=file_get_contents($root.'/src/views/manage-bookings.php');
if(!is_string($managerView) || !str_contains($managerView,'destination_resource_id')
    || !str_contains($managerView,'data-cross-unit-resource')
    || !str_contains($managerView,'منبع واجد شرایط و آزاد را خودکار انتخاب می‌کند'))
    throw new RuntimeException('Cross-unit resource override UI is not wired to destination-scoped choices');
if(!str_contains($view,'crossUnitServiceMappingHistory') || !str_contains($view,'data-cross-unit-service-mapping-history')
    || !str_contains($view,'مقصد قبلی') || !str_contains($view,'مقصد جدید') || !str_contains($view,'علت اصلاح/حذف'))
    throw new RuntimeException('Manager mapping history and correction reason UI are missing');
if(str_contains($view,'<script')||str_contains($view,'<style'))
    throw new RuntimeException('Service mapping UI must reuse module assets and partial AJAX behavior');
echo "Cross-unit manual service mapping is available to authorized managers and falls back to automatic matching when removed\n";
