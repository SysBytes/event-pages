<?php
declare(strict_types=1);

/**
 * Almacenamiento JSON con bloqueo de archivos (sin base de datos).
 *
 * - Lecturas con LOCK_SH, escrituras con LOCK_EX (evita corrupción por concurrencia).
 * - Antes de cada escritura que cambie datos se guarda un respaldo en storage/backups/.
 * - Todos los equipos pasan por normalizeTeam(): esquema único y correo en minúsculas.
 *   Los registros antiguos (captain/starters/substitutes) se migran al vuelo.
 */
final class JsonStorage
{
    public const TZ = 'America/Bogota';
    private const KEEP_BACKUPS = 100;

    public function __construct(
        private readonly string $path,
        private readonly ?string $backupDir = null
    ) {
        $dir = dirname($this->path);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException("No se pudo crear el directorio: $dir");
        }
        if (!file_exists($this->path)) {
            file_put_contents($this->path, '[]', LOCK_EX);
        }
    }

    /** Fecha/hora actual ISO 8601 en zona horaria de Bogotá. */
    public static function now(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone(self::TZ)))->format('c');
    }

    /** Devuelve todos los equipos almacenados. */
    public function all(): array
    {
        return $this->read();
    }

    public function find(string $id): ?array
    {
        foreach ($this->all() as $team) {
            if (($team['id'] ?? '') === $id) {
                return $team;
            }
        }
        return null;
    }

    /** Lee el JSON con bloqueo compartido (devuelve equipos normalizados). */
    public function read(): array
    {
        $fp = fopen($this->path, 'rb');
        if ($fp === false) {
            throw new RuntimeException('No se pudo abrir el archivo de equipos.');
        }
        try {
            flock($fp, LOCK_SH);
            $raw = stream_get_contents($fp);
            flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }
        $data = json_decode((string) $raw, true);
        return is_array($data) ? array_map([self::class, 'normalizeTeam'], array_values($data)) : [];
    }

    /** Escribe el JSON completo con bloqueo exclusivo. */
    public function write(array $teams): void
    {
        $this->mutate(static fn(array $current): array => $teams);
    }

    /**
     * Lectura-modificación-escritura atómica bajo un único LOCK_EX.
     * Si $fn lanza una excepción no se escribe nada y el bloqueo se libera.
     *
     * @param callable(array):array $fn recibe los equipos actuales y devuelve los nuevos.
     */
    public function mutate(callable $fn): array
    {
        $fp = fopen($this->path, 'c+b');
        if ($fp === false) {
            throw new RuntimeException('No se pudo abrir el archivo de equipos para escritura.');
        }
        try {
            if (!flock($fp, LOCK_EX)) {
                throw new RuntimeException('No se pudo obtener el bloqueo exclusivo.');
            }
            $raw = (string) stream_get_contents($fp);
            $current = [];
            if (trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (!is_array($decoded)) {
                    // Nunca sobrescribir un JSON corrupto: se conserva para revisión manual.
                    throw new RuntimeException('El archivo de equipos está corrupto; no se modificó.');
                }
                $current = array_map([self::class, 'normalizeTeam'], array_values($decoded));
            }

            $new = array_map([self::class, 'normalizeTeam'], array_values($fn($current)));
            $json = json_encode($new, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

            if (trim($raw) !== '' && $raw !== $json) {
                $this->backup($raw);
            }

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, $json);
            fflush($fp);
            flock($fp, LOCK_UN);
            return $new;
        } finally {
            fclose($fp);
        }
    }

    /** Respaldo previo a guardar cambios (storage/backups/teams-YYYYmmdd-His-micro.json). */
    private function backup(string $raw): void
    {
        $dir = $this->backupDir ?? dirname($this->path) . '/backups';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException("No se pudo crear el directorio de respaldos: $dir");
        }
        $stamp = (new DateTimeImmutable('now', new DateTimeZone(self::TZ)))->format('Ymd-His-u');
        $file = $dir . '/' . pathinfo($this->path, PATHINFO_FILENAME) . '-' . $stamp . '.json';
        if (file_put_contents($file, $raw, LOCK_EX) === false) {
            throw new RuntimeException('No se pudo escribir el respaldo.');
        }

        $all = glob($dir . '/' . pathinfo($this->path, PATHINFO_FILENAME) . '-*.json') ?: [];
        if (count($all) > self::KEEP_BACKUPS) {
            sort($all);
            foreach (array_slice($all, 0, count($all) - self::KEEP_BACKUPS) as $old) {
                @unlink($old);
            }
        }
    }

    /**
     * Esquema único de equipo. Migra registros antiguos y fuerza el correo en minúsculas.
     */
    public static function normalizeTeam(array $t): array
    {
        $id = (string) ($t['id'] ?? ('team_' . bin2hex(random_bytes(6))));

        $roster = [];
        if (isset($t['roster']) && is_array($t['roster'])) {
            foreach ($t['roster'] as $idx => $p) {
                $pName = (string) ($p['name'] ?? '');
                $pId   = is_string($p['id'] ?? null) && trim($p['id']) !== ''
                    ? trim($p['id'])
                    : ('pl_' . substr(md5($id . '|' . $idx . '|' . $pName), 0, 8));
                $pSt   = (string) ($p['payment_status'] ?? 'pendiente');
                if (!in_array($pSt, ['confirmado', 'confirmando', 'pendiente'], true)) {
                    $pSt = 'pendiente';
                }
                $roster[] = [
                    'id'             => $pId,
                    'name'           => $pName,
                    'role'           => 'jugador',
                    'payment_status' => $pSt,
                    'payment_report' => is_array($p['payment_report'] ?? null) ? $p['payment_report'] : null,
                ];
            }
        } else { // formato antiguo
            foreach (array_merge((array) ($t['starters'] ?? []), (array) ($t['substitutes'] ?? [])) as $idx => $n) {
                $pName = (string) $n;
                $roster[] = [
                    'id'             => 'pl_' . substr(md5($id . '|' . $idx . '|' . $pName), 0, 8),
                    'name'           => $pName,
                    'role'           => 'jugador',
                    'payment_status' => 'pendiente',
                    'payment_report' => null,
                ];
            }
        }

        $status = (string) ($t['status'] ?? 'pendiente');
        if (!in_array($status, ['confirmado', 'confirmando', 'pendiente'], true)) {
            $status = 'pendiente';
        }
        $created = (string) ($t['created_at'] ?? self::now());

        return [
            'id'               => $id,
            'reference_code'   => (string) ($t['reference_code'] ?? strtoupper(substr(md5($id), 0, 6))),
            'category_id'      => is_string($t['category_id'] ?? null) && trim($t['category_id']) !== '' ? trim($t['category_id']) : 'cat_default',
            'name'             => (string) ($t['name'] ?? ''),
            'captain_name'     => (string) ($t['captain_name'] ?? $t['captain'] ?? ''),
            'captain_email'    => mb_strtolower(trim((string) ($t['captain_email'] ?? '')), 'UTF-8'),
            'captain_phone'    => (string) ($t['captain_phone'] ?? ''),
            'status'           => $status,
            'roster'           => $roster,
            'created_at'       => $created,
            'updated_at'           => (string) ($t['updated_at'] ?? $created),
            'updated_by_email'     => mb_strtolower(trim((string) ($t['updated_by_email'] ?? '')), 'UTF-8'),
            'wompi_transaction_id' => isset($t['wompi_transaction_id']) && $t['wompi_transaction_id'] !== '' ? (string) $t['wompi_transaction_id'] : null,
            'wompi_reference'      => isset($t['wompi_reference']) && $t['wompi_reference'] !== '' ? (string) $t['wompi_reference'] : null,
            'paid_at'              => isset($t['paid_at']) && $t['paid_at'] !== '' ? (string) $t['paid_at'] : null,
            'wompi_last_attempt'   => is_array($t['wompi_last_attempt'] ?? null) ? $t['wompi_last_attempt'] : null,
            'payment_report'       => is_array($t['payment_report'] ?? null) ? $t['payment_report'] : null,
            'update_history'       => array_values((array) ($t['update_history'] ?? [])),
        ];
    }

    /** Genera 4 equipos de ejemplo si el archivo está vacío (verificado dentro del lock). */
    public function seedIfEmpty(): array
    {
        return $this->mutate(fn(array $current): array => $current === [] ? self::sampleTeams() : $current);
    }

    /** 2 confirmados, 1 confirmando, 1 pendiente. */
    public static function sampleTeams(): array
    {
        $now = self::now();
        $mk = static function (string $n, string $code, string $name, string $cap, string $email, string $phone, string $status, array $starters, array $subs) use ($now): array {
            $roster = [];
            foreach ($starters as $s) {
                $roster[] = ['name' => $s, 'role' => 'titular'];
            }
            foreach ($subs as $s) {
                $roster[] = ['name' => $s, 'role' => 'suplente'];
            }
            return [
                'id' => 'team_sample' . $n, 'reference_code' => $code, 'name' => $name,
                'captain_name' => $cap, 'captain_email' => $email, 'captain_phone' => $phone,
                'status' => $status, 'roster' => $roster,
                'created_at' => $now, 'updated_at' => $now, 'updated_by_email' => $email,
            ];
        };
        return [
            $mk('1', 'A1B2C3', 'Los Francotiradores', 'Andrés Rodríguez', 'francotiradores@example.com', '3001112233', 'confirmado',
                ['Andrés Rodríguez', 'Camilo Torres', 'Felipe Gómez'], ['Julián Ortiz']),
            $mk('2', 'D4E5F6', 'Red Santas', 'Daniela Pérez', 'redsantas@example.com', '3002223344', 'confirmado',
                ['Daniela Pérez', 'Mateo Vargas', 'Santiago Cruz'], ['Laura Mejía', 'Sebastián Rojas']),
            $mk('3', 'G7H8J9', 'Blue Reindeer', 'Juan David Castro', 'bluereindeer@example.com', '3003334455', 'confirmando',
                ['Juan David Castro', 'Nicolás Herrera', 'Esteban Díaz'], []),
            $mk('4', 'K2M3N4', 'Grinch Squad', 'Carlos Medina', 'grinchsquad@example.com', '3004445566', 'pendiente',
                ['Carlos Medina', 'Valentina Ruiz', 'Oscar Beltrán'], ['Miguel Salazar']),
        ];
    }
}
