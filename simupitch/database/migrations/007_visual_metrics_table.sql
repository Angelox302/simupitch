-- Visual Analysis Metrics Table
-- Stores all visual analysis data from MediaPipe processing

CREATE TABLE IF NOT EXISTS visual_metrics (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  analysis_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  
  -- Scores (0-100)
  gaze_score FLOAT NOT NULL DEFAULT 0,
  posture_score FLOAT NOT NULL DEFAULT 0,
  gesture_score FLOAT NOT NULL DEFAULT 0,
  overall_visual_score FLOAT NOT NULL DEFAULT 0,
  
  -- Eye Contact Metrics
  eye_contact_percentage FLOAT NOT NULL DEFAULT 0,
  gaze_direction_x FLOAT NOT NULL DEFAULT 0,
  gaze_direction_y FLOAT NOT NULL DEFAULT 0,
  gaze_direction_z FLOAT NOT NULL DEFAULT 0,
  gaze_shifts_per_second FLOAT NOT NULL DEFAULT 0,
  
  -- Downward Gaze (Note Reading Detection)
  downward_gaze_count INT NOT NULL DEFAULT 0,
  downward_gaze_duration FLOAT NOT NULL DEFAULT 0,
  downward_gaze_percentage FLOAT NOT NULL DEFAULT 0,
  
  -- Lateral Gaze
  lateral_gaze_count INT NOT NULL DEFAULT 0,
  left_gaze_count INT NOT NULL DEFAULT 0,
  right_gaze_count INT NOT NULL DEFAULT 0,
  
  -- Head Movement
  head_movements_total INT NOT NULL DEFAULT 0,
  head_movements_per_second FLOAT NOT NULL DEFAULT 0,
  excessive_movement_episodes INT NOT NULL DEFAULT 0,
  head_stability_score FLOAT NOT NULL DEFAULT 0,
  
  -- Posture Analysis
  spine_angle FLOAT NOT NULL DEFAULT 0,
  shoulder_alignment FLOAT NOT NULL DEFAULT 0,
  head_position_forward FLOAT NOT NULL DEFAULT 0,
  slouching_time FLOAT NOT NULL DEFAULT 0,
  
  -- Gesture Analysis
  gesture_count INT NOT NULL DEFAULT 0,
  gestures_per_minute FLOAT NOT NULL DEFAULT 0,
  illustrator_count INT NOT NULL DEFAULT 0,
  emblematic_count INT NOT NULL DEFAULT 0,
  adaptator_count INT NOT NULL DEFAULT 0,
  nervous_gestures_count INT NOT NULL DEFAULT 0,
  
  -- Note Reading Detection
  note_reading_probability FLOAT NOT NULL DEFAULT 0,
  note_check_count INT NOT NULL DEFAULT 0,
  notes_detected BOOLEAN DEFAULT FALSE,
  
  -- JSON Timelines (frame-by-frame data)
  gaze_timeline JSON NOT NULL COMMENT 'Timeline of gaze direction changes per frame',
  head_movement_timeline JSON NOT NULL COMMENT 'Timeline of head movements per frame',
  gesture_timeline JSON NOT NULL COMMENT 'Timeline of detected gestures',
  posture_timeline JSON NOT NULL COMMENT 'Timeline of posture changes per second',
  
  -- Warnings and Recommendations
  warnings JSON NOT NULL DEFAULT '[]' COMMENT 'Array of detected issues',
  recommendations JSON NOT NULL DEFAULT '[]' COMMENT 'Array of personalized recommendations',
  
  -- Status
  status ENUM('pending', 'processing', 'completed', 'failed') DEFAULT 'pending',
  processing_time INT UNSIGNED COMMENT 'Processing time in milliseconds',
  
  -- Timestamps
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  -- Constraints
  FOREIGN KEY (analysis_id) REFERENCES analyses(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  
  -- Indexes for queries
  KEY idx_analysis_id (analysis_id),
  KEY idx_user_id (user_id),
  KEY idx_created_at (created_at),
  KEY idx_status (status),
  KEY idx_user_created (user_id, created_at),
  UNIQUE KEY unique_analysis_visual (analysis_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Visual metrics from MediaPipe analysis (eye contact, posture, gestures)';

-- Grant permissions
GRANT ALL PRIVILEGES ON simupitch.visual_metrics TO 'simupitch_user'@'localhost';
FLUSH PRIVILEGES;
