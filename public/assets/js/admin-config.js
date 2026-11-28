/* Panel Administrativo — Secciones de configuración, validaciones y formularios */
(() => {
  'use strict';

  if (location.hash === '#personalizar') document.getElementById('personalizar').open = true;
  if (location.hash === '#info-evento') document.getElementById('info-evento').open = true;
  if (location.hash === '#reglas-layout') document.getElementById('reglas-layout').open = true;
  if (location.hash === '#medios-pago') document.getElementById('medios-pago').open = true;
  if (location.hash === '#sponsors-admin') document.getElementById('sponsors-admin').open = true;
  if (location.hash === '#categorias-admin') document.getElementById('categorias-admin').open = true;

  document.querySelectorAll('[data-delete-category]').forEach(function (btn) {
      btn.addEventListener('click', function () {
          var id = btn.getAttribute('data-delete-category') || '';
          var nm = btn.getAttribute('data-category-name') || 'esta categoría';
          if (!id || !confirm('¿Eliminar la categoría «' + nm + '»?')) return;
          document.getElementById('deleteCategoryId').value = id;
          document.getElementById('deleteCategoryForm').submit();
      });
  });

  document.querySelectorAll('[data-delete-sponsor]').forEach(function (btn) {
      btn.addEventListener('click', function () {
          var id = btn.getAttribute('data-delete-sponsor') || '';
          var nm = btn.getAttribute('data-sponsor-name') || 'este sponsor';
          if (!id || !confirm('¿Eliminar a «' + nm + '» de la lista de sponsors?')) return;
          document.getElementById('deleteSponsorId').value = id;
          document.getElementById('deleteSponsorForm').submit();
      });
  });

  (function () {
      var wrap = document.getElementById('eiHighlightsWrap');
      var add = document.getElementById('eiAddHighlight');
      if (!wrap || !add) return;
      add.addEventListener('click', function () {
          if (wrap.querySelectorAll('.js-hl-row').length >= 12) return;
          var div = document.createElement('div');
          div.className = 'input-group input-group-sm js-hl-row';
          div.innerHTML = '<input type="text" class="form-control" name="ei_hl_label[]" placeholder="Etiqueta (ej. Categoría)" maxlength="60" style="max-width:42%">' +
              '<input type="text" class="form-control" name="ei_hl_value[]" placeholder="Detalle" maxlength="180">' +
              '<button type="button" class="btn btn-outline-danger js-hl-del" title="Quitar">&times;</button>';
          wrap.appendChild(div);
      });
      wrap.addEventListener('click', function (e) {
          var btn = e.target.closest('.js-hl-del');
          if (btn) btn.closest('.js-hl-row').remove();
      });
  })();

  document.querySelectorAll('[data-delete-hero-image]').forEach(function (btn) {
      btn.addEventListener('click', function () {
          var path = btn.getAttribute('data-delete-hero-image') || '';
          if (!path || !confirm('¿Eliminar permanentemente esta imagen del hero?')) return;
          document.getElementById('deleteHeroImagePath').value = path;
          document.getElementById('deleteHeroImageForm').submit();
      });
  });

  var delRulesBtn = document.getElementById('deleteRulesPdfBtn');
  if (delRulesBtn) {
      delRulesBtn.addEventListener('click', function () {
          if (!confirm('¿Eliminar el archivo PDF del reglamento oficial?')) return;
          document.getElementById('deleteRulesPdfForm').submit();
      });
  }

  document.querySelectorAll('[data-delete-layout-image]').forEach(function (btn) {
      btn.addEventListener('click', function () {
          var path = btn.getAttribute('data-delete-layout-image') || '';
          if (!path || !confirm('¿Eliminar permanentemente esta imagen del layout?')) return;
          document.getElementById('deleteLayoutImagePath').value = path;
          document.getElementById('deleteLayoutImageForm').submit();
      });
  });

  (function () {
      var checks = Array.from(document.querySelectorAll('.js-layout-check'));
      var badge = document.getElementById('layoutCountBadge');
      var warn = document.getElementById('layoutLimitAlert');
      function updateCount(e) {
          var selected = checks.filter(function (c) { return c.checked; });
          if (selected.length > 4) {
              if (e && e.target) e.target.checked = false;
              if (warn) warn.classList.remove('d-none');
              selected = checks.filter(function (c) { return c.checked; });
          } else if (warn) {
              warn.classList.add('d-none');
          }
          if (badge) badge.textContent = 'Seleccionadas: ' + selected.length + ' / 4';
      }
      checks.forEach(function (c) { c.addEventListener('change', updateCount); });
  })();

  (function () {
      document.querySelectorAll('.js-file-validate').forEach(function (input) {
          var msgEl = document.createElement('div');
          msgEl.className = 'text-danger small mt-1 d-none';
          input.insertAdjacentElement('afterend', msgEl);

          input.addEventListener('change', function () {
              msgEl.classList.add('d-none');
              msgEl.textContent = '';
              var files = Array.from(input.files || []);
              if (!files.length) return;

              var maxBytes = parseInt(input.getAttribute('data-max-bytes') || '0', 10);
              var maxMb = Math.round(maxBytes / (1024 * 1024));
              var allowed = (input.getAttribute('data-allowed-ext') || '').split(',').filter(Boolean);
              var layoutMax = parseInt(input.getAttribute('data-layout-max') || '0', 10);

              for (var i = 0; i < files.length; i++) {
                  var f = files[i];
                  var ext = (f.name.split('.').pop() || '').toLowerCase();
                  if (allowed.length && allowed.indexOf(ext) === -1) {
                      msgEl.textContent = '«' + f.name + '» tiene un formato no permitido. Usa: ' + allowed.join(', ').toUpperCase() + '.';
                      msgEl.classList.remove('d-none');
                      input.value = '';
                      return;
                  }
                  if (maxBytes > 0 && f.size > maxBytes) {
                      msgEl.textContent = '«' + f.name + '» supera el tamaño máximo permitido (' + maxMb + ' MB).';
                      msgEl.classList.remove('d-none');
                      input.value = '';
                      return;
                  }
              }

              if (layoutMax > 0) {
                  var selectedCount = document.querySelectorAll('.js-layout-check:checked').length;
                  if (selectedCount + files.length > layoutMax) {
                      msgEl.textContent = 'El layout admite máximo ' + layoutMax + ' imágenes en total (tienes ' + selectedCount + ' marcadas y elegiste ' + files.length + ' nuevas). Desmarca alguna antes de subir.';
                      msgEl.classList.remove('d-none');
                      input.value = '';
                  }
              }
          });
      });
  })();

  (function () {
      document.querySelectorAll('.js-theme-color').forEach(function (picker) {
          var hexInput = picker.parentElement && picker.parentElement.querySelector('.js-theme-hex');
          if (!hexInput) return;
          picker.addEventListener('input', function () { hexInput.value = picker.value.toLowerCase(); });
          hexInput.addEventListener('input', function () {
              var v = hexInput.value.trim().toLowerCase();
              if (/^#[0-9a-f]{6}$/.test(v)) picker.value = v;
          });
      });
      var resetBtn = document.getElementById('resetThemeColors');
      if (resetBtn) {
          resetBtn.addEventListener('click', function () {
              document.querySelectorAll('.js-theme-color').forEach(function (picker) {
                  var def = picker.getAttribute('data-default') || '#cf2a30';
                  picker.value = def;
                  var hexInput = picker.parentElement && picker.parentElement.querySelector('.js-theme-hex');
                  if (hexInput) hexInput.value = def;
              });
          });
      }
  })();
})();
