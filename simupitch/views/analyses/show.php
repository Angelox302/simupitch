<div class="row justify-content-between align-items-center mb-5 mt-2">
    <div class="col-md-7">
        <a href="/practices" class="btn btn-sm btn-light shadow-sm text-muted mb-3 rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i> Volver a Prácticas
        </a>
        <h2 class="display-6 fw-bold mb-1">Resultados del Análisis</h2>
        <p class="text-muted fs-5">Evaluación detallada por IA generada el <?= date('d/m/Y', strtotime($analysis->created_at)) ?></p>
    </div>
    <div class="col-md-4 text-md-end mt-4 mt-md-0">
        <div class="d-inline-flex flex-column align-items-center bg-white p-4 rounded-4 shadow-md border border-light">
            <div class="text-muted text-uppercase small fw-bold tracking-wide mb-1">Score Global</div>
            <div class="display-2 fw-bold text-<?= $analysis->getScoreClass($analysis->composite_score) ?> lh-1">
                <?= $analysis->composite_score ?>
            </div>
        </div>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-pills mb-4 bg-white p-2 rounded-pill shadow-sm d-inline-flex" id="analysisTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active rounded-pill px-4 fw-medium" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button">
            <i class="bi bi-stars me-1"></i> Resumen
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-4 fw-medium text-primary" id="voice-tab" data-bs-toggle="tab" data-bs-target="#voice" type="button">
            <i class="bi bi-mic-fill me-1"></i> Voz (<?= $analysis->voice_score ?>)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-4 fw-medium text-success" id="body-tab" data-bs-toggle="tab" data-bs-target="#body" type="button">
            <i class="bi bi-person-bounding-box me-1"></i> Cuerpo (<?= $analysis->body_score ?>)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-4 fw-medium text-info" id="content-tab" data-bs-toggle="tab" data-bs-target="#content" type="button">
            <i class="bi bi-chat-right-text-fill me-1"></i> Contenido (<?= $analysis->content_score ?>)
        </button>
    </li>
</ul>

<!-- Tab Contents -->
<div class="tab-content" id="analysisTabsContent">
    
    <!-- OVERVIEW TAB -->
    <div class="tab-pane fade show active animate-fade-in" id="overview">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card shadow-md border-0 mb-4 bg-white">
                    <div class="card-body p-4 p-md-5">
                        <div class="d-flex align-items-center gap-2 mb-4">
                            <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-circle"><i class="bi bi-lightning-charge-fill fs-5"></i></div>
                            <h4 class="card-title fw-bold mb-0">Feedback General</h4>
                        </div>
                        <?php 
                        $genFb = array_filter($feedbacks, fn($f) => $f['section'] === 'general');
                        $genFb = reset($genFb);
                        ?>
                        <?php if ($genFb): ?>
                            <p class="fs-4 fw-medium text-dark lh-sm"><?= e($genFb['headline']) ?></p>
                            <p class="text-muted fs-5 lh-base"><?= nl2br(e($genFb['body_text'])) ?></p>
                        <?php else: ?>
                            <p class="fs-5 text-muted">La IA ha analizado exitosamente tu presentación. Has demostrado un buen dominio del tema con áreas específicas de mejora. Revisa las pestañas detalladas arriba para ver el desglose exacto de tu desempeño vocal, corporal y de contenido.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <h4 class="fw-bold mb-3 d-flex align-items-center gap-2">
                    <i class="bi bi-arrow-up-circle-fill text-warning"></i> Plan de Acción
                </h4>
                <div class="card border-0 shadow-sm overflow-hidden mb-4">
                    <div class="list-group list-group-flush">
                        <?php if (empty($suggestions)): ?>
                            <div class="list-group-item p-4 text-muted bg-light">No hay sugerencias específicas.</div>
                        <?php else: ?>
                            <?php foreach ($suggestions as $sug): ?>
                                <div class="list-group-item p-4">
                                    <div class="d-flex w-100 justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0 fw-bold text-uppercase tracking-wider text-<?= $sug['section'] == 'voice' ? 'primary' : ($sug['section'] == 'body' ? 'success' : 'info') ?>">
                                            <i class="bi bi-record-circle me-1"></i> <?= ucfirst($sug['section']) ?>
                                        </h6>
                                        <span class="badge bg-danger rounded-pill px-3">Prioridad <?= $sug['priority'] ?></span>
                                    </div>
                                    <p class="mb-0 fs-5 text-dark"><?= e($sug['suggestion_text']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-md border-0 mb-4 h-100">
                    <div class="card-body p-4 d-flex flex-column align-items-center justify-content-center">
                        <h5 class="fw-bold text-center mb-4 text-muted text-uppercase tracking-wide">Desempeño Balanceado</h5>
                        <div class="radar-container w-100">
                            <canvas id="radarChart" style="max-height: 280px;"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- VOICE TAB -->
    <div class="tab-pane fade animate-fade-in" id="voice">
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card card-hover border-0 shadow-sm h-100 bg-primary bg-opacity-10 text-primary">
                    <div class="card-body text-center p-4 p-xl-5">
                        <i class="bi bi-speedometer2 display-4 opacity-50 mb-3 d-block"></i>
                        <h1 class="display-3 fw-bold mb-1"><?= $voice_metrics['words_per_minute'] ?? '--' ?></h1>
                        <p class="text-uppercase small fw-bold tracking-wide opacity-75 mb-0">Palabras / Min</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-hover border-0 shadow-sm h-100 bg-white">
                    <div class="card-body text-center p-4 p-xl-5">
                        <i class="bi bi-pause-btn display-4 text-primary opacity-50 mb-3 d-block"></i>
                        <h1 class="display-3 fw-bold text-primary mb-1"><?= $voice_metrics['pause_count'] ?? '--' ?></h1>
                        <p class="text-muted text-uppercase small fw-bold tracking-wide mb-0">Pausas Clave</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-hover border-0 shadow-sm h-100 bg-white">
                    <div class="card-body text-center p-4 p-xl-5">
                        <i class="bi bi-x-circle display-4 text-danger opacity-50 mb-3 d-block"></i>
                        <h1 class="display-3 fw-bold text-danger mb-1"><?= $voice_metrics['filler_word_count'] ?? '--' ?></h1>
                        <p class="text-muted text-uppercase small fw-bold tracking-wide mb-0">Muletillas</p>
                    </div>
                </div>
            </div>
        </div>
        
        <?php 
        $vFb = array_filter($feedbacks, fn($f) => $f['section'] === 'voice');
        $vFb = reset($vFb);
        if ($vFb): ?>
            <div class="card shadow-sm border-0 border-primary border-start border-4">
                <div class="card-body p-4 p-md-5">
                    <h4 class="fw-bold text-primary mb-3"><i class="bi bi-robot me-2"></i> Análisis de IA</h4>
                    <p class="fs-5 text-dark lh-base mb-0"><?= nl2br(e($vFb['body_text'])) ?></p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- BODY TAB -->
    <div class="tab-pane fade animate-fade-in" id="body">
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card card-hover border-0 shadow-sm h-100 bg-success bg-opacity-10 text-success">
                    <div class="card-body text-center p-4 p-xl-5">
                        <i class="bi bi-eye display-4 opacity-50 mb-3 d-block"></i>
                        <h1 class="display-3 fw-bold mb-1"><?= $visual_metrics['eye_contact_camera_pct'] ?? '--' ?>%</h1>
                        <p class="text-uppercase small fw-bold tracking-wide opacity-75 mb-0">Contacto Visual</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-hover border-0 shadow-sm h-100 bg-white">
                    <div class="card-body text-center p-4 p-xl-5">
                        <i class="bi bi-person-standing display-4 text-success opacity-50 mb-3 d-block"></i>
                        <h1 class="display-3 fw-bold text-success mb-1"><?= $visual_metrics['posture_score'] ?? '--' ?></h1>
                        <p class="text-muted text-uppercase small fw-bold tracking-wide mb-0">Score Postura</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-hover border-0 shadow-sm h-100 bg-white">
                    <div class="card-body text-center p-4 p-xl-5">
                        <i class="bi bi-emoji-smile display-4 text-success opacity-50 mb-3 d-block"></i>
                        <h1 class="display-3 fw-bold text-success mb-1"><?= $visual_metrics['facial_expression_score'] ?? '--' ?></h1>
                        <p class="text-muted text-uppercase small fw-bold tracking-wide mb-0">Expresión Facial</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- CONTENT TAB -->
    <div class="tab-pane fade animate-fade-in" id="content">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card shadow-md border-0 h-100 bg-white">
                    <div class="card-body p-4 p-md-5">
                        <h4 class="fw-bold mb-4 d-flex align-items-center gap-2">
                            <i class="bi bi-blockquote-left text-info fs-3"></i> Transcripción Exacta
                        </h4>
                        <div class="p-4 bg-light rounded-4 text-dark fs-5 lh-lg" style="font-family: Georgia, serif;">
                            <?= nl2br(e($analysis->transcription_text)) ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm h-100 bg-info bg-opacity-10">
                    <div class="card-body p-4 p-md-5 d-flex flex-column justify-content-center">
                        <h5 class="fw-bold text-info mb-4 text-center">Desglose de Mensaje</h5>
                        
                        <div class="mb-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="fw-medium text-dark">Estructura</span>
                                <strong class="text-info"><?= $content_metrics['structure_score'] ?? '--' ?>/100</strong>
                            </div>
                            <div class="progress rounded-pill bg-white" style="height: 12px;">
                                <div class="progress-bar bg-info rounded-pill" style="width: <?= $content_metrics['structure_score'] ?? 0 ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="fw-medium text-dark">Vocabulario</span>
                                <strong class="text-info"><?= $content_metrics['vocabulary_score'] ?? '--' ?>/100</strong>
                            </div>
                            <div class="progress rounded-pill bg-white" style="height: 12px;">
                                <div class="progress-bar bg-info rounded-pill" style="width: <?= $content_metrics['vocabulary_score'] ?? 0 ?>%"></div>
                            </div>
                        </div>
                        
                        <div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="fw-medium text-dark">Persuasión</span>
                                <strong class="text-info"><?= $content_metrics['persuasion_score'] ?? '--' ?>/100</strong>
                            </div>
                            <div class="progress rounded-pill bg-white" style="height: 12px;">
                                <div class="progress-bar bg-info rounded-pill" style="width: <?= $content_metrics['persuasion_score'] ?? 0 ?>%"></div>
                            </div>
                        </div>
                        
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<style>
.nav-pills .nav-link {
    color: #64748b;
    transition: all 0.3s ease;
}
.nav-pills .nav-link.active {
    background-color: var(--bs-primary);
    color: white !important;
    box-shadow: 0 4px 6px -1px rgba(99, 102, 241, 0.4);
}
.nav-pills .nav-link:not(.active):hover {
    background-color: #f1f5f9;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('radarChart').getContext('2d');
    new Chart(ctx, {
        type: 'radar',
        data: {
            labels: ['Voz', 'Cuerpo', 'Contenido'],
            datasets: [{
                label: 'Score',
                data: [<?= $analysis->voice_score ?>, <?= $analysis->body_score ?>, <?= $analysis->content_score ?>],
                backgroundColor: 'rgba(99, 102, 241, 0.2)',
                borderColor: 'rgba(99, 102, 241, 1)',
                borderWidth: 3,
                pointBackgroundColor: 'rgba(99, 102, 241, 1)',
                pointBorderColor: '#fff',
                pointHoverBackgroundColor: '#fff',
                pointHoverBorderColor: 'rgba(99, 102, 241, 1)',
                pointRadius: 5,
                pointHoverRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                r: {
                    min: 0,
                    max: 100,
                    ticks: { stepSize: 20, display: false },
                    grid: { color: 'rgba(0, 0, 0, 0.05)' },
                    angleLines: { color: 'rgba(0, 0, 0, 0.05)' },
                    pointLabels: {
                        font: { family: 'Outfit', size: 14, weight: 'bold' },
                        color: '#475569'
                    }
                }
            },
            plugins: { legend: { display: false } }
        }
    });
});
</script>
