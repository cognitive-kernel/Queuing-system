<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Repository\ReceptionAccountRepository;

/** M10: mutation policy for tenant-scoped reception payment destinations. */
final class ReceptionAccountManagementService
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
            $repo=new ReceptionAccountRepository($this->database);
            $context=$repo->context($org,true);
            if($action==='account_policy'){
                $policy=$input['policy']??null;
                if($context['parent'] || !in_array($policy,['central','independent','mixed'],true))
                    \abort(403,'سیاست نامعتبر یا غیرمجاز است.');
                $this->database->query(
                    'INSERT INTO reception_account_policies(organization_id,child_policy) VALUES(?,?) ON DUPLICATE KEY UPDATE child_policy=VALUES(child_policy)',
                    [$org,$policy]
                );
                \audit('reception.account_policy',$org,['policy'=>$policy]);
                $pdo->commit();
                return;
            }
            if($context['parent'] && $context['policy']==='central')
                \abort(403,'مدیریت مقصد دریافت متمرکز است.');
            if($action==='account_create'){
                $method=$input['method']??null;
                $label=$input['label']??null;
                $destination=$input['destination']??null;
                if(!in_array($method,['pos','transfer'],true)
                   ||!is_string($label)||!is_string($destination)
                   ||trim($label)===''||strlen($label)>150
                   ||!preg_match('//u',$label)
                   ||!preg_match('/^[0-9A-Za-z -]{3,80}$/D',$destination))
                    \abort(422,'مشخصات حساب یا پایانه نامعتبر است.');
                $destination=strtoupper(str_replace([' ','-'],'',$destination));
                if(strlen($destination)<3)\abort(422,'شناسه مقصد نامعتبر است.');
                if($this->database->query(
                    'SELECT id FROM reception_payment_accounts WHERE organization_id=? AND method=? AND destination_identifier=?',
                    [$org,$method,$destination]
                )->fetchColumn())\abort(409,'این مقصد قبلاً ثبت شده است.');
                $this->database->query(
                    'INSERT INTO reception_payment_accounts(organization_id,method,label,destination_identifier) VALUES(?,?,?,?)',
                    [$org,$method,trim($label),$destination]
                );
                $id=(int)$pdo->lastInsertId();
            } elseif(in_array($action,['account_disable','account_enable'],true)){
                $id=filter_var($input['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if(!$id||!$this->database->query(
                    'SELECT id FROM reception_payment_accounts WHERE id=? AND organization_id=? FOR UPDATE',
                    [$id,$org]
                )->fetchColumn())\abort(404,'مقصد یافت نشد.');
                $this->database->query(
                    'UPDATE reception_payment_accounts SET active=? WHERE id=? AND organization_id=?',
                    [$action==='account_enable'?1:0,$id,$org]
                );
            } else \abort(422,'عملیات نامعتبر');
            \audit('reception.'.$action,$org,['account_id'=>$id]);
            $pdo->commit();
        } catch(\Throwable $e) {
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }
}
