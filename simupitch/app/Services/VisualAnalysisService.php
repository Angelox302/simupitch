<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\DTOs\VisualMetricsDTO;
use App\Models\VisualMetrics;
use App\Repositories\VisualMetricsRepository;

/**
 * VisualAnalysisService
 * 
 * Orchestrates visual analysis pipeline
 */
class VisualAnalysisService
{
    private VisualMetricsRepository $repository;
    private Database $db;

    public function __construct()
    {
        $this->repository = new VisualMetricsRepository();
        $this->db = Database::getInstance();
    }

    /**
     * Process visual metrics from frontend
     */
    public function processVisualMetrics(VisualMetricsDTO $dto): VisualMetrics
    {
        // Calculate all scores
        $gazeScore = $this->calculateGazeScore($dto);
        $postureScore = $this->calculatePostureScore($dto);
        $gestureScore = $this->calculateGestureScore($dto);
        $overallScore = $this->calculateOverallScore($gazeScore, $postureScore, $gestureScore);

        // Generate warnings
        $warnings = $this->generateWarnings($dto, $gazeScore, $postureScore, $gestureScore);

        // Generate recommendations
        $recommendations = $this->generateRecommendations($warnings);

        // Prepare data for storage
        $data = [
            'analysis_id' => $dto->analysis_id,
            'user_id' => $dto->user_id,
            'gaze_score' => $gazeScore,
            'posture_score' => $postureScore,
            'gesture_score' => $gestureScore,
            'overall_visual_score' => $overallScore,
            'eye_contact_percentage' => $dto->metrics->eye_contact_percentage,
            'gaze_direction_x' => $dto->metrics->gaze_direction_x,
            'gaze_direction_y' => $dto->metrics->gaze_direction_y,
            'gaze_direction_z' => $dto->metrics->gaze_direction_z,
            'gaze_shifts_per_second' => $dto->metrics->gaze_shifts_per_second,
            'downward_gaze_count' => $dto->metrics->downward_gaze_count,
            'downward_gaze_duration' => $dto->metrics->downward_gaze_duration,
            'downward_gaze_percentage' => $dto->metrics->downward_gaze_percentage,
            'lateral_gaze_count' => $dto->metrics->lateral_gaze_count,
            'left_gaze_count' => $dto->metrics->left_gaze_count,
            'right_gaze_count' => $dto->metrics->right_gaze_count,
            'head_movements_total' => $dto->metrics->head_movements_total,
            'head_movements_per_second' => $dto->metrics->head_movements_per_second,
            'excessive_movement_episodes' => $dto->metrics->excessive_movement_episodes,
            'head_stability_score' => $dto->metrics->head_stability_score,
            'spine_angle' => $dto->metrics->spine_angle,
            'shoulder_alignment' => $dto->metrics->shoulder_alignment,
            'head_position_forward' => $dto->metrics->head_position_forward,
            'slouching_time' => $dto->metrics->slouching_time,
            'gesture_count' => $dto->metrics->gesture_count,
            'gestures_per_minute' => $dto->metrics->gestures_per_minute,
            'illustrator_count' => $dto->metrics->illustrator_count,
            'emblematic_count' => $dto->metrics->emblematic_count,
            'adaptator_count' => $dto->metrics->adaptator_count,
            'nervous_gestures_count' => $dto->metrics->nervous_gestures_count,
            'note_reading_probability' => $dto->metrics->note_reading_probability,
            'note_check_count' => $dto->metrics->note_check_count,
            'notes_detected' => $dto->metrics->notes_detected ? 1 : 0,
            'gaze_timeline' => json_encode($dto->metrics->gaze_timeline),
            'head_movement_timeline' => json_encode($dto->metrics->head_movement_timeline),
            'gesture_timeline' => json_encode($dto->metrics->gesture_timeline),
            'posture_timeline' => json_encode($dto->metrics->posture_timeline),
            'warnings' => json_encode($warnings),
            'recommendations' => json_encode($recommendations),
            'status' => 'completed',
            'processing_time' => 0
        ];

        return $this->repository->create($data);
    }

    /**
     * Calculate gaze score (0-100)
     * Based on eye contact percentage
     */
    private function calculateGazeScore(VisualMetricsDTO $dto): float
    {
        $eyeContact = $dto->metrics->eye_contact_percentage;
        
        // Ideal range: 70-85%
        if ($eyeContact >= 70 && $eyeContact <= 85) {
            return 100.0;
        }
        
        // Good range: 60-90%
        if ($eyeContact >= 60 && $eyeContact <= 90) {
            return 90.0;
        }
        
        // Acceptable range: 40-95%
        if ($eyeContact >= 40 && $eyeContact <= 95) {
            return 70.0;
        }
        
        // Poor: 20-40% or 95%+
        if ($eyeContact >= 20 && $eyeContact <= 40) {
            return 50.0;
        }
        
        // Very poor: < 20%
        return max(0, $eyeContact * 5); // 0% contact = 0 score
    }

    /**
     * Calculate posture score (0-100)
     * Based on spine angle and shoulder alignment
     */
    private function calculatePostureScore(VisualMetricsDTO $dto): float
    {
        $spineAngle = $dto->metrics->spine_angle;
        $shoulderAlignment = $dto->metrics->shoulder_alignment;

        // Score based on spine angle (ideal: < 10 degrees)
        $spineScore = match(true) {
            $spineAngle < 10 => 100.0,
            $spineAngle < 15 => 90.0,
            $spineAngle < 25 => 70.0,
            $spineAngle < 35 => 50.0,
            default => max(0, 100 - ($spineAngle * 2))
        };

        // Score based on shoulder alignment (ideal: 0.85+)
        $shoulderScore = match(true) {
            $shoulderAlignment > 0.9 => 100.0,
            $shoulderAlignment > 0.8 => 90.0,
            $shoulderAlignment > 0.7 => 75.0,
            $shoulderAlignment > 0.5 => 60.0,
            default => $shoulderAlignment * 100
        };

        // Weighted average: 60% spine, 40% shoulders
        return ($spineScore * 0.6) + ($shoulderScore * 0.4);
    }

    /**
     * Calculate gesture score (0-100)
     * Based on gesture frequency and types
     */
    private function calculateGestureScore(VisualMetricsDTO $dto): float
    {
        $gestureCount = $dto->metrics->gesture_count;
        $nervousGestures = $dto->metrics->nervous_gestures_count;
        $gesturesPerMin = $dto->metrics->gestures_per_minute;

        // Ideal range: 8-12 gestures per minute
        if ($gesturesPerMin >= 8 && $gesturesPerMin <= 12) {
            $frequencyScore = 100.0;
        } elseif ($gesturesPerMin >= 6 && $gesturesPerMin <= 14) {
            $frequencyScore = 85.0;
        } elseif ($gesturesPerMin >= 4 && $gesturesPerMin <= 16) {
            $frequencyScore = 70.0;
        } elseif ($gesturesPerMin >= 2 && $gesturesPerMin <= 18) {
            $frequencyScore = 55.0;
        } else {
            $frequencyScore = max(0, 100 - (abs($gesturesPerMin - 10) * 5));
        }

        // Nervous gesture penalty
        $nervousRatio = $gestureCount > 0 ? $nervousGestures / $gestureCount : 0;
        $qualityScore = 100 - ($nervousRatio * 50); // Max 50 point penalty

        // Combined score: 60% frequency, 40% quality
        return ($frequencyScore * 0.6) + ($qualityScore * 0.4);
    }

    /**
     * Calculate overall visual score (0-100)
     * Weighted average of gaze, posture, and gesture
     */
    private function calculateOverallScore(float $gaze, float $posture, float $gesture): float
    {
        // Weights: gaze 40%, posture 35%, gesture 25%
        return round(
            ($gaze * 0.40) + 
            ($posture * 0.35) + 
            ($gesture * 0.25),
            2
        );
    }

    /**
     * Generate warnings based on metrics
     */
    private function generateWarnings(VisualMetricsDTO $dto, float $gazeScore, float $postureScore, float $gestureScore): array
    {
        $warnings = [];
        $metrics = $dto->metrics;

        // Eye contact warnings
        if ($dto->metrics->eye_contact_percentage < 40) {
            $warnings[] = [
                'id' => 'contacto_visual_bajo',
                'severity' => 'alta',
                'message' => 'Contacto visual muy bajo. Intenta mirar a la cámara más frecuentemente.'
            ];
        } elseif ($dto->metrics->eye_contact_percentage < 50) {
            $warnings[] = [
                'id' => 'contacto_visual_deficiente',
                'severity' => 'media',
                'message' => 'Contacto visual deficiente. Mantén mayor contacto visual.'
            ];
        }

        // Downward gaze warnings
        if ($metrics->downward_gaze_count > 10) {
            $warnings[] = [
                'id' => 'mirada_abajo_excesiva',
                'severity' => 'media',
                'message' => 'Miradas hacia abajo excesivas. ¿Estás leyendo notas?'
            ];
        }

        // Lateral gaze warnings
        if ($metrics->lateral_gaze_count > 8) {
            $warnings[] = [
                'id' => 'mirada_lateral_excesiva',
                'severity' => 'media',
                'message' => 'Demasiadas miradas laterales. Mantén focus en la cámara.'
            ];
        }

        // Head movement warnings
        if ($metrics->head_movements_per_second > 3) {
            $warnings[] = [
                'id' => 'movimiento_cabeza_excesivo',
                'severity' => 'media',
                'message' => 'Movimiento de cabeza muy frecuente. Intenta mantener la cabeza más estable.'
            ];
        }

        // Posture warnings
        if ($metrics->spine_angle > 25) {
            $warnings[] = [
                'id' => 'postura_deficiente',
                'severity' => 'media',
                'message' => 'Postura encorvada detectada. Mantén la espalda recta.'
            ];
        }

        if ($metrics->shoulder_alignment < 0.7) {
            $warnings[] = [
                'id' => 'hombros_desalineados',
                'severity' => 'baja',
                'message' => 'Hombros desalineados. Intenta mantenerlos simétricos.'
            ];
        }

        // Gesture warnings
        if ($gestureScore < 50) {
            if ($metrics->nervous_gestures_count > 5) {
                $warnings[] = [
                    'id' => 'gestos_nerviosos',
                    'severity' => 'media',
                    'message' => 'Muchos gestos nerviosos detectados. Intenta relajarte.'
                ];
            } elseif ($metrics->gesture_count < 3) {
                $warnings[] = [
                    'id' => 'pocos_gestos',
                    'severity' => 'baja',
                    'message' => 'Muy pocos gestos. Usa gestos para énfasis y claridad.'
                ];
            }
        }

        // Note reading warnings
        if ($metrics->notes_detected || $metrics->note_reading_probability > 0.7) {
            $warnings[] = [
                'id' => 'posible_lectura_notas',
                'severity' => 'alta',
                'message' => 'Se detectó posible lectura de notas. El discurso debe ser más natural.'
            ];
        }

        // Slouching warnings
        if ($metrics->slouching_time > 5) {
            $warnings[] = [
                'id' => 'encorvamiento_prolongado',
                'severity' => 'baja',
                'message' => 'Detectamos períodos prolongados de encorvamiento. Mantén buena postura.'
            ];
        }

        return $warnings;
    }

    /**
     * Generate recommendations based on warnings
     */
    private function generateRecommendations(array $warnings): array
    {
        $recommendations = [];
        $warningIds = array_column($warnings, 'id');

        // Eye contact recommendations
        if (in_array('contacto_visual_bajo', $warningIds)) {
            $recommendations[] = [
                'priority' => 'muy_alta',
                'category' => 'gaze',
                'text' => 'Practica manteniendo contacto visual directo con la cámara. El contacto visual establece conexión con tu audiencia.',
                'exercise' => 'contacto-visual-directo'
            ];
        }

        // Note reading recommendations
        if (in_array('posible_lectura_notas', $warningIds)) {
            $recommendations[] = [
                'priority' => 'muy_alta',
                'category' => 'gaze',
                'text' => 'Memoriza mejor tu discurso o practica con notas disimuladas. Los presentadores profesionales se sienten libres de sus notas.',
                'exercise' => 'memorizacion-discurso'
            ];
        }

        // Head movement recommendations
        if (in_array('movimiento_cabeza_excesivo', $warningIds)) {
            $recommendations[] = [
                'priority' => 'alta',
                'category' => 'posture',
                'text' => 'Practica estabilidad de cabeza. Mueve solo cuando sea necesario para énfasis.',
                'exercise' => 'estabilidad-cabeza'
            ];
        }

        // Posture recommendations
        if (in_array('postura_deficiente', $warningIds) || in_array('encorvamiento_prolongado', $warningIds)) {
            $recommendations[] = [
                'priority' => 'alta',
                'category' => 'posture',
                'text' => 'Mejora tu postura. Siéntate erguido con los hombros hacia atrás. Esto proyecta confianza.',
                'exercise' => 'postura-erguida'
            ];
        }

        // Gesture recommendations
        if (in_array('gestos_nerviosos', $warningIds)) {
            $recommendations[] = [
                'priority' => 'media',
                'category' => 'gesture',
                'text' => 'Reduce gestos nerviosos. Mantén las manos en posición neutral cuando no las uses para énfasis.',
                'exercise' => 'control-gestos-nerviosos'
            ];
        }

        if (in_array('pocos_gestos', $warningIds)) {
            $recommendations[] = [
                'priority' => 'media',
                'category' => 'gesture',
                'text' => 'Usa más gestos para ilustrar tus puntos. Los gestos ayudan a clarificar y captar atención.',
                'exercise' => 'gestos-ilustradores'
            ];
        }

        return $recommendations;
    }

    /**
     * Get user's visual metrics history
     */
    public function getUserMetrics(int $userId, int $limit = 10): array
    {
        return $this->repository->findByUser($userId, $limit);
    }

    /**
     * Get weekly visual stats
     */
    public function getWeeklyStats(int $userId): array
    {
        return $this->repository->getWeeklyStats($userId);
    }

    /**
     * Get monthly visual stats
     */
    public function getMonthlyStats(int $userId): array
    {
        return $this->repository->getMonthlyStats($userId);
    }

    /**
     * Get user visual baseline
     */
    public function getUserBaseline(int $userId): array
    {
        return $this->repository->getUserAverage($userId);
    }

    /**
     * Find users needing eye contact improvement
     */
    public function findLowEyeContactUsers(int $threshold = 50): array
    {
        return $this->repository->findLowEyeContactUsers($threshold);
    }

    /**
     * Find users with poor posture
     */
    public function findPoorPostureUsers(int $threshold = 50): array
    {
        return $this->repository->findPoorPostureUsers($threshold);
    }
}
