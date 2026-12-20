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
   "WITH customer_providers AS (
      SELECT DISTINCT mine.organization_id,mine.provider_id
      FROM queue_tickets mine
      JOIN bookings customer_booking ON customer_booking.id=mine.booking_id
      WHERE customer_booking.customer_id=? AND customer_booking.status='confirmed'
        AND mine.provider_id IS NOT NULL
        AND mine.status IN ('waiting','called','serving','missed')
    ),
    provider_service AS (
      SELECT q.organization_id,q.provider_id,
             COALESCE(
               AVG(CASE WHEN q.status='finished' AND q.started_at IS NOT NULL
                              AND q.finished_at>q.started_at
                        THEN TIMESTAMPDIFF(SECOND,q.started_at,q.finished_at) END),
               AVG(CASE WHEN s.end_time>s.start_time
                        THEN TIME_TO_SEC(TIMEDIFF(s.end_time,s.start_time)) END),
               0
             ) AS average_seconds
      FROM queue_tickets q
      JOIN bookings history_booking ON history_booking.id=q.booking_id
      JOIN slots s ON s.id=history_booking.slot_id
      JOIN customer_providers relevant
        ON relevant.organization_id=q.organization_id AND relevant.provider_id=q.provider_id
      WHERE q.provider_id IS NOT NULL
        AND history_booking.status='confirmed'
        AND q.queued_at>=UTC_TIMESTAMP()-INTERVAL 30 DAY
      GROUP BY q.organization_id,q.provider_id
    ),
    active_queue AS (
      SELECT q.organization_id,q.provider_id,
             SUM(CASE
               WHEN q.status='serving' AND q.started_at IS NOT NULL
                 THEN GREATEST(service.average_seconds-TIMESTAMPDIFF(SECOND,q.started_at,UTC_TIMESTAMP()),0)
               ELSE service.average_seconds
             END) AS remaining_seconds
      FROM queue_tickets q
      JOIN bookings active_booking ON active_booking.id=q.booking_id AND active_booking.status='confirmed'
      JOIN provider_service service
        ON service.organization_id=q.organization_id AND service.provider_id=q.provider_id
      WHERE q.status IN ('called','serving')
      GROUP BY q.organization_id,q.provider_id
    ),
    mine_positions AS (
      SELECT mine.id AS ticket_id,mine.booking_id,mine.status,mine.organization_id,mine.provider_id,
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
      ORDER BY mine.id DESC LIMIT 100
    )
    SELECT mine.booking_id,mine.status,mine.ahead_count,
           CASE WHEN mine.status='waiting' AND mine.provider_id IS NOT NULL
                     AND service.average_seconds>0
                THEN CEIL((mine.ahead_count*service.average_seconds
                           +COALESCE(active.remaining_seconds,0))/60)
                ELSE NULL END AS estimated_wait_minutes
    FROM mine_positions mine
    LEFT JOIN provider_service service
      ON service.organization_id=mine.organization_id AND service.provider_id=mine.provider_id
    LEFT JOIN active_queue active
      ON active.organization_id=mine.organization_id AND active.provider_id=mine.provider_id
    ORDER BY mine.ticket_id DESC",[$customerId,$customerId])->fetchAll();
  $result=[];
  foreach($rows as $item) {
   $result[(int)$item['booking_id']]=[
    'status'=>$item['status'],
    'ahead'=>$item['ahead_count']===null?null:(int)$item['ahead_count'],
    'estimated_wait_minutes'=>$item['estimated_wait_minutes']===null
      ?null:(int)$item['estimated_wait_minutes'],
   ];
  }
  return $result;
 }
}
