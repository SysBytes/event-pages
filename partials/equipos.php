<!-- Lista de Equipos Inscritos -->
<section class="events section-padding" id="equipos" data-scroll-index="2">
	<div class="container">
		<div class="row">
			<div class="col-md-12 mb-30 text-center">
				<div class="section-subtitle">
					<i class="fa-solid fa-users me-2"></i> Participantes
				</div>
				<div class="section-title">Equipos <span>Inscritos</span></div>
			</div>
		</div>
		<div class="row">
			<div class="col-md-12 text-center mb-30 cn-team-cta">
				<button type="button" class="button-1" data-open-register>Inscribir Equipo</button>
				<button type="button" class="button-2 text-white" data-open-lookup>Editar mi Equipo</button>
			</div>
		</div>
		<div class="row">
			<div class="col-md-12">
				<div class="alert d-none cn-page-alert" id="teamsAlert" role="alert"></div>
			</div>
			<div class="col-md-12" id="teams-list">
				<?php include __DIR__ . '/teams_list.php'; ?>
			</div>
		</div>
	</div>
</section>

<!-- Modal Roster -->
<div class="modal fade cn-modal" id="rosterModal" tabindex="-1" aria-labelledby="rosterTitle" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="rosterTitle">Roster</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
			</div>
			<div class="modal-body">
				<p class="small text-muted mb-3" id="rosterCaptainRow">Capitán: <strong id="rosterCaptain" class="text-dark"></strong></p>
				<h6 class="text-uppercase small fw-bold mb-2"><i class="fa-solid fa-users text-primary me-1"></i> Jugadores</h6>
				<ul class="list-group" id="rosterPlayers"></ul>
			</div>
		</div>
	</div>
</div>
