<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/auth.php';
geocad_require_login();
$currentUser = geocad_current_user();
$isAdmin = geocad_is_admin();
?>
<!doctype html>
<html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Phillo GeoCAD</title>
<style>
*{box-sizing:border-box}body{margin:0;font:14px system-ui,Arial;background:#101d26;color:#eef7f8}header{height:58px;padding:0 16px;display:flex;align-items:center;justify-content:space-between;background:#142b35;border-bottom:1px solid #31515a}.layout{display:grid;grid-template-columns:320px 1fr;height:calc(100vh - 58px)}aside{padding:15px;overflow:auto;border-right:1px solid #34505a}#map{height:100%;min-height:460px;position:relative}h1{font-size:19px;margin:0}h2{font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:#9ec8d0;margin:18px 0 9px}.line{display:flex;align-items:center;gap:8px;margin:9px 0}button,input,select{font:inherit}button{background:#244552;color:#fff;border:1px solid #4b7884;padding:9px 10px;border-radius:7px;cursor:pointer}button:hover{background:#32606e}.full{width:100%;margin:4px 0}.tools{display:grid;grid-template-columns:1fr 1fr;gap:7px}.active{background:#0c948e!important;border-color:#52e5d3!important}input[type=text]{width:100%;padding:9px;border-radius:6px;border:1px solid #53727b;background:#17333e;color:#fff}.hint{font-size:12px;line-height:1.45;color:#aac3c8}.notice{background:#1b3943;border-left:3px solid #21c1b4;padding:10px;margin:12px 0;font-size:12px;line-height:1.45}.warn{border-left-color:#e6b34a}.status{position:absolute;left:335px;bottom:12px;background:#142b35ed;padding:8px 11px;border-radius:7px;z-index:10;max-width:calc(100% - 355px)}.keybox{background:#193640;padding:10px;border-radius:8px}.diag{font-size:11px;background:#0c1820;padding:9px;border-radius:7px;line-height:1.45;word-break:break-word}.ok{color:#6fe3c8}.bad{color:#ff9e96}@media(max-width:720px){.layout{grid-template-columns:1fr;height:auto}.status{position:fixed;left:8px;right:8px;bottom:8px;max-width:none}#map{height:62vh}aside{border-right:0}}

.map-command-control{margin:10px 0 0 10px;font:13px system-ui,Arial;user-select:none}.map-command-toggle{background:#142b35f2!important;border:1px solid #4b7884!important;color:#fff!important;border-radius:8px!important;padding:9px 12px!important;min-height:40px!important;box-shadow:0 2px 8px #0008}.map-command-panel{display:none;margin-top:6px;padding:7px;background:#142b35f2;border:1px solid #31515a;border-radius:10px;box-shadow:0 4px 18px #0009;grid-template-columns:repeat(2,minmax(92px,1fr));gap:6px;max-width:230px}.map-command-panel.open{display:grid}.map-command-panel button{min-height:40px;padding:8px 7px;font-size:12px;white-space:nowrap}.map-command-panel button.active{background:#0c948e!important;border-color:#52e5d3!important}.precision-target{display:none;position:absolute;width:42px;height:42px;transform:translate(-50%,-50%);z-index:99999;pointer-events:none}.precision-target.show{display:block}.precision-target.fullscreen-fixed{position:fixed!important;left:50vw!important;top:50vh!important;z-index:2147483647!important}.precision-target i{position:absolute;display:block;background:#ffea00;box-shadow:0 0 1px #000}.precision-target .pt-top{left:20.5px;top:0;width:1px;height:18px}.precision-target .pt-bottom{left:20.5px;bottom:0;width:1px;height:18px}.precision-target .pt-left{left:0;top:20.5px;width:18px;height:1px}.precision-target .pt-right{right:0;top:20.5px;width:18px;height:1px}.precision-panel{display:none;margin-bottom:84px;background:#142b35f2;border:1px solid #4b7884;border-radius:11px;padding:6px;gap:6px;box-shadow:0 4px 18px #0009}.precision-panel.show{display:flex}.precision-panel button{min-height:44px;padding:9px 13px}.precision-panel .place{background:#0c948e;border-color:#52e5d3}.precision-panel .finish{background:#315b78;border-color:#72a7c7}.precision-panel .cancel{background:#3d4950}

.mobilebar,.mobile-backdrop{display:none}
@media(max-width:720px){
  body{overflow:hidden}
  header{height:48px;padding:0 12px;position:relative;z-index:60}
  header h1{font-size:16px}
  header h1 small,header>small{display:none}
  .layout{display:block;height:calc(100dvh - 48px)}
  #map{height:100%;min-height:0}
  aside{
    position:fixed;top:48px;bottom:0;left:0;width:min(88vw,340px);z-index:55;
    background:#101d26;border-right:1px solid #34505a;padding:12px 14px 104px;
    transform:translateX(-105%);transition:transform .18s ease;box-shadow:8px 0 24px #0008
  }
  aside.mobile-open{transform:translateX(0)}
  .mobile-hide{display:none!important}
  .mobile-backdrop{
    display:block;position:fixed;inset:48px 0 0 0;background:#0007;z-index:50;
    opacity:0;pointer-events:none;transition:opacity .18s ease
  }
  .mobile-backdrop.open{opacity:1;pointer-events:auto}
  .mobilebar{
    display:grid;grid-template-columns:repeat(5,1fr);gap:5px;position:fixed;
    left:7px;right:7px;bottom:7px;z-index:70;padding:6px;background:#142b35f2;
    border:1px solid #31515a;border-radius:12px;box-shadow:0 5px 24px #0009
  }
  .mobilebar button{
    min-width:0;padding:8px 3px 7px;border-radius:8px;font-size:11px;
    display:flex;flex-direction:column;align-items:center;gap:2px;line-height:1.15
  }
  .mobilebar .ico{font-size:18px;line-height:1}
  .status{
    position:fixed;left:8px;right:8px;bottom:76px;max-width:none;z-index:40;
    padding:7px 9px;font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis
  }
  aside h2{margin-top:14px}
  .keybox{padding:9px}
  button{min-height:42px}
  input[type=text]{min-height:42px;font-size:16px}
}


body.app-fullscreen{overflow:hidden}
body.app-fullscreen header,
body.app-fullscreen aside,
body.app-fullscreen .mobilebar,
body.app-fullscreen .mobile-backdrop{display:none!important}
body.app-fullscreen .layout{display:block!important;height:100dvh!important}
body.app-fullscreen #map{position:fixed!important;inset:0!important;width:100vw!important;height:100dvh!important;min-height:0!important;z-index:80!important}
body.app-fullscreen .status{display:none!important}
body.app-fullscreen .map-command-control{z-index:100!important}
body.precision-drawing .mobilebar,
body.precision-drawing .map-command-control{display:none!important}

.header-actions{display:flex;align-items:center;gap:8px}.header-actions form{margin:0}.header-link,.logout-btn{min-height:auto;padding:7px 9px;font-size:12px;background:#1b3943;border:1px solid #4b7884;border-radius:7px;color:#fff;text-decoration:none}.user-chip{font-size:12px;color:#b9d6da}.project-row{display:grid;grid-template-columns:1fr auto;gap:7px;margin:7px 0}.project-row select,.project-row input{width:100%;min-width:0;padding:9px;border-radius:6px;border:1px solid #53727b;background:#17333e;color:#fff}.project-actions{display:grid;grid-template-columns:repeat(2,1fr);gap:7px}.project-meta{margin-top:7px;font-size:12px;color:#aac3c8}@media(max-width:720px){.header-actions>small,.user-chip,.admin-link{display:none}.header-link,.logout-btn{padding:6px 7px}.project-actions{grid-template-columns:1fr 1fr}}
a.user-chip{text-decoration:none}a.user-chip:hover{text-decoration:underline}.element-list{max-height:260px;overflow:auto;margin-top:6px;font-size:12px}.element-row{display:grid;grid-template-columns:minmax(0,1fr);gap:3px;padding:5px 0;border-bottom:1px solid #294650}.element-row input{width:100%;min-width:0;padding:5px 6px;border-radius:5px;border:1px solid #53727b;background:#17333e;color:#fff;font-size:12px}.element-row span{color:#aac3c8;font-size:11px;font-variant-numeric:tabular-nums}
.pf-card{margin-top:8px;padding:10px;border-radius:8px;background:#0f2730;border:1px solid #31515a;font-size:12px;line-height:1.5}.pf-card b{font-size:13px}.pf-card .pf-row{color:#aac3c8}.pf-card .pf-badge{display:inline-block;padding:1px 7px;border-radius:999px;font-size:11px;color:#081318;margin-left:4px}.pf-card .pf-actions{display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-top:8px}.pf-card .pf-actions button{padding:7px 6px;font-size:12px}.pf-card a{color:#7fe0d5}
</style><link rel="stylesheet" href="/assets/geocad-shell.css?v=20261202-actions-1"></head><body>
<header id="appHeader" class="app-header">
  <div class="app-header-row">
    <button type="button" id="brandHome" class="brand-home" aria-label="GeoCAD · apri il pannello progetto">
      <svg class="brand-symbol" viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="m16 2 12 7v14l-12 7-12-7V9Z" stroke="currentColor" stroke-width="1.5"/><path d="m16 8 7 13-7-3-7 3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><path d="M16 8v10" stroke="currentColor" stroke-width="1.5"/></svg>
      <span class="brand-wordmark"><span class="brand-phillo">PHILLO</span><span class="brand-name">GeoCAD</span></span>
    </button>
    <div class="header-project" aria-live="polite"><span id="headerProjectName">Progetto senza nome</span><span id="headerElementCount">0 elementi</span></div>
    <div class="header-actions">
      <a class="user-chip" href="/account.php" title="Account e cambio password"><?= htmlspecialchars((string)($currentUser['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?></a>
      <?php if($isAdmin): ?><a class="header-link admin-link" href="/admin/">Amministrazione</a><?php endif; ?>
      <form method="post" action="/logout.php"><input type="hidden" name="csrf" value="<?= htmlspecialchars(geocad_csrf_token(), ENT_QUOTES, 'UTF-8') ?>"><button class="logout-btn" type="submit">Esci</button></form>
    </div>
  </div>
  <nav class="menu-row" aria-label="Menu principale"><div id="mainMenuBar" class="main-menubar" role="menubar" aria-label="Funzioni GeoCAD"></div><span class="menu-workspace-label">Area di lavoro</span></nav>
</header>
<div id="mainMenuLayer"></div>
<div class="layout"><aside id="sidepanel" aria-labelledby="workspacePanelTitle"><div class="workspace-panel-heading"><div><span class="workspace-panel-eyebrow">Area di lavoro</span><strong id="workspacePanelTitle">Progetto</strong></div><button type="button" id="workspacePanelClose" class="panel-close" aria-label="Chiudi pannello" title="Chiudi pannello">×</button></div>
<section class="workspace-section" id="workspace-projects" data-workspace-panel="projects"><h2>Progetti</h2>
<div class="keybox">
  <div class="project-row"><input id="projectName" aria-label="Nome progetto" type="text" maxlength="120" placeholder="Nome progetto"><button id="projectSave" disabled>Salva</button></div>
  <div class="project-row"><button id="projectImportTokNav" type="button" onclick="window.open('import-toknav.php','_blank','noopener')">Importa TokNav / T Survey</button></div>
  <div class="project-row"><button id="projectTokNavPhotos" type="button" onclick="const a=window.GeoCADTokNavState.project?.archive_id;if(a)window.open('photos-toknav.php?archive='+encodeURIComponent(a),'_blank','noopener');else alert('Apri un progetto importato da TokNav per vedere le fotografie.')">Fotografie TokNav</button></div>
  <div class="project-row project-selector"><select id="projectList" aria-label="Progetti salvati" disabled><option value="">Nessun progetto salvato</option></select></div>
  <div class="project-actions"><button id="projectOpen" disabled>Apri</button><button id="projectNew" disabled>Nuovo</button><button id="projectDelete" aria-label="Elimina progetto salvato" title="Elimina il progetto salvato" disabled>Elimina</button></div>
  <div id="projectInfo" class="project-meta">Caricamento progetti…</div>
</div>
</section>
<section class="workspace-section" id="workspace-map" data-workspace-panel="map" hidden><h2>Base cartografica</h2><div class="tools"><button id="sat" disabled>Satellite</button><button id="road" disabled>Stradale</button><button id="none" disabled>Nessuna base</button><button id="hybrid" disabled>Ibrida</button></div>
</section>
<section class="workspace-section" id="workspace-search" data-workspace-panel="search" hidden><h2 id="searchSection">Ricerca</h2>
<div class="keybox">
  <div id="searchModeLabel" class="hint" style="margin-bottom:7px"><b>Ricerca Google</b></div>
  <div id="googleSearchBox">
    <input id="googleQuery" aria-label="Indirizzo o località" type="text" placeholder="Indirizzo o località" disabled>
    <button id="searchGoogle" class="full" disabled>Cerca su Google</button>
    <div id="googleSearchInfo" class="hint">Cerca un indirizzo o una località sulla base Google.</div>
  </div>
  <div id="catastoSearchBox" style="display:none">
    <input id="searchComune" aria-label="Comune" type="text" list="comuniList" autocomplete="off" placeholder="Comune (es. Busto Arsizio o B300)" disabled><datalist id="comuniList"></datalist>
    <div class="tools" style="margin-top:7px">
      <input id="searchFoglio" aria-label="Foglio" type="text" inputmode="numeric" placeholder="Foglio" disabled>
      <input id="searchParticella" aria-label="Particella" type="text" placeholder="Particella" disabled>
    </div>
    <button id="searchParcel" class="full" disabled>Cerca e centra</button>
    <div id="searchInfo" class="hint">Inserisci Comune, Foglio e Particella.</div>
  </div>
</div>
</section>
<section class="workspace-section" id="workspace-fiducials" data-workspace-panel="fiducials" hidden><h2>Punti fiduciali</h2>
<div class="keybox">
  <input id="pfQuery" aria-label="Cerca punto fiduciale" type="text" list="comuniList" autocomplete="off" placeholder="PF05/0059/D205 oppure Cuneo 59 5" disabled>
  <button id="pfSearch" class="full" disabled>Trova fiduciale</button>
  <div id="pfInfo" class="hint">Scrivi il nome del fiduciale, oppure Comune, foglio e numero. Con Comune e foglio vedi tutti i fiduciali del foglio.</div>
  <div id="pfCard" class="pf-card" hidden></div>
</div>
</section>
<section class="workspace-section" id="workspace-cadastre" data-workspace-panel="cadastre" hidden><h2>Catasto</h2><button id="catastoBtn" class="full" disabled>Catasto · OFF</button><label class="line">Opacità <input id="opacity" aria-label="Opacità Catasto" type="range" min="0" max="100" value="95" disabled><span id="opval">95%</span></label>
<div id="catastoFeedback" class="hint" role="status" aria-live="polite" hidden></div>
<div class="hint">Visualizza particelle, fabbricati, strade e acque. La ricerca catastale e l’aggancio ai confini si attivano insieme al Catasto. Riduci l’opacità per vedere la base Google sottostante.</div>
<details class="workspace-details"><summary>Stato del servizio catastale</summary><div id="diag" class="diag mobile-hide">Diagnostica WMS: non avviata.</div></details>
</section>
<section class="workspace-section" id="workspace-gps" data-workspace-panel="gps" hidden><h2>GPS</h2><button id="locate" class="full" disabled>◎ La mia posizione</button><div id="gpsinfo" class="hint">Dopo il caricamento puoi centrare la mappa sul GPS.</div>
</section>
<section class="workspace-section" id="workspace-drawing" data-workspace-panel="drawing" hidden><h2>Disegno CAD</h2><div class="tools"><button data-tool="point" disabled>⊕ Punto</button><button data-tool="line" disabled>╱ Linea</button><button data-tool="polygon" disabled>⬡ Poligono</button><button data-tool="delete" disabled>⌫ Elimina punto</button><button id="clear" disabled>⌫ Cancella tutto</button></div><div id="count" class="hint">0 elementi</div><div id="elementList" class="element-list"></div><button id="csvImport" class="full" disabled>Importa punti CSV</button><input id="csvFile" type="file" accept=".csv,.txt,text/csv,text/plain" hidden><div id="csvInfo" class="hint">Colonne NOME;EST;NORD;QUOTA in UTM 32/33, oppure NOME;LAT;LON in gradi.</div>
</section>
<section class="workspace-section" id="workspace-exports" data-workspace-panel="exports" hidden><h2>Esportazione TOKNAV</h2><button id="toknavProject" class="full" disabled>Esporta progetto TokNav</button><div id="toknavInfo" class="hint">Con Chrome o Edge su computer scegli direttamente la cartella T Survey 2.0 / Project; sugli altri browser, telefono compreso, scarichi uno ZIP da estrarre lì.</div><button id="csv" class="full" disabled>Esporta punti CSV</button><button id="dxf" class="full" disabled>Esporta disegno DXF</button><button id="geojson" class="full" disabled>Salva GeoJSON</button>


</section>
<div class="workspace-footer">Cartografia catastale © Agenzia delle Entrate<br>Indice catastale OnData · CC BY 4.0</div></aside><div id="map"></div></div>
<div id="mobileBackdrop" class="mobile-backdrop"></div>
<nav class="mobilebar" aria-label="Comandi rapidi">
  <button id="mobSearch" disabled><span class="ico">⌕</span><span>Cerca</span></button>
  <button id="mobCatasto" disabled><span class="ico">▱</span><span>Catasto</span></button>
  <button id="mobGps" disabled><span class="ico">◎</span><span>Posizione</span></button>
  <button id="mobPoint" disabled><span class="ico">⊕</span><span>Punto</span></button>
  <button id="mobMenu" disabled><span class="ico">☰</span><span>Menu</span></button>
</nav>
<div id="status" class="status">Caricamento Google Maps…</div>
<script src="https://cdn.jsdelivr.net/npm/proj4@2.12.1/dist/proj4.js"></script>
<script src="assets/geocad-toknav-state.js?v=20261202-1"></script>
<script>
proj4.defs('EPSG:3857','+proj=merc +a=6378137 +b=6378137 +lat_ts=0 +lon_0=0 +x_0=0 +y_0=0 +k=1 +units=m +nadgrids=@null +wktext +no_defs');
proj4.defs('EPSG:25832','+proj=utm +zone=32 +ellps=GRS80 +units=m +no_defs +type=crs');
proj4.defs('EPSG:25833','+proj=utm +zone=33 +ellps=GRS80 +units=m +no_defs +type=crs');
proj4.defs('EPSG:25834','+proj=utm +zone=34 +ellps=GRS80 +units=m +no_defs +type=crs');
proj4.defs('EPSG:32632','+proj=utm +zone=32 +datum=WGS84 +units=m +no_defs');
let map=null,geocoder=null,cadOverlay=null,drawingMode=null,tempPath=[],tempPolyline=null,features=[],searchHighlights=[],precisionPointMode=false,precisionTargetOverlay=null,precisionTargetEl=null,appFullscreen=false,gpsMarker=null,gpsAccuracyCircle=null,gpsWatchId=null,gpsLastPosition=null,gpsCenterOnNextFix=false;
let cadOpacity=.95,tileLoads=0,tileErrors=0,proxyRequests=0,serverRetries=0,reprojectedResponses=0,cacheHits=0,cacheMisses=0,cacheUnknown=0,lastTileUrl='',lastZoom=0,lastGroup='—';
let groupStats={base:{ok:0,err:0},detail:{ok:0,err:0}};
const WMS_GROUPS={
  base:['acque','strade'],
  detail17:['CP.CadastralParcel','fabbricati'],
  detail18:['CP.CadastralParcel','fabbricati','vestizioni']
};
const $=id=>document.getElementById(id),status=t=>$('status').textContent=t;
const PROJECT_CSRF=<?= json_encode(geocad_csrf_token(), JSON_UNESCAPED_SLASHES) ?>;
let currentProjectId=null,currentProjectLimit=1,currentProjectCount=0;
function enableUI(){document.querySelectorAll('button[disabled],input[disabled]').forEach(x=>x.disabled=false)}
async function loadGoogle(){
  if(window.google?.maps){initMap();return}
  status('Caricamento configurazione Google Maps…');
  try{
    const r=await fetch('/api/maps-config.php',{cache:'no-store'});
    if(!r.ok)throw new Error('Configurazione non disponibile');
    const cfg=await r.json();
    if(!cfg.key)throw new Error('Chiave Google Maps non configurata');
    window.__philloInit=initMap;
    const s=document.createElement('script');
    s.src='https://maps.googleapis.com/maps/api/js?key='+encodeURIComponent(cfg.key)+'&callback=__philloInit&loading=async&auth_referrer_policy=origin';
    s.async=true;
    s.onerror=()=>status('Google Maps non è stato caricato. Controlla la configurazione della chiave.');
    document.head.appendChild(s);
    status('Caricamento Google Maps…');
  }catch(e){
    status('Google Maps: configurazione della chiave mancante.');
  }
}
window.addEventListener('DOMContentLoaded',()=>{loadProjectList();loadGoogle();});
function initMap(){map=new google.maps.Map($('map'),{center:{lat:44.39,lng:7.55},zoom:18,mapTypeId:'roadmap',streetViewControl:false,mapTypeControl:false,fullscreenControl:false,disableDoubleClickZoom:true});geocoder=new google.maps.Geocoder();map.addListener('maptypeid_changed',()=>window.geocadNavigation?.refresh());enableUI();updateSearchMode();updateDiag();initMapCommandMenu();initPrecisionPointMode();map.addListener('click',cadClick);map.addListener('zoom_changed',()=>{if(catastoActive&&map.getZoom()<17)status('Con Catasto attivo lo zoom minimo è 17.');});status('Google caricato. Vista stradale, zoom 18; Catasto spento all’avvio.');offerDraftRestore();}
function normX(x,z){const n=2**z;return ((x%n)+n)%n}
function tileLonLatBounds(coord,z){const n=2**z,x=normX(coord.x,z),y=coord.y;const lon1=x/n*360-180,lon2=(x+1)/n*360-180;const latFromY=v=>180/Math.PI*Math.atan(Math.sinh(Math.PI*(1-2*v/n)));const lat1=latFromY(y+1),lat2=latFromY(y);return {west:lon1,south:lat1,east:lon2,north:lat2}}
function zoneForLon(lon){if(lon<12)return 32;if(lon<18)return 33;return 34}
function proxyTileUrl(group,coord,z){
  const x=normX(coord.x,z),y=coord.y;
  const q=new URLSearchParams({group,x:String(x),y:String(y),z:String(z)});
  lastTileUrl='/api/catasto.php?'+q.toString();
  return lastTileUrl;
}
function updateDiag(){
  const cls=tileErrors?'bad':'ok';
  const mode=lastZoom<17?'Catasto non richiesto sotto zoom 17':('Zoom '+lastZoom+' · ultimo gruppo: '+lastGroup);
  $('diag').innerHTML='Diagnostica WMS v12: <span class="'+cls+'">'+tileLoads+' tile complete · '+tileErrors+' errori finali</span><br>'+
    'Proxy: '+proxyRequests+' richieste · retry server: '+serverRetries+' · riproiettate: '+reprojectedResponses+'<br>'+
    'Cache server: HIT '+cacheHits+' · MISS '+cacheMisses+' · ? '+cacheUnknown+'<br>'+
    'Cache pagina: '+cadastreMemoryHits+' riusi · '+cadastreMemoryCache.size+' immagini in memoria<br>'+
    'Base Acque/Strade: '+groupStats.base.ok+'/'+groupStats.base.err+' · Dettaglio: '+groupStats.detail.ok+'/'+groupStats.detail.err+'<br>'+
    mode+'<br>Ultima richiesta: '+(lastTileUrl||'—');
  updateCadastreFeedback();
}
const CADASTRE_CLIENT_VERSION='php-gps-20261112-cache-1';
// Private to this page: keep only decoded PNGs, within the server's freshness period.
class CadastreMemoryCache {
  constructor({maxEntries=256,maxBytes=16*1024*1024,maxAgeMs=300000,now=()=>Date.now()}={}){
    this.entries=new Map();
    this.bytes=0;
    this.maxEntries=maxEntries;
    this.maxBytes=maxBytes;
    this.maxAgeMs=maxAgeMs;
    this.now=now;
  }
  get size(){return this.entries.size;}
  delete(url){
    const entry=this.entries.get(url);
    if(!entry)return;
    this.bytes-=entry.blob.size;
    this.entries.delete(url);
  }
  clear(){this.entries.clear();this.bytes=0;}
  get(url){
    const entry=this.entries.get(url);
    if(!entry)return null;
    if(entry.expiresAt<=this.now()){this.delete(url);return null;}
    this.entries.delete(url);
    this.entries.set(url,entry);
    return {response:entry.response,blob:entry.blob,memoryHit:true};
  }
  put(url,response,blob){
    this.delete(url);
    const control=(response.headers.get('cache-control')||'').toLowerCase();
    const maxAge=control.match(/(?:^|,)\s*max-age\s*=\s*"?(\d+)/);
    if(!response.ok||!/image\/png/i.test(response.headers.get('content-type')||'')
      ||!maxAge||/(?:^|,)\s*(?:no-store|no-cache)(?:\s|,|=|$)/.test(control)
      ||!blob||blob.size<=0||blob.size>this.maxBytes||this.maxEntries<1)return;
    const now=this.now();
    const date=Date.parse(response.headers.get('date')||'');
    const age=Math.max(0,Number(response.headers.get('age'))||0)*1000;
    const apparentAge=Number.isFinite(date)?Math.max(0,now-date):0;
    const remaining=Math.min(Number(maxAge[1])*1000,this.maxAgeMs)-Math.max(age,apparentAge);
    if(remaining<=0)return;
    for(const [key,entry] of this.entries)if(entry.expiresAt<=now)this.delete(key);
    while(this.entries.size>=this.maxEntries||this.bytes+blob.size>this.maxBytes){
      this.delete(this.entries.keys().next().value);
    }
    this.entries.set(url,{blob,expiresAt:now+remaining,response:{
      ok:response.ok,status:response.status,headers:new Headers(response.headers)
    }});
    this.bytes+=blob.size;
  }
}

const cadastreMemoryCache=new CadastreMemoryCache();
let cadastreMemoryHits=0;
window.addEventListener('pagehide',()=>cadastreMemoryCache.clear());
const cadastreTiles=new Set();
function updateCadastreFeedback(){
  const box=$('catastoFeedback');
  if(!box)return;
  box.hidden=!catastoActive;
  if(!catastoActive){box.textContent='';return;}
  let pending=0,loaded=0,hasDetail=false;
  const errors=[];
  cadastreTiles.forEach(tile=>{
    if(tile._released)return;
    tile._groups.forEach(group=>{
      if(group.state==='pending')pending++;
      if(group.state==='ok'){
        loaded++;
        if(group.key==='detail'&&group.hasInk!==false)hasDetail=true;
      }
      if(group.state==='error')errors.push(group.error);
    });
  });
  box.className='hint'+(errors.length?' bad':'');
  if(errors.length){
    box.textContent=(pending?'Caricamento ancora in corso. ':'')+'Immagini non caricate: '+errors[errors.length-1].replace(/\.+$/,'')+'. Spegni e riaccendi Catasto per riprovare.';
  }else if(pending){
    box.textContent='Caricamento Catasto: '+pending+' immagini in attesa…';
  }else if(loaded&&!hasDetail){
    box.textContent='Le immagini catastali ricevute in questa vista sono interamente trasparenti. Verifica la copertura della zona o prova un altro zoom.';
  }else if(loaded){
    box.textContent='Catasto caricato.';
  }else{
    box.textContent='Attendo le immagini catastali…';
  }
}
function cadastreImageHasInk(img){
  try{
    const canvas=document.createElement('canvas');
    canvas.width=256;canvas.height=256;
    const ctx=canvas.getContext('2d',{willReadFrequently:true});
    if(!ctx)return null;
    ctx.drawImage(img,0,0);
    const rgba=ctx.getImageData(0,0,256,256).data;
    for(let i=3;i<rgba.length;i+=4)if(rgba[i])return true;
    return false;
  }catch{return null;}
}
// Limit uncached shared-hosting work; abandon old viewport requests promptly.
const cadastreQueue=[];
let cadastreRunning=0;
const CADASTRE_REQUEST_TIMEOUT=22000;
function pumpCadastreQueue(){
  while(cadastreRunning<2&&cadastreQueue.length){
    cadastreQueue.shift()();
  }
}
function cadastrePause(ms,signal){
  return new Promise((resolve,reject)=>{
    if(signal.aborted){reject(new DOMException('Tile rilasciata','AbortError'));return;}
    const aborted=()=>{clearTimeout(timer);reject(new DOMException('Tile rilasciata','AbortError'));};
    const timer=setTimeout(()=>{signal.removeEventListener('abort',aborted);resolve();},ms);
    signal.addEventListener('abort',aborted,{once:true});
  });
}
function fetchCadastreTile(url,signal){
  if(signal.aborted)return Promise.reject(new DOMException('Tile rilasciata','AbortError'));
  const cached=cadastreMemoryCache.get(url);
  if(cached)return Promise.resolve(cached);
  return new Promise((resolve,reject)=>{
    cadastreQueue.push(()=>{
      if(signal.aborted){reject(new DOMException('Tile rilasciata','AbortError'));return;}
      const cached=cadastreMemoryCache.get(url);
      if(cached){resolve(cached);return;}
      cadastreRunning++;
      (async()=>{
        for(let attempt=0;attempt<3;attempt++){
          if(signal.aborted)throw new DOMException('Tile rilasciata','AbortError');
          const controller=new AbortController();
          const cancel=()=>controller.abort();
          signal.addEventListener('abort',cancel,{once:true});
          let timedOut=false,retryDelay=1000*(attempt+1),failure;
          const timer=setTimeout(()=>{timedOut=true;controller.abort();},CADASTRE_REQUEST_TIMEOUT);
          try{
            proxyRequests++;updateDiag();
            const response=await fetch(url,{signal:controller.signal,credentials:'same-origin'});
            if(!response.ok){
              let message='Il server non ha restituito la cartografia';
              if((response.headers.get('content-type')||'').includes('application/json')){
                const data=await response.json().catch(()=>null);
                if(typeof data?.error==='string')message=data.error.replace(/[\x00-\x1f]/g,' ').slice(0,180);
              }else{
                await response.text();
              }
              if(response.status===401){message='Sessione scaduta: accedi di nuovo';cadastreMemoryCache.clear();status(message);}
              failure=new Error('HTTP '+response.status+' · '+message);
              failure.retryable=[429,500,502,503,504,508].includes(response.status);
              if(response.headers.get('x-phillo-wms-busy')==='true')failure.retryable=false;
              const retryAfter=Number(response.headers.get('retry-after'));
              if(Number.isFinite(retryAfter)&&retryAfter>0)retryDelay=Math.min(3000,retryAfter*1000);
              throw failure;
            }
            if(!(response.headers.get('content-type')||'').includes('image/png')){
              await response.text();
              failure=new Error('Il server ha restituito una risposta diversa da una PNG');
              failure.retryable=false;
              throw failure;
            }
            const blob=await response.blob();
            return {response,blob};
          }catch(error){
            if(signal.aborted)throw new DOMException('Tile rilasciata','AbortError');
            failure=timedOut?new Error('Tempo di attesa del server esaurito'):error;
            if(attempt===2||failure.retryable===false)throw failure;
          }finally{
            clearTimeout(timer);
            signal.removeEventListener('abort',cancel);
          }
          await cadastrePause(retryDelay,signal);
        }
      })().then(resolve,reject).finally(()=>{cadastreRunning--;pumpCadastreQueue();});
    });
    pumpCadastreQueue();
  });
}
function makeCadastreMapType(){
  return {
    tileSize:new google.maps.Size(256,256),maxZoom:22,minZoom:17,name:'Catasto',alt:'Catasto Agenzia Entrate',
    getTile(coord,zoom,doc){
      const div=doc.createElement('div');
      div.dataset.cadastreTile='true';
      div.style.cssText='width:256px;height:256px;position:relative;background:transparent;overflow:hidden;opacity:'+cadOpacity;
      div._abort=new AbortController();
      div._urls=new Set();
      lastZoom=zoom;
      if(zoom<17){updateDiag();return div;}

      const groups=[
        {key:'base',proxy:'base',label:'Acque/Strade'},
        {key:'detail',proxy:zoom>=18?'detail18':'detail17',label:zoom>=18?'Particelle/Fabbricati/Vestizioni':'Particelle/Fabbricati'}
      ];
      groups.forEach(g=>{g.state='pending';});
      div._groups=groups;
      cadastreTiles.add(div);
      let pending=groups.length,tileFailed=false;
      const settle=failed=>{
        if(div._released)return;
        if(failed)tileFailed=true;
        pending--;
        if(pending===0){
          if(tileFailed)tileErrors++; else tileLoads++;
          updateDiag();
        }
      };

      groups.forEach((g,idx)=>{
        const img=doc.createElement('img');
        img.width=256;img.height=256;img.alt='';img.decoding='async';
        img.dataset.cadastre='true';
        img.style.cssText='position:absolute;inset:0;width:256px;height:256px;display:block;pointer-events:none;z-index:'+(idx+1);
        div.appendChild(img);
        const url=proxyTileUrl(g.proxy,coord,zoom);
        lastGroup=g.label;
        updateDiag();

        fetchCadastreTile(url,div._abort.signal)
          .then(({response,blob,memoryHit=false})=>{
            if(div._released)return null;
            if(memoryHit)cadastreMemoryHits++;
            else{
            const attempts=parseInt(response.headers.get('x-phillo-upstream-attempts')||'1',10);
            if(Number.isFinite(attempts)&&attempts>1)serverRetries+=attempts-1;
            const vc=(response.headers.get('x-phillo-cache')||'').toUpperCase();
            if(vc==='HIT')cacheHits++;
            else if(vc==='MISS'||vc==='STALE'||vc==='BYPASS')cacheMisses++;
            else cacheUnknown++;
            if((response.headers.get('x-phillo-reprojected')||'').toLowerCase()==='true')reprojectedResponses++;
            }
            if(!response.ok)throw new Error('Proxy HTTP '+response.status);
            const type=response.headers.get('content-type')||'';
            if(!type.includes('image'))throw new Error('Risposta proxy non immagine');
            return {response,blob,memoryHit};
          })
          .then(async result=>{
            if(!result||div._released)return;
            const {response,blob,memoryHit}=result;
            const objectUrl=URL.createObjectURL(blob);
            div._urls.add(objectUrl);
            img.src=objectUrl;
            try{
              await img.decode();
              if(div._released)return;
              if(!memoryHit)cadastreMemoryCache.put(url,response,blob);
              g.hasInk=cadastreImageHasInk(img);
              g.state='ok';
              groupStats[g.key].ok++;
              settle(false);
              updateCadastreFeedback();
            }finally{
              URL.revokeObjectURL(objectUrl);
              div._urls.delete(objectUrl);
            }
          })
          .catch(error=>{
            if(div._released)return;
            cadastreMemoryCache.delete(url);
            g.state='error';
            g.error=String(error?.message||'Errore di rete').slice(0,220);
            groupStats[g.key].err++;
            settle(true);
            updateCadastreFeedback();
          });
      });
      return div;
    },
    releaseTile(tile){
      tile._released=true;
      tile._abort.abort();
      tile._urls.forEach(url=>URL.revokeObjectURL(url));
      tile._urls.clear();
      while(tile.firstChild)tile.removeChild(tile.firstChild);
      cadastreTiles.delete(tile);
      updateCadastreFeedback();
    }
  };
}
function installCadastre(){cadOverlay=makeCadastreMapType();map.overlayMapTypes.insertAt(0,cadOverlay);updateDiag()}
let catastoActive=false,previousMinZoom=null,previousMaxZoom=null;

function resetCadStats(){
  tileLoads=0;tileErrors=0;proxyRequests=0;serverRetries=0;reprojectedResponses=0;
  cacheHits=0;cacheMisses=0;cacheUnknown=0;cadastreMemoryHits=0;lastTileUrl='';lastGroup='—';
  groupStats={base:{ok:0,err:0},detail:{ok:0,err:0}};
}

function updateSearchMode(){
  const googleBox=$('googleSearchBox');
  const catastoBox=$('catastoSearchBox');
  const label=$('searchModeLabel');
  if(!googleBox||!catastoBox||!label)return;
  googleBox.style.display='block';
  catastoBox.style.display=catastoActive?'block':'none';
  label.innerHTML=catastoActive?'<b>Ricerca Google e catastale</b>':'<b>Ricerca Google</b>';
}

function setCatastoButtonState(on){
  catastoActive=on;
  updateCadastreFeedback();
  const b=$('catastoBtn');
  b.classList.toggle('active',on);
  b.textContent=on?'Catasto · ATTIVO':'Catasto · OFF';
  const mb=$('mobCatasto');
  if(mb)mb.classList.toggle('active',on);
  updateSearchMode();
  syncMapCommandState();
}

function activateCatasto(){
  if(!map||catastoActive)return;
  const center=map.getCenter();
  previousMinZoom=map.get('minZoom')??null;
  previousMaxZoom=map.get('maxZoom')??null;

  resetCadStats();
  map.overlayMapTypes.clear();

  map.setOptions({
    minZoom:17,
    maxZoom:22
  });

  map.setZoom(17);
  if(center)map.setCenter(center);
  cadOverlay=makeCadastreMapType();
  map.overlayMapTypes.insertAt(0,cadOverlay);

  setCatastoButtonState(true);
  updateDiag();
  status('Catasto ATTIVO · zoom consentito 17–22 · centro mantenuto.');
  startGpsTracking(false);
}

function deactivateCatasto(){
  if(!map)return;
  const center=map.getCenter();
  map.overlayMapTypes.clear();
  map.setOptions({
    minZoom:previousMinZoom,
    maxZoom:previousMaxZoom
  });
  if(center)map.setCenter(center);
  setCatastoButtonState(false);
  updateDiag();
  status('Catasto spento · base e limiti zoom precedenti ripristinati.');
}

function toggleCatasto(){
  if(catastoActive)deactivateCatasto();
  else activateCatasto();
}

$('catastoBtn').onclick=toggleCatasto;
$('opacity').oninput=e=>{
  cadOpacity=+e.target.value/100;
  $('opval').textContent=e.target.value+'%';
  if(catastoActive)cadastreTiles.forEach(tile=>{tile.style.opacity=String(cadOpacity);});
};

function getGoogleBaseType(){
  if(!map)return '';
  const type=map.getMapTypeId()||'roadmap';
  const hidden=type==='roadmap'&&(map.get('styles')||[]).some(style=>
    style.featureType==='all'&&(style.stylers||[]).some(rule=>rule.visibility==='off')
  );
  return hidden?'none':type;
}
function setGoogleBase(type){
  if(!map)return;
  map.setMapTypeId(type==='none'?'roadmap':type);
  map.setOptions({styles:type==='none'?[{featureType:'all',stylers:[{visibility:'off'}]}]:null});
  syncMapCommandState();
  window.geocadNavigation?.refresh();
  if(type==='none')status('Base Google nascosta.');
}
$('sat').onclick=()=>setGoogleBase('satellite');
$('road').onclick=()=>setGoogleBase('roadmap');
$('hybrid').onclick=()=>setGoogleBase('hybrid');
$('none').onclick=()=>setGoogleBase('none');

async function searchGoogleMap(){
  const query=$('googleQuery').value.trim();
  if(!query){
    $('googleSearchInfo').textContent='Inserisci un indirizzo o una località.';
    status('Ricerca Google: testo mancante.');
    return;
  }
  if(!geocoder){
    status('Ricerca Google non disponibile.');
    return;
  }

  const btn=$('searchGoogle');
  btn.disabled=true;
  btn.textContent='Ricerca…';
  $('googleSearchInfo').textContent='Ricerca su Google in corso…';
  clearParcelHighlight();

  try{
    const results=await new Promise((resolve,reject)=>{
      geocoder.geocode({address:query},(res,st)=>{
        if(st==='OK'&&res?.length)resolve(res);
        else reject(new Error(st==='ZERO_RESULTS'?'Nessun risultato trovato.':'Ricerca Google non disponibile: '+st));
      });
    });

    const result=results[0];
    const loc=result.geometry.location;
    if(result.geometry.viewport){
      map.fitBounds(result.geometry.viewport);
    }else{
      map.setCenter(loc);
      map.setZoom(18);
    }
    $('googleSearchInfo').textContent=result.formatted_address||query;
    status('Mappa centrata sul risultato Google: '+(result.formatted_address||query));
    if(window.innerWidth<=720)setMobileDrawer(false);
  }catch(e){
    $('googleSearchInfo').textContent=e.message;
    status('Ricerca Google: '+e.message);
  }finally{
    btn.disabled=false;
    btn.textContent='Cerca su Google';
  }
}

$('searchGoogle').onclick=searchGoogleMap;
$('googleQuery').addEventListener('keydown',e=>{if(e.key==='Enter')searchGoogleMap()});

function clearParcelHighlight(){
  searchHighlights.forEach(x=>x.setMap(null));
  searchHighlights=[];
}

function highlightParcel(data){
  clearParcelHighlight();
  const bounds=new google.maps.LatLngBounds();

  if(Array.isArray(data.paths)&&data.paths.length){
    data.paths.forEach(path=>{
      const clean=(path||[])
        .filter(p=>Number.isFinite(Number(p.lat))&&Number.isFinite(Number(p.lng)))
        .map(p=>({lat:Number(p.lat),lng:Number(p.lng)}));
      if(clean.length<3)return;
      clean.forEach(p=>bounds.extend(p));
      searchHighlights.push(new google.maps.Polygon({
        paths:clean,
        map,
        strokeColor:'#ffea00',
        strokeOpacity:1,
        strokeWeight:4,
        fillColor:'#ffea00',
        fillOpacity:.20,
        clickable:false,
        zIndex:50
      }));
    });
  }

  if(!searchHighlights.length&&data.bounds){
    const b={
      south:Number(data.bounds.south),
      west:Number(data.bounds.west),
      north:Number(data.bounds.north),
      east:Number(data.bounds.east)
    };
    if(Object.values(b).every(Number.isFinite)){
      bounds.extend({lat:b.south,lng:b.west});
      bounds.extend({lat:b.north,lng:b.east});
      searchHighlights.push(new google.maps.Rectangle({
        bounds:b,
        map,
        strokeColor:'#ffea00',
        strokeOpacity:1,
        strokeWeight:4,
        fillColor:'#ffea00',
        fillOpacity:.12,
        clickable:false,
        zIndex:50
      }));
    }
  }

  return !bounds.isEmpty();
}

async function searchCadastralParcel(){
  const comune=$('searchComune').value.trim();
  const foglio=$('searchFoglio').value.trim();
  const particella=$('searchParticella').value.trim();
  if(!comune||!foglio||!particella){
    $('searchInfo').textContent='Compila Comune, Foglio e Particella.';
    status('Ricerca catastale: dati incompleti.');
    return;
  }

  const btn=$('searchParcel');
  btn.disabled=true;
  btn.textContent='Ricerca…';
  $('searchInfo').textContent='Interrogazione del Catasto in corso…';
  clearParcelHighlight();
  status('Ricerca catastale in corso…');

  try{
    // L'indice OnData (Parquet su GitHub) risolve Comune/Foglio/Particella in localId e punto;
    // il server PHP recupera poi la geometria ufficiale dal WFS.
    const {lookupParcel}=await import('/assets/parcel-index.js');
    // "CUNEO (D205)" arriva dai suggerimenti: si cerca per codice, che è univoco.
    const code=comune.match(/\(([A-Za-z]\d{3})\)\s*$/)?.[1];
    const ref=await lookupParcel({comune:code||comune,foglio,particella});
    const q=new URLSearchParams({comune:ref.comune,comuneName:ref.comuneName,foglio:ref.foglio,
      particella:ref.particella,localId:ref.localId,lat:String(ref.lat),lng:String(ref.lng)});
    const r=await fetch('/api/cerca-particella.php?'+q.toString(),{cache:'no-store'});
    const data=await r.json().catch(()=>({}));
    if(!r.ok){
      let msg=data.error||('Errore HTTP '+r.status);
      if(data.options?.length){
        msg+=': '+data.options.map(x=>x.name+' ('+x.code+')').join(', ');
      }else if(data.matches?.length){
        msg+=': '+data.matches.join(', ');
      }
      throw new Error(msg);
    }

    if(!catastoActive)activateCatasto();
    const p={lat:Number(data.center.lat),lng:Number(data.center.lng)};
    map.setCenter(p);
    highlightParcel(data);

    const label=(data.comune?.name||comune)+' ('+(data.comune?.code||'')+') · Foglio '+foglio+' · Particella '+particella;
    $('searchInfo').textContent=label+' · '+data.ref;
    status('Particella trovata, centrata ed evidenziata: '+label);
    if(window.innerWidth<=720)setMobileDrawer(false);
  }catch(e){
    $('searchInfo').textContent=e.message;
    status('Ricerca catastale: '+e.message);
  }finally{
    btn.disabled=false;
    btn.textContent='Cerca e centra';
  }
}

$('searchParcel').onclick=searchCadastralParcel;
['searchComune','searchFoglio','searchParticella'].forEach(id=>{
  $(id).addEventListener('keydown',e=>{if(e.key==='Enter')searchCadastralParcel()});
});

function updateGpsMarker(position,centerMap=false){
  if(!map||!position?.coords)return;
  const q={lat:position.coords.latitude,lng:position.coords.longitude};
  const accuracy=Math.max(0,Number(position.coords.accuracy)||0);
  gpsLastPosition=position;

  if(!gpsAccuracyCircle){
    gpsAccuracyCircle=new google.maps.Circle({
      map,
      clickable:false,
      strokeColor:'#1976d2',
      strokeOpacity:.65,
      strokeWeight:1,
      fillColor:'#1976d2',
      fillOpacity:.08,
      zIndex:99998
    });
  }
  gpsAccuracyCircle.setMap(map);
  gpsAccuracyCircle.setCenter(q);
  gpsAccuracyCircle.setRadius(accuracy);

  if(!gpsMarker){
    gpsMarker=new google.maps.Marker({
      map,
      position:q,
      clickable:false,
      zIndex:99999,
      title:'Posizione GPS',
      icon:{
        path:google.maps.SymbolPath.CIRCLE,
        scale:7,
        fillColor:'#1976d2',
        fillOpacity:1,
        strokeColor:'#ffffff',
        strokeOpacity:1,
        strokeWeight:3
      }
    });
  }else{
    gpsMarker.setMap(map);
    gpsMarker.setPosition(q);
  }

  $('gpsinfo').textContent=q.lat.toFixed(6)+', '+q.lng.toFixed(6)+' ±'+Math.round(accuracy)+' m';
  if(centerMap){
    map.setOptions({center:q,zoom:Math.max(18,map.getZoom())});
    status('Posizione GPS visualizzata e mappa centrata.');
  }else{
    status('Posizione GPS aggiornata · precisione ±'+Math.round(accuracy)+' m.');
  }
}

function gpsError(e){
  gpsCenterOnNextFix=false;
  status('GPS: '+({1:'permesso negato',2:'posizione non disponibile',3:'tempo scaduto'}[e.code]||e.message));
}

function startGpsTracking(centerMap=true){
  if(!navigator.geolocation){status('GPS non disponibile.');return}
  gpsCenterOnNextFix=gpsCenterOnNextFix||centerMap;
  if(gpsLastPosition){
    updateGpsMarker(gpsLastPosition,!!centerMap);
    gpsCenterOnNextFix=false;
  }
  if(gpsWatchId!==null)return;
  status('Attivazione posizione GPS…');
  gpsWatchId=navigator.geolocation.watchPosition(
    p=>{
      const centerNow=gpsCenterOnNextFix;
      gpsCenterOnNextFix=false;
      updateGpsMarker(p,centerNow);
    },
    e=>{
      gpsWatchId=null;
      gpsError(e);
    },
    {enableHighAccuracy:true,timeout:20000,maximumAge:2000}
  );
}

$('locate').onclick=()=>startGpsTracking(true);
let pointSnapBusy=false;

function metersPerPixelAt(lat){
  const z=map?.getZoom?.()||18;
  return 156543.03392*Math.cos(lat*Math.PI/180)/Math.pow(2,z);
}

function snapToleranceMeters(p){
  return Math.max(0.4,Math.min(8,metersPerPixelAt(p.lat)*10));
}

function localXY(p,ref){
  const kx=111320*Math.cos(ref.lat*Math.PI/180),ky=110540;
  return {x:(p.lng-ref.lng)*kx,y:(p.lat-ref.lat)*ky};
}

function fromLocalXY(v,ref){
  const kx=111320*Math.cos(ref.lat*Math.PI/180),ky=110540;
  return {lat:ref.lat+v.y/ky,lng:ref.lng+v.x/kx};
}

function cadSnapPaths(){
  const out=[];
  features.filter(f=>f.type==='line'||f.type==='polygon').forEach(f=>{
    let path=[];
    if(f.obj?.getPath){
      f.obj.getPath().forEach(ll=>path.push({lat:ll.lat(),lng:ll.lng()}));
    }else{
      path=(f.path||[]).map(p=>({lat:p.lat,lng:p.lng}));
    }
    if(f.type==='polygon'&&path.length>2){
      const a=path[0],b=path[path.length-1];
      if(a.lat!==b.lat||a.lng!==b.lng)path.push({...a});
    }
    if(path.length>1)out.push(path);
  });
  return out;
}

async function cadastralSnapPaths(p,radius){
  if(!catastoActive)return [];
  try{
    const q=new URLSearchParams({
      lat:p.lat.toFixed(8),
      lng:p.lng.toFixed(8),
      radius:radius.toFixed(2)
    });
    const r=await fetch('/api/snap-catasto.php?'+q.toString(),{cache:'no-store'});
    if(!r.ok)return [];
    const data=await r.json();
    return Array.isArray(data.paths)?data.paths:[];
  }catch{
    return [];
  }
}

function nearestSnapCandidate(p,paths,tolerance){
  const ref=p;
  const vertices=[];
  const segments=[];

  paths.forEach((path,pathIndex)=>{
    const clean=(path||[]).filter(q=>Number.isFinite(Number(q.lat))&&Number.isFinite(Number(q.lng)))
      .map(q=>({lat:Number(q.lat),lng:Number(q.lng)}));
    clean.forEach((q,i)=>{
      const v=localXY(q,ref);
      vertices.push({q,v,pathIndex,index:i});
    });
    for(let i=0;i+1<clean.length;i++){
      const a=localXY(clean[i],ref),b=localXY(clean[i+1],ref);
      segments.push({a,b,qa:clean[i],qb:clean[i+1],pathIndex,index:i,count:clean.length-1});
    }
  });

  const d2=v=>v.x*v.x+v.y*v.y;
  const tol2=tolerance*tolerance;
  let bestIntersection=null,bestIntersectionD2=Infinity;

  const cross=(a,b)=>a.x*b.y-a.y*b.x;
  for(let i=0;i<segments.length;i++){
    const s1=segments[i];
    for(let j=i+1;j<segments.length;j++){
      const s2=segments[j];
      if(s1.pathIndex===s2.pathIndex){
        const adjacent=Math.abs(s1.index-s2.index)<=1||
          (s1.index===0&&s2.index===s1.count-1)||
          (s2.index===0&&s1.index===s2.count-1);
        if(adjacent)continue;
      }
      const r={x:s1.b.x-s1.a.x,y:s1.b.y-s1.a.y};
      const s={x:s2.b.x-s2.a.x,y:s2.b.y-s2.a.y};
      const den=cross(r,s);
      if(Math.abs(den)<1e-9)continue;
      const qp={x:s2.a.x-s1.a.x,y:s2.a.y-s1.a.y};
      const t=cross(qp,s)/den,u=cross(qp,r)/den;
      if(t<-1e-8||t>1+1e-8||u<-1e-8||u>1+1e-8)continue;
      const v={x:s1.a.x+t*r.x,y:s1.a.y+t*r.y};
      const dd=d2(v);
      if(dd<=tol2&&dd<bestIntersectionD2){
        bestIntersectionD2=dd;
        bestIntersection=v;
      }
    }
  }
  if(bestIntersection){
    return {position:fromLocalXY(bestIntersection,ref),type:'incrocio',distance:Math.sqrt(bestIntersectionD2)};
  }

  let bestVertex=null,bestVertexD2=Infinity;
  vertices.forEach(v=>{
    const dd=d2(v.v);
    if(dd<=tol2&&dd<bestVertexD2){bestVertexD2=dd;bestVertex=v.v}
  });
  if(bestVertex){
    return {position:fromLocalXY(bestVertex,ref),type:'vertice',distance:Math.sqrt(bestVertexD2)};
  }

  let bestLine=null,bestLineD2=Infinity;
  segments.forEach(seg=>{
    const vx=seg.b.x-seg.a.x,vy=seg.b.y-seg.a.y;
    const len2=vx*vx+vy*vy;
    if(len2<1e-12)return;
    let t=-(seg.a.x*vx+seg.a.y*vy)/len2;
    t=Math.max(0,Math.min(1,t));
    const v={x:seg.a.x+t*vx,y:seg.a.y+t*vy};
    const dd=d2(v);
    if(dd<=tol2&&dd<bestLineD2){bestLineD2=dd;bestLine=v}
  });
  if(bestLine){
    return {position:fromLocalXY(bestLine,ref),type:'linea',distance:Math.sqrt(bestLineD2)};
  }

  return {position:p,type:null,distance:null};
}

async function snapPosition(p){
  const tolerance=snapToleranceMeters(p);
  const paths=cadSnapPaths();
  const catPaths=await cadastralSnapPaths(p,tolerance*1.35);
  paths.push(...catPaths);
  const result=nearestSnapCandidate(p,paths,tolerance);
  result.tolerance=tolerance;
  return result;
}

function snapStatus(prefix,snap){
  if(!snap.type)return prefix+' senza aggancio.';
  return prefix+' agganciato a '+snap.type+' · scarto '+snap.distance.toFixed(2)+' m.';
}

function createPointFeature(p,opts={}){
  const obj=new google.maps.Marker({
    position:p,
    map,
    label:cleanPointName(opts.name)||String(features.filter(f=>f.type==='point').length+1),
    draggable:true,
    title:'Trascina per correggere la posizione; al rilascio viene applicato di nuovo lo snap'
  });
  const feature={type:'point',path:[p],obj,name:cleanPointName(opts.name),h:Number(opts.h)||0,...window.GeoCADTokNavState.pointFields(opts)};

  obj.addListener('click',()=>{
    if(drawingMode==='delete'){
      deletePointFeature(feature);
      return;
    }
    const pointIndex=features.filter(f=>f.type==='point').indexOf(feature)+1;
    if(pointIndex>0)status('Punto '+pointIndex+' selezionato · trascinalo per spostarlo oppure usa "Elimina punto".');
  });
  obj.addListener('dragstart',()=>status('Sposta il punto e rilascialo: verrà cercato nuovamente lo snap.'));
  obj.addListener('drag',e=>{
    const q={lat:e.latLng.lat(),lng:e.latLng.lng()};
    status('Posizione provvisoria: '+q.lat.toFixed(7)+', '+q.lng.toFixed(7));
  });
  obj.addListener('dragend',async e=>{
    const rawDrop={lat:e.latLng.lat(),lng:e.latLng.lng()};
    status('Ricerca aggancio nella nuova posizione…');
    const moved=await snapPosition(rawDrop);
    obj.setPosition(moved.position);
    feature.path[0]=moved.position;
    status(snapStatus('Punto aggiornato',moved));
  });

  features.push(feature);
  return feature;
}

async function insertPoint(raw){
  if(pointSnapBusy)return;
  pointSnapBusy=true;
  status('Ricerca aggancio sulle linee CAD…');
  try{
    const snap=await snapPosition(raw);
    createPointFeature(snap.position);
    updateCount();
    status(snapStatus('Punto inserito',snap));
  }finally{
    pointSnapBusy=false;
  }
}
function renumberPointMarkers(){
  let n=1;
  features.filter(f=>f.type==='point').forEach(f=>{
    const label=f.name||String(n);
    n++;
    if(f.obj?.setLabel)f.obj.setLabel(label);
  });
}

function deletePointFeature(feature){
  if(!feature||feature.type!=='point')return;
  const pointIndex=features.filter(f=>f.type==='point').indexOf(feature)+1;
  if(pointIndex<1)return;
  if(!confirm('Eliminare il punto '+pointIndex+'?'))return;
  if(feature.obj?.setMap)feature.obj.setMap(null);
  const idx=features.indexOf(feature);
  if(idx>=0)features.splice(idx,1);
  renumberPointMarkers();
  updateCount();
  status('Punto '+pointIndex+' eliminato.');
}

function setTool(t){
  drawingMode=t;
  if(map)map.setOptions({draggableCursor:t==='point'?'crosshair':null,draggingCursor:t==='point'?'crosshair':null});
  tempPath=[];
  if(tempPolyline){tempPolyline.setMap(null);tempPolyline=null}
  document.querySelectorAll('[data-tool]').forEach(b=>b.classList.toggle('active',b.dataset.tool===t));
  const mp=$('mobPoint');
  if(mp)mp.classList.toggle('active',t==='point');

  const precisionTool=(t==='point'||t==='line'||t==='polygon')&&window.innerWidth<=720;
  if(precisionTool){
    setPrecisionPointMode(true);
  }else{
    setPrecisionPointMode(false);
    if(t==='point')status('Tocca la mappa: snap automatico a incrocio/vertice o linea vicina.');
    else if(t==='delete')status('Tocca il punto che vuoi eliminare.');
    else status('Tocca i vertici; fai doppio clic per terminare.');
  }
  syncMapCommandState();
}
document.querySelectorAll('[data-tool]').forEach(b=>b.onclick=()=>setTool(b.dataset.tool));


function setAppFullscreen(on){
  appFullscreen=!!on;
  document.body.classList.toggle('app-fullscreen',appFullscreen);
  const btn=document.querySelector('[data-cmd="fullscreen"]');
  if(btn)btn.textContent=appFullscreen?'↙ Esci schermo':'⛶ Schermo';
  requestAnimationFrame(()=>{
    if(map){
      google.maps.event.trigger(map,'resize');
      const center=map.getCenter();
      if(center)map.setCenter(center);
    }
    if(precisionTargetOverlay)precisionTargetOverlay.draw();
  });
  status(appFullscreen?'Mappa a tutto schermo · nessun popup del browser.':'Vista normale ripristinata.');
}
function toggleAppFullscreen(){if(!appFullscreen)setMobileDrawer(false);setAppFullscreen(!appFullscreen)}
document.addEventListener('keydown',e=>{
  if(e.key==='Escape'&&appFullscreen)setAppFullscreen(false);
});

function initMapCommandMenu(){
  if(!map||$('mapCommandControl'))return;
  const wrap=document.createElement('div');
  wrap.id='mapCommandControl';
  wrap.className='map-command-control';

  const toggle=document.createElement('button');
  toggle.type='button';
  toggle.className='map-command-toggle';
  toggle.textContent='☰ Comandi';
  wrap.appendChild(toggle);

  const panel=document.createElement('div');
  panel.className='map-command-panel';
  wrap.appendChild(panel);

  const addButton=(label,handler,key)=>{
    const b=document.createElement('button');
    b.type='button';
    b.textContent=label;
    if(key)b.dataset.cmd=key;
    b.onclick=e=>{e.stopPropagation();handler();syncMapCommandState();};
    panel.appendChild(b);
    return b;
  };

  addButton('⊕ Punto',()=>setTool('point'),'point');
  addButton('⌫ Elimina',()=>setTool('delete'),'delete');
  addButton('╱ Linea',()=>setTool('line'),'line');
  addButton('⬡ Poligono',()=>setTool('polygon'),'polygon');
  addButton('▱ Catasto',()=>toggleCatasto(),'catasto');
  addButton('◎ Posizione',()=>$('locate').click());
  addButton('⛶ Schermo',()=>toggleAppFullscreen(),'fullscreen');
  addButton('⇩ TokNav',()=>exportTokNavProject());
  addButton('⌫ Tutto',()=>$('clear').click());

  toggle.onclick=e=>{
    e.stopPropagation();
    panel.classList.toggle('open');
    syncMapCommandState();
  };
  wrap.addEventListener('click',e=>e.stopPropagation());
  map.controls[google.maps.ControlPosition.TOP_LEFT].push(wrap);
}

function syncMapCommandState(){
  const root=$('mapCommandControl');
  if(!root)return;
  root.querySelectorAll('[data-cmd]').forEach(b=>{
    const key=b.dataset.cmd;
    const on=key==='catasto'?catastoActive:key==='fullscreen'?appFullscreen:key===drawingMode;
    b.classList.toggle('active',!!on);
  });
}

function initPrecisionPointMode(){
  if(!map||precisionTargetOverlay)return;

  const target=document.createElement('div');
  target.id='precisionTarget';
  target.className='precision-target';
  target.innerHTML='<i class="pt-top"></i><i class="pt-bottom"></i><i class="pt-left"></i><i class="pt-right"></i>';
  precisionTargetEl=target;

  const overlay=new google.maps.OverlayView();
  overlay.onAdd=()=>{
    const panes=overlay.getPanes();
    if(panes?.floatPane)panes.floatPane.appendChild(target);
  };
  overlay.draw=()=>{
    if(!map)return;
    const fs=document.fullscreenElement||document.webkitFullscreenElement||null;
    if(fs){
      target.style.left='50vw';
      target.style.top='50vh';
      return;
    }
    const projection=overlay.getProjection();
    const center=map.getCenter();
    if(!projection||!center)return;
    const px=projection.fromLatLngToDivPixel(center);
    if(!px)return;
    target.style.left=px.x+'px';
    target.style.top=px.y+'px';
  };
  overlay.onRemove=()=>{
    if(target.parentNode)target.parentNode.removeChild(target);
  };
  overlay.setMap(map);
  precisionTargetOverlay=overlay;

  map.addListener('center_changed',()=>{
    if(precisionTargetOverlay)precisionTargetOverlay.draw();
  });
  map.addListener('bounds_changed',()=>{
    if(precisionTargetOverlay)precisionTargetOverlay.draw();
  });
  const syncPrecisionTargetFullscreen=()=>{
    const fs=document.fullscreenElement||document.webkitFullscreenElement||null;
    if(fs){
      if(target.parentNode!==fs)fs.appendChild(target);
      target.classList.add('fullscreen-fixed');
    }else{
      target.classList.remove('fullscreen-fixed');
      const panes=overlay.getPanes();
      if(panes?.floatPane&&target.parentNode!==panes.floatPane)panes.floatPane.appendChild(target);
    }
    requestAnimationFrame(()=>{
      if(map)google.maps.event.trigger(map,'resize');
      if(precisionTargetOverlay)precisionTargetOverlay.draw();
    });
  };
  document.addEventListener('fullscreenchange',syncPrecisionTargetFullscreen);
  document.addEventListener('webkitfullscreenchange',syncPrecisionTargetFullscreen);

  const panel=document.createElement('div');
  panel.id='precisionPanel';
  panel.className='precision-panel';

  const place=document.createElement('button');
  place.id='precisionPlace';
  place.type='button';
  place.className='place';
  place.textContent='✓ Piazza qui';
  place.onclick=async e=>{
    e.stopPropagation();
    if(!precisionPointMode||!map||!drawingMode)return;
    const center=map.getCenter();
    if(!center)return;
    const raw={lat:center.lat(),lng:center.lng()};

    if(drawingMode==='point'){
      await insertPoint(raw);
      status('Punto inserito. Sposta ancora la mappa sotto il mirino per il prossimo punto.');
      return;
    }

    if(drawingMode==='line'||drawingMode==='polygon'){
      status('Ricerca aggancio del vertice sulle linee CAD…');
      const snap=await snapPosition(raw);
      tempPath.push(snap.position);
      if(tempPolyline)tempPolyline.setMap(null);
      tempPolyline=new google.maps.Polyline({
        path:tempPath,
        map,
        strokeColor:'#ffcc00',
        strokeWeight:3
      });
      const n=tempPath.length;
      status(snapStatus('Vertice '+n+' inserito',snap)+' Premi “Termina” quando hai finito.');
    }
  };

  const finish=document.createElement('button');
  finish.id='precisionFinish';
  finish.type='button';
  finish.className='finish';
  finish.textContent='✓ Termina';
  finish.onclick=e=>{
    e.stopPropagation();
    if(drawingMode==='polygon'&&tempPath.length<3){
      status('Il poligono richiede almeno 3 vertici.');
      return;
    }
    if(drawingMode==='line'&&tempPath.length<2){
      status('La linea richiede almeno 2 vertici.');
      return;
    }
    finishShape();
    if(drawingMode==='line')status('Linea salvata. Puoi iniziarne un’altra aggiungendo il primo vertice.');
    else if(drawingMode==='polygon')status('Poligono salvato. Puoi iniziarne un altro aggiungendo il primo vertice.');
  };

  const cancel=document.createElement('button');
  cancel.type='button';
  cancel.className='cancel';
  cancel.textContent='× Esci';
  cancel.onclick=e=>{
    e.stopPropagation();
    setPrecisionPointMode(false);
    if(tempPolyline){tempPolyline.setMap(null);tempPolyline=null}
    tempPath=[];
    drawingMode=null;
    if(map)map.setOptions({draggableCursor:null,draggingCursor:null});
    document.querySelectorAll('[data-tool]').forEach(b=>b.classList.remove('active'));
    const mp=$('mobPoint');
    if(mp)mp.classList.remove('active');
    syncMapCommandState();
    status('Disegno terminato.');
  };

  panel.appendChild(place);
  panel.appendChild(finish);
  panel.appendChild(cancel);
  map.controls[google.maps.ControlPosition.BOTTOM_CENTER].push(panel);
}

function setPrecisionPointMode(on){
  precisionPointMode=!!on && window.innerWidth<=720;
  document.body.classList.toggle('precision-drawing',precisionPointMode);
  const target=precisionTargetEl||$('precisionTarget');
  const panel=$('precisionPanel');
  const place=$('precisionPlace');
  const finish=$('precisionFinish');

  if(target)target.classList.toggle('show',precisionPointMode);
  if(panel)panel.classList.toggle('show',precisionPointMode);
  if(precisionTargetOverlay)precisionTargetOverlay.draw();

  if(place){
    place.textContent=drawingMode==='point'?'✓ Piazza qui':'＋ Aggiungi vertice';
  }
  if(finish){
    finish.style.display=(drawingMode==='line'||drawingMode==='polygon')?'inline-block':'none';
  }

  if(precisionPointMode){
    if(drawingMode==='point'){
      status('Posizionamento preciso: trascina la mappa sotto il mirino e premi “Piazza qui”.');
    }else if(drawingMode==='line'){
      status('Linea precisa: centra il mirino e premi “Aggiungi vertice”; usa “Termina” dopo almeno 2 vertici.');
    }else if(drawingMode==='polygon'){
      status('Poligono preciso: centra il mirino e premi “Aggiungi vertice”; usa “Termina” dopo almeno 3 vertici.');
    }
  }
}

function setMobileDrawer(open,targetId){
  const panel=$('sidepanel'),backdrop=$('mobileBackdrop');
  if(!panel||!backdrop)return;
  panel.classList.toggle('mobile-open',!!open);
  backdrop.classList.toggle('open',!!open);
  if(open&&targetId){
    setTimeout(()=>{
      const target=$(targetId);
      if(target)target.scrollIntoView({block:'start',behavior:'smooth'});
    },80);
  }
}
$('mobileBackdrop').onclick=()=>setMobileDrawer(false);
$('mobMenu').onclick=()=>setMobileDrawer(!$('sidepanel').classList.contains('mobile-open'));
$('mobSearch').onclick=()=>{
  setMobileDrawer(true,'searchSection');
  setTimeout(()=>{
    const el=$('googleQuery');
    if(el)el.focus();
  },220);
};
$('mobCatasto').onclick=()=>toggleCatasto();
$('mobGps').onclick=()=>$('locate').click();
$('mobPoint').onclick=()=>{
  setTool('point');
  setMobileDrawer(false);
};

function cadClick(e){
  if(!drawingMode)return;
  if(drawingMode==='delete'){
    status('Per eliminare, tocca direttamente un punto.');
    return;
  }
  if(precisionPointMode&&(drawingMode==='point'||drawingMode==='line'||drawingMode==='polygon')){
    if(drawingMode==='point')status('Usa il mirino: trascina la mappa e premi “Piazza qui”.');
    else status('Usa il mirino: trascina la mappa e premi “Aggiungi vertice”.');
    return;
  }
  const p={lat:e.latLng.lat(),lng:e.latLng.lng()};
  if(drawingMode==='point'){
    insertPoint(p);
    return;
  }
  tempPath.push(p);
  if(tempPolyline)tempPolyline.setMap(null);
  tempPolyline=new google.maps.Polyline({path:tempPath,map,strokeColor:'#ffcc00',strokeWeight:3});
}
mapDblHandler=()=>finishShape();document.getElementById('map').addEventListener('dblclick',()=>setTimeout(finishShape,0));
function finishShape(){
  if(!drawingMode||drawingMode==='point'||drawingMode==='delete')return;
  if(drawingMode==='line'&&tempPath.length<2)return;
  if(drawingMode==='polygon'&&tempPath.length<3)return;
  if(tempPolyline)tempPolyline.setMap(null);
  let obj;
  if(drawingMode==='polygon'){
    obj=new google.maps.Polygon({paths:tempPath,map,strokeColor:'#ffcc00',strokeWeight:3,fillColor:'#ffcc00',fillOpacity:.16,editable:true});
  }else{
    obj=new google.maps.Polyline({path:tempPath,map,strokeColor:'#ffcc00',strokeWeight:3,editable:true});
  }
  const shape={type:drawingMode,path:[...tempPath],obj};
  features.push(shape);
  tempPath=[];
  tempPolyline=null;
  updateCount();
  status((shape.type==='polygon'?'Poligono chiuso · ':'Linea terminata · ')+measureText(liveFeatureData(shape)));
}
function updateCount(){$('count').textContent=features.length+' elementi';renderElementList()}
$('clear').onclick=()=>{if(features.length&&!confirm('Cancellare tutti gli elementi dalla mappa?'))return;clearDrawingSilently();status('Disegni cancellati.')};
// Un solo fuso per esportazione, dalla longitudine media dei vertici: convenzione italiana,
// 32 a ovest di 12°E e 33 a est (Salento compreso, fuso 33 esteso).
function exportZone(list){const pts=list.flatMap(f=>f.path||[]);return pts.reduce((s,p)=>s+p.lng,0)/Math.max(1,pts.length)<12?32:33}
function utm(p,zone){return proj4('EPSG:4326','EPSG:258'+zone,[p.lng,p.lat])}function dl(name,text,type='text/plain'){const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([text],{type}));a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000)}

function clearDrawingSilently(){
  if(tempPolyline){tempPolyline.setMap(null);tempPolyline=null}
  tempPath=[];
  features.forEach(f=>f.obj?.setMap&&f.obj.setMap(null));
  features=[];
  window.GeoCADTokNavState.clear();
  updateCount();
  renumberPointMarkers();
}

function liveFeatureData(f){
  if(f.type==='point'){
    const p=f.obj?.getPosition?f.obj.getPosition():null;
    const q=p?{lat:p.lat(),lng:p.lng()}:f.path?.[0];
    return q?{type:'point',path:[{lat:Number(q.lat),lng:Number(q.lng)}],...(f.name?{name:f.name}:{}),...(f.h?{h:f.h}:{}),...window.GeoCADTokNavState.pointFields(f)}:null;
  }
  if(f.type==='line'||f.type==='polygon'){
    // Se la mappa non risponde (chiave Google, rete) si usa l'ultima geometria nota.
    let live=null;
    try{live=f.obj?.getPath?.()?.getArray?.()}catch{}
    const path=live?live.map(p=>({lat:p.lat(),lng:p.lng()})):(f.path||[]).map(p=>({lat:Number(p.lat),lng:Number(p.lng)}));
    return path.length?{type:f.type,path}:null;
  }
  return null;
}

function serializeCurrentProject(){
  const center=map?.getCenter();
  return {
    version:1,
    map:{
      center:center?{lat:center.lat(),lng:center.lng()}:null,
      zoom:map?.getZoom?.()||18,
      mapTypeId:map?.getMapTypeId?.()||'roadmap'
    },
    features:features.map(liveFeatureData).filter(Boolean),
    ...window.GeoCADTokNavState.projectFields()
  };
}

function restoreProjectData(data){
  if(!map||!data||!Array.isArray(data.features))throw new Error('Dati progetto non validi');
  clearDrawingSilently();
  window.GeoCADTokNavState.restoreProject(data);

  data.features.forEach(f=>{
    if(!f||!Array.isArray(f.path)||!f.path.length)return;
    const path=f.path.map(p=>({lat:Number(p.lat),lng:Number(p.lng)})).filter(p=>Number.isFinite(p.lat)&&Number.isFinite(p.lng));
    if(!path.length)return;

    if(f.type==='point'){
      createPointFeature(path[0],{...f});
    }else if(f.type==='line'&&path.length>=2){
      const obj=new google.maps.Polyline({path,map,strokeColor:'#ffcc00',strokeWeight:3,editable:true});
      features.push({type:'line',path:[...path],obj});
    }else if(f.type==='polygon'&&path.length>=3){
      const obj=new google.maps.Polygon({paths:path,map,strokeColor:'#ffcc00',strokeWeight:3,fillColor:'#ffcc00',fillOpacity:.16,editable:true});
      features.push({type:'polygon',path:[...path],obj});
    }
  });

  renumberPointMarkers();
  updateCount();

  const m=data.map||{};
  if(m.mapTypeId&&['roadmap','satellite','hybrid','terrain'].includes(m.mapTypeId))map.setMapTypeId(m.mapTypeId);
  if(Number.isFinite(Number(m.zoom)))map.setZoom(Number(m.zoom));
  if(m.center&&Number.isFinite(Number(m.center.lat))&&Number.isFinite(Number(m.center.lng)))map.setCenter({lat:Number(m.center.lat),lng:Number(m.center.lng)});
}

async function projectApi(url='',options={}){
  const r=await fetch('/api/projects.php'+url,{cache:'no-store',...options});
  const data=await r.json().catch(()=>({}));
  if(!r.ok){
    const error=new Error(data.error||('Errore HTTP '+r.status));
    error.code=data.code;
    error.limit=data.limit;
    throw error;
  }
  return data;
}

async function loadProjectList(selectId=currentProjectId){
  const info=$('projectInfo'),list=$('projectList');
  if(!info||!list)return;
  try{
    const data=await projectApi();
    currentProjectLimit=Number(data.limit)||0;
    currentProjectCount=Number(data.count)||0;
    list.innerHTML='<option value="">— seleziona progetto —</option>';
    (data.projects||[]).forEach(p=>{
      const o=document.createElement('option');
      o.value=String(p.id);
      o.textContent=p.name;
      if(Number(p.id)===Number(selectId))o.selected=true;
      list.appendChild(o);
    });
    list.disabled=false;
    $('projectSave').disabled=false;
    $('projectOpen').disabled=false;
    $('projectNew').disabled=false;
    $('projectDelete').disabled=false;
    info.textContent=currentProjectLimit===0
      ? currentProjectCount+' progetti salvati · limite illimitato'
      : currentProjectCount+' / '+currentProjectLimit+' progetti salvati';
  }catch(e){
    info.textContent='Progetti non disponibili: '+e.message;
  }
}

function projectLimitMessage(limit){
  return 'Hai raggiunto il limite di '+limit+' '+(Number(limit)===1?'progetto':'progetti')+' consentito dal tuo account. Per aumentare la quota, rivolgiti all’assistenza: info@rilievogps.it.';
}

function showProjectLimit(limit=currentProjectLimit){
  const message=projectLimitMessage(limit);
  status(message);
  const dialog=$('projectQuotaDialog');
  if(dialog&&typeof dialog.showModal==='function'){
    $('projectQuotaMessage').textContent=message;
    if(!dialog.open)dialog.showModal();
  }else{
    alert(message);
  }
}

async function saveCurrentProject(){
  if(!map){status('Attendi il caricamento della mappa.');return}
  if(!currentProjectId&&currentProjectLimit>0&&currentProjectCount>=currentProjectLimit){showProjectLimit();return}
  const name=$('projectName').value.trim();
  if(!name){$('projectName').focus();status('Inserisci il nome del progetto.');return}
  try{
    const body=serializeCurrentProject();
    const data=await projectApi('',{
      method:'POST',
      headers:{'Content-Type':'application/json','X-CSRF-Token':PROJECT_CSRF},
      body:JSON.stringify({action:'save',id:currentProjectId,name,data:body})
    });
    markSaved(JSON.stringify(body.features));
    currentProjectId=data.project.id;
    $('projectName').value=data.project.name;
    await loadProjectList(currentProjectId);
    status('Progetto “'+data.project.name+'” salvato.');
  }catch(e){
    if(e.code==='PROJECT_LIMIT_REACHED')showProjectLimit(Number(e.limit)||currentProjectLimit);
    else status('Salvataggio progetto: '+e.message);
  }
}

async function openSelectedProject(){
  const id=Number($('projectList').value||0);
  if(!id){status('Seleziona un progetto salvato.');return}
  if(hasUnsavedChanges()&&!confirm('Aprire il progetto selezionato? Le modifiche non salvate sulla mappa verranno perse.'))return;
  try{
    const data=await projectApi('?id='+encodeURIComponent(id));
    restoreProjectData(data.data);
    markSaved(featuresJson());
    currentProjectId=data.project.id;
    $('projectName').value=data.project.name;
    status('Progetto “'+data.project.name+'” aperto.');
  }catch(e){status('Apertura progetto: '+e.message)}
}

function newLocalProject(){
  if(currentProjectLimit>0&&currentProjectCount>=currentProjectLimit){
    showProjectLimit();
    return;
  }
  if(hasUnsavedChanges()&&!confirm('Creare un nuovo progetto? Le modifiche non salvate sulla mappa verranno perse.'))return;
  clearDrawingSilently();
  markSaved('[]');
  currentProjectId=null;
  $('projectList').value='';
  $('projectName').value='';
  $('projectName').focus();
  status('Nuovo progetto: assegna un nome e premi Salva.');
}

async function deleteSelectedProject(){
  const id=Number($('projectList').value||currentProjectId||0);
  if(!id){status('Seleziona un progetto salvato da eliminare.');return}
  const opt=[...$('projectList').options].find(o=>Number(o.value)===id);
  const name=opt?.textContent||'progetto';
  if(!confirm('Eliminare definitivamente “'+name+'”?'))return;
  try{
    await projectApi('',{
      method:'POST',
      headers:{'Content-Type':'application/json','X-CSRF-Token':PROJECT_CSRF},
      body:JSON.stringify({action:'delete',id})
    });
    if(Number(currentProjectId)===id){
      currentProjectId=null;
      $('projectName').value='';
      savedSnapshot='[]';
    }
    await loadProjectList();
    status('Progetto eliminato.');
  }catch(e){status('Eliminazione progetto: '+e.message)}
}

$('projectSave').onclick=saveCurrentProject;
$('projectOpen').onclick=openSelectedProject;
$('projectNew').onclick=newLocalProject;
$('projectDelete').onclick=deleteSelectedProject;
$('projectList').onchange=()=>{
  const id=Number($('projectList').value||0);
  const opt=$('projectList').selectedOptions[0];
  if(id&&opt)$('projectName').value=opt.textContent||'';
};

function safeProjectName(v){
  return String(v||'').trim()
    .replace(/[\\/:*?"<>|]+/g,'_')
    .replace(/\s+/g,'_')
    .replace(/[^A-Za-z0-9._-]/g,'_')
    .replace(/^[._]+|[._]+$/g,'')
    .slice(0,60)||'GeoCAD_Project';
}

function base64Bytes(s){
  const bin=atob(s),out=new Uint8Array(bin.length);
  for(let i=0;i<bin.length;i++)out[i]=bin.charCodeAt(i);
  return out;
}

async function writeTokNavFiles(root,data){
  let projectDir;
  try{
    projectDir=await root.getDirectoryHandle(data.projectName);
    if(!confirm('Il progetto '+data.projectName+' esiste già. Sovrascrivere i file GeoCAD?'))return false;
  }catch{
    projectDir=await root.getDirectoryHandle(data.projectName,{create:true});
  }

  for(const file of data.files){
    const parts=file.path.split('/').filter(Boolean);
    const filename=parts.pop();
    let dir=projectDir;
    for(const part of parts)dir=await dir.getDirectoryHandle(part,{create:true});
    const handle=await dir.getFileHandle(filename,{create:true});
    const writable=await handle.createWritable();
    await writable.write(base64Bytes(file.base64));
    await writable.close();
  }
  return true;
}

async function exportTokNavProject(){
  if(!features.length){
    $('toknavInfo').textContent='Inserisci almeno un punto prima di esportare.';
    status('TokNav: nessun punto da esportare.');
    return;
  }

  let directory=null;
  let directError='';

  if(typeof window.showDirectoryPicker==='function'){
    try{
      status('Seleziona T Survey 2.0 / Project…');
      directory=await window.showDirectoryPicker({mode:'readwrite'});
    }catch(e){
      if(e?.name==='AbortError'){
        status('Selezione cartella annullata.');
        return;
      }
      directError=(e?.name||'Errore')+(e?.message?': '+e.message:'');
      console.warn('TokNav direct folder export unavailable',e);
    }
  }else{
    directError='Il browser non espone showDirectoryPicker';
  }

  const d=new Date();
  const pad=n=>String(n).padStart(2,'0');
  const suggested='GeoCAD_'+d.getFullYear()+pad(d.getMonth()+1)+pad(d.getDate())+'_'+pad(d.getHours())+pad(d.getMinutes());
  const entered=prompt('Nome del progetto TokNav',suggested);
  if(entered===null)return;
  const projectName=safeProjectName(entered);

  const exportPoints=exportPointList(askVertices());
  if(!exportPoints.length){
    $('toknavInfo').textContent='Nessun punto da esportare: inserisci dei punti oppure includi i vertici di linee e poligoni.';
    status('TokNav: nessun punto da esportare.');
    return;
  }
  const zone=exportZone(exportPoints.map(p=>({path:[p]})));
  const points=exportPoints.map(p=>{
    const q=utm(p,zone);
    return {name:p.name,lat:p.lat,lng:p.lng,e:q[0],n:q[1],h:p.h};
  });
  const payload=JSON.stringify({projectName,zone,points});

  const btn=$('toknavProject');
  btn.disabled=true;
  btn.textContent='Creazione progetto…';

  try{
    if(directory){
      const r=await fetch('/api/export-toknav.php?mode=files',{
        method:'POST',
        headers:{'Content-Type':'application/json','X-GeoCAD-CSRF':PROJECT_CSRF},
        body:payload,
        cache:'no-store'
      });
      const data=await r.json().catch(()=>({}));
      if(!r.ok)throw new Error(data.error||('Errore HTTP '+r.status));
      const written=await writeTokNavFiles(directory,data);
      if(!written){
        status('Esportazione TokNav annullata.');
        return;
      }
      $('toknavInfo').textContent='Progetto '+data.projectName+' scritto nella cartella selezionata · '+points.length+' punti · UTM '+zone+'N.';
      status('Progetto TokNav salvato direttamente: '+data.projectName+' · '+points.length+' punti.');
      if(window.innerWidth<=720)setMobileDrawer(false);
    }else{
      const r=await fetch('/api/export-toknav.php?mode=zip',{
        method:'POST',
        headers:{'Content-Type':'application/json','X-GeoCAD-CSRF':PROJECT_CSRF},
        body:payload,
        cache:'no-store'
      });
      if(!r.ok){
        const data=await r.json().catch(()=>({}));
        throw new Error(data.error||('Errore HTTP '+r.status));
      }
      const blob=await r.blob();
      const a=document.createElement('a');
      a.href=URL.createObjectURL(blob);
      a.download=projectName+'.zip';
      a.click();
      setTimeout(()=>URL.revokeObjectURL(a.href),1500);
      $('toknavInfo').textContent='Scaricato '+projectName+'.zip · '+points.length+' punti · UTM '+zone+'N. Estrai la cartella '+projectName+' dallo ZIP in Memoria interna › T Survey 2.0 › Project, poi apri il progetto in tSurvey.';
      status('TokNav: creato '+projectName+'.zip da estrarre in T Survey 2.0 / Project.');
    }
  }catch(e){
    $('toknavInfo').textContent='Errore: '+e.message;
    status('Esportazione TokNav: '+e.message);
  }finally{
    btn.disabled=false;
    btn.textContent='Esporta progetto TokNav';
  }
}
$('toknavProject').onclick=exportTokNavProject;

$('csv').onclick=()=>{
  const pts=exportPointList(askVertices());
  if(!pts.length){status('CSV: nessun punto da esportare.');return}
  const zone=exportZone(pts.map(p=>({path:[p]})));
  let s='NOME;EST;NORD;QUOTA\n';
  pts.forEach(p=>{const q=utm(p,zone);s+=p.name+';'+q[0].toFixed(3)+';'+q[1].toFixed(3)+';'+p.h.toFixed(3)+'\n'});
  dl('phillo_punti_toknav_UTM'+zone+'N.csv',s,'text/csv');
};
$('dxf').onclick=()=>{
  const live=features.map(liveFeatureData).filter(Boolean),zone=exportZone(live);
  let d='0\nSECTION\n2\nENTITIES\n',n=0;
  live.forEach(f=>{
    if(f.type==='point'){
      n++;
      const q=utm(f.path[0],zone),h=Number(f.h)||0;
      d+='0\nPOINT\n8\nPUNTI\n10\n'+q[0]+'\n20\n'+q[1]+'\n30\n'+h+'\n';
      d+='0\nTEXT\n8\nNOMI\n10\n'+(q[0]+0.3)+'\n20\n'+(q[1]+0.3)+'\n30\n'+h+'\n40\n0.5\n1\n'+(f.name||'P'+n)+'\n';
    }else{
      d+='0\nLWPOLYLINE\n8\nCAD\n90\n'+f.path.length+'\n70\n'+(f.type==='polygon'?1:0)+'\n';
      f.path.forEach(p=>{const q=utm(p,zone);d+='10\n'+q[0]+'\n20\n'+q[1]+'\n'});
    }
  });
  d+='0\nENDSEC\n0\nEOF\n';
  dl('phillo_geocad_toknav_UTM'+zone+'N.dxf',d);
};
$('geojson').onclick=()=>{const gj={type:'FeatureCollection',features:features.map(liveFeatureData).filter(Boolean).map(f=>({type:'Feature',properties:f.type==='point'?{name:f.name||null,h:f.h||0,...window.GeoCADTokNavState.geoJSONFields(f)}:{},geometry:{type:f.type==='point'?'Point':f.type==='line'?'LineString':'Polygon',coordinates:f.type==='point'?[f.path[0].lng,f.path[0].lat]:f.type==='polygon'?[f.path.map(p=>[p.lng,p.lat]).concat([[f.path[0].lng,f.path[0].lat]])]:f.path.map(p=>[p.lng,p.lat])}}))};dl('phillo_geocad.geojson',JSON.stringify(gj,null,2),'application/geo+json')};
// --- Bozza locale e modifiche non salvate ---
// La bozza resta solo in questo browser: protegge il disegno da ricaricamenti, sessioni scadute e chiusure.
const DRAFT_KEY='geocad-draft:'+<?= json_encode((string)($currentUser['username'] ?? ''), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
let savedSnapshot='[]',draftJson='',lastSeenJson='';
function featuresJson(){return JSON.stringify(features.map(liveFeatureData).filter(Boolean))}
function hasUnsavedChanges(){return !!map&&featuresJson()!==savedSnapshot}
function readDraft(){try{return JSON.parse(localStorage.getItem(DRAFT_KEY)||'null')}catch{return null}}
function dropDraft(){draftJson='';try{localStorage.removeItem(DRAFT_KEY)}catch{}}
function markSaved(json){savedSnapshot=json;if(featuresJson()===json)dropDraft()}
function saveDraft(json=featuresJson()){
  if(!map)return;
  if(json===savedSnapshot){if(draftJson)dropDraft();return}
  if(json===draftJson)return;
  try{
    localStorage.setItem(DRAFT_KEY,JSON.stringify({savedAt:Date.now(),projectId:currentProjectId,projectName:$('projectName').value.trim(),data:serializeCurrentProject()}));
    draftJson=json;
  }catch(e){console.warn('Bozza non salvata',e)}
}
function offerDraftRestore(){
  const draft=readDraft();
  if(!Array.isArray(draft?.data?.features)||!draft.data.features.length){dropDraft();return}
  const when=new Date(Number(draft.savedAt)||Date.now()).toLocaleString('it-IT',{dateStyle:'short',timeStyle:'short'});
  const label=draft.projectName?' del progetto “'+draft.projectName+'”':'';
  if(!confirm('C’è una bozza non salvata'+label+' del '+when+' ('+draft.data.features.length+' elementi). Vuoi recuperarla?')){dropDraft();return}
  try{
    restoreProjectData(draft.data);
    currentProjectId=Number(draft.projectId)||null;
    $('projectName').value=String(draft.projectName||'');
    savedSnapshot='';
    draftJson=featuresJson();
    status('Bozza recuperata: salva il progetto per non perderla.');
  }catch(e){dropDraft();status('Bozza non recuperabile: '+e.message)}
}
setInterval(()=>{
  if(!map)return;
  const json=featuresJson();
  if(json!==lastSeenJson){lastSeenJson=json;renderElementList()}
  saveDraft(json);
},2000);
document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='hidden')saveDraft()});
window.addEventListener('pagehide',()=>saveDraft());
window.addEventListener('beforeunload',e=>{
  if(!hasUnsavedChanges())return;
  saveDraft();
  e.preventDefault();
  e.returnValue='';
});

// --- Misure ---
// Piano locale sull'ellissoide GRS80 con i raggi di curvatura alla latitudine media:
// per lotti e linee di qualche km l'errore resta trascurabile.
function localMetric(path){
  const a=6378137,e2=0.0066943800229,lat0=path.reduce((s,p)=>s+p.lat,0)/path.length*Math.PI/180;
  const w=1-e2*Math.sin(lat0)**2,M=a*(1-e2)/w**1.5,N=a/Math.sqrt(w);
  return path.map(p=>({x:(p.lng-path[0].lng)*Math.PI/180*N*Math.cos(lat0),y:(p.lat-path[0].lat)*Math.PI/180*M}));
}
function pathLength(path,closed){
  let sum=0;
  for(let i=1;i<path.length+(closed?1:0);i++){
    const [a,b]=localMetric([path[i-1],path[i%path.length]]);
    sum+=Math.hypot(b.x-a.x,b.y-a.y);
  }
  return sum;
}
function polygonArea(path){
  const xy=localMetric(path);
  let s=0;
  for(let i=0;i<xy.length;i++){const a=xy[i],b=xy[(i+1)%xy.length];s+=a.x*b.y-b.x*a.y}
  return Math.abs(s)/2;
}
function fmtNum(v,d=2){return Number(v).toLocaleString('it-IT',{minimumFractionDigits:d,maximumFractionDigits:d})}
function measureText(f){
  if(!f||f.type==='point')return '';
  if(f.type==='line')return 'lunghezza '+fmtNum(pathLength(f.path,false))+' m';
  return 'area '+fmtNum(polygonArea(f.path))+' m² · perimetro '+fmtNum(pathLength(f.path,true))+' m';
}

// --- Elenco elementi: nomi dei punti, coordinate e misure ---
const ELEMENT_LIST_MAX=300;
function cleanPointName(v){return String(v??'').replace(/[;\s]+/g,' ').trim().slice(0,40)}
function renderElementList(){
  const box=$('elementList');
  if(!box)return;
  box.textContent='';
  const live=features.map(f=>[f,liveFeatureData(f)]).filter(x=>x[1]);
  if(!live.length)return;
  const zone=exportZone(live.map(x=>x[1]));
  const head=document.createElement('div');
  head.className='hint';
  head.textContent='Coordinate UTM '+zone+'N (Est / Nord). Scrivi un nome per rinominare un punto.';
  box.appendChild(head);
  let n=0,l=0,s=0;
  live.forEach(([f,d],i)=>{
    if(d.type==='point')n++;else if(d.type==='line')l++;else s++;
    if(i>=ELEMENT_LIST_MAX)return;
    const row=document.createElement('div');
    row.className='element-row';
    const info=document.createElement('span');
    if(d.type==='point'){
      const input=document.createElement('input');
      input.value=f.name||'';
      input.placeholder='P'+n;
      input.maxLength=40;
      input.title='Nome del punto (vuoto = P'+n+')';
      input.onchange=()=>{f.name=cleanPointName(input.value);input.value=f.name;renumberPointMarkers()};
      const q=utm(d.path[0],zone);
      info.textContent=q[0].toFixed(2)+' / '+q[1].toFixed(2)+(f.h?' · q '+fmtNum(f.h):'');
      row.append(input,info);
    }else{
      const name=document.createElement('div');
      name.textContent=d.type==='line'?'Linea '+l:'Poligono '+s;
      info.textContent=measureText(d);
      row.append(name,info);
    }
    box.appendChild(row);
  });
  if(live.length>ELEMENT_LIST_MAX){
    const more=document.createElement('div');
    more.className='hint';
    more.textContent='… e altri '+(live.length-ELEMENT_LIST_MAX)+' elementi.';
    box.appendChild(more);
  }
}

// --- Punti da esportare: nomi, quote e, su richiesta, vertici di linee (L) e poligoni (S) ---
function exportPointList(withVertices){
  const out=[];
  let n=0,l=0,s=0;
  features.map(f=>[f,liveFeatureData(f)]).filter(x=>x[1]).forEach(([f,d])=>{
    if(d.type==='point'){
      n++;
      out.push({name:cleanPointName(f.name)||'P'+n,lat:d.path[0].lat,lng:d.path[0].lng,h:Number(f.h)||0});
      return;
    }
    const prefix=d.type==='line'?'L'+(++l):'S'+(++s);
    if(withVertices)d.path.forEach((p,i)=>out.push({name:prefix+'.'+(i+1),lat:p.lat,lng:p.lng,h:0}));
  });
  return out;
}
function askVertices(){
  return features.some(f=>f.type!=='point')&&confirm('Esportare anche i vertici di linee e poligoni come punti (L1.1, S1.1…)?');
}

// --- Import punti da CSV ---
// Colonne riconosciute dall'intestazione, altrimenti NOME, coordinata, coordinata, QUOTA.
// I valori dicono se sono gradi (lat/lon) o UTM (Est/Nord), anche se le colonne sono invertite.
function parsePointsCsv(text){
  const lines=String(text).replace(/^﻿/,'').split(/\r\n|\n|\r/).map(l=>l.trim()).filter(Boolean);
  if(!lines.length)throw new Error('File vuoto');
  const sep=[';','\t',','].find(c=>lines[0].includes(c))||/\s+/;
  const split=line=>line.split(sep).map(c=>c.trim().replace(/^"(.*)"$/,'$1'));
  const num=c=>{const t=String(c??'').replace(/\s/g,'');return t===''?NaN:Number(sep===','?t:t.replace(',','.'))};
  let rows=lines.map(split),col={name:0,a:1,b:2,h:3},kind=null,positional=true;
  const head=rows[0].map(c=>c.toUpperCase());
  if(head.slice(1).some(c=>c!==''&&Number.isNaN(num(c)))){
    const find=(...names)=>head.findIndex(c=>names.includes(c));
    const name=find('NOME','NAME','ID','PUNTO','PT','POINT'),h=find('QUOTA','Q','H','Z','ALT','ALTEZZA','ELEV','ELEVATION');
    const lat=find('LAT','LATITUDINE','LATITUDE'),lon=find('LON','LNG','LONG','LONGITUDINE','LONGITUDE');
    const e=find('EST','E','X','EASTING'),nn=find('NORD','N','Y','NORTHING');
    if(lat>=0&&lon>=0){col={name,a:lat,b:lon,h};kind='geo'}
    else if(e>=0&&nn>=0){col={name,a:e,b:nn,h};kind='utm'}
    else col={name:name>=0?name:0,a:1,b:2,h};
    positional=kind===null;
    rows=rows.slice(1);
  }
  const points=[];
  let skipped=0;
  rows.forEach((r,i)=>{
    const two=positional&&r.length===2;
    let a=num(r[two?0:col.a]),b=num(r[two?1:col.b]);
    if(!Number.isFinite(a)||!Number.isFinite(b)){skipped++;return}
    let k=kind;
    if(!k){
      if(a>=30&&a<=50&&b>=5&&b<=20)k='geo';
      else if(a>=5&&a<=20&&b>=30&&b<=50){k='geo';[a,b]=[b,a]}
      else if(a>=100000&&a<=900000&&b>=3500000&&b<=5600000)k='utm';
      else if(b>=100000&&b<=900000&&a>=3500000&&a<=5600000){k='utm';[a,b]=[b,a]}
      else{skipped++;return}
    }
    if(kind===null&&points.length&&points[0].kind!==k){skipped++;return}
    const h=!two&&col.h>=0?num(r[col.h]):0;
    points.push({kind:k,name:!two&&col.name>=0?cleanPointName(r[col.name]):'',a,b,h:Number.isFinite(h)?h:0});
  });
  if(!points.length)throw new Error('Nessuna riga con coordinate riconosciute (UTM Est/Nord oppure gradi lat/lon)');
  return {kind:points[0].kind,points,skipped};
}
$('csvImport').onclick=()=>$('csvFile').click();
$('csvFile').onchange=async()=>{
  const file=$('csvFile').files?.[0];
  $('csvFile').value='';
  if(!file||!map)return;
  try{
    if(file.size>2000000)throw new Error('file troppo grande (massimo 2 MB)');
    const parsed=parsePointsCsv(await file.text());
    let zone=null;
    if(parsed.kind==='utm'){
      const answer=prompt('Fuso UTM delle coordinate nel file: 32 oppure 33',String(map.getCenter().lng()<12?32:33));
      if(answer===null)return;
      zone=Number(answer.trim());
      if(zone!==32&&zone!==33)throw new Error('fuso non valido: scrivi 32 oppure 33');
    }
    const points=parsed.points.map(p=>{
      if(parsed.kind==='geo')return {...p,lat:p.a,lng:p.b};
      const [lng,lat]=proj4('EPSG:258'+zone,'EPSG:4326',[p.a,p.b]);
      return {...p,lat,lng};
    }).filter(p=>p.lat>30&&p.lat<50&&p.lng>5&&p.lng<20);
    if(!points.length)throw new Error('nessun punto cade in Italia: controlla colonne e fuso');
    if(features.filter(f=>f.type==='point').length+points.length>5000)throw new Error('troppi punti: il limite per progetto è 5000');
    const bounds=new google.maps.LatLngBounds();
    points.forEach(p=>{createPointFeature({lat:p.lat,lng:p.lng},{name:p.name,h:p.h});bounds.extend({lat:p.lat,lng:p.lng})});
    updateCount();
    if(points.length===1){map.setCenter(bounds.getCenter());map.setZoom(19)}else map.fitBounds(bounds);
    const skipped=parsed.skipped+parsed.points.length-points.length;
    $('csvInfo').textContent='Importati '+points.length+' punti da '+file.name+(zone?' (UTM '+zone+'N)':' (gradi)')+(skipped?' · '+skipped+(skipped===1?' riga scartata':' righe scartate'):'')+'.';
    status('Import CSV: '+points.length+' punti aggiunti alla mappa.');
  }catch(e){
    $('csvInfo').textContent='Import non riuscito: '+e.message+'.';
    status('Import CSV: '+e.message);
  }
};

// --- Suggerimenti Comune dall'indice OnData (caricato alla prima apertura del campo) ---
let comuniLoading=null;
function loadComuniSuggestions(){
  if(comuniLoading)return comuniLoading;
  comuniLoading=import('/assets/parcel-index.js').then(m=>m.loadComuni()).then(list=>{
    const frag=document.createDocumentFragment();
    list.forEach(c=>{const o=document.createElement('option');o.value=c.name+' ('+c.code+')';frag.appendChild(o)});
    $('comuniList').appendChild(frag);
  }).catch(e=>{comuniLoading=null;console.warn('Elenco Comuni non disponibile',e)});
  return comuniLoading;
}
$('searchComune').addEventListener('focus',loadComuniSuggestions);
// --- Punti fiduciali ---
// I dati (un file per comune in data/pf) li prepara pipeline-fiduciali dalla TAF e dal DIS
// dell'Agenzia delle Entrate: posizione compensata dalle distanze misurate quando la rete lo
// permette, altrimenti quella della mappa. Le coordinate sono calcolate, non ufficiali.
const PF_CLASSI={r:{nome:'compensata dalle misure del Catasto',colore:'#34d399'},m:{nome:'dalla mappa catastale',colore:'#fbbf24'},a:{nome:'approssimata',colore:'#f87171'}};
const pfCache=new Map();
let pfMarkers=[],pfCircle=null,pfCurrent=null;
function pfNome(code,p){return 'PF'+String(p.n).padStart(2,'0')+'/'+String(p.f).padStart(4,'0')+(p.a||'')+'/'+code}
function pfNorm(s){return String(s||'').normalize('NFD').replace(/[̀-ͯ]/g,'').toUpperCase().replace(/[’‘`´]/g,"'").replace(/[^A-Z0-9']/g,' ').replace(/\s+/g,' ').trim()}
function pfParse(q){
  const s=String(q||'').trim().toUpperCase().replace(/\s+/g,' ');
  let m=s.match(/^PF\s*0*(\d{1,4})\s*[\/\-\s]\s*0*(\d{1,4})([A-Z])?\s*[\/\-\s]\s*([A-Z]\d{3})$/);
  if(m)return {numero:+m[1],foglio:+m[2],allegato:m[3]||'',comune:m[4]};
  m=s.match(/^(.+?)[\s,;\/]+(?:F(?:OGLIO)?\.?\s*)?0*(\d{1,4})([A-Z])?(?:[\s,;\/]+(?:PF\s*)?0*(\d{1,4}))?$/);
  if(m)return {testoComune:m[1],foglio:+m[2],allegato:m[3]||'',numero:m[4]?+m[4]:null};
  return null;
}
async function pfComune(testo){
  const t=testo.trim();
  const m=t.match(/\(([A-Za-z]\d{3})\)\s*$/)||t.match(/^([A-Za-z]\d{3})$/);
  if(m)return m[1].toUpperCase();
  const lista=await (await import('/assets/parcel-index.js')).loadComuni();
  const n=pfNorm(t);
  let hit=lista.filter(c=>c.norm===n);
  if(!hit.length)hit=lista.filter(c=>c.norm.startsWith(n));
  if(hit.length===1)return hit[0].code;
  if(!hit.length)throw new Error('Comune non trovato: '+t);
  throw new Error('Specifica il Comune: '+hit.slice(0,10).map(c=>c.name+' ('+c.code+')').join(', '));
}
async function pfCarica(code){
  if(pfCache.has(code))return pfCache.get(code);
  const r=await fetch('/api/fiduciali.php?comune='+encodeURIComponent(code),{credentials:'same-origin'});
  const d=await r.json().catch(()=>({}));
  if(!r.ok)throw new Error(d.error||('Errore HTTP '+r.status));
  pfCache.set(code,d);
  return d;
}
function pfPulisci(){
  pfMarkers.forEach(m=>m.setMap(null));
  pfMarkers=[];
  if(pfCircle){pfCircle.setMap(null);pfCircle=null}
  $('pfCard').hidden=true;
  pfCurrent=null;
}
function pfIcona(p,scelto){
  return {path:'M 0,-10 L 9,6 L -9,6 Z',fillColor:p.x?'#9ca3af':PF_CLASSI[p.c]?.colore||'#f87171',fillOpacity:1,
    strokeColor:scelto?'#ffffff':'#0b1b22',strokeWeight:scelto?3:1.5,scale:scelto?1.4:1,labelOrigin:new google.maps.Point(0,20)};
}
function pfMostra(code,data,lista){
  pfPulisci();
  lista.forEach(p=>{
    const mk=new google.maps.Marker({position:{lat:p.lat,lng:p.lon},map,icon:pfIcona(p,false),zIndex:900,
      label:{text:'PF'+p.n,color:'#ffffff',fontSize:'11px',fontWeight:'700'},title:pfNome(code,p)+' · '+p.m});
    mk.addListener('click',()=>pfScegli(code,data,p,false));
    mk.pf=p;
    pfMarkers.push(mk);
  });
}
function pfScegli(code,data,p,centra){
  pfCurrent={code,data,p};
  pfMarkers.forEach(mk=>mk.setIcon(pfIcona(mk.pf,mk.pf===p)));
  if(pfCircle)pfCircle.setMap(null);
  pfCircle=new google.maps.Circle({map,center:{lat:p.lat,lng:p.lon},radius:Math.max(.5,p.p),strokeColor:'#ffffff',strokeOpacity:.9,strokeWeight:1,fillColor:'#ffffff',fillOpacity:.08,clickable:false,zIndex:899});
  if(centra){map.setCenter({lat:p.lat,lng:p.lon});if(map.getZoom()<19)map.setZoom(19)}
  const card=$('pfCard');
  card.textContent='';
  const add=(cls,txt)=>{const d=document.createElement('div');if(cls)d.className=cls;d.textContent=txt;card.appendChild(d);return d};
  const title=add('',''); const b=document.createElement('b'); b.textContent=pfNome(code,p); title.appendChild(b);
  const badge=document.createElement('span'); badge.className='pf-badge';
  badge.style.background=p.x?'#9ca3af':PF_CLASSI[p.c]?.colore; badge.textContent=p.x?'soppresso':'±'+fmtNum(p.p,1)+' m';
  title.appendChild(badge);
  add('',p.m||'(monografia senza descrizione)');
  add('pf-row','Particella '+(p.pa||'—')+(p.q!=null?' · quota '+fmtNum(p.q)+' m':'')+' · attendibilità '+p.at);
  add('pf-row','Posizione '+(PF_CLASSI[p.c]?.nome||'')+(p.sr!=null?' (rete ±'+fmtNum(p.sr,2)+' m)':'')+'.');
  const q=utm({lat:p.lat,lng:p.lon},data.zona);
  add('pf-row','UTM '+data.zona+'N ETRF2000: E '+q[0].toFixed(2)+' · N '+q[1].toFixed(2));
  add('pf-row','Lat '+p.lat.toFixed(7)+' · Lon '+p.lon.toFixed(7));
  add('pf-row','TAF del '+new Date(data.taf).toLocaleDateString('it-IT')+' · coordinate calcolate da GeoCAD, non ufficiali.');
  const act=document.createElement('div'); act.className='pf-actions'; card.appendChild(act);
  const bAdd=document.createElement('button'); bAdd.textContent='Aggiungi al progetto';
  bAdd.onclick=()=>{
    const nome=pfNome(code,p);
    if(features.some(f=>f.type==='point'&&f.name===nome)){status(nome+' è già nel progetto.');return}
    createPointFeature({lat:p.lat,lng:p.lon},{name:nome,h:p.q||0});
    updateCount();
    status(nome+' aggiunto al progetto: lo trovi negli export TokNav e CSV.');
  };
  const bMono=document.createElement('button'); bMono.textContent='Monografia';
  bMono.title='Servizio dell’Agenzia delle Entrate: scegli provincia '+data.prov+', comune '+code+', foglio '+p.f+', punto '+p.n;
  bMono.onclick=()=>{
    window.open('https://www1.agenziaentrate.gov.it/servizi/Monografie/ricerca.php','_blank','noopener');
    status('Monografia: provincia '+data.prov+' · comune '+code+' · foglio '+p.f+(p.a?' allegato '+p.a:'')+' · PF '+p.n+'.');
  };
  const bFoglio=document.createElement('button'); bFoglio.textContent='Fiduciali del foglio';
  bFoglio.onclick=()=>{const l=data.pf.filter(x=>x.f===p.f&&(x.a||'')===(p.a||''));pfMostra(code,data,l);pfScegli(code,data,p,false);pfAdatta(l)};
  const bOff=document.createElement('button'); bOff.textContent='Nascondi fiduciali';
  bOff.onclick=()=>{pfPulisci();$('pfInfo').textContent='Fiduciali nascosti.'};
  act.append(bAdd,bMono,bFoglio,bOff);
  card.hidden=false;
}
function pfAdatta(lista){
  if(lista.length===1){map.setCenter({lat:lista[0].lat,lng:lista[0].lon});return}
  const b=new google.maps.LatLngBounds();
  lista.forEach(p=>b.extend({lat:p.lat,lng:p.lon}));
  map.fitBounds(b);
}
async function pfCerca(){
  if(!map)return;
  const q=$('pfQuery').value;
  const r=pfParse(q);
  if(!r){$('pfInfo').textContent='Scrivi per esempio PF05/0059/D205, oppure Cuneo 59 5, oppure Cuneo 59.';return}
  const btn=$('pfSearch');
  btn.disabled=true;
  $('pfInfo').textContent='Ricerca del fiduciale…';
  try{
    const code=r.comune||await pfComune(r.testoComune);
    const data=await pfCarica(code);
    const foglio=data.pf.filter(p=>p.f===r.foglio&&(p.a||'')===r.allegato);
    if(!foglio.length)throw new Error('Nessun fiduciale nel foglio '+r.foglio+(r.allegato?' allegato '+r.allegato:'')+' del comune '+code+'.');
    pfMostra(code,data,foglio);
    if(r.numero!=null){
      const p=foglio.find(x=>x.n===r.numero);
      if(!p)throw new Error('Nel foglio '+r.foglio+' non c’è il PF '+r.numero+'. Ci sono: '+foglio.map(x=>x.n).join(', ')+'.');
      pfScegli(code,data,p,true);
      $('pfInfo').textContent='Trovato '+pfNome(code,p)+'. Nel foglio ci sono '+foglio.length+' fiduciali.';
    }else{
      pfAdatta(foglio);
      $('pfInfo').textContent=foglio.length+' fiduciali nel foglio '+r.foglio+' del comune '+code+': tocca un triangolo per i dettagli.';
    }
    status('Punti fiduciali: '+code+' foglio '+r.foglio+'.');
    if(window.innerWidth<=720&&r.numero!=null)setMobileDrawer(false);
  }catch(e){
    $('pfInfo').textContent=e.message;
    status('Punti fiduciali: '+e.message);
  }finally{
    btn.disabled=false;
  }
}
$('pfSearch').onclick=pfCerca;
$('pfQuery').addEventListener('keydown',e=>{if(e.key==='Enter')pfCerca()});
$('pfQuery').addEventListener('focus',loadComuniSuggestions);

window.getGeoCadNavigationState=()=>({mapReady:!!map,mapType:getGoogleBaseType(),cadastre:catastoActive,drawing:drawingMode,featureCount:features.length});
window.addEventListener('geocad:layout',()=>requestAnimationFrame(()=>{if(map&&window.google?.maps){const center=map.getCenter();google.maps.event.trigger(map,'resize');if(center)map.setCenter(center);}}));
</script>
<dialog id="projectQuotaDialog" class="workspace-help" aria-labelledby="projectQuotaTitle" aria-describedby="projectQuotaMessage">
<div class="help-heading"><h2 id="projectQuotaTitle">Limite progetti raggiunto</h2><form method="dialog"><button type="submit" aria-label="Chiudi avviso">×</button></form></div>
<div class="help-content"><p id="projectQuotaMessage"></p><p>Puoi continuare ad aprire e modificare i progetti già salvati.</p><p><a href="mailto:info@rilievogps.it">Scrivi all’assistenza</a></p><form method="dialog"><button type="submit" autofocus>Ho capito</button></form></div>
</dialog>
<dialog id="workspaceHelp" class="workspace-help" aria-labelledby="helpDialogTitle">
<div class="help-heading"><h2 id="helpDialogTitle">Guida rapida</h2><button id="helpClose" type="button" aria-label="Chiudi guida">×</button></div>
<div id="helpGuide" class="help-content"><dl><dt>Progetto</dt><dd>Crea, apri o salva il lavoro. I progetti salvati sono associati al tuo account.</dd><dt>Disegno</dt><dd>Inserisci punti, linee e poligoni. Sul computer fai doppio clic per terminare; sul telefono usa il mirino e il pulsante Termina.</dd><dt>Catasto</dt><dd>Attiva la cartografia, cerca una particella o visualizza i punti fiduciali di un foglio.</dd><dt>Esporta</dt><dd>Porta il lavoro in TokNav oppure scarica punti CSV, disegno DXF e GeoJSON.</dd></dl></div>
<div id="helpAbout" class="help-content" hidden><div class="help-product">Phillo GeoCAD</div><p>Cartografia, disegno e preparazione dei rilievi.</p><p><strong>Fonti cartografiche</strong><br>Google Maps · Agenzia delle Entrate<br>Indice catastale OnData · CC BY 4.0</p><p>I punti fiduciali mostrano coordinate calcolate da GeoCAD e la relativa classe di precisione; le coordinate non sono ufficiali.</p></div>
</dialog>
<script src="/assets/geocad-menu.js?v=20261202-photos-1" defer></script></body></html>
