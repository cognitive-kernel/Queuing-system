<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core/init.php';

function displayCheck(bool $valid,string $label): void
{
    if(!$valid)throw new RuntimeException($label);
}
function displayReject(callable $fn,int $code,string $label): void
{
    try{$fn();}catch(RuntimeException $e){if($e->getCode()===$code)return;throw $e;}
    throw new RuntimeException($label);
}

$pdo=db();$displayDatabase=new \Queue\Infrastructure\Database($pdo);$displayService=new \Queue\Service\QueueDisplayManagementService($displayDatabase);$displayRepository=new \Queue\Repository\QueueDisplaysRepository($displayDatabase);$suffix=bin2hex(random_bytes(6));$oldSession=$_SESSION??[];
$orgs=[];$providers=[];$user=0;
try{
    foreach(['mine','other'] as $name){
        query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Display '.$name,'display-'.$name.'-'.$suffix]);
        $orgs[$name]=(int)$pdo->lastInsertId();
        query('INSERT INTO service_providers(organization_id,full_name) VALUES(?,?)',[$orgs[$name],'Display provider '.$name]);
        $providers[$name]=(int)$pdo->lastInsertId();
    }
    query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',
        ['display-'.$suffix,'Display','Manager',password_hash($suffix,PASSWORD_DEFAULT)]);
    $user=(int)$pdo->lastInsertId();
    query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",[$user,$orgs['mine']]);
    $hash=(string)query('SELECT password_hash FROM users WHERE id=?',[$user])->fetchColumn();
    $_SESSION=['user_id'=>$user,'last_activity'=>time(),'session_version'=>0,'password_fingerprint'=>passwordFingerprint($hash)];
    $create=[
        'display_title'=>'Old title','display_mode'=>'grid','refresh_seconds'=>'5',
        'slide_seconds'=>'10','announcement_seconds'=>'8','providers'=>[(string)$providers['mine']]
    ];
    $token=$displayService->create($orgs['mine'],$create);
    displayCheck((bool)preg_match('/^[a-f0-9]{64}$/D',$token),'created a random display token');
    $id=(int)query('SELECT id FROM queue_displays WHERE organization_id=?',[$orgs['mine']])->fetchColumn();
    $hashBefore=(string)query('SELECT token_hash FROM queue_displays WHERE id=?',[$id])->fetchColumn();
    displayCheck($hashBefore===hash('sha256',$token),'only token hash stored');
    $edit=[
        'display_id'=>(string)$id,'display_title'=>'جدید','display_mode'=>'single',
        'refresh_seconds'=>'7','slide_seconds'=>'16','announcement_seconds'=>'12',
        'providers'=>[(string)$providers['mine']]
    ];
    $displayService->update($orgs['mine'],$edit);
    $updated=query('SELECT title,mode,refresh_seconds,slide_seconds,announcement_seconds,token_hash FROM queue_displays WHERE id=?',[$id])->fetch();
    displayCheck($updated['title']==='جدید'&&$updated['mode']==='single'
        &&(int)$updated['refresh_seconds']===7&&(int)$updated['slide_seconds']===16
        &&(int)$updated['announcement_seconds']===12,'display timing and mode persisted');
    displayCheck($updated['token_hash']===$hashBefore,'edit keeps the original display token');
    displayCheck($displayRepository->providerAssignments($orgs['mine'])[$id]===$edit['providers'] ||
        array_map('intval',$displayRepository->providerAssignments($orgs['mine'])[$id])===[$providers['mine']],
        'edited provider still assigned');

    $snapshot=new Queue\Repository\DisplayRepository(new Queue\Infrastructure\Database($pdo));
    displayCheck($snapshot->authenticate($token)['mode']==='single','old token still authenticates updated settings');

    displayReject(fn()=>$displayService->update($orgs['mine'],array_replace($edit,['providers'=>[(string)$providers['other']]])),
        422,'cannot assign a cross-unit provider');
    displayReject(fn()=>$displayService->update($orgs['mine'],array_replace($edit,['providers'=>[(string)$providers['mine'],(string)$providers['mine']]])),
        422,'duplicate providers must be rejected');
    displayReject(fn()=>$displayService->update($orgs['mine'],array_replace($edit,['announcement_seconds'=>'31'])),
        422,'out of range announcements must be rejected');
    displayReject(fn()=>$displayService->update($orgs['mine'],array_replace($edit,['display_id'=>'999999999'])),
        404,'other or unknown display cannot be edited');
    displayReject(fn()=>$displayService->update($orgs['other'],$edit),
        403,'manager may not update another organization');
    displayCheck((string)query('SELECT token_hash FROM queue_displays WHERE id=?',[$id])->fetchColumn()===$hashBefore,
        'failed edits leave display unchanged');
    displayCheck((int)query('SELECT COUNT(*) FROM queue_display_providers WHERE display_id=?',[$id])->fetchColumn()===1,
        'failed edits preserve provider assignment');
    $displayService->revoke($orgs['mine'],$id);
    displayReject(fn()=>$displayService->update($orgs['mine'],$edit),404,'revoked display cannot be edited');
    displayCheck($snapshot->authenticate($token)===false,'revoked token is rejected');
    echo "Display settings, token preservation and tenant isolation checks passed\n";
}finally{
    $_SESSION=$oldSession;
    foreach($orgs as $org){
        query('DELETE dp FROM queue_display_providers dp JOIN queue_displays d ON d.id=dp.display_id WHERE d.organization_id=?',[$org]);
        query('DELETE FROM queue_displays WHERE organization_id=?',[$org]);
        query('DELETE FROM audit_logs WHERE organization_id=?',[$org]);
    }
    if($user)query('DELETE FROM organization_users WHERE user_id=?',[$user]);
    foreach($orgs as $org){
        query('DELETE FROM service_providers WHERE organization_id=?',[$org]);
        query('DELETE FROM organizations WHERE id=?',[$org]);
    }
    if($user)query('DELETE FROM users WHERE id=?',[$user]);
}
