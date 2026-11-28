<!-- Patrocinadores -->
<section class="section-padding bg-white" id="sponsors">
	<div class="container">
		<div class="row">
			<div class="col-md-12 mb-30 text-center">
				<div class="section-subtitle">
					<i class="fa-solid fa-handshake me-2"></i> Nuestros Aliados
				</div>
				<div class="section-title">En <span>colaboración</span> con</div>
			</div>
		</div>
		<div class="row g-4 justify-content-center">
			<?php foreach ($sponsors as $s): ?>
				<div class="col-6 col-md-4 col-lg-3">
					<a href="<?= e($s['url'] ?: '#') ?>" class="cn-sponsor-card" title="<?= e($s['name']) ?>" target="_blank" rel="noopener sponsored">
						<?php if (!empty($s['logo'])): ?>
							<img src="<?= e($s['logo']) ?>" alt="<?= e($s['name']) ?>" title="<?= e($s['name']) ?>" loading="lazy">
						<?php else: ?>
							<span><?= e($s['name']) ?></span>
						<?php endif; ?>
					</a>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>