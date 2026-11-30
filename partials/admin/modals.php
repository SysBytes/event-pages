<!-- Modal Ver / Editar Equipo y Roster -->
<div class="modal fade" id="adminEditModal" tabindex="-1" aria-labelledby="adminEditTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="adminEditForm" novalidate>
            <div class="modal-header">
                <div>
                    <h5 class="modal-title font-display mb-0" id="adminEditTitle">Editar Equipo</h5>
                    <small class="text-secondary tnum" id="aeRef"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="alert d-none" id="aeAlert" role="alert"></div>
                <input type="hidden" id="aeId">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-bold" for="aeName">Nombre del equipo *</label>
                        <input type="text" class="form-control form-control-sm" id="aeName" maxlength="50" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold" for="aeCategory">Categoría *</label>
                        <select class="form-select form-select-sm" id="aeCategory">
                            <?php foreach (($site['categories'] ?? []) as $cat): ?>
                                <option value="<?= e($cat['id']) ?>"><?= e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold" for="aeStatus">Estado *</label>
                        <select class="form-select form-select-sm" id="aeStatus">
                            <option value="pendiente">Pendiente de Pago</option>
                            <option value="confirmando">Confirmando</option>
                            <option value="confirmado">Confirmado</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold" for="aeCaptain">Capitán *</label>
                        <input type="text" class="form-control form-control-sm" id="aeCaptain" maxlength="60" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold" for="aeEmail">Correo *</label>
                        <input type="email" class="form-control form-control-sm" id="aeEmail" maxlength="120" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold" for="aePhone">Teléfono *</label>
                        <input type="tel" class="form-control form-control-sm" id="aePhone" maxlength="20" required>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between mt-4 mb-2">
                    <h6 class="small fw-bold text-uppercase mb-0"><i class="bi bi-people-fill text-primary me-1"></i> Jugadores <span class="text-secondary fw-normal text-lowercase" id="aeRosterLimits">(mínimo 3, máximo 5)</span></h6>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="aeAddPlayer">+ Agregar jugador</button>
                </div>
                <div id="aePlayersWrap"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-cn-red btn-sm px-3" id="aeSubmit">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Ver Comprobante y Confirmar Pago -->
<div class="modal fade" id="adminPaymentModal" tabindex="-1" aria-labelledby="apModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-display" id="apModalTitle"><i class="bi bi-receipt text-primary me-2"></i>Comprobante de pago</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body bg-white">
                <div class="alert d-none py-2 small" id="apAlert" role="alert"></div>
                <div class="border rounded p-3 bg-light mb-3">
                    <div class="row g-2 small">
                        <div class="col-sm-6">
                            <span class="text-secondary d-block">Equipo</span>
                            <strong id="apTeamName">—</strong> <code class="ms-1" id="apTeamRef"></code>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-secondary d-block">Estado actual</span>
                            <span id="apStatusBadge" class="status-pill">—</span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-secondary d-block">Capitán</span>
                            <span id="apCaptain">—</span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-secondary d-block">Valor inscripción</span>
                            <strong class="tnum"><?= e(money($metrics['fee'])) ?> COP</strong>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-secondary d-block">Medio de pago reportado</span>
                            <strong id="apMethod">—</strong>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-secondary d-block">Fecha del reporte</span>
                            <span class="tnum" id="apReportedAt">—</span>
                        </div>
                        <div class="col-12 d-none" id="apRefWrap">
                            <span class="text-secondary d-block">Referencia</span>
                            <code id="apReference"></code>
                        </div>
                    </div>
                </div>

                <div id="apReceiptWrap" class="text-center border rounded p-3 bg-light">
                    <img src="" alt="Comprobante de pago" id="apReceiptImg" class="img-fluid rounded border bg-white" style="max-height:60vh;object-fit:contain">
                    <div class="mt-2">
                        <a href="#" target="_blank" rel="noopener" id="apReceiptLink" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-box-arrow-up-right me-1"></i>Abrir imagen original
                        </a>
                    </div>
                </div>
                <div id="apNoReceipt" class="alert alert-secondary small mb-0 d-none">
                    Este reporte no incluye imagen de comprobante.
                </div>
            </div>
            <div class="modal-footer justify-content-between flex-wrap gap-2">
                <button type="button" class="btn btn-outline-danger btn-sm d-none" id="apMarkPendingBtn">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Devolver a pendiente
                </button>
                <div class="d-flex gap-2 ms-auto">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-success btn-sm px-3 d-none" id="apConfirmBtn">
                        <i class="bi bi-check-circle me-1"></i>Confirmar pago
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pagos Individuales por Jugador (categorías per_player) -->
<div class="modal fade" id="adminRosterPaymentsModal" tabindex="-1" aria-labelledby="arpModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title font-display mb-0" id="arpModalTitle"><i class="bi bi-people-fill text-primary me-2"></i>Pagos del Roster</h5>
                    <small class="text-secondary" id="arpSubtitle">—</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body bg-white">
                <div class="alert d-none py-2 small" id="arpAlert" role="alert"></div>
                <div class="border rounded p-3 bg-light mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <strong id="arpTeamName">—</strong> <code class="ms-1" id="arpTeamRef"></code>
                        <div class="small text-secondary" id="arpFeeInfo">—</div>
                    </div>
                    <div class="text-end">
                        <span id="arpStatusBadge" class="status-pill">—</span>
                        <div class="small text-secondary mt-1" id="arpProgress">0/0 confirmados</div>
                    </div>
                </div>
                <div id="arpList" class="d-flex flex-column gap-2"></div>
                <div class="form-text mt-3">El equipo pasa automáticamente a <strong>Confirmado</strong> cuando el 100% de su roster está confirmado.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Actualizar Contraseña del Administrador -->
<div class="modal fade" id="adminPasswordModal" tabindex="-1" aria-labelledby="adminPasswordTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="adminPasswordTitle"><i class="bi bi-key text-primary me-2"></i>Actualizar Contraseña</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form method="post" action="<?= e($adminUrl) ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="change_password">
                <div class="modal-body bg-white">
                    <div class="mb-3">
                        <label class="form-label small fw-bold" for="pwdCurrent">Contraseña actual *</label>
                        <input type="password" class="form-control form-control-sm" id="pwdCurrent" name="current_password" required autocomplete="current-password">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold" for="pwdNew">Nueva contraseña *</label>
                        <input type="password" class="form-control form-control-sm" id="pwdNew" name="new_password" minlength="8" maxlength="128" required autocomplete="new-password">
                        <div class="form-text">Mínimo 8 caracteres.</div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold" for="pwdConfirm">Confirmar nueva contraseña *</label>
                        <input type="password" class="form-control form-control-sm" id="pwdConfirm" name="confirm_password" minlength="8" maxlength="128" required autocomplete="new-password">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-cn-red btn-sm"><i class="bi bi-check2 me-1"></i>Guardar contraseña</button>
                </div>
            </form>
        </div>
    </div>
</div>
