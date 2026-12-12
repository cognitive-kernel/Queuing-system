<?php
declare(strict_types=1);

function displayProviders(int $org): array
{
    requireManage($org);
    return query('SELECT id,full_name FROM service_providers WHERE organization_id=? AND active=1 ORDER BY full_name,id',[$org])->fetchAll();
}

function organizationDisplays(int $org): array
{
    requireManage($org);
    return query('SELECT id,title,mode,active FROM queue_displays WHERE organization_id=? ORDER BY id DESC',[$org])->fetchAll();
}
