<?php
declare(strict_types=1);

namespace Queue\Service;

/** M01: module-owned SiteAdministrationService for independent service contracts. */
final class SiteAdministrationService
{
    public function __construct(private readonly \Queue\Infrastructure\Database $database,private readonly \Queue\Repository\AdministrationRepository $repository) {}
    public static function fromCurrentConnection(): self {
        $database=new \Queue\Infrastructure\Database(\db());
        return new self($database,new \Queue\Repository\AdministrationRepository($database));
    }

public function createOrganization(string $name, string $slug, int $parent): void
{
    \superadmin();
    $this->transact(function() use ($name,$slug,$parent): void {
        if ($parent && !$this->repository->isRootOrganization($parent)) {
            \abort(422, 'والد باید شرکت اصلی باشد.');
        }
        $id = $this->repository->insertOrganization($name, $slug, $parent);
        \audit('org.created', $id);
    });
}

public function createManager(string $name, string $first, string $last, string $pass, int $org): void
{
    \superadmin();
    \findOrg($org);
    $this->database->connection()->beginTransaction();
    try {
        $id = $this->repository->insertManagerAccount($name, $first, $last, password_hash($pass, PASSWORD_DEFAULT));
        $this->repository->assignManager($id, $org);
        \audit('manager.created', $org);
        $this->database->connection()->commit();
    } catch (\Throwable $e) {
        if ($this->database->connection()->inTransaction()) {
            $this->database->connection()->rollBack();
        }
        throw $e;
    }
}

public function toggleOrganization(int $org): void
{
    \superadmin();
    \findOrg($org);
    $this->transact(function() use ($org): void {
        $this->repository->flipOrganizationStatus($org);
        \audit('org.toggled', $org);
    });
}

    private function transact(callable $mutation): void {
        $pdo=$this->database->connection();
        $pdo->beginTransaction();
        try {
            $mutation();
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }
}
