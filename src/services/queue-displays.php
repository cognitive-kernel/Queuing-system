<?php
declare(strict_types=1);

function createQueueDisplay(int $org,array $input): string
{
    requireManage($org);
    $title=$input['display_title']??null;$mode=$input['display_mode']??null;
    $refresh=filter_var($input['refresh_seconds']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>2,'max_range'=>60]]);
    $slide=filter_var($input['slide_seconds']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>5,'max_range'=>60]]);
    $ids=$input['providers']??null;
    if(!is_string($title)||trim($title)===''||mb_strlen($title)>150||!in_array($mode,['grid','slide','hybrid','single'],true)||$refresh===false||$slide===false||!is_array($ids)||count($ids)<1||count($ids)>100||($mode==='single'&&count($ids)!==1))abort(422,'تنظیمات نمایشگر نامعتبر است.');
    $pdo=db();$pdo->beginTransaction();
    try{
        query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
        $token=bin2hex(random_bytes(32));
        query('INSERT INTO queue_displays(organization_id,title,token_hash,mode,refresh_seconds,slide_seconds) VALUES(?,?,?,?,?,?)',[$org,trim($title),hash('sha256',$token),$mode,$refresh,$slide]);
        $id=(int)$pdo->lastInsertId();
        foreach(array_values($ids) as $order=>$provider){
            if(!is_string($provider)||!ctype_digit($provider)||!query('SELECT id FROM service_providers WHERE id=? AND organization_id=? AND active=1',[$provider,$org])->fetchColumn())abort(422,'ارائه‌دهنده نامعتبر است.');
            query('INSERT INTO queue_display_providers(display_id,provider_id,sort_order) VALUES(?,?,?)',[$id,$provider,$order]);
        }
        audit('display.created',$org,['display'=>$id]);$pdo->commit();return $token;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

function revokeQueueDisplay(int $org,int $id): void
{
    requireManage($org);
    $pdo=db();$pdo->beginTransaction();
    try{
        query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
        if(query('UPDATE queue_displays SET active=0 WHERE id=? AND organization_id=? AND active=1',[$id,$org])->rowCount()!==1)abort(404,'نمایشگر پیدا نشد.');
        audit('display.revoked',$org,['display'=>$id]);$pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
