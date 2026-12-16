<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;
use DateTimeImmutable;
use DateTimeZone;

/** M14: privileged read-only counts and nominal same-day booking totals. */
final class SystemDashboardRepository
{
    public function __construct(private readonly Database $database) {}
    public static function fromCurrentConnection(): self {
        return new self(new Database(\db()));
    }

    public function systemDashboardMetrics(): array {
        \superadmin();
        $today=(new DateTimeImmutable('now',new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
        return [
            'organizations'=>(int)$this->database->query('SELECT COUNT(*) FROM organizations WHERE is_active=1')->fetchColumn(),
            'users'=>(int)$this->database->query('SELECT COUNT(*) FROM users WHERE is_active=1')->fetchColumn(),
            'appointments'=>(int)$this->database->query("SELECT COUNT(*) FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE s.slot_date=? AND b.status='confirmed'",[$today])->fetchColumn(),
            'nominal'=>(string)$this->database->query("SELECT COALESCE(SUM(b.fee_irr),0) FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE s.slot_date=? AND b.status='confirmed'",[$today])->fetchColumn(),
        ];
    }
}
