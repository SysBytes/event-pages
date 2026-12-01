<?php
declare(strict_types=1);

// Front-controller ligero: si el servidor (Nginx/Herd/Valet/Caddy) envía /manager a index.php, despacha admin.php.
$reqPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (preg_match('#^/manager/$#i', $reqPath) && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
	header('Location: /manager', true, 302);
	exit;
}
if (preg_match('#^/manager/?$#i', $reqPath)) {
	require __DIR__ . '/admin.php';
	exit;
}

require_once dirname(__DIR__) . '/src/helpers.php';

$ev       = config('event');
$prizes   = config('prizes');
$sponsors = config('sponsors');
$teams    = storage()->all();          // Lectura vía JsonStorage
$catGroups = categories_for_teams_list($teams);
$sum      = team_summary($teams);
$free     = max(0, $sum['max'] - $sum['total']);
$fee      = money($ev['fee']);
$partials = dirname(__DIR__) . '/partials';
$csrf     = csrf_token();                // Inicia sesión (antes de enviar salida)

$site     = site_config();               // storage/site_config.json (con valores por defecto seguros)
$siteStore = site_config_storage();
$hero     = $site['hero'];
$vis      = $site['sections_visibility'];
$rulesPdf = $siteStore->publicFileExists($site['rules']['pdf_path'] ?? null) ? (string) $site['rules']['pdf_path'] : null;
$layoutImages = array_values(array_filter(
	(array) ($site['layout']['images'] ?? []),
	static fn(mixed $p): bool => is_string($p) && $siteStore->publicFileExists($p)
));
$enabledPayments = $siteStore->enabledPaymentMethods($site);
$allCategories     = $siteStore->categories($site);
$enabledCategories = $siteStore->categories($site, true);
$heroImages = $hero['images'] ?: [$ev['flyer']];
$active     = $hero['active_image'] ?: $heroImages[0];
// La imagen activa va primero; si hay más de una, el hero es un slideshow.
$heroImages = array_values(array_unique(array_merge([$active], $heroImages)));
$heroSlides = array_map(static fn(string $f): array => ['src' => $f], $heroImages);
$heroIsSlideshow = count($heroSlides) > 1;

// Metadatos SEO, Open Graph, Twitter Card y JSON-LD (dinámicos según torneo y categorías)
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
	|| (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
	|| ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);
$host = preg_replace('/[^a-zA-Z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'bogotapaintball.com')) ?: 'bogotapaintball.com';
$baseUrl      = ($isHttps ? 'https' : 'http') . '://' . $host;
$canonicalUrl = $baseUrl . '/';
$ogImageUrl   = $baseUrl . '/assets/img/og-bogota_paintball.jpg';
$seoTitle     = $ev['title_short'] . ' • ' . $ev['venue'];
$seoCats      = !empty($enabledCategories) ? $enabledCategories : $allCategories;
$catSummaryParts = [];
$catKeywordParts = [];
$seoOffers       = [];
foreach ($seoCats as $sc) {
	$scName = (string) ($sc['name'] ?? '');
	$scFee  = (int) ($sc['fee_cop'] ?? 0);
	$scMode = mb_strtolower(pricing_mode_label((string) ($sc['pricing_mode'] ?? 'per_team')), 'UTF-8');
	if ($scName !== '') {
		$catSummaryParts[] = $scName . ' (' . money($scFee) . ' ' . $scMode . ')';
		$catKeywordParts[] = $scName;
	}
	$seoOffers[] = [
		'@type'         => 'Offer',
		'name'          => 'Inscripción ' . ($scName !== '' ? $scName : 'Torneo') . ' (' . $scMode . ')',
		'price'         => $scFee,
		'priceCurrency' => 'COP',
		'availability'  => !empty($sc['enabled']) ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut',
		'url'           => $canonicalUrl . '#equipos',
	];
}
$seoDesc = $ev['title_short'] . ' — ' . $ev['date_label'] . ' en ' . $ev['venue'] . ', ' . $ev['city'] . '.';
if ($catSummaryParts !== []) {
	$seoDesc .= ' Categorías: ' . implode(', ', $catSummaryParts) . '. Inscribe tu equipo en línea.';
} else {
	$seoDesc .= ' Inscripción ' . $fee . ' COP. Inscribe tu equipo en línea.';
}
$seoKeywords = implode(', ', array_filter(array_unique(array_merge(
	['paintball', 'torneo de paintball', 'Bogotá', $ev['title_short'], $ev['venue'], $ev['city']],
	$catKeywordParts
))));
$seoThemeColor = (string) ($site['theme']['primary_color'] ?? '#cf2a30');
$seoStartDate  = (string) (($site['event']['countdown_target'] ?? '') !== '' ? $site['event']['countdown_target'] : ($ev['start_iso'] ?? ''));
$seoJsonLd = [
	'@context'            => 'https://schema.org',
	'@type'               => 'SportsEvent',
	'name'                => $ev['title_short'],
	'description'         => $seoDesc,
	'startDate'           => $seoStartDate,
	'eventStatus'         => 'https://schema.org/EventScheduled',
	'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
	'url'                 => $canonicalUrl,
	'image'               => [$ogImageUrl],
	'location'            => [
		'@type'   => 'Place',
		'name'    => $ev['venue'],
		'address' => [
			'@type'           => 'PostalAddress',
			'addressLocality' => $ev['city'],
			'addressCountry'  => 'CO',
		],
	],
	'offers'              => $seoOffers,
];
?>
<!DOCTYPE html>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= e($seoTitle) ?></title>
	<meta name="description" content="<?= e($seoDesc) ?>">
	<meta name="keywords" content="<?= e($seoKeywords) ?>">
	<meta name="robots" content="index, follow, max-image-preview:large">
	<meta name="theme-color" content="<?= e($seoThemeColor) ?>">
	<link rel="canonical" href="<?= e($canonicalUrl) ?>">

	<!-- Open Graph / Facebook / WhatsApp -->
	<meta property="og:type" content="website">
	<meta property="og:locale" content="es_CO">
	<meta property="og:site_name" content="<?= e($ev['title_short']) ?>">
	<meta property="og:title" content="<?= e($seoTitle) ?>">
	<meta property="og:description" content="<?= e($seoDesc) ?>">
	<meta property="og:url" content="<?= e($canonicalUrl) ?>">
	<meta property="og:image" content="<?= e($ogImageUrl) ?>">
	<?php if ($isHttps): ?>
		<meta property="og:image:secure_url" content="<?= e($ogImageUrl) ?>">
	<?php endif; ?>
	<meta property="og:image:type" content="image/jpeg">
	<meta property="og:image:width" content="1200">
	<meta property="og:image:height" content="630">
	<meta property="og:image:alt" content="<?= e($seoTitle) ?>">

	<!-- Twitter / X Card -->
	<meta name="twitter:card" content="summary_large_image">
	<meta name="twitter:title" content="<?= e($seoTitle) ?>">
	<meta name="twitter:description" content="<?= e($seoDesc) ?>">
	<meta name="twitter:image" content="<?= e($ogImageUrl) ?>">
	<meta name="twitter:image:alt" content="<?= e($seoTitle) ?>">

	<meta name="csrf-token" content="<?= e($csrf) ?>">
	<?php
		$faviconHref = (string) ($ev['favicon'] ?? $ev['logo']);
		$faviconMime = match (strtolower(pathinfo($faviconHref, PATHINFO_EXTENSION))) {
			'ico'          => 'image/x-icon',
			'webp'         => 'image/webp',
			'jpg', 'jpeg'  => 'image/jpeg',
			default        => 'image/png',
		};
	?>
	<link rel="icon" type="<?= e($faviconMime) ?>" href="<?= e($faviconHref) ?>">
	<link rel="apple-touch-icon" href="<?= e($faviconHref) ?>">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Kaushan+Script&family=Montserrat:wght@400;500;600;700;800&family=Oswald:wght@500;600;700&display=swap">
	<link rel="stylesheet" href="assets/css/plugins.css">
	<link rel="stylesheet" href="assets/css/main.css?v=<?= (int) @filemtime(__DIR__ . '/assets/css/main.css') ?>">
	<link rel="stylesheet" href="assets/css/style.css?v=<?= (int) @filemtime(__DIR__ . '/assets/css/style.css') ?>">
	<?= theme_css_vars($site) ?>
	<script type="application/ld+json"><?= json_encode($seoJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
	<!-- Google Analytics / Tag Manager -->
	<script async src="https://www.googletagmanager.com/gtm.js?id=GTM-PJVPJ4WC"></script>
	<script>
		window.dataLayer = window.dataLayer || [];
		function gtag(){dataLayer.push(arguments);}
		gtag('js', new Date());
	</script>
</head>

<body>
	<!-- Preloader -->
	<div class="preloader-bg"></div>
	<div id="preloader">
		<div id="preloader-status">
			<div class="preloader-position loader"> <span></span> </div>
		</div>
	</div>

	<!-- Progress scroll totop -->
	<div class="progress-wrap cursor-pointer">
		<svg class="progress-circle svg-content" width="100%" height="100%" viewBox="-1 -1 102 102">
			<path d="M50,1 a49,49 0 0,1 0,98 a49,49 0 0,1 0,-98" />
		</svg>
	</div>

	<?php include $partials . '/navbar.php'; ?>
	<?php if (!empty($vis['hero'])) include $partials . '/hero.php'; ?>
	<?php if (!empty($vis['event_info'])) include $partials . '/evento.php'; ?>
	<?php if (!empty($vis['countdown'])) include $partials . '/countdown.php'; ?>
	<?php if (!empty($vis['teams_list'])) include $partials . '/equipos.php'; ?>
	<?php if (!empty($vis['prizes'])) include $partials . '/premiacion.php'; ?>
	<?php if (!empty($vis['sponsors']) && $sponsors !== []) include $partials . '/sponsors.php'; ?>
	<?php include $partials . '/footer.php'; ?>
	<?php include $partials . '/team_modals.php'; ?>
	<?php include $partials . '/site_modals.php'; ?>

	<script>window.COPA = { fee: <?= (int) $ev['fee'] ?> };</script>
	<script src="assets/js/jquery-3.6.3.min.js"></script>
	<script src="assets/js/jquery-migrate-3.0.0.min.js"></script>
	<script src="assets/js/modernizr-2.6.2.min.js"></script>
	<script src="assets/js/imagesloaded.pkgd.min.js"></script>
	<script src="assets/js/jquery.isotope.v3.0.2.js"></script>
	<script src="assets/js/popper.min.js"></script>
	<script src="assets/js/bootstrap.min.js"></script>
	<script src="assets/js/scrollIt.min.js"></script>
	<script src="assets/js/jquery.waypoints.min.js"></script>
	<script src="assets/js/owl.carousel.min.js"></script>
	<script src="assets/js/jquery.stellar.min.js"></script>
	<script src="assets/js/jquery.magnific-popup.js"></script>
	<script src="assets/js/YouTubePopUp.js"></script>
	<script src="assets/js/smooth-scroll.min.js"></script>
	<script src="assets/js/vegas.slider.min.js"></script>
	<script src="assets/js/custom.js"></script>
	<script>
		$(document).ready(function () {
			if (!$('#kenburnsSliderContainer').length || !<?= $heroIsSlideshow ? 'true' : 'false' ?>) return;
			$('#kenburnsSliderContainer').vegas({
				slides: <?= json_encode($heroSlides, JSON_UNESCAPED_SLASHES) ?>,
				overlay: true,
				transition: 'fade2',
				animation: 'kenburnsUpRight',
				transitionDuration: 1000,
				delay: 10000,
				animationDuration: 20000
			});
		});
	</script>
	<script id="siteCategoriesData" type="application/json"><?= json_encode($allCategories, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
	<script src="assets/js/app.js?v=<?= (int) @filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
</body>

</html>
