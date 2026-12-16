<?php
declare(strict_types=1);


function createOrganization(string $name, string $slug, int $parent): void
{
    superadmin();
    if ($parent && !\Queue\Repository\AdministrationRepository::fromCurrentConnection()->isRootOrganization($parent)) {
        abort(422, 'والد باید شرکت اصلی باشد.');
    }
    $id = \Queue\Repository\AdministrationRepository::fromCurrentConnection()->insertOrganization($name, $slug, $parent);
    audit('org.created', $id);
}

function createManager(string $name, string $first, string $last, string $pass, int $org): void
{
    superadmin();
    findOrg($org);
    db()->beginTransaction();
    try {
        $id = \Queue\Repository\AdministrationRepository::fromCurrentConnection()->insertManagerAccount($name, $first, $last, password_hash($pass, PASSWORD_DEFAULT));
        \Queue\Repository\AdministrationRepository::fromCurrentConnection()->assignManager($id, $org);
        audit('manager.created', $org);
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }
}

function toggleOrganization(int $org): void
{
    superadmin();
    findOrg($org);
    \Queue\Repository\AdministrationRepository::fromCurrentConnection()->flipOrganizationStatus($org);
    audit('org.toggled', $org);
}
