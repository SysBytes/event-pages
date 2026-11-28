<?php
declare(strict_types=1);

/** POST /api/team-register.php — registra un equipo nuevo (estado "pendiente"). */
require_once dirname(__DIR__, 2) . '/src/api.php';

api_run('POST', function (array $in): array {
    $team = team_service()->register($in);
    return [
        'status'  => 201,
        'message' => '¡Equipo registrado! Tu código de referencia es ' . $team['reference_code'] . '. Estado: pendiente de pago.',
        'data'    => [
            'reference_code' => $team['reference_code'],
            'html'           => render_teams_list(),
        ],
    ];
});
