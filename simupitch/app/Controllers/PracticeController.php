<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\PracticeService;
use App\Repositories\RecordingRepository;
use App\Services\AnalysisService;

class PracticeController extends Controller {
    private PracticeService $practiceService;
    private RecordingRepository $recordingRepo;
    private AnalysisService $analysisService;

    public function __construct() {
        parent::__construct();
        $this->practiceService = new PracticeService();
        $this->recordingRepo = new RecordingRepository();
        $this->analysisService = new AnalysisService();
    }

    public function index() {
        $user = auth_user();
        $page = (int) $this->request->get('page', 1);
        $data = $this->practiceService->getUserSessions((int)$user['id'], $page, 12);
        
        return $this->render('practices/index', [
            'sessions' => $data['sessions'],
            'total' => $data['total'],
            'pages' => $data['pages'],
            'currentPage' => $data['current_page']
        ]);
    }

    public function create() {
        $templates = $this->practiceService->getPitchTemplates();
        return $this->render('practices/create', ['templates' => $templates]);
    }

    public function store() {
        list($passes, $errors) = $this->request->validate([
            'title' => 'required',
            'target_duration' => 'required|numeric'
        ]);

        if (!$passes) {
            $this->flash('errors', $errors);
            $this->flash('old', $this->request->all());
            return $this->back();
        }

        $user = auth_user();
        $session = $this->practiceService->createSession((int)$user['id'], [
            'title' => $this->request->post('title'),
            'template_id' => $this->request->post('template_id'),
            'pitch_type' => $this->request->post('pitch_type'),
            'target_duration' => (int) $this->request->post('target_duration'),
            'mode' => $this->request->post('mode', 'free'),
            'teleprompter_text' => $this->request->post('teleprompter_text'),
            'notes' => $this->request->post('notes')
        ]);

        return $this->redirect('/practices/' . $session->id);
    }

    public function show(string $id) {
        $user = auth_user();
        $session = $this->practiceService->getSessionForUser((int)$id, (int)$user['id']);

        if (!$session) {
            $this->flash('error', 'Sesión no encontrada.');
            return $this->redirect('/practices');
        }

        return $this->render('practices/show', ['session' => $session]);
    }

    public function edit(string $id) {
        $user = auth_user();
        $session = $this->practiceService->getSessionForUser((int)$id, (int)$user['id']);

        if (!$session) {
            $this->flash('error', 'Sesión no encontrada.');
            return $this->redirect('/practices');
        }

        $templates = $this->practiceService->getPitchTemplates();
        return $this->render('practices/edit', [
            'session' => $session,
            'templates' => $templates
        ]);
    }

    public function update(string $id) {
        $user = auth_user();
        
        $result = $this->practiceService->updateSession((int)$id, (int)$user['id'], [
            'title' => $this->request->post('title'),
            'notes' => $this->request->post('notes')
        ]);

        if ($result['success']) {
            $this->flash('success', 'Sesión actualizada correctamente.');
        } else {
            $this->flash('error', $result['error']);
        }

        return $this->redirect('/practices/' . $id);
    }

    public function destroy(string $id) {
        $user = auth_user();
        
        $result = $this->practiceService->deleteSession((int)$id, (int)$user['id']);

        if ($result['success']) {
            $this->flash('success', 'Sesión eliminada.');
        } else {
            $this->flash('error', $result['error']);
        }

        return $this->redirect('/practices');
    }

    public function uploadRecording(string $id) {
        $user = auth_user();
        $session = $this->practiceService->getSessionForUser((int)$id, (int)$user['id']);

        if (!$session) {
            return $this->json(['success' => false, 'error' => 'Sesión no encontrada'], 404);
        }

        if (!isset($_FILES['video']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
            return $this->json(['success' => false, 'error' => 'Error al recibir el archivo de video'], 400);
        }

        $uploadDir = dirname(__DIR__, 2) . '/storage/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = 'session_' . $session->id . '_' . time() . '.webm';
        $destination = $uploadDir . $fileName;

        if (!move_uploaded_file($_FILES['video']['tmp_name'], $destination)) {
            return $this->json(['success' => false, 'error' => 'No se pudo guardar el archivo'], 500);
        }

        // Registrar la grabación en la BD
        $recording = $this->recordingRepo->create([
            'session_id' => $session->id,
            'user_id' => $user['id'],
            'storage_driver' => 'local',
            'storage_path' => 'storage/uploads/' . $fileName,
            'file_format' => 'webm',
            'file_size_bytes' => filesize($destination),
            'duration_seconds' => (int) $this->request->post('duration', 0),
            'status' => \App\Models\Recording::STATUS_UPLOADED
        ]);

        // Marcar la sesión como completada
        $this->practiceService->completeSession($session->id);

        // Disparar el análisis (usa Whisper real para la transcripción, simula los otros scores)
        $analysis = $this->analysisService->createMockAnalysis($recording->id, $user['id'], $destination);

        return $this->json([
            'success' => true, 
            'recording_id' => $recording->id,
            'analysis_id' => $analysis->id,
            'message' => 'Video guardado y transcrito exitosamente'
        ]);
    }
}
