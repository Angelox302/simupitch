<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SimuPitch - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body class="auth-bg">
    <div class="container animate-fade-in">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5 text-center mb-4">
                <div class="d-inline-flex align-items-center justify-content-center p-3 rounded-circle bg-white shadow-sm mb-3">
                    <i class="bi bi-mic-fill text-primary" style="font-size: 2rem;"></i>
                </div>
                <h1 class="display-4 fw-bold text-dark mb-2">SimuPitch</h1>
                <p class="text-muted fs-5">Eleva tu comunicación con IA</p>
            </div>
        </div>
        
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <?php if ($error = flash('error')): ?>
                    <div class="alert alert-danger shadow-sm border-0 rounded-3">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= e($error) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success = flash('success')): ?>
                    <div class="alert alert-success shadow-sm border-0 rounded-3">
                        <i class="bi bi-check-circle-fill me-2"></i> <?= e($success) ?>
                    </div>
                <?php endif; ?>

                <div class="auth-card rounded-4 p-4 p-md-5">
                    <?= $content ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
