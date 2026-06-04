<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\AnalysisService;
use App\Services\VoiceAnalysisService;
use App\Services\VisualAnalysisService;
use App\Services\FeedbackService;
use App\Repositories\VoiceMetricsRepository;
use App\Repositories\VisualMetricsRepository;
use App\Repositories\FeedbackRepository;
use App\DTOs\VisualMetricsDTO;
use App\DTOs\VisualMetricsRequestDTO;
use App\DTOs\FeedbackRequestDTO;

class AnalysisController extends Controller {
    private AnalysisService $analysisService;
    private VoiceAnalysisService $voiceAnalysisService;
    private VisualAnalysisService $visualAnalysisService;
    private FeedbackService $feedbackService;
    private VoiceMetricsRepository $voiceMetricsRepo;
    private VisualMetricsRepository $visualMetricsRepo;
    private FeedbackRepository $feedbackRepo;

    public function __construct() {
        parent::__construct();
        $this->analysisService = new AnalysisService();
        $this->voiceAnalysisService = new VoiceAnalysisService();
        $this->visualAnalysisService = new VisualAnalysisService();
        $this->feedbackService = new FeedbackService();
        $this->voiceMetricsRepo = new VoiceMetricsRepository();
        $this->visualMetricsRepo = new VisualMetricsRepository();
        $this->feedbackRepo = new FeedbackRepository();
    }

    public function show(string $id) {
        $user = auth_user();
        $data = $this->analysisService->getAnalysisForUser((int)$id, (int)$user['id']);

        if (!$data) {
            $this->flash('error', 'Análisis no encontrado.');
            return $this->redirect('/dashboard');
        }

        // Enriquece con métricas de voz
        $voiceMetrics = $this->voiceMetricsRepo->findByAnalysisId((int)$id);
        if ($voiceMetrics) {
            $data['voice_metrics'] = $voiceMetrics->toArray();
            $data['voice_summary'] = $voiceMetrics->getSummary();
        }

        return $this->render('analyses/show', $data);
    }

    /**
     * Muestra métricas detalladas de voz
     */
    public function voiceMetrics(string $metricsId) {
        $user = auth_user();
        $metrics = $this->voiceMetricsRepo->findById((int)$metricsId);

        if (!$metrics || (int)$metrics->user_id !== (int)$user['id']) {
            $this->flash('error', 'Métricas de voz no encontradas.');
            return $this->redirect('/dashboard');
        }

        $data = [
            'metrics' => $metrics->toArray(),
            'summary' => $metrics->getSummary(),
            'health_score' => $metrics->calculateHealthScore(),
            'grades' => [
                'voice' => $metrics->getVoiceGrade(),
                'speed' => $metrics->getMetricGrade('speed'),
                'pause' => $metrics->getMetricGrade('pause'),
                'tone' => $metrics->getMetricGrade('tone'),
                'volume' => $metrics->getMetricGrade('volume'),
                'energy' => $metrics->getMetricGrade('energy'),
                'clarity' => $metrics->getMetricGrade('clarity'),
            ],
            'warnings' => $metrics->getWarnings(),
            'recommendations' => $metrics->getRecommendations(),
        ];

        return $this->render('analyses/voice-metrics', $data);
    }

    /**
     * Estadísticas semanales de voz
     */
    public function weeklyStats() {
        $user = auth_user();
        $stats = $this->voiceMetricsRepo->getWeeklyStats((int)$user['id']);

        $data = [
            'stats' => $stats,
            'period' => 'semanal',
        ];

        return $this->render('analyses/weekly-stats', $data);
    }

    /**
     * Estadísticas mensuales de voz
     */
    public function monthlyStats() {
        $user = auth_user();
        $stats = $this->voiceMetricsRepo->getMonthlyStats((int)$user['id']);

        $data = [
            'stats' => $stats,
            'period' => 'mensual',
        ];

        return $this->render('analyses/monthly-stats', $data);
    }

    /**
     * Compara dos análisis de voz
     */
    public function compare(string $id1, string $id2) {
        $user = auth_user();
        
        $metrics1 = $this->voiceMetricsRepo->findById((int)$id1);
        $metrics2 = $this->voiceMetricsRepo->findById((int)$id2);

        if (!$metrics1 || !$metrics2 || 
            (int)$metrics1->user_id !== (int)$user['id'] || 
            (int)$metrics2->user_id !== (int)$user['id']) {
            $this->flash('error', 'Comparación no disponible.');
            return $this->redirect('/dashboard');
        }

        $data = [
            'metrics_1' => $metrics1->toArray(),
            'metrics_2' => $metrics2->toArray(),
            'comparison' => [
                'voice_score' => (int)$metrics2->voice_score - (int)$metrics1->voice_score,
                'speed_score' => (int)$metrics2->speed_score - (int)$metrics1->speed_score,
                'pause_score' => (int)$metrics2->pause_score - (int)$metrics1->pause_score,
                'tone_score' => (int)$metrics2->tone_score - (int)$metrics1->tone_score,
                'volume_score' => (int)$metrics2->volume_score - (int)$metrics1->volume_score,
                'energy_score' => (int)$metrics2->energy_score - (int)$metrics1->energy_score,
                'clarity_score' => (int)$metrics2->clarity_score - (int)$metrics1->clarity_score,
                'wpm' => (float)$metrics2->words_per_minute - (float)$metrics1->words_per_minute,
                'filler_count' => (int)$metrics2->filler_count - (int)$metrics1->filler_count,
            ],
        ];

        return $this->render('analyses/compare', $data);
    }

    /**
     * Página de ejercicios de mejora vocal
     */
    public function exercises() {
        $category = $_GET['category'] ?? null;
        
        // Este método requeriría una tabla de ejercicios en BD
        $data = [
            'category' => $category,
            'exercises' => [], // Será poblado desde BD
        ];

        return $this->render('analyses/exercises', $data);
    }

    /**
     * Recibe y procesa métricas visuales desde el frontend
     * POST /api/v1/analyses/:analysisId/visual-metrics
     */
    public function receiveVisualMetrics(string $analysisId) {
        $user = auth_user();
        if (!$user) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        // Validate analysis belongs to user
        $analysis = $this->analysisService->getAnalysisForUser((int)$analysisId, (int)$user['id']);
        if (!$analysis) {
            return $this->json(['error' => 'Análisis no encontrado'], 404);
        }

        try {
            // Parse request body
            $rawData = file_get_contents('php://input');
            $data = json_decode($rawData, true);

            if (!$data) {
                return $this->json(['error' => 'JSON inválido'], 400);
            }

            // Create DTO from request
            $visualRequest = VisualMetricsRequestDTO::fromArray($data);
            
            // Create analysis DTO
            $dto = VisualMetricsDTO::fromRequest(
                (int)$analysisId,
                (int)$user['id'],
                $visualRequest
            );

            // Process visual metrics
            $metrics = $this->visualAnalysisService->processVisualMetrics($dto);

            return $this->json([
                'id' => $metrics->id,
                'analysis_id' => $metrics->analysis_id,
                'gaze_score' => $metrics->gaze_score,
                'posture_score' => $metrics->posture_score,
                'gesture_score' => $metrics->gesture_score,
                'overall_visual_score' => $metrics->overall_visual_score,
                'warnings' => $metrics->getWarnings(),
                'recommendations' => $metrics->getRecommendations()
            ], 201);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Obtiene métricas visuales detalladas
     * GET /api/v1/visual-metrics/:id
     */
    public function visualMetrics(string $metricsId) {
        $user = auth_user();
        if (!$user) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $metrics = $this->visualMetricsRepo->findById((int)$metricsId);
        if (!$metrics || (int)$metrics->user_id !== (int)$user['id']) {
            return $this->json(['error' => 'Métricas visuales no encontradas'], 404);
        }

        return $this->json([
            'id' => $metrics->id,
            'analysis_id' => $metrics->analysis_id,
            'gaze_score' => $metrics->gaze_score,
            'gaze_grade' => $metrics->getGazeGrade(),
            'posture_score' => $metrics->posture_score,
            'posture_grade' => $metrics->getPostureGrade(),
            'gesture_score' => $metrics->gesture_score,
            'gesture_grade' => $metrics->getGestureGrade(),
            'overall_visual_score' => $metrics->overall_visual_score,
            'eye_contact_percentage' => $metrics->eye_contact_percentage,
            'eye_contact_status' => $metrics->getEyeContactStatus(),
            'downward_gaze_count' => $metrics->downward_gaze_count,
            'downward_gaze_percentage' => $metrics->downward_gaze_percentage,
            'lateral_gaze_count' => $metrics->lateral_gaze_count,
            'head_movements_total' => $metrics->head_movements_total,
            'head_movements_per_second' => $metrics->head_movements_per_second,
            'head_stability_score' => $metrics->head_stability_score,
            'spine_angle' => $metrics->spine_angle,
            'shoulder_alignment' => $metrics->shoulder_alignment,
            'posture_status' => $metrics->getPostureStatus(),
            'gesture_count' => $metrics->gesture_count,
            'gestures_per_minute' => $metrics->gestures_per_minute,
            'nervous_gestures_count' => $metrics->nervous_gestures_count,
            'notes_detected' => $metrics->notes_detected,
            'note_reading_probability' => $metrics->note_reading_probability,
            'summary' => $metrics->getSummary(),
            'warnings' => $metrics->getWarnings(),
            'recommendations' => $metrics->getRecommendations(),
            'created_at' => $metrics->created_at,
            'updated_at' => $metrics->updated_at
        ]);
    }

    /**
     * Estadísticas visuales semanales
     * GET /api/v1/visual-metrics/weekly/:userId
     */
    public function visualWeeklyStats() {
        $user = auth_user();
        if (!$user) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $stats = $this->visualMetricsRepo->getWeeklyStats((int)$user['id']);

        return $this->json([
            'period' => 'weekly',
            'user_id' => $user['id'],
            'stats' => $stats
        ]);
    }

    /**
     * Estadísticas visuales mensuales
     * GET /api/v1/visual-metrics/monthly/:userId
     */
    public function visualMonthlyStats() {
        $user = auth_user();
        if (!$user) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $stats = $this->visualMetricsRepo->getMonthlyStats((int)$user['id']);

        return $this->json([
            'period' => 'monthly',
            'user_id' => $user['id'],
            'stats' => $stats
        ]);
    }

    /**
     * Compara análisis visual vs vocal
     * GET /api/v1/analyses/:id/combined
     */
    public function combineAnalyses(string $analysisId) {
        $user = auth_user();
        if (!$user) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $analysis = $this->analysisService->getAnalysisForUser((int)$analysisId, (int)$user['id']);
        if (!$analysis) {
            return $this->json(['error' => 'Análisis no encontrado'], 404);
        }

        $voiceMetrics = $this->voiceMetricsRepo->findByAnalysisId((int)$analysisId);
        $visualMetrics = $this->visualMetricsRepo->findByAnalysisId((int)$analysisId);

        // Combine scores
        $voiceScore = $voiceMetrics ? (int)$voiceMetrics->overall_score : 0;
        $visualScore = $visualMetrics ? (int)$visualMetrics->overall_visual_score : 0;
        $combinedScore = ($voiceScore + $visualScore) / 2;

        $feedback = $this->generateSynergyFeedback($voiceMetrics, $visualMetrics);

        return $this->json([
            'analysis' => $analysis,
            'voice_metrics' => $voiceMetrics ? $voiceMetrics->toArray() : null,
            'visual_metrics' => $visualMetrics ? [
                'gaze_score' => $visualMetrics->gaze_score,
                'posture_score' => $visualMetrics->posture_score,
                'gesture_score' => $visualMetrics->gesture_score,
                'overall_visual_score' => $visualMetrics->overall_visual_score
            ] : null,
            'combined_score' => round($combinedScore, 2),
            'voice_weight' => 50,
            'visual_weight' => 50,
            'synergy_feedback' => $feedback
        ]);
    }

    /**
     * Generate synergy feedback between voice and visual metrics
     */
    private function generateSynergyFeedback($voiceMetrics, $visualMetrics): string {
        if (!$voiceMetrics || !$visualMetrics) {
            return 'Análisis incompleto. Se requieren métricas de voz y visual.';
        }

        $voiceScore = (int)$voiceMetrics->overall_score;
        $visualScore = (int)$visualMetrics->overall_visual_score;
        $diff = abs($voiceScore - $visualScore);

        if ($diff < 10) {
            return 'Excelente coordinación entre voz y lenguaje corporal. Mantén este equilibrio.';
        } elseif ($diff < 20) {
            return 'Buena coordinación. Intenta mejorar el área más débil para mayor impacto.';
        } elseif ($voiceScore > $visualScore + 20) {
            return 'Tu voz es fuerte pero tu lenguaje corporal necesita mejora. Trabaja en postura y gestos.';
        } elseif ($visualScore > $voiceScore + 20) {
            return 'Tu lenguaje corporal es excelente pero tu voz necesita ajustes. Trabaja en entonación y clarity.';
        }

        return 'Trabaja en la coordinación entre voz y lenguaje corporal para mayor impacto.';
    }

    /**
     * Generar retroalimentación inteligente personalizada
     * POST /api/v1/analyses/:analysisId/feedback
     */
    public function generateFeedback(string $analysisId) {
        $user = auth_user();
        if (!$user) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $analysis = $this->analysisService->getAnalysisForUser((int)$analysisId, (int)$user['id']);
        if (!$analysis) {
            return $this->json(['error' => 'Análisis no encontrado'], 404);
        }

        try {
            $practiceType = $_POST['practice_type'] ?? 'pitch';
            
            // Generate comprehensive feedback
            $feedback = $this->feedbackService->generateFeedback(
                (int)$analysisId,
                (int)$user['id'],
                $practiceType
            );

            return $this->json([
                'id' => $feedback->id,
                'overall_score' => round($feedback->overall_score, 1),
                'progress_indicator' => $feedback->progress_indicator,
                'confidence_score' => round($feedback->confidence_score, 1),
                'executive_summary' => $feedback->executive_summary,
                'motivational_message' => $feedback->motivational_message,
                'strengths' => $feedback->getStrengths(),
                'improvements' => $feedback->getImprovements(),
                'recommendations' => $feedback->getRecommendations(),
                'exercises' => $feedback->getExercises(),
                'trend' => $feedback->trend,
                'improvement_vs_last' => round($feedback->improvement_vs_last, 1),
                'primary_focus_area' => $feedback->primary_focus_area,
                'secondary_focus_area' => $feedback->secondary_focus_area
            ], 201);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Obtener retroalimentación existente
     * GET /api/v1/feedback/:id
     */
    public function getFeedback(string $feedbackId) {
        $user = auth_user();
        if (!$user) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $feedback = $this->feedbackRepo->findById((int)$feedbackId);
        if (!$feedback || (int)$feedback->user_id !== (int)$user['id']) {
            return $this->json(['error' => 'Retroalimentación no encontrada'], 404);
        }

        return $this->json($feedback->getCompleteReport());
    }

    /**
     * Obtener retroalimentación por análisis
     * GET /api/v1/analyses/:analysisId/feedback
     */
    public function getFeedbackByAnalysis(string $analysisId) {
        $user = auth_user();
        if (!$user) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $analysis = $this->analysisService->getAnalysisForUser((int)$analysisId, (int)$user['id']);
        if (!$analysis) {
            return $this->json(['error' => 'Análisis no encontrado'], 404);
        }

        $feedback = $this->feedbackRepo->findByAnalysisId((int)$analysisId);
        if (!$feedback) {
            return $this->json(['error' => 'Retroalimentación no disponible'], 404);
        }

        return $this->json($feedback->getCompleteReport());
    }

    /**
     * Estadísticas de retroalimentación semanales
     * GET /api/v1/feedback/weekly
     */
    public function feedbackWeeklyStats() {
        $user = auth_user();
        if (!$user) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $stats = $this->feedbackRepo->getWeeklyStats((int)$user['id']);

        return $this->json([
            'period' => 'weekly',
            'user_id' => $user['id'],
            'stats' => $stats
        ]);
    }

    /**
     * Estadísticas de retroalimentación mensuales
     * GET /api/v1/feedback/monthly
     */
    public function feedbackMonthlyStats() {
        $user = auth_user();
        if (!$user) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $stats = $this->feedbackRepo->getMonthlyStats((int)$user['id']);

        return $this->json([
            'period' => 'monthly',
            'user_id' => $user['id'],
            'stats' => $stats
        ]);
    }

    /**
     * Obtener resumen de progreso del usuario
     * GET /api/v1/user/feedback-summary
     */
    public function feedbackSummary() {
        $user = auth_user();
        if (!$user) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $summary = $this->feedbackRepo->getUserSummary((int)$user['id']);

        return $this->json($summary);
    }
}
