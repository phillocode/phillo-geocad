<?php
declare(strict_types=1);
require_once __DIR__ . '/_auth.php';
require_once dirname(__DIR__) . '/lib/toknav.php';
geocad_method('POST');
if (!geocad_csrf_valid($_SERVER['HTTP_X_GEOCAD_CSRF'] ?? null)) {
    geocad_json(['error' => 'Sessione non valida. Ricarica la pagina.'], 403);
}
if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
    geocad_json(['error' => 'Formato della richiesta non valido'], 415);
}
$mode = geocad_query_string('mode', 8) ?: 'zip';
if (!in_array($mode, ['zip', 'files'], true)) { geocad_json(['error' => 'Formato di esportazione non valido'], 400); }
if ($mode === 'zip' && !class_exists('ZipArchive')) {
    geocad_json(['error' => 'Il server deve avere l’estensione PHP Zip attiva'], 503);
}
$raw = file_get_contents('php://input', false, null, 0, 2000001);
if ($raw === false || strlen($raw) > 2000000) { geocad_json(['error' => 'Richiesta troppo grande'], 413); }
try {
    $payload = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($payload) || !is_string($payload['projectName'] ?? null) || !is_array($payload['points'] ?? null)) {
        throw new InvalidArgumentException('Nome del progetto o punti mancanti');
    }
    $zone = $payload['zone'] ?? 32;
    if (!is_int($zone)) { throw new InvalidArgumentException('Fuso UTM non valido'); }
    $result = geocad_toknav_project($payload['projectName'], $payload['points'], $zone);
    if ($mode === 'files') {
        $files = [];
        foreach ($result['files'] as $path => $data) {
            $files[] = ['path' => $path, 'base64' => base64_encode($data)];
        }
        geocad_json(['projectName' => $result['projectName'], 'files' => $files]);
    }
    $path = tempnam(geocad_cache_dir(), 'zip-');
    if ($path === false) { throw new RuntimeException('Impossibile creare il file ZIP'); }
    try {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) { throw new RuntimeException('Impossibile creare il file ZIP'); }
        foreach ($result['files'] as $file => $data) {
            if (!$zip->addFromString($result['projectName'] . '/' . $file, $data)) {
                $zip->close(); throw new RuntimeException('Impossibile completare il file ZIP');
            }
        }
        if (!$zip->close()) { throw new RuntimeException('Impossibile completare il file ZIP'); }
        header('Content-Type: application/zip'); header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="' . $result['projectName'] . '.zip"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
    } finally {
        if (is_file($path)) { unlink($path); }
    }
} catch (JsonException | InvalidArgumentException $error) {
    geocad_json(['error' => $error instanceof JsonException ? 'Dati JSON non validi' : $error->getMessage()], 400);
} catch (Throwable $error) {
    geocad_json(['error' => 'Creazione progetto non disponibile. Verifica PDO SQLite e i permessi della cartella data.'], 503);
}
