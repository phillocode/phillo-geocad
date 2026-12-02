<?php
declare(strict_types=1);
require_once __DIR__ . '/_auth.php';
session_write_close();
require_once dirname(__DIR__) . '/lib/http.php';
geocad_method('GET');

// Files produced by pipeline-fiduciali (one gzip JSON per comune) and uploaded to data/pf.
$dir = dirname(__DIR__) . '/data/pf';

if (($_GET['indice'] ?? null) === '1') {
    $path = $dir . '/indice.json';
    if (!is_file($path)) {
        geocad_json(['error' => 'Archivio dei punti fiduciali non caricato sul server'], 404);
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, max-age=3600');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

$comune = strtoupper(geocad_query_string('comune', 4));
if (!preg_match('/^[A-Z][0-9]{3}$/D', $comune)) {
    geocad_json(['error' => 'Codice comune non valido'], 400);
}
$path = $dir . '/' . $comune . '.json.gz';
if (!is_file($path)) {
    geocad_json(['error' => 'Punti fiduciali non ancora disponibili per questo comune'], 404);
}

// The file is already gzip: send it as is when the browser accepts it, never compress twice.
if (ini_get('zlib.output_compression')) {
    ini_set('zlib.output_compression', 'Off');
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, max-age=86400');
header('Vary: Accept-Encoding');
header('X-Content-Type-Options: nosniff');
if (str_contains((string)($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip')) {
    header('Content-Encoding: gzip');
    header('Content-Length: ' . filesize($path));
    readfile($path);
} else {
    readgzfile($path);
}
