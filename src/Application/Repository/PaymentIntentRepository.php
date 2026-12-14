<?php
declare(strict_types=1);
namespace Queue\Repository;

use Queue\Infrastructure\Database;
use Queue\Security\IntegrationSecret;

final class PaymentIntentRepository
{
    public function __construct(private readonly Database $database) {}

    // Caller must hold the organization lock and reserve capacity in the same transaction.
    public function create(int $org,int $customer,int $slot,array $price,array $gateway,?int $service=null,?int $provider=null,?int $resource=null): string
    {
        if($gateway['provider']!=='zarinpal'||empty($gateway['owner'])||empty($gateway['secret'])||$price['payable_irr']<=0)throw new \DomainException('Payment unavailable');
        $token=bin2hex(random_bytes(32));
        $snapshot=IntegrationSecret::encrypt($gateway['secret'],$org,'payment-intent:'.$token);
        $this->database->query("INSERT INTO booking_payment_intents(public_token,organization_id,customer_id,slot_id,service_id,provider_id,resource_id,provider_owner_id,provider,merchant_snapshot,total_irr,deposit_percent,payable_irr,capacity_reserved,expires_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,1,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE))",[$token,$org,$customer,$slot,$service,$provider,$resource,$gateway['owner'],$gateway['provider'],$snapshot,$price['total_irr'],$price['deposit_percent'],$price['payable_irr']]);
        return $token;
    }

    // Top-ups never reserve capacity: they are linked to a confirmed booking.
    // Caller holds the organization and booking locks and validates balance.
    public function createTopUp(int $org,int $customer,int $booking,int $slot,int $fee,int $due,array $gateway): string
    {
        if(($gateway['provider']??null)!=='zarinpal'||empty($gateway['owner'])||empty($gateway['secret'])
           ||$fee<1||$due<1||$due>$fee)throw new \DomainException('Payment unavailable');
        $token=bin2hex(random_bytes(32));
        $snapshot=IntegrationSecret::encrypt($gateway['secret'],$org,'payment-intent:'.$token);
        $this->database->query(
            "INSERT INTO booking_payment_intents
             (public_token,organization_id,customer_id,slot_id,booking_id,purpose,provider_owner_id,
              provider,merchant_snapshot,total_irr,deposit_percent,payable_irr,capacity_reserved,expires_at)
             VALUES(?,?,?,?,?,'topup',?, 'zarinpal',?,?,100,?,0,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE))",
            [$token,$org,$customer,$slot,$booking,$gateway['owner'],$snapshot,$fee,$due]
        );
        return $token;
    }

    public function customerIntent(string $token,int $customer): array|false
    {
        return $this->database->query('SELECT public_token,organization_id,total_irr,deposit_percent,payable_irr,status,expires_at,provider_reference FROM booking_payment_intents WHERE public_token=? AND customer_id=?',[$token,$customer])->fetch();
    }
}
