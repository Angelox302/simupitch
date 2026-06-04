<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\PracticeSession;
use PDO;

class PracticeSessionRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function findById(int $id): ?PracticeSession {
        $stmt = $this->db->prepare("SELECT * FROM practice_sessions WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $data = $stmt->fetch();
        
        return $data ? new PracticeSession($data) : null;
    }

    public function findByUuid(string $uuid): ?PracticeSession {
        $stmt = $this->db->prepare("SELECT * FROM practice_sessions WHERE uuid = :uuid");
        $stmt->execute(['uuid' => $uuid]);
        $data = $stmt->fetch();
        
        return $data ? new PracticeSession($data) : null;
    }

    public function findByUser(int $userId, int $limit = 10, int $offset = 0): array {
        $stmt = $this->db->prepare("
            SELECT ps.*, pt.name as template_name 
            FROM practice_sessions ps 
            LEFT JOIN pitch_templates pt ON ps.template_id = pt.id 
            WHERE ps.user_id = :user_id 
            ORDER BY ps.created_at DESC 
            LIMIT :limit OFFSET :offset
        ");
        
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $sessions = [];
        while ($row = $stmt->fetch()) {
            $sessions[] = new PracticeSession($row);
        }
        return $sessions;
    }

    public function countByUser(int $userId): int {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM practice_sessions WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function findRecentByUser(int $userId, int $limit = 5): array {
        return $this->findByUser($userId, $limit, 0);
    }

    public function create(array $data): PracticeSession {
        $data['uuid'] = $data['uuid'] ?? \bin2hex(\random_bytes(18));
        
        $sql = "INSERT INTO practice_sessions (uuid, user_id, template_id, title, pitch_type, target_duration, mode, teleprompter_text, notes, status, created_at) 
                VALUES (:uuid, :user_id, :template_id, :title, :pitch_type, :target_duration, :mode, :teleprompter_text, :notes, :status, NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'uuid' => $data['uuid'],
            'user_id' => $data['user_id'],
            'template_id' => $data['template_id'] ?? null,
            'title' => $data['title'],
            'pitch_type' => $data['pitch_type'] ?? PracticeSession::TYPE_ELEVATOR,
            'target_duration' => $data['target_duration'] ?? 120,
            'mode' => $data['mode'] ?? 'free',
            'teleprompter_text' => $data['teleprompter_text'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => $data['status'] ?? PracticeSession::STATUS_CONFIGURED
        ]);
        
        $id = (int) $this->db->lastInsertId();
        return $this->findById($id);
    }

    public function update(int $id, array $data): bool {
        $fields = [];
        $params = ['id' => $id];
        
        foreach ($data as $key => $value) {
            $fields[] = "{$key} = :{$key}";
            $params[$key] = $value;
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $sql = "UPDATE practice_sessions SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function delete(int $id): bool {
        // Here we could implement soft delete, but keeping simple for now
        $stmt = $this->db->prepare("DELETE FROM practice_sessions WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function getPitchTemplates(): array {
        // Fallback static array if table is empty or missing
        try {
            $stmt = $this->db->query("SELECT * FROM pitch_templates WHERE is_active = 1 ORDER BY sort_order ASC");
            $templates = $stmt->fetchAll();
            if (!empty($templates)) {
                return $templates;
            }
        } catch (\Exception $e) {
            // Table might not exist yet
        }

        return [
            ['id' => null, 'name' => 'Elevator Pitch', 'category' => 'elevator', 'description' => 'Presenta tu idea o proyecto en menos de 60 segundos'],
            ['id' => null, 'name' => 'Pitch de Startup', 'category' => 'startup', 'description' => 'Presentación completa para inversores'],
            ['id' => null, 'name' => 'Entrevista de Trabajo', 'category' => 'job_interview', 'description' => 'Practica respuestas para entrevistas'],
        ];
    }

    public function getStats(int $userId): array {
        $stats = [
            'total_sessions' => $this->countByUser($userId),
            'completed_sessions' => 0,
            'avg_score' => 0
        ];

        $stmt = $this->db->prepare("
            SELECT COUNT(ps.id) as completed, AVG(a.composite_score) as avg_score
            FROM practice_sessions ps
            JOIN recordings r ON r.session_id = ps.id
            JOIN analyses a ON a.recording_id = r.id
            WHERE ps.user_id = :user_id AND ps.status = 'completed'
        ");
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();
        
        if ($row) {
            $stats['completed_sessions'] = (int) $row['completed'];
            $stats['avg_score'] = round((float) $row['avg_score'], 1);
        }

        return $stats;
    }
}
