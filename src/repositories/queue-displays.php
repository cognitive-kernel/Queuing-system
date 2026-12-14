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
    return query('SELECT id,title,mode,active,refresh_seconds,slide_seconds,announcement_seconds FROM queue_displays WHERE organization_id=? ORDER BY id DESC',[$org])->fetchAll();
}

/** One tenant-scoped query, avoiding truncated GROUP_CONCAT provider lists. */
function displayProviderAssignments(int $org): array
{
    requireManage($org);
    $rows=query('SELECT dp.display_id,dp.provider_id FROM queue_display_providers dp JOIN queue_displays d ON d.id=dp.display_id WHERE d.organization_id=? AND d.active=1 ORDER BY dp.sort_order,dp.provider_id',[$org])->fetchAll();
    $assignments=[];
    foreach($rows as $row)$assignments[(int)$row['display_id']][]=(int)$row['provider_id'];
    return $assignments;
}
