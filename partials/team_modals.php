<!-- Modal: buscar equipo por correo (Editar mi Equipo) -->
<div class="modal fade cn-modal" id="lookupModal" tabindex="-1" aria-labelledby="lookupTitle" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<form class="modal-content cn-form" id="lookupForm" novalidate>
			<div class="modal-header">
				<h5 class="modal-title" id="lookupTitle">Editar mi Equipo</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
			</div>
			<div class="modal-body">
				<div class="alert d-none" id="lookupAlert" role="alert"></div>
				<p class="small text-muted">Ingresa el correo electrónico con el que el capitán registró el equipo.</p>
				<label class="form-label" for="lookupEmail">Correo del capitán</label>
				<input type="email" class="form-control" id="lookupEmail" name="email" maxlength="120" autocomplete="email" required>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
				<button type="submit" class="btn cn-btn-submit" id="lookupSubmit">Buscar equipo</button>
			</div>
		</form>
	</div>
</div>

<!-- Modal: registrar / editar equipo -->
<div class="modal fade cn-modal" id="teamFormModal" tabindex="-1" aria-labelledby="teamFormTitle" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
		<form class="modal-content cn-form" id="teamForm" novalidate autocomplete="off">
			<div class="modal-header">
				<h5 class="modal-title" id="teamFormTitle">Inscribir Equipo</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
			</div>
			<div class="modal-body">
				<div class="alert d-none" id="teamFormAlert" role="alert"></div>
				<p class="small text-muted d-none" id="teamRefLine">Código de referencia: <strong id="teamRefCode"></strong></p>
				<div class="row g-3">
					<?php $catsForSelect = $enabledCategories ?? []; ?>
					<div class="col-12<?= count($catsForSelect) <= 1 ? ' d-none' : '' ?>" id="tfCategoryWrap">
						<label class="form-label" for="tfCategory">Categoría *</label>
						<select class="form-select" id="tfCategory" name="category_id">
							<?php foreach ($catsForSelect as $cat): ?>
								<option value="<?= e($cat['id']) ?>"><?= e($cat['name']) ?></option>
							<?php endforeach; ?>
						</select>
						<div class="form-text" id="tfCategoryInfo"></div>
					</div>
					<div class="col-12">
						<label class="form-label" for="tfName">Nombre del equipo *</label>
						<input type="text" class="form-control" id="tfName" name="name" maxlength="50" required>
					</div>
					<div class="col-md-6">
						<label class="form-label" for="tfCaptain">Capitán *</label>
						<input type="text" class="form-control" id="tfCaptain" name="captain_name" maxlength="60" required>
					</div>
					<div class="col-md-6">
						<label class="form-label" for="tfPhone">Teléfono *</label>
						<input type="tel" class="form-control" id="tfPhone" name="captain_phone" maxlength="20" inputmode="tel" required>
					</div>
					<div class="col-12">
						<label class="form-label" for="tfEmail">Correo del capitán *</label>
						<input type="email" class="form-control" id="tfEmail" name="captain_email" maxlength="120" required>
						<div class="form-text" id="tfEmailHelp">Con este correo podrás editar tu equipo después.</div>
					</div>
				</div>

				<div class="d-flex align-items-center justify-content-between mt-4 mb-2">
					<h6 class="cn-roster-h mb-0"><i class="fa-solid fa-users me-1 text-primary"></i> Jugadores <small id="tfRosterLimits">(mínimo 3, máximo 5)</small></h6>
					<button type="button" class="btn btn-sm btn-outline-secondary" id="addPlayerBtn">+ Agregar jugador</button>
				</div>
				<div id="playersWrap"></div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-light" data-bs-dismiss="modal" id="teamFormCancel">Cancelar</button>
				<button type="submit" class="btn cn-btn-submit" id="teamFormSubmit">Registrar equipo</button>
			</div>
		</form>
	</div>
</div>
