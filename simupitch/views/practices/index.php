<div class="d-flex justify-content-between align-items-center mb-4 mt-2">
    <div>
        <h2 class="display-6 fw-bold mb-1">Historial de Prácticas</h2>
        <p class="text-muted fs-5">Lleva el seguimiento de todas tus simulaciones</p>
    </div>
    <a href="/practices/create" class="btn btn-primary btn-lg shadow-sm">
        <i class="bi bi-plus-lg me-1"></i> Nueva Práctica
    </a>
</div>

<div class="card shadow-md border-0 overflow-hidden animate-fade-in">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="border-collapse: separate; border-spacing: 0;">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-5 py-4 text-muted fw-bold text-uppercase tracking-wide small border-bottom-0">Título de la Sesión</th>
                        <th class="py-4 text-muted fw-bold text-uppercase tracking-wide small border-bottom-0">Tipo de Pitch</th>
                        <th class="py-4 text-muted fw-bold text-uppercase tracking-wide small border-bottom-0">Duración</th>
                        <th class="py-4 text-muted fw-bold text-uppercase tracking-wide small border-bottom-0">Estado</th>
                        <th class="py-4 text-muted fw-bold text-uppercase tracking-wide small border-bottom-0">Fecha</th>
                        <th class="text-end pe-5 py-4 border-bottom-0"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sessions)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <div class="bg-light rounded-circle d-inline-flex p-4 mb-3">
                                    <i class="bi bi-journal-x text-muted" style="font-size: 2rem;"></i>
                                </div>
                                <h5 class="fw-bold">Aún no hay prácticas registradas.</h5>
                                <p>Empieza ahora creando tu primera simulación.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($sessions as $session): ?>
                            <tr class="position-relative" style="transition: background-color 0.2s;">
                                <td class="ps-5 py-4 fw-bold text-dark fs-5">
                                    <a href="/practices/<?= $session->id ?>" class="text-decoration-none text-dark stretched-link">
                                        <?= e($session->title) ?>
                                    </a>
                                </td>
                                <td class="py-4">
                                    <span class="badge bg-secondary px-3 py-2 fw-medium rounded-pill border">
                                        <?= $session->getPitchTypeLabel() ?>
                                    </span>
                                </td>
                                <td class="py-4 text-muted fw-medium">
                                    <i class="bi bi-stopwatch me-1"></i> <?= $session->getFormattedDuration() ?>
                                </td>
                                <td class="py-4">
                                    <span class="badge bg-<?= $session->isCompleted() ? 'success' : 'warning text-dark' ?> px-3 py-2 rounded-pill shadow-sm">
                                        <?= $session->getStatusLabel() ?>
                                    </span>
                                </td>
                                <td class="py-4 text-muted fw-medium">
                                    <?= date('d M, Y', strtotime($session->created_at)) ?>
                                </td>
                                <td class="text-end pe-5 py-4 position-relative z-index-2">
                                    <a href="/practices/<?= $session->id ?>" class="btn btn-sm btn-outline-primary rounded-pill px-4 fw-bold">
                                        Ver Detalles
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($pages > 1): ?>
<nav class="mt-5 animate-fade-in">
    <ul class="pagination justify-content-center gap-2">
        <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
            <a class="page-link border-0 rounded-circle shadow-sm" href="?page=<?= $currentPage - 1 ?>" style="width: 40px; height: 40px; line-height: 24px; text-align: center;"><i class="bi bi-chevron-left"></i></a>
        </li>
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
                <a class="page-link border-0 rounded-circle <?= $i === $currentPage ? 'shadow-primary bg-primary text-white' : 'shadow-sm text-dark' ?> fw-bold" href="?page=<?= $i ?>" style="width: 40px; height: 40px; line-height: 24px; text-align: center;"><?= $i ?></a>
            </li>
        <?php endfor; ?>
        <li class="page-item <?= $currentPage >= $pages ? 'disabled' : '' ?>">
            <a class="page-link border-0 rounded-circle shadow-sm" href="?page=<?= $currentPage + 1 ?>" style="width: 40px; height: 40px; line-height: 24px; text-align: center;"><i class="bi bi-chevron-right"></i></a>
        </li>
    </ul>
</nav>
<?php endif; ?>

<style>
tbody tr:hover {
    background-color: #f8fafc;
}
.stretched-link::after {
    position: absolute;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    z-index: 1;
    content: "";
}
.z-index-2 {
    z-index: 2;
}
</style>
