<div class="row align-items-center mb-5 mt-2">
    <div class="col-md-8">
        <h2 class="display-6 fw-bold mb-1">Hola, <?= e($user['name']) ?> 👋</h2>
        <p class="text-muted fs-5">Aquí tienes un resumen de tu progreso en SimuPitch.</p>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <a href="/practices/create" class="btn btn-primary btn-lg shadow-sm">
            <i class="bi bi-plus-lg me-1"></i> Nueva Práctica
        </a>
    </div>
</div>

<div class="row g-4 mb-5">
    <!-- Stats Cards -->
    <div class="col-md-4">
        <div class="card card-hover border-0 bg-gradient-primary h-100">
            <div class="card-body d-flex flex-column justify-content-between p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <h5 class="card-title fw-medium opacity-75 mb-0">Sesiones Completadas</h5>
                    <div class="p-2 bg-white bg-opacity-25 rounded-3">
                        <i class="bi bi-camera-video text-white"></i>
                    </div>
                </div>
                <h2 class="display-4 fw-bold mb-0"><?= $stats['completed_sessions'] ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-hover border-0 bg-gradient-success h-100">
            <div class="card-body d-flex flex-column justify-content-between p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <h5 class="card-title fw-medium opacity-75 mb-0">Score Promedio</h5>
                    <div class="p-2 bg-white bg-opacity-25 rounded-3">
                        <i class="bi bi-graph-up text-white"></i>
                    </div>
                </div>
                <h2 class="display-4 fw-bold mb-0"><?= $stats['avg_score'] > 0 ? $stats['avg_score'] : '--' ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-hover border-0 bg-gradient-info h-100">
            <div class="card-body d-flex flex-column justify-content-between p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <h5 class="card-title fw-medium opacity-75 mb-0">Score Más Alto</h5>
                    <div class="p-2 bg-white bg-opacity-25 rounded-3">
                        <i class="bi bi-trophy text-white"></i>
                    </div>
                </div>
                <h2 class="display-4 fw-bold mb-0"><?= $topScores['composite'] > 0 ? $topScores['composite'] : '--' ?></h2>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3 px-1">
            <h4 class="mb-0 fw-bold">Prácticas Recientes</h4>
            <a href="/practices" class="text-decoration-none fw-medium text-primary">Ver todas <i class="bi bi-arrow-right"></i></a>
        </div>
        
        <div class="card border-0">
            <div class="list-group list-group-flush rounded-4">
                <?php if (empty($recentSessions)): ?>
                    <div class="list-group-item text-center py-5">
                        <div class="bg-light rounded-circle d-inline-flex p-4 mb-3">
                            <i class="bi bi-camera-video text-muted" style="font-size: 2rem;"></i>
                        </div>
                        <h5>No hay prácticas recientes</h5>
                        <p class="text-muted">Comienza a mejorar tus habilidades de comunicación hoy.</p>
                        <a href="/practices/create" class="btn btn-primary mt-2">Empezar a practicar</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentSessions as $session): ?>
                        <a href="/practices/<?= $session->id ?>" class="list-group-item list-group-item-action p-4 d-flex align-items-center justify-content-between gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-3">
                                    <i class="bi bi-mic-fill fs-5"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1 fw-bold text-dark"><?= e($session->title) ?></h5>
                                    <div class="text-muted small d-flex align-items-center gap-2">
                                        <span class="badge bg-secondary"><?= $session->getPitchTypeLabel() ?></span>
                                        <span>•</span>
                                        <span><i class="bi bi-clock me-1"></i><?= $session->getFormattedDuration() ?></span>
                                        <span>•</span>
                                        <span><i class="bi bi-calendar me-1"></i><?= date('d M Y', strtotime($session->created_at)) ?></span>
                                    </div>
                                </div>
                            </div>
                            <span class="badge bg-<?= $session->isCompleted() ? 'success' : 'warning text-dark' ?> px-3 py-2">
                                <?= $session->getStatusLabel() ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <h4 class="mb-3 px-1 fw-bold">Tus Mejores Puntajes</h4>
        <div class="card border-0 mb-4 h-100">
            <div class="card-body p-4 d-flex flex-column justify-content-center gap-4">
                
                <div>
                    <div class="d-flex justify-content-between align-items-end mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="bg-primary bg-opacity-10 text-primary rounded p-2"><i class="bi bi-mic-fill"></i></div>
                            <span class="fw-bold">Voz</span>
                        </div>
                        <strong class="fs-5"><?= $topScores['voice'] ?>/100</strong>
                    </div>
                    <div class="progress rounded-pill bg-light" style="height: 10px;">
                        <div class="progress-bar bg-primary rounded-pill" style="width: <?= $topScores['voice'] ?>%"></div>
                    </div>
                </div>
                
                <div>
                    <div class="d-flex justify-content-between align-items-end mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="bg-success bg-opacity-10 text-success rounded p-2"><i class="bi bi-person-bounding-box"></i></div>
                            <span class="fw-bold">Cuerpo</span>
                        </div>
                        <strong class="fs-5"><?= $topScores['body'] ?>/100</strong>
                    </div>
                    <div class="progress rounded-pill bg-light" style="height: 10px;">
                        <div class="progress-bar bg-success rounded-pill" style="width: <?= $topScores['body'] ?>%"></div>
                    </div>
                </div>
                
                <div>
                    <div class="d-flex justify-content-between align-items-end mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="bg-info bg-opacity-10 text-info rounded p-2"><i class="bi bi-chat-right-text-fill"></i></div>
                            <span class="fw-bold">Contenido</span>
                        </div>
                        <strong class="fs-5"><?= $topScores['content'] ?>/100</strong>
                    </div>
                    <div class="progress rounded-pill bg-light" style="height: 10px;">
                        <div class="progress-bar bg-info rounded-pill" style="width: <?= $topScores['content'] ?>%"></div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
