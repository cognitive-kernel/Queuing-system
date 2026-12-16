<?php
declare(strict_types=1);

namespace Queue\Repository;

use PDO;
use Queue\Infrastructure\Database;

final class SocialLinksRepository
{
    public function __construct(private readonly Database $database) {}

    /** @return array<string,string> */
    public function forOrganization(int $organizationId): array
    {
        return $this->database->query(
            'SELECT platform,url FROM organization_social_links WHERE organization_id=? ORDER BY platform',
            [$organizationId]
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** Caller must verify tenant permission before any replacement. */
    public function replace(int $organizationId, array $links): void
    {
        $connection = $this->database->connection();
        $connection->beginTransaction();
        try {
            // Lock one organization to serialize concurrent link replacements.
            $lock = $this->database->query(
                'SELECT id FROM organizations WHERE id=? FOR UPDATE', [$organizationId]
            )->fetchColumn();
            if ($lock === false) {
                \abort(404, 'مجموعه یافت نشد.');
            }
            $this->database->query(
                'DELETE FROM organization_social_links WHERE organization_id=?',
                [$organizationId]
            );
            foreach ($links as $platform => $url) {
                $this->database->query(
                    'INSERT INTO organization_social_links(organization_id,platform,url) VALUES(?,?,?)',
                    [$organizationId, $platform, $url]
                );
            }
            \audit('organization.social_links', $organizationId);
            $connection->commit();
        } catch (\Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $exception;
        }
    }
}
