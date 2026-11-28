<?php
declare(strict_types=1);

/**
 * GET /api/payments/wompi-status.php?id=<transaction_id>
 * Consulta el estado real de una transacción en la API de Wompi al regresar del checkout.
 */
require_once dirname(__DIR__, 3) . '/src/api.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    api_respond(false, 'Método no permitido.', [], 405);
}

$txId = trim((string) ($_GET['id'] ?? ''));
if (!preg_match('/^[a-zA-Z0-9\-]{6,80}$/', $txId)) {
    api_respond(false, 'Identificador de transacción no válido.', [], 400);
}

$wompi = config('wompi');
$url   = rtrim((string) $wompi['api_base'], '/') . '/transactions/' . rawurlencode($txId);

$body = false;
$httpCode = 0;
if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    ]);
    $body = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
} else {
    $ctx = stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]);
    $body = @file_get_contents($url, false, $ctx);
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $httpCode = (int) $m[1];
    }
}

if (!is_string($body) || $httpCode < 200 || $httpCode >= 300) {
    api_respond(false, 'No se pudo consultar el estado del pago en Wompi en este momento.', ['status' => 'UNKNOWN'], 502);
}

$decoded = json_decode($body, true);
$tx = is_array($decoded['data'] ?? null) ? $decoded['data'] : null;
if (!$tx) {
    api_respond(false, 'Respuesta inesperada de Wompi.', ['status' => 'UNKNOWN'], 502);
}

$status    = strtoupper((string) ($tx['status'] ?? 'UNKNOWN'));
$reference = (string) ($tx['reference'] ?? '');

// Sincroniza el estado local usando la respuesta verificada directamente en Wompi.
try {
    team_service()->applyWompiTransaction(
        $tx,
        (int) ($wompi['amount_in_cents'] ?? 36000000),
        (string) ($wompi['currency'] ?? 'COP')
    );
} catch (TeamValidationException) {
    // Si la transacción no corresponde a ningún equipo local, igual se informa el estado.
}

$msg = match ($status) {
    'APPROVED' => '¡Pago aprobado! Tu equipo quedó confirmado en el torneo.',
    'PENDING'  => 'Tu pago está en proceso de verificación. El equipo figura como «Confirmando».',
    'DECLINED' => 'El pago fue rechazado. Puedes intentarlo nuevamente desde la lista de equipos.',
    'VOIDED'   => 'La transacción fue anulada. Puedes intentarlo nuevamente.',
    'ERROR'    => 'Ocurrió un error al procesar el pago en Wompi. Inténtalo de nuevo.',
    default    => 'Estado de la transacción: ' . $status,
};

api_respond(true, $msg, [
    'transaction_id' => $txId,
    'status'         => $status,
    'reference'      => $reference,
    'html'           => render_teams_list(),
]);
