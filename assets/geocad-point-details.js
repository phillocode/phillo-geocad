(function (root) {
  'use strict';
  let selected = null, revision = 0;
  const catalogs = new Map();
  const el = (tag, text, cls) => {
    const node = document.createElement(tag);
    if (text != null) node.textContent = text;
    if (cls) node.className = cls;
    return node;
  };
  const present = value => value !== null && value !== undefined && value !== '';
  const number = (value, digits = 3) => present(value) && Number.isFinite(Number(value))
    ? Number(value).toLocaleString('it-IT', { minimumFractionDigits: digits, maximumFractionDigits: digits }) : '—';
  function fields(parent, pairs) {
    const list = el('dl', null, 'point-attributes');
    for (const [label, value] of pairs) list.append(el('dt', label), el('dd', present(value) ? String(value) : '—'));
    parent.append(list);
  }
  function photoUrl(archive, photo, thumb = false) {
    const query = new URLSearchParams({ archive, photo: photo.id });
    if (thumb) query.set('size', 'thumb');
    return 'api/toknav-photos.php?' + query;
  }
  async function photos(box, source, archive, ticket) {
    box.append(el('h3', 'Fotografie'));
    if (!source || !/^[a-f0-9]{32}$/.test(archive || '')) {
      box.append(el('p', 'Nessuna fotografia associata a questo punto.', 'hint'));
      return;
    }
    const status = el('p', 'Caricamento fotografie…', 'hint'); box.append(status);
    try {
      if (!catalogs.has(archive)) {
        const request = fetch('api/toknav-photos.php?' + new URLSearchParams({ archive }), {
          credentials: 'same-origin', cache: 'no-store'
        }).then(async response => {
          const data = await response.json();
          if (!response.ok || !data.ok) throw Error(data.error || 'Fotografie non disponibili.');
          return data;
        }).catch(error => { catalogs.delete(archive); throw error; });
        catalogs.set(archive, request);
      }
      const data = await catalogs.get(archive);
      if (ticket !== revision) return;
      const related = item => item.relations?.some(r => r.status === 'active_point' && String(r.point_id) === String(source.source_id));
      const items = data.photos.items.filter(related);
      status.textContent = items.length ? items.length + (items.length === 1 ? ' fotografia associata.' : ' fotografie associate.') : 'Nessuna fotografia associata a questo punto.';
      for (const photo of items) {
        const card = el('figure', null, 'point-photo');
        if (photo.viewable) {
          const link = el('a'); link.href = photoUrl(archive, photo); link.target = '_blank'; link.rel = 'noopener noreferrer';
          if (data.thumbnails_available) {
            const image = el('img'); image.alt = 'Fotografia del punto: ' + photo.filename;
            image.loading = 'lazy'; image.decoding = 'async';
            image.addEventListener('error', () => link.replaceChildren(el('span', 'Apri fotografia originale')), { once: true });
            image.src = photoUrl(archive, photo, true); link.append(image);
          } else link.append(el('span', 'Apri fotografia originale'));
          card.append(link);
        }
        card.append(el('figcaption', photo.filename));
        if (photo.notice) card.append(el('p', photo.notice, 'hint'));
        box.append(card);
      }
      const unresolved = (data.photos.unresolved_references || []).filter(r => String(r.point_id) === String(source.source_id));
      for (const item of unresolved) box.append(el('p', (item.filename || 'Fotografia') + ': ' + item.reason, 'hint'));
      const gallery = el('a', 'Tutte le fotografie del progetto');
      gallery.href = 'photos-toknav.php?' + new URLSearchParams({ archive }); gallery.target = '_blank'; gallery.rel = 'noopener noreferrer';
      box.append(gallery);
    } catch (error) {
      if (ticket === revision) status.textContent = 'Fotografie non disponibili. Riprova selezionando il punto. ' + error.message;
    }
  }
  root.GeoCADPointDetails = {
    get selected() { return selected; },
    clear() {
      selected = null; revision++;
      const box = document.getElementById('pointDetails');
      if (box) box.replaceChildren(el('p', 'Seleziona un punto sulla mappa per consultarne gli attributi.', 'hint'));
    },
    show(feature, context, open = true) {
      const box = document.getElementById('pointDetails');
      if (!box || !feature || feature.type !== 'point') return;
      selected = feature; const ticket = ++revision;
      const source = feature.toknav, p = context.position;
      box.replaceChildren(el('h2', feature.name || 'Punto ' + context.index, 'point-detail-name'));
      fields(box, [['Nome', feature.name || 'Punto ' + context.index], ['Codice', feature.code ?? source?.code],
        ['Origine', source ? 'TokNav / T Survey' : 'GeoCAD'],
        ['Tipo', source ? (source.tipo === 'rilievo_GNSS' ? 'Rilievo GNSS' : 'Punto progetto') : 'Punto GeoCAD'],
        ['Quota attuale (m)', number(feature.h)]]);
      box.append(el('h3', 'Posizione attuale sulla mappa'));
      fields(box, [['Latitudine', number(p.lat, 8)], ['Longitudine', number(p.lng, 8)],
        ['Sistema', 'UTM ' + context.zone + 'N · ETRS89'], ['Est (m)', number(context.utm[0])], ['Nord (m)', number(context.utm[1])]]);
      if (source) {
        const crs = context.project?.coordinate_system;
        box.append(el('h3', 'Coordinate originali TokNav'));
        fields(box, [['Sistema', crs?.name || 'Non specificato'], ['EPSG', crs?.epsg || 'Non assegnato'],
          ['Est (m)', number(source.e)], ['Nord (m)', number(source.n)], ['Quota (m)', number(source.h)],
          ['Data e ora locale', source.datetime_local], ['Data e ora UTC', source.datetime_utc]]);
        box.append(el('p', 'Quota originale: riferimento altimetrico non verificato.', 'hint'));
        if (Math.abs(Number(p.lat) - Number(source.lat)) > 1e-10 || Math.abs(Number(p.lng) - Number(source.lng)) > 1e-10)
          box.append(el('p', 'Il punto è stato spostato sulla mappa. Le coordinate originali del rilievo sono conservate.', 'point-moved'));
        const g = source.gnss;
        if (g) {
          box.append(el('h3', 'Dati GNSS'));
          fields(box, [['Stato', source.gnss_status ?? g.posState], ['RMS Est (m)', number(g.erms)],
            ['RMS Nord (m)', number(g.nrms)], ['RMS quota (m)', number(g.vrms)],
            ['PDOP', number(g.pdop, 2)], ['HDOP', number(g.hdop, 2)], ['VDOP', number(g.vdop, 2)],
            ['Satelliti in soluzione', g.satelliteSolution], ['Satelliti visibili', g.satelliteView],
            ['Età correzione (s)', g.diffAge], ['Distanza base (m)', number(g.distanceBase)],
            ['Base', g.baseID], ['Mountpoint', g.mountPoint], ['Ricevitore', g.deviceModel],
            ['Altezza antenna (m)', number(g.antAntennaHeight)], ['Epoche conservate', source.epochs?.length]]);
        }
      }
      const photoBox = el('div', null, 'point-photos'); box.append(photoBox);
      void photos(photoBox, source, context.project?.archive_id, ticket);
      if (open) root.geocadNavigation?.showPanel('point');
    }
  };
})(globalThis);
