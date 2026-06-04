<?php $formErrors = flash('errors') ?? []; ?>
<h4 class="text-center mb-4 fw-bold">Crear una cuenta</h4>
<form action="/register" method="POST">
    <?= csrf_field() ?>
    
    <div class="mb-3">
        <label for="name" class="form-label">Nombre Completo</label>
        <input type="text" name="name" id="name" class="form-control form-control-lg <?= isset($formErrors['name']) ? 'is-invalid' : '' ?>" value="<?= e(old('name')) ?>" required autofocus placeholder="Ej. Juan Pérez">
        <?php if (isset($formErrors['name'])): ?>
            <div class="invalid-feedback"><?= e($formErrors['name'][0]) ?></div>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <label for="email" class="form-label">Correo Electrónico</label>
        <input type="email" name="email" id="email" class="form-control form-control-lg <?= isset($formErrors['email']) ? 'is-invalid' : '' ?>" value="<?= e(old('email')) ?>" required placeholder="juan@ejemplo.com">
        <?php if (isset($formErrors['email'])): ?>
            <div class="invalid-feedback"><?= e($formErrors['email'][0]) ?></div>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">Contraseña</label>
        <input type="password" name="password" id="password" class="form-control form-control-lg <?= isset($formErrors['password']) ? 'is-invalid' : '' ?>" required placeholder="Mínimo 8 caracteres">
        <?php if (isset($formErrors['password'])): ?>
            <div class="invalid-feedback"><?= e($formErrors['password'][0]) ?></div>
        <?php endif; ?>
    </div>

    <div class="mb-4">
        <label for="password_confirmation" class="form-label">Confirmar Contraseña</label>
        <input type="password" name="password_confirmation" id="password_confirmation" class="form-control form-control-lg" required placeholder="Repite tu contraseña">
    </div>

    <div class="d-grid mb-4">
        <button type="submit" class="btn btn-primary btn-lg">Registrarse</button>
    </div>
</form>

<div class="text-center mt-4 pt-3 border-top">
    <p class="text-muted mb-0">¿Ya tienes cuenta?</p>
    <a href="/login" class="text-primary fw-bold text-decoration-none">Inicia sesión</a>
</div>
