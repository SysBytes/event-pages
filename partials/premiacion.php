<!-- Premiación -->
<section class="price section-padding bg-lightgray" id="premiacion" data-scroll-index="3">
	<div class="container">
		<div class="row">
			<div class="col-md-12 mb-30 text-center">
				<div class="section-subtitle">
					<i class="fa-solid fa-award me-2"></i> Premiación
				</div>
				<div class="section-title">Podio <span><?= e($ev['title_short']) ?></span></div>
			</div>
		</div>
		<div class="row bg-bgimg g-0" style="background-image: url('assets/img/price-bg.png')">
			<?php
			$orderClasses = [1 => 'order-1 order-lg-2', 2 => 'order-2 order-lg-1', 3 => 'order-3 order-lg-3'];
			foreach ([1, 2, 3] as $pos):
				$p = $prizes[$pos];
				$isFirst = ($pos === 1);
				?>
				<div class="col-lg-4 col-md-12 <?= $orderClasses[$pos] ?>">
					<div class="item<?= $isFirst ? ' shadwo' : '' ?>">
						<div class="cont">
							<div class="type<?= $isFirst ? ' bg-white' : '' ?>">
								<h6><?= e($p['place']) ?> — <?= e($p['title']) ?></h6>
							</div>
							<div class="feat">
								<ul>
									<li><i class="fa-light fa-trophy green"></i><?= e($p['prize']) ?></li>
								</ul>
							</div>
							<div class="value">
								<h4><?= e($p['amount']) ?><small class="text-sm text-muted">pesos</small></h4>
							</div>
							<?php $altPrize = trim((string) ($p['products'] ?? $p['Products'] ?? '')); ?>
							<?php if ($altPrize !== ''): ?>
								<div class="cn-prize-alt">
									<span class="cn-prize-or">o</span>
									<p class="cn-prize-products"><?= e($altPrize) ?></p>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="row mt-4">
			<div class="col-md-12">
				<div class="cn-prize-note" role="note">
					<p class="cn-prize-note-title"><i class="fa-solid fa-circle-info me-2"></i>Condiciones de premiación</p>
					<ul>
						<li>Premiación sujeta a la inscripción de al menos 9 equipos.</li>
						<li>La premiación será en efectivo o los artículos mencionados, esta premiación no podrá ser mixta.</li>
					</ul>
				</div>
			</div>
		</div>
		<div class="row">
			<div class="col-md-12 mt-60 text-center">
				<div class="section-info">
					<div class="tag">Inscripción</div>
					<div class="desc">Asegura el cupo de tu equipo por <span class="text-decoration-line-bottom"><?= e($fee) ?> <?= e($ev['currency']) ?></span> antes de completar los <?= $sum['max'] ?> cupos.</div>
				</div>
			</div>
		</div>
	</div>
</section>