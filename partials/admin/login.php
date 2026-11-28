<main class="min-vh-100 d-flex align-items-center justify-content-center p-3">
    <div class="login-card w-100 p-4 p-md-5 shadow-sm">
        <div class="text-center mb-4">
            <a href="<?= e($adminUrl) ?>" class="d-inline-block" title="Ir al Panel Administrativo">
                <img src="assets/img/pit-logo.png" alt="Logo del sistema" class="admin-logo mb-3" style="height: 64px;">
            </a>
            <h1 class="h3 mb-1">Panel Administrativo</h1>
            <p class="small text-secondary mb-0"><?= e($ev['title_short']) ?></p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> py-2 small" role="alert"><?= e($flash['text']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e($adminUrl) ?>" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="login">
            <div class="mb-3">
                <label for="adminPassword" class="form-label small fw-bold text-uppercase">Contraseña</label>
                <input type="password" class="form-control" id="adminPassword" name="password" autofocus required>
            </div>
            <button type="submit" class="btn btn-cn-red w-100 py-2">
                <i class="bi bi-shield-lock me-1"></i> Ingresar
            </button>
        </form>

        <div class="text-center mt-4">
            <a href="/" class="small text-secondary text-decoration-none">
                <i class="bi bi-arrow-left"></i> Volver a la landing
            </a>
        </div>
    </div>
</main>
