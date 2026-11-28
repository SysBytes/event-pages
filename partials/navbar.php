<!-- Navbar -->
<nav class="navbar navbar-expand-lg">
	<div class="container">
		<div class="logo-wrapper">
			<a class="logo" href="#inicio">
				<img src="<?= e($ev['logo']) ?>" class="logo-img" alt="<?= e($ev['venue']) ?>">
			</a>
		</div>
		<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbar" aria-controls="navbar" aria-expanded="false" aria-label="Abrir navegación">
			<span class="navbar-toggler-icon"><i class="ti-menu"></i></span>
		</button>
		<div class="collapse navbar-collapse" id="navbar">
			<ul class="navbar-nav mx-auto">
				<li class="nav-item"><a class="nav-link active" href="#inicio" data-scroll-nav="0">Inicio</a></li>
				<?php if (!empty($vis['event_info'])): ?><li class="nav-item"><a class="nav-link" href="#evento" data-scroll-nav="1">Evento</a></li><?php endif; ?>
				<?php if (!empty($vis['teams_list'])): ?><li class="nav-item"><a class="nav-link" href="#equipos" data-scroll-nav="2">Equipos</a></li><?php endif; ?>
				<?php if (!empty($vis['prizes'])): ?><li class="nav-item"><a class="nav-link" href="#premiacion" data-scroll-nav="3">Premiación</a></li><?php endif; ?>
				<?php if (!empty($vis['rules_nav']) && $rulesPdf !== null): ?>
					<li class="nav-item"><a class="nav-link" href="#reglasModal" data-bs-toggle="modal" data-bs-target="#reglasModal">Reglas</a></li>
				<?php endif; ?>
				<?php if (!empty($vis['layout_nav']) && $layoutImages !== []): ?>
					<li class="nav-item"><a class="nav-link" href="#layoutModal" data-bs-toggle="modal" data-bs-target="#layoutModal">Layout</a></li>
				<?php endif; ?>
				<?php if (is_gallery_visible()): ?>
					<li class="nav-item"><a class="nav-link" href="<?= e(config('gallery_url')) ?>">Galería</a></li>
				<?php endif; ?>
			</ul>
			<div class="navbar-right">
				<div class="button"><a href="#equipos" data-open-register>Inscribir Equipo</a></div>
			</div>
		</div>
	</div>
</nav>