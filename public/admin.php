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
    } elseif ($action === 'add_category') {
        if (!admin_is_logged_in()) {
            $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Acceso no autorizado.', 'section' => 'categorias-admin'];
        } else {
            try {
                $_SESSION['admin_flash'] = ['type' => 'success', 'text' => admin_add_category($_POST), 'section' => 'categorias-admin'];
            } catch (InvalidArgumentException $ex) {
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => $ex->getMessage(), 'section' => 'categorias-admin'];
            } catch (Throwable $ex) {
                error_log('[copa-navidad] ' . $ex::class . ': ' . $ex->getMessage());
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'No se pudo crear la categoría. Inténtalo de nuevo.', 'section' => 'categorias-admin'];
            }
        }
        header('Location: ' . $adminUrl . '#categorias-admin');
        exit;
    } elseif ($action === 'update_category') {
        if (!admin_is_logged_in()) {
            $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Acceso no autorizado.', 'section' => 'categorias-admin'];
        } else {
            try {
                $_SESSION['admin_flash'] = ['type' => 'success', 'text' => admin_update_category($_POST), 'section' => 'categorias-admin'];
            } catch (InvalidArgumentException $ex) {
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => $ex->getMessage(), 'section' => 'categorias-admin'];
            } catch (Throwable $ex) {
                error_log('[copa-navidad] ' . $ex::class . ': ' . $ex->getMessage());
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'No se pudo actualizar la categoría. Inténtalo de nuevo.', 'section' => 'categorias-admin'];
            }
        }
        header('Location: ' . $adminUrl . '#categorias-admin');
        exit;
    } elseif ($action === 'delete_category') {
        if (!admin_is_logged_in()) {
            $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Acceso no autorizado.', 'section' => 'categorias-admin'];
        } else {
            try {
                $catId = is_string($_POST['cat_id'] ?? null) ? $_POST['cat_id'] : '';
                $_SESSION['admin_flash'] = ['type' => 'success', 'text' => admin_delete_category($catId), 'section' => 'categorias-admin'];
            } catch (InvalidArgumentException $ex) {
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => $ex->getMessage(), 'section' => 'categorias-admin'];
            } catch (Throwable $ex) {
                error_log('[copa-navidad] ' . $ex::class . ': ' . $ex->getMessage());
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'No se pudo eliminar la categoría. Inténtalo de nuevo.', 'section' => 'categorias-admin'];
            }
        }
        header('Location: ' . $adminUrl . '#categorias-admin');
        exit;
    } elseif ($action === 'change_password') {
        if (!admin_is_logged_in()) {
            $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'Acceso no autorizado.'];
        } else {
            try {
                $_SESSION['admin_flash'] = ['type' => 'success', 'text' => admin_change_password($_POST)];
            } catch (InvalidArgumentException $ex) {
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => $ex->getMessage()];
            } catch (Throwable $ex) {
                error_log('[copa-navidad] ' . $ex::class . ': ' . $ex->getMessage());
                $_SESSION['admin_flash'] = ['type' => 'danger', 'text' => 'No se pudo actualizar la contraseña. Inténtalo de nuevo.'];
            }
        }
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
$categoriesOpen = $flash !== null && $loggedIn && $flashSection === 'categorias-admin';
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
$adminPartials = dirname(__DIR__) . '/partials/admin';
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light">
    <?php if ($loggedIn): ?>
        <meta name="csrf-token" content="<?= e($csrf) ?>">
    <?php endif; ?>
    <title>Administración • <?= e($ev['title_short']) ?></title>
    <link rel="icon" type="image/png" href="assets/img/pit-logo.png">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Oswald:wght@600;700&display=swap">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/admin.css?v=<?= (int) @filemtime(__DIR__ . '/assets/css/admin.css') ?>">
    <?= theme_css_vars(site_config()) ?>
</head>

<body>
    <?php if (!$loggedIn): ?>
        <?php include $adminPartials . '/login.php'; ?>
    <?php else: ?>
        <?php include $adminPartials . '/topbar.php'; ?>

        <main class="container-fluid px-lg-4 py-4">
            <div class="alert d-none" id="adminAlert" role="alert"></div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> py-2 small" role="alert"><?= e($flash['text']) ?></div>
            <?php endif; ?>

            <?php include $adminPartials . '/site_settings.php'; ?>
            <?php include $adminPartials . '/categories.php'; ?>
            <?php include $adminPartials . '/event_info.php'; ?>
            <?php include $adminPartials . '/rules_layout.php'; ?>
            <?php include $adminPartials . '/payments.php'; ?>
            <?php include $adminPartials . '/sponsors.php'; ?>
            <?php include $adminPartials . '/hidden_forms.php'; ?>
            <?php include $adminPartials . '/teams_section.php'; ?>
        </main>

        <?php include $adminPartials . '/modals.php'; ?>

        <script id="adminTeamsData" type="application/json"><?= json_encode(array_map(static fn(array $t): array => $t + [
            'created_fmt'  => format_bogota($t['created_at'] ?? null),
            'updated_fmt'  => format_bogota($t['updated_at'] ?? null),
            'reported_fmt' => format_bogota($t['payment_report']['reported_at'] ?? null),
        ], $teams), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
        <script id="adminCategoriesData" type="application/json"><?= json_encode($siteStore->categories($site), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        <script src="assets/js/admin-config.js?v=<?= (int) @filemtime(__DIR__ . '/assets/js/admin-config.js') ?>"></script>
        <script src="assets/js/admin.js?v=<?= (int) @filemtime(__DIR__ . '/assets/js/admin.js') ?>"></script>
    <?php endif; ?>
</body>

</html>
