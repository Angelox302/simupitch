<?php

namespace App\Repositories;

use App\Core\Database;
use App\Models\Feedback;
use PDO;

/**
 * FeedbackRepository
 * 
 * Data Access Layer para la tabla feedback
 * Maneja todas las operaciones de persistencia de retroalimentación
 */
class FeedbackRepository
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Crear nueva retroalimentación
     */
    public function create(Feedback $feedback): int
    {
        $sql = "
            INSERT INTO feedback (
                analysis_id,
                user_id,
                practice_type,
                overall_score,
                voice_impact,
                visual_impact,
                content_impact,
                strengths_json,
                improvements_json,
                recommendations_json,
                exercises_json,
                executive_summary,
                confidence_score,
                motivational_message,
                progress_indicator,
                improvement_vs_last,
                trend,
                total_recommendations,
                total_exercises,
                primary_focus_area,
                secondary_focus_area,
                status,
                created_at,
                updated_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW()
            )
        ";

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([
            $feedback->analysis_id,
            $feedback->user_id,
            $feedback->practice_type,
            $feedback->overall_score,
            $feedback->voice_impact,
            $feedback->visual_impact,
            $feedback->content_impact,
            $feedback->strengths_json,
            $feedback->improvements_json,
            $feedback->recommendations_json,
            $feedback->exercises_json,
            $feedback->executive_summary,
            $feedback->confidence_score,
            $feedback->motivational_message,
            $feedback->progress_indicator,
            $feedback->improvement_vs_last,
            $feedback->trend,
            $feedback->total_recommendations,
            $feedback->total_exercises,
            $feedback->primary_focus_area,
            $feedback->secondary_focus_area,
            $feedback->status ?? 'final'
        ]);

        return (int) $this->db->getConnection()->lastInsertId();
    }

    /**
     * Obtener feedback por ID
     */
    public function findById(int $id): ?Feedback
    {
        $sql = "SELECT * FROM feedback WHERE id = ?";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([$id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrate($row) : null;
    }

    /**
     * Obtener feedback por analysis_id
     */
    public function findByAnalysisId(int $analysisId): ?Feedback
    {
        $sql = "SELECT * FROM feedback WHERE analysis_id = ? LIMIT 1";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([$analysisId]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrate($row) : null;
    }

    /**
     * Obtener feedback del usuario (últimas N sesiones)
     */
    public function findByUser(int $userId, int $limit = 10): array
    {
        $sql = "
            SELECT * FROM feedback 
            WHERE user_id = ? AND status = 'final'
            ORDER BY created_at DESC 
            LIMIT ?
        ";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([$userId, $limit]);

        return array_map(fn($row) => $this->hydrate($row), $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Actualizar feedback existente
     */
    public function update(Feedback $feedback): bool
    {
        $sql = "
            UPDATE feedback SET
                overall_score = ?,
                voice_impact = ?,
                visual_impact = ?,
                content_impact = ?,
                strengths_json = ?,
                improvements_json = ?,
                recommendations_json = ?,
                exercises_json = ?,
                executive_summary = ?,
                confidence_score = ?,
                motivational_message = ?,
                progress_indicator = ?,
                improvement_vs_last = ?,
                trend = ?,
                total_recommendations = ?,
                total_exercises = ?,
                primary_focus_area = ?,
                secondary_focus_area = ?,
                status = ?,
                updated_at = NOW()
            WHERE id = ?
        ";

        $stmt = $this->db->getConnection()->prepare($sql);
        return $stmt->execute([
            $feedback->overall_score,
            $feedback->voice_impact,
            $feedback->visual_impact,
            $feedback->content_impact,
            $feedback->strengths_json,
            $feedback->improvements_json,
            $feedback->recommendations_json,
            $feedback->exercises_json,
            $feedback->executive_summary,
            $feedback->confidence_score,
            $feedback->motivational_message,
            $feedback->progress_indicator,
            $feedback->improvement_vs_last,
            $feedback->trend,
            $feedback->total_recommendations,
            $feedback->total_exercises,
            $feedback->primary_focus_area,
            $feedback->secondary_focus_area,
            $feedback->status,
            $feedback->id
        ]);
    }

    /**
     * Obtener estadísticas semanales de feedback
     */
    public function getWeeklyStats(int $userId): array
    {
        $sql = "
            SELECT
                DATE(created_at) as date,
                AVG(overall_score) as avg_score,
                AVG(voice_impact) as avg_voice,
                AVG(visual_impact) as avg_visual,
                AVG(content_impact) as avg_content,
                COUNT(*) as session_count,
                MAX(overall_score) as best_score,
                MIN(overall_score) as worst_score
            FROM feedback
            WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND status = 'final'
            GROUP BY DATE(created_at)
            ORDER BY created_at DESC
        ";

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener estadísticas mensuales de feedback
     */
    public function getMonthlyStats(int $userId): array
    {
        $sql = "
            SELECT
                DATE_FORMAT(created_at, '%Y-%m-%d') as date,
                AVG(overall_score) as avg_score,
                AVG(voice_impact) as avg_voice,
                AVG(visual_impact) as avg_visual,
                AVG(content_impact) as avg_content,
                COUNT(*) as session_count,
                MAX(overall_score) as best_score,
                MIN(overall_score) as worst_score
            FROM feedback
            WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND status = 'final'
            GROUP BY DATE_FORMAT(created_at, '%Y-%m-%d')
            ORDER BY created_at DESC
        ";

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener baseline del usuario (promedio histórico)
     */
    public function getUserBaseline(int $userId): array
    {
        $sql = "
            SELECT
                AVG(overall_score) as avg_overall,
                AVG(voice_impact) as avg_voice,
                AVG(visual_impact) as avg_visual,
                AVG(content_impact) as avg_content,
                COUNT(*) as total_sessions,
                MAX(overall_score) as best_score,
                MIN(overall_score) as worst_score
            FROM feedback
            WHERE user_id = ? AND status = 'final'
        ";

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener usuarios con bajo score
     */
    public function getLowScoreUsers(float $threshold = 50, int $limit = 20): array
    {
        $sql = "
            SELECT DISTINCT f.user_id, u.name, AVG(f.overall_score) as avg_score
            FROM feedback f
            JOIN users u ON f.user_id = u.id
            WHERE f.status = 'final'
            GROUP BY f.user_id
            HAVING AVG(f.overall_score) < ?
            ORDER BY avg_score ASC
            LIMIT ?
        ";

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([$threshold, $limit]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener usuarios con mejor progreso (mejora más rápida)
     */
    public function getTopImprovers(int $limit = 10): array
    {
        $sql = "
            SELECT f.user_id, u.name, AVG(f.improvement_vs_last) as avg_improvement
            FROM feedback f
            JOIN users u ON f.user_id = u.id
            WHERE f.status = 'final' AND f.improvement_vs_last > 0
            GROUP BY f.user_id
            ORDER BY avg_improvement DESC
            LIMIT ?
        ";

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([$limit]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Contar feedback por practice_type
     */
    public function countByPracticeType(int $userId, string $practiceType): int
    {
        $sql = "
            SELECT COUNT(*) as count
            FROM feedback
            WHERE user_id = ? AND practice_type = ? AND status = 'final'
        ";

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([$userId, $practiceType]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) $result['count'];
    }

    /**
     * Obtener focus areas más frecuentes
     */
    public function getFrequentFocusAreas(int $userId, int $limit = 5): array
    {
        $sql = "
            SELECT primary_focus_area as focus_area, COUNT(*) as frequency
            FROM feedback
            WHERE user_id = ? AND status = 'final'
            GROUP BY primary_focus_area
            ORDER BY frequency DESC
            LIMIT ?
        ";

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([$userId, $limit]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Limpiar feedback antiguo (más de N días)
     */
    public function deleteOldFeedback(int $daysOld = 90, string $status = 'archived'): int
    {
        $sql = "
            DELETE FROM feedback
            WHERE status = ? AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
        ";

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([$status, $daysOld]);

        return $stmt->rowCount();
    }

    /**
     * Obtener resumen del usuario
     */
    public function getUserSummary(int $userId): array
    {
        $baseline = $this->getUserBaseline($userId);
        $topAreas = $this->getFrequentFocusAreas($userId, 3);
        $lastFeedback = $this->findByUser($userId, 1);

        return [
            'baseline' => $baseline,
            'top_focus_areas' => $topAreas,
            'last_feedback' => $lastFeedback[0] ?? null,
            'total_sessions' => $baseline['total_sessions'] ?? 0,
            'average_score' => $baseline['avg_overall'] ?? 0
        ];
    }

    /**
     * Hidratar modelo desde array
     */
    private function hydrate(array $row): Feedback
    {
        $feedback = new Feedback();
        foreach ($row as $key => $value) {
            if (property_exists($feedback, $key)) {
                $feedback->$key = match ($key) {
                    'id', 'analysis_id', 'user_id', 'total_recommendations', 'total_exercises' => (int) $value,
                    'overall_score', 'voice_impact', 'visual_impact', 'content_impact', 
                    'confidence_score', 'improvement_vs_last' => (float) $value,
                    default => $value
                };
            }
        }
        return $feedback;
    }
}
