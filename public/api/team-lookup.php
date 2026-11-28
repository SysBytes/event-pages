<?php
declare(strict_types=1);

/** POST /api/team-lookup.php — busca el equipo por correo del capitán (normalizado en minúsculas). */
require_once dirname(__DIR__, 2) . '/src/api.php';

api_run('POST', function (array $in): array {
    $email = TeamService::normalizeEmail($in['email'] ?? '');
    if ($email === '' || mb_strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new TeamValidationException('Ingresa un correo electrónico válido.', ['email' => 'Correo no válido.']);
    }
    $team = team_service()->findByEmail($email);
    if ($team === null) {
        throw new TeamValidationException('No encontramos un equipo registrado con ese correo.', ['email' => 'Sin equipo para este correo.'], 404);
    }
    return [
        'message' => 'Equipo encontrado.',
        'data'    => ['email' => $email, 'team' => TeamService::forEditing($team)],
    ];
});
