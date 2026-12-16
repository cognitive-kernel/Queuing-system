<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;

/** M13: independently owned queue-display mutations with scoped locks and audit. */
final class QueueDisplayManagementService
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new Database(\db()));
    }

    /** @return array{string,string,int,int,int,array<int,string>} */
    private function settings(array $input): array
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
            \abort(422,'تنظیمات نمایشگر نامعتبر است.');
        $providers=[];
        foreach($ids as $provider){
            if(!is_string($provider)||!ctype_digit($provider)
               ||!preg_match('/^[1-9][0-9]*$/D',$provider)
               ||strlen($provider)>20||isset($providers[$provider]))
                \abort(422,'انتخاب ارائه‌دهنده نامعتبر یا تکراری است.');
            $providers[$provider]=true;
        }
        return [trim($title),$mode,$refresh,$slide,$announcement,array_keys($providers)];
    }

    private function assertProviders(int $org,array $ids): void
    {
        foreach($ids as $provider){
            if(!$this->database->query(
                'SELECT id FROM service_providers WHERE id=? AND organization_id=? AND active=1 FOR UPDATE',
                [$provider,$org]
            )->fetchColumn())\abort(422,'ارائه‌دهنده نامعتبر یا خارج از واحد است.');
        }
    }

    private function lockOrganization(int $org): void
    {
        if($this->database->query(
            'SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]
        )->fetchColumn()===false)\abort(404,'واحد پیدا نشد.');
    }

    public function create(int $org,array $input): string
    {
        \requireManage($org);
        [$title,$mode,$refresh,$slide,$announcement,$ids]=$this->settings($input);
        $pdo=$this->database->connection();
        $pdo->beginTransaction();
        try {
            $this->lockOrganization($org);
            $this->assertProviders($org,$ids);
            $token=bin2hex(random_bytes(32));
            $this->database->query(
                'INSERT INTO queue_displays(organization_id,title,token_hash,mode,refresh_seconds,slide_seconds,announcement_seconds) VALUES(?,?,?,?,?,?,?)',
                [$org,$title,hash('sha256',$token),$mode,$refresh,$slide,$announcement]
            );
            $id=(int)$pdo->lastInsertId();
            foreach($ids as $order=>$provider)$this->database->query(
                'INSERT INTO queue_display_providers(display_id,provider_id,sort_order) VALUES(?,?,?)',
                [$id,$provider,$order]
            );
            \audit('display.created',$org,['display'=>$id]);
            $pdo->commit();
            return $token;
        }catch(\Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }

    public function update(int $org,array $input): void
    {
        \requireManage($org);
        $id=filter_var($input['display_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if(!$id)\abort(422,'نمایشگر نامعتبر است.');
        [$title,$mode,$refresh,$slide,$announcement,$ids]=$this->settings($input);
        $pdo=$this->database->connection();
        $pdo->beginTransaction();
        try {
            $this->lockOrganization($org);
            if($this->database->query(
                'SELECT id FROM queue_displays WHERE id=? AND organization_id=? AND active=1 FOR UPDATE',
                [$id,$org]
            )->fetchColumn()===false)\abort(404,'نمایشگر فعال در این واحد پیدا نشد.');
            $this->assertProviders($org,$ids);
            $this->database->query(
                'UPDATE queue_displays SET title=?,mode=?,refresh_seconds=?,slide_seconds=?,announcement_seconds=? WHERE id=? AND organization_id=? AND active=1',
                [$title,$mode,$refresh,$slide,$announcement,$id,$org]
            );
            $this->database->query('DELETE FROM queue_display_providers WHERE display_id=?',[$id]);
            foreach($ids as $order=>$provider)$this->database->query(
                'INSERT INTO queue_display_providers(display_id,provider_id,sort_order) VALUES(?,?,?)',
                [$id,$provider,$order]
            );
            \audit('display.updated',$org,['display'=>$id]);
            $pdo->commit();
        }catch(\Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }

    public function revoke(int $org,int $id): void
    {
        \requireManage($org);
        if($id<1)\abort(422,'شناسه نمایشگر نامعتبر است.');
        $pdo=$this->database->connection();
        $pdo->beginTransaction();
        try {
            $this->lockOrganization($org);
            if($this->database->query(
                'UPDATE queue_displays SET active=0 WHERE id=? AND organization_id=? AND active=1',
                [$id,$org]
            )->rowCount()!==1)\abort(404,'نمایشگر پیدا نشد.');
            \audit('display.revoked',$org,['display'=>$id]);
            $pdo->commit();
        }catch(\Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
}
