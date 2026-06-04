-- Migración 008: Crear tabla feedback para retroalimentación inteligente
-- Fecha: 2026-06-04
-- Descripción: Tabla para almacenar retroalimentación combinada (voice + visual + content)

CREATE TABLE IF NOT EXISTS feedback (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    analysis_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    practice_type VARCHAR(50) NOT NULL,  -- 'pitch', 'presentation', 'speech', 'interview'
    
    -- Scores combinados (0-100)
    overall_score FLOAT NOT NULL DEFAULT 0,
    voice_impact FLOAT NOT NULL DEFAULT 0,      -- 40% del total
    visual_impact FLOAT NOT NULL DEFAULT 0,     -- 40% del total
    content_impact FLOAT NOT NULL DEFAULT 0,    -- 20% del total
    
    -- JSON fields: Análisis
    strengths_json JSON NOT NULL DEFAULT '[]',        -- Array de fortalezas
    improvements_json JSON NOT NULL DEFAULT '[]',    -- Array de mejoras
    recommendations_json JSON NOT NULL DEFAULT '[]', -- Array de recomendaciones
    exercises_json JSON NOT NULL DEFAULT '[]',       -- Array de ejercicios
    
    -- Textos narrativos
    executive_summary TEXT NOT NULL DEFAULT '',
    confidence_score FLOAT NOT NULL DEFAULT 0,
    motivational_message TEXT NOT NULL DEFAULT '',
    progress_indicator VARCHAR(30) NOT NULL,    -- 'excelente', 'muy_bueno', 'bueno', 'necesita_mejora'
    
    -- Progreso
    improvement_vs_last FLOAT NOT NULL DEFAULT 0,    -- % mejora vs última sesión
    trend VARCHAR(20) NOT NULL DEFAULT 'estable',    -- 'mejorando', 'estable', 'decayendo'
    
    -- Contadores y focus
    total_recommendations INT NOT NULL DEFAULT 0,
    total_exercises INT NOT NULL DEFAULT 0,
    primary_focus_area VARCHAR(100) NOT NULL DEFAULT '',
    secondary_focus_area VARCHAR(100) NOT NULL DEFAULT '',
    
    status ENUM('draft', 'final', 'archived') NOT NULL DEFAULT 'final',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Índices
    UNIQUE KEY idx_analysis_id (analysis_id),
    KEY idx_user_id (user_id),
    KEY idx_created_at (created_at),
    KEY idx_status (status),
    KEY idx_user_created (user_id, created_at),
    KEY idx_practice_type (practice_type),
    
    -- Foreign keys
    CONSTRAINT fk_feedback_analysis FOREIGN KEY (analysis_id) 
        REFERENCES analyses(id) ON DELETE CASCADE,
    CONSTRAINT fk_feedback_user FOREIGN KEY (user_id) 
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar índice compuesto para queries de análisis
CREATE INDEX idx_user_practice_created ON feedback(user_id, practice_type, created_at DESC);

-- Insertar índice para búsquedas de score bajo
CREATE INDEX idx_low_performers ON feedback(overall_score, status, created_at);
