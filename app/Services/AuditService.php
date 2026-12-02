<?php

declare(strict_types=1);

namespace Lirandzu\Services;

final class AuditService
{
    public static function record(?int $actorId, string $action, string $entityType, ?int $entityId = null, array $metadata = []): void
    {
        $statement = db()->prepare('INSERT INTO audit_logs (actor_user_id,action,entity_type,entity_id,metadata,ip_hash) VALUES (:actor,:action,:type,:entity,:metadata,:ip)');
        $statement->execute([
            'actor' => $actorId,
            'action' => mb_substr($action, 0, 120),
            'type' => mb_substr($entityType, 0, 80),
            'entity' => $entityId,
            'metadata' => $metadata === [] ? null : json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'ip' => request_ip_hash(),
        ]);
    }
}
