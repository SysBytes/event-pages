<?php
declare(strict_types=1);

/** POST /api/team-update.php — actualiza nombre, teléfono y roster del equipo del capitán (por correo). */
require_once dirname(__DIR__, 2) . '/src/api.php';

api_run('POST', function (array $in): array {
    $email = TeamService::normalizeEmail($in['captain_email'] ?? '');
    $res   = team_service()->update($email, $in, $email); // updated_by_email = correo en minúsculas
    return [
        'message' => $res['changed'] ? 'Equipo actualizado correctamente.' : 'No hubo cambios que guardar.',
        'data'    => [
            'changed' => $res['changed'],
            'team'    => TeamService::forEditing($res['team']),
            'html'    => render_teams_list(),
        ],
    ];
});
