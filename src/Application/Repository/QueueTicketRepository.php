<?php
declare(strict_types=1);
namespace Queue\Repository;

use Queue\Infrastructure\Database;

final class QueueTicketRepository
{
    public function __construct(private readonly Database $db) {}

    // Caller holds the organization lock and reception transaction.
    public function admit(int $org,int $booking,int $actor): void
    {
        $provider=$this->db->query('SELECT provider_id FROM booking_provider_assignments WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$booking])->fetchColumn();
        $this->db->query('INSERT INTO queue_tickets(booking_id,organization_id,provider_id,public_number,queued_at) VALUES(?,?,?,?,UTC_TIMESTAMP())',[$booking,$org,$provider===false?null:(int)$provider,strtoupper(bin2hex(random_bytes(6)))]);
        $this->event((int)$this->db->connection()->lastInsertId(),'admitted',$actor);
    }

    public function transition(int $org,int $booking,int $actor,string $action): void
    {
        $ticket=$this->db->query('SELECT * FROM queue_tickets WHERE organization_id=? AND booking_id=? FOR UPDATE',[$org,$booking])->fetch();
        if(!$ticket) \abort(409,'برای این پذیرش بلیت صف ثبت نشده است.');
        $state=$ticket['status'];
        if($action==='call' && $state==='waiting'){
            $this->db->query("UPDATE queue_tickets SET status='called',called_at=UTC_TIMESTAMP() WHERE id=?",[$ticket['id']]);
        }elseif($action==='recall' && $state==='called'){
            $this->db->query('UPDATE queue_tickets SET called_at=UTC_TIMESTAMP() WHERE id=?',[$ticket['id']]);
        }elseif($action==='requeue' && $state==='called'){
            $this->db->query("UPDATE queue_tickets SET status='waiting',queued_at=UTC_TIMESTAMP(),called_at=NULL WHERE id=?",[$ticket['id']]);
        }elseif($action==='serve' && in_array($state,['waiting','called'],true)){
            $this->db->query("UPDATE queue_tickets SET status='serving',started_at=UTC_TIMESTAMP() WHERE id=?",[$ticket['id']]);
        }elseif($action==='finish' && $state==='serving'){
            $this->db->query("UPDATE queue_tickets SET status='finished',finished_at=UTC_TIMESTAMP() WHERE id=?",[$ticket['id']]);
        }else \abort(409,'تغییر وضعیت صف مجاز نیست.');
        $this->event((int)$ticket['id'],$action,$actor);
    }

    // Keep the original queue position when an emergency interrupts a call.
    public function withdrawCalls(int $org, int $absence, int $actor): void
    {
        $tickets = $this->db->query(
            "SELECT q.id FROM queue_tickets q JOIN provider_absence_cases c
             ON c.booking_id=q.booking_id AND c.organization_id=q.organization_id AND c.provider_id=q.provider_id
             WHERE q.organization_id=? AND c.absence_record_id=? AND q.status='called' FOR UPDATE",
            [$org, $absence]
        )->fetchAll();
        foreach ($tickets as $ticket) {
            $this->db->query("UPDATE queue_tickets SET status='waiting',called_at=NULL WHERE id=?", [$ticket['id']]);
            $this->event((int)$ticket['id'], 'absence_requeue', $actor);
        }
    }

    private function event(int $ticket,string $event,int $actor): void
    {
        $this->db->query('INSERT INTO queue_events(ticket_id,event_type,actor_id,occurred_at) VALUES(?,?,?,UTC_TIMESTAMP())',[$ticket,$event,$actor]);
    }
}
