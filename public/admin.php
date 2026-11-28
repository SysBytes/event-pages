<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/helpers.php';

app_session();
$ev = config('event');
$adminUrl = str_ends_with((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '.php') ? 'admin.php' : 'manager';

// Acciones de autenticación (POST + CSRF + PRG)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'El archivo enviado supera el tamaño máximo permitido por el servidor (post_max_size). Reduce el peso e inténtalo de nuevo.'];
        header('Location: ' . $adminUrl);
        exit;
    }
    $action = (string) ($_POST['action'] ?? '');
    $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;

    if (!csrf_verify($token)) {
        $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Sesión expirada. Inténtalo de nuevo.'];
    } elseif ($action === 'login') {
        $password = (string) ($_POST['password'] ?? '');
        if (admin_verify_password($password)) {
            admin_login();
        } else {
            $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Contraseña incorrecta.'];
        }
    } elseif ($action === 'save_site') {
        if (!admin_is_logged_in()) {
            $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Acceso no autorizado.'];
        } else {
            try {
                $_SESSION['admin_flash'] = ['type' => 'success', 'text' => admin_save_site_config($_POST, $_FILES)];
            } catch (InvalidArgumentException $ex) {
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => $ex->getMessage()];
            } catch (Throwable $ex) {
                error_log('[copa-navidad] ' . $ex::class . ': ' . $ex->getMessage());
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'No se pudo guardar la configuración. Inténtalo de nuevo.'];
            }
        }
        header('Location: ' . $adminUrl . '#personalizar');
        exit;
    } elseif ($action === 'delete_hero_image') {
        if (!admin_is_logged_in()) {
            $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Acceso no autorizado.'];
        } else {
            try {
                $imgPath = is_string($_POST['image_path'] ?? null) ? $_POST['image_path'] : '';
                site_config_storage()->deleteHeroImage($imgPath, admin_actor());
                $_SESSION['admin_flash'] = ['type' => 'success', 'text' => 'Imagen eliminada correctamente.'];
            } catch (InvalidArgumentException $ex) {
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => $ex->getMessage()];
            } catch (Throwable $ex) {
                error_log('[copa-navidad] ' . $ex::class . ': ' . $ex->getMessage());
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'No se pudo eliminar la imagen. Inténtalo de nuevo.'];
            }
        }
        header('Location: ' . $adminUrl . '#personalizar');
        exit;
    } elseif ($action === 'save_rules') {
        if (!admin_is_logged_in()) {
            $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Acceso no autorizado.', 'section' => 'reglas-layout'];
        } else {
            try {
                $_SESSION['admin_flash'] = ['type' => 'success', 'text' => admin_save_rules($_POST, $_FILES), 'section' => 'reglas-layout'];
            } catch (InvalidArgumentException $ex) {
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => $ex->getMessage(), 'section' => 'reglas-layout'];
            } catch (Throwable $ex) {
                error_log('[copa-navidad] ' . $ex::class . ': ' . $ex->getMessage());
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'No se pudo guardar el reglamento. Inténtalo de nuevo.', 'section' => 'reglas-layout'];
            }
        }
        header('Location: ' . $adminUrl . '#reglas-layout');
        exit;
    } elseif ($action === 'delete_rules_pdf') {
        if (!admin_is_logged_in()) {
            $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Acceso no autorizado.', 'section' => 'reglas-layout'];
        } else {
            try {
                site_config_storage()->deleteRulesPdf(admin_actor());
                $_SESSION['admin_flash'] = ['type' => 'success', 'text' => 'PDF del reglamento eliminado.', 'section' => 'reglas-layout'];
            } catch (Throwable $ex) {
                error_log('[copa-navidad] ' . $ex::class . ': ' . $ex->getMessage());
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'No se pudo eliminar el PDF.', 'section' => 'reglas-layout'];
            }
        }
        header('Location: ' . $adminUrl . '#reglas-layout');
        exit;
    } elseif ($action === 'save_layout') {
        if (!admin_is_logged_in()) {
            $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Acceso no autorizado.', 'section' => 'reglas-layout'];
        } else {
            try {
                $_SESSION['admin_flash'] = ['type' => 'success', 'text' => admin_save_layout($_POST, $_FILES), 'section' => 'reglas-layout'];
            } catch (InvalidArgumentException $ex) {
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => $ex->getMessage(), 'section' => 'reglas-layout'];
            } catch (Throwable $ex) {
                error_log('[copa-navidad] ' . $ex::class . ': ' . $ex->getMessage());
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'No se pudo guardar el layout. Inténtalo de nuevo.', 'section' => 'reglas-layout'];
            }
        }
        header('Location: ' . $adminUrl . '#reglas-layout');
        exit;
    } elseif ($action === 'delete_layout_image') {
        if (!admin_is_logged_in()) {
            $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Acceso no autorizado.', 'section' => 'reglas-layout'];
        } else {
            try {
                $imgPath = is_string($_POST['image_path'] ?? null) ? $_POST['image_path'] : '';
                site_config_storage()->deleteLayoutImage($imgPath, admin_actor());
                $_SESSION['admin_flash'] = ['type' => 'success', 'text' => 'Imagen de layout eliminada.', 'section' => 'reglas-layout'];
            } catch (InvalidArgumentException $ex) {
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => $ex->getMessage(), 'section' => 'reglas-layout'];
            } catch (Throwable $ex) {
                error_log('[copa-navidad] ' . $ex::class . ': ' . $ex->getMessage());
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'No se pudo eliminar la imagen del layout.', 'section' => 'reglas-layout'];
            }
        }
        header('Location: ' . $adminUrl . '#reglas-layout');
        exit;
    } elseif ($action === 'save_event_info') {
        if (!admin_is_logged_in()) {
            $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Acceso no autorizado.', 'section' => 'info-evento'];
        } else {
            try {
                $_SESSION['admin_flash'] = ['type' => 'success', 'text' => admin_save_event_info($_POST, $_FILES), 'section' => 'info-evento'];
            } catch (InvalidArgumentException $ex) {
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => $ex->getMessage(), 'section' => 'info-evento'];
            } catch (Throwable $ex) {
                error_log('[copa-navidad] ' . $ex::class . ': ' . $ex->getMessage());
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'No se pudo guardar la información del evento. Inténtalo de nuevo.', 'section' => 'info-evento'];
            }
        }
        header('Location: ' . $adminUrl . '#info-evento');
        exit;
    } elseif ($action === 'save_payments') {
        if (!admin_is_logged_in()) {
            $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Acceso no autorizado.', 'section' => 'medios-pago'];
        } else {
            try {
                $_SESSION['admin_flash'] = ['type' => 'success', 'text' => admin_save_payment_methods($_POST, $_FILES), 'section' => 'medios-pago'];
            } catch (InvalidArgumentException $ex) {
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => $ex->getMessage(), 'section' => 'medios-pago'];
            } catch (Throwable $ex) {
                error_log('[copa-navidad] ' . $ex::class . ': ' . $ex->getMessage());
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'No se pudieron guardar los medios de pago. Inténtalo de nuevo.', 'section' => 'medios-pago'];
            }
        }
        header('Location: ' . $adminUrl . '#medios-pago');
        exit;
    } elseif ($action === 'add_sponsor') {
        if (!admin_is_logged_in()) {
            $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Acceso no autorizado.', 'section' => 'sponsors-admin'];
        } else {
            try {
                $_SESSION['admin_flash'] = ['type' => 'success', 'text' => admin_add_sponsor($_POST, $_FILES), 'section' => 'sponsors-admin'];
            } catch (InvalidArgumentException $ex) {
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => $ex->getMessage(), 'section' => 'sponsors-admin'];
            } catch (Throwable $ex) {
                error_log('[copa-navidad] ' . $ex::class . ': ' . $ex->getMessage());
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'No se pudo agregar el sponsor. Inténtalo de nuevo.', 'section' => 'sponsors-admin'];
            }
        }
        header('Location: ' . $adminUrl . '#sponsors-admin');
        exit;
    } elseif ($action === 'update_sponsor') {
        if (!admin_is_logged_in()) {
            $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Acceso no autorizado.', 'section' => 'sponsors-admin'];
        } else {
            try {
                $_SESSION['admin_flash'] = ['type' => 'success', 'text' => admin_update_sponsor($_POST, $_FILES), 'section' => 'sponsors-admin'];
            } catch (InvalidArgumentException $ex) {
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => $ex->getMessage(), 'section' => 'sponsors-admin'];
            } catch (Throwable $ex) {
                error_log('[copa-navidad] ' . $ex::class . ': ' . $ex->getMessage());
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'No se pudo actualizar el sponsor. Inténtalo de nuevo.', 'section' => 'sponsors-admin'];
            }
        }
        header('Location: ' . $adminUrl . '#sponsors-admin');
        exit;
    } elseif ($action === 'delete_sponsor') {
        if (!admin_is_logged_in()) {
            $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Acceso no autorizado.', 'section' => 'sponsors-admin'];
        } else {
            try {
                $spId = is_string($_POST['sponsor_id'] ?? null) ? $_POST['sponsor_id'] : '';
                $_SESSION['admin_flash'] = ['type' => 'success', 'text' => admin_delete_sponsor($spId), 'section' => 'sponsors-admin'];
            } catch (InvalidArgumentException $ex) {
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => $ex->getMessage(), 'section' => 'sponsors-admin'];
            } catch (Throwable $ex) {
                error_log('[copa-navidad] ' . $ex::class . ': ' . $ex->getMessage());
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'No se pudo eliminar el sponsor. Inténtalo de nuevo.', 'section' => 'sponsors-admin'];
            }
        }
        header('Location: ' . $adminUrl . '#sponsors-admin');
        exit;
    } elseif ($action === 'logout') {
        admin_logout();
        $_SESSION['admin_flash'] = ['type' => 'success', 'text' => 'Sesión cerrada correctamente.'];
    }

    header('Location: ' . $adminUrl);
    exit;
}

$flash = $_SESSION['admin_flash'] ?? null;
unset($_SESSION['admin_flash']);

$csrf = csrf_token();
$loggedIn = admin_is_logged_in();

// Solo cargar datos si la sesión está autenticada.
$teams = $loggedIn ? storage()->all() : [];
$metrics = $loggedIn ? admin_metrics($teams) : [];
$site = $loggedIn ? site_config() : [];
$siteStore = $loggedIn ? site_config_storage() : null;
$heroImages = $loggedIn ? $siteStore->listHeroImages() : [];
$layoutGallery = $loggedIn ? $siteStore->listLayoutImages() : [];
$rulesPdfPath = ($loggedIn && $siteStore->publicFileExists($site['rules']['pdf_path'] ?? null)) ? (string) $site['rules']['pdf_path'] : null;
$flashSection = is_array($flash) ? (string) ($flash['section'] ?? 'personalizar') : '';
$siteOpen = $flash !== null && $loggedIn && $flashSection === 'personalizar';
$rulesOpen = $flash !== null && $loggedIn && $flashSection === 'reglas-layout';
$eventInfoOpen = $flash !== null && $loggedIn && $flashSection === 'info-evento';
$paymentsOpen = $flash !== null && $loggedIn && $flashSection === 'medios-pago';
$sponsorsOpen = $flash !== null && $loggedIn && $flashSection === 'sponsors-admin';
$cdLocal = '';
if ($loggedIn && ($site['event']['countdown_target'] ?? '') !== '') {
    $cdLocal = (new DateTimeImmutable($site['event']['countdown_target']))->setTimezone(new DateTimeZone(SiteConfigStorage::TZ))->format('Y-m-d\TH:i');
}
$visLabels = [
    'hero' => ['Hero (portada)', ''],
    'event_info' => ['Información del evento', ''],
    'countdown' => ['Cuenta regresiva', ''],
    'teams_list' => ['Lista de equipos e inscripción', ''],
    'prizes' => ['Premiación', ''],
    'sponsors' => ['Sponsors', ''],
    'rules_nav' => ['Reglas (menú y modal)', 'Muestra el enlace «Reglas» en la barra superior.'],
    'layout_nav' => ['Layout (menú y modal)', 'Muestra el enlace «Layout» en la barra superior.'],
];
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <?php if ($loggedIn): ?>
        <meta name="csrf-token" content="<?= e($csrf) ?>">
    <?php endif; ?>
    <title>Administración • <?= e($ev['title_short']) ?></title>
    <link rel="icon" type="image/png" href="assets/img/pit-logo.png">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Oswald:wght@600;700&display=swap">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --cn-red: #cf2a30;
            --cn-red-dark: #a81f24;
            --cn-blue: #236ea4;
            --cn-ink: #0f172a;
            --cn-muted: #475569;
            --cn-line: #e2e8f0;
        }

        body {
            background: #f8fafc;
            color: var(--cn-ink);
            font-family: "Montserrat", system-ui, -apple-system, sans-serif;
        }

        h1,
        h2,
        h3,
        .font-display {
            font-family: "Oswald", sans-serif;
            text-transform: uppercase;
            letter-spacing: 0.02em;
        }

        .tnum {
            font-variant-numeric: tabular-nums;
        }

        .btn-cn-red {
            background: var(--cn-red);
            border-color: var(--cn-red);
            color: #fff;
            font-weight: 600;
        }

        .btn-cn-red:hover {
            background: var(--cn-red-dark);
            border-color: var(--cn-red-dark);
            color: #fff;
        }

        .btn-cn-blue {
            background: var(--cn-blue);
            border-color: var(--cn-blue);
            color: #fff;
            font-weight: 600;
        }

        .btn-cn-blue:hover {
            background: var(--cn-blue-dark, #19527c);
            border-color: var(--cn-blue-dark, #19527c);
            color: #fff;
        }

        .admin-topbar {
            background: #fff;
            border-bottom: 1px solid var(--cn-line);
        }

        .admin-logo {
            height: 42px;
            width: auto;
            object-fit: contain;
        }

        .stat-card {
            background: #fff;
            border: 1px solid var(--cn-line);
            border-top: 3px solid var(--cn-blue);
            border-radius: 10px;
            padding: 1rem 1.15rem;
            height: 100%;
        }

        .stat-card.accent-red {
            border-top-color: var(--cn-red);
        }

        .stat-card.accent-green {
            border-top-color: #16a34a;
        }

        .stat-card.accent-amber {
            border-top-color: #d97706;
        }

        .stat-label {
            font-size: .72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--cn-muted);
        }

        .stat-val {
            font-family: "Oswald", sans-serif;
            font-size: 2rem;
            font-weight: 700;
            line-height: 1.15;
            color: var(--cn-ink);
        }

        .panel-card {
            background: #fff;
            border: 1px solid var(--cn-line);
            border-radius: 10px;
        }

        .admin-table thead th {
            font-size: .72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .07em;
            color: var(--cn-muted);
            background: #f8fafc;
            border-bottom: 2px solid var(--cn-line);
            white-space: nowrap;
        }

        .admin-table td {
            vertical-align: middle;
            font-size: .88rem;
        }

        .status-pill {
            display: inline-block;
            padding: .25rem .65rem;
            border-radius: 999px;
            font-size: .75rem;
            font-weight: 700;
            border: 1px solid transparent;
        }

        .status-confirmado {
            background: #dcfce7;
            color: #166534;
            border-color: #86efac;
        }

        .status-confirmando {
            background: #fef9c3;
            color: #854d0e;
            border-color: #fde047;
        }

        .status-pendiente {
            background: #fee2e2;
            color: #991b1b;
            border-color: #fca5a5;
        }

        .login-card {
            max-width: 420px;
            background: #fff;
            border: 1px solid var(--cn-line);
            border-radius: 12px;
        }
    </style>
    <?= theme_css_vars(site_config()) ?>
</head>

<body>

    <?php if (!$loggedIn): ?>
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
    <?php else: ?>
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
                    <a href="index.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Ver Landing
                    </a>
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

        <main class="container-fluid px-lg-4 py-4">
            <div class="alert d-none" id="adminAlert" role="alert"></div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> py-2 small" role="alert"><?= e($flash['text']) ?></div>
            <?php endif; ?>

            <!-- Personalizar sitio: hero, evento y visibilidad -->
            <details class="panel-card mb-4" id="personalizar" <?= $siteOpen ? ' open' : '' ?>>
                <summary class="p-3 fw-bold" style="cursor:pointer"><i class="bi bi-sliders text-primary me-2"></i>Personalizar sitio <span class="fw-normal small text-secondary">• Hero, datos del evento y secciones visibles</span></summary>
                <form method="post" action="<?= e($adminUrl) ?>" enctype="multipart/form-data" class="p-3 pt-0 border-top" id="siteForm">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="save_site">

                    <div class="row g-4 mt-0">
                        <div class="col-lg-6">
                            <h6 class="small fw-bold text-uppercase mt-3">Textos del Hero</h6>
                            <div class="row g-2">
                                <div class="col-12"><label class="form-label small fw-bold" for="hBadge">Subtítulo superior</label>
                                    <input type="text" class="form-control form-control-sm" id="hBadge" name="hero[badge]" maxlength="120" value="<?= e($site['hero']['badge']) ?>">
                                </div>
                                <div class="col-12"><label class="form-label small fw-bold" for="hTitle">Título (línea 1) *</label>
                                    <input type="text" class="form-control form-control-sm" id="hTitle" name="hero[title]" maxlength="80" required value="<?= e($site['hero']['title']) ?>">
                                </div>
                                <div class="col-12"><label class="form-label small fw-bold" for="hSub">Título destacado (línea 2, color primario)</label>
                                    <input type="text" class="form-control form-control-sm" id="hSub" name="hero[subtitle]" maxlength="80" value="<?= e($site['hero']['subtitle']) ?>">
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <h6 class="small fw-bold text-uppercase mt-3">Datos del evento</h6>
                            <div class="row g-2">
                                <div class="col-12"><label class="form-label small fw-bold" for="eTitleShort">Nombre del torneo *</label>
                                    <input type="text" class="form-control form-control-sm" id="eTitleShort" name="event[title_short]" maxlength="100" required value="<?= e($site['event']['title_short'] ?? $ev['title_short']) ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold mb-1" for="siteLogo">Logo del sitio (navbar y footer) <span class="fw-normal text-secondary">(PNG, WEBP o JPG · máx. 5 MB)</span></label>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <img src="<?= e($ev['logo']) ?>" alt="Logo actual" class="rounded border bg-light p-1" style="height:44px;width:auto;max-width:120px;object-fit:contain">
                                        <div class="flex-grow-1" style="min-width:180px">
                                            <input type="file" class="form-control form-control-sm js-file-validate" id="siteLogo" name="site_logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-bytes="5242880"
                                                data-allowed-ext="jpg,jpeg,png,webp">
                                            <?php $defaultLogoPath = (string) ((require dirname(__DIR__) . '/src/config.php')['event']['logo'] ?? 'assets/img/pit-logo.png'); ?>
                                            <?php if (($site['event']['logo_path'] ?? $defaultLogoPath) !== $defaultLogoPath): ?>
                                                <div class="form-check mt-1">
                                                    <input class="form-check-input" type="checkbox" id="resetSiteLogo" name="reset_site_logo" value="1">
                                                    <label class="form-check-label small" for="resetSiteLogo">Restaurar logo predeterminado</label>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <?php $hasCustomFav = !empty($site['event']['favicon_path']) && $siteStore && $siteStore->publicFileExists($site['event']['favicon_path']); ?>
                                    <label class="form-label small fw-bold mb-1" for="siteFavicon">Favicon <span class="fw-normal text-secondary">(ICO, PNG, WEBP o JPG · opcional, si no se sube usa el logo)</span></label>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <img src="<?= e($ev['favicon'] ?? $ev['logo']) ?>" alt="Favicon actual" class="rounded border bg-light p-1" style="height:36px;width:36px;object-fit:contain">
                                        <div class="flex-grow-1" style="min-width:180px">
                                            <input type="file" class="form-control form-control-sm js-file-validate" id="siteFavicon" name="site_favicon" accept=".ico,.png,.webp,.jpg,.jpeg,image/x-icon,image/png,image/webp,image/jpeg"
                                                data-max-bytes="5242880" data-allowed-ext="ico,png,webp,jpg,jpeg">
                                            <?php if ($hasCustomFav): ?>
                                                <div class="form-check mt-1">
                                                    <input class="form-check-input" type="checkbox" id="resetSiteFavicon" name="reset_site_favicon" value="1">
                                                    <label class="form-check-label small" for="resetSiteFavicon">Quitar favicon personalizado (usar el logo)</label>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-7"><label class="form-label small fw-bold" for="eDate">Fecha (texto) *</label>
                                    <input type="text" class="form-control form-control-sm" id="eDate" name="event[date_label]" maxlength="80" required value="<?= e($site['event']['date_label']) ?>">
                                </div>
                                <div class="col-md-5"><label class="form-label small fw-bold" for="eTime">Hora (texto) *</label>
                                    <input type="text" class="form-control form-control-sm" id="eTime" name="event[time_label]" maxlength="40" required value="<?= e($site['event']['time_label']) ?>">
                                </div>
                                <div class="col-md-6"><label class="form-label small fw-bold" for="eVenue">Lugar *</label>
                                    <input type="text" class="form-control form-control-sm" id="eVenue" name="event[venue_name]" maxlength="120" required value="<?= e($site['event']['venue_name']) ?>">
                                </div>
                                <div class="col-md-6"><label class="form-label small fw-bold" for="eFee">Inscripción (COP) *</label>
                                    <input type="number" class="form-control form-control-sm tnum" id="eFee" name="event[fee_cop]" min="1000" max="10000000" step="1000" required value="<?= (int) $site['event']['fee_cop'] ?>">
                                </div>
                                <div class="col-12"><label class="form-label small fw-bold" for="eUrl">Enlace del lugar (Maps) *</label>
                                    <input type="url" class="form-control form-control-sm" id="eUrl" name="event[venue_url]" maxlength="500" required value="<?= e($site['event']['venue_url']) ?>">
                                </div>
                                <div class="col-12"><label class="form-label small fw-bold" for="eCd">Cuenta regresiva hasta (hora de Bogotá) *</label>
                                    <input type="datetime-local" class="form-control form-control-sm" id="eCd" name="event[countdown_target]" required value="<?= e($cdLocal) ?>">
                                </div>
                            </div>
                            <div class="form-text">Este valor se muestra en la landing, el modal de pago y el recaudo del panel.</div>
                        </div>
                    </div>

                    <h6 class="small fw-bold text-uppercase mt-4 mb-1">Imágenes del Hero / Slider</h6>
                    <p class="small text-secondary mb-2">Marca <strong>1 imagen</strong> para fondo fijo o <strong>2 o más</strong> para activar el slideshow automático. La marcada como <strong>Principal</strong> aparecerá primero.</p>
                    <div class="row g-2 mb-2">
                        <?php $canDeleteHero = count($heroImages) > 1; ?>
                        <?php foreach ($heroImages as $i => $img):
                            $isSelected = in_array($img['path'], $site['hero']['images'] ?? [], true);
                            $isActive = $img['path'] === ($site['hero']['active_image'] ?? '');
                            ?>
                            <div class="col-6 col-md-4 col-xl-3">
                                <div class="border rounded p-2 h-100 <?= $isSelected ? 'border-primary bg-primary-subtle bg-opacity-10' : 'bg-white' ?>">
                                    <div class="position-relative mb-2">
                                        <label class="d-block mb-0" for="hsel<?= $i ?>" style="cursor:pointer">
                                            <img src="<?= e($img['path']) ?>" alt="" class="w-100 rounded" style="height:84px;object-fit:cover" loading="lazy">
                                            <span class="d-block small text-truncate mt-1 fw-semibold" title="<?= e($img['path']) ?>"><?= e($img['group']) ?> · <?= e(basename($img['path'])) ?></span>
                                        </label>
                                        <?php if ($canDeleteHero): ?>
                                            <button type="button" class="btn btn-sm btn-light border text-danger position-absolute top-0 end-0 m-1 px-1 py-0" title="Eliminar imagen" aria-label="Eliminar <?= e(basename($img['path'])) ?>"
                                                data-delete-hero-image="<?= e($img['path']) ?>">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between gap-2 pt-1 border-top">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox" name="hero_images[]" id="hsel<?= $i ?>" value="<?= e($img['path']) ?>" <?= $isSelected ? ' checked' : '' ?>>
                                            <label class="form-check-label small" for="hsel<?= $i ?>">Mostrar</label>
                                        </div>
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="radio" name="active_image" id="himg<?= $i ?>" value="<?= e($img['path']) ?>" <?= $isActive ? ' checked' : '' ?>>
                                            <label class="form-check-label small" for="himg<?= $i ?>">Principal</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold" for="heroUpload">Subir nueva imagen <span class="fw-normal text-secondary">(JPG, PNG o WEBP · máx. 5 MB · se añade y activa al guardar)</span></label>
                            <input type="file" class="form-control form-control-sm js-file-validate" id="heroUpload" name="hero_upload" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-bytes="5242880"
                                data-allowed-ext="jpg,jpeg,png,webp">
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-4 mb-2">
                        <h6 class="small fw-bold text-uppercase mb-0">Paleta de colores del sitio</h6>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="resetThemeColors">Restaurar colores originales</button>
                    </div>
                    <?php
                    $themeFields = [
                        'primary' => ['Primario', '#cf2a30'],
                        'primary_dark' => ['Primario oscuro (hover)', '#a81f24'],
                        'secondary' => ['Secundario', '#236ea4'],
                        'secondary_dark' => ['Secundario oscuro (hover)', '#19527c'],
                    ];
                    ?>
                    <div class="row g-2 mb-3">
                        <?php foreach ($themeFields as $tk => [$tLabel, $tDef]):
                            $tVal = (string) ($site['theme'][$tk] ?? $tDef); ?>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold mb-1" for="th_<?= e($tk) ?>"><?= e($tLabel) ?></label>
                                <div class="input-group input-group-sm">
                                    <input type="color" class="form-control form-control-color js-theme-color" id="th_<?= e($tk) ?>" name="theme[<?= e($tk) ?>]" value="<?= e($tVal) ?>" data-default="<?= e($tDef) ?>" title="<?= e($tLabel) ?>">
                                    <input type="text" class="form-control font-monospace js-theme-hex" value="<?= e($tVal) ?>" maxlength="7" aria-label="Código hexadecimal de <?= e($tLabel) ?>">
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <h6 class="small fw-bold text-uppercase mt-4">Secciones visibles en la landing</h6>
                    <div class="row g-2">
                        <?php foreach ($visLabels as $k => [$label, $hint]): ?>
                            <div class="col-md-6 col-xl-3">
                                <input type="hidden" name="vis[<?= e($k) ?>]" value="0">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="vis_<?= e($k) ?>" name="vis[<?= e($k) ?>]" value="1" <?= !empty($site['sections_visibility'][$k]) ? ' checked' : '' ?>>
                                    <label class="form-check-label small fw-bold" for="vis_<?= e($k) ?>"><?= e($label) ?></label>
                                    <?php if ($hint !== ''): ?>
                                        <div class="form-text mt-0"><?= e($hint) ?></div><?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-4">
                        <span class="small text-secondary">
                            <?php if (!empty($site['updated_at'])): ?>Última modificación: <?= e(format_bogota($site['updated_at'])) ?><?php if (($site['updated_by_email'] ?? '') !== ''): ?> por
                                    <code><?= e($site['updated_by_email']) ?></code><?php endif; ?><?php endif; ?>
                        </span>
                        <button type="submit" class="btn btn-cn-red btn-sm px-4"><i class="bi bi-check2-circle me-1"></i>Guardar cambios</button>
                    </div>
                </form>
            </details>
            <form method="post" action="<?= e($adminUrl) ?>" id="deleteHeroImageForm" class="d-none">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="delete_hero_image">
                <input type="hidden" name="image_path" id="deleteHeroImagePath" value="">
            </form>

            <!-- Reglamento (.pdf) y Layout de Cancha (1 a 4 imágenes) -->
            <details class="panel-card mb-4" id="info-evento" <?= $eventInfoOpen ? ' open' : '' ?>>
                <summary class="p-3 fw-bold" style="cursor:pointer">
                    <i class="bi bi-info-circle text-primary me-2"></i>Información del Evento
                    <span class="fw-normal small text-secondary">• Descripción, características del torneo, imagen y tarjetas resumen</span>
                </summary>
                <?php
                $ei = is_array($site['event_info'] ?? null) ? $site['event_info'] : [];
                $eiImg = (string) ($ei['image'] ?? 'assets/img/img-players.png');
                if ($siteStore && !$siteStore->publicFileExists($eiImg)) {
                    $eiImg = 'assets/img/img-players.png';
                }
                $eiHighlights = is_array($ei['highlights'] ?? null) ? $ei['highlights'] : [];
                ?>
                <form method="post" action="<?= e($adminUrl) ?>" enctype="multipart/form-data" class="p-3 pt-0 border-top">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="save_event_info">

                    <div class="row g-4 mt-0">
                        <div class="col-lg-6">
                            <h6 class="small fw-bold text-uppercase mt-3">Textos principales</h6>
                            <div class="row g-2">
                                <div class="col-12"><label class="form-label small fw-bold" for="eiSub">Subtítulo superior *</label>
                                    <input type="text" class="form-control form-control-sm" id="eiSub" name="ei[subtitle]" maxlength="80" required value="<?= e($ei['subtitle'] ?? 'Información del Torneo') ?>">
                                </div>
                                <div class="col-md-6"><label class="form-label small fw-bold" for="eiTitle">Título (línea 1) *</label>
                                    <input type="text" class="form-control form-control-sm" id="eiTitle" name="ei[title]" maxlength="80" required value="<?= e($ei['title'] ?? 'Copa Navidad') ?>">
                                </div>
                                <div class="col-md-6"><label class="form-label small fw-bold" for="eiHigh">Título destacado (línea 2)</label>
                                    <input type="text" class="form-control form-control-sm" id="eiHigh" name="ei[title_highlight]" maxlength="80" value="<?= e($ei['title_highlight'] ?? '3 vs 3 • D500') ?>">
                                </div>
                                <div class="col-12"><label class="form-label small fw-bold" for="eiDesc">Descripción</label>
                                    <textarea class="form-control form-control-sm" id="eiDesc" name="ei[description]" maxlength="600" rows="4"><?= e($ei['description'] ?? '') ?></textarea>
                                </div>
                            </div>

                            <h6 class="small fw-bold text-uppercase mt-4">Tarjetas de resumen</h6>
                            <div class="row g-2">
                                <div class="col-md-6"><label class="form-label small fw-bold" for="eiCong">Hora reunión capitanes *</label>
                                    <input type="text" class="form-control form-control-sm" id="eiCong" name="ei[congresillo]" maxlength="40" required value="<?= e($ei['congresillo'] ?? '7:30 AM') ?>">
                                </div>
                                <div class="col-md-6"><label class="form-label small fw-bold" for="eiCity">Ciudad *</label>
                                    <input type="text" class="form-control form-control-sm" id="eiCity" name="ei[city]" maxlength="80" required value="<?= e($ei['city'] ?? 'Bogotá, Colombia') ?>">
                                </div>
                                <div class="col-12"><label class="form-label small fw-bold" for="eiDateNote">Texto tarjeta de fecha <span class="fw-normal text-secondary">(acepta saltos de línea)</span></label>
                                    <textarea class="form-control form-control-sm" id="eiDateNote" name="ei[card_date_note]" maxlength="160" rows="2"><?= e($ei['card_date_note'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="d-flex align-items-center justify-content-between mt-3 mb-2">
                                <h6 class="small fw-bold text-uppercase mb-0">Características del torneo</h6>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="eiAddHighlight">+ Agregar punto</button>
                            </div>
                            <div id="eiHighlightsWrap" class="d-flex flex-column gap-2 mb-2">
                                <?php foreach ($eiHighlights as $row): ?>
                                    <div class="input-group input-group-sm js-hl-row">
                                        <input type="text" class="form-control" name="ei_hl_label[]" placeholder="Etiqueta (ej. Categoría)" maxlength="60" value="<?= e($row['label'] ?? '') ?>" style="max-width:42%">
                                        <input type="text" class="form-control" name="ei_hl_value[]" placeholder="Detalle" maxlength="180" value="<?= e($row['value'] ?? '') ?>">
                                        <button type="button" class="btn btn-outline-danger js-hl-del" title="Quitar">&times;</button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="form-text mb-4">El punto de <strong>Inscripción</strong> se agrega automáticamente con la tarifa y cupo máximo configurados.</div>

                            <h6 class="small fw-bold text-uppercase">Imagen de la sección</h6>
                            <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                                <img src="<?= e($eiImg) ?>" alt="" class="rounded border bg-light" style="height:88px;width:132px;object-fit:cover">
                                <div class="flex-grow-1" style="min-width:220px">
                                    <label class="form-label small fw-bold mb-1" for="eventImage">Reemplazar imagen <span class="fw-normal text-secondary">(JPG, PNG o WEBP · máx. 5 MB)</span></label>
                                    <input type="file" class="form-control form-control-sm mb-2 js-file-validate" id="eventImage" name="event_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-bytes="5242880"
                                        data-allowed-ext="jpg,jpeg,png,webp">
                                    <?php if ($eiImg !== 'assets/img/img-players.png'): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="resetEventImage" name="reset_event_image" value="1">
                                            <label class="form-check-label small" for="resetEventImage">Restaurar imagen predeterminada</label>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-cn-red btn-sm px-4"><i class="bi bi-check2-circle me-1"></i>Guardar Información del Evento</button>
                    </div>
                </form>
            </details>

            <!-- Reglamento (.pdf) y Layout de Cancha (1 a 4 imágenes) -->
            <details class="panel-card mb-4" id="reglas-layout" <?= $rulesOpen ? ' open' : '' ?>>
                <summary class="p-3 fw-bold" style="cursor:pointer">
                    <i class="bi bi-file-earmark-pdf text-danger me-2"></i>Reglamento y Layout de Cancha
                    <span class="fw-normal small text-secondary">• PDF de reglas y galería de 1 a 4 imágenes del campo</span>
                </summary>
                <div class="p-3 pt-0 border-top">
                    <div class="row g-4 mt-0">
                        <!-- Columna 1: Reglamento Oficial (.pdf) -->
                        <div class="col-lg-5">
                            <form method="post" action="<?= e($adminUrl) ?>" enctype="multipart/form-data" class="h-100 d-flex flex-column">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="action" value="save_rules">
                                <h6 class="small fw-bold text-uppercase mt-3">Reglamento Oficial (.pdf)</h6>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold" for="rulesTitle">Título del modal *</label>
                                    <input type="text" class="form-control form-control-sm" id="rulesTitle" name="rules_title" maxlength="120" required value="<?= e($site['rules']['title'] ?? 'Reglamento Oficial') ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold d-block">Archivo actual</label>
                                    <?php if ($rulesPdfPath !== null): ?>
                                        <div class="border rounded p-2 bg-light d-flex flex-wrap align-items-center justify-content-between gap-2">
                                            <span class="small text-truncate fw-semibold" title="<?= e($rulesPdfPath) ?>">
                                                <i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i><?= e(basename($rulesPdfPath)) ?>
                                            </span>
                                            <div class="d-flex gap-1">
                                                <a href="<?= e($rulesPdfPath) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary py-0 px-2">Ver PDF</a>
                                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" id="deleteRulesPdfBtn">Eliminar</button>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="border rounded p-2 bg-light small text-secondary">Aún no se ha subido ningún PDF de reglamento.</div>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold" for="rulesPdf">Subir / reemplazar PDF <span class="fw-normal text-secondary">(solo .pdf · máx. 10 MB)</span></label>
                                    <input type="file" class="form-control form-control-sm js-file-validate" id="rulesPdf" name="rules_pdf" accept=".pdf,application/pdf" data-max-bytes="10485760" data-allowed-ext="pdf">
                                </div>
                                <div class="mt-auto">
                                    <button type="submit" class="btn btn-cn-blue btn-sm px-3"><i class="bi bi-upload me-1"></i>Guardar Reglamento</button>
                                </div>
                            </form>
                        </div>

                        <!-- Columna 2: Layout de Cancha (1 a 4 imágenes) -->
                        <div class="col-lg-7">
                            <form method="post" action="<?= e($adminUrl) ?>" enctype="multipart/form-data" id="layoutForm">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="action" value="save_layout">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 mb-2">
                                    <h6 class="small fw-bold text-uppercase mb-0">Layout de Cancha (1 a 4 imágenes)</h6>
                                    <?php
                                    $selectedLayout = array_values(array_filter(
                                        (array) ($site['layout']['images'] ?? []),
                                        static fn(mixed $p): bool => is_string($p) && in_array($p, $layoutGallery, true)
                                    ));
                                    ?>
                                    <span class="badge text-bg-light border text-dark" id="layoutCountBadge">Seleccionadas: <?= count($selectedLayout) ?> / 4</span>
                                </div>
                                <div class="alert alert-warning py-2 small d-none" id="layoutLimitAlert" role="alert">
                                    Solo puedes seleccionar un máximo de <strong>4 imágenes</strong> para el Layout de Cancha. Desmarca alguna antes de agregar otra.
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold" for="layoutTitle">Título del modal *</label>
                                    <input type="text" class="form-control form-control-sm" id="layoutTitle" name="layout_title" maxlength="120" required value="<?= e($site['layout']['title'] ?? 'Layout de Cancha') ?>">
                                </div>

                                <?php if ($layoutGallery !== []): ?>
                                    <div class="row g-2 mb-3">
                                        <?php foreach ($layoutGallery as $i => $lPath):
                                            $selPos = array_search($lPath, $selectedLayout, true);
                                            $isSel = $selPos !== false;
                                            $ordVal = $isSel ? ($selPos + 1) : ($i + 1);
                                            ?>
                                            <div class="col-6 col-md-4 col-xl-3">
                                                <div class="border rounded p-2 h-100 <?= $isSel ? 'border-primary bg-primary-subtle bg-opacity-10' : 'bg-white' ?>">
                                                    <div class="position-relative mb-2">
                                                        <label class="d-block mb-0" for="lsel<?= $i ?>" style="cursor:pointer">
                                                            <img src="<?= e($lPath) ?>" alt="" class="w-100 rounded" style="height:76px;object-fit:cover" loading="lazy">
                                                            <span class="d-block small text-truncate mt-1 fw-semibold" title="<?= e($lPath) ?>"><?= e(basename($lPath)) ?></span>
                                                        </label>
                                                        <button type="button" class="btn btn-sm btn-light border text-danger position-absolute top-0 end-0 m-1 px-1 py-0" title="Eliminar imagen" aria-label="Eliminar <?= e(basename($lPath)) ?>"
                                                            data-delete-layout-image="<?= e($lPath) ?>">
                                                            <i class="bi bi-trash3"></i>
                                                        </button>
                                                    </div>
                                                    <div class="d-flex align-items-center justify-content-between gap-1 pt-1 border-top">
                                                        <div class="form-check mb-0">
                                                            <input class="form-check-input js-layout-check" type="checkbox" name="layout_images[]" id="lsel<?= $i ?>" value="<?= e($lPath) ?>" <?= $isSel ? ' checked' : '' ?>>
                                                            <label class="form-check-label small" for="lsel<?= $i ?>">Usar</label>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-1" title="Orden de aparición (1 a 4)">
                                                            <span class="small text-secondary">#</span>
                                                            <input type="number" class="form-control form-control-sm px-1 py-0 text-center" style="width:44px" name="layout_order[<?= e($lPath) ?>]" min="1" max="99" value="<?= (int) $ordVal ?>"
                                                                aria-label="Orden de <?= e(basename($lPath)) ?>">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="border rounded p-3 bg-light small text-secondary mb-3">
                                        Aún no hay imágenes de layout cargadas. Sube entre 1 y 4 imágenes a continuación.
                                    </div>
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label class="form-label small fw-bold" for="layoutUploads">Subir imágenes de layout <span class="fw-normal text-secondary">(JPG, PNG o WEBP · máx. 5 MB c/u · puedes elegir varias)</span></label>
                                    <input type="file" class="form-control form-control-sm js-file-validate" id="layoutUploads" name="layout_uploads[]" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-bytes="5242880"
                                        data-allowed-ext="jpg,jpeg,png,webp" data-layout-max="4" multiple>
                                </div>
                                <button type="submit" class="btn btn-cn-red btn-sm px-3"><i class="bi bi-check2-circle me-1"></i>Guardar Layout</button>
                            </form>
                        </div>
                    </div>
                </div>
            </details>

            <!-- Medios de Pago Manuales (Cuenta de Ahorros, Bre-B y Código QR) -->
            <details class="panel-card mb-4" id="medios-pago" <?= $paymentsOpen ? ' open' : '' ?>>
                <summary class="p-3 fw-bold" style="cursor:pointer">
                    <i class="bi bi-wallet2 text-success me-2"></i>Medios de Pago Manuales
                    <span class="fw-normal small text-secondary">• Cuenta de ahorros, transferencia Bre-B y código QR</span>
                </summary>
                <?php
                $pm = is_array($site['payment_methods'] ?? null) ? $site['payment_methods'] : [];
                $sa = is_array($pm['savings_account'] ?? null) ? $pm['savings_account'] : [];
                $bb = is_array($pm['bre_b'] ?? null) ? $pm['bre_b'] : [];
                $qr = is_array($pm['qr_code'] ?? null) ? $pm['qr_code'] : [];
                $qrImgPath = ($siteStore && $siteStore->publicFileExists($qr['image_path'] ?? null)) ? (string) $qr['image_path'] : null;
                ?>
                <form method="post" action="<?= e($adminUrl) ?>" enctype="multipart/form-data" class="p-3 pt-0 border-top">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="save_payments">

                    <div class="row g-3 mt-1">
                        <!-- 1. Depósito en cuenta de ahorros -->
                        <div class="col-lg-4">
                            <div class="border rounded p-3 h-100 bg-light">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <h6 class="small fw-bold text-uppercase mb-0"><i class="bi bi-bank text-primary me-1"></i>Cuenta de Ahorros</h6>
                                    <input type="hidden" name="pm[savings_account][enabled]" value="0">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="pmSaEnabled" name="pm[savings_account][enabled]" value="1" <?= !empty($sa['enabled']) ? ' checked' : '' ?>>
                                        <label class="form-check-label small fw-semibold" for="pmSaEnabled">Activa</label>
                                    </div>
                                </div>
                                <div class="row g-2">
                                    <div class="col-12"><label class="form-label small fw-bold" for="pmSaLabel">Etiqueta</label>
                                        <input type="text" class="form-control form-control-sm" id="pmSaLabel" name="pm[savings_account][label]" maxlength="80" value="<?= e($sa['label'] ?? 'Depósito en cuenta de ahorros') ?>">
                                    </div>
                                    <div class="col-7"><label class="form-label small fw-bold" for="pmSaBank">Banco</label>
                                        <input type="text" class="form-control form-control-sm" id="pmSaBank" name="pm[savings_account][bank]" maxlength="80" placeholder="Ej. Bancolombia" value="<?= e($sa['bank'] ?? '') ?>">
                                    </div>
                                    <div class="col-5"><label class="form-label small fw-bold" for="pmSaType">Tipo</label>
                                        <input type="text" class="form-control form-control-sm" id="pmSaType" name="pm[savings_account][account_type]" maxlength="40" value="<?= e($sa['account_type'] ?? 'Ahorros') ?>">
                                    </div>
                                    <div class="col-12"><label class="form-label small fw-bold" for="pmSaNum">Número de cuenta</label>
                                        <input type="text" class="form-control form-control-sm font-monospace" id="pmSaNum" name="pm[savings_account][account_number]" maxlength="60" value="<?= e($sa['account_number'] ?? '') ?>">
                                    </div>
                                    <div class="col-7"><label class="form-label small fw-bold" for="pmSaHolder">Titular</label>
                                        <input type="text" class="form-control form-control-sm" id="pmSaHolder" name="pm[savings_account][holder_name]" maxlength="100" value="<?= e($sa['holder_name'] ?? '') ?>">
                                    </div>
                                    <div class="col-5"><label class="form-label small fw-bold" for="pmSaId">C.C. / NIT</label>
                                        <input type="text" class="form-control form-control-sm" id="pmSaId" name="pm[savings_account][holder_id]" maxlength="40" value="<?= e($sa['holder_id'] ?? '') ?>">
                                    </div>
                                    <div class="col-12"><label class="form-label small fw-bold" for="pmSaNotes">Notas / instrucciones</label>
                                        <textarea class="form-control form-control-sm" id="pmSaNotes" name="pm[savings_account][notes]" maxlength="300" rows="2"><?= e($sa['notes'] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Transferencia vía Bre-B -->
                        <div class="col-lg-4">
                            <div class="border rounded p-3 h-100 bg-light">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <h6 class="small fw-bold text-uppercase mb-0"><i class="bi bi-lightning-charge text-primary me-1"></i>Transferencia Bre-B</h6>
                                    <input type="hidden" name="pm[bre_b][enabled]" value="0">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="pmBbEnabled" name="pm[bre_b][enabled]" value="1" <?= !empty($bb['enabled']) ? ' checked' : '' ?>>
                                        <label class="form-check-label small fw-semibold" for="pmBbEnabled">Activa</label>
                                    </div>
                                </div>
                                <div class="row g-2">
                                    <div class="col-12"><label class="form-label small fw-bold" for="pmBbLabel">Etiqueta</label>
                                        <input type="text" class="form-control form-control-sm" id="pmBbLabel" name="pm[bre_b][label]" maxlength="80" value="<?= e($bb['label'] ?? 'Transferencia vía Bre-B') ?>">
                                    </div>
                                    <div class="col-12"><label class="form-label small fw-bold" for="pmBbType">Tipo de llave</label>
                                        <input type="text" class="form-control form-control-sm" id="pmBbType" name="pm[bre_b][key_type]" maxlength="50" placeholder="Ej. Celular, Correo, Llave alfanumérica" value="<?= e($bb['key_type'] ?? '') ?>">
                                    </div>
                                    <div class="col-12"><label class="form-label small fw-bold" for="pmBbVal">Llave / dato Bre-B</label>
                                        <input type="text" class="form-control form-control-sm font-monospace" id="pmBbVal" name="pm[bre_b][key_value]" maxlength="100" value="<?= e($bb['key_value'] ?? '') ?>">
                                    </div>
                                    <div class="col-12"><label class="form-label small fw-bold" for="pmBbHolder">Titular</label>
                                        <input type="text" class="form-control form-control-sm" id="pmBbHolder" name="pm[bre_b][holder_name]" maxlength="100" value="<?= e($bb['holder_name'] ?? '') ?>">
                                    </div>
                                    <div class="col-12"><label class="form-label small fw-bold" for="pmBbNotes">Notas / instrucciones</label>
                                        <textarea class="form-control form-control-sm" id="pmBbNotes" name="pm[bre_b][notes]" maxlength="300" rows="2"><?= e($bb['notes'] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Código QR -->
                        <div class="col-lg-4">
                            <div class="border rounded p-3 h-100 bg-light">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <h6 class="small fw-bold text-uppercase mb-0"><i class="bi bi-qr-code text-primary me-1"></i>Código QR</h6>
                                    <input type="hidden" name="pm[qr_code][enabled]" value="0">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="pmQrEnabled" name="pm[qr_code][enabled]" value="1" <?= !empty($qr['enabled']) ? ' checked' : '' ?>>
                                        <label class="form-check-label small fw-semibold" for="pmQrEnabled">Activo</label>
                                    </div>
                                </div>
                                <div class="row g-2">
                                    <div class="col-12"><label class="form-label small fw-bold" for="pmQrLabel">Etiqueta</label>
                                        <input type="text" class="form-control form-control-sm" id="pmQrLabel" name="pm[qr_code][label]" maxlength="80" value="<?= e($qr['label'] ?? 'Código QR') ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-bold d-block mb-1" for="qrImageUpload">Imagen del Código QR <span class="fw-normal text-secondary">(JPG, PNG o WEBP · máx. 5 MB)</span></label>
                                        <?php if ($qrImgPath !== null): ?>
                                            <div class="text-center mb-2">
                                                <img src="<?= e($qrImgPath) ?>" alt="Código QR actual" class="rounded border bg-white p-1" style="max-height:130px;width:auto">
                                            </div>
                                        <?php endif; ?>
                                        <input type="file" class="form-control form-control-sm js-file-validate" id="qrImageUpload" name="qr_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-bytes="5242880"
                                            data-allowed-ext="jpg,jpeg,png,webp">
                                        <?php if ($qrImgPath !== null): ?>
                                            <div class="form-check mt-1">
                                                <input class="form-check-input" type="checkbox" id="resetQrImage" name="reset_qr_image" value="1">
                                                <label class="form-check-label small" for="resetQrImage">Quitar imagen QR actual</label>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-12"><label class="form-label small fw-bold" for="pmQrHolder">Titular</label>
                                        <input type="text" class="form-control form-control-sm" id="pmQrHolder" name="pm[qr_code][holder_name]" maxlength="100" value="<?= e($qr['holder_name'] ?? '') ?>">
                                    </div>
                                    <div class="col-12"><label class="form-label small fw-bold" for="pmQrNotes">Notas / instrucciones</label>
                                        <textarea class="form-control form-control-sm" id="pmQrNotes" name="pm[qr_code][notes]" maxlength="300" rows="2"><?= e($qr['notes'] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-4">
                        <span class="small text-secondary">
                            <?php if (!empty($site['updated_at'])): ?>Última modificación: <?= e(format_bogota($site['updated_at'])) ?><?php if (($site['updated_by_email'] ?? '') !== ''): ?> por
                                    <code><?= e($site['updated_by_email']) ?></code><?php endif; ?><?php endif; ?>
                        </span>
                        <button type="submit" class="btn btn-cn-red btn-sm px-4"><i class="bi bi-check2-circle me-1"></i>Guardar Medios de Pago</button>
                    </div>
                </form>
            </details>

            <!-- Sponsors / Aliados -->
            <details class="panel-card mb-4" id="sponsors-admin" <?= $sponsorsOpen ? ' open' : '' ?>>
                <summary class="p-3 fw-bold" style="cursor:pointer">
                    <i class="bi bi-award text-primary me-2"></i>Sponsors / Aliados
                    <span class="fw-normal small text-secondary">• Nombre, logo y enlace de patrocinadores</span>
                </summary>
                <?php $siteSponsors = is_array($site['sponsors'] ?? null) ? $site['sponsors'] : []; ?>
                <div class="p-3 pt-0 border-top">
                    <!-- Agregar nuevo sponsor -->
                    <form method="post" action="<?= e($adminUrl) ?>" enctype="multipart/form-data" class="border rounded p-3 bg-light mt-3 mb-4">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="add_sponsor">
                        <h6 class="small fw-bold text-uppercase mb-2"><i class="bi bi-plus-circle text-primary me-1"></i>Agregar sponsor</h6>
                        <div class="row g-2 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold" for="spNewName">Nombre *</label>
                                <input type="text" class="form-control form-control-sm" id="spNewName" name="sponsor_name" maxlength="80" placeholder="Ej. HK Army" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold" for="spNewUrl">URL (opcional)</label>
                                <input type="url" class="form-control form-control-sm" id="spNewUrl" name="sponsor_url" maxlength="500" placeholder="https://...">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold" for="spNewLogo">Logo <span class="fw-normal text-secondary">(JPG/PNG/WEBP · máx. 5 MB)</span></label>
                                <input type="file" class="form-control form-control-sm js-file-validate" id="spNewLogo" name="sponsor_logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-bytes="5242880"
                                    data-allowed-ext="jpg,jpeg,png,webp">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-cn-blue btn-sm w-100"><i class="bi bi-plus-lg me-1"></i>Agregar</button>
                            </div>
                        </div>
                    </form>

                    <!-- Sponsors actuales -->
                    <?php if ($siteSponsors === []): ?>
                        <div class="border rounded p-3 bg-light small text-secondary">No hay sponsors registrados. La sección se ocultará automáticamente en la landing hasta que agregues al menos uno.</div>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($siteSponsors as $sp):
                                $spId = (string) ($sp['id'] ?? '');
                                $spLogo = (string) ($sp['logo'] ?? '');
                                $hasLogo = $spLogo !== '' && $siteStore && $siteStore->publicFileExists($spLogo);
                                ?>
                                <div class="col-md-6 col-xl-4">
                                    <form method="post" action="<?= e($adminUrl) ?>" enctype="multipart/form-data" class="border rounded p-3 h-100 bg-white d-flex flex-column">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="action" value="update_sponsor">
                                        <input type="hidden" name="sponsor_id" value="<?= e($spId) ?>">

                                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom">
                                            <div class="d-flex align-items-center gap-2 overflow-hidden">
                                                <?php if ($hasLogo): ?>
                                                    <img src="<?= e($spLogo) ?>" alt="<?= e($sp['name']) ?>" class="rounded border bg-light p-1" style="height:40px;width:64px;object-fit:contain">
                                                <?php else: ?>
                                                    <span class="badge text-bg-light border text-secondary">Sin logo</span>
                                                <?php endif; ?>
                                                <strong class="small text-truncate"><?= e($sp['name']) ?></strong>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" title="Eliminar sponsor" data-delete-sponsor="<?= e($spId) ?>" data-sponsor-name="<?= e($sp['name']) ?>">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </div>

                                        <div class="mb-2">
                                            <label class="form-label small fw-bold mb-1">Nombre *</label>
                                            <input type="text" class="form-control form-control-sm" name="sponsor_name" maxlength="80" required value="<?= e($sp['name']) ?>">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold mb-1">URL</label>
                                            <input type="url" class="form-control form-control-sm" name="sponsor_url" maxlength="500" placeholder="https://..." value="<?= e($sp['url'] ?? '') ?>">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold mb-1">Reemplazar logo <span class="fw-normal text-secondary">(máx. 5 MB)</span></label>
                                            <input type="file" class="form-control form-control-sm js-file-validate" name="sponsor_logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-bytes="5242880" data-allowed-ext="jpg,jpeg,png,webp">
                                            <?php if ($hasLogo): ?>
                                                <div class="form-check mt-1">
                                                    <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="rmLogo_<?= e($spId) ?>">
                                                    <label class="form-check-label small" for="rmLogo_<?= e($spId) ?>">Quitar logo (mostrar solo nombre)</label>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="mt-auto pt-2">
                                            <button type="submit" class="btn btn-cn-red btn-sm w-100"><i class="bi bi-check2 me-1"></i>Guardar cambios</button>
                                        </div>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </details>

            <form method="post" action="<?= e($adminUrl) ?>" id="deleteSponsorForm" class="d-none">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="delete_sponsor">
                <input type="hidden" name="sponsor_id" id="deleteSponsorId" value="">
            </form>

            <form method="post" action="<?= e($adminUrl) ?>" id="deleteRulesPdfForm" class="d-none">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="delete_rules_pdf">
            </form>
            <form method="post" action="<?= e($adminUrl) ?>" id="deleteLayoutImageForm" class="d-none">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="delete_layout_image">
                <input type="hidden" name="image_path" id="deleteLayoutImagePath" value="">
            </form>

            <script>
                if (location.hash === '#personalizar') document.getElementById('personalizar').open = true;
                if (location.hash === '#info-evento') document.getElementById('info-evento').open = true;
                if (location.hash === '#reglas-layout') document.getElementById('reglas-layout').open = true;
                if (location.hash === '#medios-pago') document.getElementById('medios-pago').open = true;
                if (location.hash === '#sponsors-admin') document.getElementById('sponsors-admin').open = true;

                document.querySelectorAll('[data-delete-sponsor]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var id = btn.getAttribute('data-delete-sponsor') || '';
                        var nm = btn.getAttribute('data-sponsor-name') || 'este sponsor';
                        if (!id || !confirm('¿Eliminar a «' + nm + '» de la lista de sponsors?')) return;
                        document.getElementById('deleteSponsorId').value = id;
                        document.getElementById('deleteSponsorForm').submit();
                    });
                });

                (function () {
                    var wrap = document.getElementById('eiHighlightsWrap');
                    var add = document.getElementById('eiAddHighlight');
                    if (!wrap || !add) return;
                    add.addEventListener('click', function () {
                        if (wrap.querySelectorAll('.js-hl-row').length >= 12) return;
                        var div = document.createElement('div');
                        div.className = 'input-group input-group-sm js-hl-row';
                        div.innerHTML = '<input type="text" class="form-control" name="ei_hl_label[]" placeholder="Etiqueta (ej. Categoría)" maxlength="60" style="max-width:42%">' +
                            '<input type="text" class="form-control" name="ei_hl_value[]" placeholder="Detalle" maxlength="180">' +
                            '<button type="button" class="btn btn-outline-danger js-hl-del" title="Quitar">&times;</button>';
                        wrap.appendChild(div);
                    });
                    wrap.addEventListener('click', function (e) {
                        var btn = e.target.closest('.js-hl-del');
                        if (btn) btn.closest('.js-hl-row').remove();
                    });
                })();

                document.querySelectorAll('[data-delete-hero-image]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var path = btn.getAttribute('data-delete-hero-image') || '';
                        if (!path || !confirm('¿Eliminar permanentemente esta imagen del hero?')) return;
                        document.getElementById('deleteHeroImagePath').value = path;
                        document.getElementById('deleteHeroImageForm').submit();
                    });
                });

                var delRulesBtn = document.getElementById('deleteRulesPdfBtn');
                if (delRulesBtn) {
                    delRulesBtn.addEventListener('click', function () {
                        if (!confirm('¿Eliminar el archivo PDF del reglamento oficial?')) return;
                        document.getElementById('deleteRulesPdfForm').submit();
                    });
                }

                document.querySelectorAll('[data-delete-layout-image]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var path = btn.getAttribute('data-delete-layout-image') || '';
                        if (!path || !confirm('¿Eliminar permanentemente esta imagen del layout?')) return;
                        document.getElementById('deleteLayoutImagePath').value = path;
                        document.getElementById('deleteLayoutImageForm').submit();
                    });
                });

                (function () {
                    var checks = Array.from(document.querySelectorAll('.js-layout-check'));
                    var badge = document.getElementById('layoutCountBadge');
                    var warn = document.getElementById('layoutLimitAlert');
                    function updateCount(e) {
                        var selected = checks.filter(function (c) { return c.checked; });
                        if (selected.length > 4) {
                            if (e && e.target) e.target.checked = false;
                            if (warn) warn.classList.remove('d-none');
                            selected = checks.filter(function (c) { return c.checked; });
                        } else if (warn) {
                            warn.classList.add('d-none');
                        }
                        if (badge) badge.textContent = 'Seleccionadas: ' + selected.length + ' / 4';
                    }
                    checks.forEach(function (c) { c.addEventListener('change', updateCount); });
                })();

                (function () {
                    document.querySelectorAll('.js-file-validate').forEach(function (input) {
                        var msgEl = document.createElement('div');
                        msgEl.className = 'text-danger small mt-1 d-none';
                        input.insertAdjacentElement('afterend', msgEl);

                        input.addEventListener('change', function () {
                            msgEl.classList.add('d-none');
                            msgEl.textContent = '';
                            var files = Array.from(input.files || []);
                            if (!files.length) return;

                            var maxBytes = parseInt(input.getAttribute('data-max-bytes') || '0', 10);
                            var maxMb = Math.round(maxBytes / (1024 * 1024));
                            var allowed = (input.getAttribute('data-allowed-ext') || '').split(',').filter(Boolean);
                            var layoutMax = parseInt(input.getAttribute('data-layout-max') || '0', 10);

                            for (var i = 0; i < files.length; i++) {
                                var f = files[i];
                                var ext = (f.name.split('.').pop() || '').toLowerCase();
                                if (allowed.length && allowed.indexOf(ext) === -1) {
                                    msgEl.textContent = '«' + f.name + '» tiene un formato no permitido. Usa: ' + allowed.join(', ').toUpperCase() + '.';
                                    msgEl.classList.remove('d-none');
                                    input.value = '';
                                    return;
                                }
                                if (maxBytes > 0 && f.size > maxBytes) {
                                    msgEl.textContent = '«' + f.name + '» supera el tamaño máximo permitido (' + maxMb + ' MB).';
                                    msgEl.classList.remove('d-none');
                                    input.value = '';
                                    return;
                                }
                            }

                            if (layoutMax > 0) {
                                var selectedCount = document.querySelectorAll('.js-layout-check:checked').length;
                                if (selectedCount + files.length > layoutMax) {
                                    msgEl.textContent = 'El layout admite máximo ' + layoutMax + ' imágenes en total (tienes ' + selectedCount + ' marcadas y elegiste ' + files.length + ' nuevas). Desmarca alguna antes de subir.';
                                    msgEl.classList.remove('d-none');
                                    input.value = '';
                                }
                            }
                        });
                    });
                })();

                (function () {
                    document.querySelectorAll('.js-theme-color').forEach(function (picker) {
                        var hexInput = picker.parentElement && picker.parentElement.querySelector('.js-theme-hex');
                        if (!hexInput) return;
                        picker.addEventListener('input', function () { hexInput.value = picker.value.toLowerCase(); });
                        hexInput.addEventListener('input', function () {
                            var v = hexInput.value.trim().toLowerCase();
                            if (/^#[0-9a-f]{6}$/.test(v)) picker.value = v;
                        });
                    });
                    var resetBtn = document.getElementById('resetThemeColors');
                    if (resetBtn) {
                        resetBtn.addEventListener('click', function () {
                            document.querySelectorAll('.js-theme-color').forEach(function (picker) {
                                var def = picker.getAttribute('data-default') || '#cf2a30';
                                picker.value = def;
                                var hexInput = picker.parentElement && picker.parentElement.querySelector('.js-theme-hex');
                                if (hexInput) hexInput.value = def;
                            });
                        });
                    }
                })();
            </script>

            <!-- Tarjetas resumen -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-4 col-xl">
                    <div class="stat-card">
                        <div class="stat-label">Total Equipos</div>
                        <div class="stat-val tnum"><span id="mTotal"><?= (int) $metrics['total'] ?></span> <small class="fs-6 text-secondary fw-normal">/ <?= (int) $metrics['max'] ?></small></div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-xl">
                    <div class="stat-card accent-green">
                        <div class="stat-label">Confirmados</div>
                        <div class="stat-val tnum text-success" id="mConfirmed"><?= (int) $metrics['confirmado'] ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-xl">
                    <div class="stat-card accent-amber">
                        <div class="stat-label">Confirmando</div>
                        <div class="stat-val tnum text-warning-emphasis" id="mConfirming"><?= (int) $metrics['confirmando'] ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-6 col-xl">
                    <div class="stat-card accent-red">
                        <div class="stat-label">Pendientes de Pago</div>
                        <div class="stat-val tnum text-danger" id="mPending"><?= (int) $metrics['pendiente'] ?></div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl">
                    <div class="stat-card accent-green">
                        <div class="stat-label">Recaudo Confirmado</div>
                        <div class="stat-val tnum" id="mRevenue"><?= e($metrics['revenue_fmt']) ?></div>
                        <div class="small text-secondary tnum"><?= e(money($metrics['fee'])) ?> COP por confirmado</div>
                    </div>
                </div>
            </div>

            <!-- Filtros + Buscador -->
            <div class="panel-card p-3 mb-3">
                <div class="row g-3 align-items-center">
                    <div class="col-lg-7">
                        <div class="btn-group flex-wrap" role="group" aria-label="Filtrar por estado" id="statusFilters">
                            <button type="button" class="btn btn-sm btn-dark active" data-filter="all">Todos</button>
                            <button type="button" class="btn btn-sm btn-outline-success" data-filter="confirmado">Confirmado</button>
                            <button type="button" class="btn btn-sm btn-outline-warning" data-filter="confirmando">Confirmando</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-filter="pendiente">Pendiente</button>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white"><i class="bi bi-search text-secondary"></i></span>
                            <input type="search" class="form-control" id="adminSearch" placeholder="Buscar por equipo, capitán, correo o COPA-NAV-...">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabla de equipos -->
            <div class="panel-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 admin-table">
                        <thead>
                            <tr>
                                <th># / Ref</th>
                                <th>Equipo</th>
                                <th>Capitán y Contacto</th>
                                <th>Jugadores</th>
                                <th>Estado</th>
                                <th>Auditoría</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="adminTableBody"></tbody>
                    </table>
                </div>
            </div>
        </main>

        <!-- Modal Ver / Editar Equipo y Roster -->
        <div class="modal fade" id="adminEditModal" tabindex="-1" aria-labelledby="adminEditTitle" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <form class="modal-content" id="adminEditForm" novalidate>
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title font-display mb-0" id="adminEditTitle">Editar Equipo</h5>
                            <small class="text-secondary tnum" id="aeRef"></small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert d-none" id="aeAlert" role="alert"></div>
                        <input type="hidden" id="aeId">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label small fw-bold" for="aeName">Nombre del equipo *</label>
                                <input type="text" class="form-control form-control-sm" id="aeName" maxlength="50" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold" for="aeStatus">Estado *</label>
                                <select class="form-select form-select-sm" id="aeStatus">
                                    <option value="pendiente">Pendiente de Pago</option>
                                    <option value="confirmando">Confirmando</option>
                                    <option value="confirmado">Confirmado</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold" for="aeCaptain">Capitán *</label>
                                <input type="text" class="form-control form-control-sm" id="aeCaptain" maxlength="60" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold" for="aeEmail">Correo *</label>
                                <input type="email" class="form-control form-control-sm" id="aeEmail" maxlength="120" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold" for="aePhone">Teléfono *</label>
                                <input type="tel" class="form-control form-control-sm" id="aePhone" maxlength="20" required>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between mt-4 mb-2">
                            <h6 class="small fw-bold text-uppercase mb-0"><i class="bi bi-people-fill text-primary me-1"></i> Jugadores <span class="text-secondary fw-normal text-lowercase">(mínimo 3, máximo 5)</span></h6>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="aeAddPlayer">+ Agregar jugador</button>
                        </div>
                        <div id="aePlayersWrap"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-cn-red btn-sm px-3" id="aeSubmit">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Ver Comprobante y Confirmar Pago -->
        <div class="modal fade" id="adminPaymentModal" tabindex="-1" aria-labelledby="apModalTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title font-display" id="apModalTitle"><i class="bi bi-receipt text-primary me-2"></i>Comprobante de pago</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body bg-white">
                        <div class="alert d-none py-2 small" id="apAlert" role="alert"></div>
                        <div class="border rounded p-3 bg-light mb-3">
                            <div class="row g-2 small">
                                <div class="col-sm-6">
                                    <span class="text-secondary d-block">Equipo</span>
                                    <strong id="apTeamName">—</strong> <code class="ms-1" id="apTeamRef"></code>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-secondary d-block">Estado actual</span>
                                    <span id="apStatusBadge" class="status-pill">—</span>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-secondary d-block">Capitán</span>
                                    <span id="apCaptain">—</span>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-secondary d-block">Valor inscripción</span>
                                    <strong class="tnum"><?= e(money($metrics['fee'])) ?> COP</strong>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-secondary d-block">Medio de pago reportado</span>
                                    <strong id="apMethod">—</strong>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-secondary d-block">Fecha del reporte</span>
                                    <span class="tnum" id="apReportedAt">—</span>
                                </div>
                                <div class="col-12 d-none" id="apRefWrap">
                                    <span class="text-secondary d-block">Referencia</span>
                                    <code id="apReference"></code>
                                </div>
                            </div>
                        </div>

                        <div id="apReceiptWrap" class="text-center border rounded p-3 bg-light">
                            <img src="" alt="Comprobante de pago" id="apReceiptImg" class="img-fluid rounded border bg-white" style="max-height:60vh;object-fit:contain">
                            <div class="mt-2">
                                <a href="#" target="_blank" rel="noopener" id="apReceiptLink" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-box-arrow-up-right me-1"></i>Abrir imagen original
                                </a>
                            </div>
                        </div>
                        <div id="apNoReceipt" class="alert alert-secondary small mb-0 d-none">
                            Este reporte no incluye imagen de comprobante.
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between flex-wrap gap-2">
                        <button type="button" class="btn btn-outline-danger btn-sm d-none" id="apMarkPendingBtn">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Devolver a pendiente
                        </button>
                        <div class="d-flex gap-2 ms-auto">
                            <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
                            <button type="button" class="btn btn-success btn-sm px-3 d-none" id="apConfirmBtn">
                                <i class="bi bi-check-circle me-1"></i>Confirmar pago
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            window.ADMIN_TEAMS = <?= json_encode(array_map(static fn(array $t): array => $t + [
                'created_fmt' => format_bogota($t['created_at'] ?? null),
                'updated_fmt' => format_bogota($t['updated_at'] ?? null),
                'reported_fmt' => format_bogota($t['payment_report']['reported_at'] ?? null),
            ], $teams), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        </script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        <script src="assets/js/admin.js?v=<?= (int) @filemtime(__DIR__ . '/assets/js/admin.js') ?>"></script>
    <?php endif; ?>
</body>

</html>