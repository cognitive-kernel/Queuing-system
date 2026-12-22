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
        query('INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,\'manager\')',[$user,$org]);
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

    $db=new Queue\\Infrastructure\\Database($pdo);
    $matcher=new Queue\\Service\\CrossUnitServiceMatcher($db);
    $code=$matcher->resolve($source,$services['source_code'],$destination);
    crossUnitAssert($code['status']==='matched' && $code['method']==='code'
        && (int)$code['destination']['service_id']===$services['destination_code']
        && (int)$code['destination']['fee_irr']===700000,'exact code match has priority and returns destination tariff');

    $name=$matcher->resolve($source,$services['source_name'],$destination);
    crossUnitAssert($name['status']==='ambiguous','normalized duplicate names are not guessed');

    (new Queue\\Service\\CrossUnitServiceMappingService($db))->save(
        $source,$services['source_code'],$destination,$services['destination_manual']
    );
    $manual=$matcher->resolve($source,$services['source_code'],$destination);
    crossUnitAssert($manual['status']==='matched' && $manual['method']==='manual'
        && (int)$manual['destination']['service_id']===$services['destination_manual'],
        'manual mapping overrides automatic code match');

    query('UPDATE service_types SET active=0 WHERE id=?',[$services['destination_manual']]);
    $disabledManual=$matcher->resolve($source,$services['source_code'],$destination);
    crossUnitAssert($disabledManual['status']==='unavailable' && $disabledManual['method']==='manual'
        && $disabledManual['destination']===null,
        'disabled manual target blocks silent fallback to a different automatic match');
    query('UPDATE service_types SET active=1 WHERE id=?',[$services['destination_manual']]);

    (new Queue\\Service\\CrossUnitServiceMappingService($db))->remove(
        $source,$services['source_code'],$destination
    );
    $automaticAgain=$matcher->resolve($source,$services['source_code'],$destination);
    crossUnitAssert($automaticAgain['method']==='code'
        && (int)$automaticAgain['destination']['service_id']===$services['destination_code'],
        'removing manual mapping restores automatic matching');

    echo "P0-04 automatic code/name matching and manual override passed\\n";
} finally {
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
