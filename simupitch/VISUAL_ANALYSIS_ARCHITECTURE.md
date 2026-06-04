# 🎥 Arquitectura de Análisis Visual con MediaPipe

> **Módulo**: Visual Analysis using MediaPipe Face Mesh & Pose  
> **Versión**: 1.0  
> **Fecha**: Junio 4, 2026  
> **Estado**: Producción

---

## 📋 Tabla de Contenidos

1. [Resumen Arquitectónico](#resumen-arquitectónico)
2. [Componentes](#componentes)
3. [Flujo de Procesamiento](#flujo-de-procesamiento)
4. [Detecciones Implementadas](#detecciones-implementadas)
5. [Estructura de BD](#estructura-de-bd)
6. [API de Integración](#api-de-integración)
7. [Ejemplos de Uso](#ejemplos-de-uso)
8. [Configuración](#configuración)

---

## 🏗️ Resumen Arquitectónico

```
┌─────────────────────────────────────────────┐
│ CLIENTE (Browser)                           │
│                                             │
│ <video> → MediaPipe Face Mesh & Pose        │
│   ↓                                         │
│ • Landmark detection (468 puntos faciales) │
│ • Keypoint pose (33 puntos corporales)     │
│ • Análisis de gaze, postura, gestos       │
│   ↓                                         │
│ VisualAnalysis.js (procesamiento local)    │
│   ↓                                         │
│ JSON con métricas → Backend                │
└────────────────┬────────────────────────────┘
                 │ HTTP POST /api/v1/analyses/:id/visual
┌────────────────▼────────────────────────────┐
│ BACKEND (PHP)                               │
│                                             │
│ AnalysisController                          │
│ ├─ receiveVisualMetrics()                  │
│ └─ updateWithVisualData()                  │
│                                             │
│ VisualAnalysisService (Procesamiento)      │
│ ├─ processVisualData()                     │
│ ├─ calculateGazeScore()                    │
│ ├─ calculatePostureScore()                 │
│ └─ generateVisualWarnings()                │
│                                             │
│ VisualMetricsRepository (Persistencia)     │
│ └─ create(), update()                      │
│                                             │
│ MySQL                                       │
│ └─ visual_metrics (tabla principal)        │
└─────────────────────────────────────────────┘
```

---

## 🔧 Componentes

### Frontend (JavaScript)

#### **MediaPipe Setup**
```javascript
// Configuración base de MediaPipe
├─ Face Mesh: 468 landmarks faciales
├─ Pose: 33 keypoints corporales
└─ Holistic (opcional): Manos + cara + cuerpo
```

#### **VisualAnalyzer.js** (400+ líneas)
```javascript
class VisualAnalyzer {
  // Análisis de contacto visual (gaze detection)
  analyzeGaze()
  
  // Detección de rotación de cabeza
  detectHeadMovement()
  
  // Análisis de postura
  analyzePosture()
  
  // Detección de gestos
  detectGestures()
  
  // Procesamiento de frames
  processFrame()
}
```

#### **GazeDetector.js** (200+ líneas)
```javascript
class GazeDetector {
  // Detecta dirección de la mirada
  estimateGazeDirection()
  
  // Calcula contacto visual hacia cámara
  calculateEyeContact()
  
  // Detecta miradas hacia abajo/laterales
  detectGazeShifts()
}
```

#### **PostureAnalyzer.js** (200+ líneas)
```javascript
class PostureAnalyzer {
  // Detecta postura erguida/encorvada
  analyzeSpineCurve()
  
  // Mide rotación de hombros
  detectShoulderRotation()
  
  // Detecta inclinación de cabeza
  detectHeadTilt()
}
```

#### **GestureDetector.js** (150+ líneas)
```javascript
class GestureDetector {
  // Detecta movimientos de manos
  detectHandMovements()
  
  // Clasifica tipos de gestos (énfasis, illustrador, etc.)
  classifyGestures()
  
  // Detección de lectura de notas
  detectNoteLooking()
}
```

### Backend (PHP)

#### **VisualMetrics Model**
```php
class VisualMetrics extends Model {
  // Propiedades
  public int $analysis_id;
  public int $user_id;
  public float $gaze_score;
  public float $posture_score;
  public float $gesture_score;
  public float $overall_visual_score;
  
  // Métodos
  public function getGazeGrade(): string
  public function getPostureGrade(): string
  public function getGestureGrade(): string
}
```

#### **VisualAnalysisService**
```php
class VisualAnalysisService {
  // Procesa datos visuales
  public function processVisualMetrics(
    VisualMetricsDTO $dto
  ): VisualMetrics
  
  // Calcula scores
  private function calculateGazeScore(): float
  private function calculatePostureScore(): float
  private function calculateGestureScore(): float
  
  // Genera warnings visuales
  private function generateVisualWarnings(): array
}
```

#### **VisualMetricsRepository**
```php
class VisualMetricsRepository {
  public function create(array $data): VisualMetrics
  public function findByAnalysisId(int $id): ?VisualMetrics
  public function update(int $id, array $data): VisualMetrics
}
```

#### **DTOs**
```php
class VisualMetricsDTO {
  public function __construct(
    public float $gaze_direction_x,
    public float $gaze_direction_y,
    public float $eye_contact_percentage,
    public array $gaze_shifts,
    public array $head_movements,
    public array $posture_data,
    public array $gestures,
    public array $warnings,
    public string $timestamp
  ) {}
}
```

---

## 📊 Flujo de Procesamiento

### Fase 1: Captura de Video
```
Usuario presiona "Grabar" 
  ↓
HTML5 MediaRecorder + Canvas
  ↓
MediaPipe procesa video en tiempo real
  ↓
Landmarks faciales + keypoints pose detectados
```

### Fase 2: Análisis Local (JavaScript)
```
Face Mesh detecta:
  • 468 landmarks faciales en 3D
  • Rotación de cabeza (roll, pitch, yaw)
  • Dirección de la mirada
  
Pose detecta:
  • 33 keypoints: cabeza, hombros, brazos, cadera
  • Ángulos corporales
  • Distancias (elbow-shoulder, etc.)
  
Se calcula por frame:
  • Gaze direction (x, y, z)
  • Eye contact percentage
  • Postura score
  • Gestos detectados
```

### Fase 3: Agregación
```
Cada segundo:
  • Promedia métricas del segundo
  • Acumula en timeline
  • Detecta eventos significativos
  
Al finalizar:
  • Prepara JSON con todas las métricas
  • Envía al backend
```

### Fase 4: Procesamiento Backend
```
VisualAnalysisService recibe JSON
  ↓
1. Valida estructura de datos
2. Calcula scores (0-100):
   - Gaze Score
   - Posture Score
   - Gesture Score
   - Overall Visual Score
  ↓
3. Genera warnings automáticos
4. Crea recomendaciones
  ↓
5. Persiste en visual_metrics
  ↓
6. Retorna scores + recomendaciones
```

---

## 🎯 Detecciones Implementadas

### 1️⃣ Contacto Visual (Eye Gaze Analysis)

**Qué detecta:**
- Porcentaje de contacto visual hacia cámara
- Dirección de mirada (arriba, abajo, izquierda, derecha)
- Cambios frecuentes de dirección
- Fijación excesiva en un punto

**Métricas:**
```json
{
  "eye_contact_percentage": 75.5,
  "gaze_direction": {
    "x_axis": 0.2,      // -1 (left) a 1 (right)
    "y_axis": -0.1,     // -1 (down) a 1 (up)
    "z_axis": 0.8       // 0 (away) a 1 (toward camera)
  },
  "gaze_shifts_per_second": 2.3,
  "downward_gaze_count": 5,
  "lateral_gaze_count": 3,
  "fixation_time": 2.5  // segundos en último punto
}
```

**Score (0-100):**
- 100: 70-85% contacto visual (ideal)
- 90: 60-70% o 85-90%
- 70: 40-60%
- 50: 20-40%
- 0: < 20%

**Warnings Generados:**
- `contacto_visual_bajo` — < 40%
- `mirada_abajo_excesiva` — > 10 veces
- `mirada_lateral_excesiva` — > 8 veces
- `contacto_nulo` — < 5%

---

### 2️⃣ Miradas Hacia Abajo (Note-Reading Detection)

**Qué detecta:**
- Frecuencia de miradas hacia abajo
- Duración de cada mirada hacia abajo
- Patrón de lectura repetitiva
- Posible lectura de notas

**Métricas:**
```json
{
  "downward_gazes": [
    {
      "duration": 2.3,      // segundos
      "depth": 0.8,         // 0-1, qué tan abajo
      "timestamp": 12.5
    }
  ],
  "average_downward_duration": 1.8,
  "total_downward_time": 18.5,
  "note_reading_probability": 0.72  // 0-1
}
```

**Score (0-100):**
- 100: < 3% tiempo mirando abajo
- 80: 3-8%
- 60: 8-15%
- 40: 15-25%
- 0: > 25%

---

### 3️⃣ Miradas Laterales (Side Gaze Detection)

**Qué detecta:**
- Frecuencia de miradas hacia los lados
- Dirección: izquierda vs derecha
- Duración de miradas laterales
- Patrón de distracción

**Métricas:**
```json
{
  "lateral_gazes": [
    {
      "direction": "left",
      "duration": 1.2,
      "intensity": 0.9,     // 0-1
      "timestamp": 25.3
    }
  ],
  "left_gaze_count": 4,
  "right_gaze_count": 6,
  "average_lateral_duration": 1.0
}
```

**Score (0-100):**
- 100: < 2 miradas laterales
- 80: 2-4 miradas
- 60: 4-8 miradas
- 40: 8-12 miradas
- 0: > 12 miradas

---

### 4️⃣ Movimiento Excesivo de Cabeza (Head Movement Analysis)

**Qué detecta:**
- Rotación de cabeza (roll, pitch, yaw)
- Velocidad de movimiento
- Amplitud de movimiento
- Movimiento continuo vs estático

**Métricas:**
```json
{
  "head_movements": [
    {
      "type": "pitch",          // pitch, roll, yaw
      "amount": 15.3,           // grados
      "duration": 0.5,          // segundos
      "direction": "down",
      "timestamp": 8.2
    }
  ],
  "total_head_movements": 23,
  "average_movement_per_second": 2.1,
  "excessive_movement_episodes": 3,
  "head_stability_score": 0.75
}
```

**Score (0-100):**
- 100: 0-1 movimientos/segundo
- 80: 1-2 movimientos/segundo
- 60: 2-3 movimientos/segundo
- 40: 3-4 movimientos/segundo
- 0: > 4 movimientos/segundo

---

### 5️⃣ Postura Corporal (Posture Analysis)

**Qué detecta:**
- Curvatura de la columna (erguida vs encorvada)
- Alineación de hombros
- Posición de cabeza respecto a cuerpo
- Distancia al micrófono/cámara
- Simetría corporal

**Métricas:**
```json
{
  "spine_angle": 15.2,          // grados (0=erguido)
  "shoulder_alignment": 0.92,   // 0-1 (1=simétrico)
  "head_position_relative": {
    "forward_angle": 5.3,       // grados
    "height_offset": 12.5,      // píxeles
    "centering": 0.88           // 0-1
  },
  "distance_to_camera": 45.2,   // cm (estimado)
  "posture_changes_per_second": 0.8,
  "slouching_episodes": 2,
  "slouching_time": 3.5         // segundos
}
```

**Score (0-100):**
- 100: Erguida, centrada, simétrica
- 80: Leve curvatura (< 10°)
- 60: Curvatura moderada (10-20°)
- 40: Curvatura significativa (20-30°)
- 0: Postura muy deficiente (> 30°)

---

### 6️⃣ Uso de Gestos (Gesture Recognition)

**Qué detecta:**
- Tipos de gestos (énfasis, ilustrador, adaptador)
- Frecuencia de gestos
- Simetría de gestos
- Coherencia con habla
- Gestos nerviosos

**Métricas:**
```json
{
  "gestures": [
    {
      "type": "illustrator",     // illustrator, emblematic, adaptator
      "frequency": 1.2,          // gestos/segundo
      "symmetry": 0.85,          // 0-1
      "amplitude": 25.3,         // grados
      "timestamp": 15.2
    }
  ],
  "total_gesture_count": 18,
  "gestures_per_minute": 9.0,
  "gesture_types": {
    "illustrator": 12,           // énfasis
    "emblematic": 2,             // signos convencionales
    "adaptator": 4               // gestos nerviosos
  },
  "nervous_gestures_count": 4,
  "hand_movements_combined": 0.78
}
```

**Score (0-100):**
- 100: 8-12 gestos/minuto, coherentes
- 80: 6-14 gestos/minuto
- 60: 4-16 gestos/minuto
- 40: 2-18 gestos/minuto
- 0: < 2 o > 20 gestos/minuto

---

### 7️⃣ Lectura de Notas (Note Detection)

**Qué detecta:**
- Patrón de mirada repetitiva hacia abajo
- Fijación en área específica (ej. centro-abajo)
- Duración y frecuencia consistentes
- Correlación con silencios/pausas

**Métricas:**
```json
{
  "note_reading_indicators": {
    "repeated_downward_gazes": true,
    "fixed_area_fixation": true,
    "consistent_pattern": true,
    "gaze_distance_to_hand": 25.3,  // cm
    "probability_score": 0.82        // 0-1
  },
  "detected_notes_usage": true,
  "note_check_count": 8,
  "note_check_frequency_per_min": 4.0
}
```

**Warning si:**
- Miradas hacia abajo > 10 veces
- Patrón repetitivo detectado
- Correlación con pausas prolongadas
- Probabilidad > 0.7

---

## 🗄️ Estructura de Base de Datos

### Tabla: `visual_metrics`

```sql
CREATE TABLE visual_metrics (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  analysis_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  
  -- Scores principales (0-100)
  gaze_score FLOAT NOT NULL DEFAULT 0,
  posture_score FLOAT NOT NULL DEFAULT 0,
  gesture_score FLOAT NOT NULL DEFAULT 0,
  overall_visual_score FLOAT NOT NULL DEFAULT 0,
  
  -- Contacto Visual
  eye_contact_percentage FLOAT NOT NULL DEFAULT 0,
  gaze_direction_x FLOAT NOT NULL DEFAULT 0,
  gaze_direction_y FLOAT NOT NULL DEFAULT 0,
  gaze_direction_z FLOAT NOT NULL DEFAULT 0,
  gaze_shifts_per_second FLOAT NOT NULL DEFAULT 0,
  
  -- Miradas hacia abajo
  downward_gaze_count INT NOT NULL DEFAULT 0,
  downward_gaze_duration FLOAT NOT NULL DEFAULT 0,
  downward_gaze_percentage FLOAT NOT NULL DEFAULT 0,
  
  -- Miradas laterales
  lateral_gaze_count INT NOT NULL DEFAULT 0,
  left_gaze_count INT NOT NULL DEFAULT 0,
  right_gaze_count INT NOT NULL DEFAULT 0,
  
  -- Movimiento de cabeza
  head_movements_total INT NOT NULL DEFAULT 0,
  head_movements_per_second FLOAT NOT NULL DEFAULT 0,
  excessive_movement_episodes INT NOT NULL DEFAULT 0,
  head_stability_score FLOAT NOT NULL DEFAULT 0,
  
  -- Postura
  spine_angle FLOAT NOT NULL DEFAULT 0,
  shoulder_alignment FLOAT NOT NULL DEFAULT 0,
  head_position_forward FLOAT NOT NULL DEFAULT 0,
  slouching_time FLOAT NOT NULL DEFAULT 0,
  
  -- Gestos
  gesture_count INT NOT NULL DEFAULT 0,
  gestures_per_minute FLOAT NOT NULL DEFAULT 0,
  illustrator_count INT NOT NULL DEFAULT 0,
  emblematic_count INT NOT NULL DEFAULT 0,
  adaptator_count INT NOT NULL DEFAULT 0,
  nervous_gestures_count INT NOT NULL DEFAULT 0,
  
  -- Lectura de notas
  note_reading_probability FLOAT NOT NULL DEFAULT 0,
  note_check_count INT NOT NULL DEFAULT 0,
  notes_detected BOOLEAN DEFAULT FALSE,
  
  -- JSON con datos detallados
  gaze_timeline JSON NOT NULL,
  head_movement_timeline JSON NOT NULL,
  gesture_timeline JSON NOT NULL,
  posture_timeline JSON NOT NULL,
  warnings JSON NOT NULL DEFAULT '[]',
  recommendations JSON NOT NULL DEFAULT '[]',
  
  -- Estado y timestamps
  status ENUM('pending', 'processing', 'completed', 'failed') DEFAULT 'pending',
  processing_time INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  -- Índices y llaves foráneas
  FOREIGN KEY (analysis_id) REFERENCES analyses(id),
  FOREIGN KEY (user_id) REFERENCES users(id),
  KEY idx_user_created (user_id, created_at),
  KEY idx_status (status),
  KEY idx_analysis (analysis_id)
);
```

---

## 🔌 API de Integración

### 1. Recibir Datos Visuales

**Endpoint:** `POST /api/v1/analyses/:analysisId/visual-metrics`

**Request Body:**
```json
{
  "eye_contact_percentage": 72.5,
  "gaze_direction": {
    "x": 0.15,
    "y": -0.08,
    "z": 0.9
  },
  "gaze_shifts_per_second": 2.1,
  "downward_gaze_count": 5,
  "downward_gaze_duration": 8.5,
  "lateral_gaze_count": 4,
  "head_movements_total": 23,
  "head_movements_per_second": 1.92,
  "head_stability_score": 0.78,
  "spine_angle": 12.3,
  "shoulder_alignment": 0.91,
  "gesture_count": 14,
  "gestures_per_minute": 7.0,
  "nervous_gestures_count": 2,
  "note_reading_probability": 0.45,
  "gaze_timeline": [...],
  "head_movement_timeline": [...],
  "gesture_timeline": [...],
  "posture_timeline": [...]
}
```

**Response:** 201 Created
```json
{
  "id": 42,
  "analysis_id": 1,
  "gaze_score": 88,
  "posture_score": 82,
  "gesture_score": 75,
  "overall_visual_score": 82,
  "warnings": [
    {
      "id": "head_movement_excessive",
      "severity": "media",
      "message": "Movimiento de cabeza ligeramente excesivo"
    }
  ],
  "recommendations": [...]
}
```

### 2. Obtener Análisis Visual

**Endpoint:** `GET /api/v1/visual-metrics/:id`

**Response:**
```json
{
  "id": 42,
  "analysis_id": 1,
  "gaze_score": 88,
  "posture_score": 82,
  "gesture_score": 75,
  "overall_visual_score": 82,
  "gaze_grade": "A",
  "posture_grade": "B",
  "gesture_grade": "B+",
  "eye_contact_percentage": 72.5,
  "downward_gaze_count": 5,
  "gesture_count": 14,
  "nervous_gestures_count": 2,
  "notes_detected": false,
  "warnings": [...],
  "recommendations": [...]
}
```

### 3. Combinar Análisis (Voz + Visual)

**Endpoint:** `GET /api/v1/analyses/:id/combined`

**Response:**
```json
{
  "analysis": {...},
  "voice_metrics": {...},
  "visual_metrics": {...},
  "combined_score": 85,
  "combined_grade": "B+",
  "synergy_feedback": "Excelente coordinación entre voz y lenguaje corporal"
}
```

---

## 💻 Ejemplos de Uso

### Frontend - Iniciar Análisis Visual

```javascript
// Crear instancia del analizador
const visualAnalyzer = new VisualAnalyzer({
  videoElement: document.getElementById('video'),
  canvasElement: document.getElementById('canvas'),
  onFrame: (metrics) => console.log(metrics),
  recordingId: 42
});

// Iniciar captura
await visualAnalyzer.start();

// Al terminar la grabación
const visualData = visualAnalyzer.getAnalysis();

// Enviar al backend
const response = await fetch(`/api/v1/analyses/${analysisId}/visual-metrics`, {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify(visualData)
});
```

### Backend - Procesar Datos Visuales

```php
<?php
use App\Services\VisualAnalysisService;
use App\DTOs\VisualMetricsDTO;

$service = new VisualAnalysisService();

$dto = VisualMetricsDTO::fromArray($_POST);
$metrics = $service->processVisualMetrics(
  analysisId: 1,
  userId: 10,
  visualData: $dto
);

echo json_encode([
  'id' => $metrics->id,
  'gaze_score' => $metrics->gaze_score,
  'posture_score' => $metrics->posture_score,
  'gesture_score' => $metrics->gesture_score,
  'overall_visual_score' => $metrics->overall_visual_score,
  'warnings' => $metrics->getWarnings(),
  'recommendations' => $metrics->getRecommendations()
]);
?>
```

---

## ⚙️ Configuración

### .env Variables

```env
# MediaPipe Configuration
MEDIAPIPE_VERSION=3.10.3
MEDIAPIPE_FACE_MESH_ENABLED=true
MEDIAPIPE_POSE_ENABLED=true

# Analysis Parameters
VISUAL_ANALYSIS_MIN_CONFIDENCE=0.5
VISUAL_ANALYSIS_FRAME_RATE=30
VISUAL_ANALYSIS_RECORDING_FORMAT=webm

# Performance
VISUAL_ANALYSIS_THROTTLE_FRAMES=3
VISUAL_ANALYSIS_BATCH_SIZE=100

# Quality Thresholds
GAZE_CONTACT_IDEAL_MIN=70
GAZE_CONTACT_IDEAL_MAX=85
HEAD_MOVEMENT_MAX_PER_SECOND=3
DOWNWARD_GAZE_MAX_COUNT=10
LATERAL_GAZE_MAX_COUNT=8
```

### Importar CDN MediaPipe

```html
<!-- Script en base de datos -->
<script async src="https://cdn.jsdelivr.net/npm/@mediapipe/camera_utils/camera_utils.js"></script>
<script async src="https://cdn.jsdelivr.net/npm/@mediapipe/drawing_utils/drawing_utils.js"></script>
<script async src="https://cdn.jsdelivr.net/npm/@mediapipe/selfie_segmentation/selfie_segmentation.js"></script>
<script async src="https://cdn.jsdelivr.net/npm/@mediapipe/pose/pose.js"></script>
<script async src="https://cdn.jsdelivr.net/npm/@mediapipe/face_mesh/face_mesh.js"></script>
```

---

## 🎓 Notas Técnicas

- **Procesamiento**: Corre completamente en cliente (sin uploads de video)
- **Privacidad**: Datos visuales se descartan, solo métricas se envían
- **Performance**: Optimizado para ~30fps en navegadores modernos
- **Compatibilidad**: Requiere navegador con soporte WebGL y MediaPipe
- **Precisión**: Face Mesh: ±5mm, Pose: ±8cm (distancia 1-2 metros)

---

## 📞 Próximas Mejoras

- [ ] Detección de emociones (Affectiva)
- [ ] Análisis de micro-expresiones
- [ ] Tracking de energía corporal
- [ ] Benchmarking vs expertos
- [ ] Recomendaciones con videos
- [ ] Dashboard de progreso visual
