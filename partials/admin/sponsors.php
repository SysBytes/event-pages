<!-- Sponsors / Aliados -->
<details class="panel-card mb-4" id="sponsors-admin" <?= $sponsorsOpen ? ' open' : '' ?>>
    <summary class="p-3 fw-bold" style="cursor:pointer">
        <i class="bi bi-award text-primary me-2"></i>Sponsors / Aliados
        <span class="fw-normal small text-secondary">• Nombre, logo y enlace de patrocinadores</span>
    </summary>
    <?php $siteSponsors = is_array($site['sponsors'] ?? null) ? $site['sponsors'] : []; ?>
    <div class="p-3 pt-0 border-top">
        <!-- Agregar nuevo sponsor -->
        <form method="post" action="<?= e($adminUrl) ?>" enctype="multipart/form-data" class="border rounded p-3 bg-light mt-3 mb-4">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="add_sponsor">
            <h6 class="small fw-bold text-uppercase mb-2"><i class="bi bi-plus-circle text-primary me-1"></i>Agregar sponsor</h6>
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold" for="spNewName">Nombre *</label>
                    <input type="text" class="form-control form-control-sm" id="spNewName" name="sponsor_name" maxlength="80" placeholder="Ej. HK Army" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold" for="spNewUrl">URL (opcional)</label>
                    <input type="url" class="form-control form-control-sm" id="spNewUrl" name="sponsor_url" maxlength="500" placeholder="https://...">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold" for="spNewLogo">Logo <span class="fw-normal text-secondary">(JPG/PNG/WEBP · máx. 5 MB)</span></label>
                    <input type="file" class="form-control form-control-sm js-file-validate" id="spNewLogo" name="sponsor_logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-bytes="5242880"
                        data-allowed-ext="jpg,jpeg,png,webp">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-cn-blue btn-sm w-100"><i class="bi bi-plus-lg me-1"></i>Agregar</button>
                </div>
            </div>
        </form>

        <!-- Sponsors actuales -->
        <?php if ($siteSponsors === []): ?>
            <div class="border rounded p-3 bg-light small text-secondary">No hay sponsors registrados. La sección se ocultará automáticamente en la landing hasta que agregues al menos uno.</div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($siteSponsors as $sp):
                    $spId = (string) ($sp['id'] ?? '');
                    $spLogo = (string) ($sp['logo'] ?? '');
                    $hasLogo = $spLogo !== '' && $siteStore && $siteStore->publicFileExists($spLogo);
                    ?>
                    <div class="col-md-6 col-xl-4">
                        <form method="post" action="<?= e($adminUrl) ?>" enctype="multipart/form-data" class="border rounded p-3 h-100 bg-white d-flex flex-column">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                            <input type="hidden" name="action" value="update_sponsor">
                            <input type="hidden" name="sponsor_id" value="<?= e($spId) ?>">

                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom">
                                <div class="d-flex align-items-center gap-2 overflow-hidden">
                                    <?php if ($hasLogo): ?>
                                        <img src="<?= e($spLogo) ?>" alt="<?= e($sp['name']) ?>" class="rounded border bg-light p-1" style="height:40px;width:64px;object-fit:contain">
                                    <?php else: ?>
                                        <span class="badge text-bg-light border text-secondary">Sin logo</span>
                                    <?php endif; ?>
                                    <strong class="small text-truncate"><?= e($sp['name']) ?></strong>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" title="Eliminar sponsor" data-delete-sponsor="<?= e($spId) ?>" data-sponsor-name="<?= e($sp['name']) ?>">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>

                            <div class="mb-2">
                                <label class="form-label small fw-bold mb-1">Nombre *</label>
                                <input type="text" class="form-control form-control-sm" name="sponsor_name" maxlength="80" required value="<?= e($sp['name']) ?>">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold mb-1">URL</label>
                                <input type="url" class="form-control form-control-sm" name="sponsor_url" maxlength="500" placeholder="https://..." value="<?= e($sp['url'] ?? '') ?>">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold mb-1">Reemplazar logo <span class="fw-normal text-secondary">(máx. 5 MB)</span></label>
                                <input type="file" class="form-control form-control-sm js-file-validate" name="sponsor_logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-bytes="5242880" data-allowed-ext="jpg,jpeg,png,webp">
                                <?php if ($hasLogo): ?>
                                    <div class="form-check mt-1">
                                        <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="rmLogo_<?= e($spId) ?>">
                                        <label class="form-check-label small" for="rmLogo_<?= e($spId) ?>">Quitar logo (mostrar solo nombre)</label>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="mt-auto pt-2">
                                <button type="submit" class="btn btn-cn-red btn-sm w-100"><i class="bi bi-check2 me-1"></i>Guardar cambios</button>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</details>
