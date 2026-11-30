<?php
declare(strict_types=1);

require_once __DIR__ . '/JsonStorage.php';
require_once __DIR__ . '/SiteConfigStorage.php';
require_once __DIR__ . '/TeamService.php';

date_default_timezone_set('America/Bogota');

/** Servicio de equipos (registro/edición) sobre el almacenamiento JSON. */
function team_service(): TeamService
{
    static $svc = null;
    return $svc ??= new TeamService(storage(), (int) (config('event')['max_teams'] ?? 16), site_config_storage());
}

/** Inicia la sesión (solo para el token CSRF) con cookie endurecida. */
function app_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('copa_nav');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/** Token CSRF de la sesión actual. */
function csrf_token(): string
{
    app_session();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

/** Valida el token CSRF recibido (cabecera X-CSRF-Token o campo csrf_token). */
function csrf_verify(?string $token): bool
{
    app_session();
    $known = (string) ($_SESSION['csrf'] ?? '');
    return $known !== '' && is_string($token) && hash_equals($known, $token);
}

/** HTML de la lista de equipos + resumen de cupos (usado por la página y la API). */
function render_teams_list(): string
{
    $ev        = config('event');
    $teams     = storage()->all();
    $catGroups = categories_for_teams_list($teams);
    $sum       = team_summary($teams);
    $free      = max(0, $sum['max'] - $sum['total']);
    $fee       = money($ev['fee']);
    ob_start();
    include dirname(__DIR__) . '/partials/teams_list.php';
    return (string) ob_get_clean();
}

/** Carga (una sola vez) la configuración. */
function config(?string $key = null): mixed
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/config.php'; // valores base (también usados como defaults del JSON)
        try {
            // Los datos del evento guardados en site_config.json prevalecen sobre config.php.
            $e = site_config()['event'];
            $raw = $cfg['event'];
            if (!empty($e['title_short'])) {
                $cfg['event']['title_short'] = $e['title_short'];
                $cfg['event']['name']        = $e['title_short'];
            }
            if (!empty($e['logo_path']) && site_config_storage()->publicFileExists($e['logo_path'])) {
                $cfg['event']['logo'] = $e['logo_path'];
            }
            $defaultFav = (string) ($raw['favicon'] ?? $cfg['event']['logo']);
            $cfg['event']['favicon'] = (!empty($e['favicon_path']) && site_config_storage()->publicFileExists($e['favicon_path']))
                ? $e['favicon_path']
                : ($defaultFav !== '' && site_config_storage()->publicFileExists($defaultFav) ? $defaultFav : $cfg['event']['logo']);
            $cfg['event']['date_short'] = $e['date_label'] === $raw['date_label'] ? $raw['date_short'] : $e['date_label'];
            $cfg['event']['date_label'] = $e['date_label'];
            $cfg['event']['kickoff']    = $e['time_label'];
            $cfg['event']['venue']      = $e['venue_name'];
            $cfg['event']['maps_url']   = $e['venue_url'];
            $cfg['event']['start_iso']  = $e['countdown_target'];
            $ei = site_config()['event_info'] ?? [];
            if (!empty($ei['congresillo'])) {
                $cfg['event']['congresillo'] = $ei['congresillo'];
            }
            if (!empty($ei['city'])) {
                $cfg['event']['city'] = $ei['city'];
            }
            $fee = max(1000, (int) $e['fee_cop']);
            $cfg['event']['fee']              = $fee;
            $cfg['wompi']['amount_in_cents']  = $fee * 100; // el cobro siempre usa la tarifa vigente
            if (is_array(site_config()['sponsors'] ?? null)) {
                $cfg['sponsors'] = site_config()['sponsors'];
            }
        } catch (Throwable $ex) {
            error_log('[copa-navidad] site_config no disponible: ' . $ex->getMessage());
        }
    }
    return $key === null ? $cfg : ($cfg[$key] ?? null);
}

/** Escapa HTML. */
function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Formatea pesos colombianos: $320.000 */
function money(int|float $n): string
{
    return '$' . number_format($n, 0, ',', '.');
}

function storage(): JsonStorage
{
    static $s = null;
    return $s ??= new JsonStorage(config('storage_path'));
}

/** Almacenamiento de la configuración dinámica del sitio (storage/site_config.json). */
function site_config_storage(): SiteConfigStorage
{
    static $s = null;
    return $s ??= new SiteConfigStorage(
        config('site_config_path'),
        dirname(config('site_config_path')) . '/backups',
        dirname(__DIR__) . '/public',
        config('event')
    );
}

/**
 * Configuración del sitio normalizada. Si el JSON falla, cae a los valores por defecto seguros
 * para que la landing nunca se rompa.
 */
function site_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        try {
            $cfg = site_config_storage()->read();
        } catch (Throwable) {
            $cfg = (new SiteConfigStorage(sys_get_temp_dir() . '/site_config_fallback.json', null, dirname(__DIR__) . '/public', config('event')))->read();
        }
    }
    return $cfg;
}

/**
 * Valida y guarda hero + evento + visibilidad (+ subida opcional de imagen) en site_config.json.
 * Devuelve el mensaje de éxito; lanza InvalidArgumentException con mensajes para el usuario.
 */
function admin_save_site_config(array $post, array $files): string
{
    $text = static function (mixed $v, string $label, int $max, bool $required = false): string {
        $v = is_string($v) ? trim(preg_replace('/\s+/u', ' ', $v) ?? '') : '';
        if ($required && $v === '') {
            throw new InvalidArgumentException("El campo «{$label}» es obligatorio.");
        }
        if (mb_strlen($v, 'UTF-8') > $max) {
            throw new InvalidArgumentException("El campo «{$label}» no puede superar $max caracteres.");
        }
        return $v;
    };

    $h = is_array($post['hero'] ?? null) ? $post['hero'] : [];
    $e = is_array($post['event'] ?? null) ? $post['event'] : [];
    $v = is_array($post['vis'] ?? null) ? $post['vis'] : [];

    $hero = [
        'badge'              => $text($h['badge'] ?? '', 'Subtítulo superior', 120),
        'title'              => $text($h['title'] ?? '', 'Título (línea 1)', 80, true),
        'subtitle'           => $text($h['subtitle'] ?? '', 'Título destacado (línea 2)', 80),
        'cta_primary_text'   => 'Inscríbete',
        'cta_secondary_text' => '',
    ];

    $fee = $e['fee_cop'] ?? '';
    $fee = is_string($fee) ? preg_replace('/[.\s,$]/', '', $fee) : '';
    if ($fee === '' || !ctype_digit($fee) || (int) $fee < 1000 || (int) $fee > 10000000) {
        throw new InvalidArgumentException('La inscripción debe ser un valor entero entre $1.000 y $10.000.000 COP.');
    }
    $url = $text($e['venue_url'] ?? '', 'Enlace del lugar', 500, true);
    if (!preg_match('#^https?://\S+$#i', $url)) {
        throw new InvalidArgumentException('El enlace del lugar debe comenzar con http:// o https://.');
    }
    $tz = new DateTimeZone(SiteConfigStorage::TZ);
    $cd = is_string($e['countdown_target'] ?? null) ? trim($e['countdown_target']) : '';
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $cd, $tz) ?: DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s', $cd, $tz);
    if (!$dt) {
        throw new InvalidArgumentException('La fecha y hora de la cuenta regresiva no es válida.');
    }
    $event = [
        'title_short'      => $text($e['title_short'] ?? '', 'Nombre del torneo', 100, true),
        'date_label'       => $text($e['date_label'] ?? '', 'Fecha (texto)', 80, true),
        'time_label'       => $text($e['time_label'] ?? '', 'Hora (texto)', 40, true),
        'venue_name'       => $text($e['venue_name'] ?? '', 'Lugar', 120, true),
        'venue_url'        => $url,
        'fee_cop'          => (int) $fee,
        'countdown_target' => $dt->format('c'),
    ];

    $vis = [];
    foreach (['hero', 'event_info', 'countdown', 'teams_list', 'prizes', 'sponsors', 'rules_nav', 'layout_nav'] as $k) {
        $vis[$k] = ($v[$k] ?? '0') === '1';
    }

    $t = is_array($post['theme'] ?? null) ? $post['theme'] : [];
    $theme = [];
    foreach ([
        'primary'        => 'Color primario',
        'primary_dark'   => 'Color primario oscuro',
        'secondary'      => 'Color secundario',
        'secondary_dark' => 'Color secundario oscuro',
    ] as $k => $label) {
        $hex = is_string($t[$k] ?? null) ? strtolower(trim($t[$k])) : '';
        if (!preg_match('/^#[0-9a-f]{6}$/', $hex)) {
            throw new InvalidArgumentException("El campo «{$label}» debe ser un color hexadecimal válido (#RRGGBB).");
        }
        $theme[$k] = $hex;
    }

    $store  = site_config_storage();
    $active = is_string($post['active_image'] ?? null) ? trim($post['active_image']) : '';
    $selected = [];
    foreach (is_array($post['hero_images'] ?? null) ? $post['hero_images'] : [] as $imgPath) {
        if (is_string($imgPath)) {
            $imgPath = trim($imgPath);
            if ($store->isHeroImage($imgPath) && !in_array($imgPath, $selected, true)) {
                $selected[] = $imgPath;
            }
        }
    }

    $uploaded = false;
    $file = $files['hero_upload'] ?? null;
    if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $active = $store->storeHeroImage($file); // valida extensión, tamaño y contenido
        $selected = array_values(array_unique(array_merge([$active], $selected)));
        $uploaded = true;
    } else {
        if ($selected === []) {
            if ($store->isHeroImage($active)) {
                $selected = [$active];
            } else {
                throw new InvalidArgumentException('Selecciona al menos una imagen para el hero.');
            }
        }
        if ($active === '' || !in_array($active, $selected, true)) {
            $active = $selected[0];
        }
    }

    // 1 imagen = hero fijo; 2 o más = slideshow automático (active_image inicia primero).
    $hero['images']       = $selected;
    $hero['active_image'] = $active;

    $curEv   = $store->read()['event'];
    $oldLogo = $curEv['logo_path'] ?? null;
    $oldFav  = $curEv['favicon_path'] ?? null;
    $defaultLogo = (string) ((require __DIR__ . '/config.php')['event']['logo'] ?? 'assets/img/pit-logo.png');
    $logoFile = $files['site_logo'] ?? null;
    if (is_array($logoFile) && (int) ($logoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $event['logo_path'] = $store->storeBrandLogo($logoFile);
    } elseif (($post['reset_site_logo'] ?? '0') === '1') {
        $event['logo_path'] = $defaultLogo;
    }
    $favFile = $files['site_favicon'] ?? null;
    if (is_array($favFile) && (int) ($favFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $event['favicon_path'] = $store->storeFavicon($favFile);
    } elseif (($post['reset_site_favicon'] ?? '0') === '1') {
        $event['favicon_path'] = null;
    }

    $store->update([
        'hero'                => $hero,
        'event'               => $event,
        'sections_visibility' => $vis,
        'theme'               => $theme,
    ], admin_actor());

    if (isset($event['logo_path']) && is_string($oldLogo) && $oldLogo !== '' && $oldLogo !== $event['logo_path']) {
        $store->removeBrandLogoFile($oldLogo);
    }
    if (array_key_exists('favicon_path', $event) && is_string($oldFav) && $oldFav !== '' && $oldFav !== $event['favicon_path']) {
        $store->removeBrandLogoFile($oldFav);
    }

    return $uploaded ? 'Configuración guardada y nueva imagen del hero activada.' : 'Configuración del sitio guardada.';
}

/** Genera la etiqueta <style> con las variables CSS de la paleta configurada en site_config.json. */
function theme_css_vars(array $site): string
{
    $t = is_array($site['theme'] ?? null) ? $site['theme'] : [];
    $hex = static fn(string $k, string $def): string =>
        is_string($t[$k] ?? null) && preg_match('/^#[0-9a-f]{6}$/i', $t[$k]) ? strtolower($t[$k]) : $def;
    return sprintf(
        '<style>:root{--cn-red:%s;--cn-red-dark:%s;--cn-blue:%s;--cn-blue-dark:%s;}</style>',
        $hex('primary', '#cf2a30'),
        $hex('primary_dark', '#a81f24'),
        $hex('secondary', '#236ea4'),
        $hex('secondary_dark', '#19527c')
    );
}

/**
 * Valida y guarda el título y/o archivo PDF del reglamento oficial en site_config.json.
 */
function admin_save_rules(array $post, array $files): string
{
    $title = is_string($post['rules_title'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $post['rules_title']) ?? '') : '';
    if ($title === '') {
        throw new InvalidArgumentException('El título del reglamento es obligatorio.');
    }
    if (mb_strlen($title, 'UTF-8') > 120) {
        throw new InvalidArgumentException('El título del reglamento no puede superar 120 caracteres.');
    }

    $store = site_config_storage();
    $patch = ['rules' => ['title' => $title]];
    $uploaded = false;
    $file = $files['rules_pdf'] ?? null;

    if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $oldPdf = $store->read()['rules']['pdf_path'] ?? null;
        $newPdf = $store->storeRulesPdf($file);
        $patch['rules']['pdf_path'] = $newPdf;
        $uploaded = true;
        $store->update($patch, admin_actor());
        if (is_string($oldPdf) && $oldPdf !== '' && $oldPdf !== $newPdf) {
            $store->removeRulesPdfFile($oldPdf);
        }
        return 'Reglamento PDF subido y guardado correctamente.';
    }

    $store->update($patch, admin_actor());
    return 'Título del reglamento guardado correctamente.';
}

/**
 * Valida y guarda el título y entre 1 y 4 imágenes (con orden) del Layout de Cancha.
 */
function admin_save_layout(array $post, array $files): string
{
    $title = is_string($post['layout_title'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $post['layout_title']) ?? '') : '';
    if ($title === '') {
        throw new InvalidArgumentException('El título del layout es obligatorio.');
    }
    if (mb_strlen($title, 'UTF-8') > 120) {
        throw new InvalidArgumentException('El título del layout no puede superar 120 caracteres.');
    }

    $store = site_config_storage();

    // 1. Recoger imágenes existentes seleccionadas y ordenarlas según layout_order[].
    $orderMap = is_array($post['layout_order'] ?? null) ? $post['layout_order'] : [];
    $selected = [];
    $pos = 0;
    foreach (is_array($post['layout_images'] ?? null) ? $post['layout_images'] : [] as $p) {
        if (!is_string($p)) {
            continue;
        }
        $p = trim($p);
        if ($store->isLayoutImage($p) && !isset($selected[$p])) {
            $ord = isset($orderMap[$p]) && is_numeric($orderMap[$p]) ? (int) $orderMap[$p] : (100 + $pos);
            $selected[$p] = ['path' => $p, 'order' => $ord, 'pos' => $pos++];
        }
    }
    usort($selected, static fn(array $a, array $b): int => ($a['order'] <=> $b['order']) ?: ($a['pos'] <=> $b['pos']));
    $finalImages = array_column($selected, 'path');

    // 2. Recoger archivos subidos (layout_uploads[]) y validar el límite máximo de 4 ANTES de guardar.
    $uploadEntries = [];
    $rawUploads = $files['layout_uploads'] ?? null;
    if (is_array($rawUploads) && isset($rawUploads['error'])) {
        $entries = [];
        if (is_array($rawUploads['error'])) {
            foreach (array_keys($rawUploads['error']) as $i) {
                $entries[] = [
                    'name'     => $rawUploads['name'][$i] ?? '',
                    'tmp_name' => $rawUploads['tmp_name'][$i] ?? '',
                    'error'    => $rawUploads['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size'     => $rawUploads['size'][$i] ?? 0,
                ];
            }
        } else {
            $entries[] = $rawUploads;
        }
        foreach ($entries as $entry) {
            if ((int) ($entry['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $uploadEntries[] = $entry;
            }
        }
    }

    $totalCount = count($finalImages) + count($uploadEntries);
    if ($totalCount > SiteConfigStorage::LAYOUT_MAX_IMAGES) {
        throw new InvalidArgumentException(
            'El Layout de Cancha admite como máximo ' . SiteConfigStorage::LAYOUT_MAX_IMAGES . ' imágenes en total (intentaste asignar ' . $totalCount . '). Desmarca alguna antes de subir o guardar.'
        );
    }
    if ($totalCount === 0) {
        throw new InvalidArgumentException('Selecciona o sube al menos 1 imagen (máximo 4) para el Layout de Cancha.');
    }

    // 3. Validar y mover cada archivo; si uno falla, se revierten los movidos en este envío.
    $uploadedPaths = [];
    try {
        foreach ($uploadEntries as $entry) {
            $uploadedPaths[] = $store->storeLayoutImage($entry);
        }
    } catch (Throwable $ex) {
        foreach ($uploadedPaths as $partial) {
            $full = dirname(__DIR__) . '/public/' . $partial;
            if (is_file($full)) {
                @unlink($full);
            }
        }
        throw $ex;
    }

    foreach ($uploadedPaths as $up) {
        if (!in_array($up, $finalImages, true)) {
            $finalImages[] = $up;
        }
    }

    $store->update([
        'layout' => [
            'title'  => $title,
            'images' => $finalImages,
        ],
    ], admin_actor());

    return $uploadedPaths !== []
        ? 'Layout actualizado y ' . count($uploadedPaths) . (count($uploadedPaths) === 1 ? ' imagen nueva agregada.' : ' imágenes nuevas agregadas.')
        : 'Layout de cancha guardado correctamente.';
}

/**
 * Valida y guarda los textos, lista de características, imagen y tarjetas de la sección Información del Evento.
 */
function admin_save_event_info(array $post, array $files): string
{
    $clean = static function (mixed $v, string $label, int $max, bool $required = false, bool $keepNewlines = false): string {
        if (!is_string($v)) {
            $v = '';
        }
        $v = $keepNewlines
            ? trim(str_replace(["\r\n", "\r"], "\n", $v))
            : trim(preg_replace('/\s+/u', ' ', $v) ?? '');
        if ($required && $v === '') {
            throw new InvalidArgumentException("El campo «{$label}» es obligatorio.");
        }
        if (mb_strlen($v, 'UTF-8') > $max) {
            throw new InvalidArgumentException("El campo «{$label}» no puede superar $max caracteres.");
        }
        return $v;
    };

    $ei = is_array($post['ei'] ?? null) ? $post['ei'] : [];
    $labels = is_array($post['ei_hl_label'] ?? null) ? $post['ei_hl_label'] : [];
    $values = is_array($post['ei_hl_value'] ?? null) ? $post['ei_hl_value'] : [];
    $highlights = [];
    $count = min(12, max(count($labels), count($values)));
    for ($i = 0; $i < $count; $i++) {
        $lbl = $clean($labels[$i] ?? '', 'Etiqueta de característica', 60);
        $val = $clean($values[$i] ?? '', 'Detalle de característica', 180);
        if ($lbl !== '' || $val !== '') {
            $highlights[] = ['label' => $lbl, 'value' => $val];
        }
    }

    $patch = [
        'subtitle'        => $clean($ei['subtitle'] ?? '', 'Subtítulo', 80, true),
        'title'           => $clean($ei['title'] ?? '', 'Título (línea 1)', 80, true),
        'title_highlight' => $clean($ei['title_highlight'] ?? '', 'Título destacado (línea 2)', 80),
        'description'     => $clean($ei['description'] ?? '', 'Descripción', 600, false, true),
        'highlights'      => $highlights,
        'congresillo'     => $clean($ei['congresillo'] ?? '', 'Hora de congresillo', 40, true),
        'city'            => $clean($ei['city'] ?? '', 'Ciudad', 80, true),
        'card_date_note'  => $clean($ei['card_date_note'] ?? '', 'Texto tarjeta de fecha', 160, false, true),
    ];

    $store = site_config_storage();
    $oldImg = $store->read()['event_info']['image'] ?? null;
    $uploaded = false;
    $file = $files['event_image'] ?? null;
    if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $newImg = $store->storeEventImage($file);
        $patch['image'] = $newImg;
        $uploaded = true;
    } elseif (($post['reset_event_image'] ?? '0') === '1') {
        $patch['image'] = 'assets/img/img-players.png';
    }

    $store->update(['event_info' => $patch], admin_actor());

    if (isset($patch['image']) && is_string($oldImg) && $oldImg !== '' && $oldImg !== $patch['image']) {
        $store->removeEventImageFile($oldImg);
    }

    return $uploaded ? 'Información del evento guardada y nueva imagen activada.' : 'Información del evento guardada correctamente.';
}

/** Etiqueta legible de un método de pago manual. */
function payment_method_label(string $method): string
{
    return match ($method) {
        'savings_account' => 'Cuenta de ahorros',
        'bre_b'           => 'Bre-B',
        'qr_code'         => 'Código QR',
        default           => $method,
    };
}

/**
 * Valida y guarda los 3 medios de pago manuales (cuenta de ahorros, Bre-B y código QR) en site_config.json.
 */
function admin_save_payment_methods(array $post, array $files): string
{
    $clean = static function (mixed $v, string $label, int $max, bool $keepNewlines = false): string {
        if (!is_string($v)) {
            $v = '';
        }
        $v = $keepNewlines
            ? trim(str_replace(["\r\n", "\r"], "\n", $v))
            : trim(preg_replace('/\s+/u', ' ', $v) ?? '');
        if (mb_strlen($v, 'UTF-8') > $max) {
            throw new InvalidArgumentException("El campo «{$label}» no puede superar $max caracteres.");
        }
        return $v;
    };

    $pm = is_array($post['pm'] ?? null) ? $post['pm'] : [];
    $sa = is_array($pm['savings_account'] ?? null) ? $pm['savings_account'] : [];
    $bb = is_array($pm['bre_b'] ?? null) ? $pm['bre_b'] : [];
    $qr = is_array($pm['qr_code'] ?? null) ? $pm['qr_code'] : [];

    $store  = site_config_storage();
    $curQr  = $store->read()['payment_methods']['qr_code']['image_path'] ?? null;
    $qrImg  = is_string($curQr) && $curQr !== '' ? $curQr : null;
    $uploadedQr = false;

    $file = $files['qr_image'] ?? null;
    if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $qrImg = $store->storeQrImage($file);
        $uploadedQr = true;
    } elseif (($post['reset_qr_image'] ?? '0') === '1') {
        $qrImg = null;
    }

    $patch = [
        'savings_account' => [
            'enabled'        => ($sa['enabled'] ?? '0') === '1',
            'label'          => $clean($sa['label'] ?? '', 'Nombre cuenta de ahorros', 80) ?: 'Depósito en cuenta de ahorros',
            'bank'           => $clean($sa['bank'] ?? '', 'Banco', 80),
            'account_type'   => $clean($sa['account_type'] ?? '', 'Tipo de cuenta', 40) ?: 'Ahorros',
            'account_number' => $clean($sa['account_number'] ?? '', 'Número de cuenta', 60),
            'holder_name'    => $clean($sa['holder_name'] ?? '', 'Titular cuenta', 100),
            'holder_id'      => $clean($sa['holder_id'] ?? '', 'Documento / NIT', 40),
            'notes'          => $clean($sa['notes'] ?? '', 'Notas cuenta de ahorros', 300, true),
        ],
        'bre_b' => [
            'enabled'     => ($bb['enabled'] ?? '0') === '1',
            'label'       => $clean($bb['label'] ?? '', 'Nombre Bre-B', 80) ?: 'Transferencia vía Bre-B',
            'key_type'    => $clean($bb['key_type'] ?? '', 'Tipo de llave Bre-B', 50),
            'key_value'   => $clean($bb['key_value'] ?? '', 'Llave Bre-B', 100),
            'holder_name' => $clean($bb['holder_name'] ?? '', 'Titular Bre-B', 100),
            'notes'       => $clean($bb['notes'] ?? '', 'Notas Bre-B', 300, true),
        ],
        'qr_code' => [
            'enabled'     => ($qr['enabled'] ?? '0') === '1',
            'label'       => $clean($qr['label'] ?? '', 'Nombre Código QR', 80) ?: 'Código QR',
            'image_path'  => $qrImg,
            'holder_name' => $clean($qr['holder_name'] ?? '', 'Titular QR', 100),
            'notes'       => $clean($qr['notes'] ?? '', 'Notas QR', 300, true),
        ],
    ];

    $store->update(['payment_methods' => $patch], admin_actor());

    if (is_string($curQr) && $curQr !== '' && $curQr !== $qrImg) {
        $store->removeQrImageFile($curQr);
    }

    return $uploadedQr ? 'Medios de pago guardados y nuevo código QR activado.' : 'Medios de pago guardados correctamente.';
}

/** Agrega un nuevo sponsor (nombre, URL opcional y logo opcional en public/uploads/sponsors/). */
function admin_add_sponsor(array $post, array $files): string
{
    $name = is_string($post['sponsor_name'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $post['sponsor_name']) ?? '') : '';
    if ($name === '') {
        throw new InvalidArgumentException('El nombre del sponsor es obligatorio.');
    }
    if (mb_strlen($name, 'UTF-8') > 80) {
        throw new InvalidArgumentException('El nombre del sponsor no puede superar 80 caracteres.');
    }
    $url = is_string($post['sponsor_url'] ?? null) ? trim($post['sponsor_url']) : '';
    if ($url !== '' && !preg_match('#^https?://\S+$#i', $url)) {
        throw new InvalidArgumentException('La URL del sponsor debe comenzar con http:// o https://.');
    }
    if (mb_strlen($url, 'UTF-8') > 500) {
        throw new InvalidArgumentException('La URL del sponsor no puede superar 500 caracteres.');
    }

    $store = site_config_storage();
    $logo  = '';
    $file  = $files['sponsor_logo'] ?? null;
    if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $logo = $store->storeSponsorLogo($file);
    }

    try {
        $store->mutate(static function (array $cfg) use ($name, $url, $logo): array {
            $list = is_array($cfg['sponsors'] ?? null) ? $cfg['sponsors'] : [];
            if (count($list) >= 24) {
                throw new InvalidArgumentException('Has alcanzado el máximo de 24 sponsors.');
            }
            $list[] = [
                'id'   => 'sp_' . bin2hex(random_bytes(5)),
                'name' => $name,
                'logo' => $logo,
                'url'  => $url,
            ];
            $cfg['sponsors'] = $list;
            return $cfg;
        }, admin_actor());
    } catch (Throwable $ex) {
        if ($logo !== '') {
            $store->removeSponsorLogoFile($logo);
        }
        throw $ex;
    }

    return "Sponsor «{$name}» agregado correctamente.";
}

/** Edita un sponsor existente (nombre, URL y reemplazo/eliminación opcional de logo). */
function admin_update_sponsor(array $post, array $files): string
{
    $id   = is_string($post['sponsor_id'] ?? null) ? trim($post['sponsor_id']) : '';
    $name = is_string($post['sponsor_name'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $post['sponsor_name']) ?? '') : '';
    if ($id === '') {
        throw new InvalidArgumentException('Sponsor no válido.');
    }
    if ($name === '') {
        throw new InvalidArgumentException('El nombre del sponsor es obligatorio.');
    }
    if (mb_strlen($name, 'UTF-8') > 80) {
        throw new InvalidArgumentException('El nombre del sponsor no puede superar 80 caracteres.');
    }
    $url = is_string($post['sponsor_url'] ?? null) ? trim($post['sponsor_url']) : '';
    if ($url !== '' && !preg_match('#^https?://\S+$#i', $url)) {
        throw new InvalidArgumentException('La URL del sponsor debe comenzar con http:// o https://.');
    }
    if (mb_strlen($url, 'UTF-8') > 500) {
        throw new InvalidArgumentException('La URL del sponsor no puede superar 500 caracteres.');
    }

    $store   = site_config_storage();
    $newLogo = null;
    $file    = $files['sponsor_logo'] ?? null;
    if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $newLogo = $store->storeSponsorLogo($file);
    }
    $removeLogo = ($post['remove_logo'] ?? '0') === '1';
    $oldLogo    = null;

    try {
        $store->mutate(static function (array $cfg) use ($id, $name, $url, $newLogo, $removeLogo, &$oldLogo): array {
            $list  = is_array($cfg['sponsors'] ?? null) ? $cfg['sponsors'] : [];
            $found = false;
            foreach ($list as $i => $sp) {
                if (($sp['id'] ?? '') === $id) {
                    $oldLogo = (string) ($sp['logo'] ?? '');
                    $list[$i]['name'] = $name;
                    $list[$i]['url']  = $url;
                    if ($newLogo !== null) {
                        $list[$i]['logo'] = $newLogo;
                    } elseif ($removeLogo) {
                        $list[$i]['logo'] = '';
                    }
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                throw new InvalidArgumentException('No se encontró el sponsor seleccionado.');
            }
            $cfg['sponsors'] = $list;
            return $cfg;
        }, admin_actor());
    } catch (Throwable $ex) {
        if ($newLogo !== null) {
            $store->removeSponsorLogoFile($newLogo);
        }
        throw $ex;
    }

    if ($oldLogo !== null && $oldLogo !== '' && ($newLogo !== null || $removeLogo) && $oldLogo !== $newLogo) {
        $store->removeSponsorLogoFile($oldLogo);
    }

    return "Sponsor «{$name}» actualizado correctamente.";
}

/** Elimina un sponsor y borra su logo si fue subido a public/uploads/sponsors/. */
function admin_delete_sponsor(string $id): string
{
    $id = trim($id);
    if ($id === '') {
        throw new InvalidArgumentException('Sponsor no válido.');
    }
    $store   = site_config_storage();
    $oldLogo = null;
    $oldName = '';

    $store->mutate(static function (array $cfg) use ($id, &$oldLogo, &$oldName): array {
        $list = is_array($cfg['sponsors'] ?? null) ? $cfg['sponsors'] : [];
        $next = [];
        foreach ($list as $sp) {
            if (($sp['id'] ?? '') === $id) {
                $oldLogo = (string) ($sp['logo'] ?? '');
                $oldName = (string) ($sp['name'] ?? '');
                continue;
            }
            $next[] = $sp;
        }
        if ($oldLogo === null) {
            throw new InvalidArgumentException('No se encontró el sponsor seleccionado.');
        }
        $cfg['sponsors'] = $next;
        return $cfg;
    }, admin_actor());

    if ($oldLogo !== '') {
        $store->removeSponsorLogoFile($oldLogo);
    }

    return $oldName !== '' ? "Sponsor «{$oldName}» eliminado." : 'Sponsor eliminado.';
}

/** Etiqueta legible de la modalidad de cobro de una categoría. */
function pricing_mode_label(string $mode): string
{
    return $mode === 'per_player' ? 'Por jugador' : 'Por equipo';
}

/** Valida los campos de una categoría del torneo y devuelve el array normalizado. */
function validate_category_input(array $post): array
{
    $name = is_string($post['cat_name'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $post['cat_name']) ?? '') : '';
    if ($name === '') {
        throw new InvalidArgumentException('El nombre de la categoría es obligatorio.');
    }
    if (mb_strlen($name, 'UTF-8') > 60) {
        throw new InvalidArgumentException('El nombre de la categoría no puede superar 60 caracteres.');
    }
    $mode = ($post['cat_pricing_mode'] ?? '') === 'per_player' ? 'per_player' : 'per_team';

    $feeRaw = is_string($post['cat_fee_cop'] ?? null) ? preg_replace('/[.\s,$]/', '', $post['cat_fee_cop']) : '';
    if ($feeRaw === '' || !ctype_digit($feeRaw) || (int) $feeRaw < 1000 || (int) $feeRaw > 10000000) {
        throw new InvalidArgumentException('El costo de inscripción debe ser un valor entero entre $1.000 y $10.000.000 COP.');
    }
    $maxTeams = filter_var($post['cat_max_teams'] ?? null, FILTER_VALIDATE_INT);
    if ($maxTeams === false || $maxTeams < 1 || $maxTeams > 500) {
        throw new InvalidArgumentException('La capacidad máxima de equipos debe estar entre 1 y 500.');
    }
    $minPlayers = filter_var($post['cat_min_players'] ?? null, FILTER_VALIDATE_INT);
    $maxPlayers = filter_var($post['cat_max_players'] ?? null, FILTER_VALIDATE_INT);
    if ($minPlayers === false || $minPlayers < 1 || $minPlayers > 30) {
        throw new InvalidArgumentException('El mínimo de jugadores por roster debe estar entre 1 y 30.');
    }
    if ($maxPlayers === false || $maxPlayers < $minPlayers || $maxPlayers > 30) {
        throw new InvalidArgumentException('El máximo de jugadores debe ser igual o mayor al mínimo (hasta 30).');
    }

    return [
        'name'         => $name,
        'pricing_mode' => $mode,
        'fee_cop'      => (int) $feeRaw,
        'max_teams'    => (int) $maxTeams,
        'min_players'  => (int) $minPlayers,
        'max_players'  => (int) $maxPlayers,
        'enabled'      => ($post['cat_enabled'] ?? '0') === '1',
        'show_spots'   => ($post['cat_show_spots'] ?? '1') === '1',
    ];
}

/** Agrega una nueva categoría al torneo en storage/site_config.json. */
function admin_add_category(array $post): string
{
    $data  = validate_category_input($post);
    $store = site_config_storage();

    $store->mutate(static function (array $cfg) use ($data): array {
        $list = is_array($cfg['categories'] ?? null) ? $cfg['categories'] : [];
        if (count($list) >= 20) {
            throw new InvalidArgumentException('Has alcanzado el máximo de 20 categorías.');
        }
        foreach ($list as $c) {
            if (mb_strtolower((string) ($c['name'] ?? ''), 'UTF-8') === mb_strtolower($data['name'], 'UTF-8')) {
                throw new InvalidArgumentException("Ya existe una categoría llamada «{$data['name']}».");
            }
        }
        $list[] = ['id' => 'cat_' . bin2hex(random_bytes(5))] + $data;
        $cfg['categories'] = $list;
        return $cfg;
    }, admin_actor());

    return "Categoría «{$data['name']}» creada correctamente.";
}

/** Edita una categoría existente en storage/site_config.json. */
function admin_update_category(array $post): string
{
    $id = is_string($post['cat_id'] ?? null) ? trim($post['cat_id']) : '';
    if ($id === '') {
        throw new InvalidArgumentException('Categoría no válida.');
    }
    $data  = validate_category_input($post);
    $store = site_config_storage();

    $store->mutate(static function (array $cfg) use ($id, $data): array {
        $list = is_array($cfg['categories'] ?? null) ? $cfg['categories'] : [];
        $idx  = null;
        foreach ($list as $i => $c) {
            if (($c['id'] ?? '') === $id) {
                $idx = $i;
            } elseif (mb_strtolower((string) ($c['name'] ?? ''), 'UTF-8') === mb_strtolower($data['name'], 'UTF-8')) {
                throw new InvalidArgumentException("Ya existe otra categoría llamada «{$data['name']}».");
            }
        }
        if ($idx === null) {
            throw new InvalidArgumentException('No se encontró la categoría seleccionada.');
        }
        $list[$idx] = ['id' => $id] + $data;
        $cfg['categories'] = $list;
        return $cfg;
    }, admin_actor());

    return "Categoría «{$data['name']}» actualizada correctamente.";
}

/** Elimina una categoría si no es la última y no tiene equipos inscritos. */
function admin_delete_category(string $id): string
{
    $id = trim($id);
    if ($id === '') {
        throw new InvalidArgumentException('Categoría no válida.');
    }
    foreach (storage()->all() as $t) {
        if (($t['category_id'] ?? '') === $id) {
            throw new InvalidArgumentException('No se puede eliminar esta categoría porque ya tiene equipos inscritos. Puedes desactivarla en su lugar.');
        }
    }

    $store   = site_config_storage();
    $oldName = '';
    $store->mutate(static function (array $cfg) use ($id, &$oldName): array {
        $list = is_array($cfg['categories'] ?? null) ? $cfg['categories'] : [];
        if (count($list) <= 1) {
            throw new InvalidArgumentException('Debe existir al menos una categoría activa en el torneo.');
        }
        $next  = [];
        $found = false;
        foreach ($list as $c) {
            if (($c['id'] ?? '') === $id) {
                $oldName = (string) ($c['name'] ?? '');
                $found   = true;
                continue;
            }
            $next[] = $c;
        }
        if (!$found) {
            throw new InvalidArgumentException('No se encontró la categoría seleccionada.');
        }
        $cfg['categories'] = $next;
        return $cfg;
    }, admin_actor());

    return $oldName !== '' ? "Categoría «{$oldName}» eliminada." : 'Categoría eliminada.';
}

/** Metadatos de visualización por estado. */
function status_meta(string $status): array
{
    return match ($status) {
        'confirmado'  => ['label' => 'Confirmado',        'class' => 'bg-success'],
        'confirmando' => ['label' => 'Confirmando',       'class' => 'bg-warning text-dark'],
        default       => ['label' => 'Pendiente de Pago', 'class' => 'bg-danger'],
    };
}

/** Agrupa los equipos por categoría (activas o con equipos inscritos) para la landing. */
function categories_for_teams_list(array $teams): array
{
    $all = site_config_storage()->categories();
    if ($all === []) {
        return [];
    }
    $validIds = array_column($all, 'id');
    $defaultId = $all[0]['id'];
    $byCat = [];
    foreach ($teams as $t) {
        $cid = (string) ($t['category_id'] ?? '');
        if (!in_array($cid, $validIds, true)) {
            $cid = $defaultId;
        }
        $byCat[$cid][] = $t;
    }

    $groups = [];
    foreach ($all as $cat) {
        $cid = $cat['id'];
        $catTeams = $byCat[$cid] ?? [];
        if (empty($cat['enabled']) && $catTeams === []) {
            continue;
        }
        $total     = count($catTeams);
        $confirmed = count(array_filter($catTeams, static fn(array $t): bool => ($t['status'] ?? '') === 'confirmado'));
        $groups[]  = $cat + [
            'teams'      => $catTeams,
            'total'      => $total,
            'confirmed'  => $confirmed,
            'free'       => max(0, (int) $cat['max_teams'] - $total),
            'fee_fmt'    => money((int) $cat['fee_cop']),
            'mode_label' => pricing_mode_label((string) $cat['pricing_mode']),
        ];
    }
    return $groups;
}

/** Resumen de cupos para la cabecera de la sección. */
function team_summary(array $teams): array
{
    $confirmed = count(array_filter($teams, fn($t) => ($t['status'] ?? '') === 'confirmado'));
    $enabled   = site_config_storage()->categories(null, true);
    $max       = $enabled !== []
        ? array_sum(array_map(static fn(array $c): int => (int) ($c['max_teams'] ?? 0), $enabled))
        : (int) config('event')['max_teams'];
    return ['total' => count($teams), 'confirmed' => $confirmed, 'max' => $max];
}

/** Muestra la galería N días después de la fecha del evento (zona horaria Bogotá). */
function is_gallery_visible(?DateTimeImmutable $now = null): bool
{
    $tz       = new DateTimeZone('America/Bogota');
    $startIso = (string) (config('event')['start_iso'] ?? '2026-12-13T08:00:00-05:00');
    $days     = (int) (config('gallery_delay_days') ?? 3);

    $eventDay = (new DateTimeImmutable($startIso))->setTimezone($tz)->setTime(0, 0);
    $unlockAt = $eventDay->modify("+{$days} days");

    return ($now ?? new DateTimeImmutable('now', $tz)) >= $unlockAt;
}

/** Lee variables del archivo .env en la raíz del proyecto. */
function env(string $key, ?string $default = null): ?string
{
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        $file = dirname(__DIR__) . '/.env';
        if (is_file($file)) {
            $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                    continue;
                }
                [$k, $v] = explode('=', $line, 2);
                $k = trim($k);
                $v = trim($v);
                if (strlen($v) >= 2 && (($v[0] === '"' && $v[-1] === '"') || ($v[0] === "'" && $v[-1] === "'"))) {
                    $v = substr($v, 1, -1);
                }
                $vars[$k] = $v;
            }
        }
    }
    return array_key_exists($key, $vars) && $vars[$key] !== '' ? $vars[$key] : $default;
}

/** Identificador/correo normalizado usado para auditar cambios desde el admin. */
function admin_actor(): string
{
    return TeamService::normalizeEmail(env('ADMIN_EMAIL', 'admin') ?: 'admin');
}

/** Ruta del archivo local donde se guarda el hash actualizado de la contraseña del admin. */
function admin_auth_file(): string
{
    return dirname(__DIR__) . '/storage/admin_auth.json';
}

/** Devuelve el hash guardado en storage/admin_auth.json si existe y es válido. */
function admin_stored_password_hash(): ?string
{
    $path = admin_auth_file();
    if (!is_file($path)) {
        return null;
    }
    $raw = @file_get_contents($path);
    if (!is_string($raw) || $raw === '') {
        return null;
    }
    $data = json_decode($raw, true);
    $hash = is_array($data) && is_string($data['password_hash'] ?? null) ? trim($data['password_hash']) : '';
    return $hash !== '' ? $hash : null;
}

/** Verifica la contraseña del developer (solo desde .env, inmutable desde el sistema). */
function admin_verify_dev_password(string $password): bool
{
    if ($password === '') {
        return false;
    }
    $devHash = env('DEV_PASSWORD_HASH');
    if ($devHash !== null && $devHash !== '') {
        return password_verify($password, $devHash);
    }
    $devPlain = env('DEV_PASSWORD');
    if ($devPlain !== null && $devPlain !== '') {
        return hash_equals($devPlain, $password);
    }
    return false;
}

/** Verifica la contraseña principal del administrador (storage/admin_auth.json o .env). */
function admin_verify_main_password(string $password): bool
{
    if ($password === '') {
        return false;
    }
    $storedHash = admin_stored_password_hash();
    if ($storedHash !== null) {
        return password_verify($password, $storedHash);
    }
    $hash = env('ADMIN_PASSWORD_HASH');
    if ($hash !== null && $hash !== '') {
        return password_verify($password, $hash);
    }
    $plain = env('ADMIN_PASSWORD');
    if ($plain !== null && $plain !== '') {
        return hash_equals($plain, $password);
    }
    return false;
}

/** Verifica acceso al panel (contraseña principal del administrador o contraseña del developer). */
function admin_verify_password(string $password): bool
{
    return admin_verify_main_password($password) || admin_verify_dev_password($password);
}

/** Actualiza únicamente la contraseña principal del administrador en storage/admin_auth.json. */
function admin_change_password(array $post): string
{
    $current = is_string($post['current_password'] ?? null) ? $post['current_password'] : '';
    $new     = is_string($post['new_password'] ?? null) ? $post['new_password'] : '';
    $confirm = is_string($post['confirm_password'] ?? null) ? $post['confirm_password'] : '';

    if ($current === '' || !admin_verify_password($current)) {
        throw new InvalidArgumentException('La contraseña actual no es correcta.');
    }
    if (mb_strlen($new, 'UTF-8') < 8 || mb_strlen($new, 'UTF-8') > 128) {
        throw new InvalidArgumentException('La nueva contraseña debe tener entre 8 y 128 caracteres.');
    }
    if (!hash_equals($new, $confirm)) {
        throw new InvalidArgumentException('La confirmación no coincide con la nueva contraseña.');
    }

    $hash = password_hash($new, PASSWORD_DEFAULT);
    $payload = json_encode([
        'password_hash' => $hash,
        'updated_at'    => (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format(DateTimeInterface::ATOM),
        'updated_by'    => admin_actor(),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $path = admin_auth_file();
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    if ($payload === false || @file_put_contents($path, $payload . "\n", LOCK_EX) === false) {
        throw new RuntimeException('No se pudo guardar la nueva contraseña en el servidor.');
    }
    @chmod($path, 0600);

    return 'Contraseña del administrador actualizada correctamente.';
}

function admin_is_logged_in(): bool
{
    app_session();
    return !empty($_SESSION['admin_auth']) && $_SESSION['admin_auth'] === true;
}

function admin_login(): void
{
    app_session();
    session_regenerate_id(true);
    $_SESSION['admin_auth'] = true;
    $_SESSION['admin_at'] = time();
}

function admin_logout(): void
{
    app_session();
    unset($_SESSION['admin_auth'], $_SESSION['admin_at']);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    session_regenerate_id(true);
}

/** Métricas del dashboard administrativo (por equipo y por jugador según categoría). */
function admin_metrics(array $teams): array
{
    $counts = ['confirmado' => 0, 'confirmando' => 0, 'pendiente' => 0];
    $evCfg = config('event');
    $cats = site_config_storage()->categories(site_config());
    $catsById = [];
    foreach ($cats as $c) {
        $catsById[(string) $c['id']] = $c;
    }
    $fallbackCat = $cats[0] ?? [
        'id'           => 'cat_default',
        'name'         => 'General',
        'pricing_mode' => 'per_team',
        'fee_cop'      => (int) ($evCfg['fee'] ?? 360000),
        'max_teams'    => (int) ($evCfg['max_teams'] ?? 16),
        'enabled'      => true,
    ];

    $enabledMax = 0;
    $allMax = 0;
    foreach ($cats as $c) {
        $cMax = (int) ($c['max_teams'] ?? 0);
        $allMax += $cMax;
        if (!empty($c['enabled'])) {
            $enabledMax += $cMax;
        }
    }
    $max = $enabledMax > 0 ? $enabledMax : ($allMax > 0 ? $allMax : (int) ($evCfg['max_teams'] ?? 16));

    $revenue = 0;
    $confirmedTeamsPaid = 0;
    $confirmedPlayersPaid = 0;

    foreach ($teams as $t) {
        $st = (string) ($t['status'] ?? 'pendiente');
        if (isset($counts[$st])) {
            $counts[$st]++;
        }

        $cat = $catsById[(string) ($t['category_id'] ?? '')] ?? $fallbackCat;
        $mode = (string) ($cat['pricing_mode'] ?? 'per_team');
        $catFee = (int) ($cat['fee_cop'] ?? 0);

        if ($mode === 'per_player') {
            $paidPlayers = 0;
            foreach ((array) ($t['roster'] ?? []) as $p) {
                if ((string) ($p['payment_status'] ?? 'pendiente') === 'confirmado') {
                    $paidPlayers++;
                }
            }
            $confirmedPlayersPaid += $paidPlayers;
            $revenue += $paidPlayers * $catFee;
        } elseif ($st === 'confirmado') {
            $confirmedTeamsPaid++;
            $revenue += $catFee;
        }
    }

    if ($confirmedTeamsPaid > 0 && $confirmedPlayersPaid > 0) {
        $revenueSubtitle = "{$confirmedTeamsPaid} eq. + {$confirmedPlayersPaid} jug. confirmados";
    } elseif ($confirmedPlayersPaid > 0) {
        $revenueSubtitle = $confirmedPlayersPaid === 1
            ? '1 jugador confirmado'
            : "{$confirmedPlayersPaid} jugadores confirmados";
    } elseif ($confirmedTeamsPaid > 0) {
        $revenueSubtitle = $confirmedTeamsPaid === 1
            ? '1 equipo confirmado'
            : "{$confirmedTeamsPaid} equipos confirmados";
    } else {
        $revenueSubtitle = 'Sin pagos confirmados';
    }

    $fee = (int) ($fallbackCat['fee_cop'] ?? ($evCfg['fee'] ?? 360000));

    return [
        'total'                  => count($teams),
        'max'                    => $max,
        'confirmado'             => $counts['confirmado'],
        'confirmando'            => $counts['confirmando'],
        'pendiente'              => $counts['pendiente'],
        'fee'                    => $fee,
        'revenue'                => $revenue,
        'revenue_fmt'            => money($revenue),
        'confirmed_teams_paid'   => $confirmedTeamsPaid,
        'confirmed_players_paid' => $confirmedPlayersPaid,
        'revenue_subtitle'       => $revenueSubtitle,
    ];
}

/** Formatea una fecha ISO 8601 a d/m/Y H:i en zona horaria de Bogotá. */
function format_bogota(?string $iso): string
{
    if ($iso === null || trim($iso) === '') {
        return '—';
    }
    try {
        return (new DateTimeImmutable($iso))->setTimezone(new DateTimeZone('America/Bogota'))->format('d/m/Y H:i');
    } catch (Throwable) {
        return $iso;
    }
}
