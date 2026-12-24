<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';

function crossUnitAssert(bool $ok,string $label): void {
    if(!$ok)throw new RuntimeException('P0-04 service mapping: '.$label);
}

$suffix=bin2hex(random_bytes(6));
$pdo=db();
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
        [$destination,'Specialist visit','SVC-01',45,700000]);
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

    $name=$matcher->resolve($source,$services['source_name'],$destination);
    crossUnitAssert($name['status']==='ambiguous','normalized duplicate names are not guessed');

    (new Queue\Service\CrossUnitServiceMappingService($db))->save(
        $source,$services['source_code'],$destination,$services['destination_manual']
    );
    $manual=$matcher->resolve($source,$services['source_code'],$destination);
    crossUnitAssert($manual['status']==='matched' && $manual['method']==='manual'
        && (int)$manual['destination']['service_id']===$services['destination_manual'],
        'manual mapping overrides automatic code match');

    query('UPDATE service_types SET active=0 WHERE id=?',[$services['destination_manual']]);
    $disabledManual=$matcher->resolve($source,$services['source_code'],$destination);
    crossUnitAssert($disabledManual['status']==='matched' && $disabledManual['method']==='code'
        && (int)$disabledManual['destination']['service_id']===$services['destination_code'],
        'disabled manual target falls back to deterministic automatic matching');
    query('UPDATE service_types SET active=1 WHERE id=?',[$services['destination_manual']]);

    (new Queue\Service\CrossUnitServiceMappingService($db))->remove(
        $source,$services['source_code'],$destination
    );
    $automaticAgain=$matcher->resolve($source,$services['source_code'],$destination);
    crossUnitAssert($automaticAgain['method']==='code'
        && (int)$automaticAgain['destination']['service_id']===$services['destination_code'],
        'removing manual mapping restores automatic matching');

    // Destination provider selection is automatic by default, supports a
    // manager override, and always returns the provider-specific configured fee.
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
    $manualProvider=$selector->select($destination,$services['destination_code'],$providerDate,'10:00:00','10:45:00',0,$providers[1]);
    crossUnitAssert($manualProvider['selection_method']==='manual'
        && $manualProvider['provider_id']===$providers[0]
        && $manualProvider['fee_irr']===900000,
        'manual provider override still derives its tariff from destination configuration');

    echo "P0-04 automatic code/name matching and manual override passed\n";
} finally {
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
