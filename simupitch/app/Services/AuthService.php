<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;
use App\Models\User;
use App\Core\Session;

class AuthService {
    private UserRepository $userRepository;

    public function __construct() {
        $this->userRepository = new UserRepository();
    }

    public function register(array $data): array {
        if ($this->userRepository->emailExists($data['email'])) {
            return ['success' => false, 'error' => 'El correo electrónico ya está registrado.'];
        }

        $userData = [
            'name' => $data['name'],
            'email' => $data['email'],
            'password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
            'role' => User::ROLE_STUDENT
        ];

        try {
            $user = $this->userRepository->create($userData);
            $this->setUserSession($user);
            return ['success' => true, 'user' => $user];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => 'Error al crear la cuenta: ' . $e->getMessage()];
        }
    }

    public function login(string $email, string $password): array {
        $user = $this->userRepository->findByEmail($email);

        if (!$user) {
            return ['success' => false, 'error' => 'Credenciales incorrectas.'];
        }

        if (!password_verify($password, $user->password_hash)) {
            return ['success' => false, 'error' => 'Credenciales incorrectas.'];
        }

        if (!$user->isActive()) {
            return ['success' => false, 'error' => 'Tu cuenta está inactiva.'];
        }

        // Update last login
        $this->userRepository->update((int)$user->id, ['last_login_at' => date('Y-m-d H:i:s')]);

        $this->setUserSession($user);

        return ['success' => true, 'user' => $user];
    }

    public function logout(): void {
        Session::destroy();
    }

    public function getCurrentUser(): ?User {
        $userId = Session::get('user_id');
        if (!$userId) {
            return null;
        }

        return $this->userRepository->findById((int)$userId);
    }

    public function isLoggedIn(): bool {
        return Session::has('user_id');
    }

    private function setUserSession(User $user): void {
        Session::regenerate();
        Session::set('user_id', $user->id);
        Session::set('user_name', $user->name);
        Session::set('user_email', $user->email);
        Session::set('user_role', $user->role);
        Session::set('user_avatar', $user->getAvatarUrl());
    }
}
