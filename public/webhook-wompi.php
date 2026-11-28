<?php
declare(strict_types=1);

/**
 * POST /webhook-wompi.php
 * Recibe eventos de Wompi (transaction.updated), verifica su firma SHA256
 * y actualiza storage/teams.json con bloqueo exclusivo flock(LOCK_EX).
 */
require_once dirname(__DIR__) . '/src/api.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    api_respond(false, 'Método no permitido.', [], 405);
}

$raw = file_get_contents('php://input', false, null, 0, 262145) ?: '';
if (strlen($raw) > 262144) {
    api_respond(false, 'Payload demasiado grande.', [], 413);
}

$payload = json_decode($raw, true);
if (!is_array($payload)) {
    api_respond(false, 'JSON inválido.', [], 400);
}

$wompi        = config('wompi');
$eventsSecret = (string) ($wompi['events_secret'] ?? '');
if ($eventsSecret === '') {
    error_log('[wompi-webhook] WOMPI_EVENTS_SECRET no configurado en .env');
    api_respond(false, 'Webhook no configurado.', [], 503);
}

$sig       = is_array($payload['signature'] ?? null) ? $payload['signature'] : [];
$props     = is_array($sig['properties'] ?? null) ? $sig['properties'] : [];
$checksum  = strtolower(trim((string) ($sig['checksum'] ?? ($_SERVER['HTTP_X_EVENT_CHECKSUM'] ?? ''))));
$timestamp = (string) ($payload['timestamp'] ?? '');
$data      = is_array($payload['data'] ?? null) ? $payload['data'] : [];

if ($checksum === '' || $props === [] || $timestamp === '' || $data === []) {
    api_respond(false, 'Firma o estructura del evento incompleta.', [], 400);
}

// Resuelve cada ruta punteada dentro de data (ej. "transaction.id")
$resolvePath = static function (array $root, string $path): ?string {
    $curr = $root;
    foreach (explode('.', $path) as $seg) {
        if (!is_array($curr) || !array_key_exists($seg, $curr)) {
            return null;
        }
        $curr = $curr[$seg];
    }
    if (is_bool($curr)) {
        return $curr ? 'true' : 'false';
    }
    return is_scalar($curr) ? (string) $curr : null;
};

$concat = '';
foreach ($props as $prop) {
    if (!is_string($prop)) {
        api_respond(false, 'Propiedad de firma inválida.', [], 400);
    }
    $val = $resolvePath($data, $prop);
    if ($val === null) {
        api_respond(false, 'No se pudo resolver la propiedad de firma: ' . $prop, [], 400);
    }
    $concat .= $val;
}
$concat .= $timestamp . $eventsSecret;
$expected = hash('sha256', $concat);

if (!hash_equals($expected, $checksum)) {
    api_respond(false, 'Firma de webhook inválida.', [], 401);
}

// Procesamiento del evento
$event = (string) ($payload['event'] ?? '');
if ($event === 'transaction.updated' && is_array($data['transaction'] ?? null)) {
    try {
        team_service()->applyWompiTransaction(
            $data['transaction'],
            (int) ($wompi['amount_in_cents'] ?? 36000000),
            (string) ($wompi['currency'] ?? 'COP')
        );
    } catch (TeamValidationException $e) {
        // Si la referencia no pertenece a un equipo local, respondemos 200 tras validar firma para evitar reintentos infinitos.
        error_log('[wompi-webhook] ' . $e->getMessage());
    }
}

http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['received' => true]);
exit;
