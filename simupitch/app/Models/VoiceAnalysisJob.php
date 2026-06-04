<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * VoiceAnalysisJob Model
 * 
 * Representa un job asíncrono en la cola de análisis de voz
 */
class VoiceAnalysisJob extends Model {
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_RETRY = 'retry';

    public function isPending(): bool {
        return $this->status === self::STATUS_PENDING;
    }

    public function isProcessing(): bool {
        return $this->status === self::STATUS_PROCESSING;
    }

    public function isCompleted(): bool {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isFailed(): bool {
        return $this->status === self::STATUS_FAILED;
    }

    public function canRetry(): bool {
        return ((int)$this->attempts < (int)$this->max_attempts);
    }

    public function getMetricsJson(): ?array {
        try {
            $json = $this->voice_metrics_json;
            if (is_string($json)) {
                return json_decode($json, true);
            }
            return (array)$json;
        } catch (\Exception $e) {
            return null;
        }
    }
}
