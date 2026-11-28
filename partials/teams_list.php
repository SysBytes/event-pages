<?php if ($teams === []): ?>
	<div class="item">
		<div class="row align-items-center">
			<div class="col-12 text-center py-3">
				<p class="mb-0 text-muted">Aún no hay equipos inscritos. ¡Inscribe el tuyo y asegura tu cupo!</p>
			</div>
		</div>
	</div>
<?php else: ?>
	<?php foreach ($teams as $i => $t):
		$st = (string) ($t['status'] ?? 'pendiente');
		$m = status_meta($st);
		$num = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
		$players = array_values(array_column($t['roster'], 'name'));
		?>
		<div class="item">
			<div class="row align-items-center">
				<div class="col-lg-4 col-md-4 d-flex align-items-center mb-3 mb-md-0">
					<div class="date">
						<span><?= $num ?></span>
						<div>
							<span class="cn-status-badge cn-status-<?= e($st) ?>"><?= e($m['label']) ?></span>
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
						<button type="button" class="button-2 btn-roster text-white" data-bs-toggle="modal" data-bs-target="#rosterModal" data-team-id="<?= e($t['id']) ?>" data-team-name="<?= e($t['name']) ?>" data-captain="<?= e($t['captain_name']) ?>"
							data-players="<?= e(json_encode($players, JSON_UNESCAPED_UNICODE)) ?>">
							Ver Roster
						</button>
						<?php if ($st === 'pendiente'): ?>
							<button type="button" class="button-1 cn-btn-pay btn-pay" data-bs-toggle="modal" data-bs-target="#paymentModal" data-team-id="<?= e($t['id']) ?>" data-team-name="<?= e($t['name']) ?>" data-team-ref="<?= e($t['reference_code'] ?? '') ?>">
								Pagar
							</button>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	<?php endforeach; ?>
<?php endif; ?>
<div class="row">
	<div class="col-md-12 text-center mt-60">
		<div class="section-info">
			<div class="tag">Cupos</div>
			<div class="desc">
				<strong><?= $sum['total'] ?> Equipos Registrados</strong> • <?= $sum['confirmed'] ?> Confirmados •
				<span class="text-decoration-line-bottom"><?= $free ?> cupos disponibles de <?= $sum['max'] ?></span>
			</div>
		</div>
	</div>
</div>