<?php
declare(strict_types=1);

/**
 * POST /api/team-payment-report.php (multipart/form-data)
 * Permite al capitán reportar un pago manual (cuenta de ahorros, Bre-B o QR)
 * con referencia y/o comprobante opcional, pasando el equipo de `pendiente` a `confirmando`.
 */
require_once dirname(__DIR__, 2) . '/src/api.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    api_respond(false, 'Método no permitido.', [], 405);
}

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && strcasecmp((string) parse_url($origin, PHP_URL_HOST), explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]) !== 0) {
    api_respond(false, 'Origen no permitido.', [], 403);
}

if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    api_respond(false, 'El comprobante supera el tamaño máximo permitido por el servidor. Reduce el peso e inténtalo de nuevo.', [], 413);
}

$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null);
if (!csrf_verify(is_string($token) ? $token : null)) {
    api_respond(false, 'Sesión expirada. Recarga la página e inténtalo de nuevo.', [], 419);
}

$store   = site_config_storage();
$enabled = $store->enabledPaymentMethods();
$method  = is_string($_POST['payment_method'] ?? null) ? trim($_POST['payment_method']) : '';

if ($enabled === []) {
    api_respond(false, 'Los medios de pago aún no están habilitados por la organización.', [], 400);
}
if (!isset($enabled[$method])) {
    api_respond(false, 'El método de pago seleccionado no está disponible.', ['errors' => ['payment_method' => 'Método no habilitado.']], 422);
}

$receiptPath = null;
try {
    $file = $_FILES['receipt'] ?? null;
    if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        api_respond(false, 'Adjunta la imagen del comprobante de pago para continuar.', ['errors' => ['receipt' => 'Debes subir la captura o foto del comprobante.']], 422);
    }
    $receiptPath = $store->storeReceiptImage($file);

    $playerId = is_string($_POST['player_id'] ?? null) ? trim($_POST['player_id']) : '';
    $team = team_service()->reportManualPayment(
        is_string($_POST['team_id'] ?? null) ? $_POST['team_id'] : '',
        $method,
        $receiptPath,
        '',
        $playerId !== '' ? $playerId : null
    );

    api_respond(true, '¡Comprobante enviado! Tu pago quedó en estado «Confirmando» mientras la organización lo valida.', [
        'team' => [
            'id'     => $team['id'],
            'name'   => $team['name'],
            'status' => $team['status'],
        ],
        'html' => render_teams_list(),
    ]);
} catch (TeamValidationException $e) {
    if ($receiptPath !== null) {
        $store->removeReceiptFile($receiptPath);
    }
    api_respond(false, $e->getMessage(), ['errors' => $e->errors()], $e->status());
} catch (InvalidArgumentException $e) {
    if ($receiptPath !== null) {
        $store->removeReceiptFile($receiptPath);
    }
    api_respond(false, $e->getMessage(), ['errors' => ['receipt' => $e->getMessage()]], 422);
} catch (Throwable $e) {
    if ($receiptPath !== null) {
        $store->removeReceiptFile($receiptPath);
    }
    error_log('[copa-navidad] ' . $e::class . ': ' . $e->getMessage());
    api_respond(false, 'No se pudo registrar el reporte de pago. Inténtalo de nuevo.', [], 500);
}
