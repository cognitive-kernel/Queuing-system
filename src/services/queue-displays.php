<?php
declare(strict_types=1);

/** Validate every field before opening a transaction; no partial display changes. */
function queueDisplaySettings(array $input): array
{
    $title=$input['display_title']??null;
    $mode=$input['display_mode']??null;
    $refresh=filter_var($input['refresh_seconds']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>2,'max_range'=>60]]);
    $slide=filter_var($input['slide_seconds']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>5,'max_range'=>60]]);
    $announcement=filter_var($input['announcement_seconds']??8,FILTER_VALIDATE_INT,['options'=>['min_range'=>3,'max_range'=>30]]);
    $ids=$input['providers']??null;
    if(!is_string($title)||trim($title)===''||mb_strlen(trim($title))>150
       ||!is_string($mode)||!in_array($mode,['grid','slide','hybrid','single'],true)
       ||$refresh===false||$slide===false||$announcement===false
       ||!is_array($ids)||count($ids)<1||count($ids)>100
       ||($mode==='single'&&count($ids)!==1))
        abort(422,'تنظیمات نمایشگر نامعتبر است.');
    $providers=[];
    foreach($ids as $provider){
        if(!is_string($provider)||!ctype_digit($provider)||!preg_match('/^[1-9][0-9]*$/D',$provider)
           ||strlen($provider)>20||isset($providers[$provider]))
            abort(422,'انتخاب ارائه‌دهنده نامعتبر یا تکراری است.');
        $providers[$provider]=true;
    }
    return [trim($title),$mode,$refresh,$slide,$announcement,array_keys($providers)];
}

/** Call inside the locked organization transaction. */
function assertQueueDisplayProviders(int $org,array $ids): void
{
    foreach($ids as $provider){
        if(!query('SELECT id FROM service_providers WHERE id=? AND organization_id=? AND active=1',[$provider,$org])->fetchColumn())
            abort(422,'ارائه‌دهنده نامعتبر یا خارج از واحد است.');
    }
}

function createQueueDisplay(int $org,array $input): string
{
    requireManage($org);
    [$title,$mode,$refresh,$slide,$announcement,$ids]=queueDisplaySettings($input);
    $pdo=db();$pdo->beginTransaction();
    try{
        query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
        assertQueueDisplayProviders($org,$ids);
        $token=bin2hex(random_bytes(32));
        query('INSERT INTO queue_displays(organization_id,title,token_hash,mode,refresh_seconds,slide_seconds,announcement_seconds) VALUES(?,?,?,?,?,?,?)',
            [$org,$title,hash('sha256',$token),$mode,$refresh,$slide,$announcement]);
        $id=(int)$pdo->lastInsertId();
        foreach($ids as $order=>$provider)
            query('INSERT INTO queue_display_providers(display_id,provider_id,sort_order) VALUES(?,?,?)',[$id,$provider,$order]);
        audit('display.created',$org,['display'=>$id]);$pdo->commit();
        return $token;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

/** Update only a display belonging to the authorized unit; never rotate its token. */
function updateQueueDisplay(int $org,array $input): void
{
    requireManage($org);
    $id=filter_var($input['display_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if($id===false)abort(422,'نمایشگر نامعتبر است.');
    [$title,$mode,$refresh,$slide,$announcement,$ids]=queueDisplaySettings($input);
    $pdo=db();$pdo->beginTransaction();
    try{
        query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
        $display=query('SELECT id FROM queue_displays WHERE id=? AND organization_id=? AND active=1 FOR UPDATE',[$id,$org])->fetchColumn();
        if($display===false)abort(404,'نمایشگر فعال در این واحد پیدا نشد.');
        assertQueueDisplayProviders($org,$ids);
        query('UPDATE queue_displays SET title=?,mode=?,refresh_seconds=?,slide_seconds=?,announcement_seconds=? WHERE id=? AND organization_id=? AND active=1',
            [$title,$mode,$refresh,$slide,$announcement,$id,$org]);
        query('DELETE FROM queue_display_providers WHERE display_id=?',[$id]);
        foreach($ids as $order=>$provider)
            query('INSERT INTO queue_display_providers(display_id,provider_id,sort_order) VALUES(?,?,?)',[$id,$provider,$order]);
        audit('display.updated',$org,['display'=>$id]);$pdo->commit();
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
