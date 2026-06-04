<?php
declare(strict_types=1);

/** @var \App\Core\Router $router */

// Guest routes
$router->get('/login', 'AuthController@showLogin', ['guest']);
$router->post('/login', 'AuthController@login', ['guest', 'csrf']);
$router->get('/register', 'AuthController@showRegister', ['guest']);
$router->post('/register', 'AuthController@register', ['guest', 'csrf']);

// Auth routes
$router->get('/', 'DashboardController@index', ['auth']);
$router->get('/dashboard', 'DashboardController@index', ['auth']);
$router->post('/logout', 'AuthController@logout', ['auth', 'csrf']);

// Practices
$router->get('/practices', 'PracticeController@index', ['auth']);
$router->get('/practices/create', 'PracticeController@create', ['auth']);
$router->post('/practices', 'PracticeController@store', ['auth', 'csrf']);
$router->get('/practices/{id}', 'PracticeController@show', ['auth']);
$router->get('/practices/{id}/edit', 'PracticeController@edit', ['auth']);
$router->post('/practices/{id}', 'PracticeController@update', ['auth', 'csrf']);
$router->post('/practices/{id}/delete', 'PracticeController@destroy', ['auth', 'csrf']);
$router->post('/practices/{id}/recording', 'PracticeController@uploadRecording', ['auth']);

// Analyses
$router->get('/analyses/{id}', 'AnalysisController@show', ['auth']);

// Profile
$router->get('/profile', 'ProfileController@index', ['auth']);
$router->post('/profile', 'ProfileController@update', ['auth', 'csrf']);
