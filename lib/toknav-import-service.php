<?php
declare(strict_types=1);
require_once __DIR__.'/toknav-import.php';

/** Storage assoluto e privato, esterno alla document root. */
function tn_storage_root(array $config): string {
    $path=$config['storage_dir'] ?? '';
    if (!is_string($path) || !preg_match('~^(/|[A-Za-z]:[\\\\/])~',$path)) throw new RuntimeException('Configurare storage_dir assoluta.');
    if (!is_dir($path) && !mkdir($path,0700,true) && !is_dir($path)) throw new RuntimeException('Storage TokNav non disponibile.');
    $real=realpath($path); $doc=realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if (!$real || is_link($path) || ($doc && (strcasecmp($real,$doc)===0 || str_starts_with(strtolower(str_replace('\\','/',$real)).'/',strtolower(str_replace('\\','/',$doc)).'/')))) {
        throw new RuntimeException('Lo storage TokNav deve essere esterno alla document root.');
    }
    return $real;
}

function tn_user_storage(string $root, int $userId): string {
    if ($userId<1) throw new RuntimeException('Utente non disponibile.');
    $path=$root.'/u'.$userId;
    if (!is_dir($path) && !mkdir($path,0700) && !is_dir($path)) throw new RuntimeException('Storage utente non disponibile.');
    if (is_link($path)) throw new RuntimeException('Storage utente non valido.');
    return $path;
}

function tn_write(string $file, array $data): void {
    $bytes=tn_json($data); $temp=$file.'.new';
    if (file_put_contents($temp,$bytes,LOCK_EX)!==strlen($bytes) || !rename($temp,$file)) throw new RuntimeException('Salvataggio verbale TokNav fallito.');
    @chmod($file,0600);
}

function tn_stage_directory(string $userDir, string $token): string {
    if (!preg_match('/^[a-f0-9]{32}$/D',$token)) throw new TokNavImportError('Analisi non valida.');
    $dir=$userDir.'/'.$token;
    if (!is_dir($dir) || is_link($dir)) throw new TokNavImportError('Analisi non disponibile.');
    return $dir;
}

function tn_cleanup(string $userDir, int $now): int {
    $pending=0;
    foreach (glob($userDir.'/*',GLOB_ONLYDIR) ?: [] as $dir) {
        if (is_link($dir) || !preg_match('/^[a-f0-9]{32}$/D',basename($dir))) continue;
        if (is_file($dir.'/keep') || is_file($dir.'/receipt.json')) continue;
        $created=filemtime($dir);
        if ($created!==false && $created<$now-1800) {
            $lock=fopen($dir.'/lock','c');
            if ($lock && flock($lock,LOCK_EX|LOCK_NB)) {
                foreach (['original.zip','analysis.json','stage.json','analysis.json.new','stage.json.new'] as $name) {
                    if (is_file($dir.'/'.$name) && !is_link($dir.'/'.$name)) unlink($dir.'/'.$name);
                }
                flock($lock,LOCK_UN); fclose($lock);
                @unlink($dir.'/lock'); @rmdir($dir);
            } elseif ($lock) fclose($lock);
        } else $pending++;
    }
    return $pending;
}

function tn_stage_upload(string $uploadedFile, string $root, int $userId, string $sessionId): array {
    $userDir=tn_user_storage($root,$userId);
    $guard=fopen($userDir.'/upload.lock','c');
    if (!$guard || !flock($guard,LOCK_EX)) throw new RuntimeException('Importazione occupata.');
    $dir=null;
    try {
        if (tn_cleanup($userDir,time())>=3) throw new TokNavImportError('Sono già presenti tre analisi. Attendere la scadenza o importarle.');
        $token=bin2hex(random_bytes(16)); $dir=$userDir.'/'.$token;
        if (!mkdir($dir,0700)) throw new RuntimeException('Creazione analisi fallita.');
        if (!copy($uploadedFile,$dir.'/original.zip')) throw new RuntimeException('Copia ZIP fallita.');
        @chmod($dir.'/original.zip',0600);
        $a=tn_analyze_zip($dir.'/original.zip');
        // Verifica il limite reale del progetto prima di consentire l'importazione.
        if (strlen(tn_json(tn_project_data($a,$token)))>1500000) throw new TokNavImportError('Metadati oltre il limite GeoCAD di 1.500.000 byte. Nessun dato eliminato automaticamente.');
        tn_write($dir.'/analysis.json',$a);
        tn_write($dir.'/stage.json',['owner'=>$userId,'session'=>hash('sha256',$sessionId),'created'=>time(),'expires'=>time()+1800]);
        return ['analysis_token'=>$token,'expires_in'=>1800,'preview'=>tn_preview($a)];
    } catch (Throwable $e) {
        if ($dir) {
            foreach (['original.zip','analysis.json','stage.json','analysis.json.new','stage.json.new'] as $name) @unlink($dir.'/'.$name);
            @rmdir($dir);
        }
        throw $e;
    } finally { flock($guard,LOCK_UN); fclose($guard); }
}

/** Solo INSERT; mai UPDATE di un progetto esistente. Lock utente e quota nella stessa transazione. */
function tn_save_new_project(PDO $db, int $userId, string $name, array $data): array {
    $encoded=tn_json($data);
    if ($name==='' || mb_strlen($name)>120) throw new TokNavImportError('Il nome deve contenere da 1 a 120 caratteri.');
    if (strlen($encoded)>1500000) throw new TokNavImportError('Progetto oltre il limite di 1.500.000 byte.');
    $driver=$db->getAttribute(PDO::ATTR_DRIVER_NAME);
    if (!in_array($driver,['mysql','sqlite'],true)) throw new RuntimeException('Database GeoCAD non supportato.');
    $db->beginTransaction();
    try {
        // SQLite viene usato esclusivamente nel collaudo locale; su hosting MySQL blocca la riga utente.
        $lock=$db->prepare('SELECT project_limit FROM users WHERE id=?'.($driver==='mysql'?' FOR UPDATE':''));
        $lock->execute([$userId]); $limit=$lock->fetchColumn();
        if ($limit===false) throw new RuntimeException('Utente non disponibile.');
        $existing=$db->prepare('SELECT id,name,project_data FROM projects WHERE user_id=? AND name=?');
        $existing->execute([$userId,$name]);
        $row=$existing->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $prior=json_decode($row['project_data'],true);
            if (($prior['toknavImport']['archive_id'] ?? null)===($data['toknavImport']['archive_id'] ?? '')) {
                $db->commit(); return ['id'=>(int)$row['id'],'name'=>$row['name'],'already_imported'=>true];
            }
            throw new TokNavImportError('Esiste già un progetto con questo nome. Scegliere un nome diverso.');
        }
        // Retry con un altro nome dopo perdita della risposta: stessa importazione, stesso progetto.
        $same=$db->prepare('SELECT id,name,project_data FROM projects WHERE user_id=?');
        $same->execute([$userId]);
        foreach ($same->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $prior=json_decode($p['project_data'],true);
            if (($prior['toknavImport']['archive_id'] ?? null)===$data['toknavImport']['archive_id']) {
                $db->commit(); return ['id'=>(int)$p['id'],'name'=>$p['name'],'already_imported'=>true];
            }
        }
        $count=$db->prepare('SELECT COUNT(*) FROM projects WHERE user_id=?'); $count->execute([$userId]);
        if ((int)$limit>0 && (int)$count->fetchColumn()>=(int)$limit) throw new TokNavImportError('Limite progetti raggiunto.');
        $insert=$db->prepare('INSERT INTO projects(user_id,name,project_data) VALUES(?,?,?)');
        $insert->execute([$userId,$name,$encoded]);
        $id=(int)$db->lastInsertId(); $db->commit();
        return ['id'=>$id,'name'=>$name,'already_imported'=>false];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

function tn_commit_stage(PDO $db, string $root, int $userId, string $sessionId, string $token, string $name): array {
    $dir=tn_stage_directory(tn_user_storage($root,$userId),$token);
    $lock=fopen($dir.'/lock','c');
    if (!$lock || !flock($lock,LOCK_EX)) throw new RuntimeException('Importazione occupata.');
    try {
        $meta=json_decode((string)file_get_contents($dir.'/stage.json'),true,512,JSON_THROW_ON_ERROR);
        if ((int)$meta['owner']!==$userId || !hash_equals($meta['session'],hash('sha256',$sessionId))) throw new TokNavImportError('Analisi non appartenente alla sessione corrente.');
        if ((int)$meta['expires']<time() && !is_file($dir.'/keep')) throw new TokNavImportError('Analisi scaduta: selezionare e analizzare nuovamente lo ZIP.');
        $a=json_decode((string)file_get_contents($dir.'/analysis.json'),true,512,JSON_THROW_ON_ERROR);
        if (!hash_equals($a['archive_sha256'],hash_file('sha256',$dir.'/original.zip'))) throw new RuntimeException('Copia originale non integra.');
        $data=tn_project_data($a,$token);
        // Un arresto dopo il commit non deve eliminare l'archivio. I keep senza ricevuta vanno riconciliati, non rimossi automaticamente.
        if (file_put_contents($dir.'/keep','pending')===false) throw new RuntimeException('Impossibile proteggere l’archivio originale.');
        try { $project=tn_save_new_project($db,$userId,$name,$data); }
        catch (Throwable $e) { @unlink($dir.'/keep'); throw $e; }
        tn_write($dir.'/receipt.json',['project'=>$project,'owner'=>$userId,'archive_sha256'=>$a['archive_sha256'],'imported_at'=>gmdate('c')]);
        return ['project'=>$project,'data'=>$data];
    } finally { flock($lock,LOCK_UN); fclose($lock); }
}
