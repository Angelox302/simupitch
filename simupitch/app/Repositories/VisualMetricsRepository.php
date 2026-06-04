<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\VisualMetrics;
use PDOStatement;

/**
 * VisualMetricsRepository
 * 
 * Data access layer for visual metrics
 */
class VisualMetricsRepository
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Create new visual metrics record
     */
    public function create(array $data): VisualMetrics
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $sql = "INSERT INTO visual_metrics ($columns) VALUES ($placeholders)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_values($data));

        $id = (int)$this->db->lastInsertId();
        return $this->findById($id);
    }

    /**
     * Find by ID
     */
    public function findById(int $id): ?VisualMetrics
    {
        $sql = "SELECT * FROM visual_metrics WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);

        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    /**
     * Find by analysis ID
     */
    public function findByAnalysisId(int $analysisId): ?VisualMetrics
    {
        $sql = "SELECT * FROM visual_metrics WHERE analysis_id = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$analysisId]);

        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    /**
     * Find by user ID with pagination
     */
    public function findByUser(int $userId, int $limit = 20, int $offset = 0): array
    {
        $sql = "SELECT * FROM visual_metrics 
                WHERE user_id = ? AND status = 'completed'
                ORDER BY created_at DESC 
                LIMIT ? OFFSET ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId, $limit, $offset]);

        $results = [];
        while ($row = $stmt->fetch()) {
            $results[] = $this->hydrate($row);
        }
        return $results;
    }

    /**
     * Find completed analyses
     */
    public function findCompleted(int $limit = 50): array
    {
        $sql = "SELECT * FROM visual_metrics 
                WHERE status = 'completed'
                ORDER BY updated_at DESC 
                LIMIT ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$limit]);

        $results = [];
        while ($row = $stmt->fetch()) {
            $results[] = $this->hydrate($row);
        }
        return $results;
    }

    /**
     * Update metrics
     */
    public function update(int $id, array $data): VisualMetrics
    {
        $sets = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data)));
        $sql = "UPDATE visual_metrics SET $sets, updated_at = NOW() WHERE id = ?";

        $values = array_values($data);
        $values[] = $id;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($values);

        return $this->findById($id);
    }

    /**
     * Mark as completed
     */
    public function markCompleted(int $id): VisualMetrics
    {
        return $this->update($id, [
            'status' => 'completed',
            'processing_time' => time()
        ]);
    }

    /**
     * Mark as failed
     */
    public function markFailed(int $id, string $reason = ''): VisualMetrics
    {
        return $this->update($id, [
            'status' => 'failed'
        ]);
    }

    /**
     * Get weekly statistics for user
     */
    public function getWeeklyStats(int $userId): array
    {
        $sql = "SELECT 
                    DATE(created_at) as date,
                    AVG(gaze_score) as avg_gaze_score,
                    AVG(posture_score) as avg_posture_score,
                    AVG(gesture_score) as avg_gesture_score,
                    AVG(overall_visual_score) as avg_overall_score,
                    COUNT(*) as total_sessions,
                    AVG(eye_contact_percentage) as avg_eye_contact
                FROM visual_metrics
                WHERE user_id = ? 
                  AND status = 'completed'
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                GROUP BY DATE(created_at)
                ORDER BY date ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /**
     * Get monthly statistics for user
     */
    public function getMonthlyStats(int $userId): array
    {
        $sql = "SELECT 
                    DATE(created_at) as date,
                    AVG(gaze_score) as avg_gaze_score,
                    AVG(posture_score) as avg_posture_score,
                    AVG(gesture_score) as avg_gesture_score,
                    AVG(overall_visual_score) as avg_overall_score,
                    COUNT(*) as total_sessions
                FROM visual_metrics
                WHERE user_id = ? 
                  AND status = 'completed'
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                GROUP BY DATE(created_at)
                ORDER BY date ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /**
     * Get user's average visual metrics (baseline)
     */
    public function getUserAverage(int $userId): array
    {
        $sql = "SELECT 
                    AVG(gaze_score) as avg_gaze_score,
                    AVG(posture_score) as avg_posture_score,
                    AVG(gesture_score) as avg_gesture_score,
                    AVG(overall_visual_score) as avg_overall_score,
                    AVG(eye_contact_percentage) as avg_eye_contact,
                    AVG(head_movements_per_second) as avg_head_movements,
                    AVG(gesture_count) as avg_gesture_count,
                    COUNT(*) as total_analyses
                FROM visual_metrics
                WHERE user_id = ? AND status = 'completed'";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetch() ?? [];
    }

    /**
     * Find users with poor eye contact (< 50)
     */
    public function findLowEyeContactUsers(int $threshold = 50): array
    {
        $sql = "SELECT DISTINCT u.id, u.name, u.email, 
                    AVG(vm.gaze_score) as avg_gaze_score,
                    COUNT(vm.id) as total_analyses
                FROM visual_metrics vm
                JOIN users u ON vm.user_id = u.id
                WHERE vm.status = 'completed'
                GROUP BY u.id
                HAVING AVG(vm.gaze_score) < ?
                ORDER BY avg_gaze_score ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$threshold]);
        return $stmt->fetchAll();
    }

    /**
     * Find users with poor posture (< 50)
     */
    public function findPoorPostureUsers(int $threshold = 50): array
    {
        $sql = "SELECT DISTINCT u.id, u.name, u.email, 
                    AVG(vm.posture_score) as avg_posture_score,
                    COUNT(vm.id) as total_analyses
                FROM visual_metrics vm
                JOIN users u ON vm.user_id = u.id
                WHERE vm.status = 'completed'
                GROUP BY u.id
                HAVING AVG(vm.posture_score) < ?
                ORDER BY avg_posture_score ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$threshold]);
        return $stmt->fetchAll();
    }

    /**
     * Delete old completed analyses (older than 90 days)
     */
    public function deleteOldCompleted(int $days = 90): int
    {
        $sql = "DELETE FROM visual_metrics 
                WHERE status = 'completed' 
                  AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$days]);
        
        return $stmt->rowCount();
    }

    /**
     * Get statistics by status
     */
    public function getStats(): array
    {
        $sql = "SELECT 
                    status,
                    COUNT(*) as count,
                    AVG(overall_visual_score) as avg_score
                FROM visual_metrics
                GROUP BY status";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        
        $stats = [];
        while ($row = $stmt->fetch()) {
            $stats[$row['status']] = $row;
        }
        return $stats;
    }

    /**
     * Hydrate from database row
     */
    private function hydrate(array $row): VisualMetrics
    {
        $metrics = new VisualMetrics();
        
        foreach ($row as $key => $value) {
            // Parse JSON fields
            if (in_array($key, ['warnings', 'recommendations', 'gaze_timeline', 'head_movement_timeline', 'gesture_timeline', 'posture_timeline'])) {
                $value = is_string($value) ? json_decode($value, true) ?? [] : $value;
            }
            
            $metrics->$key = $value;
        }
        
        return $metrics;
    }
}
