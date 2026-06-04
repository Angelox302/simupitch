<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Analysis extends Model {
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_FAILED = 'failed';

    public function isCompleted(): bool {
        return $this->status === self::STATUS_COMPLETED || $this->status === self::STATUS_PARTIAL;
    }

    public function isPending(): bool {
        return $this->status === self::STATUS_PENDING || $this->status === self::STATUS_PROCESSING;
    }

    public function getScoreGrade(float|int|null $score): string {
        if ($score === null) return 'N/A';
        
        $score = (float) $score;
        if ($score >= 90) return 'A';
        if ($score >= 80) return 'B';
        if ($score >= 70) return 'C';
        if ($score >= 60) return 'D';
        return 'F';
    }

    public function getScoreClass(float|int|null $score): string {
        if ($score === null) return 'secondary';
        
        $score = (float) $score;
        if ($score >= 80) return 'success';
        if ($score >= 60) return 'warning';
        return 'danger';
    }

    public function calculateComposite(): float {
        $vWeight = (float) ($this->voice_weight ?? 0.35);
        $bWeight = (float) ($this->body_weight ?? 0.35);
        $cWeight = (float) ($this->content_weight ?? 0.30);
        
        $vScore = (float) ($this->voice_score ?? 0);
        $bScore = (float) ($this->body_score ?? 0);
        $cScore = (float) ($this->content_score ?? 0);

        return round(($vScore * $vWeight) + ($bScore * $bWeight) + ($cScore * $cWeight), 2);
    }
}
