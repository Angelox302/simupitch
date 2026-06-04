<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center">
                <a href="/practices" class="btn btn-light shadow-sm me-3 text-muted" style="border-radius: 50%; width: 42px; height: 42px; padding: 0; line-height: 42px; text-align: center;">
                    <i class="bi bi-arrow-left fs-5"></i>
                </a>
                <div>
                    <h2 class="mb-0 fw-bold"><?= e($session->title) ?></h2>
                    <div class="text-muted small mt-1 d-flex align-items-center gap-2">
                        <span><?= $session->getPitchTypeLabel() ?></span>
                        <span>•</span>
                        <span><?= $session->getFormattedDuration() ?> objetivo</span>
                    </div>
                </div>
            </div>
            
            <div>
                <?php if ($session->isCompleted()): ?>
                    <span class="badge bg-success px-3 py-2 shadow-sm"><i class="bi bi-check-circle me-1"></i> Completada</span>
                <?php else: ?>
                    <span class="badge bg-warning text-dark px-3 py-2 shadow-sm"><i class="bi bi-clock me-1"></i> Pendiente</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="row g-4">
            <!-- Columna Principal -->
            <div class="col-md-8">
                <div class="card shadow-md border-0 h-100 overflow-hidden">
                    <?php if (!$session->isCompleted()): ?>
                        <div class="card-body p-0 d-flex flex-column bg-dark text-white position-relative" style="min-height: 450px;">
                            <!-- Top Bar -->
                            <div class="d-flex justify-content-between align-items-center p-3 w-100 position-absolute top-0 z-index-1">
                                <span class="badge bg-danger recording-pulse" style="display: none;" id="recBadge">
                                    <i class="bi bi-record-circle"></i> REC <span id="timeDisplay">00:00</span>
                                </span>
                            </div>
                            
                            <!-- Video Feed -->
                            <div class="flex-grow-1 position-relative d-flex align-items-center justify-content-center bg-black overflow-hidden">
                                <video id="previewVideo" autoplay muted playsinline class="w-100 h-100 object-fit-cover position-absolute top-0 start-0" style="display: none;"></video>
                                
                                <div id="cameraPlaceholder" class="text-center z-index-1">
                                    <i class="bi bi-person-bounding-box display-1 text-white opacity-25 mb-4"></i>
                                    <h4 class="mb-2">La cámara está apagada</h4>
                                    <p class="text-white-50 mb-4">Concede permisos para iniciar la simulación</p>
                                    <button class="btn btn-primary btn-lg rounded-pill px-5 shadow-primary" id="btnInitCamera">
                                        <i class="bi bi-camera-video me-2"></i> Encender Cámara
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Controls Overlay -->
                            <div class="position-absolute bottom-0 w-100 p-4 d-flex justify-content-center gap-3 z-index-2" id="controlsContainer" style="display: none !important;">
                                <button class="btn btn-danger btn-lg rounded-circle shadow-lg" id="btnStartRecording" style="width: 64px; height: 64px;" title="Iniciar Grabación">
                                    <i class="bi bi-record-fill fs-3"></i>
                                </button>
                                <button class="btn btn-light btn-lg rounded-circle shadow-lg d-none" id="btnStopRecording" style="width: 64px; height: 64px;" title="Detener Grabación">
                                    <i class="bi bi-stop-fill text-danger fs-3"></i>
                                </button>
                            </div>
                            
                            <!-- Teleprompter Overlay -->
                            <?php if ($session->mode === 'teleprompter' && !empty($session->teleprompter_text)): ?>
                                <div class="position-absolute top-50 start-50 translate-middle w-100 p-4 z-index-1 pointer-events-none" id="teleprompterOverlay" style="display: none; background: linear-gradient(transparent, rgba(0,0,0,0.7), transparent);">
                                    <div class="text-white text-center fs-4 px-5 fw-medium" style="text-shadow: 2px 2px 4px rgba(0,0,0,0.9);">
                                        <?= nl2br(e($session->teleprompter_text)) ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Uploading Overlay -->
                            <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-75 z-index-3 d-flex flex-column align-items-center justify-content-center d-none" id="uploadingOverlay">
                                <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status"></div>
                                <h4 class="mt-3 text-white fw-bold">Procesando Video...</h4>
                                <p class="text-white-50">Por favor, no cierres esta pestaña</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Completed State -->
                        <div class="card-body p-5 text-center d-flex flex-column align-items-center justify-content-center h-100">
                            <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center mb-4" style="width: 100px; height: 100px;">
                                <i class="bi bi-check-lg display-3"></i>
                            </div>
                            <h3 class="fw-bold mb-3">Análisis Completado</h3>
                            <p class="text-muted mb-4 max-w-md mx-auto">La IA ha procesado tu voz, expresiones faciales y el contenido de tu discurso.</p>
                            <a href="/analyses/1" class="btn btn-success btn-lg px-5 shadow-md">
                                <i class="bi bi-bar-chart-fill me-2"></i> Ver Resultados Detallados
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Columna Lateral (Info & Tools) -->
            <div class="col-md-4">
                <?php if (!$session->isCompleted()): ?>
                    <div class="card shadow-sm border-0 mb-4 bg-primary text-white">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-3"><i class="bi bi-lightning-charge-fill text-warning me-2"></i> Tips de IA</h5>
                            <ul class="list-unstyled mb-0 small opacity-75">
                                <li class="mb-2"><i class="bi bi-check-circle me-1"></i> Mantén contacto visual con la cámara.</li>
                                <li class="mb-2"><i class="bi bi-check-circle me-1"></i> Habla a un ritmo constante (130-150 ppm).</li>
                                <li><i class="bi bi-check-circle me-1"></i> Evita balancearte demasiado.</li>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white fw-bold py-3 border-0">
                        Opciones de Sesión
                    </div>
                    <div class="list-group list-group-flush border-top-0">
                        <a href="/practices/<?= $session->id ?>/edit" class="list-group-item list-group-item-action d-flex align-items-center px-4 py-3">
                            <i class="bi bi-pencil bg-light p-2 rounded text-primary me-3"></i> 
                            <div>
                                <span class="d-block fw-medium">Editar Detalles</span>
                                <small class="text-muted">Cambia el título o notas</small>
                            </div>
                        </a>
                        <button type="button" class="list-group-item list-group-item-action text-danger d-flex align-items-center px-4 py-3" data-bs-toggle="modal" data-bs-target="#deleteModal">
                            <i class="bi bi-trash bg-danger bg-opacity-10 p-2 rounded text-danger me-3"></i> 
                            <div>
                                <span class="d-block fw-medium">Eliminar Práctica</span>
                                <small class="opacity-75">Esta acción es irreversible</small>
                            </div>
                        </button>
                    </div>
                </div>
                
                <?php if (!$session->isCompleted()): ?>
                    <!-- Simulation Tools for Dev -->
                    <div class="card border border-warning bg-warning bg-opacity-10 shadow-none mt-4">
                        <div class="card-body p-3 text-center">
                            <p class="text-dark small fw-bold mb-2"><i class="bi bi-tools"></i> Dev Tools</p>
                            <button class="btn btn-sm btn-warning fw-bold w-100 shadow-sm" onclick="alert('Simulando procesamiento y completando la sesión...'); window.location.reload();">
                                Simular Grabación Exitosa
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-4 pt-0">
                <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-inline-flex p-3 mb-4">
                    <i class="bi bi-exclamation-triangle-fill fs-2"></i>
                </div>
                <h4 class="fw-bold mb-3">¿Eliminar esta sesión?</h4>
                <p class="text-muted mb-4">Se perderán todos los datos, incluyendo el análisis si ya fue procesada. Esta acción no se puede deshacer.</p>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancelar</button>
                    <form action="/practices/<?= $session->id ?>/delete" method="POST">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-danger px-4 shadow-sm">Sí, Eliminar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.object-fit-cover { object-fit: cover; }
.z-index-1 { z-index: 10; }
.z-index-2 { z-index: 20; }
.z-index-3 { z-index: 30; }
.pointer-events-none { pointer-events: none; }
</style>

<script>
    // Variables passed from PHP to JS
    window.SESSION_ID = <?= $session->id ?>;
    window.CSRF_TOKEN = '<?= \App\Core\Session::csrfToken() ?>';
</script>
<script src="<?= asset('assets/js/recorder.js') ?>"></script>
