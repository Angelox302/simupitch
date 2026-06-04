<?php
declare(strict_types=1);

/**
 * Voice Analysis Worker
 * 
 * Procesa jobs asíncrónos de análisis de voz desde la cola
 * 
 * Uso:
 *   php workers/VoiceAnalysisWorker.php process
 *   php workers/VoiceAnalysisWorker.php process-retries
 *   php workers/VoiceAnalysisWorker.php cleanup-old
 */

require_once dirname(__DIR__) . '/app/Core/Autoload.php';

use App\Repositories\VoiceAnalysisJobRepository;
use App\Repositories\RecordingRepository;
use App\Services\VoiceAnalysisService;

class VoiceAnalysisWorker {
    private VoiceAnalysisJobRepository $jobRepo;
    private RecordingRepository $recordingRepo;
    private VoiceAnalysisService $voiceService;
    private string $command;

    public function __construct() {
        $this->jobRepo = new VoiceAnalysisJobRepository();
        $this->recordingRepo = new RecordingRepository();
        $this->voiceService = new VoiceAnalysisService();
    }

    /**
     * Procesa todos los jobs pendientes
     */
    public function processJobs(): void {
        echo "[" . date('Y-m-d H:i:s') . "] Iniciando procesamiento de jobs de análisis de voz...\n";

        $jobs = $this->jobRepo->findPending(limit: 50);
        
        if (empty($jobs)) {
            echo "No hay jobs pendientes.\n";
            return;
        }

        echo "Encontrados " . count($jobs) . " jobs pendientes.\n";

        foreach ($jobs as $job) {
            $this->processJob($job);
        }

        echo "[" . date('Y-m-d H:i:s') . "] Procesamiento completado.\n";
    }

    /**
     * Procesa un job individual
     */
    private function processJob($job): void {
        try {
            echo "\n► Job {$job->id} (Recording #{$job->recording_id})...\n";

            // Obtiene la grabación
            $recording = $this->recordingRepo->findById($job->recording_id);
            if (!$recording) {
                throw new Exception("Recording #{$job->recording_id} not found");
            }

            // Procesa
            $startTime = microtime(true);
            $success = $this->voiceService->processJob(
                $job,
                $recording->storage_url,
                $recording->transcription ?? null
            );

            $elapsed = round((microtime(true) - $startTime) * 1000, 0);

            if ($success) {
                echo "✓ Job completado en {$elapsed}ms\n";
            } else {
                echo "✗ Job falló\n";
            }
        } catch (Exception $e) {
            $this->handleJobError($job, $e);
        }
    }

    /**
     * Procesa jobs que necesitan reintentarse
     */
    public function processRetries(): void {
        echo "[" . date('Y-m-d H:i:s') . "] Procesando reintentos de jobs fallidos...\n";

        $jobs = $this->jobRepo->findRetryable();
        
        if (empty($jobs)) {
            echo "No hay jobs para reintentar.\n";
            return;
        }

        echo "Encontrados " . count($jobs) . " jobs para reintentar.\n";

        foreach ($jobs as $job) {
            echo "\n⟳ Reintentando Job {$job->id} (Intento {$job->attempts} de {$job->max_attempts})...\n";
            $this->processJob($job);
        }

        echo "[" . date('Y-m-d H:i:s') . "] Reintentos completados.\n";
    }

    /**
     * Limpia jobs completados antiguos
     */
    public function cleanupOld(): void {
        echo "[" . date('Y-m-d H:i:s') . "] Limpiando jobs antiguos...\n";

        $daysToKeep = (int)($_ENV['VOICE_ANALYSIS_CLEANUP_DAYS'] ?? 30);
        $deleted = $this->jobRepo->deleteOldCompleted($daysToKeep);

        echo "Se eliminaron $deleted jobs completados hace más de $daysToKeep días.\n";
    }

    /**
     * Muestra estadísticas de procesamiento
     */
    public function showStats(): void {
        echo "\n=== Estadísticas de Análisis de Voz ===\n";

        $stats = $this->jobRepo->getStats();

        foreach ($stats as $stat) {
            $avgTime = isset($stat['avg_processing_time']) 
                ? round($stat['avg_processing_time'], 0) . 's' 
                : 'N/A';
            
            echo "{$stat['status']}: {$stat['count']} (tiempo promedio: {$avgTime})\n";
        }
    }

    /**
     * Maneja errores de job
     */
    private function handleJobError($job, Exception $e): void {
        $message = $e->getMessage();
        echo "✗ Error: $message\n";

        // Intenta reintentar si es posible
        if ($job->canRetry()) {
            $delay = (int)($_ENV['VOICE_ANALYSIS_RETRY_DELAY'] ?? 300);
            $this->jobRepo->scheduleRetry($job->id, $delay);
            echo "Programado reintento en {$delay} segundos.\n";
        } else {
            // Marca como fallido permanentemente
            $this->jobRepo->markFailed($job->id, $message);
            echo "Job marcado como fallido permanentemente.\n";
            
            // Opcional: Enviar alerta
            // $this->sendAlert("Voice analysis job #{$job->id} failed", $message);
        }
    }

    /**
     * Corre el worker
     */
    public function run(string $command): void {
        $this->command = $command;

        match($command) {
            'process' => $this->processJobs(),
            'process-retries' => $this->processRetries(),
            'cleanup-old' => $this->cleanupOld(),
            'stats' => $this->showStats(),
            'help' => $this->showHelp(),
            default => $this->showHelp(),
        };
    }

    /**
     * Muestra ayuda
     */
    private function showHelp(): void {
        echo <<<'HELP'
SimuPitch Voice Analysis Worker

Uso:
  php workers/VoiceAnalysisWorker.php <command>

Comandos disponibles:
  process           Procesa todos los jobs pendientes
  process-retries   Reintenta jobs fallidos
  cleanup-old       Limpia jobs completados antiguos
  stats             Muestra estadísticas de procesamiento
  help              Muestra esta ayuda

Ejemplos:
  php workers/VoiceAnalysisWorker.php process
  php workers/VoiceAnalysisWorker.php process-retries
  php workers/VoiceAnalysisWorker.php stats

Para usar como cron:
  */5 * * * * php /path/to/simupitch/workers/VoiceAnalysisWorker.php process
  0 * * * * php /path/to/simupitch/workers/VoiceAnalysisWorker.php cleanup-old

HELP;
    }
}

// ============================================================
// PUNTO DE ENTRADA
// ============================================================

$command = $argv[1] ?? 'help';

$worker = new VoiceAnalysisWorker();
$worker->run($command);
