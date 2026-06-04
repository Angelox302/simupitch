<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\UserRepository;

class ProfileController extends Controller {
    private UserRepository $userRepository;

    public function __construct() {
        parent::__construct();
        $this->userRepository = new UserRepository();
    }

    public function index() {
        $user = auth_user();
        $fullUser = $this->userRepository->findById((int)$user['id']);
        
        return $this->render('profile/index', ['user' => $fullUser]);
    }

    public function update() {
        $user = auth_user();
        
        list($passes, $errors) = $this->request->validate([
            'name' => 'required|min:3',
            'bio' => 'max:1000'
        ]);

        if (!$passes) {
            $this->flash('errors', $errors);
            return $this->back();
        }

        $data = [
            'name' => $this->request->post('name'),
            'bio' => $this->request->post('bio'),
            'career' => $this->request->post('career'),
        ];

        // Solo actualizar password si fue proporcionado
        $password = $this->request->post('password');
        if (!empty($password)) {
            if ($password !== $this->request->post('password_confirmation')) {
                $this->flash('error', 'Las contraseñas no coinciden.');
                return $this->back();
            }
            $data['password_hash'] = password_hash($password, PASSWORD_BCRYPT);
        }

        $this->userRepository->update((int)$user['id'], $data);
        
        // Actualizar nombre en sesión
        \App\Core\Session::set('user_name', $data['name']);
        
        $this->flash('success', 'Perfil actualizado correctamente.');
        return $this->back();
    }
}
