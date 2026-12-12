<?php
declare(strict_types=1);

function tariffRules(int $org,string $date): array
{
    return query('SELECT * FROM organization_tariffs WHERE organization_id=? AND valid_from<=? AND valid_to>=? ORDER BY id DESC',[$org,$date,$date])->fetchAll();
}

function organizationTariffs(int $org): array
{
    requireManage($org);
    return query('SELECT * FROM organization_tariffs WHERE organization_id=? ORDER BY id DESC LIMIT 100',[$org])->fetchAll();
}

function createOrganizationTariff(int $org,array $input): void
{
    requireManage($org);
    $from=$input['valid_from']??null;$to=$input['valid_to']??null;
    $start=$input['start']??null;$end=$input['end']??null;
    $day=$input['weekday']??'';
    $fee=filter_var($input['fee']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>1000000000000]]);
    if(!is_string($from)||!is_string($to)||!validDate($from)||!validDate($to)||$from>$to
        ||$from<(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d')
        ||!is_string($start)||!is_string($end)||!validTime($start)||!validTime($end)||$start>=$end
        ||($day!==''&&!in_array($day,['0','1','2','3','4','5','6'],true))||$fee===false) abort(422,'تعرفه نامعتبر است.');
    $pdo=db();$pdo->beginTransaction();
    try{
        query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
        query('INSERT INTO organization_tariffs(organization_id,valid_from,valid_to,weekday,start_time,end_time,fee_irr) VALUES(?,?,?,?,?,?,?)',[$org,$from,$to,$day===''?null:(int)$day,$start,$end,$fee]);
        audit('tariff.created',$org,['tariff_id'=>(int)$pdo->lastInsertId()]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
