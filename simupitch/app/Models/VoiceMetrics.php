<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * VoiceMetrics Model
 * 
 * Representa las métricas detalladas del análisis de comunicación verbal
 * Incluye: velocidad, pausas, muletillas, tono, volumen, energía, claridad
 */
class VoiceMetrics extends Model {
    // Estados de procesamiento
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    // Niveles de energía
    public const ENERGY_LOW = 'baja';
    public const ENERGY_MEDIUM = 'media';
    public const ENERGY_HIGH = 'alta';

    // Niveles de engagement
    public const ENGAGEMENT_LOW = 'bajo';
    public const ENGAGEMENT_MEDIUM = 'medio';
    public const ENGAGEMENT_HIGH = 'alto';

    // Calidad de voz
    public const QUALITY_POOR = 'pobre';
    public const QUALITY_ACCEPTABLE = 'aceptable';
    public const QUALITY_GOOD = 'buena';
    public const QUALITY_EXCELLENT = 'excelente';

    /**
     * Obtiene el grade letter basado en el score de voz
     */
    public function getVoiceGrade(): string {
        return $this->getGradeFromScore((int)$this->voice_score);
    }

    /**
     * Obtiene la calificación de cada métrica
     */
    public function getMetricGrade(string $metric): string {
        $score = match($metric) {
            'speed' => (int)$this->speed_score,
            'pause' => (int)$this->pause_score,
            'tone' => (int)$this->tone_score,
            'volume' => (int)$this->volume_score,
            'energy' => (int)$this->energy_score,
            'clarity' => (int)$this->clarity_score,
            default => 0
        };
        return $this->getGradeFromScore($score);
    }

    /**
     * Convierte un score numérico a calificación letra
     */
    private function getGradeFromScore(int $score): string {
        if ($score >= 90) return 'A+';
        if ($score >= 85) return 'A';
        if ($score >= 80) return 'B+';
        if ($score >= 75) return 'B';
        if ($score >= 70) return 'C+';
        if ($score >= 65) return 'C';
        if ($score >= 60) return 'D';
        return 'F';
    }

    /**
     * Obtiene clase CSS para visualización de score
     */
    public function getScoreClass(int $score): string {
        if ($score >= 80) return 'success';
        if ($score >= 70) return 'info';
        if ($score >= 60) return 'warning';
        return 'danger';
    }

    /**
     * Determina si el usuario tiene buena velocidad de habla
     */
    public function hasGoodSpeed(): bool {
        $wpm = (float)$this->words_per_minute;
        return $wpm >= 120 && $wpm <= 180; // Rango óptimo
    }

    /**
     * Determina si hay exceso de muletillas
     */
    public function hasExcessFillers(): bool {
        return (float)$this->filler_frequency_per_minute > 2.0;
    }

    /**
     * Determina si hay pausas excesivas
     */
    public function hasExcessPauses(): bool {
        return (float)$this->avg_pause_duration > 3.0;
    }

    /**
     * Calcula el rango de pitch en semitonos
     */
    public function getPitchRangeSemitones(): float {
        $min = (float)$this->pitch_min_hz;
        $max = (float)$this->pitch_max_hz;
        
        if ($min <= 0 || $max <= 0) return 0;
        
        // Fórmula: 12 * log2(f2/f1)
        return 12 * log((float)$max / (float)$min, 2);
    }

    /**
     * Obtiene lista de muletillas detectadas
     */
    public function getFillerWordsList(): array {
        try {
            $json = $this->filler_words;
            if (is_string($json)) {
                return json_decode($json, true) ?? [];
            }
            return (array)$json;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Obtiene palabras repetidas
     */
    public function getRepeatedWords(): array {
        try {
            $json = $this->repeated_words;
            if (is_string($json)) {
                return json_decode($json, true) ?? [];
            }
            return (array)$json;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Obtiene warnings/alertas
     */
    public function getWarnings(): array {
        try {
            $json = $this->warnings;
            if (is_string($json)) {
                return json_decode($json, true) ?? [];
            }
            return (array)$json;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Obtiene recomendaciones
     */
    public function getRecommendations(): array {
        try {
            $json = $this->recommendations;
            if (is_string($json)) {
                return json_decode($json, true) ?? [];
            }
            return (array)$json;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Calcula el health score (0-100)
     */
    public function calculateHealthScore(): int {
        $weights = [
            'voice_score' => 0.25,
            'speed_score' => 0.15,
            'pause_score' => 0.15,
            'tone_score' => 0.15,
            'volume_score' => 0.15,
            'energy_score' => 0.10,
            'clarity_score' => 0.05
        ];

        $total = 0;
        foreach ($weights as $metric => $weight) {
            $total += ((int)($this->$metric ?? 0) * $weight);
        }

        return (int)round($total);
    }

    /**
     * Compara con baseline del usuario y calcula mejora
     */
    public function getImprovementVsBaseline(array $baseline): array {
        return [
            'wpm_improvement' => (float)$this->words_per_minute - ($baseline['avg_wpm'] ?? 0),
            'pause_improvement' => (float)$baseline['avg_pause'] - (float)$this->avg_pause_duration,
            'filler_improvement' => (float)$baseline['avg_filler_frequency'] - (float)$this->filler_frequency_per_minute,
            'volume_improvement' => (float)$this->volume_db_average - ($baseline['avg_volume_db'] ?? 0),
            'energy_improvement' => (float)$this->energy_score_overall - ($baseline['avg_energy_level'] ?? 0),
        ];
    }

    /**
     * Genera resumen textual de la métrica para reportes
     */
    public function getSummary(): string {
        $parts = [];

        // Velocidad
        if ($this->hasGoodSpeed()) {
            $parts[] = sprintf(
                'Velocidad de habla óptima: %.0f palabras por minuto (Rango recomendado: 120-180)',
                $this->words_per_minute
            );
        } else if ($this->words_per_minute < 120) {
            $parts[] = sprintf(
                'Velocidad lenta: %.0f WPM. Considera acelerar el ritmo para mantener engagement (Ideal: 120-180)',
                $this->words_per_minute
            );
        } else {
            $parts[] = sprintf(
                'Velocidad rápida: %.0f WPM. Considera reducir un poco el ritmo para mayor claridad (Ideal: 120-180)',
                $this->words_per_minute
            );
        }

        // Muletillas
        if ($this->hasExcessFillers()) {
            $parts[] = sprintf(
                'Se detectaron demasiadas muletillas: %.1f por minuto. Enfócate en eliminarlas.',
                $this->filler_frequency_per_minute
            );
        }

        // Pausas
        if ($this->hasExcessPauses()) {
            $parts[] = sprintf(
                'Las pausas son muy largas (promedio: %.1fs). Intenta pausas más cortas (1-2s) para mantener ritmo.',
                $this->avg_pause_duration
            );
        }

        // Tono
        if ($this->is_monotone) {
            $parts[] = 'Tu voz tiende a ser monótona. Practica variar el tono para mayor impacto.';
        } else {
            $parts[] = sprintf(
                'Buena variación tonal (rango: %.0f semitonos). Esto hace tu presentación más interesante.',
                $this->getPitchRangeSemitones()
            );
        }

        // Volumen
        if ($this->has_low_volume_sections) {
            $parts[] = 'Se detectaron secciones con volumen bajo. Proyecta más tu voz en todo el pitch.';
        }

        // Energía
        $energyMap = [
            self::ENERGY_LOW => 'baja - considera proyectar más energía',
            self::ENERGY_MEDIUM => 'media - está bien, pero puedes mejorar',
            self::ENERGY_HIGH => 'alta - excelente nivel de engagement'
        ];
        $parts[] = sprintf('Energía vocal: %s', $energyMap[$this->energy_level] ?? 'desconocida');

        return implode('. ', $parts) . '.';
    }

    /**
     * Determina el estado de procesamiento
     */
    public function isProcessing(): bool {
        return $this->status === self::STATUS_PROCESSING;
    }

    public function isCompleted(): bool {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isFailed(): bool {
        return $this->status === self::STATUS_FAILED;
    }
}
