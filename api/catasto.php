<?php
declare(strict_types=1);

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
require_once __DIR__ . '/_auth.php';
// Concurrent tiles must not hold the PHP session lock during network/CPU work.
session_write_close();
require_once dirname(__DIR__) . '/lib/catasto.php';

function geocad_cad_error(int $status, string $message, array $extra = []): void {
    http_response_code($status);
    header('Cache-Control: no-store');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => $message] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
}

function geocad_cad_busy(int $seconds): void {
    header('Retry-After: ' . $seconds);
    header('X-Phillo-WMS-Busy: true');
    geocad_cad_error(503, 'Il servizio catastale ha sospeso le richieste. Attendi circa ' . $seconds . ' secondi e riprova.',
        ['code' => 'WMS_BUSY', 'retryAfter' => $seconds]);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    geocad_cad_error(405, 'Metodo non consentito.');
}
$deps = ['curl' => extension_loaded('curl'), 'gd' => extension_loaded('gd') && function_exists('imagecreatefromstring') && !empty(gd_info()['PNG Support']),
    'zlib' => extension_loaded('zlib')];
if (($_GET['status'] ?? null) === '1') {
    header('Content-Type: application/json; charset=utf-8');
    $ready = !in_array(false, $deps, true);
    http_response_code($ready ? 200 : 503);
    echo json_encode(['ok' => $ready, 'version' => GEOCAD_CAD_VERSION, 'patch' => GEOCAD_CAD_PATCH,
        'upstreamCooldown' => geocad_cad_cooldown(geocad_cad_cache_dir()), 'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
        'extensions' => $deps, 'cache' => geocad_cad_cache_dir() !== null ? 'disk' : 'disabled',
        'zoom' => [17, 22], 'groups' => array_keys(GEOCAD_CAD_GROUPS)], JSON_UNESCAPED_SLASHES);
    exit;
}
try { $tile = geocad_cad_tile($_GET); }
catch (InvalidArgumentException $e) { geocad_cad_error(400, $e->getMessage()); }
if (in_array(false, $deps, true)) geocad_cad_error(503, 'Attivare le estensioni PHP cURL, GD (PNG) e zlib nel pannello hosting.');

$srs = 'EPSG:258' . $tile['zone'];
header('X-Phillo-Version: ' . GEOCAD_CAD_VERSION);
header('X-Phillo-Patch: ' . GEOCAD_CAD_PATCH);
header('X-Phillo-UTM: ' . $srs);
header('X-Phillo-Layers: ' . implode(',', GEOCAD_CAD_GROUPS[$tile['group']]));

function geocad_cad_send(string $png, string $cache, int $attempts): void {
    header('Content-Type: image/png');
    // Session-protected images must never be stored in a shared/CDN cache.
    header('Cache-Control: private, max-age=' . ($cache === 'STALE' ? '30' : '300'));
    header('Vary: Cookie');
    header('X-Phillo-Cache: ' . $cache);
    header('X-Phillo-Reprojected: true');
    header('X-Phillo-Upstream-Attempts: ' . $attempts);
    header('Content-Length: ' . strlen($png));
    echo $png;
}

$dir = geocad_cad_cache_dir();
$path = $dir !== null ? geocad_cad_cache_path($dir, $tile) : null;
$lock = null;
if ($path !== null) {
    $hit = geocad_cad_cache_read($path, 86400);
    if ($hit !== null) { geocad_cad_send($hit, 'HIT', 0); exit; }
    $pause = geocad_cad_cooldown($dir);
    if ($pause > 0) {
        $stale = geocad_cad_cache_read($path, 604800);
        if ($stale !== null) { geocad_cad_send($stale, 'STALE', 0); exit; }
        geocad_cad_busy($pause);
    }
    // A bounded set of lock files avoids unbounded inode use.
    $lock = @fopen($dir . '/lock-' . (hexdec(substr(basename($path), 0, 2)) % 64) . '.lock', 'c');
    if ($lock !== false && !flock($lock, LOCK_EX | LOCK_NB)) {
        fclose($lock);
        for ($wait = 0; $wait < 10; $wait++) {
            usleep(100000);
            $hit = geocad_cad_cache_read($path, 86400);
            if ($hit !== null) { geocad_cad_send($hit, 'HIT', 0); exit; }
        }
        $stale = geocad_cad_cache_read($path, 604800);
        if ($stale !== null) { geocad_cad_send($stale, 'STALE', 0); exit; }
        header('Retry-After: 1');
        geocad_cad_error(503, 'Tile in elaborazione. Riprovare tra un secondo.');
    }
}
try {
    $grid = geocad_cad_grid($tile);
    header('X-Phillo-Source-Size: ' . $grid['width'] . 'x' . $grid['height']);
    $result = geocad_cad_render($tile, $grid);
    if ($path !== null) geocad_cad_cache_write($path, $result['png']);
    geocad_cad_send($result['png'], $path === null ? 'BYPASS' : 'MISS', $result['attempts']);
} catch (Throwable $e) {
    error_log('GeoCAD Catasto: ' . $e->getMessage());
    if ($e instanceof GeocadCadUpstreamException) {
        header('X-Phillo-Upstream-Status: ' . $e->upstreamStatus);
        if ($e->retryAfter > 0) geocad_cad_set_cooldown($dir, $e->retryAfter);
    }
    $stale = $path !== null ? geocad_cad_cache_read($path, 604800) : null;
    if ($stale !== null) geocad_cad_send($stale, 'STALE', max(0, min(3, $e->getCode())));
    elseif ($e instanceof GeocadCadUpstreamException && $e->retryAfter > 0) geocad_cad_busy($e->retryAfter);
    else geocad_cad_error(502, 'WMS Agenzia Entrate temporaneamente non disponibile. Riprova tra poco.');
} finally {
    if (is_resource($lock)) { flock($lock, LOCK_UN); fclose($lock); }
}
