<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Domain\NotificationTemplate;
use Queue\Infrastructure\Database;
use Queue\Repository\SmsTemplatesRepository;

final class SmsTemplatesService
{
    public function __construct(private readonly SmsTemplatesRepository $repository) {}

    public static function fromCurrentConnection(): self
    {
        return new self(new SmsTemplatesRepository(new Database(\db())));
    }

    public function forOrganization(int $organizationId): array
    {
        return $this->repository->forOrganization($organizationId);
    }

    public function save(int $organizationId, array $input): void
    {
        \requireManage($organizationId);
        $templates = [];
        foreach (NotificationTemplate::DEFAULTS as $event => $default) {
            $value = $input[$event] ?? null;
            if (!is_string($value) || !NotificationTemplate::valid($event, trim($value))) {
                \abort(422, 'قالب پیامک یا متغیرهای الزامی نامعتبر است.');
            }
            $templates[$event] = trim($value);
        }
        $this->repository->replace($organizationId, $templates);
    }
}
