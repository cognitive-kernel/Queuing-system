<?php
declare(strict_types=1);
namespace Queue\Service;
use Queue\Repository\ReferralPoliciesRepository;
final class ReferralPolicyService {
    public function __construct(private readonly ReferralPoliciesRepository $repository) {}
    public function save(int $org,array $input): void {
        \requireManage($org);
        $values=[];
        foreach(['enabled','allow_single','allow_group','allow_direct','allow_consent'] as $key){
            $value=$input[$key]??'0';
            if(!in_array($value,['0','1'],true))\abort(422,'سیاست ارجاع نامعتبر است.');
            $values[]=(int)$value;
        }
        $this->repository->save($org,$values);
    }
}
