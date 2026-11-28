<?php
declare(strict_types=1);

/** Error de validación/negocio con mapa campo => mensaje y código HTTP sugerido. */
final class TeamValidationException extends RuntimeException
{
    public function __construct(string $message, private readonly array $errors = [], private readonly int $status = 422)
    {
        parent::__construct($message);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function status(): int
    {
        return $this->status;
    }
}

/**
 * Lógica de registro y edición de equipos (reutilizable por la API pública y el admin).
 */
final class TeamService
{
    public const MIN_STARTERS = 3;
    public const MAX_SUBS     = 2;
    public const MAX_PLAYERS  = 5;
    private const HISTORY_MAX = 10;

    public function __construct(
        private readonly JsonStorage $storage,
        private readonly int $maxTeams = 16,
        private readonly ?SiteConfigStorage $siteConfig = null
    ) {
    }

    /** Resuelve y valida una categoría desde site_config.json (o usa valores de respaldo). */
    private function resolveCategory(?string $categoryId, bool $requireEnabled = false): array
    {
        if ($this->siteConfig === null) {
            return [
                'id'           => 'cat_default',
                'name'         => 'General',
                'pricing_mode' => 'per_team',
                'fee_cop'      => 0,
                'max_teams'    => $this->maxTeams,
                'min_players'  => self::MIN_STARTERS,
                'max_players'  => self::MAX_PLAYERS,
                'enabled'      => true,
            ];
        }
        $cid = trim((string) $categoryId);
        $cat = $cid === '' ? $this->siteConfig->defaultCategory() : $this->siteConfig->findCategory($cid);
        if ($cat === null) {
            throw new TeamValidationException('La categoría seleccionada no existe.', ['category_id' => 'Categoría no válida.'], 422);
        }
        if ($requireEnabled && empty($cat['enabled'])) {
            throw new TeamValidationException("La categoría «{$cat['name']}» no está disponible para inscripciones.", ['category_id' => 'Categoría cerrada.'], 409);
        }
        return $cat;
    }

    /** Correo siempre en minúsculas y sin espacios en los extremos. */
    public static function normalizeEmail(mixed $email): string
    {
        return mb_strtolower(trim((string) $email), 'UTF-8');
    }

    /** Datos que puede ver quien edita (sin exponer nada más del registro). */
    public static function forEditing(array $team): array
    {
        return [
            'id'             => $team['id'],
            'reference_code' => $team['reference_code'],
            'category_id'    => (string) ($team['category_id'] ?? 'cat_default'),
            'name'           => $team['name'],
            'captain_name'   => $team['captain_name'],
            'captain_phone'  => $team['captain_phone'],
            'status'         => $team['status'],
            'roster'         => $team['roster'],
        ];
    }

    /** Busca por correo (normalizado) o devuelve null. */
    public function findByEmail(string $email): ?array
    {
        $email = self::normalizeEmail($email);
        if ($email === '') {
            return null;
        }
        foreach ($this->storage->all() as $team) {
            if ($team['captain_email'] === $email) {
                return $team;
            }
        }
        return null;
    }

    /** Registra un equipo nuevo con estado "pendiente". */
    public function register(array $in): array
    {
        $cat = $this->resolveCategory(is_string($in['category_id'] ?? null) ? $in['category_id'] : null, true);

        $errors = [];
        $name    = $this->cleanText($in['name'] ?? '', 3, 50, 'name', 'Nombre del equipo', $errors);
        $captain = $this->cleanText($in['captain_name'] ?? '', 3, 60, 'captain_name', 'Nombre del capitán', $errors);
        $email   = self::normalizeEmail($in['captain_email'] ?? '');
        if ($email === '' || mb_strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['captain_email'] = 'Ingresa un correo electrónico válido.';
        }
        $phone  = $this->cleanPhone($in['captain_phone'] ?? '', $errors);
        $roster = $this->cleanRoster($in['roster'] ?? [], $errors, $captain, (int) $cat['min_players'], (int) $cat['max_players']);
        if ($errors) {
            throw new TeamValidationException('Revisa los campos marcados.', $errors);
        }

        $created = null;
        $catId   = (string) $cat['id'];
        $catName = (string) $cat['name'];
        $max     = (int) $cat['max_teams'];
        $this->storage->mutate(function (array $teams) use (&$created, $catId, $catName, $name, $captain, $email, $phone, $roster, $max): array {
            $inCat = count(array_filter(
                $teams,
                static fn(array $t): bool => ($t['category_id'] ?? 'cat_default') === $catId
            ));
            if ($inCat >= $max) {
                throw new TeamValidationException("Los cupos de la categoría «{$catName}» están completos.", ['category_id' => 'Cupos agotados en esta categoría.'], 409);
            }
            foreach ($teams as $t) {
                if ($t['captain_email'] !== '' && $t['captain_email'] === $email) {
                    throw new TeamValidationException(
                        'Este correo ya tiene un equipo registrado. Usa «Editar mi Equipo» con ese correo.',
                        ['captain_email' => 'Correo ya registrado: usa «Editar mi Equipo».'],
                        409
                    );
                }
                if (mb_strtolower($t['name'], 'UTF-8') === mb_strtolower($name, 'UTF-8')) {
                    throw new TeamValidationException('Ya existe un equipo con ese nombre.', ['name' => 'Ya existe un equipo con ese nombre.'], 409);
                }
            }

            $now = JsonStorage::now();
            $initialRoster = array_map(static fn(array $p): array => [
                'id'             => 'pl_' . bin2hex(random_bytes(4)),
                'name'           => $p['name'],
                'role'           => 'jugador',
                'payment_status' => 'pendiente',
                'payment_report' => null,
            ], $roster);
            $created = [
                'id'               => $this->uniqueId($teams),
                'reference_code'   => $this->uniqueReference($teams),
                'category_id'      => $catId,
                'name'             => $name,
                'captain_name'     => $captain,
                'captain_email'    => $email,
                'captain_phone'    => $phone,
                'status'           => 'pendiente',
                'roster'           => $initialRoster,
                'created_at'       => $now,
                'updated_at'       => $now,
                'updated_by_email' => $email,
                'update_history'   => [],
            ];
            $teams[] = $created;
            return $teams;
        });

        return $created;
    }

    /**
     * Actualiza nombre, teléfono y roster del equipo cuyo captain_email coincide.
     * $updatedBy = correo de quien edita (capitán o identificador del admin).
     *
     * @return array{team: array, changed: string[]}
     */
    public function update(string $email, array $in, ?string $updatedBy = null): array
    {
        $email = self::normalizeEmail($email);
        $by    = self::normalizeEmail($updatedBy ?? $email);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new TeamValidationException('Ingresa un correo electrónico válido.', ['captain_email' => 'Correo no válido.']);
        }
        $existing = $this->findByEmail($email);
        if ($existing === null) {
            throw new TeamValidationException('No encontramos un equipo con ese correo.', ['captain_email' => 'Sin equipo para este correo.'], 404);
        }
        $cat = $this->resolveCategory((string) ($existing['category_id'] ?? 'cat_default'), false);
        $minP = (int) $cat['min_players'];
        $maxP = (int) $cat['max_players'];

        $errors = [];
        $name   = $this->cleanText($in['name'] ?? '', 3, 50, 'name', 'Nombre del equipo', $errors);
        $phone  = $this->cleanPhone($in['captain_phone'] ?? '', $errors);
        $roster = $this->cleanRoster($in['roster'] ?? [], $errors, null, $minP, $maxP);
        if ($errors) {
            throw new TeamValidationException('Revisa los campos marcados.', $errors);
        }

        $result = null;
        $changedOut = [];
        $isPerPlayer = ($cat['pricing_mode'] ?? 'per_team') === 'per_player';
        $this->storage->mutate(function (array $teams) use (&$result, &$changedOut, $email, $by, $name, $phone, $roster, $maxP, $isPerPlayer): array {
            $idx = null;
            foreach ($teams as $i => $t) {
                if ($t['captain_email'] === $email) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx === null) {
                throw new TeamValidationException('No encontramos un equipo con ese correo.', ['captain_email' => 'Sin equipo para este correo.'], 404);
            }
            foreach ($teams as $i => $t) {
                if ($i !== $idx && mb_strtolower($t['name'], 'UTF-8') === mb_strtolower($name, 'UTF-8')) {
                    throw new TeamValidationException('Ya existe un equipo con ese nombre.', ['name' => 'Ya existe un equipo con ese nombre.'], 409);
                }
            }

            $team = $teams[$idx];
            $teamRoster = $this->prependCaptain($roster, $team['captain_name']);
            if (count($teamRoster) > $maxP) {
                throw new TeamValidationException('Revisa los campos marcados.', ['roster' => "Máximo {$maxP} jugadores por equipo."]);
            }
            $teamRoster = $this->mergeRosterPayments($team['roster'], $teamRoster, $isPerPlayer);

            $changed = [];
            if ($team['name'] !== $name) {
                $changed[] = 'name';
            }
            if ($team['captain_phone'] !== $phone) {
                $changed[] = 'captain_phone';
            }
            if ($team['roster'] !== $teamRoster) {
                $changed[] = 'roster';
            }

            if ($changed) {
                $now = JsonStorage::now();
                $team['name'] = $name;
                $team['captain_phone'] = $phone;
                $team['roster'] = $teamRoster;
                if ($isPerPlayer) {
                    $team['status'] = $this->recalculatePerPlayerTeamStatus($teamRoster);
                }
                $team['updated_at'] = $now;
                $team['updated_by_email'] = $by;
                $team['update_history'][] = ['at' => $now, 'by' => $by, 'fields' => $changed];
                $team['update_history'] = array_slice($team['update_history'], -self::HISTORY_MAX);
                $teams[$idx] = $team;
            }
            $result = $team;
            $changedOut = $changed;
            return $teams;
        });

        return ['team' => $result, 'changed' => $changedOut];
    }

    /* ------------------------------ Administración ------------------------------ */

    /** Cambia el estado de pago/inscripción desde el panel admin. */
    public function adminUpdateStatus(string $id, string $status, string $updatedBy): array
    {
        if (!in_array($status, ['confirmado', 'confirmando', 'pendiente'], true)) {
            throw new TeamValidationException('Estado no válido.', ['status' => 'Estado no válido.']);
        }
        $by = self::normalizeEmail($updatedBy ?: 'admin');
        $result = null;

        $this->storage->mutate(function (array $teams) use (&$result, $id, $status, $by): array {
            $idx = $this->findIndexById($teams, $id);
            $team = $teams[$idx];
            if ($team['status'] !== $status) {
                $now = JsonStorage::now();
                $team['status'] = $status;
                $team['updated_at'] = $now;
                $team['updated_by_email'] = $by;
                $team['update_history'][] = ['at' => $now, 'by' => $by, 'fields' => ['status']];
                $team['update_history'] = array_slice($team['update_history'], -self::HISTORY_MAX);
                $teams[$idx] = $team;
            }
            $result = $team;
            return $teams;
        });

        return $result;
    }

    /** Edita todos los datos y roster del equipo desde el panel admin. */
    public function adminUpdateTeam(string $id, array $in, string $updatedBy): array
    {
        $by = self::normalizeEmail($updatedBy ?: 'admin');
        $rawCat = isset($in['category_id']) && is_string($in['category_id']) ? trim($in['category_id']) : '';
        if ($rawCat === '') {
            $existing = $this->storage->find($id);
            if ($existing === null) {
                throw new TeamValidationException('Equipo no encontrado.', ['id' => 'Equipo no encontrado.'], 404);
            }
            $rawCat = (string) ($existing['category_id'] ?? 'cat_default');
        }
        $cat = $this->resolveCategory($rawCat, false);

        $errors = [];
        $name    = $this->cleanText($in['name'] ?? '', 3, 50, 'name', 'Nombre del equipo', $errors);
        $captain = $this->cleanText($in['captain_name'] ?? '', 3, 60, 'captain_name', 'Nombre del capitán', $errors);
        $email   = self::normalizeEmail($in['captain_email'] ?? '');
        if ($email === '' || mb_strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['captain_email'] = 'Ingresa un correo electrónico válido.';
        }
        $phone  = $this->cleanPhone($in['captain_phone'] ?? '', $errors);
        $status = (string) ($in['status'] ?? 'pendiente');
        if (!in_array($status, ['confirmado', 'confirmando', 'pendiente'], true)) {
            $errors['status'] = 'Estado no válido.';
        }
        $roster = $this->cleanRoster($in['roster'] ?? [], $errors, $captain, (int) $cat['min_players'], (int) $cat['max_players']);
        if ($errors) {
            throw new TeamValidationException('Revisa los campos marcados.', $errors);
        }

        $result  = null;
        $catId   = (string) $cat['id'];
        $catName = (string) $cat['name'];
        $catMax  = (int) $cat['max_teams'];
        $this->storage->mutate(function (array $teams) use (&$result, $id, $by, $catId, $catName, $catMax, $name, $captain, $email, $phone, $status, $roster): array {
            $idx = $this->findIndexById($teams, $id);
            $team = $teams[$idx];
            if (($team['category_id'] ?? 'cat_default') !== $catId) {
                $inCat = count(array_filter(
                    $teams,
                    static fn(array $t): bool => ($t['category_id'] ?? 'cat_default') === $catId
                ));
                if ($inCat >= $catMax) {
                    throw new TeamValidationException("Los cupos de la categoría «{$catName}» están completos.", ['category_id' => 'Cupos agotados en esta categoría.'], 409);
                }
            }
            foreach ($teams as $i => $t) {
                if ($i !== $idx && $t['captain_email'] !== '' && $t['captain_email'] === $email) {
                    throw new TeamValidationException('Ese correo ya pertenece a otro equipo.', ['captain_email' => 'Correo ya usado por otro equipo.'], 409);
                }
                if ($i !== $idx && mb_strtolower($t['name'], 'UTF-8') === mb_strtolower($name, 'UTF-8')) {
                    throw new TeamValidationException('Ya existe un equipo con ese nombre.', ['name' => 'Ya existe un equipo con ese nombre.'], 409);
                }
            }

            $team = $teams[$idx];
            $mergedRoster = $this->mergeRosterPayments($team['roster'], $roster, false);
            $changed = [];
            foreach (['category_id' => $catId, 'name' => $name, 'captain_name' => $captain, 'captain_email' => $email, 'captain_phone' => $phone, 'status' => $status, 'roster' => $mergedRoster] as $k => $val) {
                if (($team[$k] ?? null) !== $val) {
                    $changed[] = $k;
                }
            }

            if ($changed) {
                $now = JsonStorage::now();
                $team['category_id'] = $catId;
                $team['name'] = $name;
                $team['captain_name'] = $captain;
                $team['captain_email'] = $email;
                $team['captain_phone'] = $phone;
                $team['status'] = $status;
                $team['roster'] = $mergedRoster;
                $team['updated_at'] = $now;
                $team['updated_by_email'] = $by;
                $team['update_history'][] = ['at' => $now, 'by' => $by, 'fields' => $changed];
                $team['update_history'] = array_slice($team['update_history'], -self::HISTORY_MAX);
                $teams[$idx] = $team;
            }
            $result = $team;
            return $teams;
        });

        return $result;
    }

    /** Elimina un equipo por ID dentro de un bloqueo exclusivo (genera respaldo previo). */
    public function adminDeleteTeam(string $id): array
    {
        $deleted = null;
        $this->storage->mutate(function (array $teams) use (&$deleted, $id): array {
            $idx = $this->findIndexById($teams, $id);
            $deleted = $teams[$idx];
            array_splice($teams, $idx, 1);
            return $teams;
        });
        return $deleted;
    }

    /* ------------------------------ Pagos Wompi ------------------------------ */

    /**
     * Genera una referencia trazable y firma SHA256 oficial de Wompi para un equipo no confirmado.
     */
    public function prepareWompiCheckout(string $identifier, array $wompiCfg): array
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            throw new TeamValidationException('Equipo no especificado.', ['team_id' => 'Equipo requerido.'], 400);
        }

        $publicKey       = (string) ($wompiCfg['public_key'] ?? '');
        $integritySecret = (string) ($wompiCfg['integrity_secret'] ?? '');
        $amountInCents   = (int) ($wompiCfg['amount_in_cents'] ?? 36000000);
        $currency        = (string) ($wompiCfg['currency'] ?? 'COP');

        if ($publicKey === '' || $integritySecret === '') {
            throw new TeamValidationException('Los pagos en línea con Wompi aún no están configurados en el servidor.', ['wompi' => 'Faltan llaves de Wompi en .env.'], 503);
        }

        $selected = null;
        $reference = '';
        $this->storage->mutate(function (array $teams) use (&$selected, &$reference, $identifier): array {
            $idx = $this->findIndexByIdOrRef($teams, $identifier);
            $team = $teams[$idx];
            if ($team['status'] === 'confirmado') {
                throw new TeamValidationException('Este equipo ya tiene el pago confirmado.', ['status' => 'Equipo ya confirmado.'], 409);
            }

            $reference = 'PAY-' . $team['id'] . '-' . time() . '-' . strtoupper(bin2hex(random_bytes(2)));
            $team['wompi_reference'] = $reference;
            $teams[$idx] = $team;
            $selected = $team;
            return $teams;
        });

        $signature = hash('sha256', $reference . $amountInCents . $currency . $integritySecret);
        $phone = preg_replace('/\D/', '', (string) ($selected['captain_phone'] ?? '')) ?? '';
        if (strlen($phone) > 10 && str_starts_with($phone, '57')) {
            $phone = substr($phone, 2);
        }

        return [
            'public_key'      => $publicKey,
            'currency'        => $currency,
            'amount_in_cents' => $amountInCents,
            'reference'       => $reference,
            'signature'       => $signature,
            'team_id'         => $selected['id'],
            'team_name'       => $selected['name'],
            'customer'        => [
                'email'     => $selected['captain_email'],
                'full_name' => $selected['captain_name'],
                'phone'     => $phone,
            ],
        ];
    }

    /**
     * Aplica un evento de transacción Wompi sobre storage/teams.json (LOCK_EX + backup).
     */
    public function applyWompiTransaction(array $tx, int $expectedAmountInCents, string $expectedCurrency = 'COP'): array
    {
        $txId      = trim((string) ($tx['id'] ?? ''));
        $reference = trim((string) ($tx['reference'] ?? ''));
        $txStatus  = strtoupper(trim((string) ($tx['status'] ?? '')));
        $amount    = (int) ($tx['amount_in_cents'] ?? 0);
        $currency  = strtoupper(trim((string) ($tx['currency'] ?? '')));

        if ($reference === '' || $txId === '' || $txStatus === '') {
            throw new TeamValidationException('Transacción de Wompi incompleta.', ['transaction' => 'Faltan campos de la transacción.'], 400);
        }

        $updated = null;
        $this->storage->mutate(function (array $teams) use (&$updated, $txId, $reference, $txStatus, $amount, $currency, $expectedAmountInCents, $expectedCurrency): array {
            $idx = $this->findIndexForWompiReference($teams, $reference);
            if ($idx === null) {
                throw new TeamValidationException('Equipo no encontrado para la referencia de Wompi.', ['reference' => $reference], 404);
            }

            $team = $teams[$idx];
            $now  = JsonStorage::now();
            $by   = 'wompi-webhook';

            if ($txStatus === 'APPROVED') {
                if ($amount < $expectedAmountInCents || $currency !== strtoupper($expectedCurrency)) {
                    $team['wompi_last_attempt'] = [
                        'transaction_id' => $txId,
                        'reference'      => $reference,
                        'status'         => 'AMOUNT_OR_CURRENCY_MISMATCH',
                        'at'             => $now,
                    ];
                    $team['updated_at'] = $now;
                    $team['updated_by_email'] = $by;
                    $teams[$idx] = $team;
                    $updated = $team;
                    return $teams;
                }

                // Idempotente si ya estaba confirmado con la misma transacción
                if ($team['status'] === 'confirmado' && $team['wompi_transaction_id'] === $txId) {
                    $updated = $team;
                    return $teams;
                }

                $team['status'] = 'confirmado';
                $team['wompi_transaction_id'] = $txId;
                $team['wompi_reference'] = $reference;
                $team['paid_at'] = $team['paid_at'] ?? $now;
                $team['updated_at'] = $now;
                $team['updated_by_email'] = $by;
                $team['update_history'][] = ['at' => $now, 'by' => $by, 'fields' => ['status', 'wompi_transaction_id']];
                $team['update_history'] = array_slice($team['update_history'], -self::HISTORY_MAX);
                $teams[$idx] = $team;
            } elseif ($txStatus === 'PENDING') {
                if ($team['status'] !== 'confirmado') {
                    $team['status'] = 'confirmando';
                    $team['wompi_transaction_id'] = $txId;
                    $team['wompi_reference'] = $reference;
                    $team['updated_at'] = $now;
                    $team['updated_by_email'] = $by;
                    $team['update_history'][] = ['at' => $now, 'by' => $by, 'fields' => ['status']];
                    $team['update_history'] = array_slice($team['update_history'], -self::HISTORY_MAX);
                    $teams[$idx] = $team;
                }
            } elseif (in_array($txStatus, ['DECLINED', 'VOIDED', 'ERROR'], true)) {
                // Registra intento fallido sin bajar un equipo ya confirmado
                $team['wompi_last_attempt'] = [
                    'transaction_id' => $txId,
                    'reference'      => $reference,
                    'status'         => $txStatus,
                    'at'             => $now,
                ];
                $team['updated_at'] = $now;
                $team['updated_by_email'] = $by;
                $team['update_history'][] = ['at' => $now, 'by' => $by, 'fields' => ['wompi_last_attempt']];
                $team['update_history'] = array_slice($team['update_history'], -self::HISTORY_MAX);
                $teams[$idx] = $team;
            }

            $updated = $team;
            return $teams;
        });

        return $updated;
    }

    private function findIndexByIdOrRef(array $teams, string $identifier): int
    {
        foreach ($teams as $i => $t) {
            if ($t['id'] === $identifier || $t['reference_code'] === $identifier) {
                return $i;
            }
        }
        throw new TeamValidationException('Equipo no encontrado.', ['id' => 'Equipo no encontrado.'], 404);
    }

    private function findIndexForWompiReference(array $teams, string $reference): ?int
    {
        foreach ($teams as $i => $t) {
            if (($t['wompi_reference'] ?? '') === $reference || $t['reference_code'] === $reference) {
                return $i;
            }
        }
        if (preg_match('/(team_[a-zA-Z0-9_]+)/', $reference, $m)) {
            foreach ($teams as $i => $t) {
                if ($t['id'] === $m[1]) {
                    return $i;
                }
            }
        }
        return null;
    }

    private function findIndexById(array $teams, string $id): int
    {
        foreach ($teams as $i => $t) {
            if ($t['id'] === $id) {
                return $i;
            }
        }
        throw new TeamValidationException('Equipo no encontrado.', ['id' => 'Equipo no encontrado.'], 404);
    }

    /* ------------------------------ Validaciones ------------------------------ */

    private function cleanText(mixed $v, int $min, int $max, string $field, string $label, array &$errors): string
    {
        $s = preg_replace('/[\x00-\x1F\x7F]/u', '', (string) $v) ?? '';
        $s = trim(preg_replace('/\s+/u', ' ', $s) ?? '');
        $len = mb_strlen($s, 'UTF-8');
        if ($len < $min || $len > $max) {
            $errors[$field] = "$label debe tener entre $min y $max caracteres.";
        }
        return $s;
    }

    private function cleanPhone(mixed $v, array &$errors): string
    {
        $p = preg_replace('/[^\d+]/', '', (string) $v) ?? '';
        if (!preg_match('/^\+?\d{7,15}$/', $p)) {
            $errors['captain_phone'] = 'Ingresa un teléfono válido (7 a 15 dígitos).';
        }
        return $p;
    }

    /** Roster según límites de la categoría (el capitán siempre va primero). */
    private function cleanRoster(mixed $raw, array &$errors, ?string $captain = null, int $minPlayers = self::MIN_STARTERS, int $maxPlayers = self::MAX_PLAYERS): array
    {
        $roster = [];
        $bad = false;
        foreach ((is_array($raw) ? $raw : []) as $p) {
            if (!is_array($p)) {
                continue;
            }
            $n = preg_replace('/[\x00-\x1F\x7F]/u', '', (string) ($p['name'] ?? '')) ?? '';
            $n = trim(preg_replace('/\s+/u', ' ', $n) ?? '');
            if ($n === '') {
                continue;
            }
            $len = mb_strlen($n, 'UTF-8');
            if ($len < 2 || $len > 60) {
                $bad = true;
            }
            $pId = is_string($p['id'] ?? null) ? trim($p['id']) : '';
            $roster[] = ['id' => $pId, 'name' => $n, 'role' => 'jugador'];
        }
        if ($captain !== null && $captain !== '') {
            $roster = $this->prependCaptain($roster, $captain);
        }
        if ($bad || count($roster) < $minPlayers) {
            $errors['roster'] = "Debes registrar al menos {$minPlayers} jugadores con nombre válido (2 a 60 caracteres).";
        } elseif (count($roster) > $maxPlayers) {
            $errors['roster'] = "Máximo {$maxPlayers} jugadores por equipo en esta categoría.";
        }
        return $roster;
    }

    /** Coloca al capitán en el índice 0 y evita duplicados por nombre. */
    private function prependCaptain(array $roster, string $captain): array
    {
        $capKey = mb_strtolower($captain, 'UTF-8');
        $capId  = '';
        $others = [];
        foreach ($roster as $p) {
            if (mb_strtolower($p['name'], 'UTF-8') === $capKey) {
                if ($capId === '' && !empty($p['id'])) {
                    $capId = (string) $p['id'];
                }
                continue;
            }
            $others[] = $p;
        }
        return array_merge([['id' => $capId, 'name' => $captain, 'role' => 'jugador']], $others);
    }

    /**
     * Calcula el estado global de un equipo `per_player` según su roster:
     * `confirmado` únicamente cuando el 100% del roster tiene pago confirmado.
     */
    private function recalculatePerPlayerTeamStatus(array $roster): string
    {
        $total = count($roster);
        if ($total === 0) {
            return 'pendiente';
        }
        $confirmed  = 0;
        $confirming = 0;
        foreach ($roster as $p) {
            $st = (string) ($p['payment_status'] ?? 'pendiente');
            if ($st === 'confirmado') {
                $confirmed++;
            } elseif ($st === 'confirmando') {
                $confirming++;
            }
        }
        if ($confirmed === $total) {
            return 'confirmado';
        }
        if ($confirmed > 0 || $confirming > 0) {
            return 'confirmando';
        }
        return 'pendiente';
    }

    /**
     * Conserva id, payment_status y payment_report de jugadores existentes al editar el roster.
     * Si $protectPaid es true, impide eliminar jugadores que ya tienen pago reportado o confirmado.
     */
    private function mergeRosterPayments(array $existingRoster, array $newRoster, bool $protectPaid): array
    {
        $byId   = [];
        $byName = [];
        foreach ($existingRoster as $idx => $p) {
            $pid = (string) ($p['id'] ?? '');
            if ($pid !== '') {
                $byId[$pid] = $idx;
            }
            $nKey = mb_strtolower(trim((string) ($p['name'] ?? '')), 'UTF-8');
            if ($nKey !== '' && !isset($byName[$nKey])) {
                $byName[$nKey] = $idx;
            }
        }

        $usedIdx = [];
        $merged  = [];
        foreach ($newRoster as $p) {
            $reqId = trim((string) ($p['id'] ?? ''));
            $nKey  = mb_strtolower(trim((string) ($p['name'] ?? '')), 'UTF-8');
            $match = null;
            if ($reqId !== '' && isset($byId[$reqId]) && !isset($usedIdx[$byId[$reqId]])) {
                $match = $byId[$reqId];
            } elseif ($nKey !== '' && isset($byName[$nKey]) && !isset($usedIdx[$byName[$nKey]])) {
                $match = $byName[$nKey];
            }

            if ($match !== null) {
                $usedIdx[$match] = true;
                $old = $existingRoster[$match];
                $merged[] = [
                    'id'             => (string) $old['id'],
                    'name'           => (string) $p['name'],
                    'role'           => 'jugador',
                    'payment_status' => (string) ($old['payment_status'] ?? 'pendiente'),
                    'payment_report' => $old['payment_report'] ?? null,
                ];
            } else {
                $merged[] = [
                    'id'             => 'pl_' . bin2hex(random_bytes(4)),
                    'name'           => (string) $p['name'],
                    'role'           => 'jugador',
                    'payment_status' => 'pendiente',
                    'payment_report' => null,
                ];
            }
        }

        if ($protectPaid) {
            foreach ($existingRoster as $idx => $old) {
                if (!isset($usedIdx[$idx]) && ($old['payment_status'] ?? 'pendiente') !== 'pendiente') {
                    throw new TeamValidationException(
                        "No puedes quitar del roster a «{$old['name']}» porque ya tiene un pago reportado o confirmado.",
                        ['roster' => "El jugador «{$old['name']}» ya tiene un pago asociado."],
                        409
                    );
                }
            }
        }

        return $merged;
    }

    /**
     * Reporte de pago manual:
     * - En categorías `per_team`: pasa el equipo de `pendiente` a `confirmando`.
     * - En categorías `per_player`: marca al jugador indicado (`$playerId`) en `confirmando` y recalcula el estado del equipo.
     */
    public function reportManualPayment(
        string $teamId,
        string $method,
        ?string $receiptPath = null,
        string $reference = '',
        ?string $playerId = null
    ): array {
        $teamId       = trim($teamId);
        $playerId     = $playerId !== null ? trim($playerId) : '';
        $method       = trim($method);
        $reference    = trim(preg_replace('/\s+/u', ' ', $reference) ?? '');
        $validMethods = ['savings_account', 'bre_b', 'qr_code'];

        $errors = [];
        if ($teamId === '') {
            $errors['team_id'] = 'Equipo no válido.';
        }
        if (!in_array($method, $validMethods, true)) {
            $errors['payment_method'] = 'Selecciona un método de pago válido.';
        }
        if (($receiptPath === null || $receiptPath === '') && $reference === '') {
            $errors['receipt'] = 'Adjunta la imagen del comprobante de pago para poder verificarlo.';
        }
        if ($errors !== []) {
            throw new TeamValidationException('Adjunta tu comprobante de pago para continuar.', $errors, 422);
        }

        $updated = null;
        $this->storage->mutate(function (array $teams) use ($teamId, $playerId, $method, $reference, $receiptPath, &$updated): array {
            $idx = null;
            foreach ($teams as $i => $t) {
                if (($t['id'] ?? '') === $teamId) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx === null) {
                throw new TeamValidationException('No encontramos el equipo seleccionado.', [], 404);
            }

            $team = $teams[$idx];
            $cat  = $this->resolveCategory((string) ($team['category_id'] ?? 'cat_default'), false);
            $email = self::normalizeEmail((string) ($team['captain_email'] ?? ''));
            $now   = JsonStorage::now();

            if (($cat['pricing_mode'] ?? 'per_team') === 'per_player') {
                if ($playerId === '') {
                    throw new TeamValidationException('Selecciona el jugador del roster que está realizando el pago.', ['player_id' => 'Jugador obligatorio.'], 422);
                }
                $pIdx = null;
                foreach ($team['roster'] as $j => $pl) {
                    if (($pl['id'] ?? '') === $playerId) {
                        $pIdx = $j;
                        break;
                    }
                }
                if ($pIdx === null) {
                    throw new TeamValidationException('No encontramos ese jugador dentro del roster del equipo.', ['player_id' => 'Jugador no encontrado.'], 404);
                }
                $pStatus = (string) ($team['roster'][$pIdx]['payment_status'] ?? 'pendiente');
                if ($pStatus === 'confirmado') {
                    throw new TeamValidationException('Este jugador ya tiene el pago confirmado.', [], 409);
                }
                if ($pStatus === 'confirmando') {
                    throw new TeamValidationException('Este jugador ya reportó un pago y está en verificación.', [], 409);
                }

                $team['roster'][$pIdx]['payment_status'] = 'confirmando';
                $team['roster'][$pIdx]['payment_report'] = [
                    'method'       => $method,
                    'reference'    => $reference,
                    'receipt_path' => $receiptPath !== '' ? $receiptPath : null,
                    'reported_at'  => $now,
                ];
                $team['status']           = $this->recalculatePerPlayerTeamStatus($team['roster']);
                $team['updated_at']       = $now;
                $team['updated_by_email'] = $email;
                $team['update_history'][] = [
                    'at'          => $now,
                    'by'          => $email,
                    'action'      => 'player_payment_reported',
                    'player_id'   => $playerId,
                    'player_name' => $team['roster'][$pIdx]['name'],
                    'method'      => $method,
                ];
            } else {
                if (($team['status'] ?? 'pendiente') === 'confirmado') {
                    throw new TeamValidationException('Este equipo ya tiene el pago confirmado.', [], 409);
                }
                if (($team['status'] ?? 'pendiente') === 'confirmando') {
                    throw new TeamValidationException('Este equipo ya reportó un pago y está en verificación.', [], 409);
                }

                $team['status'] = 'confirmando';
                $team['payment_report'] = [
                    'method'       => $method,
                    'reference'    => $reference,
                    'receipt_path' => $receiptPath !== '' ? $receiptPath : null,
                    'reported_at'  => $now,
                ];
                $team['updated_at']       = $now;
                $team['updated_by_email'] = $email;
                $team['update_history'][] = [
                    'at'     => $now,
                    'by'     => $email,
                    'action' => 'payment_reported',
                    'method' => $method,
                ];
            }

            $teams[$idx] = $team;
            $updated = $team;
            return $teams;
        });

        return $updated;
    }

    /** Actualiza el estado de pago de un jugador desde el panel admin y recalcula el estado del equipo (100% = confirmado). */
    public function adminUpdatePlayerPaymentStatus(string $teamId, string $playerId, string $status, string $updatedBy): array
    {
        if (!in_array($status, ['pendiente', 'confirmando', 'confirmado'], true)) {
            throw new TeamValidationException('Estado de pago no válido.', ['status' => 'Estado no válido.']);
        }
        $teamId   = trim($teamId);
        $playerId = trim($playerId);
        $by       = self::normalizeEmail($updatedBy ?: 'admin');
        $result   = null;

        $this->storage->mutate(function (array $teams) use (&$result, $teamId, $playerId, $status, $by): array {
            $idx  = $this->findIndexById($teams, $teamId);
            $team = $teams[$idx];
            $pIdx = null;
            foreach ($team['roster'] as $j => $pl) {
                if (($pl['id'] ?? '') === $playerId) {
                    $pIdx = $j;
                    break;
                }
            }
            if ($pIdx === null) {
                throw new TeamValidationException('Jugador no encontrado en el roster.', ['player_id' => 'Jugador no encontrado.'], 404);
            }

            if (($team['roster'][$pIdx]['payment_status'] ?? 'pendiente') !== $status) {
                $now = JsonStorage::now();
                $team['roster'][$pIdx]['payment_status'] = $status;
                $team['status']           = $this->recalculatePerPlayerTeamStatus($team['roster']);
                $team['updated_at']       = $now;
                $team['updated_by_email'] = $by;
                $team['update_history'][] = [
                    'at'        => $now,
                    'by'        => $by,
                    'action'    => 'admin_player_payment',
                    'player_id' => $playerId,
                    'status'    => $status,
                ];
                $team['update_history'] = array_slice($team['update_history'], -self::HISTORY_MAX);
                $teams[$idx] = $team;
            }
            $result = $team;
            return $teams;
        });

        return $result;
    }

    private function uniqueId(array $teams): string
    {
        $ids = array_column($teams, 'id');
        do {
            $id = 'team_' . bin2hex(random_bytes(6));
        } while (in_array($id, $ids, true));
        return $id;
    }

    private function uniqueReference(array $teams): string
    {
        $codes = array_column($teams, 'reference_code');
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (in_array($code, $codes, true));
        return $code;
    }
}
