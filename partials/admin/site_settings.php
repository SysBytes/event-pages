<!-- Personalizar sitio: hero, evento y visibilidad -->
<details class="panel-card mb-4" id="personalizar" <?= $siteOpen ? ' open' : '' ?>>
    <summary class="p-3 fw-bold" style="cursor:pointer"><i class="bi bi-sliders text-primary me-2"></i>Personalizar sitio <span class="fw-normal small text-secondary">• Hero, datos del evento y secciones visibles</span></summary>
    <form method="post" action="<?= e($adminUrl) ?>" enctype="multipart/form-data" class="p-3 pt-0 border-top" id="siteForm">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="save_site">

        <div class="row g-4 mt-0">
            <div class="col-lg-6">
                <h6 class="small fw-bold text-uppercase mt-3">Textos del Hero</h6>
                <div class="row g-2">
                    <div class="col-12"><label class="form-label small fw-bold" for="hBadge">Subtítulo superior</label>
                        <input type="text" class="form-control form-control-sm" id="hBadge" name="hero[badge]" maxlength="120" value="<?= e($site['hero']['badge']) ?>">
                    </div>
                    <div class="col-12"><label class="form-label small fw-bold" for="hTitle">Título (línea 1) *</label>
                        <input type="text" class="form-control form-control-sm" id="hTitle" name="hero[title]" maxlength="80" required value="<?= e($site['hero']['title']) ?>">
                    </div>
                    <div class="col-12"><label class="form-label small fw-bold" for="hSub">Título destacado (línea 2, color primario)</label>
                        <input type="text" class="form-control form-control-sm" id="hSub" name="hero[subtitle]" maxlength="80" value="<?= e($site['hero']['subtitle']) ?>">
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <h6 class="small fw-bold text-uppercase mt-3">Datos del evento</h6>
                <div class="row g-2">
                    <div class="col-12"><label class="form-label small fw-bold" for="eTitleShort">Nombre del torneo *</label>
                        <input type="text" class="form-control form-control-sm" id="eTitleShort" name="event[title_short]" maxlength="100" required value="<?= e($site['event']['title_short'] ?? $ev['title_short']) ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold mb-1" for="siteLogo">Logo del sitio (navbar y footer) <span class="fw-normal text-secondary">(PNG, WEBP o JPG · máx. 5 MB)</span></label>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <img src="<?= e($ev['logo']) ?>" alt="Logo actual" class="rounded border bg-light p-1" style="height:44px;width:auto;max-width:120px;object-fit:contain">
                            <div class="flex-grow-1" style="min-width:180px">
                                <input type="file" class="form-control form-control-sm js-file-validate" id="siteLogo" name="site_logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-bytes="5242880"
                                    data-allowed-ext="jpg,jpeg,png,webp">
                                <?php $defaultLogoPath = (string) ((require dirname(__DIR__, 2) . '/src/config.php')['event']['logo'] ?? 'assets/img/pit-logo.png'); ?>
                                <?php if (($site['event']['logo_path'] ?? $defaultLogoPath) !== $defaultLogoPath): ?>
                                    <div class="form-check mt-1">
                                        <input class="form-check-input" type="checkbox" id="resetSiteLogo" name="reset_site_logo" value="1">
                                        <label class="form-check-label small" for="resetSiteLogo">Restaurar logo predeterminado</label>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <?php $hasCustomFav = !empty($site['event']['favicon_path']) && $siteStore && $siteStore->publicFileExists($site['event']['favicon_path']); ?>
                        <label class="form-label small fw-bold mb-1" for="siteFavicon">Favicon <span class="fw-normal text-secondary">(ICO, PNG, WEBP o JPG · opcional, si no se sube usa el logo)</span></label>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <img src="<?= e($ev['favicon'] ?? $ev['logo']) ?>" alt="Favicon actual" class="rounded border bg-light p-1" style="height:36px;width:36px;object-fit:contain">
                            <div class="flex-grow-1" style="min-width:180px">
                                <input type="file" class="form-control form-control-sm js-file-validate" id="siteFavicon" name="site_favicon" accept=".ico,.png,.webp,.jpg,.jpeg,image/x-icon,image/png,image/webp,image/jpeg"
                                    data-max-bytes="5242880" data-allowed-ext="ico,png,webp,jpg,jpeg">
                                <?php if ($hasCustomFav): ?>
                                    <div class="form-check mt-1">
                                        <input class="form-check-input" type="checkbox" id="resetSiteFavicon" name="reset_site_favicon" value="1">
                                        <label class="form-check-label small" for="resetSiteFavicon">Quitar favicon personalizado (usar el logo)</label>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-7"><label class="form-label small fw-bold" for="eDate">Fecha (texto) *</label>
                        <input type="text" class="form-control form-control-sm" id="eDate" name="event[date_label]" maxlength="80" required value="<?= e($site['event']['date_label']) ?>">
                    </div>
                    <div class="col-md-5"><label class="form-label small fw-bold" for="eTime">Hora (texto) *</label>
                        <input type="text" class="form-control form-control-sm" id="eTime" name="event[time_label]" maxlength="40" required value="<?= e($site['event']['time_label']) ?>">
                    </div>
                    <div class="col-md-6"><label class="form-label small fw-bold" for="eVenue">Lugar *</label>
                        <input type="text" class="form-control form-control-sm" id="eVenue" name="event[venue_name]" maxlength="120" required value="<?= e($site['event']['venue_name']) ?>">
                    </div>
                    <div class="col-md-6"><label class="form-label small fw-bold" for="eFee">Inscripción (COP) *</label>
                        <input type="number" class="form-control form-control-sm tnum" id="eFee" name="event[fee_cop]" min="1000" max="10000000" step="1000" required value="<?= (int) $site['event']['fee_cop'] ?>">
                    </div>
                    <div class="col-12"><label class="form-label small fw-bold" for="eUrl">Enlace del lugar (Maps) *</label>
                        <input type="url" class="form-control form-control-sm" id="eUrl" name="event[venue_url]" maxlength="500" required value="<?= e($site['event']['venue_url']) ?>">
                    </div>
                    <div class="col-12"><label class="form-label small fw-bold" for="eCd">Cuenta regresiva hasta (hora de Bogotá) *</label>
                        <input type="datetime-local" class="form-control form-control-sm" id="eCd" name="event[countdown_target]" required value="<?= e($cdLocal) ?>">
                    </div>
                </div>
                <div class="form-text">Este valor se muestra en la landing, el modal de pago y el recaudo del panel.</div>
            </div>
        </div>

        <h6 class="small fw-bold text-uppercase mt-4 mb-1">Imágenes del Hero / Slider</h6>
        <p class="small text-secondary mb-2">Marca <strong>1 imagen</strong> para fondo fijo o <strong>2 o más</strong> para activar el slideshow automático. La marcada como <strong>Principal</strong> aparecerá primero.</p>
        <div class="row g-2 mb-2">
            <?php $canDeleteHero = count($heroImages) > 1; ?>
            <?php foreach ($heroImages as $i => $img):
                $isSelected = in_array($img['path'], $site['hero']['images'] ?? [], true);
                $isActive = $img['path'] === ($site['hero']['active_image'] ?? '');
                ?>
                <div class="col-6 col-md-4 col-xl-3">
                    <div class="border rounded p-2 h-100 <?= $isSelected ? 'border-primary bg-primary-subtle bg-opacity-10' : 'bg-white' ?>">
                        <div class="position-relative mb-2">
                            <label class="d-block mb-0" for="hsel<?= $i ?>" style="cursor:pointer">
                                <img src="<?= e($img['path']) ?>" alt="" class="w-100 rounded" style="height:84px;object-fit:cover" loading="lazy">
                                <span class="d-block small text-truncate mt-1 fw-semibold" title="<?= e($img['path']) ?>"><?= e($img['group']) ?> · <?= e(basename($img['path'])) ?></span>
                            </label>
                            <?php if ($canDeleteHero): ?>
                                <button type="button" class="btn btn-sm btn-light border text-danger position-absolute top-0 end-0 m-1 px-1 py-0" title="Eliminar imagen" aria-label="Eliminar <?= e(basename($img['path'])) ?>"
                                    data-delete-hero-image="<?= e($img['path']) ?>">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 pt-1 border-top">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" name="hero_images[]" id="hsel<?= $i ?>" value="<?= e($img['path']) ?>" <?= $isSelected ? ' checked' : '' ?>>
                                <label class="form-check-label small" for="hsel<?= $i ?>">Mostrar</label>
                            </div>
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="radio" name="active_image" id="himg<?= $i ?>" value="<?= e($img['path']) ?>" <?= $isActive ? ' checked' : '' ?>>
                                <label class="form-check-label small" for="himg<?= $i ?>">Principal</label>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label small fw-bold" for="heroUpload">Subir nueva imagen <span class="fw-normal text-secondary">(JPG, PNG o WEBP · máx. 5 MB · se añade y activa al guardar)</span></label>
                <input type="file" class="form-control form-control-sm js-file-validate" id="heroUpload" name="hero_upload" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-bytes="5242880"
                    data-allowed-ext="jpg,jpeg,png,webp">
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-4 mb-2">
            <h6 class="small fw-bold text-uppercase mb-0">Paleta de colores del sitio</h6>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="resetThemeColors">Restaurar colores originales</button>
        </div>
        <?php
        $themeFields = [
            'primary' => ['Primario', '#cf2a30'],
            'primary_dark' => ['Primario oscuro (hover)', '#a81f24'],
            'secondary' => ['Secundario', '#236ea4'],
            'secondary_dark' => ['Secundario oscuro (hover)', '#19527c'],
        ];
        ?>
        <div class="row g-2 mb-3">
            <?php foreach ($themeFields as $tk => [$tLabel, $tDef]):
                $tVal = (string) ($site['theme'][$tk] ?? $tDef); ?>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-bold mb-1" for="th_<?= e($tk) ?>"><?= e($tLabel) ?></label>
                    <div class="input-group input-group-sm">
                        <input type="color" class="form-control form-control-color js-theme-color" id="th_<?= e($tk) ?>" name="theme[<?= e($tk) ?>]" value="<?= e($tVal) ?>" data-default="<?= e($tDef) ?>" title="<?= e($tLabel) ?>">
                        <input type="text" class="form-control font-monospace js-theme-hex" value="<?= e($tVal) ?>" maxlength="7" aria-label="Código hexadecimal de <?= e($tLabel) ?>">
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <h6 class="small fw-bold text-uppercase mt-4">Secciones visibles en la landing</h6>
        <div class="row g-2">
            <?php foreach ($visLabels as $k => [$label, $hint]): ?>
                <div class="col-md-6 col-xl-3">
                    <input type="hidden" name="vis[<?= e($k) ?>]" value="0">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="vis_<?= e($k) ?>" name="vis[<?= e($k) ?>]" value="1" <?= !empty($site['sections_visibility'][$k]) ? ' checked' : '' ?>>
                        <label class="form-check-label small fw-bold" for="vis_<?= e($k) ?>"><?= e($label) ?></label>
                        <?php if ($hint !== ''): ?>
                            <div class="form-text mt-0"><?= e($hint) ?></div><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-4">
            <span class="small text-secondary">
                <?php if (!empty($site['updated_at'])): ?>Última modificación: <?= e(format_bogota($site['updated_at'])) ?><?php if (($site['updated_by_email'] ?? '') !== ''): ?> por
                        <code><?= e($site['updated_by_email']) ?></code><?php endif; ?><?php endif; ?>
            </span>
            <button type="submit" class="btn btn-cn-red btn-sm px-4"><i class="bi bi-check2-circle me-1"></i>Guardar cambios</button>
        </div>
    </form>
</details>
