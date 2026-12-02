<?php
declare(strict_types=1);
require_once __DIR__ . '/http.php';

function geocad_project_name(mixed $value, string $fallback = 'GeoCAD_Project'): string {
    if (!is_string($value)) { return $fallback; }
    $value = preg_replace('~[\\\\/:*?"<>|\s]+~', '_', trim($value));
    $value = preg_replace('/[^A-Za-z0-9._-]/', '_', $value);
    return substr(trim($value, '._'), 0, 60) ?: $fallback;
}

// tSurvey (libXTCoordsystrans) applica TK come fattore di scala del Transverse Mercator:
// con 1.0 il sistema sarebbe Gauss, per UTM serve 0.9996 e il meridiano centrale del fuso.
function geocad_toknav_ctp(string $template, int $zone): string {
    $values = [
        '~<Name>Default</Name>~' => '<Name>UTM ' . $zone . 'N</Name>',
        '~<CentralMeridian>[^<]*</CentralMeridian>~' => sprintf('<CentralMeridian>%.16F</CentralMeridian>', deg2rad($zone * 6 - 183)),
        '~<TK>[^<]*</TK>~' => '<TK>0.9996000000000000</TK>',
    ];
    foreach ($values as $pattern => $replacement) {
        $template = preg_replace($pattern, $replacement, $template, -1, $count);
        if ($count !== 1) { throw new RuntimeException('Modello CTP non riconosciuto'); }
    }
    return $template;
}

function geocad_toknav_project(string $projectName, array $rawPoints, int $zone = 32, ?DateTimeImmutable $now = null): array {
    if (!$rawPoints || count($rawPoints) > 5000 || !array_is_list($rawPoints)) {
        throw new InvalidArgumentException('Inserisci da 1 a 5000 punti per progetto');
    }
    if (!in_array($zone, [32, 33], true)) {
        throw new InvalidArgumentException('Fuso UTM non valido: ammessi 32 o 33');
    }
    $name = geocad_project_name($projectName);
    $points = [];
    foreach ($rawPoints as $i => $raw) {
        if (!is_array($raw)) { throw new InvalidArgumentException('Punto non valido'); }
        $p = [];
        foreach (['lat', 'lng', 'n', 'e'] as $key) {
            $p[$key] = geocad_finite_number($raw[$key] ?? null);
            if ($p[$key] === null) { throw new InvalidArgumentException('Coordinate del punto non valide'); }
        }
        $p['h'] = geocad_finite_number($raw['h'] ?? 0);
        if ($p['h'] === null || abs($p['lat']) > 90 || abs($p['lng']) > 180
            || abs($p['n']) > 20000000 || abs($p['e']) > 20000000 || abs($p['h']) > 100000) {
            throw new InvalidArgumentException('Coordinate del punto fuori intervallo');
        }
        $p['name'] = geocad_project_name($raw['name'] ?? null, 'GEO' . ($i + 1));
        $points[] = $p;
    }
    if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException('Il server deve avere l’estensione PHP PDO SQLite attiva');
    }
    $now ??= new DateTimeImmutable('now', new DateTimeZone('Europe/Rome'));
    $dt = $now->format('Y-m-d H:i:s');
    $dtms = $dt . '.000';
    $path = tempnam(geocad_cache_dir(), 'toknav-');
    if ($path === false) { throw new RuntimeException('Impossibile creare il progetto'); }
    $database = $entity = $point = null;
    try {
        $database = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $database->exec('PRAGMA auto_vacuum=1; PRAGMA user_version=16;');
        $schema = file_get_contents(__DIR__ . '/toknav-templates/schema.sql');
        if ($schema === false) { throw new RuntimeException('Schema TokNav mancante'); }
        $database->exec($schema);
        $database->beginTransaction();
        $database->exec("INSERT INTO android_metadata(locale) VALUES('it_IT')");
        $correct = $database->prepare('INSERT INTO CorrectTable
            (knownPointN,knownPointE,knownPointH,wgs84Latitude,wgs84Longitude,wgs84Altitude,
             dx,dy,dh,baseID,baseLatitude,baseLongitude,baseAltitude,correctTime)
            VALUES(0,0,0,0,0,0,0,0,0,\'0\',0,0,0,?)');
        $correct->execute([$dtms]);
        $correct = null;
        $entity = $database->prepare('INSERT INTO EntityTable
            (type,name,code,layerName,minNorth,minEast,minHeight,MaxNorth,MaxEast,MaxHeight,
             perimeter,acreage,isDeleted,imageList)
            VALUES(1,?,\'\',NULL,0,0,0,0,0,0,0,0,0,NULL)');
        $point = $database->prepare('INSERT INTO PointTable
            (name,code,latitude,longitude,altitude,n,e,h,coordinateType,pointType,isDeleted,
             gpsID,entityID,netConvertType,pdaID,elevMask,startTime,endTime,epochCount,
             targetPointID,stakeoutSurveyPoint,stakeoutTimes,laserDistance,isCross,laserHRMS,
             laserVRMS,codeStyle)
            VALUES(?,\'\',?,?,?,?,?,?,0,2,0,0,?,0,\'\',0,?,?,1,NULL,0,0,0.0,0,0.0,0.0,NULL)');
        foreach ($points as $p) {
            $entity->execute([$p['name']]);
            $entityId = (int)$database->lastInsertId();
            $point->execute([$p['name'], $p['lat'], $p['lng'], $p['h'], $p['n'], $p['e'],
                $p['h'], $entityId, $dtms, $dtms]);
        }
        $database->commit();
        $entity = $point = $database = null;
        $sda = file_get_contents($path);
        if ($sda === false) { throw new RuntimeException('Impossibile leggere il progetto'); }
    } finally {
        $entity = $point = $database = null;
        if (is_file($path)) { unlink($path); }
    }
    $avgN = array_sum(array_column($points, 'n')) / count($points);
    $avgE = array_sum(array_column($points, 'e')) / count($points);
    $north = number_format($avgN, 6, '.', '');
    $east = number_format($avgE, 6, '.', '');
    $psf = <<<XML
<?xml version='1.0' encoding='UTF-8' ?>
<Config>
<HEAD><Ver>1.0</Ver><Name>{$name}</Name><Remark></Remark><CreateDateTime>{$dt}</CreateDateTime><DxfFileConfig></DxfFileConfig></HEAD>
<WorkOption>
<Zone></Zone><ArithmeticType></ArithmeticType><FileAngleFormat>2</FileAngleFormat><StakeoutPlaySound></StakeoutPlaySound>
<ApplyProjectTemplate>1</ApplyProjectTemplate><ApplyProjectName>{$name}</ApplyProjectName><ApplyProjectGisTemplate></ApplyProjectGisTemplate>
<CoordinateSystemEncrypt>0</CoordinateSystemEncrypt><ApplyCoordSystemType>0</ApplyCoordSystemType><EnterType>-1</EnterType>
<RtcmInputEllipsoid></RtcmInputEllipsoid><RtcmInputProjectPar></RtcmInputProjectPar><RtcmInputSevenPar></RtcmInputSevenPar>
<RtcmInputFourPar></RtcmInputFourPar><RtcmInputHeightFitting></RtcmInputHeightFitting><RtcmInputVerticalPar></RtcmInputVerticalPar><RtcmInputCorrectPar></RtcmInputCorrectPar>
</WorkOption><DataOption><DatabaseName>{$name}.SDA</DatabaseName><PROJECT_ZONE>0</PROJECT_ZONE></DataOption>
</Config>

XML;
    $map = <<<XML
<?xml version='1.0' encoding='UTF-8' ?>
<HEAD><Ver></Ver><Start><x>{$north}</x><y>{$east}</y><h>0.0</h></Start><Scale>0.053536272640864434</Scale><BackGround>-1</BackGround></HEAD>

XML;
    $base = '/storage/emulated/0/T Survey 2.0/Project/' . $name;
    $ctp = file_get_contents(__DIR__ . '/toknav-templates/Default.CTP');
    $files = [
        $name . '.CTP' => $ctp === false ? false : geocad_toknav_ctp($ctp, $zone),
        $name . '.PSF' => $psf,
        'CAD/LayerConfig.xml' => file_get_contents(__DIR__ . '/toknav-templates/LayerConfig.xml'),
        'Data/' . $name . '.SDA' => $sda,
        'Data/' . $name . '.raw' => "--Project {$name}\r\n--Generated by Phillo GeoCAD\r\n--No GNSS observations stored\r\n",
        'Data/' . $name . '.rw5' => 'JB,NM' . $name . ',DT' . $now->format('m-d-Y') . ',TM' . $now->format('H:i:s') . "\r\n"
            . "MO,AD0,UN1,SF1.000000,EC0,EO0.0,AU0\r\n--Generated by Phillo GeoCAD\r\n--No GNSS observations: points are planned/imported coordinates\r\n",
        'Electric/ElectricLineLibrary.ell' => '', 'Config/Map.xml' => $map,
        'Config/BaseCorrectParameter.xml' => file_get_contents(__DIR__ . '/toknav-templates/BaseCorrectParameter.xml'),
        'Config/ConvertPoint.ini' => '', 'Gis/Images/.nomedia' => $base . "/Gis/Images\n",
        'Gis/Files/.nomedia' => $base . "/Gis/Files\n",
    ];
    if (in_array(false, $files, true)) { throw new RuntimeException('Modelli TokNav mancanti'); }
    return ['projectName' => $name, 'files' => $files, 'points' => count($points)];
}
