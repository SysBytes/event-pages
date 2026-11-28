<?php
declare(strict_types=1);

/** POST /api/admin-player-payment-status.php — confirma o revierte el pago individual de un jugador en categorías per_player. */
require_once dirname(__DIR__, 2) . '/src/api.php';

api_require_admin();

api_run('POST', function (array $in): array {
    $teamId   = trim((string) ($in['team_id'] ?? ''));
    $playerId = trim((string) ($in['player_id'] ?? ''));
    $status   = trim((string) ($in['status'] ?? ''));

    $team  = team_service()->adminUpdatePlayerPaymentStatus($teamId, $playerId, $status, admin_actor());
    $teams = storage()->all();

    return [
        'message' => 'Pago del jugador actualizado correctamente.',
        'data'    => [
            'team'        => $team,
            'created_fmt' => format_bogota($team['created_at'] ?? null),
            'updated_fmt' => format_bogota($team['updated_at'] ?? null),
            'metrics'     => admin_metrics($teams),
        ],
    ];
});
