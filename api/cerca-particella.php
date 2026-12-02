<?php
declare(strict_types=1);
require_once __DIR__ . '/_auth.php';
require_once dirname(__DIR__) . '/lib/cadastral.php';
geocad_method('GET');

// The browser resolves the same OnData Parquet index as the original app;
// PHP retrieves and matches the official geometry, without a Node/Python server.
$comune = strtoupper(geocad_query_string('comune', 8));
$comuneName = geocad_query_string('comuneName', 120);
$foglio = geocad_query_string('foglio', 4);
$particella = strtoupper(geocad_query_string('particella', 40));
$localId = geocad_query_string('localId', 100);
$lat = geocad_finite_number(geocad_query_string('lat', 24));
$lng = geocad_finite_number(geocad_query_string('lng', 24));
if (!preg_match('/^[A-Z][0-9]{3}$/D', $comune) || !preg_match('/^[0-9]{1,4}$/D', $foglio)
    || !preg_match('~^[A-Z0-9._/-]+$~D', $particella) || $lat === null || $lng === null
    || $lat < 30 || $lat > 50 || $lng < 5 || $lng > 20) {
    geocad_json(['error' => 'Riferimento catastale non valido'], 400);
}
$foglio = str_pad($foglio, 4, '0', STR_PAD_LEFT);
$pattern = '~^IT\.AGE\.PLA\.' . preg_quote($comune, '~') . '[A-Z_]{0,2}' . $foglio
    . '[A-Z0-9]{2}\.' . preg_quote($particella, '~') . '$~D';
if (!preg_match($pattern, $localId)) {
    geocad_json(['error' => 'Il riferimento della particella non corrisponde alla ricerca'], 400);
}
try {
    $key = 'parcel-v3:' . $localId . ':' . $lat . ':' . $lng;
    $cached = geocad_cache_read($key, 3600);
    if ($cached !== null) {
        geocad_json(json_decode($cached, true, 512, JSON_THROW_ON_ERROR));
    }
    $geometry = null;
    $wfsFailed = false;
    foreach ([.000003, .00001, .00005] as $radius) {
        // The WFS intermittently rejects a box or times out: try the next radius instead of giving up.
        try {
            $parcels = geocad_parcels(geocad_wfs_bbox([$lat - $radius, $lng - $radius, $lat + $radius, $lng + $radius]));
        } catch (Throwable $error) {
            $wfsFailed = true;
            continue;
        }
        foreach ($parcels as $parcel) {
            if ($parcel['localId'] === $localId) { $geometry = $parcel; break 2; }
        }
    }
    if ($geometry === null) {
        // View bounds are an extent for centering only, never a parcel boundary.
        $geometry = ['localId' => $localId, 'ref' => substr($localId, strlen('IT.AGE.PLA.')),
            'label' => $particella, 'administrativeUnit' => $comune, 'paths' => [],
            'center' => ['lat' => $lat, 'lng' => $lng],
            'bounds' => ['south' => $lat - .00005, 'north' => $lat + .00005,
                'west' => $lng - .00005, 'east' => $lng + .00005]];
    }
    $data = array_merge(['comune' => ['code' => $comune, 'name' => $comuneName ?: $comune],
        'foglio' => $foglio, 'particella' => $particella,
        'source' => $geometry['paths'] ? 'indice+WFS' : 'indice',
        'indexPoint' => ['lat' => $lat, 'lng' => $lng]], $geometry);
    // A partial answer caused by WFS errors must not hide the boundary for the next hour.
    if ($geometry['paths'] || !$wfsFailed) {
        geocad_cache_write($key, json_encode($data, JSON_THROW_ON_ERROR));
    }
    geocad_json($data);
} catch (Throwable $error) {
    geocad_json(['error' => 'Ricerca catastale temporaneamente non disponibile. Riprova tra poco.'], 502);
}
