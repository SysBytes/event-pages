/* Copa Navidad 3v3 — Vanilla JS */
(() => {
  'use strict';

  /* ---- Countdown en vivo ---- */
  const box = document.getElementById('countdown');
  if (box) {
    const target = new Date(box.dataset.target).getTime();
    const els = {};
    box.querySelectorAll('[data-unit]').forEach(el => (els[el.dataset.unit] = el));
    const pad = n => String(n).padStart(2, '0');

    const tick = () => {
      let diff = Math.max(0, target - Date.now());
      const s = Math.floor(diff / 1000);
      els.days.textContent = pad(Math.floor(s / 86400));
      els.hours.textContent = pad(Math.floor((s % 86400) / 3600));
      els.minutes.textContent = pad(Math.floor((s % 3600) / 60));
      els.seconds.textContent = pad(s % 60);
      if (diff === 0) {
        document.getElementById('countdown-done')?.classList.remove('d-none');
        clearInterval(timer);
      }
    };
    const timer = setInterval(tick, 1000);
    tick();
  }

  /* ---- Modal Roster (delegado: sigue funcionando al refrescar la lista) ---- */
  const modal = document.getElementById('rosterModal');
  if (modal) {
    const norm = v => String(v || '').trim().toLowerCase();
    const fill = (ul, names, emptyText, captainKey) => {
      ul.replaceChildren();
      if (!names.length) names = [null];
      names.forEach(n => {
        const li = document.createElement('li');
        li.className = 'list-group-item bg-transparent';
        if (n === null) {
          li.textContent = emptyText;
          li.classList.add('text-body-secondary', 'fst-italic');
        } else {
          li.textContent = n; // textContent evita XSS
          if (captainKey && norm(n) === captainKey) {
            li.insertAdjacentHTML('beforeend', ' <span class="badge bg-warning text-dark ms-1" title="Capitán">C</span>');
          }
        }
        ul.appendChild(li);
      });
    };
    const parse = v => { try { return JSON.parse(v || '[]'); } catch { return []; } };

    modal.addEventListener('show.bs.modal', ev => {
      const d = ev.relatedTarget.dataset;
      const captain = (d.captain || '').trim();
      const captainKey = norm(captain);
      const players = parse(d.players);
      const inRoster = Boolean(captainKey) && players.some(n => norm(n) === captainKey);

      modal.querySelector('#rosterTitle').textContent = d.teamName;
      modal.querySelector('#rosterCaptain').textContent = captain;
      modal.querySelector('#rosterCaptainRow')?.classList.toggle('d-none', inRoster || !captain);
      fill(modal.querySelector('#rosterPlayers'), players, 'Sin jugadores registrados', captainKey);
    });
  }

  /* ---- Pagos Manuales (Modal Light Mode + reporte a estado "confirmando") ---- */
  const teamsAlert = document.getElementById('teamsAlert');
  let teamsAlertTimer = null;

  function showTeamsAlert(type, message) {
    if (!teamsAlert) return;
    clearTimeout(teamsAlertTimer);
    teamsAlert.className = `alert alert-${type} cn-page-alert`;
    teamsAlert.replaceChildren();
    const strong = document.createElement('strong');
    strong.textContent = message;
    teamsAlert.appendChild(strong);
    teamsAlert.classList.remove('d-none');
    document.getElementById('equipos')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    teamsAlertTimer = setTimeout(() => teamsAlert.classList.add('d-none'), 10000);
  }

  const payModalEl = document.getElementById('paymentModal');
  const payFormEl  = document.getElementById('paymentReportForm');
  const payAlertEl = document.getElementById('paymentReportAlert');

  function showPayAlert(type, message, errors) {
    if (!payAlertEl) return;
    payAlertEl.className = `alert alert-${type}`;
    payAlertEl.replaceChildren();
    const strong = document.createElement('strong');
    strong.textContent = message;
    payAlertEl.appendChild(strong);
    if (errors && typeof errors === 'object') {
      const msgs = Object.values(errors).filter(Boolean);
      if (msgs.length) {
        const ul = document.createElement('ul');
        ul.className = 'mb-0 mt-1 ps-3 small';
        msgs.forEach(m => { const li = document.createElement('li'); li.textContent = m; ul.appendChild(li); });
        payAlertEl.appendChild(ul);
      }
    }
    payAlertEl.classList.remove('d-none');
  }

  document.addEventListener('click', e => {
    const copyBtn = e.target.closest('[data-copy-text]');
    if (copyBtn) {
      const txt = copyBtn.getAttribute('data-copy-text') || '';
      if (!txt) return;
      const done = () => {
        const orig = copyBtn.innerHTML;
        copyBtn.innerHTML = '<i class="fa-solid fa-check me-1"></i>Copiado';
        setTimeout(() => { copyBtn.innerHTML = orig; }, 1800);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(txt).then(done).catch(() => {});
      }
      return;
    }
  });

  if (payModalEl) {
    payModalEl.addEventListener('show.bs.modal', ev => {
      const btn = ev.relatedTarget;
      if (!btn) return;
      const teamId   = btn.dataset.teamId || '';
      const teamName = btn.dataset.teamName || 'Equipo';
      const teamRef  = btn.dataset.teamRef || '—';

      const nameEl = document.getElementById('payTeamName');
      const refEl  = document.getElementById('payTeamRef');
      if (nameEl) nameEl.textContent = teamName;
      if (refEl) refEl.textContent = teamRef;

      if (payFormEl) {
        payFormEl.reset();
        resetPayDropzone();
        const idInput = document.getElementById('payTeamId');
        if (idInput) idInput.value = teamId;
        const activeTab = payModalEl.querySelector('#payMethodTabs .nav-link.active');
        const methodInput = document.getElementById('payMethodInput');
        if (activeTab && methodInput) methodInput.value = activeTab.getAttribute('data-pay-method') || '';
      }
      if (payAlertEl) payAlertEl.classList.add('d-none');
    });

    payModalEl.addEventListener('shown.bs.tab', e => {
      const m = e.target && e.target.getAttribute('data-pay-method');
      const methodInput = document.getElementById('payMethodInput');
      if (m && methodInput) methodInput.value = m;
    });
  }

  const dropzoneEl   = document.getElementById('payDropzone');
  const receiptInput = document.getElementById('payReceipt');
  const dropPrompt   = document.getElementById('payDropPrompt');
  const dropPreview  = document.getElementById('payDropPreview');
  const previewImg   = document.getElementById('payPreviewImg');
  const previewName  = document.getElementById('payPreviewName');
  const changeBtn    = document.getElementById('payChangeReceipt');
  const clearBtn     = document.getElementById('payClearReceipt');
  let droppedFile    = null;

  function resetPayDropzone() {
    droppedFile = null;
    if (receiptInput) receiptInput.value = '';
    if (previewImg) previewImg.src = '';
    if (previewName) previewName.textContent = '';
    dropPreview?.classList.add('d-none');
    dropPrompt?.classList.remove('d-none');
    dropzoneEl?.classList.remove('is-dragover');
  }

  function handleReceiptFile(file) {
    if (!file) { resetPayDropzone(); return; }
    const ext = (file.name.split('.').pop() || '').toLowerCase();
    if (!['jpg', 'jpeg', 'png', 'webp'].includes(ext)) {
      showPayAlert('danger', 'El comprobante debe ser una imagen JPG, JPEG, PNG o WEBP.');
      resetPayDropzone();
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      showPayAlert('danger', 'El comprobante supera el tamaño máximo permitido (5 MB).');
      resetPayDropzone();
      return;
    }
    if (payAlertEl) payAlertEl.classList.add('d-none');
    droppedFile = file;

    const kb = file.size >= 1024 * 1024
      ? `${(file.size / (1024 * 1024)).toFixed(2)} MB`
      : `${Math.max(1, Math.round(file.size / 1024))} KB`;
    if (previewName) previewName.textContent = `${file.name} (${kb})`;

    const reader = new FileReader();
    reader.onload = ev => {
      if (previewImg) previewImg.src = String(ev.target?.result || '');
      dropPrompt?.classList.add('d-none');
      dropPreview?.classList.remove('d-none');
    };
    reader.readAsDataURL(file);
  }

  if (dropzoneEl && receiptInput) {
    dropzoneEl.addEventListener('click', e => {
      if (e.target.closest('#payClearReceipt')) return;
      receiptInput.click();
    });
    dropzoneEl.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        receiptInput.click();
      }
    });
    changeBtn?.addEventListener('click', e => {
      e.stopPropagation();
      receiptInput.click();
    });
    clearBtn?.addEventListener('click', e => {
      e.stopPropagation();
      resetPayDropzone();
    });
    receiptInput.addEventListener('change', () => {
      handleReceiptFile(receiptInput.files && receiptInput.files[0]);
    });

    ['dragenter', 'dragover'].forEach(evt => {
      dropzoneEl.addEventListener(evt, e => {
        e.preventDefault();
        dropzoneEl.classList.add('is-dragover');
      });
    });
    ['dragleave', 'dragend'].forEach(evt => {
      dropzoneEl.addEventListener(evt, () => dropzoneEl.classList.remove('is-dragover'));
    });
    dropzoneEl.addEventListener('drop', e => {
      e.preventDefault();
      dropzoneEl.classList.remove('is-dragover');
      const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
      if (!file) return;
      if (typeof DataTransfer !== 'undefined') {
        const dt = new DataTransfer();
        dt.items.add(file);
        receiptInput.files = dt.files;
      }
      handleReceiptFile(file);
    });
  }

  if (payFormEl) {
    payFormEl.addEventListener('submit', async e => {
      e.preventDefault();
      if (payAlertEl) payAlertEl.classList.add('d-none');
      const fileToSend = droppedFile || (receiptInput && receiptInput.files && receiptInput.files[0]) || null;
      if (!fileToSend) {
        showPayAlert('danger', 'Adjunta la imagen de tu comprobante de pago para continuar.');
        return;
      }
      const submitBtn = document.getElementById('payReportSubmit');
      const csrfMeta = document.querySelector('meta[name="csrf-token"]')?.content || '';

      const origText = submitBtn ? submitBtn.textContent : '';
      if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Enviando…'; }

      try {
        const fd = new FormData(payFormEl);
        fd.set('receipt', fileToSend, fileToSend.name);
        const res = await fetch('api/team-payment-report.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrfMeta },
          body: fd,
        });
        const json = await res.json();
        if (!json.success) {
          showPayAlert('danger', json.message || 'No se pudo enviar el comprobante.', json.data && json.data.errors);
          return;
        }
        if (json.data && typeof json.data.html === 'string') {
          const list = document.getElementById('teams-list');
          if (list) list.innerHTML = json.data.html;
        }
        resetPayDropzone();
        bootstrap.Modal.getOrCreateInstance(payModalEl).hide();
        showTeamsAlert('success', json.message || 'Comprobante enviado correctamente.');
      } catch {
        showPayAlert('danger', 'No se pudo conectar con el servidor. Inténtalo de nuevo.');
      } finally {
        if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = origText; }
      }
    });
  }

  /* =====================================================================
   * Registro y edición de equipos (API JSON + CSRF)
   * ===================================================================== */
  const teamFormEl = document.getElementById('teamForm');
  const lookupFormEl = document.getElementById('lookupForm');
  if (!teamFormEl || !lookupFormEl || !window.bootstrap) return;

  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const MIN_PLAYERS = 3;
  const MAX_PLAYERS = 5;

  // Correo siempre en minúsculas y sin espacios en los extremos.
  const normEmail = v => String(v || '').trim().toLowerCase();

  async function api(url, payload) {
    try {
      const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf },
        body: JSON.stringify(payload),
      });
      const json = await res.json();
      return json && typeof json.success === 'boolean' ? json : { success: false, message: 'Respuesta inválida del servidor.', data: {} };
    } catch {
      return { success: false, message: 'No se pudo conectar con el servidor. Revisa tu conexión.', data: {} };
    }
  }

  function showAlert(el, type, message, errors) {
    el.className = `alert alert-${type}`;
    el.replaceChildren();
    const strong = document.createElement('strong');
    strong.textContent = message; // textContent evita XSS
    el.appendChild(strong);
    const list = errors ? Object.values(errors).filter(m => m && m !== message) : [];
    if (list.length) {
      const ul = document.createElement('ul');
      ul.className = 'mb-0 mt-2 ps-3';
      list.forEach(m => { const li = document.createElement('li'); li.textContent = m; ul.appendChild(li); });
      el.appendChild(ul);
    }
    el.classList.remove('d-none');
    el.scrollIntoView({ block: 'nearest' });
  }
  const hideAlert = el => el.classList.add('d-none');

  function refreshList(html) {
    const target = document.getElementById('teams-list');
    if (target && typeof html === 'string') target.innerHTML = html; // HTML generado y escapado en el servidor
  }

  /* ---- Roster dinámico (Jugadores) ---- */
  const playersWrap = document.getElementById('playersWrap');
  const addPlayerBtn = document.getElementById('addPlayerBtn');

  function playerRow(value, { isCaptain = false, removable = false } = {}) {
    const group = document.createElement('div');
    group.className = 'input-group mb-2';
    if (isCaptain) {
      const badge = document.createElement('span');
      badge.className = 'input-group-text bg-warning-subtle text-dark fw-bold';
      badge.title = 'Capitán';
      badge.textContent = 'C';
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
      input.placeholder = 'Capitán (se llena automáticamente)';
    } else {
      input.placeholder = 'Nombre del jugador';
    }
    input.setAttribute('aria-label', input.placeholder);
    group.appendChild(input);
    if (removable) {
      const rm = document.createElement('button');
      rm.type = 'button';
      rm.className = 'btn btn-outline-danger';
      rm.setAttribute('aria-label', 'Quitar jugador');
      rm.textContent = '✕';
      rm.addEventListener('click', () => { group.remove(); syncAddPlayer(); });
      group.appendChild(rm);
    }
    return group;
  }

  function syncAddPlayer() {
    addPlayerBtn.disabled = playersWrap.children.length >= MAX_PLAYERS;
  }

  function setRoster(roster) {
    playersWrap.replaceChildren();
    const cap = f.captain.value.trim();
    const capKey = cap.toLowerCase();
    const others = roster
      .map(p => (typeof p === 'string' ? p : p.name).trim())
      .filter(n => n && (!capKey || n.toLowerCase() !== capKey));
    const names = [cap, ...others].slice(0, MAX_PLAYERS);
    const total = Math.max(MIN_PLAYERS, names.length);
    for (let i = 0; i < total; i++) {
      playersWrap.appendChild(playerRow(names[i] || '', { isCaptain: i === 0, removable: i >= MIN_PLAYERS }));
    }
    syncAddPlayer();
  }

  addPlayerBtn.addEventListener('click', () => {
    if (playersWrap.children.length < MAX_PLAYERS) {
      playersWrap.appendChild(playerRow('', { removable: true }));
      playersWrap.lastElementChild.querySelector('input').focus();
    }
    syncAddPlayer();
  });

  const readRoster = () => [...teamFormEl.querySelectorAll('input[data-player]')]
    .map(i => ({ name: i.value.trim(), role: 'jugador' }));

  /* ---- Modal de formulario (registrar / editar) ---- */
  const formModalEl = document.getElementById('teamFormModal');
  const formModal = bootstrap.Modal.getOrCreateInstance(formModalEl);
  const formAlert = document.getElementById('teamFormAlert');
  const submitBtn = document.getElementById('teamFormSubmit');
  const cancelBtn = document.getElementById('teamFormCancel');
  const titleEl = document.getElementById('teamFormTitle');
  const refLine = document.getElementById('teamRefLine');
  const f = {
    name: document.getElementById('tfName'),
    captain: document.getElementById('tfCaptain'),
    phone: document.getElementById('tfPhone'),
    email: document.getElementById('tfEmail'),
  };
  const emailHelp = document.getElementById('tfEmailHelp');
  f.captain.addEventListener('input', () => {
    const capInput = playersWrap.querySelector('input[data-captain-player]');
    if (capInput) capInput.value = f.captain.value.trim();
  });
  let mode = 'register';
  let editEmail = '';

  function resetForm() {
    teamFormEl.reset();
    hideAlert(formAlert);
    submitBtn.disabled = false;
    cancelBtn.textContent = 'Cancelar';
    refLine.classList.add('d-none');
    [f.captain, f.email].forEach(i => (i.readOnly = false));
  }

  function openRegister() {
    mode = 'register';
    editEmail = '';
    resetForm();
    titleEl.textContent = 'Inscribir Equipo';
    submitBtn.textContent = 'Registrar equipo';
    emailHelp.textContent = 'Con este correo podrás editar tu equipo después.';
    setRoster([]);
    formModal.show();
  }

  function openEdit(team, email) {
    mode = 'edit';
    editEmail = normEmail(email);
    resetForm();
    titleEl.textContent = 'Editar mi Equipo';
    submitBtn.textContent = 'Guardar cambios';
    f.name.value = team.name || '';
    f.captain.value = team.captain_name || '';
    f.phone.value = team.captain_phone || '';
    f.email.value = editEmail;
    f.captain.readOnly = true;   // solo se edita nombre del equipo, teléfono y roster
    f.email.readOnly = true;
    emailHelp.textContent = 'Los cambios quedarán registrados con este correo.';
    document.getElementById('teamRefCode').textContent = team.reference_code || '';
    refLine.classList.remove('d-none');
    setRoster(team.roster || []);
    formModal.show();
  }

  teamFormEl.addEventListener('submit', async ev => {
    ev.preventDefault();
    hideAlert(formAlert);
    submitBtn.disabled = true;
    const original = submitBtn.textContent;
    submitBtn.textContent = 'Guardando…';

    const payload = {
      name: f.name.value.trim(),
      captain_phone: f.phone.value.trim(),
      roster: readRoster(),
    };
    let res;
    if (mode === 'register') {
      payload.captain_name = f.captain.value.trim();
      payload.captain_email = normEmail(f.email.value);
      res = await api('api/team-register.php', payload);
    } else {
      payload.captain_email = editEmail;
      res = await api('api/team-update.php', payload);
    }

    submitBtn.textContent = original;
    submitBtn.disabled = false;
    if (res.success) {
      refreshList(res.data.html);
      formModalEl.addEventListener('hidden.bs.modal', () => showTeamsAlert('success', res.message), { once: true });
      formModal.hide();
    } else {
      showAlert(formAlert, 'danger', res.message, res.data && res.data.errors);
    }
  });

  /* ---- Modal de búsqueda por correo ---- */
  const lookupModalEl = document.getElementById('lookupModal');
  const lookupModal = bootstrap.Modal.getOrCreateInstance(lookupModalEl);
  const lookupAlert = document.getElementById('lookupAlert');
  const lookupEmail = document.getElementById('lookupEmail');
  const lookupSubmit = document.getElementById('lookupSubmit');

  function openLookup() {
    lookupFormEl.reset();
    hideAlert(lookupAlert);
    lookupSubmit.disabled = false;
    lookupModal.show();
  }

  lookupFormEl.addEventListener('submit', async ev => {
    ev.preventDefault();
    hideAlert(lookupAlert);
    const email = normEmail(lookupEmail.value);
    lookupEmail.value = email;
    lookupSubmit.disabled = true;
    const res = await api('api/team-lookup.php', { email });
    lookupSubmit.disabled = false;
    if (!res.success) {
      showAlert(lookupAlert, 'danger', res.message, res.data && res.data.errors);
      return;
    }
    // Cierra la búsqueda y abre el formulario de edición con los datos del equipo.
    lookupModalEl.addEventListener('hidden.bs.modal', () => openEdit(res.data.team, res.data.email), { once: true });
    lookupModal.hide();
  });

  /* ---- Disparadores (delegados) ---- */
  document.addEventListener('click', e => {
    if (e.target.closest('[data-open-register]')) {
      e.preventDefault();
      openRegister();
    } else if (e.target.closest('[data-open-lookup]')) {
      e.preventDefault();
      openLookup();
    }
  });
})();
