<?php

namespace App\Services;

use App\Models\Feedback;
use App\Models\VoiceMetrics;
use App\Models\VisualMetrics;
use App\Repositories\FeedbackRepository;
use App\Repositories\VoiceMetricsRepository;
use App\Repositories\VisualMetricsRepository;
use App\DTOs\FeedbackDTO;
use App\DTOs\StrengthDTO;
use App\DTOs\ImprovementDTO;
use App\DTOs\RecommendationDTO;
use App\DTOs\ExerciseDTO;

/**
 * FeedbackService
 * 
 * Servicio inteligente para generar retroalimentación personalizada
 * Combina métricas verbales y visuales para proporcionar análisis completo
 * Genera fortalezas, mejoras, recomendaciones y ejercicios personalizados
 */
class FeedbackService
{
    private FeedbackRepository $feedbackRepo;
    private VoiceMetricsRepository $voiceRepo;
    private VisualMetricsRepository $visualRepo;

    private array $exerciseLibrary = [];
    private array $recommendationTemplates = [];

    public function __construct()
    {
        $this->feedbackRepo = new FeedbackRepository();
        $this->voiceRepo = new VoiceMetricsRepository();
        $this->visualRepo = new VisualMetricsRepository();

        $this->initializeLibraries();
    }

    /**
     * Generar retroalimentación completa para una sesión de práctica
     */
    public function generateFeedback(int $analysisId, int $userId, string $practiceType): Feedback
    {
        // 1. Obtener métricas
        $voiceMetrics = $this->voiceRepo->findByAnalysisId($analysisId);
        $visualMetrics = $this->visualRepo->findByAnalysisId($analysisId);

        if (!$voiceMetrics || !$visualMetrics) {
            throw new \Exception("No se encontraron métricas para el análisis {$analysisId}");
        }

        // 2. Calcular scores combinados
        $dto = new FeedbackDTO($analysisId, $userId, $practiceType);
        $dto->voice_impact = $voiceMetrics->overall_voice_score;
        $dto->visual_impact = $visualMetrics->overall_visual_score;
        $dto->content_impact = $this->calculateContentScore($voiceMetrics, $practiceType);
        $dto->overall_score = $this->calculateOverallScore($dto);

        // 3. Generar análisis
        $this->analyzeStrengths($dto, $voiceMetrics, $visualMetrics);
        $this->analyzeImprovements($dto, $voiceMetrics, $visualMetrics);
        $this->generateRecommendations($dto, $voiceMetrics, $visualMetrics, $practiceType);
        $this->generateExercises($dto, $practiceType);

        // 4. Generar textos motivadores
        $dto->executive_summary = $this->generateExecutiveSummary($dto);
        $dto->motivational_message = $this->generateMotivationalMessage($dto, $userId);

        // 5. Calcular progreso
        $lastFeedback = $this->getLastFeedback($userId, $practiceType);
        if ($lastFeedback) {
            $dto->improvement_vs_last = $dto->overall_score - $lastFeedback['overall_score'];
            $dto->trend = $this->calculateTrend($userId, $practiceType);
        }

        // 6. Establecer indicadores
        $dto->progress_indicator = $this->getProgressIndicator($dto->overall_score);
        $dto->confidence_score = $this->calculateConfidenceScore($voiceMetrics, $visualMetrics);
        $dto->primary_focus_area = $this->getPrimaryFocusArea($dto);
        $dto->secondary_focus_area = $this->getSecondaryFocusArea($dto);

        // 7. Persisten ciar
        return $this->saveFeedback($dto);
    }

    /**
     * Analizar y detectar fortalezas
     */
    private function analyzeStrengths(FeedbackDTO $dto, VoiceMetrics $voiceMetrics, VisualMetrics $visualMetrics): void
    {
        // Fortalezas de voz
        if ($voiceMetrics->clarity_score > 80) {
            $dto->addStrength(new StrengthDTO(
                'voice',
                'Claridad Excelente',
                'Tu pronunciación es clara y fácil de entender. Mantienes una dicción precisa.',
                0.95,
                'clarity_score'
            ));
        }

        if ($voiceMetrics->pace_score > 75) {
            $dto->addStrength(new StrengthDTO(
                'voice',
                'Ritmo Bien Controlado',
                'Tu velocidad de habla es apropiada. No hablas demasiado rápido ni lento.',
                0.90,
                'pace_score'
            ));
        }

        if ($voiceMetrics->energy_score > 80) {
            $dto->addStrength(new StrengthDTO(
                'voice',
                'Energía y Entusiasmo',
                'Transmites energía y convicción. Tu tono es dinámico y atractivo.',
                0.90,
                'energy_score'
            ));
        }

        if ($voiceMetrics->filler_words < 5) {
            $dto->addStrength(new StrengthDTO(
                'voice',
                'Pocas Palabras de Relleno',
                'Utilizas muy pocas palabras de relleno (um, eh, uh). Tu discurso fluye naturalmente.',
                0.85,
                'filler_words'
            ));
        }

        // Fortalezas visuales
        if ($visualMetrics->eye_contact_percentage > 70) {
            $dto->addStrength(new StrengthDTO(
                'visual',
                'Contacto Visual Consistente',
                'Mantienes buen contacto visual con tu audiencia. Miras directamente a la cámara.',
                0.90,
                'eye_contact_percentage'
            ));
        }

        if ($visualMetrics->posture_score > 80) {
            $dto->addStrength(new StrengthDTO(
                'visual',
                'Postura Segura',
                'Tu postura corporal es erguida y transmite confianza. Proyectas presencia.',
                0.88,
                'posture_score'
            ));
        }

        if ($visualMetrics->gesture_count >= 8 && $visualMetrics->gesture_count <= 12) {
            $dto->addStrength(new StrengthDTO(
                'visual',
                'Uso Adecuado de Gestos',
                'Utilizas gestos ilustradores para enfatizar tus puntos. Son naturales y coherentes.',
                0.85,
                'gesture_count'
            ));
        }

        if ($visualMetrics->head_stability_score > 0.8) {
            $dto->addStrength(new StrengthDTO(
                'visual',
                'Cabeza Estable',
                'Mantienes la cabeza estable durante tu presentación. No hay movimientos excesivos.',
                0.82,
                'head_stability_score'
            ));
        }

        // Fortalezas de contenido
        if ($voiceMetrics->structure_score > 80) {
            $dto->addStrength(new StrengthDTO(
                'content',
                'Estructura Clara',
                'Tu presentación tiene una estructura lógica y fácil de seguir.',
                0.85,
                'structure_score'
            ));
        }

        if ($voiceMetrics->pace_score > 70 && $visualMetrics->downward_gaze_count < 5) {
            $dto->addStrength(new StrengthDTO(
                'content',
                'Fluidez Natural',
                'Hablas con fluidez sin parecer memorizado. Tu discurso suena natural.',
                0.80,
                'combined_metrics'
            ));
        }
    }

    /**
     * Analizar y detectar áreas de mejora
     */
    private function analyzeImprovements(FeedbackDTO $dto, VoiceMetrics $voiceMetrics, VisualMetrics $visualMetrics): void
    {
        // Mejoras de voz
        if ($voiceMetrics->clarity_score < 60) {
            $dto->addImprovement(new ImprovementDTO(
                'voice',
                'Claridad de Dicción',
                'Tu pronunciación podría ser más clara. Algunos sonidos son difíciles de entender.',
                4,
                'clarity_score',
                $voiceMetrics->clarity_score,
                80
            ));
        }

        if ($voiceMetrics->filler_words > 15) {
            $dto->addImprovement(new ImprovementDTO(
                'voice',
                'Palabras de Relleno Excesivas',
                'Utilizas demasiadas palabras de relleno (um, eh, uh). Intenta hacer pausas silenciosas.',
                3,
                'filler_words',
                $voiceMetrics->filler_words,
                5
            ));
        }

        if ($voiceMetrics->pace_score < 60 || $voiceMetrics->pace_score > 85) {
            $severity = $voiceMetrics->pace_score < 60 ? 4 : 3;
            $issue = $voiceMetrics->pace_score < 60 ? 'lento' : 'rápido';
            $dto->addImprovement(new ImprovementDTO(
                'voice',
                "Ritmo de Habla Muy {$issue}",
                $voiceMetrics->pace_score < 60 
                    ? 'Hablas demasiado lentamente. Aumenta tu velocidad para mantener interés.'
                    : 'Hablas demasiado rápido. Ralentiza para que te entiendan mejor.',
                $severity,
                'pace_score',
                $voiceMetrics->pace_score,
                70
            ));
        }

        if ($voiceMetrics->energy_score < 50) {
            $dto->addImprovement(new ImprovementDTO(
                'voice',
                'Falta de Energía',
                'Tu tono suena monótono o sin entusiasmo. Aumenta la energía y variación.',
                4,
                'energy_score',
                $voiceMetrics->energy_score,
                75
            ));
        }

        // Mejoras visuales
        if ($visualMetrics->eye_contact_percentage < 50) {
            $dto->addImprovement(new ImprovementDTO(
                'visual',
                'Contacto Visual Insuficiente',
                'No mantienes suficiente contacto visual. Mira más hacia la cámara.',
                5,
                'eye_contact_percentage',
                $visualMetrics->eye_contact_percentage,
                75
            ));
        }

        if ($visualMetrics->posture_score < 60) {
            $dto->addImprovement(new ImprovementDTO(
                'visual',
                'Postura Deficiente',
                'Tu postura corporal necesita mejora. Siéntate o párate más erguido.',
                4,
                'posture_score',
                $visualMetrics->posture_score,
                80
            ));
        }

        if ($visualMetrics->gesture_count < 3) {
            $dto->addImprovement(new ImprovementDTO(
                'visual',
                'Pocos Gestos',
                'Utilizas muy pocos gestos. Los gestos ayudan a comunicar y captar atención.',
                2,
                'gesture_count',
                $visualMetrics->gesture_count,
                10
            ));
        }

        if ($visualMetrics->head_movements_per_second > 3) {
            $dto->addImprovement(new ImprovementDTO(
                'visual',
                'Movimiento Excesivo de Cabeza',
                'Tu cabeza se mueve demasiado. Estabilízala para proyectar confianza.',
                3,
                'head_movements_per_second',
                $visualMetrics->head_movements_per_second,
                2
            ));
        }

        if ($visualMetrics->downward_gaze_count > 10) {
            $dto->addImprovement(new ImprovementDTO(
                'visual',
                'Muchas Miradas Hacia Abajo',
                'Miras hacia abajo demasiadas veces. Parece que estés leyendo notas.',
                3,
                'downward_gaze_count',
                $visualMetrics->downward_gaze_count,
                5
            ));
        }
    }

    /**
     * Generar recomendaciones personalizadas
     */
    private function generateRecommendations(FeedbackDTO $dto, VoiceMetrics $voiceMetrics, VisualMetrics $visualMetrics, string $practiceType): void
    {
        foreach ($dto->improvements as $improvement) {
            if ($improvement->severity >= 3) {
                $recommendation = $this->mapImprovementToRecommendation($improvement, $practiceType);
                $dto->addRecommendation($recommendation);
            }
        }

        // Recomendaciones adicionales por tipo de práctica
        if ($practiceType === 'pitch') {
            if ($dto->overall_score < 70) {
                $dto->addRecommendation(new RecommendationDTO(
                    'alta',
                    'content',
                    'Refina tu Propuesta de Valor',
                    'Tu pitch necesita ser más convincente. Enfócate en el problema y solución.',
                    'Revisa tu pitch. Asegúrate de que sea claro, conciso y persuasivo.'
                ));
            }
        }

        if ($practiceType === 'presentation') {
            if ($voiceMetrics->structure_score < 60) {
                $dto->addRecommendation(new RecommendationDTO(
                    'muy_alta',
                    'content',
                    'Mejora la Estructura',
                    'Tu presentación no tiene una estructura clara: Introducción, Desarrollo, Conclusión.',
                    'Reorganiza tu presentación con una estructura clara y lógica.'
                ));
            }
        }
    }

    /**
     * Generar ejercicios personalizados
     */
    private function generateExercises(FeedbackDTO $dto, string $practiceType): void
    {
        $exercisesAdded = [];

        // Ejercicios basados en mejoras
        foreach ($dto->improvements as $improvement) {
            $key = $improvement->category . '_' . $improvement->title;
            if (!in_array($key, $exercisesAdded)) {
                $exercises = $this->getExercisesForImprovement($improvement->category, $improvement->title);
                foreach ($exercises as $exercise) {
                    $dto->addExercise($exercise);
                    $exercisesAdded[] = $key;
                }
            }
        }

        // Máximo 5 ejercicios
        if (count($dto->exercises) > 5) {
            $dto->exercises = array_slice($dto->exercises, 0, 5);
        }
    }

    /**
     * Calcular score de contenido
     */
    private function calculateContentScore(VoiceMetrics $voice, string $practiceType): float
    {
        $baseScore = $voice->structure_score ?? 70;

        return match ($practiceType) {
            'pitch' => ($baseScore + $voice->clarity_score) / 2,
            'presentation' => ($baseScore + $voice->pace_score) / 2,
            'speech' => ($baseScore + $voice->energy_score) / 2,
            'interview' => ($baseScore + $voice->filler_words < 5 ? 80 : 60) / 2,
            default => $baseScore
        };
    }

    /**
     * Calcular score general combinado
     */
    private function calculateOverallScore(FeedbackDTO $dto): float
    {
        return ($dto->voice_impact * 0.40) +
               ($dto->visual_impact * 0.40) +
               ($dto->content_impact * 0.20);
    }

    /**
     * Generar resumen ejecutivo
     */
    private function generateExecutiveSummary(FeedbackDTO $dto): string
    {
        $scoreFeedback = match (true) {
            $dto->overall_score >= 85 => 'Excelente desempeño',
            $dto->overall_score >= 70 => 'Buen desempeño',
            $dto->overall_score >= 50 => 'Desempeño regular',
            default => 'Necesita mejora significativa'
        };

        $strengthsText = count($dto->strengths) > 0 
            ? 'Destacan tus ' . count($dto->strengths) . ' fortalezas principales.'
            : 'Tienes oportunidades de mejora.';

        $focusText = '';
        if ($dto->primary_focus_area) {
            $focusText = " Enfócate principalmente en: {$dto->primary_focus_area}.";
        }

        return "Tu presentación mostró {$scoreFeedback}. {$strengthsText}{$focusText} Sigue practicando con los ejercicios sugeridos para mejorar continuamente.";
    }

    /**
     * Generar mensaje motivador personalizado
     */
    private function generateMotivationalMessage(FeedbackDTO $dto, int $userId): string
    {
        $messages = [
            'excelente' => [
                '¡Excelente trabajo! Mantén este nivel y continuarás mejorando.',
                '¡Wow! Tu desempeño fue sobresaliente. Eres un modelo a seguir.',
                '¡Felicidades! Alcanzaste un nivel profesional muy sólido.'
            ],
            'muy_bueno' => [
                'Muy bien. Estás en el camino correcto. Pequeños ajustes te llevarán al nivel excelente.',
                'Buen progreso. Enfócate en las áreas sugeridas y verás mejoras significativas.',
                'Tu desempeño es sólido. Con dedicación, llegarás a la excelencia.'
            ],
            'bueno' => [
                'Vamos bien. Trabajar en los aspectos sugeridos te ayudará a avanzar más rápido.',
                'Estás avanzando. Mantén la consistencia y verás cambios notables pronto.',
                'Tienes potencial. Aprovecha los ejercicios para acelerar tu desarrollo.'
            ],
            'necesita_mejora' => [
                'Es un buen punto de partida. Enfócate en los ejercicios y verás cambios rápidos.',
                'No te desanimes. Cada práctica es oportunidad de mejorar. Sigue adelante.',
                'Tienes espacio para crecer. Los ejercicios te ayudarán a alcanzar tu potencial.'
            ]
        ];

        $categoryMessages = $messages[$dto->progress_indicator] ?? $messages['bueno'];
        return $categoryMessages[array_rand($categoryMessages)];
    }

    /**
     * Calcular tendencia de progreso
     */
    private function calculateTrend(int $userId, string $practiceType): string
    {
        $recent = $this->feedbackRepo->findByUser($userId, 5);
        
        if (count($recent) < 2) {
            return 'estable';
        }

        $scores = array_column($recent, 'overall_score');
        $oldAvg = array_sum(array_slice($scores, -3)) / min(3, count($scores));
        $newAvg = $scores[0];

        if ($newAvg > $oldAvg + 5) {
            return 'mejorando';
        } elseif ($newAvg < $oldAvg - 5) {
            return 'decayendo';
        }

        return 'estable';
    }

    /**
     * Obtener indicador de progreso
     */
    private function getProgressIndicator(float $score): string
    {
        return match (true) {
            $score >= 85 => 'excelente',
            $score >= 70 => 'muy_bueno',
            $score >= 50 => 'bueno',
            default => 'necesita_mejora'
        };
    }

    /**
     * Calcular score de confianza
     */
    private function calculateConfidenceScore(VoiceMetrics $voice, VisualMetrics $visual): float
    {
        $voiceConfidence = ($voice->clarity_score + $voice->energy_score) / 2;
        $visualConfidence = ($visual->posture_score + $visual->eye_contact_percentage) / 2;

        return ($voiceConfidence + $visualConfidence) / 2;
    }

    /**
     * Obtener área de enfoque principal
     */
    private function getPrimaryFocusArea(FeedbackDTO $dto): string
    {
        if (empty($dto->improvements)) {
            return 'Mantener Consistencia';
        }

        $maxSeverity = 0;
        $primary = $dto->improvements[0]->title;

        foreach ($dto->improvements as $improvement) {
            if ($improvement->severity > $maxSeverity) {
                $maxSeverity = $improvement->severity;
                $primary = $improvement->title;
            }
        }

        return $primary;
    }

    /**
     * Obtener área de enfoque secundaria
     */
    private function getSecondaryFocusArea(FeedbackDTO $dto): string
    {
        if (count($dto->improvements) < 2) {
            return '';
        }

        $sorted = $dto->improvements;
        usort($sorted, fn($a, $b) => $b->severity <=> $a->severity);

        return $sorted[1]->title ?? '';
    }

    /**
     * Mapear mejora a recomendación
     */
    private function mapImprovementToRecommendation(ImprovementDTO $improvement, string $practiceType): RecommendationDTO
    {
        $templates = [
            'Claridad de Dicción' => [
                'priority' => 'alta',
                'text' => 'Practica técnicas de dicción. Articula cada palabra claramente.',
                'action' => 'Haz ejercicios de pronunciación diaria. Grábate y escúchate.'
            ],
            'Palabras de Relleno Excesivas' => [
                'priority' => 'media',
                'text' => 'Reemplaza palabras de relleno por pausas silenciosas.',
                'action' => 'Cuando sientas la tentación de decir "um", haz una pausa de 1 segundo.'
            ],
            'Ritmo de Habla Muy lento' => [
                'priority' => 'media',
                'text' => 'Aumenta tu velocidad de habla para mantener interés.',
                'action' => 'Practica hablando 20% más rápido que lo normal.'
            ],
            'Ritmo de Habla Muy rápido' => [
                'priority' => 'media',
                'text' => 'Ralentiza tu velocidad para que te entiendan mejor.',
                'action' => 'Practica hablando más lentamente, haciendo pausas entre frases.'
            ],
            'Falta de Energía' => [
                'priority' => 'alta',
                'text' => 'Aumenta el dinamismo de tu tono. Varía el volumen y entonación.',
                'action' => 'Practica con más entusiasmo. Imagina que hablas con amigos entusiastas.'
            ],
            'Contacto Visual Insuficiente' => [
                'priority' => 'muy_alta',
                'text' => 'Mantén contacto visual directo con la cámara.',
                'action' => 'Practica mirando la cámara durante todo tu discurso. Evita distracciones.'
            ],
            'Postura Deficiente' => [
                'priority' => 'alta',
                'text' => 'Mejora tu postura corporal. Proyecta confianza.',
                'action' => 'Siéntate o párate erguido con hombros hacia atrás. Mantén la cabeza hacia arriba.'
            ],
            'Pocos Gestos' => [
                'priority' => 'baja',
                'text' => 'Utiliza más gestos para enfatizar tus puntos.',
                'action' => 'Practica usando gestos ilustradores. Complementa tus palabras con movimientos.'
            ],
            'Movimiento Excesivo de Cabeza' => [
                'priority' => 'media',
                'text' => 'Estabiliza tu cabeza. Proyecta calma y confianza.',
                'action' => 'Practica manteniéndola inmóvil. Solo pequeños movimientos naturales.'
            ],
            'Muchas Miradas Hacia Abajo' => [
                'priority' => 'alta',
                'text' => 'No leas notas. Memoriza tu contenido o practica más.',
                'action' => 'Memoriza los puntos clave. Practica hasta sentirte seguro sin depender de notas.'
            ]
        ];

        $template = $templates[$improvement->title] ?? [
            'priority' => 'media',
            'text' => 'Mejora el aspecto identificado para optimizar tu desempeño.',
            'action' => 'Practica enfocándote en este área específica.'
        ];

        return new RecommendationDTO(
            $template['priority'],
            $improvement->category,
            $improvement->title,
            $template['text'],
            $template['action']
        );
    }

    /**
     * Obtener ejercicios para una mejora específica
     */
    private function getExercisesForImprovement(string $category, string $improvementTitle): array
    {
        $exercises = [];

        if ($category === 'voice') {
            if (strpos($improvementTitle, 'Claridad') !== false) {
                $exercises[] = new ExerciseDTO(
                    'articulation-drill',
                    'Ejercicio de Articulación',
                    'Practica la pronunciación clara de consonantes y vocales.',
                    'voice',
                    'principiante',
                    15,
                    '1. Repite trabalenguas lentamente\n2. Exagera la articulación\n3. Aumenta gradualmente la velocidad',
                    ['Mejora la claridad', 'Fortalece músculos faciales', 'Mejor pronunciación'],
                    'https://example.com/videos/articulation'
                );
            }

            if (strpos($improvementTitle, 'Palabras de Relleno') !== false) {
                $exercises[] = new ExerciseDTO(
                    'pause-practice',
                    'Práctica de Pausas Silenciosas',
                    'Aprende a hacer pausas estratégicas en lugar de palabras de relleno.',
                    'voice',
                    'principiante',
                    10,
                    '1. Prepara un discurso\n2. Identifica donde dirías "um"\n3. Reemplaza con pausa de 1 segundo',
                    ['Elimina muletillas', 'Discurso más profesional', 'Mejor fluidez'],
                    'https://example.com/videos/pause'
                );
            }

            if (strpos($improvementTitle, 'Ritmo') !== false) {
                $exercises[] = new ExerciseDTO(
                    'pace-control',
                    'Control de Velocidad',
                    'Practica hablando a velocidades diferentes para encontrar la óptima.',
                    'voice',
                    'intermedio',
                    20,
                    '1. Grábate a diferentes velocidades\n2. Escucha cuál es más clara\n3. Practica esa velocidad',
                    ['Mejor control de ritmo', 'Discurso más comprensible', 'Mayor impacto'],
                    'https://example.com/videos/pace'
                );
            }

            if (strpos($improvementTitle, 'Energía') !== false) {
                $exercises[] = new ExerciseDTO(
                    'vocal-variety',
                    'Variación Vocal',
                    'Aumenta la variación en volumen y entonación de tu voz.',
                    'voice',
                    'intermedio',
                    15,
                    '1. Lee un texto con mucha energía\n2. Varía el volumen (fuerte/suave)\n3. Cambia la entonación',
                    ['Voz más dinámica', 'Mayor engagement', 'Menos monotonía'],
                    'https://example.com/videos/vocal'
                );
            }
        }

        if ($category === 'visual') {
            if (strpos($improvementTitle, 'Contacto Visual') !== false) {
                $exercises[] = new ExerciseDTO(
                    'eye-contact-drill',
                    'Ejercicio de Contacto Visual',
                    'Entrena mantener contacto visual con la cámara durante presentaciones.',
                    'visual',
                    'principiante',
                    10,
                    '1. Habla directamente a la cámara\n2. Imagina que hablas con una persona\n3. Mantén la mirada durante 5 minutos',
                    ['Mejor conexión', 'Mayor confianza', 'Más persuasión'],
                    'https://example.com/videos/eye-contact'
                );
            }

            if (strpos($improvementTitle, 'Postura') !== false) {
                $exercises[] = new ExerciseDTO(
                    'posture-alignment',
                    'Alineación de Postura',
                    'Aprende la postura correcta para proyectar confianza.',
                    'visual',
                    'principiante',
                    10,
                    '1. Párate contra la pared\n2. Alinea cabeza, hombros, caderas\n3. Relaja los brazos',
                    ['Más confianza', 'Mejor presencia', 'Menos nerviosismo'],
                    'https://example.com/videos/posture'
                );
            }

            if (strpos($improvementTitle, 'Gestos') !== false) {
                $exercises[] = new ExerciseDTO(
                    'gesture-practice',
                    'Práctica de Gestos Ilustradores',
                    'Aprende a usar gestos que enfaticen tus palabras.',
                    'visual',
                    'intermedio',
                    15,
                    '1. Identifica puntos clave en tu discurso\n2. Crea gestos que los complementen\n3. Practica hasta que fluyan naturalmente',
                    ['Más expresivo', 'Mayor claridad', 'Mejor engagement'],
                    'https://example.com/videos/gestures'
                );
            }

            if (strpos($improvementTitle, 'Movimiento') !== false) {
                $exercises[] = new ExerciseDTO(
                    'head-stability',
                    'Estabilidad de Cabeza',
                    'Aprende a mantener la cabeza quieta durante presentaciones.',
                    'visual',
                    'principiante',
                    10,
                    '1. Practica con la cabeza inmóvil\n2. Solo pequeños movimientos naturales\n3. Mantén el enfoque en la cámara',
                    ['Más profesionalismo', 'Menor distracción', 'Mayor confianza'],
                    'https://example.com/videos/stability'
                );
            }
        }

        return $exercises;
    }

    /**
     * Obtener último feedback
     */
    private function getLastFeedback(int $userId, string $practiceType): ?array
    {
        $feedbacks = $this->feedbackRepo->findByUser($userId, 2);
        
        if (empty($feedbacks)) {
            return null;
        }

        foreach ($feedbacks as $feedback) {
            if ($feedback->practice_type === $practiceType && $feedback->status === 'final') {
                return $feedback->toArray();
            }
        }

        return null;
    }

    /**
     * Guardar feedback en base de datos
     */
    private function saveFeedback(FeedbackDTO $dto): Feedback
    {
        $feedback = new Feedback();
        $feedback->analysis_id = $dto->analysis_id;
        $feedback->user_id = $dto->user_id;
        $feedback->practice_type = $dto->practice_type;
        $feedback->overall_score = $dto->overall_score;
        $feedback->voice_impact = $dto->voice_impact;
        $feedback->visual_impact = $dto->visual_impact;
        $feedback->content_impact = $dto->content_impact;
        $feedback->strengths_json = json_encode(array_map(fn($s) => $s->toArray(), $dto->strengths));
        $feedback->improvements_json = json_encode(array_map(fn($i) => $i->toArray(), $dto->improvements));
        $feedback->recommendations_json = json_encode(array_map(fn($r) => $r->toArray(), $dto->recommendations));
        $feedback->exercises_json = json_encode(array_map(fn($e) => $e->toArray(), $dto->exercises));
        $feedback->executive_summary = $dto->executive_summary;
        $feedback->confidence_score = $dto->confidence_score;
        $feedback->motivational_message = $dto->motivational_message;
        $feedback->progress_indicator = $dto->progress_indicator;
        $feedback->improvement_vs_last = $dto->improvement_vs_last;
        $feedback->trend = $dto->trend;
        $feedback->total_recommendations = count($dto->recommendations);
        $feedback->total_exercises = count($dto->exercises);
        $feedback->primary_focus_area = $dto->primary_focus_area;
        $feedback->secondary_focus_area = $dto->secondary_focus_area;
        $feedback->status = 'final';

        $id = $this->feedbackRepo->create($feedback);
        $feedback->id = $id;

        return $feedback;
    }

    /**
     * Inicializar librerías (can be extended)
     */
    private function initializeLibraries(): void
    {
        // Libraries initialized via getExercisesForImprovement
    }
}
