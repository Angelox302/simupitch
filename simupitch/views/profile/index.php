<div class="row justify-content-center">
    <div class="col-md-8">
        <h2 class="mb-4">Mi Perfil</h2>
        
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4 text-center">
                <img src="<?= e($user->getAvatarUrl()) ?>" alt="Avatar" class="rounded-circle mb-3" width="100" height="100">
                <h4><?= e($user->name) ?></h4>
                <p class="text-muted"><?= $user->getRoleLabel() ?></p>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <?php $formErrors = flash('errors') ?? []; ?>
                
                <form action="/profile" method="POST">
                    <?= csrf_field() ?>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nombre Completo</label>
                        <input type="text" name="name" class="form-control <?= isset($formErrors['name']) ? 'is-invalid' : '' ?>" value="<?= e($user->name) ?>">
                        <?php if (isset($formErrors['name'])): ?><div class="invalid-feedback"><?= e($formErrors['name'][0]) ?></div><?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Correo Electrónico</label>
                        <input type="email" class="form-control text-muted" value="<?= e($user->email) ?>" disabled>
                        <div class="form-text">El correo no se puede cambiar.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Carrera / Profesión</label>
                        <input type="text" name="career" class="form-control" value="<?= e($user->career) ?>">
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Biografía breve</label>
                        <textarea name="bio" class="form-control" rows="3"><?= e($user->bio) ?></textarea>
                    </div>

                    <hr class="mb-4">
                    <h5 class="mb-3">Cambiar Contraseña (Opcional)</h5>
                    
                    <div class="mb-3">
                        <label class="form-label">Nueva Contraseña</label>
                        <input type="password" name="password" class="form-control">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Confirmar Contraseña</label>
                        <input type="password" name="password_confirmation" class="form-control">
                    </div>

                    <div class="d-grid d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary px-4">Actualizar Perfil</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
