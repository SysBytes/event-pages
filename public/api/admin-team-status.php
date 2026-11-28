<?php
declare(strict_types=1);

/** POST /api/admin-team-status.php — cambia el estado de un equipo desde el admin. */
require_once dirname(__DIR__, 2) . '/src/api.php';

api_require_admin();

api_run('POST', function (array $in): array {
    $id     = trim((string) ($in['id'] ?? ''));
    $status = trim((string) ($in['status'] ?? ''));
    $team   = team_service()->adminUpdateStatus($id, $status, admin_actor());
    $teams  = storage()->all();

    return [
        'message' => 'Estado actualizado correctamente.',
        'data'    => [
            'team'        => $team,
            'created_fmt' => format_bogota($team['created_at'] ?? null),
            'updated_fmt' => format_bogota($team['updated_at'] ?? null),
            'metrics'     => admin_metrics($teams),
        ],
    ];
});
