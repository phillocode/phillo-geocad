<?php
declare(strict_types=1);
require_once __DIR__.'/_auth.php';
require_once dirname(__DIR__).'/lib/db.php';
require_once dirname(__DIR__).'/lib/toknav-import-service.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function tn_response(int $status, array $body): never {
    http_response_code($status); echo tn_json($body); exit;
}
if ($_SERVER['REQUEST_METHOD']!=='POST') tn_response(405,['ok'=>false,'error'=>'Metodo non consentito.']);
if (!geocad_csrf_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) tn_response(403,['ok'=>false,'error'=>'Sessione non valida.']);
$configFile=dirname(__DIR__).'/config/toknav-import.php';
$config=is_file($configFile) ? require $configFile : [];
if (!is_array($config) || empty($config['enabled']) || empty($config['core_hooks_verified'])) {
    tn_response(503,['ok'=>false,'error'=>'Importazione non ancora abilitata: completare la verifica sulla copia ufficiale.']);
}
$user=geocad_current_user(); $userId=(int)($user['id'] ?? 0);
if ($userId<1) tn_response(401,['ok'=>false,'error'=>'Autenticazione richiesta.']);
try {
    $root=tn_storage_root($config);
    $action=$_POST['action'] ?? '';
    if ($action==='analyze') {
        $f=$_FILES['archive'] ?? null;
        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) {
            throw new TokNavImportError('Caricamento non riuscito. Scegliere uno ZIP entro 64 MiB e verificare i limiti PHP del server.');
        }
        if (!is_uploaded_file($f['tmp_name']) || strtolower(pathinfo($f['name'],PATHINFO_EXTENSION))!=='zip') throw new TokNavImportError('Selezionare un archivio ZIP.');
        tn_response(200,['ok'=>true]+tn_stage_upload($f['tmp_name'],$root,$userId,session_id()));
    }
    if ($action==='import') {
        if (!geocad_db_ready()) tn_response(503,['ok'=>false,'error'=>'Database GeoCAD non disponibile.']);
        $result=tn_commit_stage(geocad_db(),$root,$userId,session_id(),(string)($_POST['analysis_token'] ?? ''),trim((string)($_POST['name'] ?? '')));
        tn_response(200,['ok'=>true]+$result);
    }
    throw new TokNavImportError('Azione non valida.');
} catch (TokNavImportError $e) {
    tn_response(422,['ok'=>false,'error'=>$e->getMessage()]);
} catch (Throwable $e) {
    error_log('GeoCAD TokNav import: '.get_class($e).' '.$e->getMessage());
    tn_response(500,['ok'=>false,'error'=>'Importazione non completata. Consultare il registro server; nessun progetto esistente viene sovrascritto.']);
}
