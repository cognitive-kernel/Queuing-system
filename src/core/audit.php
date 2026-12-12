<?php
declare(strict_types=1);
function audit(string $action, ?int $orgId=null, array $payload=[]): void {
    $u=currentUser();
    query('INSERT INTO audit_logs(actor_id,action,organization_id,payload_json) VALUES(?,?,?,?)',[$u['id']??null,$action,$orgId,json_encode($payload,JSON_UNESCAPED_UNICODE)]);
}
