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
$date  = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="copa-navidad-equipos-' . $date . '.csv"');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'wb');
fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 para Excel

fputcsv($out, [
    '#',
    'Referencia',
    'Equipo',
    'Estado',
    'Capitán',
    'Correo',
    'Teléfono',
    'Jugador 1 (Capitán)',
    'Jugador 2',
    'Jugador 3',
    'Jugador 4',
    'Jugador 5',
    'Creado',
    'Última Actualización',
    'Actualizado Por',
], ',', '"', '');

foreach ($teams as $i => $t) {
    $players = array_values(array_column($t['roster'] ?? [], 'name'));
    $m = status_meta((string) ($t['status'] ?? 'pendiente'));
    fputcsv($out, [
        $i + 1,
        $csvSafe($t['reference_code'] ?? ''),
        $csvSafe($t['name'] ?? ''),
        $csvSafe($m['label']),
        $csvSafe($t['captain_name'] ?? ''),
        $csvSafe($t['captain_email'] ?? ''),
        $csvSafe($t['captain_phone'] ?? ''),
        $csvSafe($players[0] ?? ''),
        $csvSafe($players[1] ?? ''),
        $csvSafe($players[2] ?? ''),
        $csvSafe($players[3] ?? ''),
        $csvSafe($players[4] ?? ''),
        $csvSafe(format_bogota($t['created_at'] ?? null)),
        $csvSafe(format_bogota($t['updated_at'] ?? null)),
        $csvSafe($t['updated_by_email'] ?? ''),
    ], ',', '"', '');
}

fclose($out);
exit;
