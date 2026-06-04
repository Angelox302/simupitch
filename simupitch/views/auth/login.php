<h4 class="text-center mb-4 fw-bold">Bienvenido de nuevo</h4>
<form action="/login" method="POST">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label for="email" class="form-label">Correo Electrónico</label>
        <input type="email" name="email" id="email" class="form-control form-control-lg" value="<?= e(old('email')) ?>" required autofocus placeholder="juan@ejemplo.com">
    </div>
    <div class="mb-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <label for="password" class="form-label mb-0">Contraseña</label>
            <a href="#" class="text-decoration-none text-muted small">¿Olvidaste tu contraseña?</a>
        </div>
        <input type="password" name="password" id="password" class="form-control form-control-lg" required placeholder="Ingresa tu contraseña">
    </div>
    <div class="d-grid mb-4">
        <button type="submit" class="btn btn-primary btn-lg">Entrar a mi cuenta</button>
    </div>
</form>

<div class="text-center mt-4 pt-3 border-top">
    <p class="text-muted mb-0">¿No tienes cuenta?</p>
    <a href="/register" class="text-primary fw-bold text-decoration-none">Crea una cuenta gratis</a>
</div>
