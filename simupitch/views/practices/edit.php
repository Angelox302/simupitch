<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="d-flex align-items-center mb-4">
            <a href="/practices/<?= $session->id ?>" class="btn btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i> Volver</a>
            <h2 class="mb-0">Editar Sesión</h2>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form action="/practices/<?= $session->id ?>" method="POST">
                    <?= csrf_field() ?>
                    
                    <div class="mb-4">
                        <label for="title" class="form-label fw-bold">Título de la Sesión</label>
                        <input type="text" name="title" id="title" class="form-control" value="<?= e($session->title) ?>" required>
                    </div>

                    <div class="mb-4">
                        <label for="notes" class="form-label fw-bold">Notas Personales</label>
                        <textarea name="notes" id="notes" class="form-control" rows="4"><?= e($session->notes) ?></textarea>
                    </div>

                    <div class="d-grid d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary px-4">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
