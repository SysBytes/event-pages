<?php
declare(strict_types=1);

/** GET /api/admin-export.php — descarga planilla CSV UTF-8 con BOM para el día del torneo. */
require_once dirname(__DIR__, 2) . '/src/api.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    api_respond(false, 'Método no permitido.', [], 405);
}

api_require_admin();

$csvSafe = static function (mixed $v): string {
    $s = (string) $v;
    if ($s !== '' && preg_match('/^[=+\-@\t\r]/', $s)) {
        return "'" . $s; // neutraliza CSV formula injection
    }
    return $s;
};

$teams = storage()->all();
$site  = site_config();
$cats  = site_config_storage()->categories($site);
$catsById = [];
foreach ($cats as $c) {
    $catsById[(string) $c['id']] = $c;
}
$evCfg = config('event');
$fallbackCat = $cats[0] ?? [
    'id'           => 'cat_default',
    'name'         => 'General',
    'pricing_mode' => 'per_team',
    'fee_cop'      => (int) ($evCfg['fee'] ?? 360000),
];

$rawTitle = (string) ($site['event']['title_short'] ?? ($evCfg['title_short'] ?? ''));
$asciiTitle = function_exists('iconv') ? (iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $rawTitle) ?: $rawTitle) : $rawTitle;
$slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $asciiTitle), '-'));
if ($slug === '') {
    $slug = 'torneo';
}
$date = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');

$maxPlayers = 5;
foreach ($teams as $t) {
    $maxPlayers = max($maxPlayers, count((array) ($t['roster'] ?? [])));
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $slug . '-equipos-' . $date . '.csv"');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'wb');
fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 para Excel

$headers = [
    '#',
    'Referencia',
    'Categoría',
    'Modalidad',
    'Tarifa (COP)',
    'Equipo',
    'Estado',
    'Pagos Roster',
    'Recaudo Confirmado (COP)',
    'Capitán',
    'Correo',
    'Teléfono',
    'Jugador 1 (Capitán)',
];
for ($pIdx = 2; $pIdx <= $maxPlayers; $pIdx++) {
    $headers[] = 'Jugador ' . $pIdx;
}
$headers[] = 'Creado';
$headers[] = 'Última Actualización';
$headers[] = 'Actualizado Por';

fputcsv($out, $headers, ',', '"', '');

foreach ($teams as $i => $t) {
    $roster = array_values((array) ($t['roster'] ?? []));
    $st = (string) ($t['status'] ?? 'pendiente');
    $m = status_meta($st);

    $cat = $catsById[(string) ($t['category_id'] ?? '')] ?? $fallbackCat;
    $mode = (string) ($cat['pricing_mode'] ?? 'per_team');
    $catFee = (int) ($cat['fee_cop'] ?? 0);

    if ($mode === 'per_player') {
        $paidCount = 0;
        foreach ($roster as $p) {
            if ((string) ($p['payment_status'] ?? 'pendiente') === 'confirmado') {
                $paidCount++;
            }
        }
        $pagosRoster = $paidCount . '/' . count($roster) . ' confirmados';
        $recaudoCop = $paidCount * $catFee;
    } else {
        $pagosRoster = 'Pago único';
        $recaudoCop = ($st === 'confirmado') ? $catFee : 0;
    }

    $row = [
        $i + 1,
        $csvSafe($t['reference_code'] ?? ''),
        $csvSafe($cat['name'] ?? 'General'),
        $csvSafe(pricing_mode_label($mode)),
        $catFee,
        $csvSafe($t['name'] ?? ''),
        $csvSafe($m['label']),
        $csvSafe($pagosRoster),
        $recaudoCop,
        $csvSafe($t['captain_name'] ?? ''),
        $csvSafe($t['captain_email'] ?? ''),
        $csvSafe($t['captain_phone'] ?? ''),
    ];

    for ($pIdx = 0; $pIdx < $maxPlayers; $pIdx++) {
        if (isset($roster[$pIdx])) {
            $pName = (string) ($roster[$pIdx]['name'] ?? '');
            if ($mode === 'per_player') {
                $pStatus = (string) ($roster[$pIdx]['payment_status'] ?? 'pendiente');
                $row[] = $csvSafe($pName . ' [' . status_meta($pStatus)['label'] . ']');
            } else {
                $row[] = $csvSafe($pName);
            }
        } else {
            $row[] = '';
        }
    }

    $row[] = $csvSafe(format_bogota($t['created_at'] ?? null));
    $row[] = $csvSafe(format_bogota($t['updated_at'] ?? null));
    $row[] = $csvSafe($t['updated_by_email'] ?? '');

    fputcsv($out, $row, ',', '"', '');
}

fclose($out);
exit;
