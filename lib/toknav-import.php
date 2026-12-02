<?php
declare(strict_types=1);

/** Importatore additivo. Non dipende dai sorgenti storici di GeoCAD. */
final class TokNavImportError extends RuntimeException {}

function tn_json(array $value): string {
    return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function tn_xml(string $bytes): SimpleXMLElement {
    if (strlen($bytes) > 1048576 || preg_match('/<!\s*(DOCTYPE|ENTITY)/i', $bytes)) {
        throw new TokNavImportError('XML troppo grande o contenente dichiarazioni non consentite.');
    }
    $previous = libxml_use_internal_errors(true);
    try {
        $xml = simplexml_load_string($bytes, SimpleXMLElement::class, LIBXML_NONET);
        if ($xml === false) throw new TokNavImportError('Configurazione XML non leggibile.');
        return $xml;
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }
}

function tn_number($value, string $field): float {
    if (!is_numeric($value) || !is_finite((float)$value)) {
        throw new TokNavImportError('Coordinata non valida: '.$field);
    }
    return (float)$value;
}

/** Legge soltanto tabelle reali; mai viste, SQL importato o estensioni SQLite. */
function tn_rows(PDO $db, string $table, int $max = 20000): array {
    $exists = $db->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name=?");
    $exists->execute([$table]);
    if (!$exists->fetchColumn()) return [];
    $cols = $db->query('PRAGMA table_info("'.$table.'")')->fetchAll(PDO::FETCH_ASSOC);
    $blob = array_column(array_filter($cols, fn($c) => strtoupper($c['type']) === 'BLOB'), 'name');
    $rows = $db->query('SELECT * FROM "'.$table.'" LIMIT '.($max + 1))->fetchAll(PDO::FETCH_ASSOC);
    if (count($rows) > $max) throw new TokNavImportError('Troppi record nella tabella '.$table.'.');
    foreach ($rows as &$row) {
        foreach ($blob as $key) {
            if ($row[$key] !== null) $row[$key] = ['encoding'=>'base64', 'data'=>base64_encode($row[$key])];
        }
    }
    return $rows;
}

function tn_schema(PDO $db, string $table, array $required): void {
    $check = $db->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name=?");
    $check->execute([$table]);
    if (!$check->fetchColumn()) throw new TokNavImportError('Tabella obbligatoria assente: '.$table);
    $cols = $db->query('PRAGMA table_info("'.$table.'")')->fetchAll(PDO::FETCH_ASSOC);
    if (array_diff($required, array_column($cols, 'name'))) {
        throw new TokNavImportError('Schema TokNav non supportato: '.$table.'.');
    }
}

function tn_read_entry(ZipArchive $zip, array $entry, int $limit = 33554432): string {
    if ($entry['size'] > $limit) throw new TokNavImportError('File interno troppo grande: '.$entry['name']);
    $stream = $zip->getStream($entry['name']);
    if (!$stream) throw new TokNavImportError('File ZIP non leggibile.');
    try { $bytes = stream_get_contents($stream, $limit + 1); } finally { fclose($stream); }
    if ($bytes === false || strlen($bytes) !== $entry['size'] || strlen($bytes) > $limit) {
        throw new TokNavImportError('Dimensione interna ZIP incoerente.');
    }
    if (strtolower(hash('crc32b', $bytes)) !== sprintf('%08x', $entry['crc'] & 0xffffffff)) {
        throw new TokNavImportError('Controllo CRC ZIP fallito.');
    }
    return $bytes;
}

function tn_database(string $bytes): array {
    if (substr($bytes, 0, 16) !== "SQLite format 3\0") throw new TokNavImportError('Il file SDA non è SQLite.');
    $file = tempnam(sys_get_temp_dir(), 'tn_sda_');
    if ($file === false) throw new RuntimeException('Directory temporanea non disponibile.');
    $db = null;
    try {
        if (file_put_contents($file, $bytes) !== strlen($bytes)) throw new RuntimeException('Scrittura temporanea fallita.');
        @chmod($file, 0600);
        $db = new PDO('sqlite:'.$file, null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
            PDO::SQLITE_ATTR_OPEN_FLAGS=>PDO::SQLITE_OPEN_READONLY]);
        $db->exec('PRAGMA query_only=ON; PRAGMA trusted_schema=OFF; PRAGMA busy_timeout=1000');
        if ((int)$db->query('PRAGMA user_version')->fetchColumn() !== 16) {
            throw new TokNavImportError('Versione SDA non supportata: questa versione verifica lo schema 16.');
        }
        if ($db->query('PRAGMA quick_check')->fetchColumn() !== 'ok') throw new TokNavImportError('Database SDA danneggiato.');
        tn_schema($db, 'PointTable', ['ptID','name','code','latitude','longitude','altitude','n','e','h','pointType','coordinateType','isDeleted','gpsID','startTime','endTime']);
        tn_schema($db, 'GPSCoordTable', ['gpsID','wgs84Latitude','wgs84Longitude','wgs84Altitude','posState','localTime','utcTime']);
        $tables = [];
        foreach (['PointTable','GPSCoordTable','GPSEpochTable','AntennaTable','BaseStationTable','CorrectTable',
                  'StakeoutInfoTable','EntityTable','ImageTable','CadEntity','CadLayer','Polyline','PolylinePoint','Surface','SurfacePoint'] as $name) {
            $tables[$name] = tn_rows($db, $name);
        }
        return $tables;
    } catch (PDOException $e) {
        throw new TokNavImportError('SDA non leggibile o schema non supportato.', 0, $e);
    } finally {
        $db = null;
        @unlink($file);
    }
}

/** Nessuna assegnazione EPSG dedotta soltanto da nome, meridiano o zona. */
function tn_crs(?string $bytes): array {
    if ($bytes === null) return ['label'=>'Sistema coordinate non disponibile', 'epsg'=>null, 'parameters'=>null, 'scale_factor'=>null];
    $xml = tn_xml($bytes);
    $coord = $xml->CoordinateSystem;
    if (!isset($coord->ProjectParameter, $coord->EllipsoidParameter)) throw new TokNavImportError('CTP non riconosciuto.');
    $ell = $coord->EllipsoidParameter;
    $p = $coord->ProjectParameter;
    $params = json_decode(json_encode($coord, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    $meridian = isset($p->CentralMeridian) ? tn_number((string)$p->CentralMeridian, 'CentralMeridian') : null;
    $scale = isset($p->TK) ? tn_number((string)$p->TK, 'TK') : null;
    return ['name'=>(string)$coord->Name, 'ellipsoid'=>(string)$ell->Name,
        'projection_type'=>(string)$p->Type, 'central_meridian_radians'=>$meridian,
        'central_meridian_degrees'=>$meridian === null ? null : rad2deg($meridian),
        'scale_factor'=>$scale, 'epsg'=>null, 'parameters'=>$params,
        'label'=>(string)$ell->Name.' · meridiano '.($meridian === null ? '?' : round(rad2deg($meridian), 8)).'° · k='.($scale ?? '?').' · EPSG da verificare'];
}

/** RAW/RW5: conserva i byte; estrae solo i record riconosciuti, senza unire per nome. */
function tn_observation_file(string $path, string $bytes): array {
    $counts = [];
    $baseline = [];
    foreach (preg_split('/\r\n|\n|\r/', $bytes) as $index=>$line) {
        if (preg_match('/^(?:--)?([A-Z][A-Z0-9]*),/', $line, $m)) $counts[$m[1]] = ($counts[$m[1]] ?? 0) + 1;
        if (str_starts_with($line, 'BL,')) {
            $fields = [];
            foreach (explode(',', $line) as $field) {
                if (preg_match('/^(PN|DX|DY|DZ|GM|CL|HP|VP)(.*)$/', $field, $m)) $fields[$m[1]] = $m[2];
            }
            $baseline[] = ['line'=>$index + 1, 'fields'=>$fields];
        }
    }
    return ['path'=>$path, 'sha256'=>hash('sha256', $bytes), 'bytes'=>strlen($bytes),
        'encoding'=>'base64', 'content'=>base64_encode($bytes), 'record_counts'=>$counts,
        'baselines_raw_uninterpreted'=>$baseline];
}

function tn_analyze_zip(string $path): array {
    if (!class_exists(ZipArchive::class) || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException('Sono richieste ZipArchive e PDO SQLite.');
    }
    if (!is_file($path) || filesize($path) > 67108864) throw new TokNavImportError('ZIP assente o superiore a 64 MiB.');
    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) throw new TokNavImportError('Archivio ZIP non valido.');
    try {
        if ($zip->numFiles > 2000) throw new TokNavImportError('Troppi file nello ZIP.');
        $entries = []; $seen = []; $total = 0;
        for ($i=0; $i<$zip->numFiles; $i++) {
            $s = $zip->statIndex($i);
            if (!$s) throw new TokNavImportError('Indice ZIP non valido.');
            $name = $s['name'];
            if (strlen($name)>512 || preg_match('~(^/|\\\\|:|[\x00-\x1f]|(^|/)\.\.?(/|$)|//)~', $name)) {
                throw new TokNavImportError('Percorso ZIP non consentito.');
            }
            $key = strtolower($name);
            if (isset($seen[$key])) throw new TokNavImportError('Percorsi duplicati nello ZIP.');
            $seen[$key] = true;
            $opsys=0; $attr=0;
            $zip->getExternalAttributesIndex($i, $opsys, $attr);
            if ((($attr >> 16) & 0170000) === 0120000) throw new TokNavImportError('Link simbolico nello ZIP.');
            if (!empty($s['encryption_method'])) throw new TokNavImportError('ZIP cifrato non supportato.');
            $total += $s['size'];
            if ($s['size'] > 33554432 || $total > 268435456 || ($s['size'] > 1048576 && $s['size']/max(1,$s['comp_size']) > 2000)) {
                throw new TokNavImportError('Dimensioni espanse ZIP non consentite.');
            }
            $entries[$name] = ['name'=>$name, 'size'=>$s['size'], 'crc'=>$s['crc']];
            if ($s['size'] > 0 && preg_match('/\.sda-(wal|journal)$/i', $name)) {
                throw new TokNavImportError('Database con WAL/journal non vuoto: chiudere il progetto in tSurvey e ricomprimere.');
            }
        }
        $psfPaths = array_keys(array_filter($entries, fn($e)=>preg_match('/\.psf$/i', $e['name'])));
        if (count($psfPaths) !== 1) throw new TokNavImportError('Fornire un solo progetto completo con un unico file PSF.');
        $psfPath = $psfPaths[0];
        $psfBytes = tn_read_entry($zip, $entries[$psfPath], 1048576);
        $psf = tn_xml($psfBytes);
        if ((int)(string)$psf->WorkOption->CoordinateSystemEncrypt !== 0) throw new TokNavImportError('Sistema coordinate cifrato non supportato.');
        $name = trim((string)$psf->HEAD->Name);
        $dbName = trim((string)$psf->DataOption->DatabaseName);
        if ($name === '' || !preg_match('/^[^\/\\\\:\x00-\x1f]+\.SDA$/i', $dbName)) {
            throw new TokNavImportError('Nome progetto o DatabaseName PSF non valido.');
        }
        $root = dirname($psfPath) === '.' ? '' : dirname($psfPath).'/';
        $dbPath = $root.'Data/'.$dbName;
        $dbMatches = array_keys(array_filter($entries, fn($e)=>strcasecmp($e['name'], $dbPath) === 0));
        if (count($dbMatches) !== 1) throw new TokNavImportError('Database indicato nel PSF assente o ambiguo.');
        $dbPath = $dbMatches[0];
        $tables = tn_database(tn_read_entry($zip, $entries[$dbPath]));
        $ctpPath = substr($psfPath, 0, -4).'.CTP';
        $ctpMatches = array_keys(array_filter($entries, fn($e)=>strcasecmp($e['name'], $ctpPath) === 0));
        $ctpBytes = $ctpMatches ? tn_read_entry($zip, $entries[$ctpMatches[0]], 1048576) : null;
        $crs = tn_crs($ctpBytes);
        $gps=[]; $epochs=[]; $entities=[];
        foreach ($tables['GPSCoordTable'] as $g) $gps[(int)$g['gpsID']]=$g;
        foreach ($tables['GPSEpochTable'] as $ep) $epochs[(int)($ep['gpsID'] ?? 0)][]=$ep;
        foreach ($tables['EntityTable'] as $entity) $entities[(int)$entity['entityID']]=$entity;
        $points=[]; $excluded=[]; $counts=['punto_progetto'=>0,'rilievo_GNSS'=>0,'excluded_deleted'=>0];
        foreach ($tables['PointTable'] as $row) {
            $entity=$entities[(int)($row['entityID'] ?? 0)] ?? null;
            if ((int)$row['isDeleted'] !== 0 || ($entity && (int)($entity['isDeleted'] ?? 0) !== 0)) {
                $excluded[]=['ptID'=>$row['ptID'],'name'=>$row['name'],'reason'=>'isDeleted'];
                $counts['excluded_deleted']++; continue;
            }
            $g=$gps[(int)($row['gpsID'] ?? 0)] ?? null;
            $pointType=(int)$row['pointType'];
            if ($pointType === 0 && $g !== null) $type='rilievo_GNSS';
            elseif (in_array($pointType,[2,3],true) && (int)($row['gpsID'] ?? 0) === 0) $type='punto_progetto';
            else throw new TokNavImportError('Classificazione non verificabile per il punto '.(string)$row['name'].' (pointType/gpsID).');
            $lat=tn_number($row['latitude'],'latitude'); $lng=tn_number($row['longitude'],'longitude');
            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) throw new TokNavImportError('Latitudine/longitudine fuori intervallo.');
            if ($g && (abs($lat-tn_number($g['wgs84Latitude'],'wgs84Latitude'))>0.00001 || abs($lng-tn_number($g['wgs84Longitude'],'wgs84Longitude'))>0.00001)) {
                throw new TokNavImportError('Coordinate punto/GNSS divergenti: richiedono verifica prima dell’importazione.');
            }
            $points[]=['source_id'=>(int)$row['ptID'], 'name'=>(string)$row['name'], 'code'=>(string)($row['code'] ?? ''),
                'origine'=>'TokNav', 'tipo'=>$type, 'e'=>tn_number($row['e'],'e'), 'n'=>tn_number($row['n'],'n'),
                'h'=>tn_number($row['h'],'h'), 'lat'=>$lat, 'lng'=>$lng,
                'datetime_local'=>$g['localTime'] ?? $row['startTime'], 'datetime_utc'=>$g['utcTime'] ?? null,
                'datetime_kind'=>$g ? 'osservazione_GNSS' : 'registrazione_punto_progetto',
                'gnss_status'=>$g['posState'] ?? null,
                'source_point'=>$row, 'gnss'=>$g, 'epochs'=>$g ? ($epochs[(int)$g['gpsID']] ?? []) : []];
            $counts[$type]++;
        }
        if (count($points)>5000) throw new TokNavImportError('Limite di 5000 punti attivi superato.');
        $otherDb=[]; $observations=[]; $configs=[]; $cadFiles=[];
        foreach ($entries as $entry) {
            $p=$entry['name'];
            if ($p !== $dbPath && preg_match('/\.sda$/i',$p)) $otherDb[]=$p;
            if (preg_match('/\.(raw|rw5)$/i',$p)) {
                $observation=tn_observation_file($p,tn_read_entry($zip,$entry,4194304));
                $observation['belongs_to_selected_database']=strcasecmp(substr($p,0,-4),substr($dbPath,0,-4))===0;
                $observations[]=$observation;
            }
            if (preg_match('/\.(ctp|psf|xml)$/i',$p)) {
                $b=tn_read_entry($zip,$entry,1048576);
                $configs[]=['path'=>$p,'sha256'=>hash('sha256',$b),'encoding'=>'base64','content'=>base64_encode($b)];
            }
            if (preg_match('/\.(cadx|cad)$/i',$p)) $cadFiles[]=['path'=>$p,'bytes'=>$entry['size']];
        }
        require_once __DIR__.'/toknav-photos.php';
        $photos=tn_photo_catalog($zip,$entries,$root,$tables);
        $warnings=['EPSG e riferimento altimetrico non assegnati automaticamente. Coordinate e quote originali conservate.',
            'Linee/poligoni non trasformati in elementi GeoCAD. Le fotografie sono disponibili come allegati nella galleria del progetto.'];
        if ($photos['counts']['deleted_point']) $warnings[]=$photos['counts']['deleted_point'].' foto collegate a punti eliminati: visibili in galleria senza ripristinare i punti.';
        if ($photos['counts']['unlinked']) $warnings[]=$photos['counts']['unlinked'].' foto senza collegamento esplicito a un punto: conservate nella galleria del progetto.';
        if ($photos['counts']['unavailable']) $warnings[]=$photos['counts']['unavailable'].' immagini non visualizzabili o riferimenti mancanti: dettagli in galleria; originali conservati nello ZIP.';
        if ($otherDb) $warnings[]='Altri SDA presenti: non uniti al database indicato nel PSF.';
        if ($counts['excluded_deleted']) $warnings[]=$counts['excluded_deleted'].' punti eliminati esclusi.';
        if ($crs['scale_factor'] !== null && abs($crs['scale_factor']-0.9996)>1e-10) $warnings[]='Il fattore di scala CTP non è 0,9996: non etichettare le coordinate come UTM.';
        return ['format'=>'toknav-import/1', 'project_name'=>$name, 'selected_database'=>$dbPath,
            'database_sha256'=>hash('sha256',tn_read_entry($zip,$entries[$dbPath])), 'schema_version'=>16,
            'archive_sha256'=>hash_file('sha256',$path), 'archive_bytes'=>filesize($path),
            'inventory'=>array_values($entries), 'other_databases'=>$otherDb, 'coordinate_system'=>$crs,
            'counts'=>$counts + ['total_active'=>count($points)], 'points'=>$points,'excluded_points'=>$excluded,'photos'=>$photos,
            'observations'=>$observations, 'config_files'=>$configs, 'source_tables'=>$tables,
            'unconverted_geometry'=>['CadEntity'=>count($tables['CadEntity']),'Polyline'=>count($tables['Polyline']),
                'Surface'=>count($tables['Surface']),'cad_files'=>$cadFiles], 'warnings'=>$warnings];
    } finally { $zip->close(); }
}

function tn_preview(array $analysis): array {
    return array_intersect_key($analysis,array_flip(['format','project_name','selected_database','schema_version','archive_sha256',
        'other_databases','coordinate_system','counts','points','excluded_points','photos','unconverted_geometry','warnings']));
}

/** Il payload conserva osservazioni originali e provenienza anche dopo la riapertura. */
function tn_project_data(array $a, string $archiveId): array {
    if (!$a['points']) throw new TokNavImportError('Nessun punto attivo da importare.');
    $features=[];
    foreach ($a['points'] as $p) {
        $features[]=['type'=>'point','path'=>[['lat'=>$p['lat'],'lng'=>$p['lng']]],'name'=>$p['name'],'h'=>$p['h'],
            'code'=>$p['code'], 'origine'=>'TokNav','tipo'=>$p['tipo'], 'toknav'=>$p];
    }
    $meta=$a; unset($meta['points'],$meta['source_tables']);
    // Tutte le tabelle sono conservate nel verbale privato di importazione; qui quelle utili alle misure future.
    $meta['survey_tables']=array_intersect_key($a['source_tables'],array_flip(['GPSCoordTable','GPSEpochTable','AntennaTable',
        'BaseStationTable','CorrectTable','StakeoutInfoTable']));
    $meta['archive_id']=$archiveId;
    $meta['height_reference']='non_verificato';
    $meta['source_coordinates_are_snapshot']=true;
    return ['version'=>1,'map'=>['center'=>['lat'=>$a['points'][0]['lat'],'lng'=>$a['points'][0]['lng']],
        'zoom'=>18,'mapTypeId'=>'roadmap'],'features'=>$features,'toknavImport'=>$meta];
}
