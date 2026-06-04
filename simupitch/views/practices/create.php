<div class="row justify-content-center">
    <div class="col-md-10 col-lg-8">
        <div class="d-flex align-items-center mb-4 mt-2">
            <a href="/practices" class="btn btn-light shadow-sm me-3 text-muted" style="border-radius: 50%; width: 42px; height: 42px; padding: 0; line-height: 42px; text-align: center;">
                <i class="bi bi-arrow-left fs-5"></i>
            </a>
            <div>
                <h2 class="mb-0 fw-bold">Nueva Práctica</h2>
                <p class="text-muted mb-0">Configura tu sesión de simulación</p>
            </div>
        </div>

        <div class="card shadow-md border-0 mb-5">
            <div class="card-body p-4 p-md-5">
                <?php $formErrors = flash('errors') ?? []; ?>
                
                <form action="/practices" method="POST">
                    <?= csrf_field() ?>
                    
                    <div class="mb-4 pb-2 border-bottom">
                        <label for="title" class="form-label fw-bold text-dark">Título de la Sesión</label>
                        <input type="text" name="title" id="title" class="form-control form-control-lg bg-light border-0 <?= isset($formErrors['title']) ? 'is-invalid' : '' ?>" value="<?= e(old('title', 'Mi Pitch - ' . date('d/m/Y'))) ?>" required>
                        <?php if (isset($formErrors['title'])): ?>
                            <div class="invalid-feedback"><?= e($formErrors['title'][0]) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row mb-4 pb-2 border-bottom">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="template_id" class="form-label fw-bold text-dark">Tipo de Pitch</label>
                            <select name="template_id" id="template_id" class="form-select bg-light border-0">
                                <?php foreach ($templates as $t): ?>
                                    <option value="<?= $t['id'] ?>"><?= e($t['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="hidden" name="pitch_type" value="elevator">
                        </div>
                        <div class="col-md-6">
                            <label for="target_duration" class="form-label fw-bold text-dark">Duración Objetivo (segundos)</label>
                            <input type="number" name="target_duration" id="target_duration" class="form-control bg-light border-0" value="<?= old('target_duration', 120) ?>" min="30" max="1800" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-dark mb-3">Modo de Práctica</label>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="w-100" style="cursor: pointer;">
                                    <input class="d-none mode-radio" type="radio" name="mode" id="mode_free" value="free" checked>
                                    <div class="mode-card card h-100 border-2 shadow-sm text-center p-4 transition-all">
                                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex mx-auto mb-3 align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                            <i class="bi bi-mic fs-3"></i>
                                        </div>
                                        <strong class="fs-5 mb-1 d-block">Libre</strong>
                                        <small class="text-muted">Graba sin ayudas en pantalla. Ideal para improvisación.</small>
                                    </div>
                                </label>
                            </div>
                            <div class="col-sm-6">
                                <label class="w-100" style="cursor: pointer;">
                                    <input class="d-none mode-radio" type="radio" name="mode" id="mode_teleprompter" value="teleprompter">
                                    <div class="mode-card card h-100 border-2 shadow-sm text-center p-4 transition-all">
                                        <div class="bg-info bg-opacity-10 text-info rounded-circle d-inline-flex mx-auto mb-3 align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                            <i class="bi bi-card-text fs-3"></i>
                                        </div>
                                        <strong class="fs-5 mb-1 d-block">Teleprompter</strong>
                                        <small class="text-muted">Lee tu guion mientras grabas. Ideal para discursos preparados.</small>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4 animate-fade-in" id="teleprompter_container" style="display: none;">
                        <label for="teleprompter_text" class="form-label fw-bold text-dark">Texto del Guion</label>
                        <textarea name="teleprompter_text" id="teleprompter_text" class="form-control bg-light border-0" rows="6" placeholder="Pega tu discurso aquí. Se moverá automáticamente mientras hablas..."></textarea>
                    </div>

                    <div class="d-grid mt-5">
                        <button type="submit" class="btn btn-primary btn-lg shadow-primary">
                            <i class="bi bi-camera-video-fill me-2"></i> Crear y Grabar Sesión
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.mode-card {
    border-color: transparent !important;
}
.mode-radio:checked + .mode-card {
    border-color: var(--bs-primary) !important;
    background-color: rgba(99, 102, 241, 0.03);
}
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const modeRadios = document.querySelectorAll('input[name="mode"]');
        const tpContainer = document.getElementById('teleprompter_container');
        
        modeRadios.forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.value === 'teleprompter') {
                    tpContainer.style.display = 'block';
                } else {
                    tpContainer.style.display = 'none';
                }
            });
        });
    });
</script>
