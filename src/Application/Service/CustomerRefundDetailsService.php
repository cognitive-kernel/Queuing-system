<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Queue\Security\IntegrationSecret;
use Throwable;

/** Stores customer refund banking details only when an actual refund is due. */
final class CustomerRefundDetailsService
{
    public function __construct(private readonly Database $db) {}

    /** @return array<int,array{organization_id:int,organization_name:string}> */
    public function pendingOrganizations(int $customerId): array
    {
        return $this->db->query(
            "SELECT DISTINCT o.organization_id,org.name AS organization_name
             FROM booking_refund_obligations o
             JOIN booking_payment_intents p ON p.id=o.payment_id
             JOIN organizations org ON org.id=o.organization_id
             WHERE p.customer_id=? AND o.status='awaiting_bank_details'
             ORDER BY org.name",
            [$customerId]
        )->fetchAll();
    }

    public function saveForPendingRefunds(int $customerId, string $iban): int
    {
        $iban = strtoupper((string)preg_replace('/\s+/', '', trim($iban)));
        if (!preg_match('/^IR[0-9]{24}$/D', $iban) || !$this->validIranianSheba($iban)) {
            \abort(422, 'شماره شبا معتبر نیست؛ آن را با IR و بدون فاصله وارد کنید.');
        }

        $pdo = $this->db->connection();
        $pdo->beginTransaction();
        try {
            $rows = $this->db->query(
                "SELECT o.id,o.organization_id
                 FROM booking_refund_obligations o
                 JOIN booking_payment_intents p ON p.id=o.payment_id
                 WHERE p.customer_id=? AND o.status='awaiting_bank_details'
                 ORDER BY o.organization_id,o.id FOR UPDATE",
                [$customerId]
            )->fetchAll();
            if (!$rows) {
                \abort(409, 'در حال حاضر استردادی برای ثبت اطلاعات بانکی وجود ندارد.');
            }

            $byOrganization = [];
            foreach ($rows as $row) {
                $org = (int)$row['organization_id'];
                $byOrganization[$org][] = (int)$row['id'];
            }
            foreach ($byOrganization as $org => $obligationIds) {
                $encrypted = IntegrationSecret::encrypt($iban, (int)$org, 'customer-refund-iban:'.$customerId);
                $this->db->query(
                    'INSERT INTO customer_refund_bank_accounts
                     (customer_id,organization_id,encrypted_iban,iban_last4)
                     VALUES(?,?,?,?)
                     ON DUPLICATE KEY UPDATE encrypted_iban=VALUES(encrypted_iban),iban_last4=VALUES(iban_last4),updated_at=UTC_TIMESTAMP()',
                    [$customerId, (int)$org, $encrypted, substr($iban, -4)]
                );
                $placeholders = implode(',', array_fill(0, count($obligationIds), '?'));
                $this->db->query(
                    "UPDATE booking_refund_obligations SET status='ready_for_payment'
                     WHERE organization_id=? AND status='awaiting_bank_details' AND id IN ($placeholders)",
                    array_merge([(int)$org], $obligationIds)
                );
                \audit('payment.refund_bank_details.saved', (int)$org, [
                    'customer_id' => $customerId,
                    'obligation_count' => count($obligationIds),
                    'iban_last4' => substr($iban, -4),
                ], $this->db);
            }
            $pdo->commit();
            return count($byOrganization);
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    private function validIranianSheba(string $iban): bool
    {
        $rearranged = substr($iban, 4).substr($iban, 0, 4);
        $digits = '';
        foreach (str_split($rearranged) as $char) {
            $digits .= ctype_alpha($char) ? (string)(ord($char) - 55) : $char;
        }
        $remainder = 0;
        foreach (str_split($digits) as $digit) {
            $remainder = ($remainder * 10 + (int)$digit) % 97;
        }
        return $remainder === 1;
    }
}
