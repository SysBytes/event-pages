<header class="admin-topbar sticky-top py-2">
    <div class="container-fluid px-lg-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-3">
            <a href="<?= e($adminUrl) ?>" class="d-inline-flex align-items-center" title="Ir al Panel Administrativo">
                <img src="assets/img/pit-logo.png" alt="Logo del sistema" class="admin-logo">
            </a>
            <div>
                <h1 class="h5 mb-0">Panel Administrativo • <?= e($ev['title_short']) ?></h1>
                <span class="small text-secondary"><?= e($ev['venue']) ?> • Auditor: <code><?= e(admin_actor()) ?></code></span>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="api/admin-export.php" class="btn btn-sm btn-cn-blue">
                <i class="bi bi-filetype-csv me-1"></i> Exportar CSV
            </a>
            <a href="/" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-box-arrow-up-right me-1"></i> Ver Landing
            </a>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#adminPasswordModal">
                <i class="bi bi-key me-1"></i> Contraseña
            </button>
            <form method="post" action="<?= e($adminUrl) ?>" class="m-0">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-box-arrow-right me-1"></i> Cerrar Sesión
                </button>
            </form>
        </div>
    </div>
</header>
