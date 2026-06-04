<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\AnalysisRepository;
use App\Models\Analysis;
use App\Core\Database;

class AnalysisService {
    private AnalysisRepository $repository;

    public function __construct() {
        $this->repository = new AnalysisRepository();
    }

    public function getAnalysisForUser(int $analysisId, int $userId): ?array {
        $analysis = $this->repository->findById($analysisId);
        if (!$analysis || (int)$analysis->user_id !== $userId) {
            return null;
        }
        
        return $this->repository->findWithFeedbacks($analysisId);
    }

    public function getUserProgress(int $userId, int $days = 30): array {
        return $this->repository->getProgressByUser($userId, $days);
    }

    public function getTopScores(int $userId): array {
        return $this->repository->getTopScoresByUser($userId);
    }

    /**
     * Creates a mock analysis but uses REAL Whisper transcription if file provided
     */
    public function createMockAnalysis(int $recordingId, int $userId, string $videoPath = null): Analysis {
        $analysis = $this->repository->create([
            'recording_id' => $recordingId,
            'user_id' => $userId,
            'status' => Analysis::STATUS_COMPLETED
        ]);
        
        $db = Database::getInstance()->getConnection();
        
        // Generate random realistic scores
        $vScore = rand(75, 95);
        $bScore = rand(65, 92);
        $cScore = rand(70, 96);
        $composite = round(($vScore*0.35) + ($bScore*0.35) + ($cScore*0.3), 2);
        
        // Get real transcription if path exists
        $transcriptionText = 'Hola, me llamo Juan. Y, eh, bueno, hoy quiero hablarles de mi proyecto. Es una plataforma muy innovadora que resuelve un problema grande, o sea, la comunicación.';
        
        if ($videoPath && file_exists($videoPath)) {
            $openAi = new OpenAIService();
            $realTranscription = $openAi->transcribeAudio($videoPath);
            if (!empty($realTranscription) && !str_starts_with($realTranscription, 'Error')) {
                $transcriptionText = $realTranscription;
            } else if (str_starts_with($realTranscription, 'Error')) {
                $transcriptionText = $realTranscription; // Show the error to user
            }
        }

        // Update analysis row
        $this->repository->update((int)$analysis->id, [
            'voice_score' => $vScore,
            'body_score' => $bScore,
            'content_score' => $cScore,
            'composite_score' => $composite,
            'transcription_text' => $transcriptionText,
            'voice_engine_status' => 'completed',
            'body_engine_status' => 'completed',
            'content_engine_status' => 'completed'
        ]);

        $id = $analysis->id;

        // Insert mock voice metrics
        try {
            $stmt = $db->prepare("INSERT INTO voice_metrics (analysis_id, words_per_minute, pause_count, pitch_variation_score, volume_consistency_score, filler_word_count, filler_words_detail) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$id, rand(110, 160), rand(5, 15), $vScore, rand(80, 95), 3, '{"eh":1, "bueno":1, "osea":1}']);
        } catch (\Exception $e) {}

        // Insert mock visual metrics
        try {
            $stmt = $db->prepare("INSERT INTO visual_metrics (analysis_id, posture_score, eye_contact_score, eye_contact_camera_pct, gesture_score, facial_expression_score, body_sway_score) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$id, $bScore, rand(70, 90), rand(60, 85), rand(75, 90), rand(70, 85), rand(80, 95)]);
        } catch (\Exception $e) {}

        // Insert mock content metrics
        try {
            $stmt = $db->prepare("INSERT INTO content_metrics (analysis_id, structure_score, vocabulary_score, persuasion_score, coherence_score, sentiment_score, sentiment_label) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$id, $cScore, rand(70, 85), rand(65, 90), rand(75, 95), 0.4, 'positive']);
        } catch (\Exception $e) {}

        // Insert mock feedbacks
        try {
            $feedbacks = [
                ['voice', 'competent', 'Buen ritmo, pero cuidado con las muletillas', 'Tu volumen es excelente y proyectas confianza. El ritmo es constante.', 'Usaste 3 muletillas que distraen. Intenta pausar en lugar de decir "eh".'],
                ['body', 'developing', 'Mejora el contacto visual', 'Mantienes una postura recta y profesional. Tus manos acompañan bien el mensaje.', 'A veces miras hacia abajo, trata de mirar directamente a la cámara el 80% del tiempo.'],
                ['content', 'proficient', 'Estructura clara y persuasiva', 'El problema que resuelves quedó muy claro desde el principio. Buen cierre.', 'Podrías usar vocabulario más técnico o específico para darle más peso a tu solución.']
            ];
            
            $stmt = $db->prepare("INSERT INTO feedbacks (analysis_id, section, score_label, headline, body_text, positive_points, improvement_areas) VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($feedbacks as $fb) {
                $stmt->execute([$id, $fb[0], $fb[1], $fb[2], $fb[3], json_encode([$fb[3]]), json_encode([$fb[4]])]);
            }
        } catch (\Exception $e) {}
        
        return $this->repository->findById((int)$analysis->id);
    }
}
