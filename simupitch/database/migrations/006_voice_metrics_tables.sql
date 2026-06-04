-- ============================================================
-- SIMUPITCH — VOICE ANALYSIS METRICS TABLES
-- Versión: 1.0.0
-- Motor: MySQL 8.0+
-- Propósito: Almacenar métricas detalladas del análisis de voz
-- ============================================================

USE simupitch;

-- ============================================================
-- TABLA: voice_metrics
-- Almacena las métricas agregadas de análisis de voz
-- ============================================================
CREATE TABLE IF NOT EXISTS voice_metrics (
    id                          INT UNSIGNED        NOT NULL AUTO_INCREMENT,
    uuid                        CHAR(36)            NOT NULL,
    analysis_id                 INT UNSIGNED        NOT NULL,
    recording_id                INT UNSIGNED        NOT NULL,
    user_id                     INT UNSIGNED        NOT NULL,
    
    -- Métricas principales (scores 0-100)
    voice_score                 TINYINT UNSIGNED    NOT NULL DEFAULT 0,
    speed_score                 TINYINT UNSIGNED    NOT NULL DEFAULT 0,
    pause_score                 TINYINT UNSIGNED    NOT NULL DEFAULT 0,
    tone_score                  TINYINT UNSIGNED    NOT NULL DEFAULT 0,
    volume_score                TINYINT UNSIGNED    NOT NULL DEFAULT 0,
    energy_score                TINYINT UNSIGNED    NOT NULL DEFAULT 0,
    clarity_score               TINYINT UNSIGNED    NOT NULL DEFAULT 0,
    
    -- Métricas de velocidad (WPM)
    words_per_minute            DECIMAL(6,2)        NOT NULL DEFAULT 0.00,
    wpm_baseline                DECIMAL(6,2)        NOT NULL DEFAULT 150.00 COMMENT 'velocidad base recomendada (150 WPM)',
    wpm_min                     DECIMAL(6,2)        NOT NULL DEFAULT 0.00,
    wpm_max                     DECIMAL(6,2)        NOT NULL DEFAULT 0.00,
    wpm_consistency             DECIMAL(5,2)        NOT NULL DEFAULT 0.00 COMMENT 'porcentaje de consistencia',
    
    -- Métricas de pausas
    total_pause_count           INT                 NOT NULL DEFAULT 0,
    total_pause_duration        INT                 NOT NULL DEFAULT 0 COMMENT 'segundos totales en pausas',
    avg_pause_duration          DECIMAL(5,2)        NOT NULL DEFAULT 0.00 COMMENT 'duración promedio de pausa en segundos',
    longest_pause_duration      INT                 NOT NULL DEFAULT 0 COMMENT 'pausa más larga en segundos',
    pause_frequency_per_minute  DECIMAL(5,2)        NOT NULL DEFAULT 0.00,
    
    -- Métricas de muletillas
    filler_count                INT                 NOT NULL DEFAULT 0 COMMENT 'total de muletillas detectadas',
    filler_frequency_per_minute DECIMAL(5,2)        NOT NULL DEFAULT 0.00,
    filler_words                JSON                NOT NULL COMMENT '{"um": 3, "eh": 5, "aja": 2, ...}',
    filler_zones                JSON                NOT NULL COMMENT 'distribuición temporal de muletillas',
    
    -- Métricas de repeticiones
    repetition_count            INT                 NOT NULL DEFAULT 0,
    repetition_frequency        DECIMAL(5,2)        NOT NULL DEFAULT 0.00 COMMENT 'repeticiones por minuto',
    repeated_words              JSON                NOT NULL COMMENT '{"palabra1": 5, "palabra2": 3, ...}',
    
    -- Métricas de variación tonal
    pitch_range_hz              INT                 NOT NULL DEFAULT 0 COMMENT 'rango de pitch en Hz (max - min)',
    pitch_min_hz                DECIMAL(7,2)        NOT NULL DEFAULT 0.00,
    pitch_max_hz                DECIMAL(7,2)        NOT NULL DEFAULT 0.00,
    pitch_average_hz            DECIMAL(7,2)        NOT NULL DEFAULT 0.00,
    pitch_std_deviation         DECIMAL(7,2)        NOT NULL DEFAULT 0.00 COMMENT 'desviación estándar de pitch',
    is_monotone                 TINYINT(1)          NOT NULL DEFAULT 0 COMMENT '1 si la voz es monótona',
    
    -- Métricas de volumen
    volume_db_average           DECIMAL(5,2)        NOT NULL DEFAULT 0.00 COMMENT 'volumen promedio en dB',
    volume_db_min               DECIMAL(5,2)        NOT NULL DEFAULT 0.00,
    volume_db_max               DECIMAL(5,2)        NOT NULL DEFAULT 0.00,
    volume_consistency          DECIMAL(5,2)        NOT NULL DEFAULT 0.00 COMMENT 'porcentaje de consistencia de volumen',
    has_low_volume_sections     TINYINT(1)          NOT NULL DEFAULT 0,
    has_high_volume_sections    TINYINT(1)          NOT NULL DEFAULT 0,
    
    -- Métricas de energía vocal
    energy_score_overall        TINYINT UNSIGNED    NOT NULL DEFAULT 0,
    energy_level                ENUM('baja','media','alta') NOT NULL DEFAULT 'media',
    energy_consistency          DECIMAL(5,2)        NOT NULL DEFAULT 0.00,
    engagement_level            ENUM('bajo','medio','alto') NOT NULL DEFAULT 'medio',
    
    -- Análisis de timbre y calidad
    voice_quality               ENUM('pobre','aceptable','buena','excelente') NOT NULL DEFAULT 'aceptable',
    breathiness_level           TINYINT UNSIGNED    NOT NULL DEFAULT 0 COMMENT '0-100 (entrecortado)',
    nasality_level              TINYINT UNSIGNED    NOT NULL DEFAULT 0 COMMENT '0-100 (nasalidad)',
    hoarseness_level            TINYINT UNSIGNED    NOT NULL DEFAULT 0 COMMENT '0-100 (ronquera)',
    
    -- Análisis de claridad
    articulation_score          TINYINT UNSIGNED    NOT NULL DEFAULT 0,
    diction_clarity             TINYINT UNSIGNED    NOT NULL DEFAULT 0,
    vowel_elongation_detected   TINYINT(1)          NOT NULL DEFAULT 0,
    consonant_clarity           TINYINT UNSIGNED    NOT NULL DEFAULT 0,
    
    -- Timeline de análisis (para gráficas)
    speed_timeline              JSON                NOT NULL COMMENT '[{timestamp: 0, wpm: 145}, ...]',
    pitch_timeline              JSON                NOT NULL COMMENT '[{timestamp: 0, hz: 120}, ...]',
    volume_timeline             JSON                NOT NULL COMMENT '[{timestamp: 0, db: -20}, ...]',
    energy_timeline             JSON                NOT NULL COMMENT '[{timestamp: 0, level: 0.8}, ...]',
    
    -- Resultados JSON detallados
    raw_metrics_json            JSON                NULL COMMENT 'JSON completo del microservicio de análisis',
    
    -- Indicadores de alerta
    has_warnings                TINYINT(1)          NOT NULL DEFAULT 0,
    warnings                    JSON                NOT NULL COMMENT '["velocidad_baja", "muchas_pausas", ...]',
    recommendations             JSON                NOT NULL COMMENT 'sugerencias de mejora',
    
    -- Auditoría
    status                      ENUM('processing','completed','failed') NOT NULL DEFAULT 'processing',
    processed_at                DATETIME            NULL,
    error_message               TEXT                NULL,
    created_at                  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at                  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_vm_uuid (uuid),
    UNIQUE KEY uq_vm_analysis (analysis_id),
    KEY idx_vm_recording (recording_id),
    KEY idx_vm_user (user_id),
    KEY idx_vm_status (status),
    KEY idx_vm_created (created_at),
    FULLTEXT KEY ft_vm_filler_words (filler_words),
    
    CONSTRAINT fk_vm_analysis
        FOREIGN KEY (analysis_id) REFERENCES analyses (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_vm_recording
        FOREIGN KEY (recording_id) REFERENCES recordings (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_vm_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Métricas detalladas del análisis de voz y comunicación verbal';


-- ============================================================
-- TABLA: voice_feedback_details
-- Retroalimentación específica generada para cada métrica de voz
-- ============================================================
CREATE TABLE IF NOT EXISTS voice_feedback_details (
    id                      INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    uuid                    CHAR(36)        NOT NULL,
    voice_metrics_id        INT UNSIGNED    NOT NULL,
    
    -- Feedback por categoría
    speed_feedback          TEXT            NULL COMMENT 'análisis de velocidad de habla',
    pause_feedback          TEXT            NULL COMMENT 'análisis de pausas',
    filler_feedback         TEXT            NULL COMMENT 'análisis de muletillas',
    tone_feedback           TEXT            NULL COMMENT 'análisis de variación tonal',
    volume_feedback         TEXT            NULL COMMENT 'análisis de volumen',
    energy_feedback         TEXT            NULL COMMENT 'análisis de energía vocal',
    clarity_feedback        TEXT            NULL COMMENT 'análisis de claridad',
    
    -- Recomendaciones accionables
    speed_recommendations   JSON            NOT NULL COMMENT 'recomendaciones para mejorar velocidad',
    pause_recommendations   JSON            NOT NULL COMMENT 'recomendaciones para pausas',
    filler_recommendations  JSON            NOT NULL COMMENT 'recomendaciones para eliminar muletillas',
    tone_recommendations    JSON            NOT NULL COMMENT 'recomendaciones para variación tonal',
    volume_recommendations  JSON            NOT NULL COMMENT 'recomendaciones para volumen',
    
    -- Ejercicios propuestos
    suggested_exercises     JSON            NOT NULL COMMENT 'ejercicios específicos de mejora',
    
    -- Comparativa histórica
    improvement_vs_previous DECIMAL(5,2)    NULL COMMENT 'porcentaje de mejora vs sesión anterior',
    best_metrics_in_session JSON            NOT NULL COMMENT 'métricas donde más destacó',
    areas_to_focus          JSON            NOT NULL COMMENT 'áreas prioritarias de mejora',
    
    -- Auditoría
    generated_by            VARCHAR(50)     NOT NULL DEFAULT 'gpt-4o' COMMENT 'engine que generó el feedback',
    created_at              DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_vfd_uuid (uuid),
    KEY idx_vfd_vm (voice_metrics_id),
    
    CONSTRAINT fk_vfd_vm
        FOREIGN KEY (voice_metrics_id) REFERENCES voice_metrics (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Retroalimentación detallada y personalizada del análisis de voz';


-- ============================================================
-- TABLA: filler_words_catalog
-- Catálogo de muletillas detectadas
-- ============================================================
CREATE TABLE IF NOT EXISTS filler_words_catalog (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    language        CHAR(5)         NOT NULL DEFAULT 'es-MX' COMMENT 'BCP 47 locale',
    word            VARCHAR(50)     NOT NULL,
    frequency_level ENUM('muy_bajo','bajo','medio','alto','muy_alto') NOT NULL DEFAULT 'bajo',
    severity_score  TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0-100, impacto negativo',
    is_active       TINYINT(1)      NOT NULL DEFAULT 1,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_fw_lang_word (language, word),
    KEY idx_fw_language (language)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Catálogo de palabras relleno/muletillas por idioma';


-- ============================================================
-- TABLA: voice_exercises
-- Ejercicios recomendados para mejorar cada aspecto vocal
-- ============================================================
CREATE TABLE IF NOT EXISTS voice_exercises (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    name            VARCHAR(150)    NOT NULL,
    category        ENUM('speed','pause','filler','tone','volume','energy','clarity') NOT NULL,
    description     TEXT            NOT NULL,
    instructions    JSON            NOT NULL COMMENT 'instrucciones paso a paso',
    duration        INT             NOT NULL COMMENT 'duración estimada en minutos',
    difficulty      ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
    video_url       VARCHAR(500)    NULL,
    is_active       TINYINT(1)      NOT NULL DEFAULT 1,
    sort_order      INT             NOT NULL DEFAULT 0,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_ex_category (category),
    KEY idx_ex_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Ejercicios de mejora vocal categorizados';


-- ============================================================
-- TABLA: user_voice_baseline
-- Baseline de referencia de cada usuario (para comparativas)
-- ============================================================
CREATE TABLE IF NOT EXISTS user_voice_baseline (
    id                      INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    user_id                 INT UNSIGNED    NOT NULL,
    
    -- Establishes baseline values
    avg_words_per_minute    DECIMAL(6,2)    NOT NULL DEFAULT 150.00,
    avg_pause_duration      DECIMAL(5,2)    NOT NULL DEFAULT 2.00,
    avg_filler_frequency    DECIMAL(5,2)    NOT NULL DEFAULT 0.00,
    avg_pitch_hz            DECIMAL(7,2)    NOT NULL DEFAULT 0.00,
    avg_volume_db           DECIMAL(5,2)    NOT NULL DEFAULT 0.00,
    avg_energy_level        DECIMAL(5,2)    NOT NULL DEFAULT 0.50,
    
    -- Derived from first 3-5 analyses
    baseline_established    TINYINT(1)      NOT NULL DEFAULT 0,
    analyses_count          TINYINT         NOT NULL DEFAULT 0,
    
    -- Timestamps
    established_at          DATETIME        NULL,
    updated_at              DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_uvb_user (user_id),
    
    CONSTRAINT fk_uvb_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Baseline de referencia de métricas vocales por usuario';


-- ============================================================
-- TABLA: voice_analysis_jobs
-- Cola de trabajos pendientes de análisis de voz
-- ============================================================
CREATE TABLE IF NOT EXISTS voice_analysis_jobs (
    id                  INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    uuid                CHAR(36)        NOT NULL,
    recording_id        INT UNSIGNED    NOT NULL,
    analysis_id         INT UNSIGNED    NOT NULL,
    user_id             INT UNSIGNED    NOT NULL,
    
    status              ENUM('pending','processing','completed','failed','retry') NOT NULL DEFAULT 'pending',
    attempts            TINYINT UNSIGNED NOT NULL DEFAULT 0,
    max_attempts        TINYINT UNSIGNED NOT NULL DEFAULT 3,
    
    -- Configuración del job
    voice_metrics_json  JSON            NULL COMMENT 'resultado del análisis del microservicio',
    error_message       TEXT            NULL,
    error_code          VARCHAR(50)     NULL,
    
    -- Auditoría
    queued_at           DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    started_at          DATETIME        NULL,
    completed_at        DATETIME        NULL,
    retry_at            DATETIME        NULL,
    created_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_vaj_uuid (uuid),
    KEY idx_vaj_recording (recording_id),
    KEY idx_vaj_analysis (analysis_id),
    KEY idx_vaj_status (status),
    KEY idx_vaj_retry (retry_at),
    
    CONSTRAINT fk_vaj_recording
        FOREIGN KEY (recording_id) REFERENCES recordings (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_vaj_analysis
        FOREIGN KEY (analysis_id) REFERENCES analyses (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_vaj_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Cola de trabajos para análisis asíncrono de voz';


-- ============================================================
-- ÍNDICES ADICIONALES PARA OPTIMIZACIÓN
-- ============================================================
CREATE INDEX idx_voice_metrics_composite_search 
    ON voice_metrics(user_id, created_at, voice_score);

CREATE INDEX idx_voice_metrics_weekly_stats 
    ON voice_metrics(user_id, DATE(created_at));

-- ============================================================
-- INSERCIÓN DE DATOS SEMILLA
-- ============================================================

-- Muletillas comunes en español
INSERT IGNORE INTO filler_words_catalog (language, word, frequency_level, severity_score) VALUES
('es-MX', 'um', 'muy_alto', 85),
('es-MX', 'eh', 'alto', 75),
('es-MX', 'aja', 'medio', 60),
('es-MX', 'o sea', 'alto', 70),
('es-MX', 'pues', 'medio', 55),
('es-MX', 'bueno', 'medio', 50),
('es-MX', 'este', 'muy_alto', 80),
('es-MX', 'digamos', 'medio', 45),
('es-MX', 'vaya', 'bajo', 40),
('es-MX', 'como tal', 'medio', 50),
('es-MX', 'básicamente', 'bajo', 35),
('es-MX', 'tipo', 'medio', 55),
('es-MX', 'prácticamente', 'bajo', 30),
('es-MX', 'la verdad', 'bajo', 35),
('es-MX', 'en cierto sentido', 'bajo', 25);

-- Ejercicios de mejora vocal
INSERT IGNORE INTO voice_exercises (name, category, description, instructions, duration, difficulty) VALUES
('Respiración Diafragmática', 'energy',
 'Técnica de respiración para mejorar la energía vocal y controlar el ritmo',
 '["Siéntate cómodo", "Coloca una mano en el pecho y otra en el abdomen", "Inhala profundamente por la nariz", "El abdomen debe inflarse, no el pecho", "Exhala lentamente por la boca", "Repite 10 veces"]',
 5, 'beginner'),

('Eliminación de Muletillas', 'filler',
 'Práctica de grabación y auto-análisis para eliminar palabras relleno',
 '["Grábate hablando durante 2 minutos", "Escúchate con cuidado", "Marca cada muletilla", "Intenta de nuevo sin ellas", "Compara resultados"]',
 10, 'intermediate'),

('Variación de Pitch', 'tone',
 'Ejercicio para aumentar la variación tonal y evitar monotonía',
 '["Lee un párrafo con tono muy grave", "Lee el mismo párrafo con tono muy agudo", "Practica con inflexiones naturales", "Busca el equilibrio en tu rango cómodo"]',
 8, 'intermediate'),

('Control de Velocidad', 'speed',
 'Practica control de velocidad de habla con metrónomo',
 '["Establece un tempo de 140 WPM", "Lee un texto siguiendo el metrónomo", "Incrementa gradualmente", "Practica mantener consistencia"]',
 7, 'beginner'),

('Pausas Estratégicas', 'pause',
 'Aprende dónde y cuándo hacer pausas para mayor impacto',
 '["Lee un discurso corto", "Marca lugares clave para pausas", "Practica con pausas de 2-3 segundos", "Observa el impacto en claridad"]',
 6, 'intermediate'),

('Proyección de Voz', 'volume',
 'Aumenta volumen y consistencia sin esfuerzo',
 '["De pie en posición neutral", "Toma aire desde el diafragma", "Habla desde el pecho, no la garganta", "Mantén consistencia de volumen"]',
 5, 'beginner');

-- ============================================================
-- FIN DE MIGRACIONES
-- ============================================================
