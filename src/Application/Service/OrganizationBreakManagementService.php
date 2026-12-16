<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;

/** M03: tenant-scoped recurring and dated organization break changes. */
final class OrganizationBreakManagementService
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new Database(\db()));
    }

    public function execute(int $org,string $action,array $input): void
    {
        \requireManage($org);
        $pdo=$this->database->connection();
        $pdo->beginTransaction();
        try {
            $parent=$this->database->query(
                'SELECT parent_id FROM organizations WHERE id=?',[$org]
            )->fetchColumn();
            if($parent===false)\abort(404,'مجموعه یافت نشد.');
            if($parent!==null)$this->database->query(
                'SELECT id FROM organizations WHERE id=? FOR UPDATE',[$parent]
            );
            $this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
            if($action==='break_delete'){
                $id=filter_var($input['break_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$id||$this->database->query(
                    'DELETE FROM organization_breaks WHERE id=? AND organization_id=?',[$id,$org]
                )->rowCount()!==1)\abort(404,'بازه یافت نشد.');
            } else {
                $title=trim((string)($input['title']??''));
                $start=(string)($input['start_time']??'');
                $end=(string)($input['end_time']??'');
                $mode=$input['mode']??'';
                $day=null;$date=null;
                if($mode==='weekly'){
                    $day=filter_var($input['weekday']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>6]]);
                    if($day===false)\abort(422,'روز نامعتبر است.');
                } elseif($mode==='date'){
                    $date=(string)($input['break_date']??'');
                    if(!\validDate($date)||$date<date('Y-m-d'))\abort(422,'تاریخ نامعتبر است.');
                } else \abort(422,'نوع استراحت نامعتبر است.');
                if(!\validTime($start)||!\validTime($end)||$start>=$end
                 ||mb_strlen($title)<1||mb_strlen($title)>150)
                    \abort(422,'عنوان یا ساعت نامعتبر است.');
                if($action==='break_edit'){
                    $id=filter_var($input['break_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                    if(!$id||!$this->database->query(
                        'SELECT id FROM organization_breaks WHERE id=? AND organization_id=? FOR UPDATE',[$id,$org]
                    )->fetchColumn())\abort(404,'بازه یافت نشد.');
                    $this->database->query(
                        'UPDATE organization_breaks SET weekday=?,break_date=?,start_time=?,end_time=?,title=? WHERE id=? AND organization_id=?',
                        [$day,$date,$start,$end,$title,$id,$org]
                    );
                } elseif($action==='break_create'){
                    $this->database->query(
                        'INSERT INTO organization_breaks(organization_id,weekday,break_date,start_time,end_time,title) VALUES(?,?,?,?,?,?)',
                        [$org,$day,$date,$start,$end,$title]
                    );
                    $id=(int)$pdo->lastInsertId();
                } else \abort(400,'عملیات نامعتبر');
            }
            \audit('organization.'.$action,$org,['break_id'=>$id]);
            $pdo->commit();
        } catch(\Throwable $e) {
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }
}
