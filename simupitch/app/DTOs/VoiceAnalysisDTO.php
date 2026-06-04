<?php
declare(strict_types=1);

namespace App\DTOs;

/**
 * VoiceAnalysisRequestDTO
 * 
 * DTO para solicitar análisis de voz al microservicio
 */
class VoiceAnalysisRequestDTO {
    public function __construct(
        public readonly string $recordingId,
        public readonly string $recordingUrl,
        public readonly int $durationSeconds,
        public readonly ?string $transcription = null,
        public readonly string $language = 'es-MX',
        public readonly array $analysisOptions = [],
    ) {}

    public static function fromArray(array $data): self {
        return new self(
            recordingId: $data['recording_id'] ?? '',
            recordingUrl: $data['recording_url'] ?? '',
            durationSeconds: (int)($data['duration_seconds'] ?? 0),
            transcription: $data['transcription'] ?? null,
            language: $data['language'] ?? 'es-MX',
            analysisOptions: $data['analysis_options'] ?? [],
        );
    }

    public function toArray(): array {
        return [
            'recording_id' => $this->recordingId,
            'recording_url' => $this->recordingUrl,
            'duration_seconds' => $this->durationSeconds,
            'transcription' => $this->transcription,
            'language' => $this->language,
            'analysis_options' => $this->analysisOptions,
        ];
    }
}

/**
 * VoiceAnalysisResponseDTO
 * 
 * DTO para recibir respuesta del microservicio de análisis de voz
 */
class VoiceAnalysisResponseDTO {
    public function __construct(
        public readonly float $voiceScore,
        public readonly float $wordsPerMinute,
        public readonly int $totalPauseCount,
        public readonly float $avgPauseDuration,
        public readonly int $fillerCount,
        public readonly array $fillerWords,
        public readonly int $repetitionCount,
        public readonly float $pitchMinHz,
        public readonly float $pitchMaxHz,
        public readonly float $pitchAvgHz,
        public readonly float $volumeDbAvg,
        public readonly float $energyScore,
        public readonly array $warnings = [],
        public readonly array $recommendations = [],
        public readonly array $timeline = [],
        public readonly ?array $rawMetrics = null,
    ) {}

    public static function fromMicroserviceResponse(array $response): self {
        return new self(
            voiceScore: (float)($response['voice_score'] ?? 0),
            wordsPerMinute: (float)($response['words_per_minute'] ?? 0),
            totalPauseCount: (int)($response['total_pause_count'] ?? 0),
            avgPauseDuration: (float)($response['avg_pause_duration'] ?? 0),
            fillerCount: (int)($response['filler_count'] ?? 0),
            fillerWords: (array)($response['filler_words'] ?? []),
            repetitionCount: (int)($response['repetition_count'] ?? 0),
            pitchMinHz: (float)($response['pitch_min_hz'] ?? 0),
            pitchMaxHz: (float)($response['pitch_max_hz'] ?? 0),
            pitchAvgHz: (float)($response['pitch_avg_hz'] ?? 0),
            volumeDbAvg: (float)($response['volume_db_avg'] ?? 0),
            energyScore: (float)($response['energy_score'] ?? 0),
            warnings: (array)($response['warnings'] ?? []),
            recommendations: (array)($response['recommendations'] ?? []),
            timeline: (array)($response['timeline'] ?? []),
            rawMetrics: $response['raw_metrics'] ?? null,
        );
    }

    public function toArray(): array {
        return [
            'voice_score' => $this->voiceScore,
            'words_per_minute' => $this->wordsPerMinute,
            'total_pause_count' => $this->totalPauseCount,
            'avg_pause_duration' => $this->avgPauseDuration,
            'filler_count' => $this->fillerCount,
            'filler_words' => $this->fillerWords,
            'repetition_count' => $this->repetitionCount,
            'pitch_min_hz' => $this->pitchMinHz,
            'pitch_max_hz' => $this->pitchMaxHz,
            'pitch_avg_hz' => $this->pitchAvgHz,
            'volume_db_avg' => $this->volumeDbAvg,
            'energy_score' => $this->energyScore,
            'warnings' => $this->warnings,
            'recommendations' => $this->recommendations,
            'timeline' => $this->timeline,
            'raw_metrics' => $this->rawMetrics,
        ];
    }
}

/**
 * VoiceMetricsDTO
 * 
 * DTO para transferir métricas completas de voz
 */
class VoiceMetricsDTO {
    public function __construct(
        public readonly int $analysisId,
        public readonly int $recordingId,
        public readonly int $userId,
        public readonly int $voiceScore,
        public readonly int $speedScore,
        public readonly int $pauseScore,
        public readonly int $toneScore,
        public readonly int $volumeScore,
        public readonly int $energyScore,
        public readonly int $clarityScore,
        public readonly float $wordsPerMinute,
        public readonly int $totalPauseCount,
        public readonly float $avgPauseDuration,
        public readonly int $fillerCount,
        public readonly float $fillerFrequencyPerMin,
        public readonly array $fillerWords,
        public readonly int $repetitionCount,
        public readonly float $pitchRangeHz,
        public readonly float $pitchAvgHz,
        public readonly float $volumeDbAvg,
        public readonly int $energyScoreOverall,
        public readonly string $energyLevel,
        public readonly array $warnings = [],
        public readonly array $recommendations = [],
    ) {}

    public static function fromArray(array $data): self {
        return new self(
            analysisId: (int)($data['analysis_id'] ?? 0),
            recordingId: (int)($data['recording_id'] ?? 0),
            userId: (int)($data['user_id'] ?? 0),
            voiceScore: (int)($data['voice_score'] ?? 0),
            speedScore: (int)($data['speed_score'] ?? 0),
            pauseScore: (int)($data['pause_score'] ?? 0),
            toneScore: (int)($data['tone_score'] ?? 0),
            volumeScore: (int)($data['volume_score'] ?? 0),
            energyScore: (int)($data['energy_score'] ?? 0),
            clarityScore: (int)($data['clarity_score'] ?? 0),
            wordsPerMinute: (float)($data['words_per_minute'] ?? 0),
            totalPauseCount: (int)($data['total_pause_count'] ?? 0),
            avgPauseDuration: (float)($data['avg_pause_duration'] ?? 0),
            fillerCount: (int)($data['filler_count'] ?? 0),
            fillerFrequencyPerMin: (float)($data['filler_frequency_per_minute'] ?? 0),
            fillerWords: (array)($data['filler_words'] ?? []),
            repetitionCount: (int)($data['repetition_count'] ?? 0),
            pitchRangeHz: (float)($data['pitch_range_hz'] ?? 0),
            pitchAvgHz: (float)($data['pitch_avg_hz'] ?? 0),
            volumeDbAvg: (float)($data['volume_db_avg'] ?? 0),
            energyScoreOverall: (int)($data['energy_score_overall'] ?? 0),
            energyLevel: (string)($data['energy_level'] ?? 'media'),
            warnings: (array)($data['warnings'] ?? []),
            recommendations: (array)($data['recommendations'] ?? []),
        );
    }

    public function toArray(): array {
        return [
            'analysis_id' => $this->analysisId,
            'recording_id' => $this->recordingId,
            'user_id' => $this->userId,
            'voice_score' => $this->voiceScore,
            'speed_score' => $this->speedScore,
            'pause_score' => $this->pauseScore,
            'tone_score' => $this->toneScore,
            'volume_score' => $this->volumeScore,
            'energy_score' => $this->energyScore,
            'clarity_score' => $this->clarityScore,
            'words_per_minute' => $this->wordsPerMinute,
            'total_pause_count' => $this->totalPauseCount,
            'avg_pause_duration' => $this->avgPauseDuration,
            'filler_count' => $this->fillerCount,
            'filler_frequency_per_minute' => $this->fillerFrequencyPerMin,
            'filler_words' => $this->fillerWords,
            'repetition_count' => $this->repetitionCount,
            'pitch_range_hz' => $this->pitchRangeHz,
            'pitch_avg_hz' => $this->pitchAvgHz,
            'volume_db_avg' => $this->volumeDbAvg,
            'energy_score_overall' => $this->energyScoreOverall,
            'energy_level' => $this->energyLevel,
            'warnings' => $this->warnings,
            'recommendations' => $this->recommendations,
        ];
    }
}
