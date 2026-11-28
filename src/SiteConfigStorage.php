<?php
declare(strict_types=1);

/**
 * Configuración dinámica del sitio en storage/site_config.json (sin base de datos).
 *
 * - Lecturas con LOCK_SH, escrituras con LOCK_EX (misma convención que JsonStorage).
 * - Antes de cada escritura que cambie datos se guarda un respaldo en storage/backups/
 *   (site_config-YYYYmmdd-His-micro.json).
 * - Si el archivo no existe o está vacío se inicializa con la estructura completa.
 * - Toda lectura pasa por normalize(): esquema único, tipos forzados y valores por defecto
 *   seguros para cualquier dato faltante.
 */
final class SiteConfigStorage
{
    public const TZ = 'America/Bogota';
    private const KEEP_BACKUPS = 100;

    /** Extensiones de imagen aceptadas al descubrir imágenes por defecto. */
    private const IMAGE_GLOB = '*.{jpg,jpeg,png,webp}';

    /**
     * @param string  $path          Ruta de site_config.json
     * @param string|null $backupDir Directorio de respaldos (por defecto storage/backups junto al archivo)
     * @param string|null $publicDir Directorio /public (para descubrir imágenes iniciales)
     * @param array   $eventDefaults Valores iniciales para 'event' (p. ej. config('event'))
     */
    public function __construct(
        private readonly string $path,
        private readonly ?string $backupDir = null,
        private readonly ?string $publicDir = null,
        private readonly array $eventDefaults = []
    ) {
        $dir = dirname($this->path);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException("No se pudo crear el directorio: $dir");
        }
        $this->initializeIfEmpty();
    }

    /** Fecha/hora actual ISO 8601 en zona horaria de Bogotá. */
    public static function now(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone(self::TZ)))->format('c');
    }

    /** Lee la configuración (normalizada) con bloqueo compartido. Nunca lanza por JSON dañado. */
    public function read(): array
    {
        $fp = @fopen($this->path, 'rb');
        if ($fp === false) {
            return $this->normalize([]);
        }
        try {
            flock($fp, LOCK_SH);
            $raw = stream_get_contents($fp);
            flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }
        $data = json_decode((string) $raw, true);
        return $this->normalize(is_array($data) ? $data : []);
    }

    /** Reemplaza la configuración completa (se normaliza antes de guardar). */
    public function write(array $config): array
    {
        return $this->mutate(static fn(array $current): array => $config);
    }

    /** Mezcla recursivamente $patch sobre la configuración actual y guarda. */
    public function update(array $patch, ?string $actor = null): array
    {
        return $this->mutate(static function (array $current) use ($patch): array {
            $merge = static function (array $base, array $over) use (&$merge): array {
                foreach ($over as $k => $v) {
                    // Las listas (arreglos secuenciales) se reemplazan; los mapas se mezclan.
                    if (is_array($v) && isset($base[$k]) && is_array($base[$k]) && !array_is_list($v)) {
                        $base[$k] = $merge($base[$k], $v);
                    } else {
                        $base[$k] = $v;
                    }
                }
                return $base;
            };
            return $merge($current, $patch);
        }, $actor);
    }

    /**
     * Lectura-modificación-escritura atómica bajo un único LOCK_EX.
     * Si $fn lanza una excepción no se escribe nada y el bloqueo se libera.
     *
     * @param callable(array):array $fn recibe la configuración actual y devuelve la nueva.
     */
    public function mutate(callable $fn, ?string $actor = null): array
    {
        $fp = fopen($this->path, 'c+b');
        if ($fp === false) {
            throw new RuntimeException('No se pudo abrir site_config.json para escritura.');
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
                    throw new RuntimeException('site_config.json está corrupto; no se modificó.');
                }
                $current = $decoded;
            }

            $new = $this->normalize($fn($this->normalize($current)));
            $new['updated_at'] = self::now();
            if ($actor !== null && trim($actor) !== '') {
                $new['updated_by_email'] = mb_strtolower(trim($actor), 'UTF-8');
            }
            $json = $this->encode($new);

            // Respaldo previo solo si hay contenido anterior y cambian los datos reales.
            if (trim($raw) !== '' && $this->stripMeta($raw) !== $this->stripMeta($json)) {
                $this->backup($raw);
            } elseif (trim($raw) !== '' && $this->stripMeta($raw) === $this->stripMeta($json)) {
                flock($fp, LOCK_UN);
                return $new; // sin cambios: no se reescribe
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

    /** Crea el archivo con la estructura completa si no existe o está vacío (bajo LOCK_EX). */
    private function initializeIfEmpty(): void
    {
        $fp = fopen($this->path, 'c+b');
        if ($fp === false) {
            throw new RuntimeException('No se pudo crear site_config.json.');
        }
        try {
            if (!flock($fp, LOCK_EX)) {
                throw new RuntimeException('No se pudo obtener el bloqueo exclusivo.');
            }
            $raw = (string) stream_get_contents($fp);
            if (trim($raw) === '') {
                $initial = $this->normalize([]);
                $initial['updated_at'] = self::now();
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, $this->encode($initial));
                fflush($fp);
            }
            flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }
    }

    private function encode(array $data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /** Quita 'updated_at' para comparar contenido real. */
    private function stripMeta(string $json): string
    {
        $d = json_decode($json, true);
        if (is_array($d)) {
            unset($d['updated_at'], $d['updated_by_email']);
        }
        return json_encode($d);
    }

    /** Respaldo previo a guardar (storage/backups/site_config-YYYYmmdd-His-micro.json). */
    private function backup(string $raw): void
    {
        $dir = $this->backupDir ?? dirname($this->path) . '/backups';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException("No se pudo crear el directorio de respaldos: $dir");
        }
        $name  = pathinfo($this->path, PATHINFO_FILENAME);
        $stamp = (new DateTimeImmutable('now', new DateTimeZone(self::TZ)))->format('Ymd-His-u');
        if (file_put_contents($dir . '/' . $name . '-' . $stamp . '.json', $raw, LOCK_EX) === false) {
            throw new RuntimeException('No se pudo escribir el respaldo.');
        }

        $all = glob($dir . '/' . $name . '-*.json') ?: [];
        if (count($all) > self::KEEP_BACKUPS) {
            sort($all);
            foreach (array_slice($all, 0, count($all) - self::KEEP_BACKUPS) as $old) {
                @unlink($old);
            }
        }
    }

    /** Imágenes de hero por defecto: public/assets/img/sliders/* (rutas relativas a /public). */
    private function discoverImages(): array
    {
        $public = $this->publicDir ?? dirname(__DIR__) . '/public';
        $found = [];
        foreach (['assets/img/sliders'] as $rel) {
            $files = glob($public . '/' . $rel . '/' . self::IMAGE_GLOB, GLOB_BRACE) ?: [];
            natsort($files);
            foreach ($files as $f) {
                $found[] = $rel . '/' . basename($f);
            }
        }
        return $found;
    }

    public const IMAGE_MAX_BYTES = 5 * 1024 * 1024;
    public const HERO_MAX_BYTES = self::IMAGE_MAX_BYTES;
    public const HERO_UPLOAD_REL = 'uploads/hero';
    public const RULES_MAX_BYTES = 10 * 1024 * 1024;
    public const RULES_UPLOAD_REL = 'uploads/rules';
    public const LAYOUT_MAX_BYTES = self::IMAGE_MAX_BYTES;
    public const LAYOUT_UPLOAD_REL = 'uploads/layout';
    public const LAYOUT_MAX_IMAGES = 4;
    public const EVENT_UPLOAD_REL = 'uploads/event';
    public const QR_UPLOAD_REL = 'uploads/qr';
    public const BRAND_UPLOAD_REL = 'uploads/brand';
    public const RECEIPT_UPLOAD_REL = 'uploads/receipts';
    public const SPONSORS_UPLOAD_REL = 'uploads/sponsors';
    private const HERO_EXT = ['jpg', 'jpeg', 'png', 'webp'];
    private const HERO_MIME = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    private const HERO_IMGTYPE = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG, 'webp' => IMAGETYPE_WEBP];

    /** Verifica que una ruta relativa segura exista como archivo dentro de /public. */
    public function publicFileExists(?string $relPath): bool
    {
        $safe = $this->safePath($relPath);
        if ($safe === null) {
            return false;
        }
        $public = realpath($this->publicDir ?? dirname(__DIR__) . '/public');
        $full   = $public !== false ? realpath($public . '/' . $safe) : false;
        return $full !== false && is_file($full) && str_starts_with($full, $public . DIRECTORY_SEPARATOR);
    }

    /**
     * Imágenes elegibles para el hero (rutas relativas a /public):
     * assets/img/sliders/* y uploads/hero/*.
     *
     * @return list<array{path:string,group:string}>
     */
    public function listHeroImages(): array
    {
        $public = $this->publicDir ?? dirname(__DIR__) . '/public';
        $out = [];
        foreach (['assets/img/sliders' => 'Sliders', self::HERO_UPLOAD_REL => 'Subidas'] as $rel => $group) {
            $files = glob($public . '/' . $rel . '/' . self::IMAGE_GLOB, GLOB_BRACE) ?: [];
            natsort($files);
            foreach ($files as $f) {
                $out[] = ['path' => $rel . '/' . basename($f), 'group' => $group];
            }
        }
        return $out;
    }

    /** ¿La ruta es una imagen elegible para el hero? */
    public function isHeroImage(string $path): bool
    {
        foreach ($this->listHeroImages() as $img) {
            if ($img['path'] === $path) {
                return true;
            }
        }
        return false;
    }

    /**
     * Verifica el estado $_FILES['error'], archivo subido real y límite de tamaño.
     * Devuelve la ruta temporal válida o lanza InvalidArgumentException en español.
     *
     * @param array{name?:string,tmp_name?:string,error?:int,size?:int} $file
     */
    private function assertUploadOk(array $file, int $maxBytes, string $label): string
    {
        $maxMb = (int) round($maxBytes / (1024 * 1024));
        $err   = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException(match ($err) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "$label supera el tamaño máximo permitido ({$maxMb} MB).",
                UPLOAD_ERR_PARTIAL                        => "$label se subió de forma incompleta. Inténtalo de nuevo.",
                UPLOAD_ERR_NO_FILE                        => "No se recibió ningún archivo para " . mb_strtolower($label, 'UTF-8') . '.',
                default                                   => "No se pudo procesar " . mb_strtolower($label, 'UTF-8') . " (código $err). Inténtalo de nuevo.",
            });
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || (!is_uploaded_file($tmp) && !(defined('SITE_CONFIG_ALLOW_NON_HTTP_UPLOAD') && is_file($tmp)))) {
            throw new InvalidArgumentException('Archivo de subida inválido.');
        }
        $size = (int) filesize($tmp);
        if ($size <= 0) {
            throw new InvalidArgumentException("$label está vacío.");
        }
        if ($size > $maxBytes) {
            throw new InvalidArgumentException("$label supera el tamaño máximo permitido ({$maxMb} MB).");
        }
        return $tmp;
    }

    /**
     * Valida y guarda una imagen (JPG, JPEG, PNG o WEBP, máx. 5 MB) con nombre aleatorio
     * bin2hex(random_bytes(16)).ext, move_uploaded_file() y permisos 0644.
     *
     * @param array{name?:string,tmp_name?:string,error?:int,size?:int} $file
     */
    private function storeValidatedImage(array $file, string $relDir, string $label): string
    {
        $tmp = $this->assertUploadOk($file, self::IMAGE_MAX_BYTES, $label);
        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, self::HERO_EXT, true)) {
            throw new InvalidArgumentException("Formato no permitido en " . mb_strtolower($label, 'UTF-8') . ". Usa únicamente JPG, JPEG, PNG o WEBP.");
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $info = @getimagesize($tmp);
        if ($mime !== self::HERO_MIME[$ext] || $info === false || ($info[2] ?? null) !== self::HERO_IMGTYPE[$ext]) {
            throw new InvalidArgumentException("$label no corresponde a una imagen válida del formato indicado.");
        }

        $dir = ($this->publicDir ?? dirname(__DIR__) . '/public') . '/' . $relDir;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException("No se pudo crear el directorio de subidas: $dir");
        }
        $name  = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest  = $dir . '/' . $name;
        $moved = is_uploaded_file($tmp) ? move_uploaded_file($tmp, $dest) : copy($tmp, $dest);
        if (!$moved) {
            throw new RuntimeException("No se pudo guardar " . mb_strtolower($label, 'UTF-8') . '.');
        }
        @chmod($dest, 0644);
        return $relDir . '/' . $name;
    }

    /**
     * Guarda de forma segura una imagen del hero en public/uploads/hero/ (máx. 5 MB).
     *
     * @param array{name?:string,tmp_name?:string,error?:int,size?:int} $file
     */
    public function storeHeroImage(array $file): string
    {
        return $this->storeValidatedImage($file, self::HERO_UPLOAD_REL, 'La imagen del hero');
    }

    /**
     * Elimina una imagen del hero (de assets/img/sliders/ o uploads/hero/) y actualiza site_config.json.
     * Impide dejar el hero sin imágenes disponibles.
     *
     * @throws InvalidArgumentException si la imagen no es válida o es la última disponible
     */
    public function deleteHeroImage(string $path, ?string $actor = null): void
    {
        $path = trim($path);
        $all  = array_column($this->listHeroImages(), 'path');
        if (!in_array($path, $all, true)) {
            throw new InvalidArgumentException('La imagen indicada no existe o no se puede eliminar.');
        }
        if (count($all) <= 1) {
            throw new InvalidArgumentException('Debe quedar al menos una imagen disponible para el hero.');
        }

        $public   = $this->publicDir ?? dirname(__DIR__) . '/public';
        $fullPath = realpath($public . '/' . $path);
        $allowed  = array_filter([
            realpath($public . '/assets/img/sliders'),
            realpath($public . '/' . self::HERO_UPLOAD_REL),
        ]);
        $insideAllowed = false;
        if ($fullPath !== false && is_file($fullPath)) {
            foreach ($allowed as $dir) {
                if (str_starts_with($fullPath, $dir . DIRECTORY_SEPARATOR)) {
                    $insideAllowed = true;
                    break;
                }
            }
        }
        if (!$insideAllowed) {
            throw new InvalidArgumentException('Ruta de imagen no permitida.');
        }
        if (!@unlink($fullPath)) {
            throw new RuntimeException('No se pudo eliminar el archivo de imagen.');
        }

        $remaining = array_values(array_filter($all, static fn(string $p): bool => $p !== $path));
        $this->mutate(static function (array $current) use ($path, $remaining): array {
            $imgs = array_values(array_filter(
                (array) ($current['hero']['images'] ?? []),
                static fn(mixed $p): bool => is_string($p) && $p !== $path
            ));
            if ($imgs === []) {
                $imgs = [$remaining[0]];
            }
            $active = (string) ($current['hero']['active_image'] ?? '');
            if ($active === $path || !in_array($active, $imgs, true)) {
                $active = $imgs[0];
            }
            $current['hero']['images']       = $imgs;
            $current['hero']['active_image'] = $active;
            return $current;
        }, $actor);
    }

    /**
     * Guarda un PDF de reglamento en public/uploads/rules/ validando extensión, MIME real,
     * firma %PDF- y tamaño máximo (10 MB). Devuelve la ruta relativa a /public.
     *
     * @param array{name?:string,tmp_name?:string,error?:int,size?:int} $file
     */
    public function storeRulesPdf(array $file): string
    {
        $tmp = $this->assertUploadOk($file, self::RULES_MAX_BYTES, 'El archivo PDF de reglas');
        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            throw new InvalidArgumentException('Solo se permiten archivos en formato PDF (.pdf).');
        }
        $mime   = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $header = (string) file_get_contents($tmp, false, null, 0, 5);
        if ($mime !== 'application/pdf' || $header !== '%PDF-') {
            throw new InvalidArgumentException('El archivo no es un documento PDF válido.');
        }

        $dir = ($this->publicDir ?? dirname(__DIR__) . '/public') . '/' . self::RULES_UPLOAD_REL;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException("No se pudo crear el directorio de reglamento: $dir");
        }
        $name  = bin2hex(random_bytes(16)) . '.pdf';
        $dest  = $dir . '/' . $name;
        $moved = is_uploaded_file($tmp) ? move_uploaded_file($tmp, $dest) : copy($tmp, $dest);
        if (!$moved) {
            throw new RuntimeException('No se pudo guardar el archivo PDF.');
        }
        @chmod($dest, 0644);
        return self::RULES_UPLOAD_REL . '/' . $name;
    }

    /** Elimina un PDF anterior ubicado dentro de public/uploads/rules/ (sin lanzar si ya no existe). */
    public function removeRulesPdfFile(?string $relPath): void
    {
        $safe = $this->safePath($relPath);
        if ($safe === null) {
            return;
        }
        $public  = $this->publicDir ?? dirname(__DIR__) . '/public';
        $dir     = realpath($public . '/' . self::RULES_UPLOAD_REL);
        $full    = realpath($public . '/' . $safe);
        if ($dir !== false && $full !== false && is_file($full) && str_starts_with($full, $dir . DIRECTORY_SEPARATOR)) {
            @unlink($full);
        }
    }

    /** Elimina el PDF actual del reglamento y limpia rules.pdf_path en site_config.json. */
    public function deleteRulesPdf(?string $actor = null): void
    {
        $current = $this->read();
        $this->removeRulesPdfFile($current['rules']['pdf_path'] ?? null);
        $this->mutate(static function (array $cfg): array {
            $cfg['rules']['pdf_path'] = null;
            return $cfg;
        }, $actor);
    }

    /**
     * Imágenes disponibles para el Layout de Cancha en public/uploads/layout/.
     *
     * @return list<string> rutas relativas a /public
     */
    public function listLayoutImages(): array
    {
        $public = $this->publicDir ?? dirname(__DIR__) . '/public';
        $files  = glob($public . '/' . self::LAYOUT_UPLOAD_REL . '/' . self::IMAGE_GLOB, GLOB_BRACE) ?: [];
        natsort($files);
        return array_values(array_map(
            static fn(string $f): string => self::LAYOUT_UPLOAD_REL . '/' . basename($f),
            $files
        ));
    }

    /** ¿La ruta es una imagen válida disponible en public/uploads/layout/? */
    public function isLayoutImage(string $path): bool
    {
        return in_array($path, $this->listLayoutImages(), true);
    }

    /**
     * Guarda una imagen de layout en public/uploads/layout/ (JPG, JPEG, PNG o WEBP, máx. 5 MB).
     *
     * @param array{name?:string,tmp_name?:string,error?:int,size?:int} $file
     */
    public function storeLayoutImage(array $file): string
    {
        return $this->storeValidatedImage($file, self::LAYOUT_UPLOAD_REL, 'La imagen del layout');
    }

    /** Elimina una imagen de public/uploads/layout/ y la quita de layout.images en site_config.json. */
    public function deleteLayoutImage(string $path, ?string $actor = null): void
    {
        $path = trim($path);
        if (!$this->isLayoutImage($path)) {
            throw new InvalidArgumentException('La imagen de layout indicada no existe o no se puede eliminar.');
        }
        $public = $this->publicDir ?? dirname(__DIR__) . '/public';
        $dir    = realpath($public . '/' . self::LAYOUT_UPLOAD_REL);
        $full   = realpath($public . '/' . $path);
        if ($dir === false || $full === false || !is_file($full) || !str_starts_with($full, $dir . DIRECTORY_SEPARATOR)) {
            throw new InvalidArgumentException('Ruta de imagen no permitida.');
        }
        if (!@unlink($full)) {
            throw new RuntimeException('No se pudo eliminar la imagen del layout.');
        }
        $this->mutate(static function (array $cfg) use ($path): array {
            $cfg['layout']['images'] = array_values(array_filter(
                (array) ($cfg['layout']['images'] ?? []),
                static fn(mixed $p): bool => is_string($p) && $p !== $path
            ));
            return $cfg;
        }, $actor);
    }

    /**
     * Guarda una imagen para la sección Información del Evento en public/uploads/event/ (máx. 5 MB).
     *
     * @param array{name?:string,tmp_name?:string,error?:int,size?:int} $file
     */
    public function storeEventImage(array $file): string
    {
        return $this->storeValidatedImage($file, self::EVENT_UPLOAD_REL, 'La imagen del evento');
    }

    /** Elimina una imagen anterior subida dentro de public/uploads/event/. */
    public function removeEventImageFile(?string $relPath): void
    {
        $safe = $this->safePath($relPath);
        if ($safe === null) {
            return;
        }
        $public = $this->publicDir ?? dirname(__DIR__) . '/public';
        $dir    = realpath($public . '/' . self::EVENT_UPLOAD_REL);
        $full   = realpath($public . '/' . $safe);
        if ($dir !== false && $full !== false && is_file($full) && str_starts_with($full, $dir . DIRECTORY_SEPARATOR)) {
            @unlink($full);
        }
    }

    /**
     * Guarda una imagen de Código QR de pago en public/uploads/qr/ (máx. 5 MB).
     *
     * @param array{name?:string,tmp_name?:string,error?:int,size?:int} $file
     */
    public function storeQrImage(array $file): string
    {
        return $this->storeValidatedImage($file, self::QR_UPLOAD_REL, 'La imagen del código QR');
    }

    /** Elimina una imagen anterior de QR ubicada dentro de public/uploads/qr/. */
    public function removeQrImageFile(?string $relPath): void
    {
        $safe = $this->safePath($relPath);
        if ($safe === null) {
            return;
        }
        $public = $this->publicDir ?? dirname(__DIR__) . '/public';
        $dir    = realpath($public . '/' . self::QR_UPLOAD_REL);
        $full   = realpath($public . '/' . $safe);
        if ($dir !== false && $full !== false && is_file($full) && str_starts_with($full, $dir . DIRECTORY_SEPARATOR)) {
            @unlink($full);
        }
    }

    /**
     * Guarda una imagen de comprobante de pago en public/uploads/receipts/ (JPG, JPEG, PNG o WEBP, máx. 5 MB).
     *
     * @param array{name?:string,tmp_name?:string,error?:int,size?:int} $file
     */
    public function storeReceiptImage(array $file): string
    {
        return $this->storeValidatedImage($file, self::RECEIPT_UPLOAD_REL, 'El comprobante de pago');
    }

    /** Elimina un comprobante ubicado dentro de public/uploads/receipts/. */
    public function removeReceiptFile(?string $relPath): void
    {
        $safe = $this->safePath($relPath);
        if ($safe === null) {
            return;
        }
        $public = $this->publicDir ?? dirname(__DIR__) . '/public';
        $dir    = realpath($public . '/' . self::RECEIPT_UPLOAD_REL);
        $full   = realpath($public . '/' . $safe);
        if ($dir !== false && $full !== false && is_file($full) && str_starts_with($full, $dir . DIRECTORY_SEPARATOR)) {
            @unlink($full);
        }
    }

    /**
     * Guarda el logo de un sponsor en public/uploads/sponsors/ (JPG, JPEG, PNG o WEBP, máx. 5 MB).
     *
     * @param array{name?:string,tmp_name?:string,error?:int,size?:int} $file
     */
    public function storeSponsorLogo(array $file): string
    {
        return $this->storeValidatedImage($file, self::SPONSORS_UPLOAD_REL, 'El logo del sponsor');
    }

    /** Elimina un logo de sponsor ubicado dentro de public/uploads/sponsors/. */
    public function removeSponsorLogoFile(?string $relPath): void
    {
        $safe = $this->safePath($relPath);
        if ($safe === null) {
            return;
        }
        $public = $this->publicDir ?? dirname(__DIR__) . '/public';
        $dir    = realpath($public . '/' . self::SPONSORS_UPLOAD_REL);
        $full   = realpath($public . '/' . $safe);
        if ($dir !== false && $full !== false && is_file($full) && str_starts_with($full, $dir . DIRECTORY_SEPARATOR)) {
            @unlink($full);
        }
    }

    /**
     * Devuelve los métodos de pago habilitados (`enabled === true`), verificando que el QR exista en disco si tiene imagen.
     *
     * @return array<string, array<string, mixed>>
     */
    public function enabledPaymentMethods(?array $cfg = null): array
    {
        $pm = is_array(($cfg ?? $this->read())['payment_methods'] ?? null)
            ? ($cfg ?? $this->read())['payment_methods']
            : [];
        $out = [];
        foreach (['savings_account', 'bre_b', 'qr_code'] as $key) {
            $m = is_array($pm[$key] ?? null) ? $pm[$key] : [];
            if (empty($m['enabled'])) {
                continue;
            }
            if ($key === 'qr_code') {
                $m['image_path'] = $this->publicFileExists($m['image_path'] ?? null) ? (string) $m['image_path'] : null;
            }
            $out[$key] = $m;
        }
        return $out;
    }

    /**
     * Guarda el logo del cliente/torneo en public/uploads/brand/ (JPG, JPEG, PNG o WEBP, máx. 5 MB).
     *
     * @param array{name?:string,tmp_name?:string,error?:int,size?:int} $file
     */
    public function storeBrandLogo(array $file): string
    {
        return $this->storeValidatedImage($file, self::BRAND_UPLOAD_REL, 'El logo del sitio');
    }

    /** Elimina un logo anterior ubicado dentro de public/uploads/brand/. */
    public function removeBrandLogoFile(?string $relPath): void
    {
        $safe = $this->safePath($relPath);
        if ($safe === null) {
            return;
        }
        $public = $this->publicDir ?? dirname(__DIR__) . '/public';
        $dir    = realpath($public . '/' . self::BRAND_UPLOAD_REL);
        $full   = realpath($public . '/' . $safe);
        if ($dir !== false && $full !== false && is_file($full) && str_starts_with($full, $dir . DIRECTORY_SEPARATOR)) {
            @unlink($full);
        }
    }

    /**
     * Guarda el favicon del sitio en public/uploads/brand/ (ICO, PNG, WEBP, JPG o JPEG, máx. 2 MB).
     *
     * @param array{name?:string,tmp_name?:string,error?:int,size?:int} $file
     */
    public function storeFavicon(array $file): string
    {
        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ($ext === 'ico') {
            $tmp  = $this->assertUploadOk($file, 2 * 1024 * 1024, 'El favicon');
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
            $hdr  = (string) file_get_contents($tmp, false, null, 0, 4);
            if (!in_array($mime, ['image/x-icon', 'image/vnd.microsoft.icon', 'application/octet-stream'], true) || $hdr !== "\x00\x00\x01\x00") {
                throw new InvalidArgumentException('El archivo no es un icono .ico válido.');
            }
            $dir = ($this->publicDir ?? dirname(__DIR__) . '/public') . '/' . self::BRAND_UPLOAD_REL;
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new RuntimeException("No se pudo crear el directorio de marca: $dir");
            }
            $name  = bin2hex(random_bytes(16)) . '.ico';
            $dest  = $dir . '/' . $name;
            $moved = is_uploaded_file($tmp) ? move_uploaded_file($tmp, $dest) : copy($tmp, $dest);
            if (!$moved) {
                throw new RuntimeException('No se pudo guardar el favicon.');
            }
            @chmod($dest, 0644);
            return self::BRAND_UPLOAD_REL . '/' . $name;
        }
        return $this->storeValidatedImage($file, self::BRAND_UPLOAD_REL, 'El favicon');
    }

    /**
     * Devuelve las categorías del torneo (todas o solo las activas).
     *
     * @return list<array{id:string,name:string,pricing_mode:string,fee_cop:int,max_teams:int,min_players:int,max_players:int,enabled:bool}>
     */
    public function categories(?array $cfg = null, bool $onlyEnabled = false): array
    {
        $list = ($cfg ?? $this->read())['categories'] ?? [];
        if (!$onlyEnabled) {
            return $list;
        }
        return array_values(array_filter($list, static fn(array $c): bool => !empty($c['enabled'])));
    }

    /** Busca una categoría por ID o devuelve null si no existe. */
    public function findCategory(string $id, ?array $cfg = null): ?array
    {
        foreach ($this->categories($cfg) as $cat) {
            if ($cat['id'] === $id) {
                return $cat;
            }
        }
        return null;
    }

    /** Devuelve la primera categoría activa (o la primera disponible como respaldo seguro). */
    public function defaultCategory(?array $cfg = null): array
    {
        $enabled = $this->categories($cfg, true);
        if ($enabled !== []) {
            return $enabled[0];
        }
        $all = $this->categories($cfg);
        return $all[0] ?? $this->defaults()['categories'][0];
    }

    /** Estructura completa por defecto. */
    public function defaults(): array
    {
        $ev = $this->eventDefaults;
        $images = $this->discoverImages();
        if ($images === []) {
            $images = [(string) ($ev['flyer'] ?? 'assets/img/flyer-copa-navidad.jpg')];
        }

        return [
            'hero' => [
                'badge'              => 'Monteperla Paintball Park te invita a la',
                'title'              => 'Copa de Navidad',
                'subtitle'           => '3 VS 3 - D500',
                'cta_primary_text'   => 'Inscríbete',
                'cta_secondary_text' => '',
                'images'             => $images,
                'active_image'       => $images[0],
            ],
            'event' => [
                'title_short'      => (string) ($ev['title_short'] ?? 'Copa Navidad 3 vs 3 • D-500'),
                'logo_path'        => (string) ($ev['logo'] ?? 'assets/img/pit-logo.png'),
                'favicon_path'     => null,
                'date_label'       => (string) ($ev['date_label'] ?? ''),
                'time_label'       => (string) ($ev['kickoff'] ?? ''),
                'venue_name'       => (string) ($ev['venue'] ?? ''),
                'venue_url'        => (string) ($ev['maps_url'] ?? ''),
                'fee_cop'          => (int) ($ev['fee'] ?? 0),
                'countdown_target' => (string) ($ev['start_iso'] ?? ''),
            ],
            'sections_visibility' => [
                'hero'       => true,
                'event_info' => true,
                'countdown'  => true,
                'teams_list' => true,
                'prizes'     => true,
                'sponsors'   => true,
                'rules_nav'  => true,
                'layout_nav' => true,
            ],
            'rules' => [
                'title'    => 'Reglamento Oficial',
                'pdf_path' => null,
            ],
            'layout' => [
                'title'  => 'Layout de Cancha',
                'images' => [],
            ],
            'payment_methods' => [
                'savings_account' => [
                    'enabled'        => false,
                    'label'          => 'Depósito en cuenta de ahorros',
                    'bank'           => '',
                    'account_type'   => 'Ahorros',
                    'account_number' => '',
                    'holder_name'    => '',
                    'holder_id'      => '',
                    'notes'          => '',
                ],
                'bre_b' => [
                    'enabled'     => false,
                    'label'       => 'Transferencia vía Bre-B',
                    'key_type'    => '',
                    'key_value'   => '',
                    'holder_name' => '',
                    'notes'       => '',
                ],
                'qr_code' => [
                    'enabled'     => false,
                    'label'       => 'Código QR',
                    'image_path'  => null,
                    'holder_name' => '',
                    'notes'       => '',
                ],
            ],
            'theme' => [
                'primary'        => '#cf2a30',
                'primary_dark'   => '#a81f24',
                'secondary'      => '#236ea4',
                'secondary_dark' => '#19527c',
            ],
            'event_info' => [
                'subtitle'        => 'Información del Torneo',
                'title'           => 'Copa Navidad',
                'title_highlight' => '3 vs 3 • D500',
                'description'     => '¡Llegó la navidad y con ella la oportunidad de despedir el año compitiendo en equipo! Monteperla Paintball Park te invita a participar en la Copa Navidad 3 vs 3 - D500, una jornada llena de adrenalina, compañerismo y mucha acción en nuestras canchas.',
                'highlights'      => [
                    ['label' => 'Formato de disparo', 'value' => 'D500 (2 pods + loader)'],
                    ['label' => 'Cantidad de juegos', 'value' => '8 juegos garantizados por equipo.'],
                    ['label' => 'Modalidad de disparo', 'value' => 'NXL'],
                    ['label' => 'Categoría', 'value' => 'Open (una sola categoría)'],
                ],
                'image'           => 'assets/img/img-players.png',
                'congresillo'     => (string) ($ev['congresillo'] ?? '7:30 AM'),
                'city'            => (string) ($ev['city'] ?? 'Bogotá, Colombia'),
                'card_date_note'  => "Modalidad 3 vs 3 • D-500\nCupos limitados.",
            ],
            'sponsors' => [
                ['id' => 'sp_mp', 'name' => 'Mercado Paintball',    'logo' => 'assets/img/partners/partner-mp.png', 'url' => 'https://mercadopaintball.com/'],
                ['id' => 'sp_ap', 'name' => 'Accesorios Paintball', 'logo' => 'assets/img/partners/partner-ap.png', 'url' => 'https://instagram.com/accesorios.paintball/'],
                ['id' => 'sp_hm', 'name' => 'Hormesis',             'logo' => 'assets/img/partners/partner-hm.png', 'url' => 'https://hormesisattire.com/'],
                ['id' => 'sp_hk', 'name' => 'HK Army',              'logo' => 'assets/img/partners/partner-hk.png', 'url' => 'https://www.hkarmy.com/'],
            ],
            'categories' => [
                [
                    'id'           => 'cat_default',
                    'name'         => trim((string) ($ev['category'] ?? 'D-500')) !== '' ? (string) ($ev['category'] ?? 'D-500') : 'General',
                    'pricing_mode' => 'per_team',
                    'fee_cop'      => max(1000, (int) ($ev['fee'] ?? 360000)),
                    'max_teams'    => max(1, (int) ($ev['max_teams'] ?? 16)),
                    'min_players'  => 3,
                    'max_players'  => 5,
                    'enabled'      => true,
                    'show_spots'   => true,
                ],
            ],
            'updated_at' => null,
            'updated_by_email' => '',
        ];
    }

    /**
     * Esquema único: completa faltantes con defaults, fuerza tipos y descarta claves desconocidas.
     */
    public function normalize(array $in): array
    {
        $d = $this->defaults();
        $str = static fn(mixed $v, string $def): string => is_scalar($v) ? trim((string) $v) : $def;
        $strOrDefault = static fn(mixed $v, string $def): string =>
            is_scalar($v) && trim((string) $v) !== '' ? trim((string) $v) : $def;
        $bool = static fn(mixed $v, bool $def): bool =>
            is_bool($v) ? $v : (is_scalar($v) ? (filter_var($v, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? $def) : $def);
        $path = fn(mixed $v): ?string => $this->safePath($v);
        $paths = function (mixed $v, array $fallback, int $max) use ($path): array {
            $out = [];
            foreach (is_array($v) ? $v : [] as $p) {
                $p = $path($p);
                if ($p !== null && !in_array($p, $out, true)) {
                    $out[] = $p;
                }
            }
            $out = array_slice($out, 0, $max);
            return $out === [] ? $fallback : $out;
        };

        $h = is_array($in['hero'] ?? null) ? $in['hero'] : [];
        $images = $paths($h['images'] ?? null, $d['hero']['images'], 50);
        $active = $path($h['active_image'] ?? null);
        $hero = [
            'badge'              => $str($h['badge'] ?? null, $d['hero']['badge']),
            'title'              => $strOrDefault($h['title'] ?? null, $d['hero']['title']),
            'subtitle'           => $str($h['subtitle'] ?? null, $d['hero']['subtitle']),
            'cta_primary_text'   => $strOrDefault($h['cta_primary_text'] ?? null, $d['hero']['cta_primary_text']),
            'cta_secondary_text' => $str($h['cta_secondary_text'] ?? null, $d['hero']['cta_secondary_text']),
            'images'             => $images,
            'active_image'       => ($active !== null && in_array($active, $images, true)) ? $active : $images[0],
        ];

        $e = is_array($in['event'] ?? null) ? $in['event'] : [];
        $fee = $e['fee_cop'] ?? null;
        $fee = is_numeric($fee) ? (int) $fee : $d['event']['fee_cop'];
        $event = [
            'title_short'      => $strOrDefault($e['title_short'] ?? null, $d['event']['title_short']),
            'logo_path'        => $path($e['logo_path'] ?? null) ?? $d['event']['logo_path'],
            'favicon_path'     => $path($e['favicon_path'] ?? null),
            'date_label'       => $strOrDefault($e['date_label'] ?? null, $d['event']['date_label']),
            'time_label'       => $strOrDefault($e['time_label'] ?? null, $d['event']['time_label']),
            'venue_name'       => $strOrDefault($e['venue_name'] ?? null, $d['event']['venue_name']),
            'venue_url'        => $this->safeUrl($e['venue_url'] ?? null, $d['event']['venue_url']),
            'fee_cop'          => max(0, $fee),
            'countdown_target' => $this->validDate($e['countdown_target'] ?? null) ?? $d['event']['countdown_target'],
        ];

        $v = is_array($in['sections_visibility'] ?? null) ? $in['sections_visibility'] : [];
        $vis = [];
        foreach ($d['sections_visibility'] as $k => $def) {
            $vis[$k] = $bool($v[$k] ?? null, $def);
        }

        $r = is_array($in['rules'] ?? null) ? $in['rules'] : [];
        $rules = [
            'title'    => $strOrDefault($r['title'] ?? null, $d['rules']['title']),
            'pdf_path' => $path($r['pdf_path'] ?? null),
        ];

        $l = is_array($in['layout'] ?? null) ? $in['layout'] : [];
        $layout = [
            'title'  => $strOrDefault($l['title'] ?? null, $d['layout']['title']),
            'images' => $paths($l['images'] ?? null, $d['layout']['images'], 4),
        ];

        $pm = is_array($in['payment_methods'] ?? null) ? $in['payment_methods'] : [];
        $payments = [];
        foreach ($d['payment_methods'] as $method => $fields) {
            $src = is_array($pm[$method] ?? null) ? $pm[$method] : [];
            $row = [];
            foreach ($fields as $k => $def) {
                $row[$k] = match (true) {
                    $k === 'enabled'    => $bool($src[$k] ?? null, $def),
                    $k === 'image_path' => $path($src[$k] ?? null),
                    $k === 'label', $k === 'account_type' => $strOrDefault($src[$k] ?? null, (string) $def),
                    default             => $str($src[$k] ?? null, (string) $def),
                };
            }
            $payments[$method] = $row;
        }

        $th = is_array($in['theme'] ?? null) ? $in['theme'] : [];
        $theme = [];
        foreach ($d['theme'] as $k => $def) {
            $theme[$k] = $this->safeHexColor($th[$k] ?? null, $def);
        }

        $ei = is_array($in['event_info'] ?? null) ? $in['event_info'] : [];
        $highlights = [];
        if (array_key_exists('highlights', $ei) && is_array($ei['highlights'])) {
            foreach (array_slice($ei['highlights'], 0, 12) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $lbl = $str($row['label'] ?? null, '');
                $val = $str($row['value'] ?? null, '');
                if ($lbl !== '' || $val !== '') {
                    $highlights[] = ['label' => $lbl, 'value' => $val];
                }
            }
        } else {
            $highlights = $d['event_info']['highlights'];
        }
        $eiImg = $path($ei['image'] ?? null) ?? $d['event_info']['image'];
        $eventInfo = [
            'subtitle'        => $strOrDefault($ei['subtitle'] ?? null, $d['event_info']['subtitle']),
            'title'           => $strOrDefault($ei['title'] ?? null, $d['event_info']['title']),
            'title_highlight' => $str($ei['title_highlight'] ?? null, $d['event_info']['title_highlight']),
            'description'     => $str($ei['description'] ?? null, $d['event_info']['description']),
            'highlights'      => $highlights,
            'image'           => $eiImg,
            'congresillo'     => $strOrDefault($ei['congresillo'] ?? null, $d['event_info']['congresillo']),
            'city'            => $strOrDefault($ei['city'] ?? null, $d['event_info']['city']),
            'card_date_note'  => is_scalar($ei['card_date_note'] ?? null) ? trim((string) $ei['card_date_note']) : $d['event_info']['card_date_note'],
        ];

        $sponsors = [];
        if (array_key_exists('sponsors', $in) && is_array($in['sponsors'])) {
            foreach (array_slice($in['sponsors'], 0, 24) as $idx => $sp) {
                if (!is_array($sp)) {
                    continue;
                }
                $name = $str($sp['name'] ?? null, '');
                if ($name === '') {
                    continue;
                }
                $sid = $str($sp['id'] ?? null, '');
                if ($sid === '' || !preg_match('/^[a-zA-Z0-9_-]{2,40}$/', $sid)) {
                    $sid = 'sp_' . substr(md5($name . '|' . $idx), 0, 8);
                }
                $sponsors[] = [
                    'id'   => $sid,
                    'name' => $name,
                    'logo' => $path($sp['logo'] ?? null) ?? '',
                    'url'  => $this->safeUrl($sp['url'] ?? null, ''),
                ];
            }
        } else {
            $sponsors = $d['sponsors'];
        }

        $categories = [];
        if (array_key_exists('categories', $in) && is_array($in['categories'])) {
            $seenIds = [];
            foreach (array_slice($in['categories'], 0, 20) as $idx => $cat) {
                if (!is_array($cat)) {
                    continue;
                }
                $name = $str($cat['name'] ?? null, '');
                if ($name === '') {
                    continue;
                }
                $cid = $str($cat['id'] ?? null, '');
                if ($cid === '' || !preg_match('/^[a-zA-Z0-9_-]{2,40}$/', $cid) || isset($seenIds[$cid])) {
                    $cid = 'cat_' . substr(md5($name . '|' . $idx), 0, 8);
                }
                $seenIds[$cid] = true;
                $mode = ($cat['pricing_mode'] ?? '') === 'per_player' ? 'per_player' : 'per_team';
                $minP = is_numeric($cat['min_players'] ?? null) ? max(1, min(30, (int) $cat['min_players'])) : 3;
                $maxP = is_numeric($cat['max_players'] ?? null) ? max($minP, min(30, (int) $cat['max_players'])) : max($minP, 5);
                $categories[] = [
                    'id'           => $cid,
                    'name'         => $name,
                    'pricing_mode' => $mode,
                    'fee_cop'      => is_numeric($cat['fee_cop'] ?? null) ? max(1000, min(10000000, (int) $cat['fee_cop'])) : $d['categories'][0]['fee_cop'],
                    'max_teams'    => is_numeric($cat['max_teams'] ?? null) ? max(1, min(500, (int) $cat['max_teams'])) : 16,
                    'min_players'  => $minP,
                    'max_players'  => $maxP,
                    'enabled'      => $bool($cat['enabled'] ?? null, true),
                    'show_spots'   => $bool($cat['show_spots'] ?? null, true),
                ];
            }
        }
        if ($categories === []) {
            $categories = $d['categories'];
        }

        $upd = $in['updated_at'] ?? null;
        return [
            'hero'                => $hero,
            'event'               => $event,
            'sections_visibility' => $vis,
            'rules'               => $rules,
            'layout'              => $layout,
            'payment_methods'     => $payments,
            'theme'               => $theme,
            'event_info'          => $eventInfo,
            'sponsors'            => $sponsors,
            'categories'          => $categories,
            'updated_at'          => is_string($upd) && $upd !== '' ? $upd : null,
            'updated_by_email'    => is_string($in['updated_by_email'] ?? null) ? mb_strtolower(trim($in['updated_by_email']), 'UTF-8') : '',
        ];
    }

    /** Color hexadecimal #RRGGBB válido o valor por defecto. */
    private function safeHexColor(mixed $v, string $default): string
    {
        $v = is_string($v) ? strtolower(trim($v)) : '';
        return preg_match('/^#[0-9a-f]{6}$/', $v) ? $v : $default;
    }

    /** Ruta relativa segura dentro de /public (sin esquemas, sin "..", sin caracteres raros). */
    private function safePath(mixed $v): ?string
    {
        if (!is_string($v)) {
            return null;
        }
        $v = trim($v);
        if ($v === '' || str_contains($v, '..') || str_starts_with($v, '/') || !preg_match('#^[\p{L}\p{N}_\-./ ]+$#u', $v)) {
            return null;
        }
        return $v;
    }

    /** Solo http(s). */
    private function safeUrl(mixed $v, string $default): string
    {
        $v = is_string($v) ? trim($v) : '';
        return preg_match('#^https?://\S+$#i', $v) ? $v : $default;
    }

    /** Fecha ISO 8601 válida o null. */
    private function validDate(mixed $v): ?string
    {
        if (!is_string($v) || trim($v) === '') {
            return null;
        }
        try {
            new DateTimeImmutable(trim($v));
            return trim($v);
        } catch (Exception) {
            return null;
        }
    }
}
