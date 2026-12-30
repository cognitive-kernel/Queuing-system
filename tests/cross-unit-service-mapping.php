<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';

function crossUnitAssert(bool $ok,string $label): void {
    if(!$ok)throw new RuntimeException('P0-04 service mapping: '.$label);
}

$suffix=bin2hex(random_bytes(6));
$pdo=db();
$pdo->exec('DROP TABLE IF EXISTS organization_service_mapping_history');
$mappingHistoryMigration=file_get_contents(dirname(__DIR__).'/database/migrations/071_cross_unit_service_mapping_history.sql');
if(!is_string($mappingHistoryMigration)||$mappingHistoryMigration==='')throw new RuntimeException('cross-unit mapping history migration file is missing');
$pdo->exec($mappingHistoryMigration);
$mappingHistoryReasonMigration=file_get_contents(dirname(__DIR__).'/database/migrations/072_cross_unit_mapping_history_reason_constraint.sql');
if(!is_string($mappingHistoryReasonMigration)||$mappingHistoryReasonMigration==='')throw new RuntimeException('cross-unit mapping history reason migration file is missing');
$pdo->exec($mappingHistoryReasonMigration);
crossUnitAssert((int)query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='organization_service_mapping_history'")->fetchColumn()===1,
    'versioned mapping history migration applies cleanly');
$organizations=[];
$services=[];
$user=0;
try {
    foreach(['source','destination'] as $side){
        query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Transfer '.$side,'xfer-'.$side.'-'.$suffix]);
        $organizations[$side]=(int)$pdo->lastInsertId();
    }
    query('INSERT INTO users(username,phone,first_name,last_name,password_hash) VALUES(?,?,?,?,?)',
        ['xfer-'.$suffix,'0912'.substr($suffix,0,7),'Transfer','Manager',password_hash($suffix,PASSWORD_DEFAULT)]);
    $user=(int)$pdo->lastInsertId();
    foreach($organizations as $org){
        query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",[$user,$org]);
    }
    $_SESSION=['user_id'=>$user,'last_activity'=>time(),
        'password_fingerprint'=>passwordFingerprint((string)query('SELECT password_hash FROM users WHERE id=?',[$user])->fetchColumn())];

    $source=$organizations['source'];
    $destination=$organizations['destination'];
    query('INSERT INTO service_types(organization_id,name,service_code,duration_minutes,fee_irr) VALUES(?,?,?,?,?)',
        [$source,'Consultation','SVC-01',30,500000]);
    $services['source_code']=(int)$pdo->lastInsertId();
    query('INSERT INTO service_types(organization_id,name,service_code,duration_minutes,fee_irr) VALUES(?,?,?,?,?)',
        [$destination,'Specialist visit',' svc-01 ',45,700000]);
    $services['destination_code']=(int)$pdo->lastInsertId();
    query('INSERT INTO service_types(organization_id,name,service_code,duration_minutes,fee_irr) VALUES(?,?,?,?,?)',
        [$destination,'Manual equivalent',null,30,650000]);
    $services['destination_manual']=(int)$pdo->lastInsertId();

    query('INSERT INTO service_types(organization_id,name,duration_minutes,fee_irr) VALUES(?,?,?,?)',
        [$source,'کاشت ناخن',30,200000]);
    $services['source_name']=(int)$pdo->lastInsertId();
    query('INSERT INTO service_types(organization_id,name,duration_minutes,fee_irr) VALUES(?,?,?,?)',
        [$destination,' کاشت   ناخن ',30,300000]);
    $services['destination_name']=(int)$pdo->lastInsertId();
    query('INSERT INTO service_types(organization_id,name,duration_minutes,fee_irr) VALUES(?,?,?,?)',
        [$destination,'کاشت ناخن',30,350000]);
    $services['destination_ambiguous']=(int)$pdo->lastInsertId();

    $db=new Queue\Infrastructure\Database($pdo);
    $matcher=new Queue\Service\CrossUnitServiceMatcher($db);
    $code=$matcher->resolve($source,$services['source_code'],$destination);
    crossUnitAssert($code['status']==='matched' && $code['method']==='code'
        && (int)$code['destination']['service_id']===$services['destination_code']
        && (int)$code['destination']['fee_irr']===700000,'exact code match has priority and returns destination tariff');

    // Legacy catalog rows may predate service-code normalization.
    query('INSERT INTO service_types(organization_id,name,service_code,duration_minutes,fee_irr) VALUES(?,?,?,?,?)',
        [$source,'Legacy source service','LEGACY-01',30,250000]);
    $services['source_legacy']=(int)$pdo->lastInsertId();
    query('INSERT INTO service_types(organization_id,name,service_code,duration_minutes,fee_irr) VALUES(?,?,?,?,?)',
        [$destination,'Legacy destination service',' legacy-01 ',30,275000]);
    $services['destination_legacy']=(int)$pdo->lastInsertId();
    $legacy=$matcher->resolve($source,$services['source_legacy'],$destination);
    crossUnitAssert($legacy['status']==='matched' && $legacy['method']==='code'
        && (int)$legacy['destination']['service_id']===$services['destination_legacy']
        && (int)$legacy['destination']['fee_irr']===275000,
        'legacy destination code is matched after case and surrounding-space normalization');

    $name=$matcher->resolve($source,$services['source_name'],$destination);
    crossUnitAssert($name['status']==='ambiguous','normalized duplicate names are not guessed');

    (new Queue\Service\CrossUnitServiceMappingService($db))->save(
        $source,$services['source_code'],$destination,$services['destination_manual']
    );
    $manual=$matcher->resolve($source,$services['source_code'],$destination);
    crossUnitAssert($manual['status']==='matched' && $manual['method']==='manual'
        && (int)$manual['destination']['service_id']===$services['destination_manual'],
        'manual mapping overrides automatic code match');
    $createdHistory=query(
        'SELECT change_type,previous_destination_service_id,new_destination_service_id,reason,changed_by,changed_at
         FROM organization_service_mapping_history WHERE source_organization_id=? AND source_service_id=? ORDER BY id LIMIT 1',
        [$source,$services['source_code']]
    )->fetch();
    crossUnitAssert($createdHistory && $createdHistory['change_type']==='created'
        && $createdHistory['previous_destination_service_id']===null
        && (int)$createdHistory['new_destination_service_id']===$services['destination_manual']
        && (int)$createdHistory['changed_by']===$user && !empty($createdHistory['changed_at']),
        'manual mapping creation stores actor, time and the new destination');

    $mappingId=(int)query(
        'SELECT id FROM organization_service_mappings
         WHERE source_organization_id=? AND source_service_id=? AND destination_organization_id=?',
        [$source,$services['source_code'],$destination]
    )->fetchColumn();
    try {
        query(
            'INSERT INTO organization_service_mapping_history
                (mapping_id,source_organization_id,source_service_id,destination_organization_id,
                 previous_destination_service_id,new_destination_service_id,change_type,reason,changed_by)
             VALUES(?,?,?,?,?,?,\'updated\',NULL,?)',
            [$mappingId,$source,$services['source_code'],$destination,
             $services['destination_manual'],$services['destination_code'],$user]
        );
        throw new RuntimeException('Database must reject mapping corrections without a reason');
    } catch (PDOException $exception) {
        crossUnitAssert(true,'database check rejects mapping correction history without a reason');
    }

    query('UPDATE service_types SET active=0 WHERE id=?',[$services['destination_manual']]);
    $disabledManual=$matcher->resolve($source,$services['source_code'],$destination);
    crossUnitAssert($disabledManual['status']==='matched' && $disabledManual['method']==='code'
        && (int)$disabledManual['destination']['service_id']===$services['destination_code'],
        'disabled manual target falls back to deterministic automatic matching');
    query('UPDATE service_types SET active=1 WHERE id=?',[$services['destination_manual']]);

    (new Queue\Service\CrossUnitServiceMappingService($db))->save(
        $source,$services['source_code'],$destination,$services['destination_code'],'اصلاح نگاشت خدمت'
    );
    $updatedMapping=$matcher->resolve($source,$services['source_code'],$destination);
    crossUnitAssert($updatedMapping['status']==='matched' && $updatedMapping['method']==='manual'
        && (int)$updatedMapping['destination']['service_id']===$services['destination_code'],
        'manager can replace a manual mapping target');
    $updatedHistory=query(
        'SELECT previous_destination_service_id,new_destination_service_id,reason,changed_by
         FROM organization_service_mapping_history
         WHERE source_organization_id=? AND source_service_id=? AND change_type=\'updated\' ORDER BY id DESC LIMIT 1',
        [$source,$services['source_code']]
    )->fetch();
    crossUnitAssert($updatedHistory
        && (int)$updatedHistory['previous_destination_service_id']===$services['destination_manual']
        && (int)$updatedHistory['new_destination_service_id']===$services['destination_code']
        && $updatedHistory['reason']==='اصلاح نگاشت خدمت'
        && (int)$updatedHistory['changed_by']===$user,
        'manual mapping update preserves before/after, reason and actor');

    (new Queue\Service\CrossUnitServiceMappingService($db))->remove(
        $source,$services['source_code'],$destination,'بازگشت به تطبیق خودکار'
    );
    $removedHistory=query(
        'SELECT previous_destination_service_id,new_destination_service_id,reason,changed_by
         FROM organization_service_mapping_history
         WHERE source_organization_id=? AND source_service_id=? AND change_type=\'removed\' ORDER BY id DESC LIMIT 1',
        [$source,$services['source_code']]
    )->fetch();
    crossUnitAssert($removedHistory
        && (int)$removedHistory['previous_destination_service_id']===$services['destination_code']
        && $removedHistory['new_destination_service_id']===null
        && $removedHistory['reason']==='بازگشت به تطبیق خودکار'
        && (int)$removedHistory['changed_by']===$user,
        'removing a mapping preserves its previous destination and reason after deletion');
    $automaticAgain=$matcher->resolve($source,$services['source_code'],$destination);
    crossUnitAssert($automaticAgain['method']==='code'
        && (int)$automaticAgain['destination']['service_id']===$services['destination_code'],
        'removing manual mapping restores automatic matching');

    // Destination provider selection is automatic by default, supports a
    // manager override, and always returns the provider-specific configured fee.
    $resources=[];
    $providers=[];
    foreach (['Auto candidate','Manual candidate'] as $name) {
        query('INSERT INTO service_providers(organization_id,full_name,job_title,location_label) VALUES(?,?,?,?)',
            [$destination,$name,'Specialist','Destination']);
        $providers[]=(int)$pdo->lastInsertId();
    }
    $future=(new DateTimeImmutable('+14 days',new DateTimeZone('Asia/Tehran')));
    $providerDate=$future->format('Y-m-d');
    $weekday=((int)$future->format('w')+1)%7;
    foreach ($providers as $index=>$provider) {
        query('INSERT INTO provider_services(provider_id,service_id,fee_override_irr,active) VALUES(?,?,?,1)',
            [$provider,$services['destination_code'],900000-($index*100000)]);
        query('INSERT INTO provider_weekly_hours(provider_id,weekday,start_time,end_time,capacity) VALUES(?,?,?,?,1)',
            [$provider,$weekday,'10:00:00','10:45:00']);
    }
    $selector=new Queue\Service\CrossUnitProviderSelector($db);
    $automaticProvider=$selector->select($destination,$services['destination_code'],$providerDate,'10:00:00','10:45:00');
    crossUnitAssert($automaticProvider['selection_method']==='automatic'
        && $automaticProvider['provider_id']===$providers[1]
        && $automaticProvider['fee_irr']===800000,
        'automatic provider selection uses eligible destination provider tariff');
    $manualProvider=$selector->select($destination,$services['destination_code'],$providerDate,'10:00:00','10:45:00',0,$providers[0]);
    crossUnitAssert($manualProvider['selection_method']==='manual'
        && $manualProvider['provider_id']===$providers[0]
        && $manualProvider['fee_irr']===900000,
        'manual provider override still derives its tariff from destination configuration');

    query('INSERT INTO bookable_resources(organization_id,name,resource_type,capacity,active) VALUES(?,?,?,?,1)',
        [$destination,'Transfer room','room',1]);
    $resources[]=(int)$pdo->lastInsertId();
    query('INSERT INTO resource_services(organization_id,resource_id,service_id) VALUES(?,?,?)',
        [$destination,$resources[0],$services['destination_code']]);
    query('INSERT INTO resource_weekly_hours(organization_id,resource_id,weekday,start_time,end_time) VALUES(?,?,?,?,?)',
        [$destination,$resources[0],$weekday,'10:00:00','10:45:00']);
    $destinationOptions=(new Queue\Repository\CrossUnitServiceMappingRepository($db))
        ->destinationOptions([['id'=>$destination]],$source);
    $destinationServiceOptions=$destinationOptions[0]['services']??[];
    $serviceOption=null;
    foreach($destinationServiceOptions as $option){
        if((int)$option['service_id']===$services['destination_code']){$serviceOption=$option;break;}
    }
    crossUnitAssert(is_array($serviceOption) && count($serviceOption['resources']??[])===1
        && (int)$serviceOption['resources'][0]['id']===$resources[0],
        'manager destination options expose only active resources linked to the matched service');

    $now=new DateTimeImmutable($providerDate.' 09:00:00',new DateTimeZone('Asia/Tehran'));
    $availability=static fn(int $org,string $date):array=>[[
        'start'=>'10:00','end'=>'10:45','remaining'=>1,'capacity'=>1,'price_irr'=>700000
    ]];
    $destinationSelector=new Queue\Service\CrossUnitDestinationSelector($db,$availability);
    $manualResourceSelection=$destinationSelector->select(
        $destination,$services['destination_code'],45,0,$user,
        $providerDate,'10:00',$providers[0],$resources[0],$now
    );
    crossUnitAssert($manualResourceSelection[4]===$resources[0] && $manualResourceSelection[5]==='manual',
        'manager-selected resource is accepted only when qualified and available for the chosen destination slot');
    $automaticResourceSelection=$destinationSelector->select(
        $destination,$services['destination_code'],45,0,$user,
        $providerDate,'10:00',null,null,$now
    );
    crossUnitAssert($automaticResourceSelection[4]===$resources[0] && $automaticResourceSelection[5]==='automatic',
        'resource selection remains automatic when the manager leaves the optional override blank');

    echo "P0-04 automatic code/name matching and manual provider/resource override passed\n";
} finally {
    if (!empty($resources)) {
        foreach ($resources as $resource) {
            query('DELETE FROM resource_absences WHERE resource_id=?',[$resource]);
            query('DELETE FROM resource_weekly_hours WHERE resource_id=?',[$resource]);
            query('DELETE FROM resource_date_openings WHERE resource_id=?',[$resource]);
            query('DELETE FROM resource_services WHERE resource_id=?',[$resource]);
            query('DELETE FROM bookable_resources WHERE id=?',[$resource]);
        }
    }
    if (!empty($providers)) {
        foreach ($providers as $provider) {
            query('DELETE FROM provider_absences WHERE provider_id=?',[$provider]);
            query('DELETE FROM provider_weekly_hours WHERE provider_id=?',[$provider]);
            query('DELETE FROM provider_date_openings WHERE provider_id=?',[$provider]);
            query('DELETE FROM provider_services WHERE provider_id=?',[$provider]);
            query('DELETE FROM service_providers WHERE id=?',[$provider]);
        }
    }
    if($organizations){
        foreach($organizations as $org){
            query('DELETE FROM organization_service_mapping_history WHERE source_organization_id=? OR destination_organization_id=?',[$org,$org]);
            query('DELETE FROM organization_service_mappings WHERE source_organization_id=? OR destination_organization_id=?',[$org,$org]);
        }
        foreach($services as $service){
            query('DELETE FROM service_types WHERE id=?',[$service]);
        }
        foreach($organizations as $org){
            query('DELETE FROM organization_users WHERE organization_id=?',[$org]);
            query('DELETE FROM organizations WHERE id=?',[$org]);
        }
    }
    if($user)query('DELETE FROM users WHERE id=?',[$user]);
}
