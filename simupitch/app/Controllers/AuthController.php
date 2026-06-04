<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\AuthService;

class AuthController extends Controller {
    private AuthService $authService;

    public function __construct() {
        parent::__construct();
        $this->authService = new AuthService();
    }

    public function showLogin() {
        return $this->render('auth/login', [], 'auth');
    }

    public function login() {
        $email = $this->request->post('email');
        $password = $this->request->post('password');

        $result = $this->authService->login($email, $password);

        if ($result['success']) {
            return $this->redirect('/dashboard');
        }

        $this->flash('error', $result['error']);
        $this->flash('old', ['email' => $email]);
        return $this->back();
    }

    public function showRegister() {
        return $this->render('auth/register', [], 'auth');
    }

    public function register() {
        list($passes, $errors) = $this->request->validate([
            'name' => 'required|min:3',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed'
        ]);

        if (!$passes) {
            $this->flash('errors', $errors);
            $this->flash('old', $this->request->all());
            return $this->back();
        }

        $result = $this->authService->register([
            'name' => $this->request->post('name'),
            'email' => $this->request->post('email'),
            'password' => $this->request->post('password'),
        ]);

        if ($result['success']) {
            $this->flash('success', '¡Cuenta creada con éxito!');
            return $this->redirect('/dashboard');
        }

        $this->flash('error', $result['error']);
        $this->flash('old', $this->request->all());
        return $this->back();
    }

    public function logout() {
        $this->authService->logout();
        return $this->redirect('/login');
    }
}
