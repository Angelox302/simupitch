<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\PracticeSessionRepository;
use App\Models\PracticeSession;

class PracticeService {
    private PracticeSessionRepository $repository;

    public function __construct() {
        $this->repository = new PracticeSessionRepository();
    }

    public function createSession(int $userId, array $data): PracticeSession {
        $data['user_id'] = $userId;
        return $this->repository->create($data);
    }

    public function updateSession(int $sessionId, int $userId, array $data): array {
        $session = $this->repository->findById($sessionId);
        
        if (!$session) {
            return ['success' => false, 'error' => 'Sesión no encontrada.'];
        }
        
        if ((int)$session->user_id !== $userId) {
            return ['success' => false, 'error' => 'No tienes permiso para editar esta sesión.'];
        }

        $updated = $this->repository->update($sessionId, $data);
        return ['success' => $updated, 'session' => $this->repository->findById($sessionId)];
    }

    public function deleteSession(int $sessionId, int $userId): array {
        $session = $this->repository->findById($sessionId);
        
        if (!$session) {
            return ['success' => false, 'error' => 'Sesión no encontrada.'];
        }
        
        if ((int)$session->user_id !== $userId) {
            return ['success' => false, 'error' => 'No tienes permiso para eliminar esta sesión.'];
        }

        $deleted = $this->repository->delete($sessionId);
        return ['success' => $deleted];
    }

    public function getSessionForUser(int $sessionId, int $userId): ?PracticeSession {
        $session = $this->repository->findById($sessionId);
        if ($session && (int)$session->user_id === $userId) {
            return $session;
        }
        return null;
    }

    public function getUserSessions(int $userId, int $page = 1, int $perPage = 10): array {
        $offset = ($page - 1) * $perPage;
        $total = $this->repository->countByUser($userId);
        $sessions = $this->repository->findByUser($userId, $perPage, $offset);
        
        return [
            'sessions' => $sessions,
            'total' => $total,
            'pages' => ceil($total / $perPage),
            'current_page' => $page
        ];
    }

    public function completeSession(int $sessionId): bool {
        return $this->repository->update($sessionId, ['status' => PracticeSession::STATUS_COMPLETED]);
    }

    public function getStats(int $userId): array {
        return $this->repository->getStats($userId);
    }

    public function getPitchTemplates(): array {
        return $this->repository->getPitchTemplates();
    }
}
