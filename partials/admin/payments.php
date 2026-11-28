<!-- Medios de Pago Manuales (Cuenta de Ahorros, Bre-B y Código QR) -->
<details class="panel-card mb-4" id="medios-pago" <?= $paymentsOpen ? ' open' : '' ?>>
    <summary class="p-3 fw-bold" style="cursor:pointer">
        <i class="bi bi-wallet2 text-success me-2"></i>Medios de Pago Manuales
        <span class="fw-normal small text-secondary">• Cuenta de ahorros, transferencia Bre-B y código QR</span>
    </summary>
    <?php
    $pm = is_array($site['payment_methods'] ?? null) ? $site['payment_methods'] : [];
    $sa = is_array($pm['savings_account'] ?? null) ? $pm['savings_account'] : [];
    $bb = is_array($pm['bre_b'] ?? null) ? $pm['bre_b'] : [];
    $qr = is_array($pm['qr_code'] ?? null) ? $pm['qr_code'] : [];
    $qrImgPath = ($siteStore && $siteStore->publicFileExists($qr['image_path'] ?? null)) ? (string) $qr['image_path'] : null;
    ?>
    <form method="post" action="<?= e($adminUrl) ?>" enctype="multipart/form-data" class="p-3 pt-0 border-top">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="save_payments">

        <div class="row g-3 mt-1">
            <!-- 1. Depósito en cuenta de ahorros -->
            <div class="col-lg-4">
                <div class="border rounded p-3 h-100 bg-light">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h6 class="small fw-bold text-uppercase mb-0"><i class="bi bi-bank text-primary me-1"></i>Cuenta de Ahorros</h6>
                        <input type="hidden" name="pm[savings_account][enabled]" value="0">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="pmSaEnabled" name="pm[savings_account][enabled]" value="1" <?= !empty($sa['enabled']) ? ' checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="pmSaEnabled">Activa</label>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-12"><label class="form-label small fw-bold" for="pmSaLabel">Etiqueta</label>
                            <input type="text" class="form-control form-control-sm" id="pmSaLabel" name="pm[savings_account][label]" maxlength="80" value="<?= e($sa['label'] ?? 'Depósito en cuenta de ahorros') ?>">
                        </div>
                        <div class="col-7"><label class="form-label small fw-bold" for="pmSaBank">Banco</label>
                            <input type="text" class="form-control form-control-sm" id="pmSaBank" name="pm[savings_account][bank]" maxlength="80" placeholder="Ej. Bancolombia" value="<?= e($sa['bank'] ?? '') ?>">
                        </div>
                        <div class="col-5"><label class="form-label small fw-bold" for="pmSaType">Tipo</label>
                            <input type="text" class="form-control form-control-sm" id="pmSaType" name="pm[savings_account][account_type]" maxlength="40" value="<?= e($sa['account_type'] ?? 'Ahorros') ?>">
                        </div>
                        <div class="col-12"><label class="form-label small fw-bold" for="pmSaNum">Número de cuenta</label>
                            <input type="text" class="form-control form-control-sm font-monospace" id="pmSaNum" name="pm[savings_account][account_number]" maxlength="60" value="<?= e($sa['account_number'] ?? '') ?>">
                        </div>
                        <div class="col-7"><label class="form-label small fw-bold" for="pmSaHolder">Titular</label>
                            <input type="text" class="form-control form-control-sm" id="pmSaHolder" name="pm[savings_account][holder_name]" maxlength="100" value="<?= e($sa['holder_name'] ?? '') ?>">
                        </div>
                        <div class="col-5"><label class="form-label small fw-bold" for="pmSaId">C.C. / NIT</label>
                            <input type="text" class="form-control form-control-sm" id="pmSaId" name="pm[savings_account][holder_id]" maxlength="40" value="<?= e($sa['holder_id'] ?? '') ?>">
                        </div>
                        <div class="col-12"><label class="form-label small fw-bold" for="pmSaNotes">Notas / instrucciones</label>
                            <textarea class="form-control form-control-sm" id="pmSaNotes" name="pm[savings_account][notes]" maxlength="300" rows="2"><?= e($sa['notes'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Transferencia vía Bre-B -->
            <div class="col-lg-4">
                <div class="border rounded p-3 h-100 bg-light">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h6 class="small fw-bold text-uppercase mb-0"><i class="bi bi-lightning-charge text-primary me-1"></i>Transferencia Bre-B</h6>
                        <input type="hidden" name="pm[bre_b][enabled]" value="0">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="pmBbEnabled" name="pm[bre_b][enabled]" value="1" <?= !empty($bb['enabled']) ? ' checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="pmBbEnabled">Activa</label>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-12"><label class="form-label small fw-bold" for="pmBbLabel">Etiqueta</label>
                            <input type="text" class="form-control form-control-sm" id="pmBbLabel" name="pm[bre_b][label]" maxlength="80" value="<?= e($bb['label'] ?? 'Transferencia vía Bre-B') ?>">
                        </div>
                        <div class="col-12"><label class="form-label small fw-bold" for="pmBbType">Tipo de llave</label>
                            <input type="text" class="form-control form-control-sm" id="pmBbType" name="pm[bre_b][key_type]" maxlength="50" placeholder="Ej. Celular, Correo, Llave alfanumérica" value="<?= e($bb['key_type'] ?? '') ?>">
                        </div>
                        <div class="col-12"><label class="form-label small fw-bold" for="pmBbVal">Llave / dato Bre-B</label>
                            <input type="text" class="form-control form-control-sm font-monospace" id="pmBbVal" name="pm[bre_b][key_value]" maxlength="100" value="<?= e($bb['key_value'] ?? '') ?>">
                        </div>
                        <div class="col-12"><label class="form-label small fw-bold" for="pmBbHolder">Titular</label>
                            <input type="text" class="form-control form-control-sm" id="pmBbHolder" name="pm[bre_b][holder_name]" maxlength="100" value="<?= e($bb['holder_name'] ?? '') ?>">
                        </div>
                        <div class="col-12"><label class="form-label small fw-bold" for="pmBbNotes">Notas / instrucciones</label>
                            <textarea class="form-control form-control-sm" id="pmBbNotes" name="pm[bre_b][notes]" maxlength="300" rows="2"><?= e($bb['notes'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Código QR -->
            <div class="col-lg-4">
                <div class="border rounded p-3 h-100 bg-light">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h6 class="small fw-bold text-uppercase mb-0"><i class="bi bi-qr-code text-primary me-1"></i>Código QR</h6>
                        <input type="hidden" name="pm[qr_code][enabled]" value="0">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="pmQrEnabled" name="pm[qr_code][enabled]" value="1" <?= !empty($qr['enabled']) ? ' checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="pmQrEnabled">Activo</label>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-12"><label class="form-label small fw-bold" for="pmQrLabel">Etiqueta</label>
                            <input type="text" class="form-control form-control-sm" id="pmQrLabel" name="pm[qr_code][label]" maxlength="80" value="<?= e($qr['label'] ?? 'Código QR') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold d-block mb-1" for="qrImageUpload">Imagen del Código QR <span class="fw-normal text-secondary">(JPG, PNG o WEBP · máx. 5 MB)</span></label>
                            <?php if ($qrImgPath !== null): ?>
                                <div class="text-center mb-2">
                                    <img src="<?= e($qrImgPath) ?>" alt="Código QR actual" class="rounded border bg-white p-1" style="max-height:130px;width:auto">
                                </div>
                            <?php endif; ?>
                            <input type="file" class="form-control form-control-sm js-file-validate" id="qrImageUpload" name="qr_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-bytes="5242880"
                                data-allowed-ext="jpg,jpeg,png,webp">
                            <?php if ($qrImgPath !== null): ?>
                                <div class="form-check mt-1">
                                    <input class="form-check-input" type="checkbox" id="resetQrImage" name="reset_qr_image" value="1">
                                    <label class="form-check-label small" for="resetQrImage">Quitar imagen QR actual</label>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-12"><label class="form-label small fw-bold" for="pmQrHolder">Titular</label>
                            <input type="text" class="form-control form-control-sm" id="pmQrHolder" name="pm[qr_code][holder_name]" maxlength="100" value="<?= e($qr['holder_name'] ?? '') ?>">
                        </div>
                        <div class="col-12"><label class="form-label small fw-bold" for="pmQrNotes">Notas / instrucciones</label>
                            <textarea class="form-control form-control-sm" id="pmQrNotes" name="pm[qr_code][notes]" maxlength="300" rows="2"><?= e($qr['notes'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-4">
            <span class="small text-secondary">
                <?php if (!empty($site['updated_at'])): ?>Última modificación: <?= e(format_bogota($site['updated_at'])) ?><?php if (($site['updated_by_email'] ?? '') !== ''): ?> por
                        <code><?= e($site['updated_by_email']) ?></code><?php endif; ?><?php endif; ?>
            </span>
            <button type="submit" class="btn btn-cn-red btn-sm px-4"><i class="bi bi-check2-circle me-1"></i>Guardar Medios de Pago</button>
        </div>
    </form>
</details>
