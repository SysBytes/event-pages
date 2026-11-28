<?php
/** Modales de Reglas (.pdf) y Layout de Cancha (1 a 4 imágenes) en Light Mode. */
$rulesTitle = (string) ($site['rules']['title'] ?? 'Reglamento Oficial');
$layoutTitle = (string) ($site['layout']['title'] ?? 'Layout de Cancha');
$layoutCount = count($layoutImages);
$layoutCol = match ($layoutCount) {
	1 => 'col-12',
	default => 'col-12 col-md-6',
};
?>
<?php if (!empty($vis['rules_nav']) && $rulesPdf !== null): ?>
	<!-- Modal: Reglamento Oficial (.pdf) -->
	<div class="modal fade cn-modal" id="reglasModal" tabindex="-1" aria-labelledby="reglasModalTitle" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title" id="reglasModalTitle"><i class="fa-regular fa-file-pdf text-danger me-2"></i><?= e($rulesTitle) ?></h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
				</div>
				<div class="modal-body bg-white">
					<?php if ($rulesPdf !== null): ?>
						<div class="cn-pdf-wrap">
							<object data="<?= e($rulesPdf) ?>#view=FitH" type="application/pdf" class="cn-pdf-viewer" aria-label="<?= e($rulesTitle) ?>">
								<iframe src="<?= e($rulesPdf) ?>#view=FitH" class="cn-pdf-viewer" title="<?= e($rulesTitle) ?>"></iframe>
							</object>
						</div>
					<?php else: ?>
						<div class="text-center py-5 px-3">
							<i class="fa-regular fa-file-pdf fa-3x text-secondary mb-3 d-block"></i>
							<h6 class="fw-bold mb-2">Reglamento aún no disponible</h6>
							<p class="text-muted mb-0">La organización publicará el reglamento oficial en formato PDF próximamente.</p>
						</div>
					<?php endif; ?>
				</div>
				<div class="modal-footer justify-content-between flex-wrap gap-2">
					<?php if ($rulesPdf !== null): ?>
						<div class="d-flex flex-wrap gap-2">
							<a href="<?= e($rulesPdf) ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
								<i class="fa-solid fa-up-right-from-square me-1"></i> Abrir en pestaña nueva
							</a>
							<a href="<?= e($rulesPdf) ?>" download class="btn cn-btn-submit btn-sm">
								<i class="fa-solid fa-download me-1"></i> Descargar PDF
							</a>
						</div>
					<?php else: ?>
						<span></span>
					<?php endif; ?>
					<button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
				</div>
			</div>
		</div>
	</div>
<?php endif; ?>

<?php if (!empty($vis['layout_nav']) && $layoutCount > 0): ?>
	<!-- Modal: Layout de Cancha (1 a 4 imágenes) -->
	<div class="modal fade cn-modal" id="layoutModal" tabindex="-1" aria-labelledby="layoutModalTitle" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title" id="layoutModalTitle"><i class="fa-regular fa-map text-primary me-2"></i><?= e($layoutTitle) ?></h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
				</div>
				<div class="modal-body bg-white">
					<?php if ($layoutCount > 0): ?>
						<div id="cnLayoutGrid" class="row g-3 justify-content-center">
							<?php foreach ($layoutImages as $idx => $imgSrc): ?>
								<div class="<?= e($layoutCol) ?>">
									<figure class="cn-layout-card mb-0">
										<button type="button" class="cn-layout-trigger" data-layout-zoom="<?= e($imgSrc) ?>" data-layout-label="Vista <?= $idx + 1 ?> de <?= $layoutCount ?>" aria-label="Ampliar vista <?= $idx + 1 ?>">
											<img src="<?= e($imgSrc) ?>" alt="<?= e($layoutTitle) ?> — Vista <?= $idx + 1 ?>" class="img-fluid w-100" loading="lazy">
										</button>
										<figcaption class="cn-layout-caption d-flex align-items-center justify-content-between">
											<span>Vista <?= $idx + 1 ?> de <?= $layoutCount ?></span>
											<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-layout-zoom="<?= e($imgSrc) ?>" data-layout-label="Vista <?= $idx + 1 ?> de <?= $layoutCount ?>">
												<i class="fa-solid fa-magnifying-glass-plus me-1"></i> Ampliar
											</button>
										</figcaption>
									</figure>
								</div>
							<?php endforeach; ?>
						</div>

						<!-- Vista ampliada dentro del mismo modal (Light Mode) -->
						<div id="cnLayoutZoom" class="d-none">
							<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
								<button type="button" class="btn btn-sm btn-outline-secondary" id="cnLayoutZoomBack">
									<i class="fa-solid fa-arrow-left me-1"></i> Volver a todas las vistas
								</button>
								<span class="small fw-semibold text-secondary" id="cnLayoutZoomLabel"></span>
								<a href="#" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary" id="cnLayoutZoomRaw">
									<i class="fa-solid fa-up-right-from-square me-1"></i> Abrir tamaño original
								</a>
							</div>
							<div class="cn-layout-zoom-box text-center">
								<img src="" alt="<?= e($layoutTitle) ?>" id="cnLayoutZoomImg" class="img-fluid rounded">
							</div>
						</div>
					<?php else: ?>
						<div class="text-center py-5 px-3">
							<i class="fa-regular fa-map fa-3x text-secondary mb-3 d-block"></i>
							<h6 class="fw-bold mb-2">Layout aún no disponible</h6>
							<p class="text-muted mb-0">La organización publicará las vistas del layout de cancha próximamente.</p>
						</div>
					<?php endif; ?>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
				</div>
			</div>
		</div>
	</div>
	<script>
		(function () {
			var modal = document.getElementById('layoutModal');
			var grid = document.getElementById('cnLayoutGrid');
			var zoom = document.getElementById('cnLayoutZoom');
			if (!modal || !grid || !zoom) return;
			var img = document.getElementById('cnLayoutZoomImg');
			var label = document.getElementById('cnLayoutZoomLabel');
			var raw = document.getElementById('cnLayoutZoomRaw');
			var back = document.getElementById('cnLayoutZoomBack');

			function closeZoom() {
				zoom.classList.add('d-none');
				grid.classList.remove('d-none');
			}
			modal.addEventListener('click', function (e) {
				var btn = e.target.closest('[data-layout-zoom]');
				if (!btn) return;
				var src = btn.getAttribute('data-layout-zoom') || '';
				img.src = src;
				raw.href = src;
				label.textContent = btn.getAttribute('data-layout-label') || '';
				grid.classList.add('d-none');
				zoom.classList.remove('d-none');
			});
			if (back) back.addEventListener('click', closeZoom);
			modal.addEventListener('hidden.bs.modal', closeZoom);
		})();
	</script>
<?php endif; ?>

<!-- Modal: Pago Manual (Cuenta de Ahorros, Bre-B, Código QR) en Light Mode -->
<div class="modal fade cn-modal" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalTitle" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="paymentModalTitle"><i class="fa-solid fa-wallet text-primary me-2"></i>Pagar inscripción</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
			</div>
			<div class="modal-body bg-white">
				<div class="cn-pay-summary d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
					<div class="fs-6 lh-sm">
						<div>
							<strong class="text-dark">Equipo:</strong>
							<span class="fw-normal fst-italic text-dark" id="payTeamName">—</span>
							<span class="fw-normal fst-italic text-secondary small">(<span id="payTeamRef">—</span>)</span>
						</div>
						<div class="mt-1 d-none" id="payCatLine">
							<strong class="text-dark">Categoría:</strong>
							<span class="fw-normal fst-italic text-dark" id="payTeamCat"></span>
						</div>
						<div class="mt-1 d-none" id="payPlayerLine">
							<strong class="text-dark">Jugador:</strong>
							<span class="fw-normal fst-italic text-dark" id="payPlayerName"></span>
						</div>
					</div>
					<div class="text-md-end">
						<div class="small text-secondary text-uppercase fw-bold">Valor inscripción</div>
						<div class="fw-bold fs-5 text-dark"><span id="payTeamFee"><?= e($fee) ?></span> <small class="fw-normal text-secondary" id="payFeeMode">COP</small></div>
					</div>
				</div>

				<?php if ($enabledPayments === []): ?>
					<div class="alert alert-warning mb-0" role="alert">
						<strong>Medios de pago no disponibles todavía.</strong> La organización aún no ha habilitado las instrucciones de pago. Intenta más tarde o contáctanos directamente.
					</div>
				<?php else: ?>
					<?php $methodKeys = array_keys($enabledPayments); ?>
					<ul class="nav nav-pills gap-2 mb-3" id="payMethodTabs" role="tablist">
						<?php foreach ($enabledPayments as $mKey => $m):
							$isFirst = $mKey === $methodKeys[0]; ?>
							<li class="nav-item" role="presentation">
								<button class="nav-link<?= $isFirst ? ' active' : '' ?>" id="tab-<?= e($mKey) ?>" data-bs-toggle="pill" data-bs-target="#pane-<?= e($mKey) ?>" data-pay-method="<?= e($mKey) ?>" type="button" role="tab">
									<?= e($m['label'] ?? payment_method_label($mKey)) ?>
								</button>
							</li>
						<?php endforeach; ?>
					</ul>

					<div class="tab-content mb-4">
						<?php foreach ($enabledPayments as $mKey => $m):
							$isFirst = $mKey === $methodKeys[0]; ?>
							<div class="tab-pane fade<?= $isFirst ? ' show active' : '' ?>" id="pane-<?= e($mKey) ?>" role="tabpanel">
								<div class="cn-pay-panel">
									<?php if ($mKey === 'savings_account'): ?>
										<div class="row g-2 small">
											<?php if (($m['bank'] ?? '') !== ''): ?>
												<div class="col-sm-6"><span class="text-secondary d-block">Banco</span><strong><?= e($m['bank']) ?></strong></div>
											<?php endif; ?>
											<?php if (($m['account_type'] ?? '') !== ''): ?>
												<div class="col-sm-6"><span class="text-secondary d-block">Tipo de cuenta</span><strong><?= e($m['account_type']) ?></strong></div>
											<?php endif; ?>
											<?php if (($m['account_number'] ?? '') !== ''): ?>
												<div class="col-12">
													<span class="text-secondary d-block">Número de cuenta</span>
													<div class="d-flex flex-wrap align-items-center gap-2 mt-1">
														<code class="fs-6 text-dark bg-white border rounded px-2 py-1"><?= e($m['account_number']) ?></code>
														<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-copy-text="<?= e($m['account_number']) ?>">
															<i class="fa-regular fa-copy me-1"></i>Copiar
														</button>
													</div>
												</div>
											<?php endif; ?>
											<?php if (($m['holder_name'] ?? '') !== ''): ?>
												<div class="col-sm-6"><span class="text-secondary d-block">Titular</span><strong><?= e($m['holder_name']) ?></strong></div>
											<?php endif; ?>
											<?php if (($m['holder_id'] ?? '') !== ''): ?>
												<div class="col-sm-6"><span class="text-secondary d-block">Documento / NIT</span><strong><?= e($m['holder_id']) ?></strong></div>
											<?php endif; ?>
											<?php if (($m['notes'] ?? '') !== ''): ?>
												<div class="col-12 pt-2 border-top text-secondary"><?= nl2br(e($m['notes'])) ?></div>
											<?php endif; ?>
										</div>
									<?php elseif ($mKey === 'bre_b'): ?>
										<div class="row g-2 small">
											<?php if (($m['key_type'] ?? '') !== ''): ?>
												<div class="col-sm-6"><span class="text-secondary d-block">Tipo de llave</span><strong><?= e($m['key_type']) ?></strong></div>
											<?php endif; ?>
											<?php if (($m['holder_name'] ?? '') !== ''): ?>
												<div class="col-sm-6"><span class="text-secondary d-block">Titular</span><strong><?= e($m['holder_name']) ?></strong></div>
											<?php endif; ?>
											<?php if (($m['key_value'] ?? '') !== ''): ?>
												<div class="col-12">
													<span class="text-secondary d-block">Llave / dato Bre-B</span>
													<div class="d-flex flex-wrap align-items-center gap-2 mt-1">
														<code class="fs-6 text-dark bg-white border rounded px-2 py-1"><?= e($m['key_value']) ?></code>
														<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-copy-text="<?= e($m['key_value']) ?>">
															<i class="fa-regular fa-copy me-1"></i>Copiar
														</button>
													</div>
												</div>
											<?php endif; ?>
											<?php if (($m['notes'] ?? '') !== ''): ?>
												<div class="col-12 pt-2 border-top text-secondary"><?= nl2br(e($m['notes'])) ?></div>
											<?php endif; ?>
										</div>
									<?php elseif ($mKey === 'qr_code'): ?>
										<div class="text-center">
											<?php if (!empty($m['image_path'])): ?>
												<img src="<?= e($m['image_path']) ?>" alt="Código QR de pago" class="cn-pay-qr img-fluid rounded border bg-white p-2 mb-2">
											<?php else: ?>
												<p class="small text-secondary mb-2">Aún no se ha cargado la imagen del código QR.</p>
											<?php endif; ?>
											<?php if (($m['holder_name'] ?? '') !== ''): ?>
												<div class="small"><strong>Titular:</strong> <?= e($m['holder_name']) ?></div>
											<?php endif; ?>
											<?php if (($m['notes'] ?? '') !== ''): ?>
												<div class="small text-secondary mt-2 pt-2 border-top text-start"><?= nl2br(e($m['notes'])) ?></div>
											<?php endif; ?>
										</div>
									<?php endif; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>

					<!-- Formulario: adjuntar comprobante (Drag & Drop) y pasar equipo a "confirmando" -->
					<form id="paymentReportForm" class="cn-form border-top pt-3" enctype="multipart/form-data" novalidate>
						<h6 class="fw-bold text-uppercase small mb-2">Subir comprobante de pago</h6>
						<div class="alert d-none" id="paymentReportAlert" role="alert"></div>
						<input type="hidden" name="team_id" id="payTeamId" value="">
						<input type="hidden" name="player_id" id="payPlayerId" value="">
						<input type="hidden" name="payment_method" id="payMethodInput" value="<?= e($methodKeys[0]) ?>">

						<input type="file" class="d-none" id="payReceipt" name="receipt" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

						<div class="cn-dropzone" id="payDropzone" role="button" tabindex="0" aria-label="Subir comprobante de pago">
							<div id="payDropPrompt" class="cn-dropzone-prompt">
								<div class="cn-dropzone-icon" aria-hidden="true">
									<i class="fa-solid fa-receipt"></i>
								</div>
								<div class="fw-semibold text-dark mb-1">Arrastra aquí la captura de tu recibo o haz clic para subirla</div>
								<div class="small text-secondary">Formatos JPG, PNG o WEBP · Tamaño máximo 5 MB</div>
							</div>
							<div id="payDropPreview" class="cn-dropzone-preview d-none">
								<img src="" alt="Vista previa del comprobante" id="payPreviewImg" class="rounded border bg-white">
								<div class="mt-2 small fw-semibold text-dark text-truncate" id="payPreviewName"></div>
								<div class="mt-2 d-flex justify-content-center gap-2">
									<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" id="payChangeReceipt">Cambiar imagen</button>
									<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" id="payClearReceipt">Quitar</button>
								</div>
							</div>
						</div>

						<div class="d-flex justify-content-end gap-2 mt-4">
							<button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
							<button type="submit" class="btn cn-btn-submit" id="payReportSubmit">Enviar comprobante</button>
						</div>
					</form>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>