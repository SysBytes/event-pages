<?php
declare(strict_types=1);

/** POST /api/admin-team-delete.php — elimina un equipo desde el admin (con respaldo previo). */
require_once dirname(__DIR__, 2) . '/src/api.php';

api_require_admin();

api_run('POST', function (array $in): array {
    $id      = trim((string) ($in['id'] ?? ''));
    $deleted = team_service()->adminDeleteTeam($id);
    $teams   = storage()->all();

    return [
        'message' => 'Equipo "' . $deleted['name'] . '" eliminado.',
        'data'    => [
            'deleted_id' => $deleted['id'],
            'metrics'    => admin_metrics($teams),
        ],
    ];
});
