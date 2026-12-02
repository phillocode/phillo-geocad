(function () {
  'use strict';

  const panelNames = {
    projects: 'Progetto', map: 'Base cartografica', search: 'Ricerca',
    fiducials: 'Punti fiduciali', cadastre: 'Catasto', gps: 'Posizione GPS',
    drawing: 'Disegno', exports: 'Esportazione', point: 'Attributi punto'
  };
  let currentPanel = 'projects';
  let openedMenu = null;
  let openedButton = null;
  const menuButtons = [];
  const itemBindings = [];
  const byId = id => document.getElementById(id);
  const resizeMap = () => window.dispatchEvent(new Event('geocad:layout'));
  const state = () => window.getGeoCadNavigationState?.() || {};

  function showPanel(name, focusId, openDrawer = true) {
    if (!panelNames[name]) return;
    currentPanel = name;
    document.body.classList.remove('panel-collapsed');
    document.querySelectorAll('[data-workspace-panel]').forEach(section => {
      section.hidden = section.dataset.workspacePanel !== name;
    });
    byId('workspacePanelTitle').textContent = panelNames[name];
    byId('sidepanel').scrollTop = 0;
    if (openDrawer && window.innerWidth <= 720) window.setMobileDrawer?.(true);
    resizeMap();
    if (focusId) requestAnimationFrame(() => byId(focusId)?.focus({ preventScroll: true }));
  }

  function runControl(selector, panel) {
    const control = document.querySelector(selector);
    if (!control || control.disabled) return;
    if (panel) showPanel(panel);
    control.focus({ preventScroll: true });
    control.click();
    if (window.innerWidth <= 720 && control.matches('[data-tool]')) window.setMobileDrawer?.(false);
  }

  function command(label, selector, panel, options = {}) {
    return { label, selector, panel, action: () => runControl(selector, panel), ...options };
  }
  const separator = { separator: true };

  // Aggiungere qui le nuove voci: ogni menu usa la stessa gestione di stato e tastiera.
  const menus = [
    { id: 'project', label: 'Progetto', items: [
      command('Nuovo progetto', '#projectNew', 'projects', { glyph: 'plus' }),
      { label: 'Apri progetto…', selector: '#projectOpen', action: () => showPanel('projects', 'projectList'), glyph: 'folder' },
      { label: 'Salva progetto', selector: '#projectSave', glyph: 'save', action: () => {
        showPanel('projects');
        if (!byId('projectName').value.trim()) byId('projectName').focus();
        else runControl('#projectSave');
      } },
      separator,
      { label: 'Importa progetto TokNav / T Survey…', glyph: 'import', action: () => window.open('import-toknav.php', '_blank', 'noopener') },
      { label: 'Fotografie TokNav…', glyph: 'import', action: () => {
        const archive = window.GeoCADTokNavState?.project?.archive_id;
        if (archive) window.open('photos-toknav.php?archive=' + encodeURIComponent(archive), '_blank', 'noopener');
        else alert('Apri un progetto importato da TokNav per vedere le fotografie.');
      } },
      command('Importa punti CSV…', '#csvImport', 'drawing', { glyph: 'import' }),
      separator,
      { label: 'Gestisci progetti', action: () => showPanel('projects', 'projectName') }
    ] },
    { id: 'draw', label: 'Disegno', items: [
      command('Punto', '[data-tool="point"]', 'drawing', { glyph: 'point', tool: 'point' }),
      command('Linea', '[data-tool="line"]', 'drawing', { glyph: 'line', tool: 'line' }),
      command('Poligono', '[data-tool="polygon"]', 'drawing', { glyph: 'polygon', tool: 'polygon' }),
      separator,
      command('Elimina punto', '[data-tool="delete"]', 'drawing', { tool: 'delete' }),
      command('Cancella disegno…', '#clear', 'drawing', { needsFeatures: true }),
      separator,
      { label: 'Elementi e misure', action: () => showPanel('drawing', 'count') }
    ] },
    { id: 'map', label: 'Mappa', items: [
      command('Stradale', '#road', null, { base: 'roadmap' }),
      command('Satellite', '#sat', null, { base: 'satellite' }),
      command('Ibrida', '#hybrid', null, { base: 'hybrid' }),
      command('Nessuna base', '#none', null, { base: 'none' }),
      separator,
      { label: 'Cerca indirizzo…', action: () => showPanel('search', 'googleQuery'), glyph: 'search' },
      command('La mia posizione', '#locate', null, { glyph: 'locate' }),
      separator,
      { label: 'Schermo intero', requiresMap: true, action: () => window.toggleAppFullscreen?.(), glyph: 'expand' }
    ] },
    { id: 'cadastre', label: 'Catasto', items: [
      command('Mostra Catasto', '#catastoBtn', null, { toggle: 'cadastre', glyph: 'layers' }),
      { label: 'Cerca particella…', selector: '#catastoBtn', action: () => {
        if (!state().cadastre) runControl('#catastoBtn');
        showPanel('search', 'searchComune');
      }, glyph: 'search' },
      { label: 'Punti fiduciali…', action: () => showPanel('fiducials', 'pfQuery'), glyph: 'point' },
      separator,
      { label: 'Opacità e stato del servizio', action: () => showPanel('cadastre', 'opacity') }
    ] },
    { id: 'export', label: 'Esporta', items: [
      command('Progetto TokNav…', '#toknavProject', 'exports', { glyph: 'export', needsFeatures: true }),
      separator,
      command('Punti CSV…', '#csv', 'exports', { needsFeatures: true }),
      command('Disegno DXF', '#dxf', 'exports', { needsFeatures: true }),
      command('GeoJSON', '#geojson', 'exports', { needsFeatures: true })
    ] },
    { id: 'help', label: 'Aiuto', items: [
      { label: 'Guida rapida', action: () => openHelp('guide'), glyph: 'help' },
      { label: 'Informazioni e fonti', action: () => openHelp('about') }
    ] }
  ];

  const paths = {
    plus: 'M12 5v14M5 12h14', folder: 'M3 6h6l2 2h10v12H3z',
    save: 'M4 3h13l3 3v15H4zM8 3v6h8V3M8 21v-8h8v8',
    import: 'M12 3v12m-4-4 4 4 4-4M4 16v5h16v-5',
    export: 'M12 16V4m-4 4 4-4 4 4M4 16v5h16v-5',
    point: 'M12 3v4m0 10v4M3 12h4m10 0h4M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
    line: 'M5 19 19 5M3 17h4v4H3zM17 3h4v4h-4z',
    polygon: 'm4 7 10-4 7 10-8 8-10-6z',
    search: 'M16 16l5 5M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0',
    locate: 'm3 11 18-8-8 18-2-8z', expand: 'M9 3H3v6m12-6h6v6M3 15v6h6m12-6v6h-6',
    layers: 'm12 3 10 6-10 6L2 9zM2 13l10 6 10-6M2 17l10 6 10-6',
    help: 'M9 9a3 3 0 1 1 4 3c-1 .4-1 1-1 2m0 3h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0'
  };
  function icon(name) {
    const node = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    node.setAttribute('viewBox', '0 0 24 24');
    node.setAttribute('aria-hidden', 'true');
    node.classList.add('nav-icon');
    const line = document.createElementNS(node.namespaceURI, 'path');
    line.setAttribute('d', paths[name] || '');
    node.appendChild(line);
    return node;
  }

  function closeMenu(restoreFocus = false) {
    if (openedMenu) openedMenu.hidden = true;
    if (openedButton) openedButton.setAttribute('aria-expanded', 'false');
    const previous = openedButton;
    openedMenu = openedButton = null;
    if (restoreFocus) previous?.focus();
  }
  function positionMenu() {
    if (!openedMenu || !openedButton) return;
    const rect = openedButton.getBoundingClientRect();
    const width = Math.min(288, window.innerWidth - 24);
    const left = window.innerWidth <= 720 ? 12 : Math.min(Math.max(12, rect.left), window.innerWidth - width - 12);
    const top = window.innerWidth <= 720 ? byId('appHeader').getBoundingClientRect().bottom + 6 : rect.bottom + 7;
    openedMenu.style.left = left + 'px';
    openedMenu.style.top = top + 'px';
    openedMenu.style.width = width + 'px';
    openedMenu.style.maxHeight = Math.max(120, window.innerHeight - top - 12) + 'px';
  }
  function openMenu(button, panel, focus = false, last = false) {
    closeMenu();
    refresh();
    openedButton = button;
    openedMenu = panel;
    button.setAttribute('aria-expanded', 'true');
    panel.hidden = false;
    positionMenu();
    if (focus) {
      const items = panel.querySelectorAll('button:not(:disabled)');
      (last ? items[items.length - 1] : items[0])?.focus();
    }
  }
  function moveAcross(button, direction, focusItem = false) {
    const next = menuButtons[(menuButtons.indexOf(button) + direction + menuButtons.length) % menuButtons.length];
    next.focus();
    if (openedMenu || focusItem) openMenu(next, byId(next.getAttribute('aria-controls')), focusItem);
  }

  function buildMenus() {
    const bar = byId('mainMenuBar');
    const layer = byId('mainMenuLayer');
    menus.forEach(menu => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'main-menu-button';
      button.id = 'menu-trigger-' + menu.id;
      button.textContent = menu.label;
      button.setAttribute('role', 'menuitem');
      button.setAttribute('aria-haspopup', 'menu');
      button.setAttribute('aria-expanded', 'false');
      button.setAttribute('aria-controls', 'menu-panel-' + menu.id);
      const panel = document.createElement('div');
      panel.id = 'menu-panel-' + menu.id;
      panel.className = 'main-menu-panel';
      panel.hidden = true;
      panel.setAttribute('role', 'menu');
      panel.setAttribute('aria-labelledby', button.id);
      menu.items.forEach(item => {
        if (item.separator) {
          const divider = document.createElement('div');
          divider.className = 'menu-separator';
          divider.setAttribute('role', 'separator');
          panel.appendChild(divider);
          return;
        }
        const entry = document.createElement('button');
        entry.type = 'button';
        entry.className = 'main-menu-item';
        entry.tabIndex = -1;
        entry.setAttribute('role', item.tool || item.toggle ? 'menuitemcheckbox' : item.base ? 'menuitemradio' : 'menuitem');
        if (item.tool || item.toggle || item.base) entry.setAttribute('aria-checked', 'false');
        entry.appendChild(icon(item.glyph));
        const label = document.createElement('span');
        label.textContent = item.label;
        entry.appendChild(label);
        const check = document.createElement('span');
        check.className = 'menu-check';
        check.textContent = '✓';
        check.setAttribute('aria-hidden', 'true');
        entry.appendChild(check);
        entry.addEventListener('click', () => {
          if (entry.disabled) return;
          closeMenu(true);
          item.action();
          refresh();
        });
        itemBindings.push({ item, entry });
        panel.appendChild(entry);
      });
      button.addEventListener('click', () => openedButton === button ? closeMenu() : openMenu(button, panel));
      button.addEventListener('pointerenter', event => {
        if (event.pointerType === 'mouse' && openedMenu && openedButton !== button) openMenu(button, panel);
      });
      button.addEventListener('keydown', event => {
        if (['ArrowDown', 'ArrowUp', 'ArrowLeft', 'ArrowRight', 'Escape'].includes(event.key)) event.preventDefault();
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') openMenu(button, panel, true, event.key === 'ArrowUp');
        if (event.key === 'ArrowRight') moveAcross(button, 1);
        if (event.key === 'ArrowLeft') moveAcross(button, -1);
        if (event.key === 'Escape') closeMenu(true);
      });
      panel.addEventListener('keydown', event => {
        const entries = [...panel.querySelectorAll('button:not(:disabled)')];
        const index = entries.indexOf(document.activeElement);
        if (['ArrowDown', 'ArrowUp', 'ArrowLeft', 'ArrowRight', 'Home', 'End', 'Escape'].includes(event.key)) event.preventDefault();
        if (event.key === 'ArrowDown') entries[(index + 1) % entries.length]?.focus();
        if (event.key === 'ArrowUp') entries[(index - 1 + entries.length) % entries.length]?.focus();
        if (event.key === 'Home') entries[0]?.focus();
        if (event.key === 'End') entries[entries.length - 1]?.focus();
        if (event.key === 'ArrowRight') moveAcross(button, 1, true);
        if (event.key === 'ArrowLeft') moveAcross(button, -1, true);
        if (event.key === 'Escape') closeMenu(true);
        if (event.key === 'Tab') closeMenu();
      });
      menuButtons.push(button);
      bar.appendChild(button);
      layer.appendChild(panel);
    });
  }

  function refresh() {
    const app = state();
    itemBindings.forEach(({ item, entry }) => {
      const target = item.selector ? document.querySelector(item.selector) : null;
      entry.disabled = !!(item.selector && (!target || target.disabled)) || !!(item.requiresMap && !app.mapReady) || !!(item.needsFeatures && !app.featureCount);
      let checked = item.tool ? app.drawing === item.tool : item.toggle ? !!app.cadastre : item.base ? app.mapType === item.base : false;
      if (entry.hasAttribute('aria-checked')) entry.setAttribute('aria-checked', String(!!checked));
    });
    byId('headerProjectName').textContent = byId('projectName')?.value.trim() || 'Progetto senza nome';
    byId('headerElementCount').textContent = byId('count')?.textContent || '0 elementi';
  }

  function openHelp(tab) {
    byId('helpGuide').hidden = tab !== 'guide';
    byId('helpAbout').hidden = tab !== 'about';
    byId('helpDialogTitle').textContent = tab === 'guide' ? 'Guida rapida' : 'Informazioni e fonti';
    byId('workspaceHelp').showModal();
  }
  function init() {
    buildMenus();
    showPanel('projects', null, false);
    byId('workspacePanelClose').addEventListener('click', () => {
      if (window.innerWidth <= 720) window.setMobileDrawer?.(false);
      else document.body.classList.add('panel-collapsed');
      resizeMap();
    });
    byId('brandHome').addEventListener('click', () => showPanel('projects'));
    byId('mobSearch').onclick = () => showPanel('search', 'googleQuery');
    byId('mobMenu').onclick = () => {
      if (byId('sidepanel').classList.contains('mobile-open')) window.setMobileDrawer?.(false);
      else showPanel(currentPanel);
    };
    byId('helpClose').addEventListener('click', () => byId('workspaceHelp').close());
    byId('workspaceHelp').addEventListener('click', event => {
      if (event.target === byId('workspaceHelp')) {
        const rect = event.target.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) event.target.close();
      }
    });
    document.addEventListener('pointerdown', event => {
      if (!event.target.closest('.main-menu-button,.main-menu-panel')) closeMenu();
    });
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && openedMenu) closeMenu(true); });
    window.addEventListener('resize', positionMenu);
    byId('mainMenuBar').addEventListener('scroll', () => closeMenu());
    byId('projectName').addEventListener('input', refresh);
    byId('projectList').addEventListener('change', refresh);
    const observer = new MutationObserver(refresh);
    observer.observe(byId('sidepanel'), { subtree: true, attributes: true, attributeFilter: ['disabled', 'class'], childList: true });
    window.geocadNavigation = { showPanel, refresh, menus };
    refresh();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
