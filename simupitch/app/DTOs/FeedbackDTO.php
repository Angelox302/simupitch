<?php

namespace App\DTOs;

/**
 * FeedbackDTO
 * 
 * Data Transfer Objects para transferencia de feedback entre frontend y backend
 */

/**
 * FeedbackRequestDTO
 * 
 * DTO para recibir solicitud de feedback desde el frontend
 * Contiene IDs y referencias a métricas ya procesadas
 */
class FeedbackRequestDTO
{
    public int $analysis_id;
    public int $user_id;
    public string $practice_type;  // 'pitch', 'presentation', 'speech', 'interview'

    public function __construct(
        int $analysis_id,
        int $user_id,
        string $practice_type
    ) {
        $this->analysis_id = $analysis_id;
        $this->user_id = $user_id;
        $this->practice_type = $practice_type;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            analysis_id: $data['analysis_id'] ?? 0,
            user_id: $data['user_id'] ?? 0,
            practice_type: $data['practice_type'] ?? 'pitch'
        );
    }

    public function toArray(): array
    {
        return [
            'analysis_id' => $this->analysis_id,
            'user_id' => $this->user_id,
            'practice_type' => $this->practice_type
        ];
    }
}

/**
 * Strength DTO - Una fortaleza detectada
 */
class StrengthDTO
{
    public string $category;      // 'voice', 'visual', 'content'
    public string $title;         // Título de la fortaleza
    public string $description;   // Descripción detallada
    public float $confidence;     // Confianza 0-1
    public string $metric_source; // Métrica de origen

    public function __construct(
        string $category,
        string $title,
        string $description,
        float $confidence = 0.8,
        string $metric_source = ''
    ) {
        $this->category = $category;
        $this->title = $title;
        $this->description = $description;
        $this->confidence = min(1.0, max(0.0, $confidence));
        $this->metric_source = $metric_source;
    }

    public function toArray(): array
    {
        return [
            'category' => $this->category,
            'title' => $this->title,
            'description' => $this->description,
            'confidence' => round($this->confidence, 2),
            'metric_source' => $this->metric_source
        ];
    }
}

/**
 * Improvement DTO - Una área de mejora
 */
class ImprovementDTO
{
    public string $category;       // 'voice', 'visual', 'content'
    public string $title;          // Título del área de mejora
    public string $description;    // Descripción del problema
    public float $severity;        // 1-5 (1=leve, 5=crítico)
    public string $metric_source;  // Métrica de origen
    public float $current_value;   // Valor actual
    public float $target_value;    // Valor objetivo

    public function __construct(
        string $category,
        string $title,
        string $description,
        float $severity = 3,
        string $metric_source = '',
        float $current_value = 0,
        float $target_value = 100
    ) {
        $this->category = $category;
        $this->title = $title;
        $this->description = $description;
        $this->severity = min(5, max(1, $severity));
        $this->metric_source = $metric_source;
        $this->current_value = $current_value;
        $this->target_value = $target_value;
    }

    public function getSeverityLabel(): string
    {
        return match ((int)$this->severity) {
            1 => 'Leve',
            2 => 'Ligera',
            3 => 'Moderada',
            4 => 'Importante',
            5 => 'Crítica',
            default => 'Desconocida'
        };
    }

    public function toArray(): array
    {
        return [
            'category' => $this->category,
            'title' => $this->title,
            'description' => $this->description,
            'severity' => (int)$this->severity,
            'severity_label' => $this->getSeverityLabel(),
            'metric_source' => $this->metric_source,
            'current_value' => round($this->current_value, 2),
            'target_value' => round($this->target_value, 2)
        ];
    }
}

/**
 * RecommendationDTO - Una recomendación personalizada
 */
class RecommendationDTO
{
    public string $priority;       // 'muy_alta', 'alta', 'media', 'baja'
    public string $category;       // 'voice', 'visual', 'content'
    public string $title;          // Título de la recomendación
    public string $description;    // Texto descriptivo
    public string $action;         // Acción concreta a realizar
    public array $relatedImprovements; // IDs de mejoras relacionadas

    public function __construct(
        string $priority,
        string $category,
        string $title,
        string $description,
        string $action = '',
        array $relatedImprovements = []
    ) {
        $this->priority = $priority;
        $this->category = $category;
        $this->title = $title;
        $this->description = $description;
        $this->action = $action;
        $this->relatedImprovements = $relatedImprovements;
    }

    public function getPriorityEmoji(): string
    {
        return match ($this->priority) {
            'muy_alta' => '🔴',
            'alta' => '🟠',
            'media' => '🟡',
            'baja' => '🟢',
            default => '⚪'
        };
    }

    public function toArray(): array
    {
        return [
            'priority' => $this->priority,
            'priority_emoji' => $this->getPriorityEmoji(),
            'category' => $this->category,
            'title' => $this->title,
            'description' => $this->description,
            'action' => $this->action,
            'related_improvements' => $this->relatedImprovements
        ];
    }
}

/**
 * ExerciseDTO - Un ejercicio personalizado
 */
class ExerciseDTO
{
    public string $id;             // ID único del ejercicio
    public string $title;          // Nombre del ejercicio
    public string $description;    // Descripción
    public string $category;       // 'voice', 'visual', 'content', 'general'
    public string $difficulty;     // 'principiante', 'intermedio', 'avanzado'
    public int $duration_minutes;  // Duración estimada en minutos
    public string $instructions;   // Instrucciones paso a paso
    public array $benefits;        // Beneficios del ejercicio
    public string $videoUrl;       // URL a video de demostración (opcional)

    public function __construct(
        string $id,
        string $title,
        string $description,
        string $category,
        string $difficulty = 'principiante',
        int $duration_minutes = 10,
        string $instructions = '',
        array $benefits = [],
        string $videoUrl = ''
    ) {
        $this->id = $id;
        $this->title = $title;
        $this->description = $description;
        $this->category = $category;
        $this->difficulty = $difficulty;
        $this->duration_minutes = $duration_minutes;
        $this->instructions = $instructions;
        $this->benefits = $benefits;
        $this->videoUrl = $videoUrl;
    }

    public function getDifficultyEmoji(): string
    {
        return match ($this->difficulty) {
            'principiante' => '⭐',
            'intermedio' => '⭐⭐',
            'avanzado' => '⭐⭐⭐',
            default => '⭐'
        };
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'difficulty' => $this->difficulty,
            'difficulty_emoji' => $this->getDifficultyEmoji(),
            'duration_minutes' => $this->duration_minutes,
            'instructions' => $this->instructions,
            'benefits' => $this->benefits,
            'video_url' => $this->videoUrl
        ];
    }
}

/**
 * FeedbackDTO - DTO completo de retroalimentación
 */
class FeedbackDTO
{
    public int $analysis_id;
    public int $user_id;
    public string $practice_type;

    public float $overall_score;
    public float $voice_impact;
    public float $visual_impact;
    public float $content_impact;

    public array $strengths;           // Array de StrengthDTO
    public array $improvements;        // Array de ImprovementDTO
    public array $recommendations;     // Array de RecommendationDTO
    public array $exercises;           // Array de ExerciseDTO

    public string $executive_summary;
    public string $motivational_message;
    public string $progress_indicator; // 'excelente', 'muy_bueno', 'bueno', 'necesita_mejora'
    public float $confidence_score;
    public float $improvement_vs_last;
    public string $trend;              // 'mejorando', 'estable', 'decayendo'
    public string $primary_focus_area;
    public string $secondary_focus_area;

    public function __construct(
        int $analysis_id,
        int $user_id,
        string $practice_type,
        float $overall_score = 0,
        float $voice_impact = 0,
        float $visual_impact = 0,
        float $content_impact = 0
    ) {
        $this->analysis_id = $analysis_id;
        $this->user_id = $user_id;
        $this->practice_type = $practice_type;
        $this->overall_score = $overall_score;
        $this->voice_impact = $voice_impact;
        $this->visual_impact = $visual_impact;
        $this->content_impact = $content_impact;
        $this->strengths = [];
        $this->improvements = [];
        $this->recommendations = [];
        $this->exercises = [];
        $this->executive_summary = '';
        $this->motivational_message = '';
        $this->progress_indicator = 'bueno';
        $this->confidence_score = 0;
        $this->improvement_vs_last = 0;
        $this->trend = 'estable';
        $this->primary_focus_area = '';
        $this->secondary_focus_area = '';
    }

    public function addStrength(StrengthDTO $strength): self
    {
        $this->strengths[] = $strength;
        return $this;
    }

    public function addImprovement(ImprovementDTO $improvement): self
    {
        $this->improvements[] = $improvement;
        return $this;
    }

    public function addRecommendation(RecommendationDTO $recommendation): self
    {
        $this->recommendations[] = $recommendation;
        return $this;
    }

    public function addExercise(ExerciseDTO $exercise): self
    {
        $this->exercises[] = $exercise;
        return $this;
    }

    public function toArray(): array
    {
        return [
            'analysis_id' => $this->analysis_id,
            'user_id' => $this->user_id,
            'practice_type' => $this->practice_type,
            'overall_score' => round($this->overall_score, 1),
            'voice_impact' => round($this->voice_impact, 1),
            'visual_impact' => round($this->visual_impact, 1),
            'content_impact' => round($this->content_impact, 1),
            'strengths' => array_map(fn($s) => $s->toArray(), $this->strengths),
            'improvements' => array_map(fn($i) => $i->toArray(), $this->improvements),
            'recommendations' => array_map(fn($r) => $r->toArray(), $this->recommendations),
            'exercises' => array_map(fn($e) => $e->toArray(), $this->exercises),
            'executive_summary' => $this->executive_summary,
            'motivational_message' => $this->motivational_message,
            'progress_indicator' => $this->progress_indicator,
            'confidence_score' => round($this->confidence_score, 1),
            'improvement_vs_last' => round($this->improvement_vs_last, 1),
            'trend' => $this->trend,
            'primary_focus_area' => $this->primary_focus_area,
            'secondary_focus_area' => $this->secondary_focus_area
        ];
    }

    public static function fromArray(array $data): self
    {
        $dto = new self(
            $data['analysis_id'] ?? 0,
            $data['user_id'] ?? 0,
            $data['practice_type'] ?? 'pitch'
        );

        $dto->overall_score = $data['overall_score'] ?? 0;
        $dto->voice_impact = $data['voice_impact'] ?? 0;
        $dto->visual_impact = $data['visual_impact'] ?? 0;
        $dto->content_impact = $data['content_impact'] ?? 0;
        $dto->executive_summary = $data['executive_summary'] ?? '';
        $dto->motivational_message = $data['motivational_message'] ?? '';
        $dto->progress_indicator = $data['progress_indicator'] ?? 'bueno';
        $dto->confidence_score = $data['confidence_score'] ?? 0;
        $dto->improvement_vs_last = $data['improvement_vs_last'] ?? 0;
        $dto->trend = $data['trend'] ?? 'estable';
        $dto->primary_focus_area = $data['primary_focus_area'] ?? '';
        $dto->secondary_focus_area = $data['secondary_focus_area'] ?? '';

        return $dto;
    }
}
