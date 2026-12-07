<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Audit
{
    public static function log(
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $description = null,
        array $metadata = [],
        ?int $userId = null
    ): void {
        try {
            $userId ??= Auth::id();
            Database::insert('audit_logs', [
                'user_id' => $userId,
                'action' => substr($action, 0, 80),
                'entity_type' => $entityType === null ? null : substr($entityType, 0, 80),
                'entity_id' => $entityId,
                'description' => $description === null ? null : substr($description, 0, 500),
                'metadata' => $metadata === [] ? null : json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'ip_address' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null,
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255) ?: null,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (Throwable) {
            // Auditing must never break the request path.
        }
    }
}
