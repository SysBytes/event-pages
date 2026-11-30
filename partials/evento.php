<?php
$ei = is_array($site['event_info'] ?? null) ? $site['event_info'] : [];
$eiSubtitle   = (string) ($ei['subtitle'] ?? 'Información del Torneo');
$eiTitle      = (string) ($ei['title'] ?? 'Copa Navidad');
$eiHighlight  = (string) ($ei['title_highlight'] ?? '3 vs 3 • D500');
$eiDesc       = (string) ($ei['description'] ?? '');
$eiHighlights = is_array($ei['highlights'] ?? null) ? $ei['highlights'] : [];
$eiImage      = (string) ($ei['image'] ?? 'assets/img/img-players.png');
if (!isset($siteStore) || !$siteStore->publicFileExists($eiImage)) {
	$eiImage = 'assets/img/img-players.png';
}
$eiCongresillo = (string) ($ei['congresillo'] ?? $ev['congresillo']);
$eiCity        = (string) ($ei['city'] ?? $ev['city']);
$eiDateNote    = (string) ($ei['card_date_note'] ?? "Modalidad 3 vs 3 • D-500\nCupos limitados.");
?>
<!-- Información del Evento -->
<div class="about1 section-padding pb-5" id="evento" data-scroll-index="1">
	<div class="container">
		<div class="row align-items-center">
			<div class="col-lg-6 col-md-12 mb-30 animate-box" data-animate-effect="fadeInUp">
				<div class="section-subtitle">
					<i class="fa-solid fa-crosshairs me-2"></i> <?= e($eiSubtitle) ?>
				</div>
				<div class="section-title"><?= e($eiTitle) ?><?php if ($eiHighlight !== ''): ?> <br><span><?= e($eiHighlight) ?></span><?php endif; ?></div>
				<?php if ($eiDesc !== ''): ?>
					<p><?= nl2br(e($eiDesc)) ?></p>
				<?php endif; ?>
				<ul class="page-list list-unstyled mb-30">
					<?php foreach ($eiHighlights as $item):
						$lbl = trim((string) ($item['label'] ?? ''));
						$val = trim((string) ($item['value'] ?? ''));
						if ($lbl === '' && $val === '') continue;
					?>
						<li>
							<div class="page-list-icon"> <span class="ti-check"></span> </div>
							<div class="page-list-text">
								<p><?php if ($lbl !== ''): ?><strong><?= e($lbl) ?>:</strong> <?php endif; ?><?= e($val) ?></p>
							</div>
						</li>
					<?php endforeach; ?>
					<?php
					$eiCats = !empty($enabledCategories) ? $enabledCategories : ($allCategories ?? []);
					if ($eiCats !== []):
					?>
						<li class="align-items-start">
							<div class="page-list-icon"> <span class="ti-check"></span> </div>
							<div class="page-list-text">
								<p class="mb-1"><strong>Inscripción:</strong></p>
								<div class="ps-3">
									<?php foreach ($eiCats as $eCat):
										$eCatName  = (string) ($eCat['name'] ?? '');
										$eCatFee   = money((int) ($eCat['fee_cop'] ?? 0));
										$eCatMode  = mb_strtolower(pricing_mode_label((string) ($eCat['pricing_mode'] ?? 'per_team')), 'UTF-8');
										$eCatSpots = !empty($eCat['show_spots']);
										$eCatMax   = (int) ($eCat['max_teams'] ?? 0);
									?>
										<p class="mb-1">- <strong><?= e($eCatName) ?></strong> <?= e($eCatFee) ?> COP <?= e($eCatMode) ?><?php if ($eCatSpots && $eCatMax > 0): ?> (Máx. <?= $eCatMax ?> equipos)<?php endif; ?></p>
									<?php endforeach; ?>
								</div>
							</div>
						</li>
					<?php else: ?>
						<li>
							<div class="page-list-icon"> <span class="ti-check"></span> </div>
							<div class="page-list-text">
								<p><strong>Inscripción:</strong> <?= e($fee) ?> <?= e($ev['currency']) ?> por equipo (Máx. <?= (int) $ev['max_teams'] ?> equipos)</p>
							</div>
						</li>
					<?php endif; ?>
				</ul>
				<a href="<?= e($ev['maps_url']) ?>" target="_blank" rel="noopener" class="button-2 text-white ">Cómo llegar en Maps<span></span></a>
			</div>
			<div class="col-lg-5 offset-lg-1 col-md-12 animate-box" data-animate-effect="fadeInUp">
				<div class="item">
					<img src="<?= e($eiImage) ?>" class="img-fluid cn-flyer-img" alt="<?= e($eiTitle) ?>">
				</div>
			</div>
		</div>
	</div>
</div>

<!-- Resumen de Datos Clave -->
<section class="services-box mb-90">
	<div class="container">
		<div class="row">
			<div class="col-lg-4 col-md-12 animate-box" data-animate-effect="fadeInUp">
				<div class="item">
					<i class="icon fa-regular fa-calendar-days"></i>
					<div class="cont">
						<h5><?= e($ev['date_short']) ?></h5>
						<p><?= nl2br(e($eiDateNote)) ?></p>
					</div>
				</div>
			</div>
			<div class="col-lg-4 col-md-12 animate-box" data-animate-effect="fadeInUp">
				<div class="item">
					<i class="icon fa-regular fa-clock"></i>
					<div class="cont">
						<h5>Horarios Oficiales</h5>
						<p><?= e($eiCongresillo) ?> Reunión de capitanes <br><?= e($ev['kickoff']) ?> Primer GO!</p>
					</div>
				</div>
			</div>
			<div class="col-lg-4 col-md-12 animate-box" data-animate-effect="fadeInUp">
				<div class="item">
					<i class="icon fa-solid fa-location-dot"></i>
					<div class="cont">
						<h5><?= e($ev['venue']) ?></h5>
						<p><?= e($eiCity) ?> <br><a href="<?= e($ev['maps_url']) ?>" target="_blank" rel="noopener" class="text-decoration-underline">Abrir en Google Maps</a></p>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>
