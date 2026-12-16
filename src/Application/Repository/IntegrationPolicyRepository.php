<?php
declare(strict_types=1);

namespace Queue\Repository;

use InvalidArgumentException;
use RuntimeException;
use Queue\Domain\IntegrationPolicy;
use Queue\Infrastructure\Database;
use Queue\Security\IntegrationSecret;

/** M01: tenant-aware integration ownership, provider and credential resolution. */
final class IntegrationPolicyRepository
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new Database(\db()));
    }

    public function context(int $org): array
    {
        \requireManage($org);
        $row=$this->database->query("SELECT o.parent_id,COALESCE(i.sms_child_policy,'mixed') sms_child_policy,COALESCE(i.payment_child_policy,'mixed') payment_child_policy,COALESCE(p.sms_child_policy,'mixed') parent_sms_policy,COALESCE(p.payment_child_policy,'mixed') parent_payment_policy FROM organizations o LEFT JOIN organization_integrations i ON i.organization_id=o.id LEFT JOIN organization_integrations p ON p.organization_id=o.parent_id WHERE o.id=?",[$org])->fetch();
        if(!$row)\abort(404,'مجموعه یافت نشد.');
        return $row;
    }

    public function effective(int $org,string $kind): array
    {
        // Only these fixed identifiers may be interpolated into a column name.
        if(!in_array($kind,['sms','payment'],true))throw new InvalidArgumentException('Invalid integration kind');
        $row=$this->database->query("SELECT o.parent_id,COALESCE(i.{$kind}_provider,'inherit') provider,COALESCE(p.{$kind}_child_policy,'mixed') policy FROM organizations o LEFT JOIN organization_integrations i ON i.organization_id=o.id LEFT JOIN organization_integrations p ON p.organization_id=o.parent_id WHERE o.id=?",[$org])->fetch();
        if(!$row)throw new RuntimeException('Organization missing');
        $owner=IntegrationPolicy::owner($org,$row['parent_id']===null?null:(int)$row['parent_id'],$row['policy'],$row['provider']);
        if($owner===null)return ['provider'=>'disabled','owner'=>null];
        $settings=$this->database->query("SELECT {$kind}_provider provider,{$kind}_secret secret,sms_sender FROM organization_integrations WHERE organization_id=?",[$owner])->fetch();
        if(!$settings||in_array($settings['provider'],['inherit','disabled'],true)||!$settings['secret'])return ['provider'=>'disabled','owner'=>$owner];
        return ['provider'=>$settings['provider'],'owner'=>$owner,'secret'=>IntegrationSecret::decrypt($settings['secret'],$owner,$kind),'sender'=>$settings['sms_sender']];
    }
}
