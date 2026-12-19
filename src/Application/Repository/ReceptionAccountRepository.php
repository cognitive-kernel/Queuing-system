<?php
declare(strict_types=1);
namespace Queue\Repository;

use Queue\Infrastructure\Database;

final class ReceptionAccountRepository
{
    public function __construct(private readonly Database $db) {}

    public function context(int $org,bool $lock=false): array
    {
        $row=$this->db->query('SELECT parent_id FROM organizations WHERE id=?',[$org])->fetch();
        if(!$row) \abort(404,'مجموعه یافت نشد.');
        $parent=(int)($row['parent_id']??0);
        if($lock && $parent) $this->db->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$parent]);
        if($lock) $this->db->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org]);
        $owner=$parent?:$org;
        $policy=$this->db->query('SELECT child_policy FROM reception_account_policies WHERE organization_id=?'.($lock?' FOR UPDATE':''),[$owner])->fetchColumn()?:'independent';
        return ['parent'=>$parent,'policy'=>$policy];
    }

    public function allowedOwners(int $org,array $context): array
    {
        if(!$context['parent'] || $context['policy']==='independent') return [$org];
        if($context['policy']==='central') return [$context['parent']];
        return [$org,$context['parent']];
    }

    public function allForOrganization(int $org): array
    {
        return $this->db->query(
            'SELECT id,method,label,destination_identifier,active FROM reception_payment_accounts WHERE organization_id=? ORDER BY label',
            [$org]
        )->fetchAll();
    }

    public function activeAccounts(int $org): array
    {
        $owners=$this->allowedOwners($org,$this->context($org));
        $marks=implode(',',array_fill(0,count($owners),'?'));
        return $this->db->query("SELECT a.id,a.method,a.label,o.name AS owner_name FROM reception_payment_accounts a JOIN organizations o ON o.id=a.organization_id WHERE a.active=1 AND a.organization_id IN ($marks) ORDER BY a.label",$owners)->fetchAll();
    }

    public function permitted(int $org,int $id,string $method,array $context): bool
    {
        $owners=$this->allowedOwners($org,$context);
        $marks=implode(',',array_fill(0,count($owners),'?'));
        return (bool)$this->db->query("SELECT id FROM reception_payment_accounts WHERE id=? AND method=? AND active=1 AND organization_id IN ($marks) FOR UPDATE",array_merge([$id,$method],$owners))->fetchColumn();
    }
}
