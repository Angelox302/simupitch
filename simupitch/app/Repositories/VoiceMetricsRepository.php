<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\VoiceMetrics;
use PDO;
use PDOStatement;

class VoiceMetricsRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Crea un registro de métricas de voz
     */
    public function create(array $data): VoiceMetrics {
        $uuid = $data['uuid'] ?? bin2hex(random_bytes(18));
        
        $sql = "INSERT INTO voice_metrics (
            uuid, analysis_id, recording_id, user_id,
            voice_score, speed_score, pause_score, tone_score, volume_score, energy_score, clarity_score,
            words_per_minute, wpm_min, wpm_max, wpm_consistency,
            total_pause_count, total_pause_duration, avg_pause_duration, longest_pause_duration, pause_frequency_per_minute,
            filler_count, filler_frequency_per_minute, filler_words, filler_zones,
            repetition_count, repetition_frequency, repeated_words,
            pitch_range_hz, pitch_min_hz, pitch_max_hz, pitch_average_hz, pitch_std_deviation, is_monotone,
            volume_db_average, volume_db_min, volume_db_max, volume_consistency, has_low_volume_sections, has_high_volume_sections,
            energy_score_overall, energy_level, energy_consistency, engagement_level,
            voice_quality, breathiness_level, nasality_level, hoarseness_level,
            articulation_score, diction_clarity, vowel_elongation_detected, consonant_clarity,
            speed_timeline, pitch_timeline, volume_timeline, energy_timeline,
            raw_metrics_json, has_warnings, warnings, recommendations,
            status
        ) VALUES (
            :uuid, :analysis_id, :recording_id, :user_id,
            :voice_score, :speed_score, :pause_score, :tone_score, :volume_score, :energy_score, :clarity_score,
            :words_per_minute, :wpm_min, :wpm_max, :wpm_consistency,
            :total_pause_count, :total_pause_duration, :avg_pause_duration, :longest_pause_duration, :pause_frequency_per_minute,
            :filler_count, :filler_frequency_per_minute, :filler_words, :filler_zones,
            :repetition_count, :repetition_frequency, :repeated_words,
            :pitch_range_hz, :pitch_min_hz, :pitch_max_hz, :pitch_average_hz, :pitch_std_deviation, :is_monotone,
            :volume_db_average, :volume_db_min, :volume_db_max, :volume_consistency, :has_low_volume_sections, :has_high_volume_sections,
            :energy_score_overall, :energy_level, :energy_consistency, :engagement_level,
            :voice_quality, :breathiness_level, :nasality_level, :hoarseness_level,
            :articulation_score, :diction_clarity, :vowel_elongation_detected, :consonant_clarity,
            :speed_timeline, :pitch_timeline, :volume_timeline, :energy_timeline,
            :raw_metrics_json, :has_warnings, :warnings, :recommendations,
            :status
        )";

        $stmt = $this->db->prepare($sql);
        $this->bindVoiceMetricsValues($stmt, $data, $uuid);
        $stmt->execute();

        return $this->findById((int)$this->db->lastInsertId());
    }

    /**
     * Busca métricas de voz por ID
     */
    public function findById(int $id): ?VoiceMetrics {
        $stmt = $this->db->prepare("SELECT * FROM voice_metrics WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $data = $stmt->fetch();
        
        return $data ? new VoiceMetrics($data) : null;
    }

    /**
     * Busca métricas de voz por analysis_id
     */
    public function findByAnalysisId(int $analysisId): ?VoiceMetrics {
        $stmt = $this->db->prepare("SELECT * FROM voice_metrics WHERE analysis_id = :analysis_id LIMIT 1");
        $stmt->execute(['analysis_id' => $analysisId]);
        $data = $stmt->fetch();
        
        return $data ? new VoiceMetrics($data) : null;
    }

    /**
     * Busca métricas de voz por recording_id
     */
    public function findByRecordingId(int $recordingId): ?VoiceMetrics {
        $stmt = $this->db->prepare("SELECT * FROM voice_metrics WHERE recording_id = :recording_id LIMIT 1");
        $stmt->execute(['recording_id' => $recordingId]);
        $data = $stmt->fetch();
        
        return $data ? new VoiceMetrics($data) : null;
    }

    /**
     * Busca todas las métricas de un usuario con paginación
     */
    public function findByUser(int $userId, int $limit = 20, int $offset = 0): array {
        $stmt = $this->db->prepare("
            SELECT * FROM voice_metrics 
            WHERE user_id = :user_id 
            ORDER BY created_at DESC 
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $metrics = [];
        while ($row = $stmt->fetch()) {
            $metrics[] = new VoiceMetrics($row);
        }
        
        return $metrics;
    }

    /**
     * Busca métricas de voz procesadas satisfactoriamente
     */
    public function findCompleted(int $userId, int $limit = 10): array {
        $stmt = $this->db->prepare("
            SELECT * FROM voice_metrics 
            WHERE user_id = :user_id AND status = 'completed'
            ORDER BY created_at DESC 
            LIMIT :limit
        ");
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        $metrics = [];
        while ($row = $stmt->fetch()) {
            $metrics[] = new VoiceMetrics($row);
        }
        
        return $metrics;
    }

    /**
     * Busca estadísticas semanales de un usuario
     */
    public function getWeeklyStats(int $userId): array {
        $stmt = $this->db->prepare("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as sessions_count,
                AVG(voice_score) as avg_voice_score,
                AVG(speed_score) as avg_speed_score,
                AVG(tone_score) as avg_tone_score,
                AVG(volume_score) as avg_volume_score,
                AVG(energy_score) as avg_energy_score,
                AVG(words_per_minute) as avg_wpm,
                AVG(filler_frequency_per_minute) as avg_filler_freq
            FROM voice_metrics
            WHERE user_id = :user_id 
                AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                AND status = 'completed'
            GROUP BY DATE(created_at)
            ORDER BY date DESC
        ");
        $stmt->execute(['user_id' => $userId]);
        
        return $stmt->fetchAll() ?? [];
    }

    /**
     * Busca estadísticas mensuales
     */
    public function getMonthlyStats(int $userId): array {
        $stmt = $this->db->prepare("
            SELECT 
                DATE_FORMAT(created_at, '%Y-%m') as month,
                COUNT(*) as sessions_count,
                AVG(voice_score) as avg_voice_score,
                AVG(speed_score) as avg_speed_score,
                AVG(tone_score) as avg_tone_score,
                AVG(volume_score) as avg_volume_score,
                AVG(energy_score) as avg_energy_score
            FROM voice_metrics
            WHERE user_id = :user_id AND status = 'completed'
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY month DESC
            LIMIT 12
        ");
        $stmt->execute(['user_id' => $userId]);
        
        return $stmt->fetchAll() ?? [];
    }

    /**
     * Busca usuarios con bajo desempeño para intervención
     */
    public function findLowPerformers(int $threshold = 60, int $limit = 50): array {
        $stmt = $this->db->prepare("
            SELECT DISTINCT vm.user_id, 
                   u.name, u.email,
                   AVG(vm.voice_score) as avg_voice_score
            FROM voice_metrics vm
            JOIN users u ON vm.user_id = u.id
            WHERE vm.status = 'completed'
                AND vm.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY vm.user_id
            HAVING AVG(vm.voice_score) < :threshold
            LIMIT :limit
        ");
        $stmt->bindValue(':threshold', $threshold, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll() ?? [];
    }

    /**
     * Actualiza métricas de voz
     */
    public function update(int $id, array $data): bool {
        $fields = [];
        $values = ['id' => $id];

        foreach ($data as $key => $value) {
            if (in_array($key, ['uuid', 'id'])) continue;
            
            $fields[] = "$key = :$key";
            $values[$key] = $value;
        }

        if (empty($fields)) return true;

        $sql = "UPDATE voice_metrics SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($values);
    }

    /**
     * Marca métricas como completadas
     */
    public function markCompleted(int $id, array $metrics): bool {
        $sql = "UPDATE voice_metrics 
                SET status = 'completed',
                    processed_at = NOW(),
                    voice_score = :voice_score,
                    speed_score = :speed_score,
                    pause_score = :pause_score,
                    tone_score = :tone_score,
                    volume_score = :volume_score,
                    energy_score = :energy_score,
                    clarity_score = :clarity_score,
                    words_per_minute = :wpm,
                    filler_count = :filler_count,
                    filler_frequency_per_minute = :filler_frequency,
                    filler_words = :filler_words,
                    repetition_count = :repetition_count,
                    pitch_range_hz = :pitch_range,
                    pitch_min_hz = :pitch_min,
                    pitch_max_hz = :pitch_max,
                    pitch_average_hz = :pitch_avg,
                    volume_db_average = :volume_db,
                    warnings = :warnings,
                    recommendations = :recommendations
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute([
            'id' => $id,
            'voice_score' => (int)($metrics['voice_score'] ?? 0),
            'speed_score' => (int)($metrics['speed_score'] ?? 0),
            'pause_score' => (int)($metrics['pause_score'] ?? 0),
            'tone_score' => (int)($metrics['tone_score'] ?? 0),
            'volume_score' => (int)($metrics['volume_score'] ?? 0),
            'energy_score' => (int)($metrics['energy_score'] ?? 0),
            'clarity_score' => (int)($metrics['clarity_score'] ?? 0),
            'wpm' => (float)($metrics['words_per_minute'] ?? 0),
            'filler_count' => (int)($metrics['filler_count'] ?? 0),
            'filler_frequency' => (float)($metrics['filler_frequency_per_minute'] ?? 0),
            'filler_words' => json_encode($metrics['filler_words'] ?? []),
            'repetition_count' => (int)($metrics['repetition_count'] ?? 0),
            'pitch_range' => (float)($metrics['pitch_range_hz'] ?? 0),
            'pitch_min' => (float)($metrics['pitch_min_hz'] ?? 0),
            'pitch_max' => (float)($metrics['pitch_max_hz'] ?? 0),
            'pitch_avg' => (float)($metrics['pitch_average_hz'] ?? 0),
            'volume_db' => (float)($metrics['volume_db_average'] ?? 0),
            'warnings' => json_encode($metrics['warnings'] ?? []),
            'recommendations' => json_encode($metrics['recommendations'] ?? []),
        ]);
    }

    /**
     * Marca como fallida
     */
    public function markFailed(int $id, string $errorMessage): bool {
        $sql = "UPDATE voice_metrics 
                SET status = 'failed', 
                    error_message = :error,
                    processed_at = NOW()
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id, 'error' => $errorMessage]);
    }

    /**
     * Obtiene el promedio histórico de un usuario (para baseline)
     */
    public function getUserAverage(int $userId): array {
        $stmt = $this->db->prepare("
            SELECT 
                AVG(words_per_minute) as avg_wpm,
                AVG(avg_pause_duration) as avg_pause,
                AVG(filler_frequency_per_minute) as avg_filler_frequency,
                AVG(pitch_average_hz) as avg_pitch_hz,
                AVG(volume_db_average) as avg_volume_db,
                AVG(energy_score_overall) as avg_energy_level,
                COUNT(*) as total_sessions
            FROM voice_metrics
            WHERE user_id = :user_id AND status = 'completed'
        ");
        $stmt->execute(['user_id' => $userId]);
        
        return $stmt->fetch() ?? [];
    }

    /**
     * Vincula binding values al statement
     */
    private function bindVoiceMetricsValues(PDOStatement $stmt, array $data, string $uuid): void {
        $defaults = [
            'voice_score' => 0, 'speed_score' => 0, 'pause_score' => 0, 'tone_score' => 0,
            'volume_score' => 0, 'energy_score' => 0, 'clarity_score' => 0,
            'words_per_minute' => 0, 'wpm_min' => 0, 'wpm_max' => 0, 'wpm_consistency' => 0,
            'total_pause_count' => 0, 'total_pause_duration' => 0, 'avg_pause_duration' => 0,
            'longest_pause_duration' => 0, 'pause_frequency_per_minute' => 0,
            'filler_count' => 0, 'filler_frequency_per_minute' => 0, 'filler_words' => '{}', 'filler_zones' => '{}',
            'repetition_count' => 0, 'repetition_frequency' => 0, 'repeated_words' => '{}',
            'pitch_range_hz' => 0, 'pitch_min_hz' => 0, 'pitch_max_hz' => 0, 'pitch_average_hz' => 0,
            'pitch_std_deviation' => 0, 'is_monotone' => 0,
            'volume_db_average' => 0, 'volume_db_min' => 0, 'volume_db_max' => 0, 'volume_consistency' => 0,
            'has_low_volume_sections' => 0, 'has_high_volume_sections' => 0,
            'energy_score_overall' => 0, 'energy_level' => 'media', 'energy_consistency' => 0, 'engagement_level' => 'medio',
            'voice_quality' => 'aceptable', 'breathiness_level' => 0, 'nasality_level' => 0, 'hoarseness_level' => 0,
            'articulation_score' => 0, 'diction_clarity' => 0, 'vowel_elongation_detected' => 0, 'consonant_clarity' => 0,
            'speed_timeline' => '[]', 'pitch_timeline' => '[]', 'volume_timeline' => '[]', 'energy_timeline' => '[]',
            'raw_metrics_json' => null, 'has_warnings' => 0, 'warnings' => '[]', 'recommendations' => '[]',
            'status' => 'processing',
        ];

        $values = array_merge($defaults, $data);
        $values['uuid'] = $uuid;

        foreach ($values as $key => $value) {
            $stmt->bindValue(":$key", $value);
        }
    }
}
