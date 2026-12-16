<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;

/** M04: record a tenant-owned absence case contact with a single audited mutation. */
final class ProviderAbsenceContactService
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new Database(\db()));
    }

    public function record(int $org,array $input): void
    {
        \requireManage($org);
        $id=filter_var($input['case_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $note=$input['contact_note']??null;
        if(!$id||!is_string($note)||mb_strlen(trim($note))<3||mb_strlen($note)>250)
            \abort(422,'نتیجه تماس نامعتبر است.');
        $pdo=$this->database->connection();
        $pdo->beginTransaction();
        try {
            if($this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)
                \abort(404,'مجموعه یافت نشد.');
            $case=$this->database->query(
                'SELECT id,booking_id FROM provider_absence_cases WHERE id=? AND organization_id=? FOR UPDATE',
                [$id,$org]
            )->fetch();
            if(!$case)\abort(404,'پرونده یافت نشد.');
            $this->database->query(
                'UPDATE provider_absence_cases SET contact_note=?,contacted_at=UTC_TIMESTAMP() WHERE id=? AND organization_id=?',
                [trim($note),$id,$org]
            );
            \audit('provider_absence.contact',$org,[
                'case_id'=>$id,'booking_id'=>$case['booking_id'],'note'=>trim($note)
            ]);
            $pdo->commit();
        } catch(\Throwable $e) {
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }
}
