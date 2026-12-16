<?php
declare(strict_types=1);

namespace Queue\Repository;

use Queue\Infrastructure\Database;

/** M05: authenticated customer's recent bookings and queue position reads. */
final class CustomerBookingsRepository {
 public function __construct(private readonly Database $database) {}
 public static function fromCurrentConnection(): self {return new self(new Database(\db()));}
 public function forCustomer(int $customerId): array {
  return $this->database->query('SELECT b.*,s.slot_date,s.start_time,o.name FROM bookings b JOIN slots s ON s.id=b.slot_id JOIN organizations o ON o.id=s.organization_id WHERE b.customer_id=? ORDER BY s.slot_date DESC,s.start_time DESC LIMIT 100',[$customerId])->fetchAll();
 }
 /** Position is scoped by customer, organization and provider (NULL-safe). */
 public function queuePositions(int $customerId): array {
  $rows=$this->database->query(
   "SELECT mine.booking_id,mine.status,
                CASE WHEN mine.status='waiting' THEN (
                    SELECT COUNT(*)
                    FROM queue_tickets ahead
                    JOIN bookings ahead_booking ON ahead_booking.id=ahead.booking_id AND ahead_booking.status='confirmed'
                    WHERE ahead.organization_id=mine.organization_id
                      AND ahead.provider_id <=> mine.provider_id
                      AND ahead.status='waiting'
                      AND (ahead.queued_at<mine.queued_at
                        OR (ahead.queued_at=mine.queued_at AND ahead.id<mine.id))
                ) ELSE NULL END AS ahead_count
         FROM queue_tickets mine
         JOIN bookings b ON b.id=mine.booking_id
         JOIN slots s ON s.id=b.slot_id AND s.organization_id=mine.organization_id
         WHERE b.customer_id=? AND b.status='confirmed'
           AND mine.status IN ('waiting','called','serving','missed')
         ORDER BY mine.id DESC LIMIT 100",[$customerId])->fetchAll();
  $result=[];
  foreach($rows as $item) {
   $result[(int)$item['booking_id']]=[
    'status'=>$item['status'],
    'ahead'=>$item['ahead_count']===null?null:(int)$item['ahead_count'],
   ];
  }
  return $result;
 }
}
