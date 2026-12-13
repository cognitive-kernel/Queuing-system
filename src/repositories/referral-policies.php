<?php
declare(strict_types=1);
function referralPolicy(int $org): array {
    requireManage($org);
    return query('SELECT enabled,allow_single,allow_group,allow_direct,allow_consent FROM organization_referral_policies WHERE organization_id=?',[$org])->fetch() ?: array_fill_keys(['enabled','allow_single','allow_group','allow_direct','allow_consent'],0);
}
