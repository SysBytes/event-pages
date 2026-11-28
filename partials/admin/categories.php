<!-- Categorías del Torneo -->
<details class="panel-card mb-4" id="categorias-admin"<?= $categoriesOpen ? ' open' : '' ?>>
    <summary class="p-3 fw-bold" style="cursor:pointer">
        <i class="bi bi-tags text-primary me-2"></i>Categorías del Torneo
        <span class="fw-normal small text-secondary">• Cupos, tarifas (por equipo o por jugador) y tamaño de roster</span>
    </summary>
    <?php
        $siteCategories = is_array($site['categories'] ?? null) ? $site['categories'] : [];
        $canDeleteCat   = count($siteCategories) > 1;
        $teamsByCat     = [];
        foreach ($teams as $t) {
            $cid = (string) ($t['category_id'] ?? '');
            if ($cid !== '') {
                $teamsByCat[$cid] = ($teamsByCat[$cid] ?? 0) + 1;
            }
        }
    ?>
    <div class="p-3 pt-0 border-top">
        <!-- Agregar nueva categoría -->
        <form method="post" action="<?= e($adminUrl) ?>" class="border rounded p-3 bg-light mt-3 mb-4">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="add_category">
            <input type="hidden" name="cat_enabled" value="1">
            <h6 class="small fw-bold text-uppercase mb-2"><i class="bi bi-plus-circle text-primary me-1"></i>Agregar categoría</h6>
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold" for="catNewName">Nombre *</label>
                    <input type="text" class="form-control form-control-sm" id="catNewName" name="cat_name" maxlength="60" placeholder="Ej. 5 vs 5 • Open" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold" for="catNewMode">Cobro *</label>
                    <select class="form-select form-select-sm" id="catNewMode" name="cat_pricing_mode">
                        <option value="per_team">Por equipo</option>
                        <option value="per_player">Por jugador</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold" for="catNewFee">Valor (COP) *</label>
                    <input type="number" class="form-control form-control-sm tnum" id="catNewFee" name="cat_fee_cop" min="1000" max="10000000" step="1000" placeholder="360000" required>
                </div>
                <div class="col-6 col-md-1">
                    <label class="form-label small fw-bold" for="catNewTeams">Cupos *</label>
                    <input type="number" class="form-control form-control-sm tnum" id="catNewTeams" name="cat_max_teams" min="1" max="500" placeholder="16" required>
                </div>
                <div class="col-6 col-md-1">
                    <label class="form-label small fw-bold" for="catNewMin">Mín. jug *</label>
                    <input type="number" class="form-control form-control-sm tnum" id="catNewMin" name="cat_min_players" min="1" max="30" placeholder="3" required>
                </div>
                <div class="col-6 col-md-1">
                    <label class="form-label small fw-bold" for="catNewMax">Máx. jug *</label>
                    <input type="number" class="form-control form-control-sm tnum" id="catNewMax" name="cat_max_players" min="1" max="30" placeholder="5" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-cn-blue btn-sm w-100"><i class="bi bi-plus-lg me-1"></i>Crear</button>
                </div>
                <div class="col-12 mt-2">
                    <input type="hidden" name="cat_show_spots" value="0">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="catNewShowSpots" name="cat_show_spots" value="1" checked>
                        <label class="form-check-label small text-secondary" for="catNewShowSpots">Mostrar leyenda de cupos disponibles en la página</label>
                    </div>
                </div>
            </div>
        </form>

        <!-- Categorías configuradas -->
        <div class="row g-3">
            <?php foreach ($siteCategories as $cat):
                $cid    = (string) ($cat['id'] ?? '');
                $cMode  = (string) ($cat['pricing_mode'] ?? 'per_team');
                $cCount = (int) ($teamsByCat[$cid] ?? 0);
            ?>
                <div class="col-md-6 col-xl-4">
                    <form method="post" action="<?= e($adminUrl) ?>" class="border rounded p-3 h-100 bg-white d-flex flex-column">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="update_category">
                        <input type="hidden" name="cat_id" value="<?= e($cid) ?>">

                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom">
                            <div class="overflow-hidden">
                                <strong class="small d-block text-truncate"><?= e($cat['name']) ?></strong>
                                <span class="badge text-bg-light border text-secondary"><?= e(pricing_mode_label($cMode)) ?></span>
                                <?php if ($cCount > 0): ?>
                                    <span class="badge text-bg-light border text-primary ms-1"><?= $cCount ?> eq.</span>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <input type="hidden" name="cat_enabled" value="0">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="catEn_<?= e($cid) ?>" name="cat_enabled" value="1"<?= !empty($cat['enabled']) ? ' checked' : '' ?> title="Activa">
                                    <label class="form-check-label small" for="catEn_<?= e($cid) ?>">Activa</label>
                                </div>
                                <?php if ($canDeleteCat && $cCount === 0): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" title="Eliminar categoría" data-delete-category="<?= e($cid) ?>" data-category-name="<?= e($cat['name']) ?>">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-12">
                                <label class="form-label small fw-bold mb-1">Nombre *</label>
                                <input type="text" class="form-control form-control-sm" name="cat_name" maxlength="60" required value="<?= e($cat['name']) ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold mb-1">Modalidad de cobro *</label>
                                <select class="form-select form-select-sm" name="cat_pricing_mode">
                                    <option value="per_team"<?= $cMode === 'per_team' ? ' selected' : '' ?>>Por equipo</option>
                                    <option value="per_player"<?= $cMode === 'per_player' ? ' selected' : '' ?>>Por jugador</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold mb-1">Valor (COP) *</label>
                                <input type="number" class="form-control form-control-sm tnum" name="cat_fee_cop" min="1000" max="10000000" step="1000" required value="<?= (int) $cat['fee_cop'] ?>">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-bold mb-1">Máx. equipos *</label>
                                <input type="number" class="form-control form-control-sm tnum" name="cat_max_teams" min="1" max="500" required value="<?= (int) $cat['max_teams'] ?>">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-bold mb-1">Mín. roster *</label>
                                <input type="number" class="form-control form-control-sm tnum" name="cat_min_players" min="1" max="30" required value="<?= (int) $cat['min_players'] ?>">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-bold mb-1">Máx. roster *</label>
                                <input type="number" class="form-control form-control-sm tnum" name="cat_max_players" min="1" max="30" required value="<?= (int) $cat['max_players'] ?>">
                            </div>
                            <div class="col-12 mt-2">
                                <input type="hidden" name="cat_show_spots" value="0">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="catSpots_<?= e($cid) ?>" name="cat_show_spots" value="1"<?= !empty($cat['show_spots']) ? ' checked' : '' ?>>
                                    <label class="form-check-label small text-secondary" for="catSpots_<?= e($cid) ?>">Mostrar cupos disponibles</label>
                                </div>
                            </div>
                        </div>

                        <div class="mt-auto pt-2">
                            <button type="submit" class="btn btn-cn-red btn-sm w-100"><i class="bi bi-check2 me-1"></i>Guardar categoría</button>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</details>
