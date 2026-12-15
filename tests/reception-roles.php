<?php
declare(strict_types=1);

require dirname(__DIR__).'/src/core/init.php';
require dirname(__DIR__).'/src/services/operator-roles.php';

function operatorAssert(bool $ok,string $label): void
{
    if (!$ok) throw new RuntimeException($label);
}

$pdo=db();
$suffix=bin2hex(random_bytes(6));
$previousSession=$_SESSION??[];
$orgs=[];
$users=[];
try {
    foreach(['mine','other'] as $name){
        query('INSERT INTO organizations(name,slug) VALUES(?,?)',['Operator '.$name,'operator-'.$name.'-'.$suffix]);
        $orgs[$name]=(int)$pdo->lastInsertId();
    }
    foreach(['manager','reception','finance'] as $name){
        query('INSERT INTO users(username,first_name,last_name,password_hash) VALUES(?,?,?,?)',
            ['operator-'.$name.'-'.$suffix,'Operator',$name,password_hash($suffix,PASSWORD_DEFAULT)]);
        $users[$name]=(int)$pdo->lastInsertId();
    }
    query("INSERT INTO organization_users(user_id,organization_id,role) VALUES(?,?,'manager')",
        [$users['manager'],$orgs['mine']]);
    $login=static function(int $id) use (&$previousSession):void {
        $hash=(string)query('SELECT password_hash FROM users WHERE id=?',[$id])->fetchColumn();
        $_SESSION=['user_id'=>$id,'last_activity'=>time(),'session_version'=>0,
            'password_fingerprint'=>passwordFingerprint($hash)];
    };
    $login($users['manager']);
    changeReceptionOperatorRole($orgs['mine'],['user_id'=>$users['reception'],'role'=>'reception','operator_action'=>'grant']);
    changeReceptionOperatorRole($orgs['mine'],['user_id'=>$users['finance'],'role'=>'finance','operator_action'=>'grant']);
    operatorAssert(count(assignedReceptionOperators($orgs['mine']))===2,'manager sees assigned unit roles');
    $login($users['reception']);
    operatorAssert(canOperateReception($orgs['mine']),'reception operator can attend unit');
    operatorAssert(!canOperateFinance($orgs['mine']),'reception operator cannot transact or discount');
    operatorAssert(!canManage($orgs['mine']),'reception operator is not a manager');
    operatorAssert(!canOperateReception($orgs['other']),'operator cannot cross tenant boundary');
    $denied=false;
    try{requireFinance($orgs['mine']);}catch(RuntimeException $e){$denied=$e->getCode()===403;}
    operatorAssert($denied,'finance guard denies reception operator');
    $service=new \Queue\Service\ReceptionService(new \Queue\Infrastructure\Database($pdo));
    $denied=false;
    try{$service->execute($orgs['mine'],123456789,'receipt',[]);}
    catch(RuntimeException $e){$denied=$e->getCode()===403;}
    operatorAssert($denied,'finance guard executes before booking lookup for direct service calls');

    $login($users['finance']);
    operatorAssert(canOperateReception($orgs['mine']) && canOperateFinance($orgs['mine']),
        'finance role allows reception and finance but not manager settings');
    operatorAssert(!canManage($orgs['mine']),'finance operator cannot manage the unit');
    $login($users['manager']);
    changeReceptionOperatorRole($orgs['mine'],['user_id'=>$users['reception'],'role'=>'reception','operator_action'=>'revoke']);
    $login($users['reception']);
    operatorAssert(!canOperateReception($orgs['mine']),'revoked operator loses access immediately');
    $login($users['manager']);
    $blocked=false;
    try{changeReceptionOperatorRole($orgs['other'],['user_id'=>$users['reception'],'role'=>'reception','operator_action'=>'grant']);}
    catch(RuntimeException $e){$blocked=$e->getCode()===403;}
    operatorAssert($blocked,'manager cannot assign operator to other tenant');
    query('UPDATE users SET is_active=0 WHERE id=?',[$users['finance']]);
    $login($users['finance']);
    operatorAssert(!canOperateFinance($orgs['mine']),'disabled account cannot operate finance');

    echo "Reception role isolation, revocation and financial authorization checks passed\n";
} finally {
    $_SESSION=$previousSession;
    foreach($orgs as $id) query('DELETE FROM reception_operator_roles WHERE organization_id=?',[$id]);
    if(isset($users['manager']))query('DELETE FROM organization_users WHERE user_id=?',[$users['manager']]);
    foreach($orgs as $id)query('DELETE FROM organizations WHERE id=?',[$id]);
    foreach($users as $id)query('DELETE FROM users WHERE id=?',[$id]);
}
