<?php
declare(strict_types=1);

/**
 * Append an audit event. Passing the request/transaction Database keeps the
 * actor lookup and audit insert on the same connection as the protected write.
 */
function audit(
    string $action,
    ?int $orgId = null,
    array $payload = [],
    ?\\Queue\\Infrastructure\\Database $database = null
): void {
    $u = currentUser($database);
    $parameters = [
        $u['id'] ?? null,
        $action,
        $orgId,
        json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    ];
    if ($database !== null) {
        $database->query(
            'INSERT INTO audit_logs(actor_id,action,organization_id,payload_json) VALUES(?,?,?,?)',
            $parameters
        );
        return;
    }
    query(
        'INSERT INTO audit_logs(actor_id,action,organization_id,payload_json) VALUES(?,?,?,?)',
        $parameters
    );
}
