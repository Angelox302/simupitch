<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Recording extends Model {
    public const STATUS_UPLOADING = 'uploading';
    public const STATUS_UPLOADED = 'uploaded';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_ANALYZED = 'analyzed';
    public const STATUS_ERROR = 'error';

    public function getFormattedSize(): string {
        $bytes = (int) $this->file_size_bytes;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= (1 << (10 * $pow));

        return round($bytes, 2) . ' ' . $units[$pow];
    }

    public function getFormattedDuration(): string {
        $seconds = (int) $this->duration_seconds;
        $minutes = floor($seconds / 60);
        $remainingSeconds = $seconds % 60;
        
        return sprintf('%02d:%02d', $minutes, $remainingSeconds);
    }

    public function isAnalyzed(): bool {
        return $this->status === self::STATUS_ANALYZED;
    }

    public function getStatusLabel(): string {
        return match ($this->status) {
            self::STATUS_UPLOADING => 'Subiendo...',
            self::STATUS_UPLOADED => 'Subido',
            self::STATUS_PROCESSING => 'Procesando Análisis...',
            self::STATUS_ANALYZED => 'Análisis Completo',
            self::STATUS_ERROR => 'Error de Procesamiento',
            default => 'Desconocido',
        };
    }
}
