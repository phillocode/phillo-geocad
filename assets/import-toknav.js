(function () {
  'use strict';
  const options = window.TOKNAV_IMPORT_OPTIONS || {};
  const $ = id => document.getElementById(id);
  let token = null, points = [], page = 0, pending = false, consumed = false;
  function status(message, error = false) { $('tn-status').textContent = message; $('tn-status').className = error ? 'error' : ''; }
  function busy(value) {
    pending = value;
    $('tn-analyze-button').disabled = value || consumed;
    $('tn-file').disabled = value || consumed;
    $('tn-name').disabled = value;
    $('tn-import-button').disabled = value || !token || consumed;
  }
  async function request(body) {
    const response = await fetch(options.endpoint || 'api/import-toknav.php', { method: 'POST', credentials: 'same-origin',
      cache: 'no-store', headers: { 'X-CSRF-Token': options.csrf || '' }, body });
    const result = await response.json().catch(() => { throw new Error('Risposta server non leggibile. Verificare sessione e limiti di caricamento.'); });
    if (!response.ok || !result.ok) throw new Error(result.error || `Errore HTTP ${response.status}`);
    return result;
  }
  function clearPreview() {
    token = null; points = []; page = 0;
    $('tn-preview').hidden = true; $('tn-points').replaceChildren();
  }
  function cell(row, text) { const td = document.createElement('td'); td.textContent = text == null || text === '' ? '—' : String(text); row.append(td); }
  function renderPoints() {
    const body = $('tn-points'); body.replaceChildren();
    for (const p of points.slice(page * 50, page * 50 + 50)) {
      const tr = document.createElement('tr');
      for (const value of [p.name, p.code, p.tipo === 'rilievo_GNSS' ? 'Rilievo GNSS' : 'Punto progetto',
        Number(p.e).toFixed(4), Number(p.n).toFixed(4), Number(p.h).toFixed(4),
        p.datetime_local, p.datetime_utc, p.gnss_status]) cell(tr, value);
      body.append(tr);
    }
    $('tn-page').textContent = `${points.length ? page * 50 + 1 : 0}–${Math.min(points.length, (page + 1) * 50)} di ${points.length}`;
    $('tn-prev').disabled = page === 0;
    $('tn-next').disabled = (page + 1) * 50 >= points.length;
  }
  function preview(p) {
    $('tn-project').textContent = p.project_name;
    $('tn-db').textContent = p.selected_database;
    $('tn-crs').textContent = p.coordinate_system.label;
    $('tn-name').value = p.project_name;
    const counts = $('tn-counts'); counts.replaceChildren();
    for (const [label, value] of [['Punti progetto', p.counts.punto_progetto], ['Rilievi GNSS', p.counts.rilievo_GNSS],
      ['Totale attivi', p.counts.total_active], ['Eliminati esclusi', p.counts.excluded_deleted]]) {
      const block = document.createElement('div'); block.className = 'count';
      const number = document.createElement('strong'); number.textContent = value;
      block.append(number, document.createTextNode(label)); counts.append(block);
    }
    $('tn-warnings').replaceChildren();
    if ($('tn-photo-summary')) {
      const c = p.photos?.counts;
      $('tn-photo-summary').textContent = c ? `${c.total} fotografie: ${c.active_point} su punti attivi, ${c.deleted_point} su punti eliminati, ${c.unlinked} senza collegamento. La galleria sarà disponibile dopo l’importazione.` : '';
    }
    for (const warning of p.warnings) { const li = document.createElement('li'); li.textContent = warning; $('tn-warnings').append(li); }
    points = p.points; page = 0; renderPoints(); $('tn-preview').hidden = false;
  }
  $('tn-file').addEventListener('change', () => { if (!pending) { clearPreview(); busy(false); status('Premi Analizza ZIP per verificare il progetto selezionato.'); } });
  $('tn-analyze').addEventListener('submit', async event => {
    event.preventDefault(); if (pending || consumed) return;
    const file = $('tn-file').files?.[0]; clearPreview();
    if (!file || !/\.zip$/i.test(file.name)) { status('Scegli un file ZIP.', true); return; }
    if (file.size > 64 * 1024 * 1024) { status('Il file supera il limite di 64 MiB.', true); return; }
    busy(true); status('Analisi del progetto in corso…');
    try {
      const form = new FormData(); form.set('action', 'analyze'); form.set('archive', file);
      const result = await request(form); token = result.analysis_token; preview(result.preview);
      status('Analisi completata. Verifica i punti e il nome; l’anteprima è valida per 30 minuti.');
    } catch (error) { clearPreview(); status(error.message, true); }
    finally { busy(false); }
  });
  $('tn-import').addEventListener('submit', async event => {
    event.preventDefault(); if (pending || consumed || !token) return;
    const name = $('tn-name').value.trim(); if (!name) return;
    busy(true); status('Creazione del nuovo progetto…');
    try {
      const form = new FormData(); form.set('action', 'import'); form.set('analysis_token', token); form.set('name', name);
      const result = await request(form); consumed = true;
      $('tn-result').textContent = `“${result.project.name}” è salvato nel tuo account con ${points.length} punti e i metadati originali TokNav.`;
      const gallery = $('tn-photo-gallery');
      if (gallery && result.data?.toknavImport?.archive_id) {
        gallery.href = 'photos-toknav.php?' + new URLSearchParams({ archive: result.data.toknavImport.archive_id });
        gallery.hidden = false;
      }
      $('tn-preview').hidden = true; $('tn-done').hidden = false;
      status('Importazione completata.');
    } catch (error) { status(error.message, true); }
    finally { busy(false); }
  });
  $('tn-prev').addEventListener('click', () => { if (page > 0) { page--; renderPoints(); } });
  $('tn-next').addEventListener('click', () => { if ((page + 1) * 50 < points.length) { page++; renderPoints(); } });
  busy(false);
})();
