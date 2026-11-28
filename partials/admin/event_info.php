<!-- Información del Evento -->
<details class="panel-card mb-4" id="info-evento" <?= $eventInfoOpen ? ' open' : '' ?>>
    <summary class="p-3 fw-bold" style="cursor:pointer">
        <i class="bi bi-info-circle text-primary me-2"></i>Información del Evento
        <span class="fw-normal small text-secondary">• Descripción, características del torneo, imagen y tarjetas resumen</span>
    </summary>
    <?php
    $ei = is_array($site['event_info'] ?? null) ? $site['event_info'] : [];
    $eiImg = (string) ($ei['image'] ?? 'assets/img/img-players.png');
    if ($siteStore && !$siteStore->publicFileExists($eiImg)) {
        $eiImg = 'assets/img/img-players.png';
    }
    $eiHighlights = is_array($ei['highlights'] ?? null) ? $ei['highlights'] : [];
    ?>
    <form method="post" action="<?= e($adminUrl) ?>" enctype="multipart/form-data" class="p-3 pt-0 border-top">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="save_event_info">

        <div class="row g-4 mt-0">
            <div class="col-lg-6">
                <h6 class="small fw-bold text-uppercase mt-3">Textos principales</h6>
                <div class="row g-2">
                    <div class="col-12"><label class="form-label small fw-bold" for="eiSub">Subtítulo superior *</label>
                        <input type="text" class="form-control form-control-sm" id="eiSub" name="ei[subtitle]" maxlength="80" required value="<?= e($ei['subtitle'] ?? 'Información del Torneo') ?>">
                    </div>
                    <div class="col-md-6"><label class="form-label small fw-bold" for="eiTitle">Título (línea 1) *</label>
                        <input type="text" class="form-control form-control-sm" id="eiTitle" name="ei[title]" maxlength="80" required value="<?= e($ei['title'] ?? 'Copa Navidad') ?>">
                    </div>
                    <div class="col-md-6"><label class="form-label small fw-bold" for="eiHigh">Título destacado (línea 2)</label>
                        <input type="text" class="form-control form-control-sm" id="eiHigh" name="ei[title_highlight]" maxlength="80" value="<?= e($ei['title_highlight'] ?? '3 vs 3 • D500') ?>">
                    </div>
                    <div class="col-12"><label class="form-label small fw-bold" for="eiDesc">Descripción</label>
                        <textarea class="form-control form-control-sm" id="eiDesc" name="ei[description]" maxlength="600" rows="4"><?= e($ei['description'] ?? '') ?></textarea>
                    </div>
                </div>

                <h6 class="small fw-bold text-uppercase mt-4">Tarjetas de resumen</h6>
                <div class="row g-2">
                    <div class="col-md-6"><label class="form-label small fw-bold" for="eiCong">Hora reunión capitanes *</label>
                        <input type="text" class="form-control form-control-sm" id="eiCong" name="ei[congresillo]" maxlength="40" required value="<?= e($ei['congresillo'] ?? '7:30 AM') ?>">
                    </div>
                    <div class="col-md-6"><label class="form-label small fw-bold" for="eiCity">Ciudad *</label>
                        <input type="text" class="form-control form-control-sm" id="eiCity" name="ei[city]" maxlength="80" required value="<?= e($ei['city'] ?? 'Bogotá, Colombia') ?>">
                    </div>
                    <div class="col-12"><label class="form-label small fw-bold" for="eiDateNote">Texto tarjeta de fecha <span class="fw-normal text-secondary">(acepta saltos de línea)</span></label>
                        <textarea class="form-control form-control-sm" id="eiDateNote" name="ei[card_date_note]" maxlength="160" rows="2"><?= e($ei['card_date_note'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="d-flex align-items-center justify-content-between mt-3 mb-2">
                    <h6 class="small fw-bold text-uppercase mb-0">Características del torneo</h6>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="eiAddHighlight">+ Agregar punto</button>
                </div>
                <div id="eiHighlightsWrap" class="d-flex flex-column gap-2 mb-2">
                    <?php foreach ($eiHighlights as $row): ?>
                        <div class="input-group input-group-sm js-hl-row">
                            <input type="text" class="form-control" name="ei_hl_label[]" placeholder="Etiqueta (ej. Categoría)" maxlength="60" value="<?= e($row['label'] ?? '') ?>" style="max-width:42%">
                            <input type="text" class="form-control" name="ei_hl_value[]" placeholder="Detalle" maxlength="180" value="<?= e($row['value'] ?? '') ?>">
                            <button type="button" class="btn btn-outline-danger js-hl-del" title="Quitar">&times;</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="form-text mb-4">El punto de <strong>Inscripción</strong> se agrega automáticamente con la tarifa y cupo máximo configurados.</div>

                <h6 class="small fw-bold text-uppercase">Imagen de la sección</h6>
                <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                    <img src="<?= e($eiImg) ?>" alt="" class="rounded border bg-light" style="height:88px;width:132px;object-fit:cover">
                    <div class="flex-grow-1" style="min-width:220px">
                        <label class="form-label small fw-bold mb-1" for="eventImage">Reemplazar imagen <span class="fw-normal text-secondary">(JPG, PNG o WEBP · máx. 5 MB)</span></label>
                        <input type="file" class="form-control form-control-sm mb-2 js-file-validate" id="eventImage" name="event_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-bytes="5242880"
                            data-allowed-ext="jpg,jpeg,png,webp">
                        <?php if ($eiImg !== 'assets/img/img-players.png'): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="resetEventImage" name="reset_event_image" value="1">
                                <label class="form-check-label small" for="resetEventImage">Restaurar imagen predeterminada</label>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end mt-4">
            <button type="submit" class="btn btn-cn-red btn-sm px-4"><i class="bi bi-check2-circle me-1"></i>Guardar Información del Evento</button>
        </div>
    </form>
</details>
