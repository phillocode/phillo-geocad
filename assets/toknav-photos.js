(function () {
  'use strict';
  const $ = id => document.getElementById(id);
  const archive = new URLSearchParams(location.search).get('archive') || '';
  const labels = { active_point: 'Punto attivo', deleted_point: 'Punto eliminato in tSurvey', unlinked: 'Senza collegamento a un punto', missing_point: 'Punto non trovato' };
  const el = (tag, text, cls) => { const n = document.createElement(tag); if (text != null) n.textContent = text; if (cls) n.className = cls; return n; };
  function url(photo, thumb = false, download = false) {
    const q = new URLSearchParams({ archive, photo: photo.id });
    if (thumb) q.set('size', 'thumb'); if (download) q.set('download', '1');
    return 'api/toknav-photos.php?' + q;
  }
  async function load() {
    try {
      if (!/^[a-f0-9]{32}$/.test(archive)) throw Error('Apri la galleria dal progetto TokNav in GeoCAD.');
      const response = await fetch('api/toknav-photos.php?' + new URLSearchParams({ archive }), { credentials: 'same-origin', cache: 'no-store' });
      const data = await response.json();
      if (!response.ok || !data.ok) throw Error(data.error || 'Galleria non disponibile.');
      $('photo-project').textContent = data.project.name;
      const catalog = data.photos;
      $('photo-status').textContent = `${catalog.counts.total} fotografie · ${catalog.counts.active_point} collegate a punti attivi · ${catalog.counts.deleted_point} a punti eliminati · ${catalog.counts.unlinked} senza collegamento.` +
        (!data.thumbnails_available ? ' Miniature non disponibili su questo server: apri gli originali dai collegamenti.' : '');
      function render(filter) {
        $('photo-grid').replaceChildren();
        const photos = catalog.items.filter(p => filter === 'all' || p.status === filter);
        for (const p of photos) {
          const card = el('article', null, 'photo-card'); const visual = el('div', null, 'photo-preview');
          if (p.viewable && data.thumbnails_available) {
            const image = el('img'); image.alt = 'Anteprima di ' + p.filename; image.loading = 'lazy'; image.decoding = 'async';
            image.addEventListener('error', () => visual.replaceChildren(el('span', 'Apri l’originale dal collegamento sotto.')), { once: true });
            image.src = url(p, true); visual.append(image);
          } else visual.append(el('span', p.viewable ? 'Originale disponibile' : 'Anteprima non disponibile'));
          const info = el('div', null, 'photo-info'); info.append(el('h2', p.filename), el('span', labels[p.status], 'photo-badge' + (p.status === 'active_point' ? ' active' : '')));
          for (const r of p.relations) info.append(el('p', `${r.point_name || 'Punto sconosciuto'} · ID ${r.point_id} · ${labels[r.status]}`));
          info.append(el('p', `${(p.bytes / 1024 / 1024).toFixed(1)} MB` + (p.width ? ` · ${p.width} × ${p.height} pixel` : ''), 'photo-meta'));
          if (p.notice) info.append(el('p', p.notice));
          if (p.viewable) {
            const links = el('div', null, 'photo-links');
            const open = el('a', 'Apri originale'); open.href = url(p); open.target = '_blank'; open.rel = 'noopener noreferrer';
            const save = el('a', 'Scarica originale'); save.href = url(p, false, true);
            links.append(open, save); info.append(links);
          }
          card.append(visual, info); $('photo-grid').append(card);
        }
        if (!photos.length) $('photo-grid').append(el('p', 'Nessuna fotografia in questa categoria.', 'photo-filter-empty'));
      }
      for (const [value, label] of [['all', 'Tutte'], ['active_point', 'Punti attivi'], ['deleted_point', 'Punti eliminati'], ['unlinked', 'Senza collegamento']]) {
        const b = el('button', label); b.type = 'button'; b.setAttribute('aria-pressed', String(value === 'all'));
        b.addEventListener('click', () => { for (const other of $('photo-filters').children) other.setAttribute('aria-pressed', String(other === b)); render(value); });
        $('photo-filters').append(b);
      }
      $('photo-filters').hidden = false;
      if (catalog.unresolved_references.length) {
        $('photo-unresolved').hidden = false;
        for (const r of catalog.unresolved_references) $('photo-unresolved').querySelector('ul').append(el('li', `${r.filename || 'Immagine SDA'} · punto ID ${r.point_id}: ${r.reason}`));
      }
      render('all');
    } catch (e) { $('photo-status').textContent = e.message; $('photo-status').className = 'error'; }
  }
  load();
})();
