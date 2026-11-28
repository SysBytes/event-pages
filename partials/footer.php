<!-- Footer -->
<footer class="footer">
	<div class="bottom">
		<div class="container">
			<div class="row align-items-center">
				<div class="col-lg-6 col-md-12">
					<div class="links">
						<ul>
							<li><a href="#inicio">Inicio</a></li>
							<?php if (!empty($vis['event_info'])): ?>
								<li><a href="#evento">Evento</a></li><?php endif; ?>
							<?php if (!empty($vis['teams_list'])): ?>
								<li><a href="#equipos">Equipos</a></li><?php endif; ?>
							<?php if (!empty($vis['prizes'])): ?>
								<li><a href="#premiacion">Premiación</a></li><?php endif; ?>
							<?php if (!empty($vis['rules_nav']) && $rulesPdf !== null): ?>
								<li><a href="#reglasModal" data-bs-toggle="modal" data-bs-target="#reglasModal">Reglas</a></li>
							<?php endif; ?>
							<?php if (!empty($vis['layout_nav']) && $layoutImages !== []): ?>
								<li><a href="#layoutModal" data-bs-toggle="modal" data-bs-target="#layoutModal">Layout</a></li>
							<?php endif; ?>
							<?php if (is_gallery_visible()): ?>
								<li><a href="<?= e(config('gallery_url')) ?>">Galería</a></li>
							<?php endif; ?>
						</ul>
					</div>
				</div>
				<div class="col-lg-6 col-md-12 text-end">
					<p>© <?= date('Y') ?> <?= e($ev['title_short']) ?> • <?= e($ev['venue']) ?></p>
				</div>
			</div>
		</div>
	</div>
</footer>