<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Repository\ProviderAvailabilityRepository;

/**
 * Selects a qualified destination provider and derives the tariff exclusively
 * from that provider's active service configuration.
 *
 * The caller must hold the destination organization lock for the duration
 * of the surrounding transfer transaction.
 */
final class CrossUnitProviderSelector
{
    public function __construct(private readonly Database $db) {}

    public function select(
        int $organization,
        int $service,
        string $date,
        string $start,
        string $end,
        int $booking = 0,
        ?int $manualProvider = null,
        ?int $requiredFee = null
    ): array {
        \requireManage($organization);
        if ($organization < 1 || $service < 1 || $booking < 0
            || !\Queue\Validation\Appointment::date($date)
            || !self::validTime($start)
            || !self::validTime($end)
            || ($requiredFee !== null && $requiredFee < 0)
            || substr($start, 0, 5) >= substr($end, 0, 5)) {
            \abort(422, 'زمان یا مشخصات ارائه‌دهنده مقصد نامعتبر است.');
        }

        $serviceRow = $this->db->query(
            'SELECT id,organization_id,duration_minutes
             FROM service_types
             WHERE id=? AND organization_id=? AND active=1',
            [$service, $organization]
        )->fetch();
        if (!$serviceRow) {
            \abort(409, 'خدمت مقصد فعال نیست.');
        }

        $start = substr($start, 0, 5);
        $end = substr($end, 0, 5);
        $duration = (int) ((strtotime('1970-01-01 '.$end.' UTC')
            - strtotime('1970-01-01 '.$start.' UTC')) / 60);
        if ($duration !== (int) $serviceRow['duration_minutes']) {
            \abort(409, 'مدت زمان نوبت با مدت خدمت مقصد مطابقت ندارد.');
        }

        $sql = 'SELECT p.id AS provider_id,p.full_name,p.job_title,p.location_label,
                       COALESCE(ps.fee_override_irr,s.fee_irr) AS fee_irr
                FROM provider_services ps
                JOIN service_providers p ON p.id=ps.provider_id
                JOIN service_types s ON s.id=ps.service_id
                WHERE ps.service_id=? AND ps.active=1
                  AND p.organization_id=? AND p.active=1
                  AND s.organization_id=? AND s.active=1';
        $params = [$service, $organization, $organization];
        if ($requiredFee !== null) {
            $sql .= ' AND COALESCE(ps.fee_override_irr,s.fee_irr)=?';
            $params[] = $requiredFee;
        }
        if ($manualProvider !== null) {
            if ($manualProvider < 1) {
                \abort(422, 'ارائه‌دهنده انتخاب‌شده نامعتبر است.');
            }
            $sql .= ' AND p.id=?';
            $params[] = $manualProvider;
        }
        $sql .= ' ORDER BY COALESCE(ps.fee_override_irr,s.fee_irr) ASC,p.id ASC';
        $candidates = $this->db->query($sql, $params)->fetchAll();
        if (!$candidates) {
            \abort(409, $requiredFee !== null
                ? 'ارائه‌دهنده آزاد با تعرفه فعلی نوبت پیدا نشد.'
                : ($manualProvider === null
                    ? 'برای خدمت مقصد ارائه‌دهنده فعالی تعریف نشده است.'
                    : 'ارائه‌دهنده انتخاب‌شده برای خدمت مقصد مجاز نیست.'));
        }

        $availability = new ProviderAvailabilityRepository($this->db);
        foreach ($candidates as $candidate) {
            if (!$availability->available(
                (int) $candidate['provider_id'],
                $booking,
                $date,
                $start,
                $end
            )) {
                continue;
            }

            return [
                'provider_id' => (int) $candidate['provider_id'],
                'provider_name' => (string) $candidate['full_name'],
                'job_title' => (string) $candidate['job_title'],
                'location_label' => (string) $candidate['location_label'],
                'fee_irr' => (int) $candidate['fee_irr'],
                'selection_method' => $manualProvider === null ? 'automatic' : 'manual',
            ];
        }

        \abort(409, $requiredFee !== null
            ? 'در زمان انتخاب‌شده ارائه‌دهنده آزادی با تعرفه فعلی نوبت وجود ندارد.'
            : ($manualProvider === null
                ? 'در زمان انتخاب‌شده ارائه‌دهنده آزاد و واجد شرایطی وجود ندارد.'
                : 'ارائه‌دهنده انتخاب‌شده در این زمان ظرفیت آزاد ندارد.'));
    }

    private static function validTime(string $value): bool
    {
        return preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::00)?$/D', $value) === 1;
    }
}
