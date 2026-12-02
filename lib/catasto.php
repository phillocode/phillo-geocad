<?php
declare(strict_types=1);

// Port of api/catasto.js v12: pixel centres, GRS80 UTM, padded WMS and bilinear sampling.
const GEOCAD_CAD_VERSION = 'php-v12-20261020-1';
const GEOCAD_CAD_PATCH = 'gps-20261020-2';
const GEOCAD_CAD_UPSTREAM = 'https://wms.cartografia.agenziaentrate.gov.it/inspire/wms/ows01.php';
const GEOCAD_CAD_GROUPS = [
    'base' => ['acque', 'strade'],
    'detail17' => ['CP.CadastralParcel', 'fabbricati'],
    'detail18' => ['CP.CadastralParcel', 'fabbricati', 'vestizioni'],
];

class GeocadCadUpstreamException extends RuntimeException {
    public int $upstreamStatus;
    public int $retryAfter;
    public function __construct(string $message, int $attempts, int $upstreamStatus, int $retryAfter = 0) {
        parent::__construct($message, $attempts);
        $this->upstreamStatus = $upstreamStatus;
        $this->retryAfter = $retryAfter;
    }
}

function geocad_cad_tile(array $query): array {
    $group = $query['group'] ?? null;
    if (!is_string($group) || !isset(GEOCAD_CAD_GROUPS[$group])) {
        throw new InvalidArgumentException('Gruppo non valido.');
    }
    $values = [];
    foreach (['x', 'y', 'z'] as $key) {
        $v = $query[$key] ?? null;
        if (!is_string($v) || !preg_match('/^(0|[1-9][0-9]{0,7})$/D', $v)) {
            throw new InvalidArgumentException('Coordinate tile non valide.');
        }
        $values[$key] = (int)$v;
    }
    ['x' => $x, 'y' => $y, 'z' => $z] = $values;
    if ($z < 17 || $z > 22 || $x >= 2 ** $z || $y >= 2 ** $z) {
        throw new InvalidArgumentException('Coordinate tile o zoom non validi (17–22).');
    }
    $lon = (($x + 0.5) / (2 ** $z)) * 360 - 180;
    return $values + ['group' => $group, 'zone' => $lon < 12 ? 32 : ($lon < 18 ? 33 : 34)];
}

// Sixth-order Krueger transverse Mercator on GRS80. No datum shift, matching
// proj4('EPSG:4326', '+proj=utm +zone=... +ellps=GRS80 +units=m +no_defs').
function geocad_cad_utm(float $lon, float $lat, int $zone): array {
    static $alpha = null, $scale = null, $ecc = null;
    if ($alpha === null) {
        $f = 1 / 298.257222101;
        $n = $f / (2 - $f);
        $ecc = sqrt($f * (2 - $f));
        $scale = 0.9996 * 6378137 / (1 + $n) * (1 + $n**2/4 + $n**4/64 + $n**6/256);
        $alpha = [
            $n/2 - 2*$n**2/3 + 5*$n**3/16 + 41*$n**4/180 - 127*$n**5/288 + 7891*$n**6/37800,
            13*$n**2/48 - 3*$n**3/5 + 557*$n**4/1440 + 281*$n**5/630 - 1983433*$n**6/1935360,
            61*$n**3/240 - 103*$n**4/140 + 15061*$n**5/26880 + 167603*$n**6/181440,
            49561*$n**4/161280 - 179*$n**5/168 + 6601661*$n**6/7257600,
            34729*$n**5/80640 - 3418889*$n**6/1995840,
            212378941*$n**6/319334400,
        ];
    }
    $lambda = deg2rad($lon - ($zone * 6 - 183));
    $tau = tan(deg2rad($lat));
    $sigma = sinh($ecc * atanh($ecc * $tau / sqrt(1 + $tau * $tau)));
    $tauPrime = $tau * sqrt(1 + $sigma * $sigma) - $sigma * sqrt(1 + $tau * $tau);
    $xi0 = atan2($tauPrime, cos($lambda));
    $eta0 = asinh(sin($lambda) / sqrt($tauPrime * $tauPrime + cos($lambda)**2));
    $xi = $xi0;
    $eta = $eta0;
    foreach ($alpha as $i => $a) {
        $j = 2 * ($i + 1);
        $xi += $a * sin($j * $xi0) * cosh($j * $eta0);
        $eta += $a * cos($j * $xi0) * sinh($j * $eta0);
    }
    return [500000 + $scale * $eta, $scale * $xi];
}

function geocad_cad_grid(array $tile): array {
    $world = 256 * (2 ** $tile['z']);
    $east = $north = $lons = [];
    $minE = $minN = INF;
    $maxE = $maxN = -INF;
    for ($px = 0; $px < 256; $px++) {
        $lons[] = (($tile['x'] * 256 + $px + 0.5) / $world) * 360 - 180;
    }
    for ($py = 0; $py < 256; $py++) {
        $lat = rad2deg(atan(sinh(M_PI * (1 - 2 * ($tile['y'] * 256 + $py + 0.5) / $world))));
        foreach ($lons as $lon) {
            [$e, $n] = geocad_cad_utm($lon, $lat, $tile['zone']);
            $east[] = $e;
            $north[] = $n;
            $minE = min($minE, $e); $maxE = max($maxE, $e);
            $minN = min($minN, $n); $maxN = max($maxN, $n);
        }
    }
    $padE = max(0.001, $maxE - $minE) / 255 * 2;
    $padN = max(0.001, $maxN - $minN) / 255 * 2;
    $bbox = [$minE - $padE, $minN - $padN, $maxE + $padE, $maxN + $padN];
    $w = $bbox[2] - $bbox[0]; $h = $bbox[3] - $bbox[1];
    return [
        'east' => $east, 'north' => $north, 'bbox' => $bbox,
        'width' => max(256, (int)round(384 * $w / max($w, $h))),
        'height' => max(256, (int)round(384 * $h / max($w, $h))),
    ];
}

function geocad_cad_url(array $tile, array $grid): string {
    $layers = GEOCAD_CAD_GROUPS[$tile['group']];
    return GEOCAD_CAD_UPSTREAM . '?' . http_build_query([
        'language' => 'ita', 'SERVICE' => 'WMS', 'VERSION' => '1.1.1', 'REQUEST' => 'GetMap',
        'LAYERS' => implode(',', $layers), 'STYLES' => implode(',', array_fill(0, count($layers), '')),
        'FORMAT' => 'image/png', 'TRANSPARENT' => 'TRUE', 'SRS' => 'EPSG:258' . $tile['zone'],
        'WIDTH' => $grid['width'], 'HEIGHT' => $grid['height'],
        'BBOX' => implode(',', array_map(static function (float $v): string { return sprintf('%.10F', $v); }, $grid['bbox'])),
    ], '', '&', PHP_QUERY_RFC3986);
}

function geocad_cad_png_chunk(string $type, string $bytes): string {
    return pack('N', strlen($bytes)) . $type . $bytes . pack('N', crc32($type . $bytes));
}

function geocad_cad_raster(string $input, array $grid): string {
    $info = @getimagesizefromstring($input);
    if (!$info || $info[2] !== IMAGETYPE_PNG || $info[0] !== $grid['width'] || $info[1] !== $grid['height']) {
        throw new RuntimeException('Il WMS non ha restituito il PNG atteso.');
    }
    $src = @imagecreatefromstring($input);
    if (!$src) throw new RuntimeException('PNG WMS non decodificabile.');
    try {
        if (!imageistruecolor($src)) imagepalettetotruecolor($src);
        $sw = imagesx($src); $sh = imagesy($src);
        [$minE, , $maxE, $maxN] = $grid['bbox'];
        $spanE = $maxE - $minE;
        $spanN = $maxN - $grid['bbox'][1];
        $raw = '';
        for ($py = 0; $py < 256; $py++) {
            $raw .= "\0"; // PNG filter None; retain full 8-bit output alpha.
            for ($px = 0; $px < 256; $px++) {
                $i = $py * 256 + $px;
                $sx = (($grid['east'][$i] - $minE) / $spanE) * $sw - 0.5;
                $sy = (($maxN - $grid['north'][$i]) / $spanN) * $sh - 0.5;
                if ($sx < 0 || $sy < 0 || $sx > $sw - 1 || $sy > $sh - 1) {
                    $raw .= "\0\0\0\0";
                    continue;
                }
                $x0 = (int)floor($sx); $y0 = (int)floor($sy);
                $x1 = min($sw - 1, $x0 + 1); $y1 = min($sh - 1, $y0 + 1);
                $fx = $sx - $x0; $fy = $sy - $y0;
                $pixels = [imagecolorat($src, $x0, $y0), imagecolorat($src, $x1, $y0),
                    imagecolorat($src, $x0, $y1), imagecolorat($src, $x1, $y1)];
                $weights = [(1-$fx)*(1-$fy), $fx*(1-$fy), (1-$fx)*$fy, $fx*$fy];
                $r = $g = $b = $a = 0.0;
                foreach ($pixels as $j => $color) {
                    $weight = $weights[$j];
                    $r += (($color >> 16) & 255) * $weight;
                    $g += (($color >> 8) & 255) * $weight;
                    $b += ($color & 255) * $weight;
                    // GD stores 7-bit inverse alpha: at most one level from the Node source.
                    $a += round((127 - (($color >> 24) & 127)) * 255 / 127) * $weight;
                }
                $raw .= chr((int)round($r)) . chr((int)round($g)) . chr((int)round($b)) . chr((int)round($a));
            }
        }
        return "\x89PNG\r\n\x1a\n"
            . geocad_cad_png_chunk('IHDR', pack('NNCCCCC', 256, 256, 8, 6, 0, 0, 0))
            . geocad_cad_png_chunk('IDAT', gzcompress($raw, 6))
            . geocad_cad_png_chunk('IEND', '');
    } finally {
        imagedestroy($src);
    }
}

function geocad_cad_fetch(string $url): array {
    $body = '';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_USERAGENT => 'Phillo-GeoCAD/12-PHP',
        CURLOPT_HTTPHEADER => ['Accept: image/png'],
        CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
            if (strlen($body) + strlen($chunk) > 2097152) return 0;
            $body .= $chunk;
            return strlen($chunk);
        },
    ]);
    try {
        $ok = curl_exec($ch);
        return ['ok' => $ok !== false, 'status' => (int)curl_getinfo($ch, CURLINFO_HTTP_CODE),
            'type' => (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE), 'body' => $body];
    } finally {
        curl_close($ch);
    }
}

// Injectable transport/delay are used only by local tests; the HTTP API fixes the upstream.
function geocad_cad_render(array $tile, array $grid, ?callable $transport = null, ?callable $delay = null): array {
    $transport = $transport ?? 'geocad_cad_fetch';
    $delay = $delay ?? static function (int $attempt): void { usleep(300000 * $attempt); };
    $url = geocad_cad_url($tile, $grid);
    $lastStatus = 0;
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        try {
            $res = $transport($url);
            $lastStatus = $res['status'];
            if ($lastStatus === 429 || stripos($res['body'], 'Rejected by SLM Monitor') !== false) {
                // Do not multiply the provider's traffic rejection into three more requests.
                throw new GeocadCadUpstreamException('Il controllo del traffico WMS ha rifiutato la richiesta.', $attempt, $lastStatus, 30);
            }
            if ($res['ok'] && $lastStatus === 200 && stripos($res['type'], 'image/png') !== false) {
                return ['png' => geocad_cad_raster($res['body'], $grid), 'attempts' => $attempt];
            }
            if ($lastStatus >= 400 && $lastStatus < 500 && $lastStatus !== 429) break;
        } catch (GeocadCadUpstreamException $e) {
            throw $e;
        } catch (Throwable $e) {
            // XML errors, corrupt PNGs and timeouts are never cached as successful tiles.
        }
        if ($attempt < 3) $delay($attempt);
    }
    throw new GeocadCadUpstreamException('WMS Agenzia Entrate temporaneamente non disponibile (HTTP ' . $lastStatus . ').', min(3, $attempt), $lastStatus);
}

function geocad_cad_cooldown(?string $dir): int {
    if ($dir === null) return 0;
    $until = @file_get_contents($dir . '/wms-retry-after');
    return is_string($until) && ctype_digit($until) ? max(0, min(60, (int)$until - time())) : 0;
}

function geocad_cad_set_cooldown(?string $dir, int $seconds): void {
    if ($dir === null) return;
    @file_put_contents($dir . '/wms-retry-after', (string)(time() + max(1, min(60, $seconds))), LOCK_EX);
}

function geocad_cad_cache_dir(): ?string {
    $dir = rtrim(sys_get_temp_dir(), '/\\') . '/phillo-geocad-catasto-' . substr(hash('sha256', __DIR__), 0, 16);
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) return null;
    return is_writable($dir) ? $dir : null;
}

function geocad_cad_cache_path(string $dir, array $tile): string {
    return $dir . '/' . hash('sha256', GEOCAD_CAD_VERSION . ':' . implode(':', [$tile['group'], $tile['z'], $tile['x'], $tile['y']])) . '.png';
}

function geocad_cad_cache_read(string $path, int $maxAge): ?string {
    clearstatcache(true, $path);
    $time = @filemtime($path);
    if ($time === false || time() - $time > $maxAge) return null;
    $bytes = @file_get_contents($path);
    return is_string($bytes) && substr($bytes, 0, 8) === "\x89PNG\r\n\x1a\n" ? $bytes : null;
}

function geocad_cad_cache_write(string $path, string $png): void {
    $tmp = @tempnam(dirname($path), 'cad-');
    if (!$tmp) return;
    if (@file_put_contents($tmp, $png) === strlen($png)) {
        @chmod($tmp, 0600);
        @rename($tmp, $path);
    }
    if (is_file($tmp)) @unlink($tmp);
    // Approximate 128 MiB ceiling, plus expiry at seven days. Run occasionally.
    if (mt_rand(1, 32) !== 1) return;
    $files = glob(dirname($path) . '/*.png') ?: [];
    $total = 0; $ages = [];
    foreach ($files as $file) {
        $mtime = @filemtime($file);
        if ($mtime !== false && time() - $mtime > 604800) { @unlink($file); continue; }
        $total += (int)@filesize($file);
        $ages[$file] = $mtime;
    }
    asort($ages);
    foreach ($ages as $file => $mtime) {
        if ($total <= 134217728) break;
        $size = (int)@filesize($file);
        if (@unlink($file)) $total -= $size;
    }
}
