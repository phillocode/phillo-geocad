<?php
declare(strict_types=1);
require_once __DIR__ . '/_auth.php';
require_once dirname(__DIR__) . '/lib/cadastral.php';
geocad_method('GET');
$lat = geocad_finite_number(geocad_query_string('lat', 24));
$lng = geocad_finite_number(geocad_query_string('lng', 24));
$radiusText = geocad_query_string('radius', 24);
$radius = $radiusText === '' ? 8.0 : geocad_finite_number($radiusText);
if ($lat === null || $lng === null || $radius === null || $lat < 30 || $lat > 50 || $lng < 5 || $lng > 20) {
    geocad_json(['error' => 'Coordinate non valide'], 400);
}
$radius = max(.5, min(20, $radius));
$dLat = $radius / 111320;
$dLng = $radius / (111320 * max(.2, cos(deg2rad($lat))));
try {
    $key = 'snap-v3:' . $lat . ':' . $lng . ':' . $radius;
    $cached = geocad_cache_read($key, 120);
    if ($cached !== null) {
        geocad_json(json_decode($cached, true, 512, JSON_THROW_ON_ERROR));
    }
    $xml = geocad_wfs_bbox([$lat - $dLat, $lng - $dLng, $lat + $dLat, $lng + $dLng], 7);
    $paths = geocad_gml_paths(geocad_xml($xml));
    $data = ['paths' => $paths, 'radius' => $radius];
    geocad_cache_write($key, json_encode($data, JSON_THROW_ON_ERROR));
    geocad_json($data);
} catch (Throwable $error) {
    geocad_json(['error' => 'Aggancio catastale non disponibile. Riprova tra poco.'], 502);
}
