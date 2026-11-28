<!-- Tarjetas resumen -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl">
        <div class="stat-card">
            <div class="stat-label">Total Equipos</div>
            <div class="stat-val tnum"><span id="mTotal"><?= (int) $metrics['total'] ?></span> <small class="fs-6 text-secondary fw-normal">/ <?= (int) $metrics['max'] ?></small></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="stat-card accent-green">
            <div class="stat-label">Confirmados</div>
            <div class="stat-val tnum text-success" id="mConfirmed"><?= (int) $metrics['confirmado'] ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="stat-card accent-amber">
            <div class="stat-label">Confirmando</div>
            <div class="stat-val tnum text-warning-emphasis" id="mConfirming"><?= (int) $metrics['confirmando'] ?></div>
        </div>
    </div>
    <div class="col-6 col-md-6 col-xl">
        <div class="stat-card accent-red">
            <div class="stat-label">Pendientes de Pago</div>
            <div class="stat-val tnum text-danger" id="mPending"><?= (int) $metrics['pendiente'] ?></div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl">
        <div class="stat-card accent-green">
            <div class="stat-label">Recaudo Confirmado</div>
            <div class="stat-val tnum" id="mRevenue"><?= e($metrics['revenue_fmt']) ?></div>
            <div class="small text-secondary tnum" id="mRevenueSub"><?= e($metrics['revenue_subtitle']) ?></div>
        </div>
    </div>
</div>

<!-- Filtros + Buscador -->
<div class="panel-card p-3 mb-3">
    <div class="row g-3 align-items-center">
        <div class="col-lg-7">
            <div class="btn-group flex-wrap" role="group" aria-label="Filtrar por estado" id="statusFilters">
                <button type="button" class="btn btn-sm btn-dark active" data-filter="all">Todos</button>
                <button type="button" class="btn btn-sm btn-outline-success" data-filter="confirmado">Confirmado</button>
                <button type="button" class="btn btn-sm btn-outline-warning" data-filter="confirmando">Confirmando</button>
                <button type="button" class="btn btn-sm btn-outline-danger" data-filter="pendiente">Pendiente</button>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="bi bi-search text-secondary"></i></span>
                <input type="search" class="form-control" id="adminSearch" placeholder="Buscar por equipo, categoría, capitán, correo o referencia...">
            </div>
        </div>
    </div>
</div>

<!-- Tabla de equipos -->
<div class="panel-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 admin-table">
            <thead>
                <tr>
                    <th># / Ref</th>
                    <th>Equipo</th>
                    <th>Capitán y Contacto</th>
                    <th>Jugadores</th>
                    <th>Estado</th>
                    <th>Auditoría</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody id="adminTableBody"></tbody>
        </table>
    </div>
</div>
