<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Recording;
use PDO;

class RecordingRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function findById(int $id): ?Recording {
        $stmt = $this->db->prepare("SELECT * FROM recordings WHERE id = :id AND deleted_at IS NULL");
        $stmt->execute(['id' => $id]);
        $data = $stmt->fetch();
        
        return $data ? new Recording($data) : null;
    }

    public function findBySession(int $sessionId): ?Recording {
        $stmt = $this->db->prepare("SELECT * FROM recordings WHERE session_id = :session_id AND deleted_at IS NULL ORDER BY created_at DESC LIMIT 1");
        $stmt->execute(['session_id' => $sessionId]);
        $data = $stmt->fetch();
        
        return $data ? new Recording($data) : null;
    }

    public function create(array $data): Recording {
        $data['uuid'] = $data['uuid'] ?? \bin2hex(\random_bytes(18));
        
        $sql = "INSERT INTO recordings (uuid, session_id, user_id, storage_driver, storage_bucket, storage_path, file_format, duration_seconds, file_size_bytes, status, created_at) 
                VALUES (:uuid, :session_id, :user_id, :storage_driver, :storage_bucket, :storage_path, :file_format, :duration_seconds, :file_size_bytes, :status, NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'uuid' => $data['uuid'],
            'session_id' => $data['session_id'],
            'user_id' => $data['user_id'],
            'storage_driver' => $data['storage_driver'] ?? 'local',
            'storage_bucket' => $data['storage_bucket'] ?? 'simupitch',
            'storage_path' => $data['storage_path'],
            'file_format' => $data['file_format'] ?? 'webm',
            'duration_seconds' => $data['duration_seconds'] ?? 0,
            'file_size_bytes' => $data['file_size_bytes'] ?? 0,
            'status' => $data['status'] ?? Recording::STATUS_UPLOADING
        ]);
        
        $id = (int) $this->db->lastInsertId();
        return $this->findById($id);
    }

    public function update(int $id, array $data): bool {
        $fields = [];
        $params = ['id' => $id];
        
        foreach ($data as $key => $value) {
            $fields[] = "{$key} = :{$key}";
            $params[$key] = $value;
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $sql = "UPDATE recordings SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function updateStatus(int $id, string $status): bool {
        return $this->update($id, ['status' => $status]);
    }
}
