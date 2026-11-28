<!-- Cuenta Regresiva -->
<section class="section-padding bg-darkgreen cn-countdown" aria-label="Cuenta regresiva">
	<div class="container">
		<div class="row justify-content-center align-items-center" id="countdown" data-target="<?= e($ev['start_iso']) ?>" role="timer">
			<div class="col-lg-4 col-md-12 mb-30 mb-lg-0 animate-box" data-animate-effect="fadeInLeft">
				<div class="section-subtitle text-white">
					<i class="fa-regular fa-hourglass-half me-2"></i> Cuenta regresiva
				</div>
				<div class="section-title white mb-2">Faltan para el <span>primer juego</span></div>
				<p class="text-white mb-0"><?= e($ev['date_label']) ?> • <?= e($ev['kickoff']) ?></p>
				<p class="mt-3 mb-0 fw-bold text-warning d-none" id="countdown-done">¡El torneo ya comenzó!</p>
			</div>
			<div class="col-lg-7 offset-lg-1 col-md-12 animate-box" data-animate-effect="fadeInRight">
				<div class="cn-count-grid">
					<?php foreach (['days' => 'Días', 'hours' => 'Horas', 'minutes' => 'Minutos', 'seconds' => 'Segundos'] as $k => $label): ?>
						<div class="cn-count-item">
							<span class="cn-count-num" data-unit="<?= $k ?>">--</span>
							<span class="cn-count-label"><?= $label ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</div>
</section>