<?php
require_once __DIR__.'/../shared/Database.php';
require_once __DIR__.'/../AssetProcessor.php';
if ($_SERVER['REQUEST_METHOD']!=='POST' || mode()!=='CLOUD') reply(['error'=>'Not available'],405);
try {
    $envelope=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);
    $msg=$envelope['message']??[];
    $raw=base64_decode($msg['data']??'',true);
    $event=json_decode($raw?:'{}',true,512,JSON_THROW_ON_ERROR);
    $bucket=$event['bucket']??''; $name=$event['name']??'';
    if ($bucket!==getenv('GCS_BUCKET_NAME') || $name==='' || (($msg['attributes']['eventType']??'OBJECT_FINALIZE')!=='OBJECT_FINALIZE')) reply(['ignored'=>true]);
} catch (Throwable $e) { reply(['error'=>'Malformed event'],200); }
try {
    $pdo=Database::connect(); $stmt=$pdo->prepare('SELECT id FROM assets WHERE storage_uri=:uri');
    $stmt->execute(['uri'=>"gs://$bucket/$name"]); $id=$stmt->fetchColumn();
    if (!$id) reply(['ignored'=>true]);
    $done=(new AssetProcessor($pdo))->processAsset($id);
    reply(['acknowledged'=>$done],$done?200:503);
} catch (Throwable $e) { error_log('Worker: '.$e->getMessage()); reply(['error'=>'Retry later'],503); }
