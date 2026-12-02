<?php
declare(strict_types=1);
require dirname(__DIR__).'/lib/toknav-import-service.php';
$sample=$argv[1] ?? ''; $testRoot=$argv[2] ?? sys_get_temp_dir().'/tn-tests-'.bin2hex(random_bytes(6));
if (!is_dir($testRoot)) mkdir($testRoot,0700,true);
$passed=[];
function check(bool $ok, string $label): void { global $passed; if (!$ok) throw new RuntimeException('FAIL: '.$label); $passed[]=$label; }
function rejects(callable $fn, string $label): void {
    try { $fn(); } catch (TokNavImportError $e) { check(true,$label); return; }
    throw new RuntimeException('FAIL, accettato: '.$label);
}
function mutated(string $sample, string $out, ?callable $dbEdit=null, ?callable $zipEdit=null): string {
    $src=new ZipArchive(); $src->open($sample,ZipArchive::RDONLY); $dst=new ZipArchive(); $dst->open($out,ZipArchive::CREATE|ZipArchive::OVERWRITE);
    for ($i=0;$i<$src->numFiles;$i++) {
        $s=$src->statIndex($i); if (str_ends_with($s['name'],'/') || preg_match('/\.jpg$/i',$s['name'])) continue;
        $b=$src->getFromIndex($i);
        if ($s['name']==='CampoSAnna/Data/CampoSAnna.SDA' && $dbEdit) {
            $temp=$out.'.sda'; file_put_contents($temp,$b); $db=new PDO('sqlite:'.$temp); $db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
            $dbEdit($db); $db=null; $b=file_get_contents($temp); unlink($temp);
        }
        $dst->addFromString($s['name'],$b);
    }
    $src->close(); if ($zipEdit) $zipEdit($dst); $dst->close(); return $out;
}
$before=hash_file('sha256',$sample); $a=tn_analyze_zip($sample);
check($a['counts']===['punto_progetto'=>4,'rilievo_GNSS'=>9,'excluded_deleted'=>2,'total_active'=>13],'13 attivi, 4 progetto, 9 GNSS, 2 esclusi');
check($before===hash_file('sha256',$sample),'ZIP originale invariato');
check(count($a['other_databases'])===1 && !in_array('Vaso',array_column($a['points'],'name'),true),'SDA secondario ed eliminati non uniti');
check(count($a['source_tables']['GPSEpochTable'])===11,'11 epoche originali preservate, inclusi eliminati nel verbale');
check($a['points'][0]['gnss_status']==='Fixed' && $a['points'][0]['datetime_utc']==='2026-09-26 14:22:17.000','Fixed e UTC letti da SDA');
check($a['coordinate_system']['epsg']===null && $a['coordinate_system']['scale_factor']===1.0,'nessuna falsa assegnazione UTM/EPSG');
check($a['points'][9]['name']==='Pt10' && $a['points'][9]['h']===0.0 && $a['points'][9]['tipo']==='punto_progetto','quota zero e pointType 2 preservati');
check($a['points'][10]['source_point']['pointType']===3 && $a['points'][10]['tipo']==='punto_progetto','punti derivati tipo 3 non promossi a GNSS');
check($a['unconverted_geometry']['CadEntity']===3,'3 entità CAD censite senza conversione');
check(count($a['observations'][0]['baselines_raw_uninterpreted'])===11,'11 baseline RAW conservate senza deduzione PREGEO');
foreach ($a['observations'] as $o) check(hash('sha256',base64_decode($o['content'],true))===$o['sha256'],'RAW/RW5 lossless: '.$o['path']);
$p=tn_project_data($a,'import-a'); check(strlen(tn_json($p))<1500000,'payload entro limite GeoCAD');
check(count($p['features'])===13 && $p['features'][0]['toknav']['gnss']['baseID']==='24','provenienza e base GNSS nel progetto');
$n=0;
foreach ([
 ['gps orfano',fn($db)=>$db->exec('UPDATE PointTable SET gpsID=999 WHERE ptID=1')],
 ['tipo sconosciuto',fn($db)=>$db->exec('UPDATE PointTable SET pointType=99 WHERE ptID=12')],
 ['schema non supportato',fn($db)=>$db->exec('PRAGMA user_version=17')],
 ['coordinata fuori intervallo',fn($db)=>$db->exec('UPDATE PointTable SET latitude=999 WHERE ptID=12')],
 ['GNSS incoerente',fn($db)=>$db->exec('UPDATE PointTable SET latitude=44.4 WHERE ptID=1')],
 ['tabella obbligatoria assente',fn($db)=>$db->exec('DROP TABLE GPSCoordTable')],
] as [$label,$edit]) {
    $zip=mutated($sample,$testRoot.'/mut'.(++$n).'.zip',$edit); rejects(fn()=>tn_analyze_zip($zip),$label);
}
foreach ([
 ['path traversal',fn($z)=>$z->addFromString('../escape.php','x')],
 ['backslash ZIP',fn($z)=>$z->addFromString('bad\\escape.php','x')],
 ['WAL attivo',fn($z)=>$z->addFromString('CampoSAnna/Data/CampoSAnna.SDA-wal','dirty')],
 ['PSF mancante',fn($z)=>$z->deleteName('CampoSAnna/CampoSAnna.PSF')],
 ['PSF multiplo',fn($z)=>$z->addFromString('Other.PSF','<x/>')],
 ['XML con entità',fn($z)=>$z->addFromString('CampoSAnna/CampoSAnna.CTP','<!DOCTYPE x [<!ENTITY x SYSTEM "file:///etc/passwd">]><HEAD>&x;</HEAD>')],
] as [$label,$edit]) {
    $zip=mutated($sample,$testRoot.'/mut'.(++$n).'.zip',null,$edit); rejects(fn()=>tn_analyze_zip($zip),$label);
}
$zip=mutated($sample,$testRoot.'/entity-delete.zip',fn($db)=>$db->exec('UPDATE EntityTable SET isDeleted=1 WHERE entityID=12'));
check(tn_analyze_zip($zip)['counts']['total_active']===12,'eliminazione EntityTable rispettata');
$db=new PDO('sqlite:'.$testRoot.'/projects.sqlite'); $db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE users(id INTEGER PRIMARY KEY,project_limit INTEGER); CREATE TABLE projects(id INTEGER PRIMARY KEY AUTOINCREMENT,user_id INTEGER,name TEXT,project_data TEXT,created_at TEXT DEFAULT CURRENT_TIMESTAMP,updated_at TEXT DEFAULT CURRENT_TIMESTAMP,UNIQUE(user_id,name)); INSERT INTO users VALUES(1,1),(2,5)');
$s=tn_stage_upload($sample,$testRoot,1,'session-one'); $token=$s['analysis_token'];
rejects(fn()=>tn_commit_stage($db,$testRoot,2,'session-one',$token,'Campo'),'token isolato per proprietario');
rejects(fn()=>tn_commit_stage($db,$testRoot,1,'wrong-session',$token,'Campo'),'token isolato per sessione');
$import=tn_commit_stage($db,$testRoot,1,'session-one',$token,'Campo');
check($import['project']['id']===1 && (int)$db->query('SELECT COUNT(*) FROM projects')->fetchColumn()===1,'creazione nuovo progetto');
$again=tn_commit_stage($db,$testRoot,1,'session-one',$token,'Nome diverso');
check($again['project']['id']===1 && $again['project']['already_imported'],'retry idempotente anche con nome cambiato');
$p['toknavImport']['archive_id']='import-b'; rejects(fn()=>tn_save_new_project($db,1,'Altro',$p),'quota ricontrollata sul server');
$db->exec('UPDATE users SET project_limit=0 WHERE id=1');
rejects(fn()=>tn_save_new_project($db,1,'Campo',$p),'duplicato non sovrascrive');
$saved=json_decode($db->query('SELECT project_data FROM projects WHERE id=1')->fetchColumn(),true);
check($saved['features'][0]['tipo']==='rilievo_GNSS' && $saved['features'][12]['tipo']==='punto_progetto','metadati persistono in salvataggio/lettura');
$stageFile=$testRoot.'/u1/'.$token.'/stage.json'; $meta=json_decode(file_get_contents($stageFile),true); $meta['expires']=0; tn_write($stageFile,$meta);
check(tn_commit_stage($db,$testRoot,1,'session-one',$token,'Campo')['project']['already_imported'],'risposta persa recuperabile dopo commit');
$s=tn_stage_upload($sample,$testRoot,1,'session-one'); $t=$s['analysis_token']; $file=$testRoot.'/u1/'.$t.'/stage.json'; $m=json_decode(file_get_contents($file),true);$m['expires']=0;tn_write($file,$m);
rejects(fn()=>tn_commit_stage($db,$testRoot,1,'session-one',$t,'Scaduto'),'anteprima scaduta non importata');
$oversize=$p; $oversize['large']=str_repeat('x',1500001); rejects(fn()=>tn_save_new_project($db,1,'Troppo',$oversize),'payload oltre limite rifiutato');
file_put_contents($testRoot.'/project.json',tn_json($saved));
$result=['passed'=>count($passed),'checks'=>$passed,'sample_sha256'=>$before];
file_put_contents($testRoot.'/result.json',tn_json($result)); echo tn_json($result).PHP_EOL;
