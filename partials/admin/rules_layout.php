<!-- Reglamento (.pdf) y Layout de Cancha (1 a 4 imágenes) -->
<details class="panel-card mb-4" id="reglas-layout" <?= $rulesOpen ? ' open' : '' ?>>
    <summary class="p-3 fw-bold" style="cursor:pointer">
        <i class="bi bi-file-earmark-pdf text-danger me-2"></i>Reglamento y Layout de Cancha
        <span class="fw-normal small text-secondary">• PDF de reglas y galería de 1 a 4 imágenes del campo</span>
    </summary>
    <div class="p-3 pt-0 border-top">
        <div class="row g-4 mt-0">
            <!-- Columna 1: Reglamento Oficial (.pdf) -->
            <div class="col-lg-5">
                <form method="post" action="<?= e($adminUrl) ?>" enctype="multipart/form-data" class="h-100 d-flex flex-column">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="save_rules">
                    <h6 class="small fw-bold text-uppercase mt-3">Reglamento Oficial (.pdf)</h6>
                    <div class="mb-3">
                        <label class="form-label small fw-bold" for="rulesTitle">Título del modal *</label>
                        <input type="text" class="form-control form-control-sm" id="rulesTitle" name="rules_title" maxlength="120" required value="<?= e($site['rules']['title'] ?? 'Reglamento Oficial') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold d-block">Archivo actual</label>
                        <?php if ($rulesPdfPath !== null): ?>
                            <div class="border rounded p-2 bg-light d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <span class="small text-truncate fw-semibold" title="<?= e($rulesPdfPath) ?>">
                                    <i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i><?= e(basename($rulesPdfPath)) ?>
                                </span>
                                <div class="d-flex gap-1">
                                    <a href="<?= e($rulesPdfPath) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary py-0 px-2">Ver PDF</a>
                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" id="deleteRulesPdfBtn">Eliminar</button>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="border rounded p-2 bg-light small text-secondary">Aún no se ha subido ningún PDF de reglamento.</div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold" for="rulesPdf">Subir / reemplazar PDF <span class="fw-normal text-secondary">(solo .pdf · máx. 10 MB)</span></label>
                        <input type="file" class="form-control form-control-sm js-file-validate" id="rulesPdf" name="rules_pdf" accept=".pdf,application/pdf" data-max-bytes="10485760" data-allowed-ext="pdf">
                    </div>
                    <div class="mt-auto">
                        <button type="submit" class="btn btn-cn-blue btn-sm px-3"><i class="bi bi-upload me-1"></i>Guardar Reglamento</button>
                    </div>
                </form>
            </div>

            <!-- Columna 2: Layout de Cancha (1 a 4 imágenes) -->
            <div class="col-lg-7">
                <form method="post" action="<?= e($adminUrl) ?>" enctype="multipart/form-data" id="layoutForm">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="save_layout">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 mb-2">
                        <h6 class="small fw-bold text-uppercase mb-0">Layout de Cancha (1 a 4 imágenes)</h6>
                        <?php
                        $selectedLayout = array_values(array_filter(
                            (array) ($site['layout']['images'] ?? []),
                            static fn(mixed $p): bool => is_string($p) && in_array($p, $layoutGallery, true)
                        ));
                        ?>
                        <span class="badge text-bg-light border text-dark" id="layoutCountBadge">Seleccionadas: <?= count($selectedLayout) ?> / 4</span>
                    </div>
                    <div class="alert alert-warning py-2 small d-none" id="layoutLimitAlert" role="alert">
                        Solo puedes seleccionar un máximo de <strong>4 imágenes</strong> para el Layout de Cancha. Desmarca alguna antes de agregar otra.
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold" for="layoutTitle">Título del modal *</label>
                        <input type="text" class="form-control form-control-sm" id="layoutTitle" name="layout_title" maxlength="120" required value="<?= e($site['layout']['title'] ?? 'Layout de Cancha') ?>">
                    </div>

                    <?php if ($layoutGallery !== []): ?>
                        <div class="row g-2 mb-3">
                            <?php foreach ($layoutGallery as $i => $lPath):
                                $selPos = array_search($lPath, $selectedLayout, true);
                                $isSel = $selPos !== false;
                                $ordVal = $isSel ? ($selPos + 1) : ($i + 1);
                                ?>
                                <div class="col-6 col-md-4 col-xl-3">
                                    <div class="border rounded p-2 h-100 <?= $isSel ? 'border-primary bg-primary-subtle bg-opacity-10' : 'bg-white' ?>">
                                        <div class="position-relative mb-2">
                                            <label class="d-block mb-0" for="lsel<?= $i ?>" style="cursor:pointer">
                                                <img src="<?= e($lPath) ?>" alt="" class="w-100 rounded" style="height:76px;object-fit:cover" loading="lazy">
                                                <span class="d-block small text-truncate mt-1 fw-semibold" title="<?= e($lPath) ?>"><?= e(basename($lPath)) ?></span>
                                            </label>
                                            <button type="button" class="btn btn-sm btn-light border text-danger position-absolute top-0 end-0 m-1 px-1 py-0" title="Eliminar imagen" aria-label="Eliminar <?= e(basename($lPath)) ?>"
                                                data-delete-layout-image="<?= e($lPath) ?>">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between gap-1 pt-1 border-top">
                                            <div class="form-check mb-0">
                                                <input class="form-check-input js-layout-check" type="checkbox" name="layout_images[]" id="lsel<?= $i ?>" value="<?= e($lPath) ?>" <?= $isSel ? ' checked' : '' ?>>
                                                <label class="form-check-label small" for="lsel<?= $i ?>">Usar</label>
                                            </div>
                                            <div class="d-flex align-items-center gap-1" title="Orden de aparición (1 a 4)">
                                                <span class="small text-secondary">#</span>
                                                <input type="number" class="form-control form-control-sm px-1 py-0 text-center" style="width:44px" name="layout_order[<?= e($lPath) ?>]" min="1" max="99" value="<?= (int) $ordVal ?>"
                                                    aria-label="Orden de <?= e(basename($lPath)) ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="border rounded p-3 bg-light small text-secondary mb-3">
                            Aún no hay imágenes de layout cargadas. Sube entre 1 y 4 imágenes a continuación.
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label small fw-bold" for="layoutUploads">Subir imágenes de layout <span class="fw-normal text-secondary">(JPG, PNG o WEBP · máx. 5 MB c/u · puedes elegir varias)</span></label>
                        <input type="file" class="form-control form-control-sm js-file-validate" id="layoutUploads" name="layout_uploads[]" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-bytes="5242880"
                            data-allowed-ext="jpg,jpeg,png,webp" data-layout-max="4" multiple>
                    </div>
                    <button type="submit" class="btn btn-cn-red btn-sm px-3"><i class="bi bi-check2-circle me-1"></i>Guardar Layout</button>
                </form>
            </div>
        </div>
    </div>
</details>
