<?php
declare(strict_types=1);

/**
 * POST /api/payments/wompi-signature.php
 * Genera referencia única y firma de integridad SHA256 para abrir el Widget de Wompi.
 */
require_once dirname(__DIR__, 3) . '/src/api.php';

api_run('POST', function (array $in): array {
    $teamId = trim((string) ($in['team_id'] ?? $in['reference_code'] ?? ''));
    $wompi  = config('wompi');
    $data   = team_service()->prepareWompiCheckout($teamId, $wompi);

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = preg_replace('/[^a-zA-Z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
    $base   = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? ''), 3)), '/');
    $data['redirect_url'] = $scheme . '://' . $host . $base . '/';

    return [
        'message' => 'Firma de pago generada.',
        'data'    => $data,
    ];
});
