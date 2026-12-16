<?php
declare(strict_types=1);

namespace Queue\Repository;

use PDO;
use Queue\Infrastructure\Database;

final class SmsTemplatesRepository
{
    public function __construct(private readonly Database $database) {}

    /** @return array<string,string> */
    public function forOrganization(int $organizationId): array
    {
        \requireManage($organizationId);
        return $this->database->query(
            'SELECT event_type,template FROM organization_sms_templates WHERE organization_id=?',
            [$organizationId]
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** Caller validates the templates and authorizes the organization before writing. */
    public function replace(int $organizationId, array $templates): void
    {
        $pdo = $this->database->connection();
        $pdo->beginTransaction();
        try {
            if ($this->database->query(
                'SELECT id FROM organizations WHERE id=? FOR UPDATE', [$organizationId]
            )->fetchColumn() === false) {
                \abort(404, 'مجموعه یافت نشد.');
            }
            foreach ($templates as $event => $template) {
                $this->database->query(
                    'INSERT INTO organization_sms_templates(organization_id,event_type,template) VALUES(?,?,?) ON DUPLICATE KEY UPDATE template=VALUES(template)',
                    [$organizationId, $event, $template]
                );
            }
            \audit('organization.sms_templates', $organizationId);
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }
}
