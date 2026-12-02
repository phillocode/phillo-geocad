<?php
declare(strict_types=1);
require_once __DIR__.'/lib/auth.php';
geocad_require_login();
?>
<!doctype html>
<html lang="it">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Importa TokNav · Phillo GeoCAD</title>
<link rel="stylesheet" href="assets/import-toknav.css?v=20261202-photos-1"></head>
<body><main>
<header><a href="./">◈ Phillo GeoCAD</a><span>Progetti / Importazione</span></header>
<h1>Importa progetto TokNav / T Survey</h1>
<p>Carica lo ZIP dell’intera cartella tSurvey. Controlla i punti e crea un nuovo progetto nel tuo account.</p>
<form id="tn-analyze"><label for="tn-file">Progetto compresso · massimo 64 MiB</label>
<input id="tn-file" type="file" accept=".zip,application/zip" required>
<button id="tn-analyze-button" type="submit">Analizza ZIP</button></form>
<p id="tn-status" role="status" aria-live="polite"></p>
<section id="tn-preview" hidden aria-label="Anteprima progetto">
<div class="title-row"><h2 id="tn-project"></h2><span id="tn-db"></span></div>
<p id="tn-crs" class="crs"></p><div id="tn-counts" class="counts"></div>
<ul id="tn-warnings" class="warnings"></ul><p id="tn-photo-summary"></p>
<p>Est, Nord e quota sono i valori originali tSurvey. Le date dei punti progetto indicano la registrazione, quelle GNSS l’osservazione.</p>
<div class="table-scroll" tabindex="0" aria-label="Tabella punti scorrevole">
<table><thead><tr><th>Nome</th><th>Codice</th><th>Tipo</th><th>Est</th><th>Nord</th><th>Quota originale</th><th>Data e ora locale</th><th>Data e ora UTC</th><th>Stato GNSS</th></tr></thead><tbody id="tn-points"></tbody></table></div>
<div class="pager"><button id="tn-prev" type="button">Precedenti</button><span id="tn-page"></span><button id="tn-next" type="button">Successivi</button></div>
<form id="tn-import"><label for="tn-name">Nome del nuovo progetto GeoCAD</label>
<input id="tn-name" maxlength="120" required><button id="tn-import-button" type="submit">Importa in GeoCAD</button></form>
</section><section id="tn-done" hidden><h2>Progetto importato</h2><p id="tn-result"></p>
<a href="./" class="button">Torna a GeoCAD</a> <a id="tn-photo-gallery" class="button" hidden>Apri fotografie</a><p>Apri il nuovo progetto dall’elenco Progetti.</p></section>
</main>
<script>window.TOKNAV_IMPORT_OPTIONS={csrf:<?= json_encode(geocad_csrf_token(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,endpoint:'api/import-toknav.php'};</script>
<script src="assets/import-toknav.js?v=20261202-photos-1"></script>
</body></html>
