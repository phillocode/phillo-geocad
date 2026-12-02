<?php
declare(strict_types=1);
require dirname(__DIR__).'/lib/toknav-photos.php';
$sample=$argv[1]; $root=$argv[2]; if (!is_dir($root)) mkdir($root,0700,true);
$checks=[];
function pc(bool $v,string $s): void { global $checks; if (!$v) throw new RuntimeException('FAIL '.$s); $checks[]=$s; }
function denied(callable $fn,string $s): void { try { $fn(); } catch (TokNavImportError $e) { pc(true,$s); return; } throw new RuntimeException('FAIL '.$s); }
$a=tn_analyze_zip($sample); $c=$a['photos'];
pc($c['counts']===['total'=>3,'active_point'=>0,'deleted_point'=>2,'unlinked'=>1,'unavailable'=>0],'3 foto reali: 2 su punti eliminati e 1 senza collegamento');
pc(array_column($c['items'][0]['relations'],'point_name')===['Vaso'] && array_column($c['items'][2]['relations'],'point_name')===['Plinto'],'riferimenti ImageTable preservati senza associazioni inventate');
pc(count($a['points'])===13 && count($c['unresolved_references'])===0,'foto non ripristinano punti eliminati');
pc(count($a['source_tables']['ImageTable'])===2,'ImageTable conservata nel verbale privato');
$zip=new ZipArchive(); $zip->open($sample,ZipArchive::RDONLY); $tables=$a['source_tables'];
foreach ($tables['PointTable'] as &$row) if ((int)$row['ptID']===10) $row['isDeleted']=0; unset($row);
foreach ($tables['EntityTable'] as &$row) if ((int)$row['entityID']===10) $row['isDeleted']=0; unset($row);
$catalog=tn_photo_catalog($zip,array_column($a['inventory'],null,'name'),'CampoSAnna/',$tables); $zip->close();
pc($catalog['counts']['active_point']===1 && $catalog['counts']['deleted_point']===1,'collegamenti a punti attivi riconosciuti separatamente');
$fake=$root.'/unsupported-image.zip'; copy($sample,$fake); $z=new ZipArchive(); $z->open($fake); $z->addFromString('CampoSAnna/Gis/Images/falsa.jpg','<svg onload="alert(1)"></svg>'); $z->close();
$fakeAnalysis=tn_analyze_zip($fake);
pc($fakeAnalysis['photos']['counts']['unavailable']===1 && $fakeAnalysis['photos']['items'][3]['viewable']===false,'estensione JPG con contenuto diverso non servita come immagine');
$db=new PDO('sqlite:'.$root.'/db.sqlite'); $db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE users(id INTEGER PRIMARY KEY,project_limit INTEGER); CREATE TABLE projects(id INTEGER PRIMARY KEY AUTOINCREMENT,user_id INTEGER,name TEXT,project_data TEXT); INSERT INTO users VALUES(1,0),(2,0)');
$s=tn_stage_upload($sample,$root,1,'photo-session');
$p=tn_commit_stage($db,$root,1,'photo-session',$s['analysis_token'],'Foto campione');
$token=$s['analysis_token']; $access=tn_photo_access($db,$root,1,$token);
pc($access['photos']['counts']['total']===3,'galleria accessibile dopo importazione');
denied(fn()=>tn_photo_access($db,$root,2,$token),'accesso da altro account negato');
denied(fn()=>tn_photo_access($db,$root,1,'../original.zip'),'percorso arbitrario negato');
denied(fn()=>tn_photo_original($access,str_repeat('0',64)),'ID fotografia inesistente negato');
foreach ($access['photos']['items'] as $item) {
    [$photo,$bytes]=tn_photo_original($access,$item['id']);
    pc(hash('sha256',$bytes)===$item['sha256'] && strlen($bytes)===$item['bytes'],'originale esatto: '.$item['filename']);
    $thumb=tn_photo_thumbnail($access,$photo,$bytes);
    if (function_exists('imagecreatefromstring')) {
        $info=getimagesizefromstring($thumb);
        pc($info['mime']==='image/jpeg' && max($info[0],$info[1])<=480 && strlen($thumb)<100000,'miniatura leggera: '.$item['filename']);
        pc($thumb===tn_photo_thumbnail($access,$photo,$bytes),'cache miniatura identica: '.$item['filename']);
    } else pc($thumb===null,'senza GD disponibile apertura originale: '.$item['filename']);
}
$legacy=$a; unset($legacy['photos']); tn_write($access['dir'].'/analysis.json',$legacy);
pc(tn_photo_access($db,$root,1,$token)['photos']['counts']['total']===3,'vecchie importazioni aggiornate senza reimportare o modificare progetti');
$db->exec('DELETE FROM projects');
denied(fn()=>tn_photo_access($db,$root,1,$token),'progetto rimosso: galleria non accessibile');
$r=['passed'=>count($checks),'gd'=>function_exists('imagecreatefromstring'),'checks'=>$checks,'photos'=>$c];
file_put_contents($root.'/result.json',tn_json($r)); echo tn_json($r).PHP_EOL;
