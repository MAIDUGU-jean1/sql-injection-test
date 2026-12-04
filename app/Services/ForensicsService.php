<?php
declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Request;
use PDO;

/**
 * Append-only application digital forensics, audit logging, incident management,
 * and SHA-256 verifiable evidence export service.
 */
final class ForensicsService
{
    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * @param array<string, mixed> $context
     */
    public function recordEvent(string $eventType, string $severity, string $description, array $context = []): int
    {
        $allowedSeverities = ['info', 'low', 'medium', 'high', 'critical'];
        if (!in_array($severity, $allowedSeverities, true)) {
            $severity = 'info';
        }

        $stmt = $this->db->prepare(
            'INSERT INTO security_events
            (user_id, event_type, severity, event_description, source_ip, user_agent, request_path, request_method, object_type, object_id, payload_excerpt, investigation_status, created_at)
            VALUES
            (:user_id, :event_type, :severity, :description, :source_ip, :user_agent, :request_path, :request_method, :object_type, :object_id, :payload_excerpt, :status, UTC_TIMESTAMP())'
        );

        $stmt->execute([
            ':user_id' => isset($context['user_id']) ? (int) $context['user_id'] : null,
            ':event_type' => substr($eventType, 0, 80),
            ':severity' => $severity,
            ':description' => $description,
            ':source_ip' => substr((string) ($context['ip'] ?? '127.0.0.1'), 0, 45),
            ':user_agent' => isset($context['user_agent']) ? substr((string) $context['user_agent'], 0, 500) : null,
            ':request_path' => isset($context['path']) ? substr((string) $context['path'], 0, 255) : null,
            ':request_method' => isset($context['method']) ? substr((string) $context['method'], 0, 12) : null,
            ':object_type' => isset($context['object_type']) ? substr((string) $context['object_type'], 0, 60) : null,
            ':object_id' => isset($context['object_id']) ? substr((string) $context['object_id'], 0, 64) : null,
            ':payload_excerpt' => isset($context['payload']) ? substr((string) $context['payload'], 0, 1000) : null,
            ':status' => (string) ($context['investigation_status'] ?? 'unreviewed'),
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function recordAudit(?int $userId, string $action, string $entityType, int|string|null $entityId, array $metadata = [], string $ip = '127.0.0.1'): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, metadata_json, ip_address, created_at)
             VALUES (:user_id, :action, :entity_type, :entity_id, :meta, :ip, UTC_TIMESTAMP())'
        );
        $json = json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $stmt->execute([
            ':user_id' => $userId,
            ':action' => substr($action, 0, 100),
            ':entity_type' => substr($entityType, 0, 60),
            ':entity_id' => $entityId !== null ? (string) $entityId : null,
            ':meta' => $json !== false ? $json : '{}',
            ':ip' => substr($ip, 0, 45),
        ]);
    }

    public function logForensicAccess(int $userId, string $action, string $resource, Request $request): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO forensic_access_logs (user_id, action, resource, ip_address, accessed_at)
             VALUES (:uid, :action, :resource, :ip, UTC_TIMESTAMP())'
        );
        $stmt->execute([
            ':uid' => $userId,
            ':action' => substr($action, 0, 100),
            ':resource' => substr($resource, 0, 150),
            ':ip' => $request->ip(),
        ]);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int}
     */
    public function searchEvents(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['q'])) {
            $where[] = '(se.event_description LIKE :q OR se.request_path LIKE :q2 OR se.payload_excerpt LIKE :q3 OR se.source_ip LIKE :q4)';
            $like = '%' . trim((string) $filters['q']) . '%';
            $params[':q'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }
        if (!empty($filters['event_type'])) {
            $where[] = 'se.event_type = :event_type';
            $params[':event_type'] = (string) $filters['event_type'];
        }
        if (!empty($filters['severity'])) {
            $where[] = 'se.severity = :severity';
            $params[':severity'] = (string) $filters['severity'];
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'se.user_id = :user_id';
            $params[':user_id'] = (int) $filters['user_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'se.created_at >= :date_from';
            $params[':date_from'] = (string) $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'se.created_at <= :date_to';
            $params[':date_to'] = (string) $filters['date_to'] . ' 23:59:59';
        }
        if (!empty($filters['status'])) {
            $where[] = 'se.investigation_status = :inv_status';
            $params[':inv_status'] = (string) $filters['status'];
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM security_events se WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT se.*, u.name AS user_name, u.email AS user_email
                FROM security_events se
                LEFT JOIN users u ON u.id = se.user_id
                WHERE {$whereSql}
                ORDER BY se.created_at DESC, se.id DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getEvent(int $eventId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT se.*, u.name AS user_name, u.email AS user_email
             FROM security_events se
             LEFT JOIN users u ON u.id = se.user_id
             WHERE se.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $eventId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updateEventStatus(int $eventId, string $status): void
    {
        $allowed = ['unreviewed', 'investigating', 'confirmed_incident', 'benign', 'resolved'];
        if (!in_array($status, $allowed, true)) {
            return;
        }
        $stmt = $this->db->prepare('UPDATE security_events SET investigation_status = :s WHERE id = :id');
        $stmt->execute([':s' => $status, ':id' => $eventId]);
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardStats(): array
    {
        return [
            'total_events' => (int) $this->db->query('SELECT COUNT(*) FROM security_events')->fetchColumn(),
            'unreviewed_events' => (int) $this->db->query("SELECT COUNT(*) FROM security_events WHERE investigation_status = 'unreviewed'")->fetchColumn(),
            'high_critical_events' => (int) $this->db->query("SELECT COUNT(*) FROM security_events WHERE severity IN ('high', 'critical')")->fetchColumn(),
            'open_incidents' => (int) $this->db->query("SELECT COUNT(*) FROM security_incidents WHERE status IN ('open', 'investigating')")->fetchColumn(),
            'exports_count' => (int) $this->db->query('SELECT COUNT(*) FROM evidence_exports')->fetchColumn(),
            'by_type' => $this->db->query('SELECT event_type, COUNT(*) AS cnt FROM security_events GROUP BY event_type ORDER BY cnt DESC LIMIT 8')->fetchAll(),
            'recent_access' => $this->db->query(
                'SELECT fal.*, u.name AS user_name FROM forensic_access_logs fal LEFT JOIN users u ON u.id = fal.user_id ORDER BY fal.accessed_at DESC LIMIT 8'
            )->fetchAll(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listIncidents(): array
    {
        return $this->db->query(
            'SELECT si.*, u.name AS opened_by_name,
                    (SELECT COUNT(*) FROM incident_evidence ie WHERE ie.incident_id = si.id) AS evidence_count
             FROM security_incidents si
             LEFT JOIN users u ON u.id = si.opened_by
             ORDER BY si.opened_at DESC'
        )->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getIncidentDetail(int $incidentId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT si.*, u1.name AS opened_by_name, u2.name AS assigned_to_name
             FROM security_incidents si
             LEFT JOIN users u1 ON u1.id = si.opened_by
             LEFT JOIN users u2 ON u2.id = si.assigned_to
             WHERE si.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $incidentId]);
        $incident = $stmt->fetch();
        if (!$incident) {
            return null;
        }

        $evStmt = $this->db->prepare(
            'SELECT ie.*, se.event_type, se.severity, se.event_description, se.source_ip, se.request_path, se.request_method, se.payload_excerpt, se.created_at AS event_time, u.name AS actor_name
             FROM incident_evidence ie
             INNER JOIN security_events se ON se.id = ie.security_event_id
             LEFT JOIN users u ON u.id = se.user_id
             WHERE ie.incident_id = :id
             ORDER BY se.created_at ASC, se.id ASC'
        );
        $evStmt->execute([':id' => $incidentId]);
        $incident['evidence'] = $evStmt->fetchAll();

        $noteStmt = $this->db->prepare(
            'SELECT n.*, u.name AS author_name
             FROM investigation_notes n
             LEFT JOIN users u ON u.id = n.author_id
             WHERE n.incident_id = :id
             ORDER BY n.created_at ASC'
        );
        $noteStmt->execute([':id' => $incidentId]);
        $incident['notes'] = $noteStmt->fetchAll();

        $expStmt = $this->db->prepare(
            'SELECT ee.*, u.name AS exporter_name
             FROM evidence_exports ee
             LEFT JOIN users u ON u.id = ee.exported_by
             WHERE ee.incident_id = :id
             ORDER BY ee.exported_at DESC'
        );
        $expStmt->execute([':id' => $incidentId]);
        $incident['exports'] = $expStmt->fetchAll();

        return $incident;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createIncident(array $data, int $adminId): int
    {
        $code = 'INC-' . gmdate('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $stmt = $this->db->prepare(
            'INSERT INTO security_incidents (incident_code, title, severity, status, opened_by, assigned_to, summary, opened_at)
             VALUES (:code, :title, :severity, "open", :opened_by, :assigned_to, :summary, UTC_TIMESTAMP())'
        );
        $stmt->execute([
            ':code' => $code,
            ':title' => trim((string) $data['title']),
            ':severity' => (string) ($data['severity'] ?? 'medium'),
            ':opened_by' => $adminId,
            ':assigned_to' => $adminId,
            ':summary' => trim((string) $data['summary']),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function attachEvidence(int $incidentId, int $eventId, string $summary, int $adminId): void
    {
        $stmt = $this->db->prepare(
            'INSERT IGNORE INTO incident_evidence (incident_id, security_event_id, added_by, evidence_summary, attached_at)
             VALUES (:iid, :eid, :uid, :summary, UTC_TIMESTAMP())'
        );
        $stmt->execute([
            ':iid' => $incidentId,
            ':eid' => $eventId,
            ':uid' => $adminId,
            ':summary' => trim($summary) ?: 'Attached by investigator',
        ]);
        $this->updateEventStatus($eventId, 'confirmed_incident');
    }

    public function addInvestigationNote(int $incidentId, int $adminId, string $noteBody): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO investigation_notes (incident_id, author_id, note_body, created_at)
             VALUES (:iid, :uid, :body, UTC_TIMESTAMP())'
        );
        $stmt->execute([
            ':iid' => $incidentId,
            ':uid' => $adminId,
            ':body' => trim($noteBody),
        ]);
    }

    /**
     * @param array<string, mixed> $findings
     */
    public function updateIncidentFindings(int $incidentId, array $findings): void
    {
        $status = (string) ($findings['status'] ?? 'investigating');
        $closedAt = $status === 'closed' ? gmdate('Y-m-d H:i:s') : null;

        $stmt = $this->db->prepare(
            'UPDATE security_incidents
             SET status = :status,
                 root_cause = :root_cause,
                 impact_assessment = :impact,
                 remediation = :remediation,
                 closed_at = COALESCE(:closed_at, closed_at)
             WHERE id = :id'
        );
        $stmt->execute([
            ':status' => $status,
            ':root_cause' => trim((string) ($findings['root_cause'] ?? '')),
            ':impact' => trim((string) ($findings['impact_assessment'] ?? '')),
            ':remediation' => trim((string) ($findings['remediation'] ?? '')),
            ':closed_at' => $closedAt,
            ':id' => $incidentId,
        ]);
    }

    /**
     * Generates a SHA-256 hashed evidence bundle (JSON or CSV) in storage/evidence/.
     *
     * @return array{export_id: int, file_name: string, file_path: string, sha256: string, content: string, content_type: string}
     */
    public function exportEvidence(?int $incidentId, string $format, int $adminId, string $storageRoot): array
    {
        $format = $format === 'csv' ? 'csv' : 'json';
        $evidenceDir = rtrim($storageRoot, '/\\') . '/evidence';
        if (!is_dir($evidenceDir)) {
            mkdir($evidenceDir, 0750, true);
        }

        if ($incidentId !== null && $incidentId > 0) {
            $detail = $this->getIncidentDetail($incidentId);
            $events = $detail['evidence'] ?? [];
            $prefix = $detail['incident_code'] ?? ('INC-' . $incidentId);
        } else {
            $events = $this->db->query('SELECT * FROM security_events ORDER BY created_at DESC LIMIT 250')->fetchAll();
            $prefix = 'ALL-EVENTS';
        }

        $exportedAt = gmdate('Y-m-d\TH:i:s\Z');
        $fileName = sprintf('%s_%s.%s', $prefix, gmdate('Ymd_His'), $format);
        $fullPath = $evidenceDir . '/' . $fileName;

        if ($format === 'json') {
            $bundle = [
                'platform' => 'MarketX Forensics Center',
                'exported_at_utc' => $exportedAt,
                'exported_by_user_id' => $adminId,
                'incident_id' => $incidentId,
                'record_count' => count($events),
                'forensic_disclaimer' => 'Application-level database logs; correlate with OS/Apache/network logs for full chain-of-custody.',
                'events' => $events,
            ];
            $content = json_encode($bundle, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
            $contentType = 'application/json; charset=UTF-8';
        } else {
            $fh = fopen('php://temp', 'w+');
            fputcsv($fh, ['event_id', 'event_type', 'severity', 'source_ip', 'request_method', 'request_path', 'description', 'timestamp_utc']);
            foreach ($events as $ev) {
                fputcsv($fh, [
                    $ev['security_event_id'] ?? $ev['id'] ?? '',
                    $ev['event_type'] ?? '',
                    $ev['severity'] ?? '',
                    $ev['source_ip'] ?? '',
                    $ev['request_method'] ?? '',
                    $ev['request_path'] ?? '',
                    $ev['event_description'] ?? '',
                    $ev['event_time'] ?? $ev['created_at'] ?? '',
                ]);
            }
            rewind($fh);
            $content = stream_get_contents($fh) ?: '';
            fclose($fh);
            $contentType = 'text/csv; charset=UTF-8';
        }

        file_put_contents($fullPath, $content, LOCK_EX);
        $sha256 = hash('sha256', $content);

        $stmt = $this->db->prepare(
            'INSERT INTO evidence_exports (incident_id, exported_by, file_name, file_path, format, sha256_hash, record_count, exported_at)
             VALUES (:iid, :uid, :fname, :fpath, :fmt, :hash, :cnt, UTC_TIMESTAMP())'
        );
        $stmt->execute([
            ':iid' => ($incidentId !== null && $incidentId > 0) ? $incidentId : null,
            ':uid' => $adminId,
            ':fname' => $fileName,
            ':fpath' => 'storage/evidence/' . $fileName,
            ':fmt' => $format,
            ':hash' => $sha256,
            ':cnt' => count($events),
        ]);

        return [
            'export_id' => (int) $this->db->lastInsertId(),
            'file_name' => $fileName,
            'file_path' => $fullPath,
            'sha256' => $sha256,
            'content' => $content,
            'content_type' => $contentType,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listExports(): array
    {
        return $this->db->query(
            'SELECT ee.*, u.name AS exporter_name, si.incident_code
             FROM evidence_exports ee
             LEFT JOIN users u ON u.id = ee.exported_by
             LEFT JOIN security_incidents si ON si.id = ee.incident_id
             ORDER BY ee.exported_at DESC'
        )->fetchAll();
    }

    /**
     * @return array{valid: bool, recorded_hash: string, actual_hash: string|null, message: string}
     */
    public function verifyExportIntegrity(int $exportId, string $rootPath): array
    {
        $stmt = $this->db->prepare('SELECT * FROM evidence_exports WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $exportId]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['valid' => false, 'recorded_hash' => '', 'actual_hash' => null, 'message' => 'Export record not found.'];
        }

        $fullPath = rtrim($rootPath, '/\\') . '/' . ltrim((string) $row['file_path'], '/');
        if (!is_file($fullPath)) {
            return [
                'valid' => false,
                'recorded_hash' => (string) $row['sha256_hash'],
                'actual_hash' => null,
                'message' => 'Evidence file is missing from storage/evidence/.',
            ];
        }

        $actual = hash_file('sha256', $fullPath) ?: '';
        $recorded = (string) $row['sha256_hash'];
        $matches = hash_equals($recorded, $actual);

        return [
            'valid' => $matches,
            'recorded_hash' => $recorded,
            'actual_hash' => $actual,
            'message' => $matches
                ? 'SHA-256 integrity verified: file matches recorded digest.'
                : 'HASH MISMATCH: Evidence file has been altered since export!',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAuditLogs(int $limit = 100): array
    {
        $stmt = $this->db->prepare(
            'SELECT al.*, u.name AS user_name, u.email AS user_email
             FROM audit_logs al
             LEFT JOIN users u ON u.id = al.user_id
             ORDER BY al.created_at DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

