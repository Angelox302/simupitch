<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\VoiceMetricsRepository;
use App\Repositories\VoiceAnalysisJobRepository;
use App\Repositories\AnalysisRepository;
use App\Models\VoiceMetrics;
use App\Models\VoiceAnalysisJob;
use App\DTOs\VoiceAnalysisRequestDTO;
use App\DTOs\VoiceAnalysisResponseDTO;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Exception;

class VoiceAnalysisService {
    private VoiceMetricsRepository $voiceMetricsRepo;
    private VoiceAnalysisJobRepository $jobRepo;
    private AnalysisRepository $analysisRepo;
    private Client $httpClient;
    private string $voiceAnalysisServiceUrl;
    private string $voiceAnalysisApiKey;

    public function __construct() {
        $this->voiceMetricsRepo = new VoiceMetricsRepository();
        $this->jobRepo = new VoiceAnalysisJobRepository();
        $this->analysisRepo = new AnalysisRepository();
        
        $this->voiceAnalysisServiceUrl = $_ENV['VOICE_ANALYSIS_SERVICE_URL'] ?? 
                                         getenv('VOICE_ANALYSIS_SERVICE_URL') ?? 
                                         'http://localhost:8001';
        
        $this->voiceAnalysisApiKey = $_ENV['VOICE_ANALYSIS_API_KEY'] ?? 
                                    getenv('VOICE_ANALYSIS_API_KEY') ?? 
                                    'dev-key';

        $this->httpClient = new Client([
            'base_uri' => $this->voiceAnalysisServiceUrl,
            'timeout'  => 120.0,
            'verify'   => $_ENV['APP_ENV'] !== 'development',
        ]);
    }

    /**
     * Inicia el análisis de voz para una grabación
     * Crea un job en la cola para procesamiento asíncrono
     */
    public function initiateAnalysis(int $analysisId, int $recordingId, int $userId, string $recordingUrl, int $durationSeconds, ?string $transcription = null): VoiceMetrics {
        // Crea las métricas de voz en estado "processing"
        $voiceMetrics = $this->voiceMetricsRepo->create([
            'analysis_id' => $analysisId,
            'recording_id' => $recordingId,
            'user_id' => $userId,
            'status' => VoiceMetrics::STATUS_PROCESSING,
        ]);

        // Crea un job en la cola
        $job = $this->jobRepo->create($recordingId, $analysisId, $userId);

        // Aquí se enqueuería el job a Redis o similar para procesamiento asíncrono
        // Por ahora, lo dejamos como marcador para que un worker lo procese
        
        return $voiceMetrics;
    }

    /**
     * Procesa un job de análisis de voz
     * Llamado por el worker asíncrono
     */
    public function processJob(VoiceAnalysisJob $job, string $recordingUrl, ?string $transcription = null): bool {
        try {
            // Marca como en procesamiento
            $this->jobRepo->markProcessing($job->id);

            // Obtiene la grabación y sus detalles
            $analysis = $this->analysisRepo->findById($job->analysis_id);
            if (!$analysis) {
                throw new Exception("Analysis not found for job {$job->id}");
            }

            // Crea DTO de solicitud
            $requestDto = new VoiceAnalysisRequestDTO(
                recordingId: (string)$job->recording_id,
                recordingUrl: $recordingUrl,
                durationSeconds: 0, // Será recuperado del archivo
                transcription: $transcription,
                language: $_ENV['APP_LANGUAGE'] ?? 'es-MX',
            );

            // Llama al microservicio de análisis
            $responseData = $this->callVoiceAnalysisService($requestDto);
            $responseDto = VoiceAnalysisResponseDTO::fromMicroserviceResponse($responseData);

            // Procesa los resultados
            $this->processAnalysisResults($job, $responseDto);

            // Marca como completado
            $this->jobRepo->markCompleted($job->id, $responseData);

            return true;
        } catch (Exception $e) {
            // Marca como fallido
            $this->jobRepo->markFailed($job->id, $e->getMessage());
            
            // Marca las métricas de voz como fallidas también
            $voiceMetrics = $this->voiceMetricsRepo->findByAnalysisId($job->analysis_id);
            if ($voiceMetrics) {
                $this->voiceMetricsRepo->markFailed($voiceMetrics->id, $e->getMessage());
            }

            return false;
        }
    }

    /**
     * Llama al microservicio de análisis de voz (Python FastAPI)
     */
    private function callVoiceAnalysisService(VoiceAnalysisRequestDTO $request): array {
        try {
            $response = $this->httpClient->request('POST', '/analyze/voice', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->voiceAnalysisApiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => $request->toArray(),
                'timeout' => 120,
            ]);

            $body = $response->getBody()->getContents();
            $data = json_decode($body, true);

            if (!$data || $data['success'] === false) {
                throw new Exception('Voice analysis service error: ' . ($data['error'] ?? 'Unknown error'));
            }

            return $data['result'] ?? $data;
        } catch (GuzzleException $e) {
            throw new Exception("Voice analysis service request failed: " . $e->getMessage());
        }
    }

    /**
     * Procesa los resultados del microservicio
     */
    private function processAnalysisResults(VoiceAnalysisJob $job, VoiceAnalysisResponseDTO $response): void {
        $voiceMetrics = $this->voiceMetricsRepo->findByAnalysisId($job->analysis_id);
        
        if (!$voiceMetrics) {
            throw new Exception("Voice metrics not found for analysis {$job->analysis_id}");
        }

        // Calcula scores adicionales basados en los datos
        $speedScore = $this->calculateSpeedScore($response->wordsPerMinute);
        $pauseScore = $this->calculatePauseScore($response->avgPauseDuration, $response->totalPauseCount);
        $toneScore = $this->calculateToneScore($response->pitchMinHz, $response->pitchMaxHz);
        $volumeScore = $this->calculateVolumeScore($response->volumeDbAvg);
        $energyScore = $this->calculateEnergyScore($response->energyScore);
        $clarityScore = $this->calculateClarityScore($response->fillerCount, $response->repetitionCount);

        // Determina nivel de energía
        $energyLevel = match(true) {
            $response->energyScore >= 75 => VoiceMetrics::ENERGY_HIGH,
            $response->energyScore >= 50 => VoiceMetrics::ENERGY_MEDIUM,
            default => VoiceMetrics::ENERGY_LOW,
        };

        // Detecta warnings
        $warnings = $this->generateWarnings($response, $speedScore, $pauseScore, $toneScore, $volumeScore);

        // Genera recomendaciones
        $recommendations = $this->generateRecommendations($response, $warnings);

        // Actualiza las métricas
        $this->voiceMetricsRepo->markCompleted($voiceMetrics->id, [
            'voice_score' => $response->voiceScore,
            'speed_score' => $speedScore,
            'pause_score' => $pauseScore,
            'tone_score' => $toneScore,
            'volume_score' => $volumeScore,
            'energy_score' => $energyScore,
            'clarity_score' => $clarityScore,
            'words_per_minute' => $response->wordsPerMinute,
            'total_pause_count' => $response->totalPauseCount,
            'avg_pause_duration' => $response->avgPauseDuration,
            'filler_count' => $response->fillerCount,
            'filler_frequency_per_minute' => $response->fillerCount > 0 ? ($response->fillerCount / max(1, $response->wordsPerMinute / 60)) : 0,
            'filler_words' => $response->fillerWords,
            'repetition_count' => $response->repetitionCount,
            'pitch_range_hz' => $response->pitchMaxHz - $response->pitchMinHz,
            'pitch_min_hz' => $response->pitchMinHz,
            'pitch_max_hz' => $response->pitchMaxHz,
            'pitch_average_hz' => $response->pitchAvgHz,
            'volume_db_average' => $response->volumeDbAvg,
            'energy_level' => $energyLevel,
            'warnings' => $warnings,
            'recommendations' => $recommendations,
        ]);

        // Crea el feedback detallado
        $this->createFeedbackDetails($voiceMetrics->id, $response, $warnings, $recommendations);
    }

    /**
     * Calcula score de velocidad de habla (0-100)
     */
    private function calculateSpeedScore(float $wpm): int {
        // Rango óptimo: 120-180 WPM
        if ($wpm >= 120 && $wpm <= 180) {
            return 100;
        }
        if ($wpm >= 100 && $wpm <= 200) {
            return 80;
        }
        if ($wpm >= 80 && $wpm <= 220) {
            return 60;
        }
        return 40;
    }

    /**
     * Calcula score de pausas (0-100)
     */
    private function calculatePauseScore(float $avgPauseDuration, int $pauseCount): int {
        // Pausas ideales: 1-2 segundos, no demasiadas
        if ($avgPauseDuration >= 1.5 && $avgPauseDuration <= 2.5 && $pauseCount <= 10) {
            return 100;
        }
        if ($avgPauseDuration >= 1.0 && $avgPauseDuration <= 3.0) {
            return 85;
        }
        if ($avgPauseDuration >= 0.5 && $avgPauseDuration <= 4.0) {
            return 70;
        }
        return 50;
    }

    /**
     * Calcula score de variación tonal (0-100)
     */
    private function calculateToneScore(float $pitchMin, float $pitchMax): int {
        $range = $pitchMax - $pitchMin;
        
        // Rango ideal: 100-200 Hz de rango
        if ($range >= 100 && $range <= 200) {
            return 100;
        }
        if ($range >= 80 && $range <= 250) {
            return 85;
        }
        if ($range >= 50 && $range <= 300) {
            return 70;
        }
        if ($range < 50) {
            return 40; // Monótono
        }
        return 60;
    }

    /**
     * Calcula score de volumen (0-100)
     */
    private function calculateVolumeScore(float $volumeDbAvg): int {
        // Rango óptimo: -20 a -10 dB
        if ($volumeDbAvg >= -20 && $volumeDbAvg <= -10) {
            return 100;
        }
        if ($volumeDbAvg >= -25 && $volumeDbAvg <= -5) {
            return 85;
        }
        if ($volumeDbAvg >= -30 && $volumeDbAvg <= 0) {
            return 70;
        }
        return 50;
    }

    /**
     * Calcula score de energía (0-100)
     */
    private function calculateEnergyScore(float $energyScore): int {
        return (int)min(100, max(0, $energyScore));
    }

    /**
     * Calcula score de claridad (0-100) basado en muletillas y repeticiones
     */
    private function calculateClarityScore(int $fillerCount, int $repetitionCount): int {
        // Sin muletillas ni repeticiones = 100
        // Por cada muletilla o repetición, resta puntos
        $deduction = ($fillerCount * 5) + ($repetitionCount * 3);
        return (int)max(40, 100 - $deduction);
    }

    /**
     * Genera lista de warnings/alertas
     */
    private function generateWarnings(VoiceAnalysisResponseDTO $response, int $speedScore, int $pauseScore, int $toneScore, int $volumeScore): array {
        $warnings = [];

        if ($speedScore < 60) {
            if ($response->wordsPerMinute < 100) {
                $warnings[] = 'velocidad_muy_lenta';
            } else {
                $warnings[] = 'velocidad_muy_rapida';
            }
        }

        if ($pauseScore < 60) {
            $warnings[] = 'pausas_inadecuadas';
        }

        if ($response->fillerCount > 5) {
            $warnings[] = 'exceso_muletillas';
        }

        if ($response->repetitionCount > 3) {
            $warnings[] = 'repeticiones_excesivas';
        }

        if ($toneScore < 60) {
            $warnings[] = 'voz_monotona';
        }

        if ($volumeScore < 60) {
            $warnings[] = 'volumen_bajo_o_inconsistente';
        }

        return $warnings;
    }

    /**
     * Genera recomendaciones personalizadas
     */
    private function generateRecommendations(VoiceAnalysisResponseDTO $response, array $warnings): array {
        $recommendations = [];

        if (in_array('velocidad_muy_lenta', $warnings)) {
            $recommendations[] = [
                'priority' => 'alta',
                'category' => 'speed',
                'text' => 'Intenta hablar más rápido. Tu velocidad actual es ' . round($response->wordsPerMinute, 0) . ' WPM, but el ideal es 120-180 WPM.',
                'exercise' => 'control-de-velocidad',
            ];
        }

        if (in_array('velocidad_muy_rapida', $warnings)) {
            $recommendations[] = [
                'priority' => 'alta',
                'category' => 'speed',
                'text' => 'Reduce la velocidad de habla. ' . round($response->wordsPerMinute, 0) . ' WPM es demasiado rápido. Procura 120-180 WPM.',
                'exercise' => 'control-de-velocidad',
            ];
        }

        if (in_array('pausas_inadecuadas', $warnings)) {
            $recommendations[] = [
                'priority' => 'alta',
                'category' => 'pause',
                'text' => 'Las pausas no son óptimas. Duration actual: ' . round($response->avgPauseDuration, 1) . 's. Intenta pausas de 1.5-2.5 segundos.',
                'exercise' => 'pausas-estrategicas',
            ];
        }

        if (in_array('exceso_muletillas', $warnings)) {
            $recommendations[] = [
                'priority' => 'muy_alta',
                'category' => 'filler',
                'text' => 'Detectamos ' . $response->fillerCount . ' muletillas. Practica eliminándolas: ' . implode(', ', array_keys($response->fillerWords)),
                'exercise' => 'eliminacion-muletillas',
            ];
        }

        if (in_array('voz_monotona', $warnings)) {
            $recommendations[] = [
                'priority' => 'media',
                'category' => 'tone',
                'text' => 'Tu voz tiende a ser monótona. Practica variaciones tonales para mantener la atención del oyente.',
                'exercise' => 'variacion-pitch',
            ];
        }

        if (in_array('volumen_bajo_o_inconsistente', $warnings)) {
            $recommendations[] = [
                'priority' => 'alta',
                'category' => 'volume',
                'text' => 'El volumen es bajo o inconsistente (promedio: ' . round($response->volumeDbAvg, 1) . ' dB). Proyecta más tu voz.',
                'exercise' => 'proyeccion-voz',
            ];
        }

        return $recommendations;
    }

    /**
     * Crea feedback detallado (integración con GPT-4o opcional)
     */
    private function createFeedbackDetails(int $voiceMetricsId, VoiceAnalysisResponseDTO $response, array $warnings, array $recommendations): void {
        // Esta función puede ser extendida para llamar a GPT-4o y generar feedback personalizado
        // Por ahora, almacena los datos básicos
        
        $feedbackData = [
            'voice_metrics_id' => $voiceMetricsId,
            'speed_feedback' => "Tu velocidad de habla actual es de " . round($response->wordsPerMinute, 0) . " palabras por minuto.",
            'pause_feedback' => "La duración promedio de tus pausas es de " . round($response->avgPauseDuration, 1) . " segundos.",
            'filler_feedback' => "Se detectaron " . $response->fillerCount . " muletillas en tu presentación.",
            'tone_feedback' => "Tu rango tonal es de " . round($response->pitchMaxHz - $response->pitchMinHz, 0) . " Hz.",
            'volume_feedback' => "Tu volumen promedio es de " . round($response->volumeDbAvg, 1) . " dB.",
            'energy_feedback' => "Tu nivel de energía vocal es " . ($response->voiceScore >= 75 ? 'alto' : ($response->voiceScore >= 50 ? 'medio' : 'bajo')) . ".",
            'clarity_feedback' => "Tu claridad vocal es " . ($response->fillerCount <= 2 ? 'excelente' : ($response->fillerCount <= 5 ? 'buena' : 'necesita mejora')) . ".",
            'speed_recommendations' => json_encode(array_filter($recommendations, fn($r) => $r['category'] === 'speed')),
            'pause_recommendations' => json_encode(array_filter($recommendations, fn($r) => $r['category'] === 'pause')),
            'filler_recommendations' => json_encode(array_filter($recommendations, fn($r) => $r['category'] === 'filler')),
            'tone_recommendations' => json_encode(array_filter($recommendations, fn($r) => $r['category'] === 'tone')),
            'volume_recommendations' => json_encode(array_filter($recommendations, fn($r) => $r['category'] === 'volume')),
            'suggested_exercises' => json_encode([
                'speed' => 'control-de-velocidad',
                'pause' => 'pausas-estrategicas',
                'filler' => 'eliminacion-muletillas',
                'tone' => 'variacion-pitch',
                'volume' => 'proyeccion-voz',
            ]),
            'areas_to_focus' => json_encode(array_slice($recommendations, 0, 3)), // Top 3 áreas
        ];

        // Aquí se guardaría en voice_feedback_details si existe la tabla
        // Por ahora se registra en los logs
    }

    /**
     * Obtiene métricas completadas de un usuario
     */
    public function getUserMetrics(int $userId, int $limit = 20): array {
        return $this->voiceMetricsRepo->findCompleted($userId, $limit);
    }

    /**
     * Obtiene estadísticas semanales
     */
    public function getWeeklyStats(int $userId): array {
        return $this->voiceMetricsRepo->getWeeklyStats($userId);
    }

    /**
     * Obtiene estadísticas mensuales
     */
    public function getMonthlyStats(int $userId): array {
        return $this->voiceMetricsRepo->getMonthlyStats($userId);
    }
}
