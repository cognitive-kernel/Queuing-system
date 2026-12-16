<?php
declare(strict_types=1);
namespace Queue\Repository;

use Queue\Infrastructure\Database;

final class OrganizationProfileRepository
{
    public function __construct(private readonly Database $database) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new Database(\db()));
    }

    /** @return array<string,mixed> */
    public function forOrganization(int $org): array
    {
        return $this->database->query('SELECT * FROM organization_profiles WHERE organization_id=?',[$org])->fetch() ?: [];
    }

    /** Caller validates the exact fields and role before any database mutation. */
    public function persist(int $org,array $profile): void
    {
        $pdo=$this->database->connection();
        $pdo->beginTransaction();
        try {
            if ($this->database->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false) {
                \abort(404,'مجموعه یافت نشد.');
            }
            $this->database->query(
                'INSERT INTO organization_profiles (organization_id,legal_name,registration_number,phone,email,province,city,address,postal_code,about,latitude,longitude) VALUES (?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE legal_name=VALUES(legal_name),registration_number=VALUES(registration_number),phone=VALUES(phone),email=VALUES(email),province=VALUES(province),city=VALUES(city),address=VALUES(address),postal_code=VALUES(postal_code),about=VALUES(about),latitude=VALUES(latitude),longitude=VALUES(longitude)',
                [$org,...array_values($profile)]
            );
            \audit('organization.public_profile',$org);
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }
}
