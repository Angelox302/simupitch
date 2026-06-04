<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\VoiceAnalysisJob;
use PDO;

class VoiceAnalysisJobRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Crea un nuevo job de análisis de voz
     */
    public function create(int $recordingId, int $analysisId, int $userId): VoiceAnalysisJob {
        $uuid = bin2hex(random_bytes(18));
        
        $sql = "INSERT INTO voice_analysis_jobs (uuid, recording_id, analysis_id, user_id, status)
                VALUES (:uuid, :recording_id, :analysis_id, :user_id, 'pending')";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'uuid' => $uuid,
            'recording_id' => $recordingId,
            'analysis_id' => $analysisId,
            'user_id' => $userId,
        ]);

        return $this->findById((int)$this->db->lastInsertId());
    }

    /**
     * Busca job por ID
     */
    public function findById(int $id): ?VoiceAnalysisJob {
        $stmt = $this->db->prepare("SELECT * FROM voice_analysis_jobs WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $data = $stmt->fetch();
        
        return $data ? new VoiceAnalysisJob($data) : null;
    }

    /**
     * Busca jobs pendientes para procesar
     */
    public function findPending(int $limit = 50): array {
        $stmt = $this->db->prepare("
            SELECT * FROM voice_analysis_jobs 
            WHERE status IN ('pending', 'retry')
            ORDER BY queued_at ASC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        $jobs = [];
        while ($row = $stmt->fetch()) {
            $jobs[] = new VoiceAnalysisJob($row);
        }
        
        return $jobs;
    }

    /**
     * Busca jobs para reintentar
     */
    public function findRetryable(): array {
        $stmt = $this->db->prepare("
            SELECT * FROM voice_analysis_jobs 
            WHERE status = 'failed' 
                AND attempts < max_attempts
                AND (retry_at IS NULL OR retry_at <= NOW())
            ORDER BY queued_at ASC
            LIMIT 50
        ");
        $stmt->execute();
        
        $jobs = [];
        while ($row = $stmt->fetch()) {
            $jobs[] = new VoiceAnalysisJob($row);
        }
        
        return $jobs;
    }

    /**
     * Marca como en procesamiento
     */
    public function markProcessing(int $id): bool {
        $sql = "UPDATE voice_analysis_jobs 
                SET status = 'processing', started_at = NOW()
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Marca como completado
     */
    public function markCompleted(int $id, array $metricsJson): bool {
        $sql = "UPDATE voice_analysis_jobs 
                SET status = 'completed', 
                    completed_at = NOW(),
                    voice_metrics_json = :metrics_json
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'metrics_json' => json_encode($metricsJson),
        ]);
    }

    /**
     * Marca como fallido
     */
    public function markFailed(int $id, string $errorMessage, ?string $errorCode = null): bool {
        $sql = "UPDATE voice_analysis_jobs 
                SET status = 'failed', 
                    error_message = :error_message,
                    error_code = :error_code,
                    attempts = attempts + 1
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'error_message' => $errorMessage,
            'error_code' => $errorCode,
        ]);
    }

    /**
     * Programa un reintento
     */
    public function scheduleRetry(int $id, int $delaySeconds = 300): bool {
        $sql = "UPDATE voice_analysis_jobs 
                SET status = 'retry',
                    retry_at = DATE_ADD(NOW(), INTERVAL :delay SECOND),
                    attempts = attempts + 1
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'delay' => $delaySeconds,
        ]);
    }

    /**
     * Obtiene estadísticas de procesamiento
     */
    public function getStats(): array {
        $stmt = $this->db->prepare("
            SELECT 
                status,
                COUNT(*) as count,
                AVG(TIMESTAMPDIFF(SECOND, queued_at, completed_at)) as avg_processing_time
            FROM voice_analysis_jobs
            GROUP BY status
        ");
        $stmt->execute();
        
        return $stmt->fetchAll() ?? [];
    }

    /**
     * Elimina jobs completados hace más de 30 días
     */
    public function deleteOldCompleted(int $days = 30): int {
        $sql = "DELETE FROM voice_analysis_jobs 
                WHERE status = 'completed' 
                AND completed_at < DATE_SUB(NOW(), INTERVAL :days DAY)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->execute();
        
        return $this->db->lastRowCount();
    }
}
