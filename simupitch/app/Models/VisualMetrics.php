<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * VisualMetrics Model
 * 
 * Represents visual analysis metrics for a recording session
 * Tracks eye contact, posture, gestures, and head movements
 */
class VisualMetrics extends Model
{
    protected string $table = 'visual_metrics';
    protected array $fillable = [
        'analysis_id',
        'user_id',
        'gaze_score',
        'posture_score',
        'gesture_score',
        'overall_visual_score',
        'eye_contact_percentage',
        'gaze_direction_x',
        'gaze_direction_y',
        'gaze_direction_z',
        'gaze_shifts_per_second',
        'downward_gaze_count',
        'downward_gaze_duration',
        'downward_gaze_percentage',
        'lateral_gaze_count',
        'left_gaze_count',
        'right_gaze_count',
        'head_movements_total',
        'head_movements_per_second',
        'excessive_movement_episodes',
        'head_stability_score',
        'spine_angle',
        'shoulder_alignment',
        'head_position_forward',
        'slouching_time',
        'gesture_count',
        'gestures_per_minute',
        'illustrator_count',
        'emblematic_count',
        'adaptator_count',
        'nervous_gestures_count',
        'note_reading_probability',
        'note_check_count',
        'notes_detected',
        'gaze_timeline',
        'head_movement_timeline',
        'gesture_timeline',
        'posture_timeline',
        'warnings',
        'recommendations',
        'status',
        'processing_time'
    ];

    /**
     * Get visual grade (A-F) from gaze score
     */
    public function getGazeGrade(): string
    {
        $score = (int)$this->gaze_score;
        return match(true) {
            $score >= 90 => 'A',
            $score >= 80 => 'B',
            $score >= 70 => 'C',
            $score >= 60 => 'D',
            $score >= 50 => 'E',
            default => 'F'
        };
    }

    /**
     * Get posture grade
     */
    public function getPostureGrade(): string
    {
        $score = (int)$this->posture_score;
        return match(true) {
            $score >= 90 => 'A',
            $score >= 80 => 'B',
            $score >= 70 => 'C',
            $score >= 60 => 'D',
            $score >= 50 => 'E',
            default => 'F'
        };
    }

    /**
     * Get gesture grade
     */
    public function getGestureGrade(): string
    {
        $score = (int)$this->gesture_score;
        return match(true) {
            $score >= 90 => 'A',
            $score >= 80 => 'B',
            $score >= 70 => 'C',
            $score >= 60 => 'D',
            $score >= 50 => 'E',
            default => 'F'
        };
    }

    /**
     * Get CSS class for score visualization
     */
    public function getScoreClass(string $type = 'overall'): string
    {
        $score = match($type) {
            'gaze' => (int)$this->gaze_score,
            'posture' => (int)$this->posture_score,
            'gesture' => (int)$this->gesture_score,
            default => (int)$this->overall_visual_score
        };

        return match(true) {
            $score >= 80 => 'success',
            $score >= 60 => 'info',
            $score >= 40 => 'warning',
            default => 'danger'
        };
    }

    /**
     * Check if eye contact is good
     */
    public function hasGoodEyeContact(): bool
    {
        return $this->eye_contact_percentage >= 70;
    }

    /**
     * Check if eye contact is poor
     */
    public function hasPoorEyeContact(): bool
    {
        return $this->eye_contact_percentage < 40;
    }

    /**
     * Check if there's excessive note reading
     */
    public function hasExcessiveNoteReading(): bool
    {
        return $this->notes_detected || 
               ($this->note_reading_probability >= 0.7 &&
                $this->downward_gaze_count > 8);
    }

    /**
     * Check if posture is good
     */
    public function hasGoodPosture(): bool
    {
        return $this->spine_angle < 15 && 
               $this->shoulder_alignment > 0.85;
    }

    /**
     * Check for excessive head movement
     */
    public function hasExcessiveHeadMovement(): bool
    {
        return $this->head_movements_per_second > 3 ||
               $this->excessive_movement_episodes > 2;
    }

    /**
     * Check for nervous gestures
     */
    public function hasNervousGestures(): bool
    {
        return $this->nervous_gestures_count > 4 ||
               ($this->gesture_count > 0 && 
                ($this->nervous_gestures_count / $this->gesture_count) > 0.3);
    }

    /**
     * Get eye contact percentage as text
     */
    public function getEyeContactStatus(): string
    {
        $percentage = $this->eye_contact_percentage;
        return match(true) {
            $percentage >= 80 => 'Excelente',
            $percentage >= 70 => 'Bueno',
            $percentage >= 50 => 'Regular',
            $percentage >= 30 => 'Deficiente',
            default => 'Muy deficiente'
        };
    }

    /**
     * Get posture status
     */
    public function getPostureStatus(): string
    {
        $angle = $this->spine_angle;
        return match(true) {
            $angle < 10 => 'Excelente',
            $angle < 15 => 'Buena',
            $angle < 25 => 'Regular',
            $angle < 35 => 'Deficiente',
            default => 'Muy deficiente'
        };
    }

    /**
     * Get gesture evaluation
     */
    public function getGestureEvaluation(): string
    {
        $score = (int)$this->gesture_score;
        return match(true) {
            $score >= 80 => 'Gestos cohesivos y naturales',
            $score >= 60 => 'Gestos adecuados',
            $score >= 40 => 'Algunos gestos nerviosos detectados',
            default => 'Demasiados gestos nerviosos'
        };
    }

    /**
     * Parse warnings JSON
     */
    public function getWarnings(): array
    {
        if (is_string($this->warnings)) {
            return json_decode($this->warnings, true) ?? [];
        }
        return is_array($this->warnings) ? $this->warnings : [];
    }

    /**
     * Parse recommendations JSON
     */
    public function getRecommendations(): array
    {
        if (is_string($this->recommendations)) {
            return json_decode($this->recommendations, true) ?? [];
        }
        return is_array($this->recommendations) ? $this->recommendations : [];
    }

    /**
     * Generate human-readable summary
     */
    public function getSummary(): string
    {
        $summary = "Análisis Visual:\n\n";
        $summary .= "• Contacto Visual: {$this->getEyeContactStatus()} ({$this->eye_contact_percentage}%)\n";
        $summary .= "• Postura: {$this->getPostureStatus()} (ángulo: {$this->spine_angle}°)\n";
        $summary .= "• Gestos: {$this->getGestureEvaluation()} ({$this->gesture_count} gestos totales)\n";
        $summary .= "• Movimiento de Cabeza: " . ($this->hasExcessiveHeadMovement() ? 'Excesivo' : 'Normal') . "\n";
        
        if ($this->hasExcessiveNoteReading()) {
            $summary .= "• ⚠️ Posible Lectura de Notas Detectada\n";
        }

        $summary .= "\nScore General Visual: {$this->overall_visual_score}/100 ({$this->getGazeGrade()})";

        return $summary;
    }

    /**
     * Calculate composite visual health score (0-100)
     * Weighted average of all visual metrics
     */
    public function calculateHealthScore(): float
    {
        $weights = [
            'gaze' => 0.35,
            'posture' => 0.30,
            'gesture' => 0.20,
            'head_stability' => 0.15
        ];

        $gaze_weight = $this->gaze_score * $weights['gaze'];
        $posture_weight = $this->posture_score * $weights['posture'];
        $gesture_weight = $this->gesture_score * $weights['gesture'];
        $stability_weight = ($this->head_stability_score * 100) * $weights['head_stability'];

        return round($gaze_weight + $posture_weight + $gesture_weight + $stability_weight, 2);
    }

    /**
     * Check if analysis is complete
     */
    public function isComplete(): bool
    {
        return $this->status === 'completed' && 
               $this->overall_visual_score > 0 &&
               $this->gaze_score > 0;
    }
}
