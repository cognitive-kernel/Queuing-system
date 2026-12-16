<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Repository\ReminderSettingsRepository;

final class ReminderSettingsService
{
    public function __construct(private readonly ReminderSettingsRepository $repository) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new ReminderSettingsRepository(new Database(\db())));
    }

    public function minutes(int $organizationId): int
    {
        \requireManage($organizationId);
        return $this->repository->minutes($organizationId);
    }

    public function save(int $organizationId, mixed $value): void
    {
        \requireManage($organizationId);
        $minutes = filter_var(
            $value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10080]]
        );
        if ($minutes === false) \abort(422, 'زمان یادآوری نامعتبر است.');
        $this->repository->save($organizationId, $minutes);
    }
}
