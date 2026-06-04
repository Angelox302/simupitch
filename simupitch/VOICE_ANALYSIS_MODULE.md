# SimuPitch — Módulo de Análisis de Comunicación Verbal (Voice Analysis)

> **Versión**: 1.0.0  
> **Última actualización**: Junio 2026  
> **Stack**: PHP 8.2 · MySQL 8.0 · Python FastAPI (microservice)

---

## 📋 Tabla de Contenidos

1. [Resumen Arquitectónico](#resumen-arquitectónico)
2. [Estructura de Base de Datos](#estructura-de-base-de-datos)
3. [Componentes PHP](#componentes-php)
4. [API Endpoints](#api-endpoints)
5. [Flujo de Procesamiento](#flujo-de-procesamiento)
6. [Integración con Microservicio](#integración-con-microservicio)
7. [Ejemplos de Uso](#ejemplos-de-uso)
8. [Configuración y Variables de Entorno](#configuración)
9. [Próximas Fases](#próximas-fases)

---

## 🏗️ Resumen Arquitectónico

El módulo de análisis de comunicación verbal implementa un sistema **asíncrono y distribuido** que:

```
┌─────────────────────────────────────────────────────────────┐
│ Frontend (Browser) — Grabación A/V                          │
│ ↓                                                           │
│ Backend PHP — API REST                                     │
│ ├─ VoiceAnalysisService (orquestación)                    │
│ ├─ VoiceMetricsRepository (persistencia)                  │
│ └─ AnalysisController (endpoints)                         │
│ ↓                                                           │
│ Redis/Queue — Cola de trabajos                            │
│ ↓                                                           │
│ Python FastAPI Worker — Análisis de audio                 │
│ ├─ Librosa (WPM, tono, pausas, volumen)                 │
│ ├─ PyAudioAnalysis (energía, claridad)                   │
│ ├─ Custom NLP (muletillas, repeticiones)                 │
│ └─ Retorna JSON con métricas                             │
│ ↓                                                           │
│ Backend PHP — Procesamiento de resultados                │
│ ├─ Calcula scores (0-100)                                │
│ ├─ Genera warnings y recomendaciones                      │
│ ├─ Almacena en voice_metrics                             │
│ ├─ Crea VoiceFeedbackDetails                             │
│ └─ WebSocket notify al cliente                           │
│ ↓                                                           │
│ Frontend — Visualización de resultados                    │
└─────────────────────────────────────────────────────────────┘
```

---

## 🗄️ Estructura de Base de Datos

### Tablas Principales

#### 1. **voice_metrics** — Núcleo del módulo
```sql
-- Almacena todas las métricas calculadas de análisis de voz
CREATE TABLE voice_metrics (
    id                          INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    uuid                        CHAR(36) UNIQUE,
    analysis_id                 INT UNSIGNED UNIQUE,
    recording_id                INT UNSIGNED,
    user_id                     INT UNSIGNED,
    
    -- Scores 0-100
    voice_score                 TINYINT UNSIGNED,
    speed_score                 TINYINT UNSIGNED,
    pause_score                 TINYINT UNSIGNED,
    tone_score                  TINYINT UNSIGNED,
    volume_score                TINYINT UNSIGNED,
    energy_score                TINYINT UNSIGNED,
    clarity_score               TINYINT UNSIGNED,
    
    -- Métricas de Velocidad (WPM)
    words_per_minute            DECIMAL(6,2),
    wpm_min                     DECIMAL(6,2),
    wpm_max                     DECIMAL(6,2),
    wpm_consistency             DECIMAL(5,2),
    
    -- Métricas de Pausas
    total_pause_count           INT,
    avg_pause_duration          DECIMAL(5,2),
    longest_pause_duration      INT,
    pause_frequency_per_minute  DECIMAL(5,2),
    
    -- Métricas de Muletillas
    filler_count                INT,
    filler_frequency_per_minute DECIMAL(5,2),
    filler_words                JSON,  -- {"um": 3, "eh": 5, ...}
    
    -- Métricas de Repeticiones
    repetition_count            INT,
    repetition_frequency        DECIMAL(5,2),
    repeated_words              JSON,
    
    -- Métricas de Tono
    pitch_range_hz              INT,
    pitch_min_hz                DECIMAL(7,2),
    pitch_max_hz                DECIMAL(7,2),
    pitch_average_hz            DECIMAL(7,2),
    is_monotone                 TINYINT(1),
    
    -- Métricas de Volumen
    volume_db_average           DECIMAL(5,2),
    volume_db_min               DECIMAL(5,2),
    volume_db_max               DECIMAL(5,2),
    volume_consistency          DECIMAL(5,2),
    
    -- Métricas de Energía
    energy_level                ENUM('baja','media','alta'),
    engagement_level            ENUM('bajo','medio','alto'),
    
    -- Timbre y Calidad
    voice_quality               ENUM('pobre','aceptable','buena','excelente'),
    breathiness_level           TINYINT UNSIGNED,
    nasality_level              TINYINT UNSIGNED,
    hoarseness_level            TINYINT UNSIGNED,
    
    -- Timeline de análisis
    speed_timeline              JSON,      -- [{timestamp: 0, wpm: 145}, ...]
    pitch_timeline              JSON,      -- [{timestamp: 0, hz: 120}, ...]
    volume_timeline             JSON,      -- [{timestamp: 0, db: -20}, ...]
    
    -- Alertas y Recomendaciones
    has_warnings                TINYINT(1),
    warnings                    JSON,      -- ["velocidad_baja", "muchas_pausas", ...]
    recommendations             JSON,      -- [{"priority": "alta", "text": "...", ...}]
    
    -- Auditoría
    status                      ENUM('processing','completed','failed'),
    error_message               TEXT,
    processed_at                DATETIME,
    created_at                  DATETIME,
    updated_at                  DATETIME,
    
    FOREIGN KEY (analysis_id) REFERENCES analyses(id) ON DELETE CASCADE,
    FOREIGN KEY (recording_id) REFERENCES recordings(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_user_created (user_id, created_at)
);
```

#### 2. **voice_feedback_details** — Retroalimentación personalizada
```sql
CREATE TABLE voice_feedback_details (
    id                      INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    uuid                    CHAR(36) UNIQUE,
    voice_metrics_id        INT UNSIGNED UNIQUE,
    
    speed_feedback          TEXT,           -- Análisis de velocidad
    pause_feedback          TEXT,           -- Análisis de pausas
    filler_feedback         TEXT,           -- Análisis de muletillas
    tone_feedback           TEXT,           -- Análisis de variación tonal
    volume_feedback         TEXT,           -- Análisis de volumen
    energy_feedback         TEXT,           -- Análisis de energía
    clarity_feedback        TEXT,           -- Análisis de claridad
    
    speed_recommendations   JSON,           -- [{"exercise": "...", "level": "..."}]
    pause_recommendations   JSON,
    filler_recommendations  JSON,
    tone_recommendations    JSON,
    volume_recommendations  JSON,
    
    suggested_exercises     JSON,           -- Ejercicios específicos
    improvement_vs_previous DECIMAL(5,2),   -- % de mejora
    best_metrics_in_session JSON,           -- Dónde más destacó
    areas_to_focus          JSON,           -- Áreas prioritarias (top 3)
    
    generated_by            VARCHAR(50),    -- 'gpt-4o', 'manual', ...
    created_at              DATETIME,
    updated_at              DATETIME,
    
    FOREIGN KEY (voice_metrics_id) REFERENCES voice_metrics(id) ON DELETE CASCADE
);
```

#### 3. **voice_analysis_jobs** — Cola de procesamiento asíncrono
```sql
CREATE TABLE voice_analysis_jobs (
    id                  INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    uuid                CHAR(36) UNIQUE,
    recording_id        INT UNSIGNED,
    analysis_id         INT UNSIGNED,
    user_id             INT UNSIGNED,
    
    status              ENUM('pending','processing','completed','failed','retry'),
    attempts            TINYINT UNSIGNED DEFAULT 0,
    max_attempts        TINYINT UNSIGNED DEFAULT 3,
    
    voice_metrics_json  JSON,
    error_message       TEXT,
    error_code          VARCHAR(50),
    
    queued_at           DATETIME,
    started_at          DATETIME,
    completed_at        DATETIME,
    retry_at            DATETIME,
    created_at          DATETIME,
    
    INDEX idx_status (status),
    INDEX idx_retry (retry_at),
    FOREIGN KEY (recording_id) REFERENCES recordings(id) ON DELETE CASCADE,
    FOREIGN KEY (analysis_id) REFERENCES analyses(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

#### 4. **filler_words_catalog** — Catálogo de muletillas
```sql
CREATE TABLE filler_words_catalog (
    id              INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    language        CHAR(5),              -- 'es-MX', 'en-US', etc.
    word            VARCHAR(50),
    frequency_level ENUM('muy_bajo','bajo','medio','alto','muy_alto'),
    severity_score  TINYINT UNSIGNED,     -- 0-100 impacto negativo
    is_active       TINYINT(1),
    created_at      DATETIME,
    
    UNIQUE KEY (language, word),
    INDEX idx_language (language)
);
```

#### 5. **voice_exercises** — Ejercicios de mejora
```sql
CREATE TABLE voice_exercises (
    id              INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name            VARCHAR(150),
    category        ENUM('speed','pause','filler','tone','volume','energy','clarity'),
    description     TEXT,
    instructions    JSON,                 -- Paso a paso
    duration        INT,                  -- Minutos
    difficulty      ENUM('beginner','intermediate','advanced'),
    video_url       VARCHAR(500),
    is_active       TINYINT(1),
    sort_order      INT,
    created_at      DATETIME,
    
    INDEX idx_category (category),
    INDEX idx_active (is_active)
);
```

#### 6. **user_voice_baseline** — Referencia de usuario
```sql
CREATE TABLE user_voice_baseline (
    id                      INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id                 INT UNSIGNED UNIQUE,
    
    avg_words_per_minute    DECIMAL(6,2),
    avg_pause_duration      DECIMAL(5,2),
    avg_filler_frequency    DECIMAL(5,2),
    avg_pitch_hz            DECIMAL(7,2),
    avg_volume_db           DECIMAL(5,2),
    avg_energy_level        DECIMAL(5,2),
    
    baseline_established    TINYINT(1),
    analyses_count          TINYINT,
    
    established_at          DATETIME,
    updated_at              DATETIME,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

---

## 🔧 Componentes PHP

### 1. Modelos

#### `App\Models\VoiceMetrics`
```php
class VoiceMetrics extends Model {
    // Obtiene grade A-F
    public function getVoiceGrade(): string
    
    // Obtiene clase CSS para visualización
    public function getScoreClass(int $score): string
    
    // Determina si la velocidad es óptima
    public function hasGoodSpeed(): bool
    
    // Determina si hay exceso de muletillas
    public function hasExcessFillers(): bool
    
    // Calcula rango de pitch en semitonos
    public function getPitchRangeSemitones(): float
    
    // Obtiene lista de muletillas detectadas
    public function getFillerWordsList(): array
    
    // Calcula health score (0-100)
    public function calculateHealthScore(): int
    
    // Genera resumen textual
    public function getSummary(): string
}
```

#### `App\Models\VoiceAnalysisJob`
```php
class VoiceAnalysisJob extends Model {
    public function isPending(): bool
    public function isProcessing(): bool
    public function isCompleted(): bool
    public function isFailed(): bool
    public function canRetry(): bool
    public function getMetricsJson(): ?array
}
```

### 2. Repositorios

#### `App\Repositories\VoiceMetricsRepository`
```php
class VoiceMetricsRepository {
    // Crea registro
    public function create(array $data): VoiceMetrics
    
    // Búsquedas
    public function findById(int $id): ?VoiceMetrics
    public function findByAnalysisId(int $analysisId): ?VoiceMetrics
    public function findByUser(int $userId, int $limit, int $offset): array
    public function findCompleted(int $userId, int $limit): array
    
    // Estadísticas
    public function getWeeklyStats(int $userId): array
    public function getMonthlyStats(int $userId): array
    public function findLowPerformers(int $threshold, int $limit): array
    
    // Actualizaciones
    public function update(int $id, array $data): bool
    public function markCompleted(int $id, array $metrics): bool
    public function markFailed(int $id, string $error): bool
    
    // Análisis histórico
    public function getUserAverage(int $userId): array
}
```

#### `App\Repositories\VoiceAnalysisJobRepository`
```php
class VoiceAnalysisJobRepository {
    public function create(int $recordingId, int $analysisId, int $userId): VoiceAnalysisJob
    public function findById(int $id): ?VoiceAnalysisJob
    public function findPending(int $limit): array
    public function findRetryable(): array
    public function markProcessing(int $id): bool
    public function markCompleted(int $id, array $metricsJson): bool
    public function markFailed(int $id, string $errorMessage): bool
    public function scheduleRetry(int $id, int $delaySeconds): bool
    public function getStats(): array
}
```

### 3. DTOs (Data Transfer Objects)

#### `App\DTOs\VoiceAnalysisDTO`
```php
// Request DTO
class VoiceAnalysisRequestDTO {
    public string $recordingId;
    public string $recordingUrl;
    public int $durationSeconds;
    public ?string $transcription;
    public string $language;
    public array $analysisOptions;
}

// Response DTO
class VoiceAnalysisResponseDTO {
    public float $voiceScore;
    public float $wordsPerMinute;
    public int $totalPauseCount;
    public float $avgPauseDuration;
    public int $fillerCount;
    public array $fillerWords;
    public float $pitchMinHz;
    public float $pitchMaxHz;
    public array $warnings;
    public array $recommendations;
}

// Metrics DTO
class VoiceMetricsDTO {
    // Contiene todas las métricas para transferencia de datos
}
```

### 4. Servicios

#### `App\Services\VoiceAnalysisService`
```php
class VoiceAnalysisService {
    /**
     * Inicia análisis asíncrono de voz
     */
    public function initiateAnalysis(
        int $analysisId, 
        int $recordingId, 
        int $userId, 
        string $recordingUrl, 
        int $durationSeconds, 
        ?string $transcription = null
    ): VoiceMetrics

    /**
     * Procesa un job de la cola
     */
    public function processJob(VoiceAnalysisJob $job, string $recordingUrl, ?string $transcription): bool

    /**
     * Obtiene métricas de usuario
     */
    public function getUserMetrics(int $userId, int $limit = 20): array
    
    /**
     * Estadísticas semanales
     */
    public function getWeeklyStats(int $userId): array
    
    /**
     * Estadísticas mensuales
     */
    public function getMonthlyStats(int $userId): array

    // Métodos privados de cálculo de scores
    private function calculateSpeedScore(float $wpm): int
    private function calculatePauseScore(float $avgPauseDuration, int $pauseCount): int
    private function calculateToneScore(float $pitchMin, float $pitchMax): int
    private function calculateVolumeScore(float $volumeDbAvg): int
    private function generateWarnings(...): array
    private function generateRecommendations(...): array
}
```

---

## 🌐 API Endpoints

### Análisis de Voz

#### GET `/api/v1/analyses/:id`
Obtiene análisis completo con métricas de voz.

**Response:**
```json
{
  "success": true,
  "analysis": {
    "id": 1,
    "recording_id": 42,
    "user_id": 10,
    "voice_score": 82,
    "status": "completed",
    "created_at": "2026-06-04T10:30:00Z"
  },
  "voice_metrics": {
    "id": 1,
    "voice_score": 82,
    "speed_score": 88,
    "pause_score": 75,
    "tone_score": 90,
    "volume_score": 80,
    "energy_score": 85,
    "clarity_score": 78,
    "words_per_minute": 145.5,
    "filler_count": 3,
    "filler_words": {"um": 2, "eh": 1},
    "warnings": ["velocidad_baja"],
    "recommendations": [...]
  }
}
```

#### GET `/api/v1/voice-metrics/:id`
Obtiene detalles de métricas específicas.

**Response:**
```json
{
  "success": true,
  "metrics": { ... },
  "summary": "Velocidad de habla óptima: 145 palabras por minuto...",
  "improvements": {
    "vs_baseline": {
      "wpm_improvement": 15.5,
      "pause_improvement": 0.3
    },
    "vs_previous": {
      "voice_score_improvement": 5
    }
  }
}
```

#### GET `/api/v1/voice-metrics/weekly`
Estadísticas semanales.

**Response:**
```json
{
  "success": true,
  "stats": [
    {
      "date": "2026-06-04",
      "sessions_count": 2,
      "avg_voice_score": 82,
      "avg_wpm": 145,
      "avg_filler_freq": 0.5
    }
  ],
  "period": "weekly"
}
```

#### GET `/api/v1/voice-metrics/monthly`
Estadísticas mensuales.

#### POST `/api/v1/voice-metrics/compare`
Compara dos análisis.

**Request:**
```json
{
  "metrics_id_1": 10,
  "metrics_id_2": 15
}
```

**Response:**
```json
{
  "success": true,
  "metrics_1": { ... },
  "metrics_2": { ... },
  "differences": {
    "voice_score": 5,
    "speed_score": 8,
    "wpm": 12.5,
    "filler_count": -2
  },
  "improvement_percentage": 71.4
}
```

#### GET `/api/v1/voice-exercises?category=filler`
Obtiene ejercicios de mejora.

**Response:**
```json
{
  "success": true,
  "exercises": [
    {
      "id": 1,
      "name": "Eliminación de Muletillas",
      "category": "filler",
      "description": "Practica de grabación...",
      "instructions": ["Grábate hablando...", "..."],
      "duration": 10,
      "difficulty": "intermediate",
      "video_url": "https://..."
    }
  ]
}
```

#### POST `/api/v1/analyses/:id/regenerate` (Admin only)
Regenera análisis de voz.

---

## 🔄 Flujo de Procesamiento

### Fase 1: Grabación y Carga
```
1. Usuario graba pitch con MediaRecorder API (Browser)
2. Frontend envía archivo a Backend:
   POST /api/v1/recordings/upload
   
3. Backend valida y crea:
   - recordings (tabla)
   - analyses (tabla)
   - voice_metrics (status: 'processing')
   - voice_analysis_jobs (status: 'pending')
```

### Fase 2: Encolado
```
4. Backend encola job en Redis:
   RPUSH voice_analysis_queue: {
     "job_id": 123,
     "recording_id": 42,
     "recording_url": "s3://bucket/recording.mp4"
   }

5. WebSocket notifica al cliente:
   "Análisis iniciado. Por favor espera..."
```

### Fase 3: Procesamiento Asíncrono (Worker PHP)
```
6. Worker CLI consume el job:
   php artisan voice:analyze {job_id}

7. Marca como 'processing' en voice_analysis_jobs

8. Descarga archivo de S3

9. Llama al microservicio Python/FastAPI:
   POST http://voice-service:8001/analyze/voice
   Authorization: Bearer {API_KEY}
   {
     "recording_id": "42",
     "recording_url": "s3://...",
     "duration_seconds": 120,
     "transcription": "Hola a todos...",
     "language": "es-MX"
   }
```

### Fase 4: Análisis en Microservicio Python
```
10. Microservicio realiza:
    a) Descarga audio de S3
    b) Librosa Analysis:
       - Extrae MFCCs, espectrograma
       - Calcula WPM (palabras por minuto)
       - Detecta pausas (threshold de silencio)
       - Analiza pitch (F0)
       - Mide amplitud (volumen en dB)
    
    c) Análisis NLP:
       - Compara transcripción con catálogo de muletillas
       - Detecta palabras repetidas
       - Calcula estadísticas
    
    d) PyAudioAnalysis:
       - Energía vocal
       - Tasa de variación tonal
    
    e) Retorna JSON:
       {
         "success": true,
         "result": {
           "voice_score": 82,
           "words_per_minute": 145.5,
           "total_pause_count": 8,
           "avg_pause_duration": 1.8,
           "filler_count": 3,
           "filler_words": {"um": 2, "eh": 1},
           "repetition_count": 2,
           "pitch_min_hz": 80,
           "pitch_max_hz": 250,
           "pitch_average_hz": 165,
           "pitch_std_deviation": 35.2,
           "volume_db_average": -18.5,
           "energy_score": 85.3,
           "warnings": [...],
           "recommendations": [...],
           "timeline": [...]
         }
       }
```

### Fase 5: Procesamiento de Resultados (Backend PHP)
```
11. Worker procesa respuesta:
    - VoiceAnalysisService::processJob()
    - Calcula scores 0-100 para cada métrica
    - Genera warnings específicos
    - Crea recomendaciones personalizadas
    - Persiste en voice_metrics (status: 'completed')
    - Crea voice_feedback_details
    - Actualiza user_voice_baseline si es necesario

12. Marca job como 'completed' en voice_analysis_jobs

13. WebSocket notifica:
    "Análisis completado. Visualizando resultados..."
```

### Fase 6: Visualización
```
14. Frontend recibe notificación y ejecuta:
    GET /api/v1/analyses/{id}

15. Renderiza:
    - Radar chart con 7 scores
    - Timeline de WPM
    - Heatmap de pitch
    - Gráfica de volumen
    - Feedback textual
    - Recomendaciones
    - Ejercicios sugeridos
```

---

## 🔌 Integración con Microservicio

### Configuración en `.env`

```env
# Microservicio de análisis de voz
VOICE_ANALYSIS_SERVICE_URL=http://localhost:8001
VOICE_ANALYSIS_API_KEY=your-secure-api-key-here
VOICE_ANALYSIS_TIMEOUT=120

# Cola de trabajos
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=null
QUEUE_TIMEOUT=300
```

### Especificación de API del Microservicio

**Base URL:** `http://localhost:8001`

#### POST `/analyze/voice`

**Headers:**
```
Authorization: Bearer {API_KEY}
Content-Type: application/json
```

**Request:**
```json
{
  "recording_id": "uuid-recording-123",
  "recording_url": "https://s3.bucket/path/to/audio.mp3",
  "duration_seconds": 120,
  "transcription": "Hola a todos, hoy quiero hablar sobre...",
  "language": "es-MX",
  "analysis_options": {
    "include_timeline": true,
    "include_recommendations": true
  }
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "result": {
    "voice_score": 82.5,
    "words_per_minute": 145.3,
    "total_pause_count": 8,
    "avg_pause_duration": 1.83,
    "longest_pause_duration": 4,
    "pause_frequency_per_minute": 4.0,
    "filler_count": 3,
    "filler_frequency_per_minute": 1.5,
    "filler_words": {
      "um": 2,
      "eh": 1
    },
    "repetition_count": 2,
    "repetition_frequency": 1.0,
    "repeated_words": {
      "y": 5,
      "pero": 2
    },
    "pitch_min_hz": 80.2,
    "pitch_max_hz": 250.5,
    "pitch_average_hz": 165.3,
    "pitch_std_deviation": 35.21,
    "volume_db_average": -18.5,
    "volume_db_min": -32.0,
    "volume_db_max": -5.0,
    "energy_score": 85.3,
    "warnings": [
      "filler_words_detected",
      "pitch_variation_low"
    ],
    "recommendations": [
      {
        "priority": "high",
        "category": "filler",
        "text": "Se detectaron 3 muletillas...",
        "exercise": "elimination-fillers"
      }
    ],
    "timeline": {
      "wpm": [
        {"timestamp": 0, "value": 140},
        {"timestamp": 10, "value": 150},
        {"timestamp": 20, "value": 145}
      ],
      "pitch": [
        {"timestamp": 0, "value": 160},
        {"timestamp": 10, "value": 180}
      ],
      "volume": [
        {"timestamp": 0, "value": -18},
        {"timestamp": 10, "value": -16}
      ],
      "energy": [
        {"timestamp": 0, "value": 0.82},
        {"timestamp": 10, "value": 0.87}
      ]
    },
    "raw_metrics": { /* datos crudos si se necesitan */ }
  },
  "processing_time_ms": 2500
}
```

**Response (400 Bad Request):**
```json
{
  "success": false,
  "error": "Invalid recording_url",
  "details": "..."
}
```

**Response (429 Too Many Requests):**
```json
{
  "success": false,
  "error": "Rate limit exceeded",
  "retry_after": 60
}
```

---

## 💻 Ejemplos de Uso

### Ejemplo 1: Iniciar Análisis desde Controller
```php
<?php
// Dentro de RecordingController
use App\Services\VoiceAnalysisService;

$voiceAnalysisService = new VoiceAnalysisService();

// Después de guardar la grabación
$voiceMetrics = $voiceAnalysisService->initiateAnalysis(
    analysisId: $analysis->id,
    recordingId: $recording->id,
    userId: $user->id,
    recordingUrl: $recording->storage_url,
    durationSeconds: $recording->duration,
    transcription: $transcription  // Opcional
);

// Retorna estado inicial: processing
echo $voiceMetrics->status; // "processing"
```

### Ejemplo 2: Worker Asíncrono (CLI)
```php
<?php
// workers/VoiceAnalysisWorker.php
use App\Repositories\VoiceAnalysisJobRepository;
use App\Services\VoiceAnalysisService;

$jobRepo = new VoiceAnalysisJobRepository();
$voiceService = new VoiceAnalysisService();

// Obtiene jobs pendientes
$jobs = $jobRepo->findPending(limit: 50);

foreach ($jobs as $job) {
    // Obtiene detalles de grabación
    $recording = /* ... */;
    
    // Procesa
    try {
        $success = $voiceService->processJob(
            $job,
            $recording->storage_url,
            $recording->transcription
        );
        
        if ($success) {
            echo "✓ Job {$job->id} completado\n";
        }
    } catch (Exception $e) {
        echo "✗ Job {$job->id} falló: {$e->getMessage()}\n";
    }
}
```

### Ejemplo 3: Obtener Métricas en Vista
```php
<?php
// En AnalysisController
public function show(string $id) {
    $user = auth_user();
    $metrics = $this->voiceMetricsRepo->findByAnalysisId((int)$id);
    
    if (!$metrics) {
        return view('analyses.processing');
    }

    return view('analyses.voice-metrics', [
        'metrics' => $metrics,
        'summary' => $metrics->getSummary(),
        'health_score' => $metrics->calculateHealthScore(),
        'grades' => [
            'voice' => $metrics->getVoiceGrade(),
            'speed' => $metrics->getMetricGrade('speed'),
            'tone' => $metrics->getMetricGrade('tone'),
        ],
        'warnings' => $metrics->getWarnings(),
        'recommendations' => $metrics->getRecommendations(),
    ]);
}
```

### Ejemplo 4: Estadísticas Semanales
```php
<?php
$voiceMetricsRepo = new VoiceMetricsRepository();
$stats = $voiceMetricsRepo->getWeeklyStats($user_id);

// Resultado:
// [
//   {
//     "date": "2026-06-04",
//     "sessions_count": 2,
//     "avg_voice_score": 82,
//     "avg_speed_score": 88,
//     "avg_wpm": 145.5,
//     "avg_filler_freq": 0.5
//   },
//   ...
// ]

// Renderizar en gráfica con Chart.js
```

---

## ⚙️ Configuración

### 1. Base de Datos
```bash
# Ejecutar migration
mysql -u root simupitch < database/migrations/006_voice_metrics_tables.sql

# O si usa Artisan/CLI propio
php app/cli voice:migrate
```

### 2. Variables de Entorno (`.env`)
```env
# Microservicios
VOICE_ANALYSIS_SERVICE_URL=http://localhost:8001
VOICE_ANALYSIS_API_KEY=abc123xyz789

# Redis para queue
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=

# Timeouts
VOICE_ANALYSIS_TIMEOUT=120
QUEUE_WORKER_TIMEOUT=300

# Idioma por defecto
APP_LANGUAGE=es-MX

# Logging
LOG_VOICE_ANALYSIS=true
LOG_LEVEL=info
```

### 3. Cron Job para Retries
```bash
# crontab -e
# Cada 5 minutos, intenta reintentar jobs fallidos
*/5 * * * * php /path/to/simupitch/workers/VoiceAnalysisWorker.php process-retries

# Cada hora, limpia jobs completados hace 30 días
0 * * * * php /path/to/simupitch/workers/VoiceAnalysisWorker.php cleanup-old
```

---

## 🚀 Próximas Fases

### Fase 2 — Integración con GPT-4o
- [ ] Generar feedback textual personalizado con GPT-4o
- [ ] Análisis de sentiment del pitch
- [ ] Sugerencias de mejora más específicas

### Fase 3 — Machine Learning
- [ ] Entrenar modelo de predicción de mejora
- [ ] Detección automática de patrones de mejora
- [ ] Recomendaciones inteligentes

### Fase 4 — Comparativas Sociales (Opcional)
- [ ] Leaderboard por institución
- [ ] Benchmarking con pares
- [ ] Análisis comparativo de cohortes

### Fase 5 — Gamificación Avanzada
- [ ] Badges específicos por métrica
- [ ] Sistema de niveles basado en voz
- [ ] Streaks de mejora vocal

### Fase 6 — Reportes y Exportación
- [ ] Generar PDF con análisis completo
- [ ] Exportar a Excel para educadores
- [ ] Gráficas interactivas avanzadas

---

## 📊 Métricas de Éxito

| Métrica | Objetivo |
|---------|----------|
| Latencia de análisis | < 5 minutos |
| Precisión de WPM | ±5% |
| Detección de muletillas | >95% |
| Disponibilidad del servicio | >99.5% |
| Satisfacción del usuario | >4.5/5 |

---

## 📞 Soporte

Para problemas, consulta:
- Logs: `/storage/logs/voice_analysis.log`
- API Docs: `http://localhost:8001/docs`
- GitHub Issues: [SimuPitch Repo]
