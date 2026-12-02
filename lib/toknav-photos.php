<?php
declare(strict_types=1);
require_once __DIR__.'/toknav-import-service.php';

/** Solo corrispondenze esplicite ImageTable -> Gis/Images; mai associazioni per prossimità/nome punto. */
function tn_photo_catalog(ZipArchive $zip, array $entries, string $root, array $tables): array {
    $points=[]; $entities=[]; $refs=[]; $used=[];
    foreach ($tables['PointTable'] as $p) $points[(int)$p['ptID']]=$p;
    foreach ($tables['EntityTable'] as $e) $entities[(int)$e['entityID']]=$e;
    foreach ($tables['ImageTable'] ?? [] as $r) {
        $filename=(string)($r['filename'] ?? '');
        // Il campione verifica filename semplice; percorsi diversi restano nel verbale originale.
        if ($filename!=='' && !preg_match('~[/\\\\:\x00-\x1f]~',$filename)) $refs[strtolower($filename)][]=$r;
    }
    $items=[]; $counts=['total'=>0,'active_point'=>0,'deleted_point'=>0,'unlinked'=>0,'unavailable'=>0];
    foreach ($entries as $entry) {
        $path=$entry['name'];
        if (!preg_match('/\.(jpe?g|png|webp|heic|heif|tiff?|bmp|gif)$/i',$path) || !str_starts_with(strtolower($path),strtolower($root))) continue;
        $relations=[];
        if (strcasecmp(dirname($path),rtrim($root,'/').'/Gis/Images')===0 || ($root==='' && strcasecmp(dirname($path),'Gis/Images')===0)) {
            foreach ($refs[strtolower(basename($path))] ?? [] as $r) {
                $used[(string)$r['imageID']]=true;
                $p=$points[(int)($r['ptID'] ?? 0)] ?? null;
                $e=$p ? ($entities[(int)($p['entityID'] ?? 0)] ?? []) : [];
                $relations[]=['image_id'=>$r['imageID'],'point_id'=>$r['ptID'],'point_name'=>$p['name'] ?? null,
                    'status'=>$p ? (((int)$p['isDeleted']!==0 || (int)($e['isDeleted'] ?? 0)!==0) ? 'deleted_point' : 'active_point') : 'missing_point'];
            }
        }
        $status=!$relations ? 'unlinked' : (in_array('active_point',array_column($relations,'status'),true) ? 'active_point' :
            (in_array('deleted_point',array_column($relations,'status'),true) ? 'deleted_point' : 'unlinked'));
        $bytes=tn_read_entry($zip,$entry);
        $info=@getimagesizefromstring($bytes);
        $mime=$info['mime'] ?? null;
        $viewable=$info && in_array($mime,['image/jpeg','image/png','image/webp'],true) &&
            $info[0]>0 && $info[1]>0 && $info[0]<=20000 && $info[1]<=20000 && $info[0]*$info[1]<=40000000;
        $item=['id'=>hash('sha256',$path),'origine'=>'TokNav','path'=>$path,'filename'=>basename($path),'bytes'=>strlen($bytes),
            'sha256'=>hash('sha256',$bytes),'mime'=>$viewable ? $mime : null,'width'=>$info[0] ?? null,'height'=>$info[1] ?? null,
            'viewable'=>(bool)$viewable,'status'=>$status,'relations'=>$relations];
        if (!$viewable) { $item['notice']='Formato non visualizzabile o dimensioni oltre il limite di anteprima; originale conservato nello ZIP.'; $counts['unavailable']++; }
        $items[]=$item; $counts['total']++; $counts[$status]++;
    }
    $unresolved=[];
    foreach ($tables['ImageTable'] ?? [] as $r) if (!isset($used[(string)$r['imageID']])) {
        $unresolved[]=['image_id'=>$r['imageID'],'point_id'=>$r['ptID'],'filename'=>$r['filename'] ?? '',
            'reason'=>!empty($r['image']) ? 'Immagine incorporata SDA: conservata nel verbale, formato da verificare.' : 'File non trovato nel percorso verificato Gis/Images.'];
        $counts['unavailable']++;
    }
    return ['version'=>1,'counts'=>$counts,'items'=>$items,'unresolved_references'=>$unresolved];
}

/** L'archivio deve appartenere all'utente E a un suo progetto ancora esistente. */
function tn_photo_access(PDO $db, string $root, int $userId, string $archive): array {
    if (!preg_match('/^[a-f0-9]{32}$/D',$archive)) throw new TokNavImportError('Galleria non disponibile.');
    $stmt=$db->prepare('SELECT id,name,project_data FROM projects WHERE user_id=?'); $stmt->execute([$userId]);
    $project=null;
    while ($row=$stmt->fetch(PDO::FETCH_ASSOC)) {
        $data=json_decode($row['project_data'],true);
        if (($data['toknavImport']['archive_id'] ?? null)===$archive) { $project=['id'=>(int)$row['id'],'name'=>$row['name']]; break; }
    }
    if (!$project) throw new TokNavImportError('Galleria non disponibile per questo account.');
    $dir=tn_stage_directory(tn_user_storage($root,$userId),$archive);
    $receipt=json_decode((string)@file_get_contents($dir.'/receipt.json'),true);
    if ((int)($receipt['owner'] ?? 0)!==$userId) throw new TokNavImportError('Archivio non importato.');
    if (!is_file($dir.'/original.zip') || is_link($dir.'/original.zip') || !hash_equals((string)$receipt['archive_sha256'],hash_file('sha256',$dir.'/original.zip'))) throw new RuntimeException('Archivio originale non integro.');
    $lock=fopen($dir.'/lock','c');
    if (!$lock || !flock($lock,LOCK_EX)) throw new RuntimeException('Archivio occupato.');
    try {
        $a=json_decode((string)file_get_contents($dir.'/analysis.json'),true,512,JSON_THROW_ON_ERROR);
        // Consente di aprire la galleria anche per progetti importati prima di questa funzione.
        if (!isset($a['photos'])) { $a=tn_analyze_zip($dir.'/original.zip'); tn_write($dir.'/analysis.json',$a); }
    } finally { flock($lock,LOCK_UN); fclose($lock); }
    return ['project'=>$project,'photos'=>$a['photos'],'dir'=>$dir];
}

function tn_photo_original(array $access, string $id): array {
    $photo=null;
    foreach ($access['photos']['items'] as $item) if (hash_equals($item['id'],$id)) { $photo=$item; break; }
    if (!$photo || !$photo['viewable']) throw new TokNavImportError('Fotografia non disponibile.');
    $zip=new ZipArchive();
    if ($zip->open($access['dir'].'/original.zip',ZipArchive::RDONLY)!==true) throw new RuntimeException('Archivio non leggibile.');
    try {
        $s=$zip->statName($photo['path']);
        if (!$s) throw new RuntimeException('Fotografia assente.');
        $bytes=tn_read_entry($zip,['name'=>$photo['path'],'size'=>$s['size'],'crc'=>$s['crc']]);
        if (!hash_equals($photo['sha256'],hash('sha256',$bytes))) throw new RuntimeException('Fotografia non integra.');
        return [$photo,$bytes];
    } finally { $zip->close(); }
}

function tn_photo_thumbnail(array $access, array $photo, string $bytes): ?string {
    if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) return null;
    $cache=$access['dir'].'/thumb-'.$photo['sha256'].'.jpg';
    if (is_file($cache) && !is_link($cache)) return file_get_contents($cache);
    $image=@imagecreatefromstring($bytes);
    if (!$image) return null;
    try {
        $scale=min(1,480/max(imagesx($image),imagesy($image)));
        $thumb=imagecreatetruecolor(max(1,(int)round(imagesx($image)*$scale)),max(1,(int)round(imagesy($image)*$scale)));
        if (!$thumb) return null;
        try {
            imagefill($thumb,0,0,imagecolorallocate($thumb,255,255,255));
            imagecopyresampled($thumb,$image,0,0,0,0,imagesx($thumb),imagesy($thumb),imagesx($image),imagesy($image));
            ob_start(); imagejpeg($thumb,null,78); $result=ob_get_clean();
            if (!is_string($result) || $result==='') return null;
            // Scrittura atomica, nomi deterministici da SHA; mai percorsi provenienti dallo ZIP.
            $tmp=$cache.'.'.bin2hex(random_bytes(6));
            if (file_put_contents($tmp,$result,LOCK_EX)===strlen($result)) { @chmod($tmp,0600); if (!@rename($tmp,$cache)) @unlink($tmp); }
            else @unlink($tmp);
            return $result;
        } finally { imagedestroy($thumb); }
    } finally { imagedestroy($image); }
}
