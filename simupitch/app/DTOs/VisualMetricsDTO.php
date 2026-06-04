<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Visual Analysis DTOs
 * Data transfer objects for visual metrics
 */

class VisualMetricsRequestDTO
{
    public function __construct(
        public float $eye_contact_percentage,
        public float $gaze_direction_x,
        public float $gaze_direction_y,
        public float $gaze_direction_z,
        public float $gaze_shifts_per_second,
        public int $downward_gaze_count,
        public float $downward_gaze_duration,
        public float $downward_gaze_percentage,
        public int $lateral_gaze_count,
        public int $left_gaze_count,
        public int $right_gaze_count,
        public int $head_movements_total,
        public float $head_movements_per_second,
        public int $excessive_movement_episodes,
        public float $head_stability_score,
        public float $spine_angle,
        public float $shoulder_alignment,
        public float $head_position_forward,
        public float $slouching_time,
        public int $gesture_count,
        public float $gestures_per_minute,
        public int $illustrator_count,
        public int $emblematic_count,
        public int $adaptator_count,
        public int $nervous_gestures_count,
        public float $note_reading_probability,
        public int $note_check_count,
        public bool $notes_detected,
        public array $gaze_timeline,
        public array $head_movement_timeline,
        public array $gesture_timeline,
        public array $posture_timeline
    ) {}

    /**
     * Create DTO from array (from JSON POST)
     */
    public static function fromArray(array $data): self
    {
        return new self(
            eye_contact_percentage: (float)($data['eye_contact_percentage'] ?? 0),
            gaze_direction_x: (float)($data['gaze_direction']['x'] ?? 0),
            gaze_direction_y: (float)($data['gaze_direction']['y'] ?? 0),
            gaze_direction_z: (float)($data['gaze_direction']['z'] ?? 0),
            gaze_shifts_per_second: (float)($data['gaze_shifts_per_second'] ?? 0),
            downward_gaze_count: (int)($data['downward_gaze_count'] ?? 0),
            downward_gaze_duration: (float)($data['downward_gaze_duration'] ?? 0),
            downward_gaze_percentage: (float)($data['downward_gaze_percentage'] ?? 0),
            lateral_gaze_count: (int)($data['lateral_gaze_count'] ?? 0),
            left_gaze_count: (int)($data['left_gaze_count'] ?? 0),
            right_gaze_count: (int)($data['right_gaze_count'] ?? 0),
            head_movements_total: (int)($data['head_movements_total'] ?? 0),
            head_movements_per_second: (float)($data['head_movements_per_second'] ?? 0),
            excessive_movement_episodes: (int)($data['excessive_movement_episodes'] ?? 0),
            head_stability_score: (float)($data['head_stability_score'] ?? 0),
            spine_angle: (float)($data['spine_angle'] ?? 0),
            shoulder_alignment: (float)($data['shoulder_alignment'] ?? 0),
            head_position_forward: (float)($data['head_position_forward'] ?? 0),
            slouching_time: (float)($data['slouching_time'] ?? 0),
            gesture_count: (int)($data['gesture_count'] ?? 0),
            gestures_per_minute: (float)($data['gestures_per_minute'] ?? 0),
            illustrator_count: (int)($data['illustrator_count'] ?? 0),
            emblematic_count: (int)($data['emblematic_count'] ?? 0),
            adaptator_count: (int)($data['adaptator_count'] ?? 0),
            nervous_gestures_count: (int)($data['nervous_gestures_count'] ?? 0),
            note_reading_probability: (float)($data['note_reading_probability'] ?? 0),
            note_check_count: (int)($data['note_check_count'] ?? 0),
            notes_detected: (bool)($data['notes_detected'] ?? false),
            gaze_timeline: $data['gaze_timeline'] ?? [],
            head_movement_timeline: $data['head_movement_timeline'] ?? [],
            gesture_timeline: $data['gesture_timeline'] ?? [],
            posture_timeline: $data['posture_timeline'] ?? []
        );
    }

    /**
     * Convert to array for storage
     */
    public function toArray(): array
    {
        return [
            'eye_contact_percentage' => $this->eye_contact_percentage,
            'gaze_direction_x' => $this->gaze_direction_x,
            'gaze_direction_y' => $this->gaze_direction_y,
            'gaze_direction_z' => $this->gaze_direction_z,
            'gaze_shifts_per_second' => $this->gaze_shifts_per_second,
            'downward_gaze_count' => $this->downward_gaze_count,
            'downward_gaze_duration' => $this->downward_gaze_duration,
            'downward_gaze_percentage' => $this->downward_gaze_percentage,
            'lateral_gaze_count' => $this->lateral_gaze_count,
            'left_gaze_count' => $this->left_gaze_count,
            'right_gaze_count' => $this->right_gaze_count,
            'head_movements_total' => $this->head_movements_total,
            'head_movements_per_second' => $this->head_movements_per_second,
            'excessive_movement_episodes' => $this->excessive_movement_episodes,
            'head_stability_score' => $this->head_stability_score,
            'spine_angle' => $this->spine_angle,
            'shoulder_alignment' => $this->shoulder_alignment,
            'head_position_forward' => $this->head_position_forward,
            'slouching_time' => $this->slouching_time,
            'gesture_count' => $this->gesture_count,
            'gestures_per_minute' => $this->gestures_per_minute,
            'illustrator_count' => $this->illustrator_count,
            'emblematic_count' => $this->emblematic_count,
            'adaptator_count' => $this->adaptator_count,
            'nervous_gestures_count' => $this->nervous_gestures_count,
            'note_reading_probability' => $this->note_reading_probability,
            'note_check_count' => $this->note_check_count,
            'notes_detected' => $this->notes_detected,
            'gaze_timeline' => $this->gaze_timeline,
            'head_movement_timeline' => $this->head_movement_timeline,
            'gesture_timeline' => $this->gesture_timeline,
            'posture_timeline' => $this->posture_timeline
        ];
    }
}

class VisualMetricsDTO
{
    public float $gaze_score = 0;
    public float $posture_score = 0;
    public float $gesture_score = 0;
    public float $overall_visual_score = 0;
    public array $warnings = [];
    public array $recommendations = [];

    public function __construct(
        public int $analysis_id,
        public int $user_id,
        public VisualMetricsRequestDTO $metrics,
        public string $timestamp
    ) {}

    public static function fromRequest(
        int $analysis_id,
        int $user_id,
        VisualMetricsRequestDTO $request
    ): self {
        return new self(
            analysis_id: $analysis_id,
            user_id: $user_id,
            metrics: $request,
            timestamp: date('Y-m-d H:i:s')
        );
    }
}
