/* Panel Administrativo — Copa Navidad 3v3 */
(() => {
  'use strict';

  const tbody = document.getElementById('adminTableBody');
  if (!tbody || !window.bootstrap) return;

  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const alertBox = document.getElementById('adminAlert');
  const searchEl = document.getElementById('adminSearch');
  const filtersEl = document.getElementById('statusFilters');

  const MIN_PLAYERS = 3;
  const MAX_PLAYERS = 5;
  const STATUS_LABELS = {
    confirmado: 'Confirmado',
    confirmando: 'Confirmando',
    pendiente: 'Pendiente de Pago',
  };

  const teamsDataEl = document.getElementById('adminTeamsData');
  let teams = [];
  if (teamsDataEl) {
    try { teams = JSON.parse(teamsDataEl.textContent || '[]'); } catch { teams = []; }
  } else if (Array.isArray(window.ADMIN_TEAMS)) {
    teams = window.ADMIN_TEAMS;
  }
  let activeFilter = 'all';
  let alertTimer = null;

  function showAlert(el, type, msg, errors) {
    el.className = `alert alert-${type}`;
    el.replaceChildren();
    const strong = document.createElement('strong');
    strong.textContent = msg;
    el.appendChild(strong);
    const list = errors ? Object.values(errors).filter(m => m && m !== msg) : [];
    if (list.length) {
      const ul = document.createElement('ul');
      ul.className = 'mb-0 mt-1 ps-3 small';
      list.forEach(m => { const li = document.createElement('li'); li.textContent = m; ul.appendChild(li); });
      el.appendChild(ul);
    }
    el.classList.remove('d-none');
  }

  function flash(type, msg) {
    clearTimeout(alertTimer);
    showAlert(alertBox, type, msg);
    alertTimer = setTimeout(() => alertBox.classList.add('d-none'), 5000);
  }

  async function api(url, payload) {
    try {
      const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf },
        body: JSON.stringify(payload),
      });
      const json = await res.json();
      return json && typeof json.success === 'boolean' ? json : { success: false, message: 'Respuesta inválida.', data: {} };
    } catch {
      return { success: false, message: 'Error de red al conectar con el servidor.', data: {} };
    }
  }

  function updateMetrics(m) {
    if (!m) return;
    document.getElementById('mTotal').textContent = m.total;
    document.getElementById('mConfirmed').textContent = m.confirmado;
    document.getElementById('mConfirming').textContent = m.confirmando;
    document.getElementById('mPending').textContent = m.pendiente;
    document.getElementById('mRevenue').textContent = m.revenue_fmt;
  }

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  }

  function renderTable() {
    tbody.replaceChildren();
    const q = (searchEl.value || '').trim().toLowerCase();

    const filtered = teams.filter(t => {
      if (activeFilter !== 'all' && t.status !== activeFilter) return false;
      if (!q) return true;
      const hay = [t.name, t.captain_name, t.captain_email, t.reference_code].join(' ').toLowerCase();
      return hay.includes(q);
    });

    if (!filtered.length) {
      const tr = document.createElement('tr');
      const td = el('td', 'text-center text-secondary py-5', teams.length ? 'No hay equipos que coincidan con el filtro.' : 'Aún no hay equipos registrados.');
      td.colSpan = 7;
      tr.appendChild(td);
      tbody.appendChild(tr);
      return;
    }

    filtered.forEach((t, idx) => {
      const tr = document.createElement('tr');

      // # / Referencia
      const tdRef = document.createElement('td');
      tdRef.append(
        el('div', 'fw-bold tnum', String(idx + 1).padStart(2, '0')),
        el('code', 'small', t.reference_code || '')
      );

      // Nombre
      const tdName = el('td', 'fw-semibold', t.name);

      // Capitán / contacto
      const tdCap = document.createElement('td');
      tdCap.append(
        el('div', 'fw-medium', t.captain_name),
        el('div', 'small text-secondary', `${t.captain_email || '—'} · ${t.captain_phone || '—'}`)
      );

      // Jugadores
      const players = (t.roster || []).map(p => p.name);
      const tdPlayers = document.createElement('td');
      tdPlayers.append(
        el('span', 'badge text-bg-light border tnum', `${players.length} jug.`),
        el('div', 'small text-secondary mt-1', players.join(', '))
      );

      // Estado + selector rápido
      const tdStatus = document.createElement('td');
      const badge = el('span', `status-pill status-${t.status} mb-1`, STATUS_LABELS[t.status] || t.status);
      const sel = document.createElement('select');
      sel.className = 'form-select form-select-sm mt-1';
      sel.style.minWidth = '155px';
      sel.setAttribute('aria-label', `Cambiar estado de ${t.name}`);
      ['pendiente', 'confirmando', 'confirmado'].forEach(st => {
        const opt = new Option(STATUS_LABELS[st], st, false, t.status === st);
        sel.add(opt);
      });
      sel.addEventListener('change', async () => {
        const nextStatus = sel.value;
        sel.disabled = true;
        const res = await api('api/admin-team-status.php', { id: t.id, status: nextStatus });
        sel.disabled = false;
        if (!res.success) {
          sel.value = t.status;
          flash('danger', res.message);
          return;
        }
        Object.assign(t, res.data.team, { created_fmt: res.data.created_fmt, updated_fmt: res.data.updated_fmt });
        updateMetrics(res.data.metrics);
        renderTable();
        flash('success', `${t.name}: ${STATUS_LABELS[t.status]}`);
      });
      tdStatus.append(badge, sel);
      if (t.payment_report && typeof t.payment_report === 'object') {
        const pr = t.payment_report;
        const mMap = { savings_account: 'Cuenta de ahorros', bre_b: 'Transferencia Bre-B', qr_code: 'Código QR' };
        const viewPayBtn = el('button', 'btn btn-sm btn-outline-success mt-1 w-100');
        viewPayBtn.type = 'button';
        viewPayBtn.innerHTML = `<i class="bi bi-receipt me-1"></i>Ver pago (${mMap[pr.method] || pr.method || 'Manual'})`;
        viewPayBtn.addEventListener('click', () => openPaymentModal(t));
        tdStatus.append(viewPayBtn);
      }

      // Auditoría
      const tdAudit = document.createElement('td');
      tdAudit.className = 'small text-secondary';
      tdAudit.append(
        el('div', 'tnum', `Creado: ${t.created_fmt || '—'}`),
        el('div', 'tnum', `Act.: ${t.updated_fmt || '—'}`),
        el('div', '', `Por: ${t.updated_by_email || '—'}`)
      );

      // Acciones
      const tdAct = document.createElement('td');
      tdAct.className = 'text-end text-nowrap';
      const editBtn = el('button', 'btn btn-sm btn-outline-primary me-1');
      editBtn.type = 'button';
      editBtn.innerHTML = '<i class="bi bi-pencil-square"></i> Editar';
      editBtn.addEventListener('click', () => openEdit(t));

      const delBtn = el('button', 'btn btn-sm btn-outline-danger');
      delBtn.type = 'button';
      delBtn.innerHTML = '<i class="bi bi-trash"></i>';
      delBtn.title = 'Eliminar equipo';
      delBtn.setAttribute('aria-label', `Eliminar ${t.name}`);
      delBtn.addEventListener('click', async () => {
        if (!confirm(`¿Eliminar al equipo "${t.name}" (${t.reference_code})? Se guardará respaldo automático.`)) return;
        delBtn.disabled = true;
        const res = await api('api/admin-team-delete.php', { id: t.id });
        if (!res.success) {
          delBtn.disabled = false;
          flash('danger', res.message);
          return;
        }
        teams = teams.filter(x => x.id !== t.id);
        updateMetrics(res.data.metrics);
        renderTable();
        flash('success', res.message);
      });

      tdAct.append(editBtn, delBtn);
      tr.append(tdRef, tdName, tdCap, tdPlayers, tdStatus, tdAudit, tdAct);
      tbody.appendChild(tr);
    });
  }

  /* ---- Filtros y buscador ---- */
  filtersEl.addEventListener('click', ev => {
    const btn = ev.target.closest('button[data-filter]');
    if (!btn) return;
    activeFilter = btn.dataset.filter;
    filtersEl.querySelectorAll('button').forEach(b => b.classList.toggle('active', b === btn));
    renderTable();
  });
  searchEl.addEventListener('input', renderTable);

  /* ---- Modal de edición completa ---- */
  const editModalEl = document.getElementById('adminEditModal');
  const editModal = bootstrap.Modal.getOrCreateInstance(editModalEl);
  const editForm = document.getElementById('adminEditForm');
  const aeAlert = document.getElementById('aeAlert');
  const aePlayersWrap = document.getElementById('aePlayersWrap');
  const aeAddPlayer = document.getElementById('aeAddPlayer');
  const aeSubmit = document.getElementById('aeSubmit');

  const ae = {
    id: document.getElementById('aeId'),
    ref: document.getElementById('aeRef'),
    name: document.getElementById('aeName'),
    status: document.getElementById('aeStatus'),
    captain: document.getElementById('aeCaptain'),
    email: document.getElementById('aeEmail'),
    phone: document.getElementById('aePhone'),
  };

  function playerRow(value, { isCaptain = false, removable = false } = {}) {
    const group = el('div', 'input-group input-group-sm mb-2');
    if (isCaptain) {
      const badge = el('span', 'input-group-text bg-warning-subtle text-dark fw-bold', 'C');
      badge.title = 'Capitán';
      group.appendChild(badge);
    }
    const input = document.createElement('input');
    input.type = 'text';
    input.className = 'form-control';
    input.maxLength = 60;
    input.dataset.player = '1';
    input.value = value || '';
    if (isCaptain) {
      input.readOnly = true;
      input.dataset.captainPlayer = '1';
      input.placeholder = 'Capitán';
    } else {
      input.placeholder = 'Nombre del jugador';
    }
    group.appendChild(input);
    if (removable) {
      const rm = el('button', 'btn btn-outline-danger', '✕');
      rm.type = 'button';
      rm.addEventListener('click', () => { group.remove(); syncAdd(); });
      group.appendChild(rm);
    }
    return group;
  }

  function syncAdd() {
    aeAddPlayer.disabled = aePlayersWrap.children.length >= MAX_PLAYERS;
  }

  aeCaptainSync();
  function aeCaptainSync() {
    ae.captain.addEventListener('input', () => {
      const first = aePlayersWrap.querySelector('input[data-captain-player]');
      if (first) first.value = ae.captain.value.trim();
    });
  }

  aeAddPlayer.addEventListener('click', () => {
    if (aePlayersWrap.children.length < MAX_PLAYERS) {
      aePlayersWrap.appendChild(playerRow('', { removable: true }));
      aePlayersWrap.lastElementChild.querySelector('input').focus();
    }
    syncAdd();
  });

  function openEdit(t) {
    aeAlert.classList.add('d-none');
    ae.id.value = t.id;
    ae.ref.textContent = t.reference_code || '';
    ae.name.value = t.name || '';
    ae.status.value = t.status || 'pendiente';
    ae.captain.value = t.captain_name || '';
    ae.email.value = t.captain_email || '';
    ae.phone.value = t.captain_phone || '';

    const capKey = (t.captain_name || '').trim().toLowerCase();
    const others = (t.roster || []).map(p => p.name).filter(n => n && n.trim().toLowerCase() !== capKey);
    const names = [t.captain_name || '', ...others].slice(0, MAX_PLAYERS);
    const total = Math.max(MIN_PLAYERS, names.length);

    aePlayersWrap.replaceChildren();
    for (let i = 0; i < total; i++) {
      aePlayersWrap.appendChild(playerRow(names[i] || '', { isCaptain: i === 0, removable: i >= MIN_PLAYERS }));
    }
    syncAdd();
    editModal.show();
  }

  editForm.addEventListener('submit', async ev => {
    ev.preventDefault();
    aeAlert.classList.add('d-none');
    aeSubmit.disabled = true;
    const orig = aeSubmit.textContent;
    aeSubmit.textContent = 'Guardando…';

    const payload = {
      id: ae.id.value,
      name: ae.name.value.trim(),
      status: ae.status.value,
      captain_name: ae.captain.value.trim(),
      captain_email: ae.email.value.trim().toLowerCase(),
      captain_phone: ae.phone.value.trim(),
      roster: [...aePlayersWrap.querySelectorAll('input[data-player]')].map(i => ({ name: i.value.trim(), role: 'jugador' })),
    };

    const res = await api('api/admin-team-update.php', payload);
    aeSubmit.disabled = false;
    aeSubmit.textContent = orig;

    if (!res.success) {
      showAlert(aeAlert, 'danger', res.message, res.data && res.data.errors);
      return;
    }

    const idx = teams.findIndex(x => x.id === ae.id.value);
    if (idx !== -1) {
      teams[idx] = Object.assign(teams[idx], res.data.team, {
        created_fmt: res.data.created_fmt,
        updated_fmt: res.data.updated_fmt,
      });
    }
    updateMetrics(res.data.metrics);
    renderTable();
    editModal.hide();
    flash('success', res.message);
  });

  const payModalEl = document.getElementById('adminPaymentModal');
  const payModal   = payModalEl && window.bootstrap ? bootstrap.Modal.getOrCreateInstance(payModalEl) : null;
  let currentPayTeam = null;

  function openPaymentModal(t) {
    if (!payModalEl || !payModal) return;
    currentPayTeam = t;
    const pr = t.payment_report || {};
    const mMap = { savings_account: 'Depósito en cuenta de ahorros', bre_b: 'Transferencia vía Bre-B', qr_code: 'Código QR' };

    document.getElementById('apAlert')?.classList.add('d-none');
    document.getElementById('apTeamName').textContent = t.name || '—';
    document.getElementById('apTeamRef').textContent  = t.reference_code || '';
    const stBadge = document.getElementById('apStatusBadge');
    stBadge.className = `status-pill status-${t.status}`;
    stBadge.textContent = STATUS_LABELS[t.status] || t.status;
    document.getElementById('apCaptain').textContent = `${t.captain_name || '—'} · ${t.captain_email || '—'} · ${t.captain_phone || '—'}`;
    document.getElementById('apMethod').textContent = mMap[pr.method] || pr.method || '—';
    document.getElementById('apReportedAt').textContent = t.reported_fmt || t.updated_fmt || '—';

    const refWrap = document.getElementById('apRefWrap');
    if (pr.reference) {
      document.getElementById('apReference').textContent = pr.reference;
      refWrap?.classList.remove('d-none');
    } else {
      refWrap?.classList.add('d-none');
    }

    const recWrap = document.getElementById('apReceiptWrap');
    const noRec   = document.getElementById('apNoReceipt');
    if (pr.receipt_path) {
      document.getElementById('apReceiptImg').src = pr.receipt_path;
      document.getElementById('apReceiptLink').href = pr.receipt_path;
      recWrap?.classList.remove('d-none');
      noRec?.classList.add('d-none');
    } else {
      recWrap?.classList.add('d-none');
      noRec?.classList.remove('d-none');
    }

    const confirmBtn = document.getElementById('apConfirmBtn');
    const pendingBtn = document.getElementById('apMarkPendingBtn');
    confirmBtn?.classList.toggle('d-none', t.status === 'confirmado');
    pendingBtn?.classList.toggle('d-none', t.status === 'pendiente');

    payModal.show();
  }

  async function updatePaymentStatusFromModal(nextStatus, btn) {
    if (!currentPayTeam) return;
    const apAlert = document.getElementById('apAlert');
    apAlert?.classList.add('d-none');
    btn.disabled = true;
    const res = await api('api/admin-team-status.php', { id: currentPayTeam.id, status: nextStatus });
    btn.disabled = false;
    if (!res.success) {
      if (apAlert) {
        apAlert.className = 'alert alert-danger py-2 small';
        apAlert.textContent = res.message || 'No se pudo actualizar el estado.';
      }
      return;
    }
    Object.assign(currentPayTeam, res.data.team, {
      created_fmt: res.data.created_fmt,
      updated_fmt: res.data.updated_fmt,
    });
    updateMetrics(res.data.metrics);
    renderTable();
    payModal?.hide();
    flash('success', `${currentPayTeam.name}: ${STATUS_LABELS[currentPayTeam.status]}`);
  }

  document.getElementById('apConfirmBtn')?.addEventListener('click', function () {
    updatePaymentStatusFromModal('confirmado', this);
  });
  document.getElementById('apMarkPendingBtn')?.addEventListener('click', function () {
    if (!confirm('¿Devolver este equipo a estado «Pendiente de Pago»?')) return;
    updatePaymentStatusFromModal('pendiente', this);
  });

  renderTable();
})();
