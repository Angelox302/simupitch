<?php

namespace App\Models;

use App\Core\Model;

/**
 * Feedback Model
 * 
 * Representa la retroalimentación inteligente generada para una sesión de práctica
 * Combina métricas verbales, visuales y tipo de práctica para crear feedback
 * personalizado, motivador y profesional.
 */
class Feedback extends Model
{
    protected $table = 'feedback';

    // Propiedades de identificación
    public int $id;
    public int $analysis_id;
    public int $user_id;
    public string $practice_type; // 'pitch', 'presentation', 'speech', 'interview'

    // Puntuaciones combinadas (0-100)
    public float $overall_score;      // Score combinado final
    public float $voice_impact;        // Impacto de la voz (40% del total)
    public float $visual_impact;       // Impacto visual (40% del total)
    public float $content_impact;      // Impacto del contenido (20% del total)

    // Análisis de fortalezas (JSON)
    public string $strengths_json;     // Array de fortalezas detectadas

    // Análisis de mejoras (JSON)
    public string $improvements_json;  // Array de áreas de mejora

    // Recomendaciones personalizadas (JSON)
    public string $recommendations_json; // Array de recomendaciones contextuales

    // Ejercicios sugeridos (JSON)
    public string $exercises_json;     // Array de ejercicios personalizados

    // Resumen textual
    public string $executive_summary;  // Párrafo motivador de resumen

    // Motivación y progreso
    public float $confidence_score;    // Score de confianza (0-100)
    public string $motivational_message; // Mensaje motivador contextual
    public string $progress_indicator; // "excelente", "muy_bueno", "bueno", "necesita_mejora"

    // Comparación con baseline
    public float $improvement_vs_last;  // % de mejora vs última sesión
    public string $trend;               // "mejorando", "estable", "decayendo"

    // Metadata
    public int $total_recommendations;
    public int $total_exercises;
    public string $primary_focus_area;  // Área principal de enfoque
    public string $secondary_focus_area; // Área secundaria
    public string $status;              // 'draft', 'final', 'archived'

    // Timestamps
    public string $created_at;
    public string $updated_at;

    /**
     * Obtener fortalezas como array
     */
    public function getStrengths(): array
    {
        return json_decode($this->strengths_json, true) ?? [];
    }

    /**
     * Obtener mejoras como array
     */
    public function getImprovements(): array
    {
        return json_decode($this->improvements_json, true) ?? [];
    }

    /**
     * Obtener recomendaciones como array
     */
    public function getRecommendations(): array
    {
        return json_decode($this->recommendations_json, true) ?? [];
    }

    /**
     * Obtener ejercicios como array
     */
    public function getExercises(): array
    {
        return json_decode($this->exercises_json, true) ?? [];
    }

    /**
     * Obtener indicador de progreso con emoji
     */
    public function getProgressEmoji(): string
    {
        return match ($this->progress_indicator) {
            'excelente' => '⭐⭐⭐⭐⭐',
            'muy_bueno' => '⭐⭐⭐⭐',
            'bueno' => '⭐⭐⭐',
            'necesita_mejora' => '⭐⭐',
            default => '⭐'
        };
    }

    /**
     * Determinar si hubo mejora significativa
     */
    public function hasSignificantImprovement(): bool
    {
        return $this->improvement_vs_last >= 10.0;
    }

    /**
     * Determinar si es excelente performance
     */
    public function isExcellent(): bool
    {
        return $this->overall_score >= 85.0;
    }

    /**
     * Determinar si necesita mejora urgente
     */
    public function needsUrgenImprovement(): bool
    {
        return $this->overall_score < 50.0;
    }

    /**
     * Obtener resumen estructurado
     */
    public function getSummary(): array
    {
        return [
            'overall_score' => round($this->overall_score, 1),
            'progress_indicator' => $this->progress_indicator,
            'confidence_score' => round($this->confidence_score, 1),
            'motivation' => $this->motivational_message,
            'strengths_count' => count($this->getStrengths()),
            'improvements_count' => count($this->getImprovements()),
            'recommendations_count' => $this->total_recommendations,
            'exercises_count' => $this->total_exercises,
            'primary_focus' => $this->primary_focus_area,
            'improvement_trend' => $this->trend,
            'last_session_improvement' => round($this->improvement_vs_last, 1) . '%'
        ];
    }

    /**
     * Generar reporte completo (HTML-ready)
     */
    public function getCompleteReport(): array
    {
        return [
            'executive_summary' => $this->executive_summary,
            'overall_score' => round($this->overall_score, 1),
            'scores' => [
                'voice_impact' => round($this->voice_impact, 1),
                'visual_impact' => round($this->visual_impact, 1),
                'content_impact' => round($this->content_impact, 1)
            ],
            'strengths' => $this->getStrengths(),
            'improvements' => $this->getImprovements(),
            'recommendations' => $this->getRecommendations(),
            'exercises' => $this->getExercises(),
            'motivational_message' => $this->motivational_message,
            'confidence' => round($this->confidence_score, 1),
            'progress' => [
                'indicator' => $this->progress_indicator,
                'emoji' => $this->getProgressEmoji(),
                'trend' => $this->trend,
                'improvement' => round($this->improvement_vs_last, 1)
            ]
        ];
    }

    /**
     * Actualizar con nuevos datos
     */
    public function updateFeedback(array $data): void
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    /**
     * Validar que el feedback esté completo
     */
    public function isComplete(): bool
    {
        return !empty($this->strengths_json) &&
               !empty($this->improvements_json) &&
               !empty($this->recommendations_json) &&
               !empty($this->exercises_json) &&
               $this->overall_score > 0;
    }

    /**
     * Obtener categoría de áreas de enfoque
     */
    public function getFocusAreas(): array
    {
        return [
            'primary' => $this->primary_focus_area,
            'secondary' => $this->secondary_focus_area
        ];
    }
}
