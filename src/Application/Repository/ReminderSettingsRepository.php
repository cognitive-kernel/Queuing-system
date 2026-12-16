<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

final class ReminderSettingsRepository
{
    public function __construct(private readonly Database $database) {}

    public function minutes(int $organizationId): int
    {
        return (int)$this->database->query(
            'SELECT minutes_before FROM organization_reminders WHERE organization_id=?',
            [$organizationId]
        )->fetchColumn();
    }

    /** Caller has already validated the integer and manager permission. */
    public function save(int $organizationId, int $minutes): void
    {
        $pdo = $this->database->connection();
        $pdo->beginTransaction();
        try {
            if ($this->database->query(
                'SELECT id FROM organizations WHERE id=? FOR UPDATE', [$organizationId]
            )->fetchColumn() === false) {
                \abort(404, 'مجموعه یافت نشد.');
            }
            $this->database->query(
                'INSERT INTO organization_reminders(organization_id,minutes_before) VALUES(?,?) ON DUPLICATE KEY UPDATE minutes_before=VALUES(minutes_before)',
                [$organizationId, $minutes]
            );
            \audit('organization.reminder_settings', $organizationId, ['minutes' => $minutes]);
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }
}
