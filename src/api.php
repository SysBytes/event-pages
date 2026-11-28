<?php
declare(strict_types=1);

/**
 * Utilidades comunes de los endpoints JSON (public/api/*.php).
 * Respuesta uniforme: { "success": bool, "message": string, "data": object }
 */

require_once __DIR__ . '/helpers.php';

/** Envía la respuesta JSON uniforme y termina. */
function api_respond(bool $success, string $message, array $data = [], int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode(
        ['success' => $success, 'message' => $message, 'data' => (object) $data],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

/** Valida método, origen, CSRF y devuelve el cuerpo JSON como array. */
function api_input(string $method = 'POST'): array
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        api_respond(false, 'Método no permitido.', [], 405);
    }

    // Mismo origen (defensa adicional a CSRF).
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && strcasecmp((string) parse_url($origin, PHP_URL_HOST), explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]) !== 0) {
        api_respond(false, 'Origen no permitido.', [], 403);
    }

    $raw = file_get_contents('php://input', false, null, 0, 65537) ?: '';
    if (strlen($raw) > 65536) {
        api_respond(false, 'Solicitud demasiado grande.', [], 413);
    }
    $body = json_decode($raw, true);
    if (!is_array($body)) {
        api_respond(false, 'Solicitud inválida.', [], 400);
    }

    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($body['csrf_token'] ?? null);
    if (!csrf_verify(is_string($token) ? $token : null)) {
        api_respond(false, 'Sesión expirada. Recarga la página e inténtalo de nuevo.', [], 419);
    }
    return $body;
}

/** Exige sesión de administrador activa en endpoints administrativos. */
function api_require_admin(): void
{
    if (!admin_is_logged_in()) {
        api_respond(false, 'Acceso no autorizado. Inicia sesión como administrador.', [], 401);
    }
}

/**
 * Ejecuta un handler que devuelve ['message' => string, 'data' => array, 'status' => int]
 * y traduce excepciones a respuestas JSON uniformes.
 *
 * @param callable(array):array $handler
 */
function api_run(string $method, callable $handler): never
{
    $in = api_input($method);
    try {
        $r = $handler($in);
        api_respond(true, (string) ($r['message'] ?? 'OK'), (array) ($r['data'] ?? []), (int) ($r['status'] ?? 200));
    } catch (TeamValidationException $e) {
        api_respond(false, $e->getMessage(), ['errors' => $e->errors()], $e->status());
    } catch (Throwable $e) {
        error_log('[copa-navidad] ' . $e::class . ': ' . $e->getMessage());
        api_respond(false, 'Ocurrió un error interno. Inténtalo de nuevo en unos minutos.', [], 500);
    }
}
