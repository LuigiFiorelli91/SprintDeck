<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Audit;

use PDO;
use SprintDeck\Common\Database;

final readonly class AuditRepository
{
    public function __construct(private Database $database)
    {
    }

    /**
     * @param array<string, mixed>|null $metadata
     */
    public function record(
        string $eventType,
        string $actorRole,
        ?string $actorRef = null,
        ?int $sessionId = null,
        ?string $ipAddress = null,
        ?array $metadata = null,
    ): void {
        $json = $metadata !== null
            ? json_encode($metadata, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
            : null;

        $stmt = $this->database->pdo()->prepare(
            'INSERT INTO audit_logs (event_type, actor_role, actor_ref, session_id, ip_address, metadata_json)
             VALUES (:event_type, :actor_role, :actor_ref, :session_id, :ip_address, :metadata_json)',
        );
        $stmt->execute([
            'event_type' => mb_substr($eventType, 0, 64),
            'actor_role' => mb_substr($actorRole, 0, 16),
            'actor_ref' => $actorRef !== null ? mb_substr($actorRef, 0, 64) : null,
            'session_id' => $sessionId,
            'ip_address' => $ipAddress !== null ? mb_substr($ipAddress, 0, 45) : null,
            'metadata_json' => $json,
        ]);
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginate(int $page, int $pageSize, ?string $eventType = null): array
    {
        $pdo = $this->database->pdo();
        $where = '';
        $params = [];
        if ($eventType !== null && $eventType !== '') {
            $where = 'WHERE event_type = :event_type';
            $params['event_type'] = $eventType;
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM audit_logs {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = ($page - 1) * $pageSize;
        $stmt = $pdo->prepare(
            "SELECT id, event_type, actor_role, actor_ref, session_id, ip_address, metadata_json, created_at
             FROM audit_logs {$where}
             ORDER BY id DESC
             LIMIT :limit OFFSET :offset",
        );
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $pageSize, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $items = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (!is_array($row)) {
                continue;
            }
            $metaRaw = is_string($row['metadata_json'] ?? null) ? $row['metadata_json'] : null;
            $meta = null;
            if ($metaRaw !== null) {
                try {
                    $decoded = json_decode($metaRaw, true, 16, JSON_THROW_ON_ERROR);
                    $meta = is_array($decoded) ? $decoded : null;
                } catch (\JsonException) {
                    $meta = null;
                }
            }
            $items[] = [
                'id' => (int) $row['id'],
                'eventType' => (string) $row['event_type'],
                'actorRole' => (string) $row['actor_role'],
                'actorRef' => $row['actor_ref'] !== null ? (string) $row['actor_ref'] : null,
                'sessionId' => $row['session_id'] !== null ? (int) $row['session_id'] : null,
                'ipAddress' => $row['ip_address'] !== null ? (string) $row['ip_address'] : null,
                'metadata' => $meta,
                'createdAt' => (string) $row['created_at'],
            ];
        }

        return ['items' => $items, 'total' => $total];
    }
}
