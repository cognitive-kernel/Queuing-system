<?php
declare(strict_types=1);

require_once dirname(__DIR__).'/repositories/administration.php';

function createOrganization(string $name, string $slug, int $parent): void
{
    superadmin();
    if ($parent && !isRootOrganization($parent)) {
        abort(422, 'والد باید شرکت اصلی باشد.');
    }
    $id = insertOrganization($name, $slug, $parent);
    audit('org.created', $id);
}

function createManager(string $name, string $first, string $last, string $pass, int $org): void
{
    superadmin();
    findOrg($org);
    db()->beginTransaction();
    try {
        $id = insertManagerAccount($name, $first, $last, password_hash($pass, PASSWORD_DEFAULT));
        assignManager($id, $org);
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
    flipOrganizationStatus($org);
    audit('org.toggled', $org);
}
