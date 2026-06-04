<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Analysis;
use PDO;

class AnalysisRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function findById(int $id): ?Analysis {
        $stmt = $this->db->prepare("SELECT * FROM analyses WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $data = $stmt->fetch();
        
        return $data ? new Analysis($data) : null;
    }

    public function findByRecording(int $recordingId): ?Analysis {
        $stmt = $this->db->prepare("SELECT * FROM analyses WHERE recording_id = :recording_id");
        $stmt->execute(['recording_id' => $recordingId]);
        $data = $stmt->fetch();
        
        return $data ? new Analysis($data) : null;
    }

    public function findByUser(int $userId, int $limit = 10): array {
        $stmt = $this->db->prepare("SELECT * FROM analyses WHERE user_id = :user_id ORDER BY created_at DESC LIMIT :limit");
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        $analyses = [];
        while ($row = $stmt->fetch()) {
            $analyses[] = new Analysis($row);
        }
        return $analyses;
    }

    public function findWithMetrics(int $id): array {
        $analysis = $this->findById($id);
        if (!$analysis) return [];

        $result = ['analysis' => $analysis];

        try {
            // Voice metrics
            $stmt = $this->db->prepare("SELECT * FROM voice_metrics WHERE analysis_id = :id");
            $stmt->execute(['id' => $id]);
            $result['voice_metrics'] = $stmt->fetch() ?: [];

            // Visual metrics
            $stmt = $this->db->prepare("SELECT * FROM visual_metrics WHERE analysis_id = :id");
            $stmt->execute(['id' => $id]);
            $result['visual_metrics'] = $stmt->fetch() ?: [];

            // Content metrics
            $stmt = $this->db->prepare("SELECT * FROM content_metrics WHERE analysis_id = :id");
            $stmt->execute(['id' => $id]);
            $result['content_metrics'] = $stmt->fetch() ?: [];
        } catch (\Exception $e) {
            // Tables might not exist in a fresh DB without migrations
            $result['voice_metrics'] = [];
            $result['visual_metrics'] = [];
            $result['content_metrics'] = [];
        }

        return $result;
    }

    public function findWithFeedbacks(int $id): array {
        $data = $this->findWithMetrics($id);
        if (empty($data)) return [];

        try {
            // Feedbacks
            $stmt = $this->db->prepare("SELECT * FROM feedbacks WHERE analysis_id = :id");
            $stmt->execute(['id' => $id]);
            $data['feedbacks'] = $stmt->fetchAll() ?: [];

            // Suggestions
            $stmt = $this->db->prepare("SELECT * FROM feedback_suggestions WHERE analysis_id = :id ORDER BY priority ASC");
            $stmt->execute(['id' => $id]);
            $data['suggestions'] = $stmt->fetchAll() ?: [];
        } catch (\Exception $e) {
            $data['feedbacks'] = [];
            $data['suggestions'] = [];
        }

        return $data;
    }

    public function create(array $data): Analysis {
        $data['uuid'] = $data['uuid'] ?? \bin2hex(\random_bytes(18));
        
        $sql = "INSERT INTO analyses (uuid, recording_id, user_id, status, created_at) 
                VALUES (:uuid, :recording_id, :user_id, :status, NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'uuid' => $data['uuid'],
            'recording_id' => $data['recording_id'],
            'user_id' => $data['user_id'],
            'status' => $data['status'] ?? Analysis::STATUS_PENDING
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
        
        $sql = "UPDATE analyses SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function getProgressByUser(int $userId, int $days = 30): array {
        // If daily progress table doesn't exist, compute on the fly
        $stmt = $this->db->prepare("
            SELECT 
                DATE(created_at) as date,
                AVG(composite_score) as avg_score,
                AVG(voice_score) as voice_score,
                AVG(body_score) as body_score,
                AVG(content_score) as content_score,
                COUNT(id) as count
            FROM analyses
            WHERE user_id = :user_id 
              AND status = 'completed'
              AND created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ");
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function getTopScoresByUser(int $userId): array {
        $stmt = $this->db->prepare("
            SELECT 
                MAX(composite_score) as max_composite,
                MAX(voice_score) as max_voice,
                MAX(body_score) as max_body,
                MAX(content_score) as max_content
            FROM analyses
            WHERE user_id = :user_id AND status = 'completed'
        ");
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();
        
        return [
            'composite' => $row['max_composite'] ?? 0,
            'voice' => $row['max_voice'] ?? 0,
            'body' => $row['max_body'] ?? 0,
            'content' => $row['max_content'] ?? 0,
        ];
    }
}
