<?php
declare(strict_types=1);
namespace Queue\Repository;

use Queue\Infrastructure\Database;

final class DisplayRepository
{
    public function __construct(private readonly Database $db) {}

    public function authenticate(string $token): array|false
    {
        if(!preg_match('/^[a-f0-9]{64}$/D',$token)) return false;
        return $this->db->query('SELECT d.id,d.organization_id,d.title,d.mode,d.refresh_seconds,d.slide_seconds,d.announcement_seconds FROM queue_displays d JOIN organizations o ON o.id=d.organization_id LEFT JOIN organizations p ON p.id=o.parent_id WHERE d.token_hash=? AND d.active=1 AND o.is_active=1 AND COALESCE(p.is_active,1)=1',[hash('sha256',$token)])->fetch();
    }

    public function snapshot(array $display,?string $cursor=null): array
    {
        $org=(int)$display['organization_id'];$id=(int)$display['id'];
        $providers=$this->db->query('SELECT p.id,p.full_name,p.location_label FROM queue_display_providers dp JOIN service_providers p ON p.id=dp.provider_id WHERE dp.display_id=? AND p.organization_id=? AND p.active=1 ORDER BY dp.sort_order,p.id',[$id,$org])->fetchAll();
        $groups=[];
        foreach($providers as $p){
            $groups[(int)$p['id']]=['id'=>(int)$p['id'],'name'=>$p['full_name'],'room'=>$p['location_label'],'tickets'=>[]];
        }
        $rows=$this->db->query("SELECT q.provider_id,q.public_number,q.status FROM queue_tickets q JOIN queue_display_providers dp ON dp.provider_id=q.provider_id AND dp.display_id=? JOIN service_providers p ON p.id=q.provider_id AND p.organization_id=q.organization_id AND p.active=1 JOIN bookings b ON b.id=q.booking_id JOIN slots s ON s.id=b.slot_id AND s.organization_id=q.organization_id WHERE q.organization_id=? AND b.status='confirmed' AND q.status IN ('waiting','called','serving') ORDER BY CASE q.status WHEN 'called' THEN 0 WHEN 'serving' THEN 1 ELSE 2 END,q.queued_at,q.id",[$id,$org])->fetchAll();
        foreach($rows as $row){
            $key=(int)$row['provider_id'];
            if(isset($groups[$key]))$groups[$key]['tickets'][]=['number'=>$row['public_number'],'status'=>$row['status']];
        }
        // A first connection starts at the latest committed event for this display.
        $scope=" FROM queue_events e JOIN queue_tickets q ON q.id=e.ticket_id JOIN queue_display_providers dp ON dp.provider_id=q.provider_id AND dp.display_id=? JOIN service_providers p ON p.id=q.provider_id AND p.organization_id=q.organization_id AND p.active=1 WHERE q.organization_id=? AND e.event_type IN ('call','recall')";
        $events=[];$args=[$id,$org];
        // All writers for this organization hold its row lock until commit.
        // A consistent read under that lock cannot skip an uncommitted earlier event.
        // Always bound the client cursor to the newest event visible to this
        // display. A forged future cursor must not suppress all later calls.
        $latest=(string)$this->db->query('SELECT COALESCE(MAX(e.id),0)'.$scope,$args)->fetchColumn();
        if($cursor===null){
            $cursor=$latest;
        }else{
            // The controller only permits decimal input, but repository callers
            // must also use a safe unsigned decimal before a SQL comparison.
            if(!preg_match('/^[0-9]{1,20}$/D',$cursor)){
                throw new \InvalidArgumentException('Invalid display cursor');
            }
            $canonical=ltrim($cursor,'0');
            $cursor=$canonical===''?'0':$canonical;
            if(strlen($cursor)>strlen($latest) ||
               (strlen($cursor)===strlen($latest) && strcmp($cursor,$latest)>0)){
                $cursor=$latest;
            }
            $events=$this->db->query('SELECT CAST(e.id AS CHAR) event_id,q.public_number number,p.full_name provider,p.location_label room, TIMESTAMPDIFF(SECOND,e.occurred_at,UTC_TIMESTAMP()) age_seconds, q.status ticket_status'.$scope.' AND e.id>? ORDER BY e.id LIMIT 100',[$id,$org,$cursor])->fetchAll();
            if($events)$cursor=(string)$events[count($events)-1]['event_id'];
            $events=array_values(array_filter($events,static fn(array $e):bool=>(int)$e['age_seconds']<=60 && $e['ticket_status']==='called'));
            foreach($events as &$event){unset($event['ticket_status']);$event['age_seconds']=(int)$event['age_seconds'];}unset($event);
        }
        return ['cursor'=>$cursor,'events'=>$events,'title'=>$display['title'],'mode'=>$display['mode'],'refresh_seconds'=>(int)$display['refresh_seconds'],'slide_seconds'=>(int)$display['slide_seconds'],'announcement_seconds'=>(int)$display['announcement_seconds'],'groups'=>array_values($groups),'server_time'=>gmdate('c')];
    }
}
