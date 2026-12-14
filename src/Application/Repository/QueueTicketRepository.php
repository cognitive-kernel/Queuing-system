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
            // ReceptionService already holds the organization row lock, which
            // serializes calls across different bookings of this unit. Do not
            // announce two active tickets for a single provider.
            if($ticket['provider_id']!==null){
                $provider=$this->db->query(
                    'SELECT id FROM service_providers WHERE id=? AND organization_id=? AND active=1 FOR UPDATE',
                    [$ticket['provider_id'],$org]
                )->fetchColumn();
                if($provider===false) \abort(409,'ارائه‌دهنده این بلیت فعال یا متعلق به واحد نیست.');
                $active=$this->db->query(
                    "SELECT id FROM queue_tickets WHERE organization_id=? AND provider_id=? AND status IN ('called','serving') AND id<>? LIMIT 1",
                    [$org,$ticket['provider_id'],$ticket['id']]
                )->fetchColumn();
                if($active!==false) \abort(409,'این ارائه‌دهنده نوبت فراخوان‌شده یا در حال خدمت دارد.');
            }
            $this->db->query("UPDATE queue_tickets SET status='called',called_at=UTC_TIMESTAMP() WHERE id=?",[$ticket['id']]);
        }elseif($action==='recall' && $state==='called'){
            $this->db->query('UPDATE queue_tickets SET called_at=UTC_TIMESTAMP() WHERE id=?',[$ticket['id']]);
        }elseif($action==='mark_missed' && $state==='called'){
            // No response to a call is not the same as never attending.
            // Keep reception and financial records intact; append queue event.
            $this->db->query("UPDATE queue_tickets SET status='missed' WHERE id=?",[$ticket['id']]);
        }elseif($action==='requeue_missed' && $state==='missed'){
            $this->db->query("UPDATE queue_tickets SET status='waiting',queued_at=UTC_TIMESTAMP(),called_at=NULL WHERE id=?",[$ticket['id']]);
        }elseif($action==='requeue' && $state==='called'){
            $this->db->query("UPDATE queue_tickets SET status='waiting',queued_at=UTC_TIMESTAMP(),called_at=NULL WHERE id=?",[$ticket['id']]);
        }elseif($action==='serve' && $state==='called'){
            // Provider-specific service must be serialized under its row lock:
            // a single provider cannot start two services simultaneously.
            // Unit-scoped owner lock is already held by ReceptionService.
            if($ticket['provider_id']!==null){
                $provider=$this->db->query(
                    'SELECT id FROM service_providers WHERE id=? AND organization_id=? AND active=1 FOR UPDATE',
                    [$ticket['provider_id'],$org]
                )->fetchColumn();
                if($provider===false) \abort(409,'ارائه‌دهنده این بلیت فعال یا متعلق به واحد نیست.');
                $serving=$this->db->query(
                    "SELECT id FROM queue_tickets WHERE organization_id=? AND provider_id=? AND status='serving' AND id<>? LIMIT 1",
                    [$org,$ticket['provider_id'],$ticket['id']]
                )->fetchColumn();
                if($serving!==false) \abort(409,'ارائه‌دهنده هم‌اکنون مشغول خدمت دیگری است.');
            }
            $this->db->query("UPDATE queue_tickets SET status='serving',started_at=UTC_TIMESTAMP() WHERE id=?",[$ticket['id']]);
        }elseif($action==='finish' && $state==='serving'){
            $this->db->query("UPDATE queue_tickets SET status='finished',finished_at=UTC_TIMESTAMP() WHERE id=?",[$ticket['id']]);
        }else \abort(409,'تغییر وضعیت صف مجاز نیست.');
        $this->event((int)$ticket['id'],$action,$actor);
    }

    private function event(int $ticket,string $event,int $actor): void
    {
        $this->db->query('INSERT INTO queue_events(ticket_id,event_type,actor_id,occurred_at) VALUES(?,?,?,UTC_TIMESTAMP())',[$ticket,$event,$actor]);
    }
}
