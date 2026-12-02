<?php
declare(strict_types=1);
require_once __DIR__.'/lib/auth.php';
geocad_require_login();
header('Cache-Control: private, no-store');
header('Referrer-Policy: same-origin');
header('X-Content-Type-Options: nosniff');
?>
<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Fotografie TokNav · Phillo GeoCAD</title><link rel="stylesheet" href="assets/import-toknav.css?v=20261202-photos-1">
<style>
.photo-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,290px),1fr));gap:20px;margin-top:24px}.photo-card{background:white;border:1px solid #cbd9ce;border-radius:12px;overflow:hidden}.photo-preview{height:220px;background:#e6eee8;display:flex;align-items:center;justify-content:center;text-align:center;padding:12px}.photo-preview img{max-width:100%;max-height:100%;object-fit:contain;image-orientation:from-image}.photo-info{padding:18px}.photo-info h2{font-size:1rem;overflow-wrap:anywhere;margin:0 0 10px}.photo-info p{margin:8px 0}.photo-links{display:flex;gap:14px;flex-wrap:wrap;margin-top:16px}.photo-badge{display:inline-block;background:#fff0d4;color:#68440b;padding:4px 9px;border-radius:6px}.photo-badge.active{background:#e2f2e7;color:#17573a}.photo-meta{font-size:.86rem;color:#536b60}.photo-filters{display:flex;gap:10px;flex-wrap:wrap;margin-top:24px}.photo-filters button{background:white;color:#176644;padding:8px 13px}.photo-filters button[aria-pressed=true]{background:#176644;color:white}.photo-filter-empty{grid-column:1/-1}
</style></head><body><main>
<header><a href="./">◈ Phillo GeoCAD</a><span>Progetti / Fotografie TokNav</span></header>
<h1>Fotografie del progetto</h1><p id="photo-project"></p>
<p>Gli originali restano conservati nello ZIP del progetto. Le foto associate a punti eliminati sono consultabili senza ripristinare quei punti.</p>
<p id="photo-status" role="status" aria-live="polite">Caricamento della galleria…</p>
<div id="photo-filters" class="photo-filters" hidden></div>
<div id="photo-grid" class="photo-grid"></div><section id="photo-unresolved" hidden><h2>Riferimenti da verificare</h2><ul></ul></section>
<p><a href="./">Torna a GeoCAD</a></p>
</main><script src="assets/toknav-photos.js?v=20261202-photos-1"></script></body></html>
