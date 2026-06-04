<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class User extends Model {
    public const ROLE_STUDENT = 'student';
    public const ROLE_PROFESSIONAL = 'professional';
    public const ROLE_INSTRUCTOR = 'instructor';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_SUPER_ADMIN = 'super_admin';

    public function isAdmin(): bool {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_SUPER_ADMIN]);
    }

    public function isActive(): bool {
        return (bool) $this->is_active;
    }

    public function getAvatarUrl(): string {
        if (!empty($this->avatar_url)) {
            return $this->avatar_url;
        }
        $hash = md5(strtolower(trim($this->email ?? '')));
        return "https://www.gravatar.com/avatar/{$hash}?d=ui-avatars&name=" . urlencode($this->name ?? 'User');
    }

    public function getInitials(): string {
        if (empty($this->name)) {
            return 'U';
        }
        $parts = explode(' ', $this->name);
        $initials = strtoupper(substr($parts[0], 0, 1));
        if (count($parts) > 1) {
            $initials .= strtoupper(substr(end($parts), 0, 1));
        }
        return $initials;
    }

    public function getRoleLabel(): string {
        return match ($this->role) {
            self::ROLE_STUDENT => 'Estudiante',
            self::ROLE_PROFESSIONAL => 'Profesional',
            self::ROLE_INSTRUCTOR => 'Instructor',
            self::ROLE_ADMIN => 'Administrador',
            self::ROLE_SUPER_ADMIN => 'Super Administrador',
            default => 'Usuario',
        };
    }
}
