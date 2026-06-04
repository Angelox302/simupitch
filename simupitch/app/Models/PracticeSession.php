<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class PracticeSession extends Model {
    public const STATUS_CONFIGURED = 'configured';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_ABANDONED = 'abandoned';

    public const TYPE_ELEVATOR = 'elevator';
    public const TYPE_STARTUP = 'startup';
    public const TYPE_ACADEMIC = 'academic';
    public const TYPE_JOB_INTERVIEW = 'job_interview';
    public const TYPE_PRODUCT = 'product';
    public const TYPE_TED_STYLE = 'ted_style';
    public const TYPE_SALES = 'sales';
    public const TYPE_CUSTOM = 'custom';

    public function isCompleted(): bool {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isInProgress(): bool {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function getStatusLabel(): string {
        return match ($this->status) {
            self::STATUS_CONFIGURED => 'Configurada',
            self::STATUS_IN_PROGRESS => 'En Progreso',
            self::STATUS_COMPLETED => 'Completada',
            self::STATUS_ABANDONED => 'Abandonada',
            default => 'Desconocido',
        };
    }

    public function getPitchTypeLabel(): string {
        return match ($this->pitch_type) {
            self::TYPE_ELEVATOR => 'Elevator Pitch',
            self::TYPE_STARTUP => 'Startup Pitch',
            self::TYPE_ACADEMIC => 'Presentación Académica',
            self::TYPE_JOB_INTERVIEW => 'Entrevista de Trabajo',
            self::TYPE_PRODUCT => 'Pitch de Producto',
            self::TYPE_TED_STYLE => 'Estilo TED',
            self::TYPE_SALES => 'Pitch de Ventas',
            self::TYPE_CUSTOM => 'Personalizado',
            default => 'General',
        };
    }

    public function getFormattedDuration(): string {
        $seconds = (int) $this->target_duration;
        $minutes = floor($seconds / 60);
        $remainingSeconds = $seconds % 60;
        
        if ($minutes > 0) {
            return sprintf('%dm %ds', $minutes, $remainingSeconds);
        }
        return sprintf('%ds', $remainingSeconds);
    }
}
