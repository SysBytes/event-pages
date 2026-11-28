<?php
declare(strict_types=1);

/**
 * Configuración central de Copa Navidad.
 * Edita aquí textos, montos, premios, sponsors y galería.
 */

$envVal = static fn(string $k, string $default = ''): string => function_exists('env') ? (string) (env($k, $default) ?? $default) : $default;
$feeCop = max(1000, (int) $envVal('TOURNAMENT_FEE_COP', '360000'));
$wompiEnv = strtolower($envVal('WOMPI_ENV', 'sandbox')) === 'production' ? 'production' : 'sandbox';

return [
    'event' => [
        'name' => 'Copa Navidad 3 VS 3',
        'category' => 'D-500',
        'date_label' => 'Domingo 16 de Diciembre, 2026',
        'date_short' => 'Domingo 16 Dic, 2026',
        'title_short' => 'Copa Navidad 3 vs 3 • D-500',
        // Textos editoriales (hero y evento)
        'tagline' => 'Tres jugadores, una sola cancha y la copa de fin de año en juego. Arma tu equipo y compite en la categoría D-500 de Monteperla Paintball Park.',
        'event_intro' => 'Un domingo completo de paintball competitivo: congresillo, partidos 3 vs 3 y premiación en las canchas de Monteperla.',
        // Logo y flyer (rutas relativas a /public)
        'logo' => 'assets/img/pit-logo.png',
        'favicon' => 'assets/img/favicon-pit.png',
        'flyer' => 'assets/img/flyer-copa-navidad.jpg',
        'start_iso' => '2026-12-13T08:00:00-05:00',
        'congresillo' => '7:30 AM',
        'kickoff' => '8:00 AM',
        'venue' => 'Monteperla Paintball Park',
        'city' => 'Bogotá, Colombia',
        // Ajusta con el enlace exacto de Google Maps del parque.
        'maps_url' => 'https://www.google.com/maps/search/?api=1&query=Monteperla+Paintball+Park+Bogot%C3%A1',
        'fee' => $feeCop,
        'currency' => 'pesos',
        'max_teams' => 16,
    ],

    // Pasarela de pagos Wompi (monto calculado siempre en servidor en centavos).
    'wompi' => [
        'env' => $wompiEnv,
        'public_key' => $envVal('WOMPI_PUBLIC_KEY'),
        'integrity_secret' => $envVal('WOMPI_INTEGRITY_SECRET'),
        'events_secret' => $envVal('WOMPI_EVENTS_SECRET'),
        'currency' => 'COP',
        'amount_in_cents' => $feeCop * 100,
        'api_base' => $wompiEnv === 'production' ? 'https://production.wompi.co/v1' : 'https://sandbox.wompi.co/v1',
        'widget_js' => 'https://checkout.wompi.co/widget.js',
    ],

    // Ruta de almacenamiento (fuera de /public).
    'storage_path' => dirname(__DIR__) . '/storage/teams.json',
    'site_config_path' => dirname(__DIR__) . '/storage/site_config.json',

    // Premiación: edita textos y montos libremente.
    'prizes' => [
        // 'amount' = monto/premio principal (ajústalo); 'prize' = descripción.
        1 => ['title' => 'Campeón', 'place' => '1er Lugar', 'prize' => 'Trofeo Copa Navidad, medallas para todo el equipo y premio en efectivo o artículos de paintball.', 'amount' => '$ 600.000', 'products' => '3 Headbands Hormesis'],
        2 => ['title' => 'Subcampeón', 'place' => '2do Lugar', 'prize' => 'Medallas para todo el equipo y premio en efectivo o artículos de paintball.', 'amount' => '$ 400.000', 'products' => '3 Caretas HK KLR'],
        3 => ['title' => 'Tercer Lugar', 'place' => '3er Lugar', 'prize' => 'Medallas para todo el equipo y premio en efectivo o artículos de paintball.', 'amount' => '$ 200.000', 'products' => '3 Kits HK Headband + Barrel Condom'],
    ],

    // Sponsors: agrega o quita filas. 'logo' relativo a /public (vacío = muestra el nombre).
    'sponsors' => [
        ['name' => 'Mercado Paintball', 'logo' => 'assets/img/partners/partner-mp.png', 'url' => 'https://mercadopaintball.com/'],
        ['name' => 'Accesorios Paintball', 'logo' => 'assets/img/partners/partner-ap.png', 'url' => 'https://instagram.com/accesorios.paintball/'],
        ['name' => 'Hormesis', 'logo' => 'assets/img/partners/partner-hm.png', 'url' => 'https://hormesisattire.com/'],
        ['name' => 'HK Army', 'logo' => 'assets/img/partners/partner-hk.png', 'url' => 'https://www.hkarmy.com/'],
    ],

    // La galería vive en una página aparte (se habilita N días después del evento).
    'gallery_url' => 'galeria.php',
    'gallery_delay_days' => 3,

    'admin_url' => 'manager',
];
