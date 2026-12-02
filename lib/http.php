<?php
declare(strict_types=1);

const GEOCAD_WMS = 'https://wms.cartografia.agenziaentrate.gov.it/inspire/wms/ows01.php';
const GEOCAD_WFS = 'https://wfs.cartografia.agenziaentrate.gov.it/inspire/wfs/owfs01.php';

function geocad_json(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}

function geocad_method(string $method): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        geocad_json(['error' => 'Metodo non consentito'], 405);
    }
}

function geocad_query_string(string $name, int $max = 160): string {
    $value = $_GET[$name] ?? '';
    if (!is_string($value) || strlen($value) > $max) {
        geocad_json(['error' => 'Parametro non valido: ' . $name], 400);
    }
    return trim($value);
}

function geocad_finite_number(mixed $value): ?float {
    if ((!is_int($value) && !is_float($value) && !is_string($value)) || !is_numeric($value)) {
        return null;
    }
    $number = (float)$value;
    return is_finite($number) ? $number : null;
}

function geocad_http_get(string $endpoint, array $query, int $timeout = 10): array {
    if (!in_array($endpoint, [GEOCAD_WMS, GEOCAD_WFS], true)) {
        throw new RuntimeException('Servizio non consentito');
    }
    if (!extension_loaded('curl')) {
        throw new RuntimeException('Il server deve avere l’estensione PHP cURL attiva');
    }
    $handle = curl_init($endpoint . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
    $body = '';
    curl_setopt_array($handle, [
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_USERAGENT => 'Phillo-GeoCAD-PHP/3',
        CURLOPT_HTTPHEADER => ['Accept: image/png,application/gml+xml,application/xml,text/xml;q=0.9'],
        CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
            if (strlen($body) + strlen($chunk) > 8 * 1024 * 1024) {
                return 0;
            }
            $body .= $chunk;
            return strlen($chunk);
        },
    ]);
    $ok = curl_exec($handle);
    $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $contentType = (string)curl_getinfo($handle, CURLINFO_CONTENT_TYPE);
    if ($ok === false) {
        throw new RuntimeException('Il servizio catastale non risponde o la risposta supera il limite consentito');
    }
    if ($status !== 200) {
        throw new RuntimeException('Servizio catastale temporaneamente non disponibile (HTTP ' . $status . ')');
    }
    return ['body' => $body, 'type' => $contentType];
}

function geocad_cache_dir(): string {
    $dir = dirname(__DIR__) . '/data/cache';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('La cartella data deve essere scrivibile dal server');
    }
    return $dir;
}

function geocad_cache_read(string $key, int $ttl): ?string {
    $path = geocad_cache_dir() . '/' . hash('sha256', $key) . '.cache';
    if (!is_file($path) || filemtime($path) < time() - $ttl) {
        return null;
    }
    $data = file_get_contents($path);
    return $data === false ? null : $data;
}

function geocad_cache_write(string $key, string $data): void {
    $dir = geocad_cache_dir();
    $temporary = tempnam($dir, 'cache-');
    if ($temporary === false) {
        return;
    }
    try {
        if (file_put_contents($temporary, $data, LOCK_EX) !== false) {
            @rename($temporary, $dir . '/' . hash('sha256', $key) . '.cache');
        }
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
    // Only this application's cache files are eligible for expiry cleanup.
    if (random_int(1, 100) === 1) {
        foreach (glob($dir . '/*.cache') ?: [] as $path) {
            if (filemtime($path) < time() - 172800) {
                @unlink($path);
            }
        }
    }
}
