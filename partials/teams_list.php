<?php
$catGroups ??= categories_for_teams_list($teams);
$multiCat  = count($catGroups) > 1;

$renderCategoryTeams = static function (array $cat): void {
	$catTeams = $cat['teams'];
	$catFee   = (string) $cat['fee_fmt'];
	$catMode  = (string) $cat['pricing_mode'];
	$catName  = (string) $cat['name'];
	$total    = (int) $cat['total'];
	$conf     = (int) $cat['confirmed'];
	$freeCat  = (int) $cat['free'];
	$maxCat   = (int) $cat['max_teams'];
	?>
	<?php if ($catTeams === []): ?>
		<div class="item">
			<div class="row align-items-center">
				<div class="col-12 text-center py-3">
					<p class="mb-0 text-muted">Aún no hay equipos inscritos en esta categoría. ¡Inscribe el tuyo y asegura tu cupo!</p>
				</div>
			</div>
		</div>
	<?php else: ?>
		<?php foreach ($catTeams as $i => $t):
			$st = (string) ($t['status'] ?? 'pendiente');
			$m = status_meta($st);
			$num = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
			$players = array_values(array_column($t['roster'], 'name'));
			$publicRoster = array_map(static fn(array $p): array => [
				'id'             => (string) ($p['id'] ?? ''),
				'name'           => (string) ($p['name'] ?? ''),
				'payment_status' => (string) ($p['payment_status'] ?? 'pendiente'),
			], $t['roster']);
			$paidCount   = count(array_filter($publicRoster, static fn(array $p): bool => $p['payment_status'] === 'confirmado'));
			$rosterTotal = count($publicRoster);
			$isPerPlayer = $catMode === 'per_player';
			?>
			<div class="item">
				<div class="row align-items-center">
					<div class="col-lg-4 col-md-4 d-flex align-items-center mb-3 mb-md-0">
						<div class="date">
							<span><?= $num ?></span>
							<div>
								<span class="cn-status-badge cn-status-<?= e($st) ?>"><?= e($m['label']) ?></span>
								<?php if ($isPerPlayer): ?>
									<small class="d-block text-secondary fw-semibold mt-1" style="font-size:11px"><?= $paidCount ?>/<?= $rosterTotal ?> pagados</small>
								<?php endif; ?>
							</div>
						</div>
					</div>
					<div class="col-lg-4 col-md-4 d-flex align-items-center justify-content-start mb-3 mb-md-0">
						<div class="text">
							<h5><?= e($t['name']) ?></h5>
						</div>
					</div>
					<div class="col-lg-4 col-md-4">
						<div class="cn-team-actions">
							<button type="button" class="button-2 btn-roster text-white" data-bs-toggle="modal" data-bs-target="#rosterModal"
								data-team-id="<?= e($t['id']) ?>" data-team-name="<?= e($t['name']) ?>" data-team-ref="<?= e($t['reference_code'] ?? '') ?>"
								data-captain="<?= e($t['captain_name']) ?>" data-pricing-mode="<?= e($catMode) ?>"
								data-team-fee="<?= e($catFee) ?>" data-category-name="<?= e($catName) ?>"
								data-players="<?= e(json_encode($players, JSON_UNESCAPED_UNICODE)) ?>"
								data-roster-full="<?= e(json_encode($publicRoster, JSON_UNESCAPED_UNICODE)) ?>">
								Ver Roster
							</button>
							<?php if ($isPerPlayer && $st !== 'confirmado'): ?>
								<button type="button" class="button-1 cn-btn-pay" data-bs-toggle="modal" data-bs-target="#rosterModal"
									data-team-id="<?= e($t['id']) ?>" data-team-name="<?= e($t['name']) ?>" data-team-ref="<?= e($t['reference_code'] ?? '') ?>"
									data-captain="<?= e($t['captain_name']) ?>" data-pricing-mode="per_player"
									data-team-fee="<?= e($catFee) ?>" data-category-name="<?= e($catName) ?>"
									data-players="<?= e(json_encode($players, JSON_UNESCAPED_UNICODE)) ?>"
									data-roster-full="<?= e(json_encode($publicRoster, JSON_UNESCAPED_UNICODE)) ?>">
									Pagar cupo
								</button>
							<?php elseif (!$isPerPlayer && $st === 'pendiente'): ?>
								<button type="button" class="button-1 cn-btn-pay btn-pay" data-bs-toggle="modal" data-bs-target="#paymentModal"
									data-team-id="<?= e($t['id']) ?>" data-team-name="<?= e($t['name']) ?>" data-team-ref="<?= e($t['reference_code'] ?? '') ?>"
									data-team-fee="<?= e($catFee) ?>" data-pricing-mode="<?= e($catMode) ?>" data-category-name="<?= e($catName) ?>">
									Pagar
								</button>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
		<?php endforeach; ?>
	<?php endif; ?>
	<?php if (!empty($cat['show_spots'])): ?>
		<div class="row">
			<div class="col-md-12 text-center mt-4">
				<div class="section-info">
					<div class="tag">Cupos</div>
					<div class="desc">
						<strong><?= $total ?> Equipos Registrados</strong> • <?= $conf ?> Confirmados •
						<span class="text-decoration-line-bottom"><?= $freeCat ?> cupos disponibles de <?= $maxCat ?></span>
					</div>
				</div>
			</div>
		</div>
	<?php endif; ?>
	<?php
};

$renderCategoryBanner = static function (array $cat): void {
	$minP        = (int) $cat['min_players'];
	$maxP        = (int) $cat['max_players'];
	$rosterLabel = $minP === $maxP ? "{$minP} jugadores" : "{$minP} a {$maxP} jugadores";
	$freeCount   = (int) $cat['free'];
	?>
	<div class="cn-cat-banner d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div class="d-flex flex-wrap align-items-center gap-3 small">
			<span><strong class="text-dark">Inscripción:</strong> <?= e($cat['fee_fmt']) ?> COP <span class="text-secondary">(<?= e(mb_strtolower($cat['mode_label'], 'UTF-8')) ?>)</span></span>
			<span class="text-secondary d-none d-sm-inline">•</span>
			<span><strong class="text-dark">Roster:</strong> <?= e($rosterLabel) ?></span>
		</div>
		<div class="d-flex flex-wrap align-items-center gap-2">
			<?php if (empty($cat['enabled'])): ?>
				<span class="badge bg-secondary">Inscripciones cerradas</span>
			<?php elseif ($freeCount <= 0): ?>
				<span class="badge bg-danger">Cupos completos</span>
			<?php else: ?>
				<?php if (!empty($cat['show_spots'])): ?>
					<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
						<?= $freeCount ?> <?= $freeCount === 1 ? 'cupo disponible' : 'cupos disponibles' ?>
					</span>
				<?php endif; ?>
				<button type="button" class="btn btn-sm cn-btn-register" data-open-register data-category-id="<?= e($cat['id']) ?>">
					Inscribir Equipo
				</button>
			<?php endif; ?>
		</div>
	</div>
	<?php
};
?>

<?php if (!$multiCat && isset($catGroups[0])): ?>
	<?php $renderCategoryBanner($catGroups[0]); ?>
	<?php $renderCategoryTeams($catGroups[0]); ?>
<?php else: ?>
	<div class="cn-cat-tabs-wrap mb-3">
		<div class="cn-cat-tabs-label text-center mb-2">Selecciona una categoría</div>
		<ul class="nav justify-content-center" id="teamsCatTabs" role="tablist">
			<?php foreach ($catGroups as $idx => $cat): $isFirst = $idx === 0; ?>
				<li class="nav-item" role="presentation">
					<button class="nav-link<?= $isFirst ? ' active' : '' ?>" id="cat-tab-<?= e($cat['id']) ?>" data-bs-toggle="pill" data-bs-target="#cat-pane-<?= e($cat['id']) ?>" data-cat-tab="<?= e($cat['id']) ?>" type="button" role="tab" aria-selected="<?= $isFirst ? 'true' : 'false' ?>">
						<span class="d-flex align-items-center justify-content-between gap-2">
							<span class="cn-cat-tab-name"><?= e($cat['name']) ?></span>
							<?php if (!empty($cat['show_spots'])): ?>
								<span class="cn-cat-pill"><?= (int) $cat['total'] ?>/<?= (int) $cat['max_teams'] ?></span>
							<?php endif; ?>
						</span>
						<span class="cn-cat-tab-meta d-block"><?= e($cat['fee_fmt']) ?> · <?= e($cat['mode_label']) ?></span>
					</button>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>

	<div class="tab-content" id="teamsCatContent">
		<?php foreach ($catGroups as $idx => $cat): $isFirst = $idx === 0; ?>
			<div class="tab-pane fade<?= $isFirst ? ' show active' : '' ?>" id="cat-pane-<?= e($cat['id']) ?>" role="tabpanel" aria-labelledby="cat-tab-<?= e($cat['id']) ?>">
				<?php $renderCategoryBanner($cat); ?>
				<?php $renderCategoryTeams($cat); ?>
			</div>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
