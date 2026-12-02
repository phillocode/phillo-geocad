<?php
declare(strict_types=1);
require_once __DIR__.'/_auth.php';
require_once dirname(__DIR__).'/lib/db.php';
require_once dirname(__DIR__).'/lib/toknav-photos.php';
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('Cross-Origin-Resource-Policy: same-origin');
header('Content-Security-Policy: default-src \'none\'; sandbox');
header('Referrer-Policy: no-referrer');
function tn_ph_response(int $status,array $body): never {
    http_response_code($status); header('Content-Type: application/json; charset=utf-8'); echo tn_json($body); exit;
}
if ($_SERVER['REQUEST_METHOD']!=='GET') tn_ph_response(405,['ok'=>false,'error'=>'Metodo non consentito.']);
try {
    $cfgFile=dirname(__DIR__).'/config/toknav-import.php'; $cfg=is_file($cfgFile) ? require $cfgFile : [];
    if (empty($cfg['enabled']) || empty($cfg['core_hooks_verified'])) tn_ph_response(503,['ok'=>false,'error'=>'Galleria non abilitata.']);
    $userId=(int)(geocad_current_user()['id'] ?? 0);
    if ($userId<1) tn_ph_response(401,['ok'=>false,'error'=>'Autenticazione richiesta.']);
    $db=geocad_db();
    if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
    $archive=$_GET['archive'] ?? ''; $id=$_GET['photo'] ?? '';
    if (!is_string($archive) || !is_string($id)) throw new TokNavImportError('Richiesta galleria non valida.');
    $access=tn_photo_access($db,tn_storage_root($cfg),$userId,$archive);
    if ($id==='') {
        tn_ph_response(200,['ok'=>true,'project'=>$access['project'],'photos'=>$access['photos'],
            'thumbnails_available'=>function_exists('imagecreatefromstring') && function_exists('imagejpeg')]);
    }
    if (!preg_match('/^[a-f0-9]{64}$/D',$id)) throw new TokNavImportError('Fotografia non disponibile.');
    [$photo,$bytes]=tn_photo_original($access,$id);
    $thumbnail=($_GET['size'] ?? '')==='thumb';
    if ($thumbnail) {
        $bytes=tn_photo_thumbnail($access,$photo,$bytes);
        if ($bytes===null) tn_ph_response(409,['ok'=>false,'error'=>'Miniatura non disponibile: aprire l’originale.']);
    }
    header('Content-Type: '.($thumbnail ? 'image/jpeg' : $photo['mime']));
    $filename=$thumbnail ? 'miniatura.jpg' : $photo['filename'];
    header('Content-Disposition: '.(isset($_GET['download']) ? 'attachment' : 'inline').'; filename="foto"; filename*=UTF-8\'\''.rawurlencode($filename));
    header('Content-Length: '.strlen($bytes));
    echo $bytes;
} catch (TokNavImportError $e) { tn_ph_response(404,['ok'=>false,'error'=>$e->getMessage()]); }
catch (Throwable $e) { error_log('GeoCAD TokNav photos: '.$e->getMessage()); tn_ph_response(500,['ok'=>false,'error'=>'Galleria non disponibile. Consultare il registro server.']); }
