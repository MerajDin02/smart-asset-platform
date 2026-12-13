<?php
require_once __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/../shared/Database.php';
require_once __DIR__.'/../shared/Common.php';
use Google\Cloud\Storage\StorageClient;
requireDemoAccess();
if ($_SERVER['REQUEST_METHOD']!=='POST') reply(['error'=>'POST required'],405);
[$f,$mime]=checkedUpload('asset');
$name=mb_substr(basename(str_replace('\\','/',$f['name'])),0,200);
$object=bin2hex(random_bytes(16));
$uri=mode()==='CLOUD'?'gs://'.getenv('GCS_BUCKET_NAME').'/'.$object:'/var/www/html/storage/uploads/'.$object;
try {
    $pdo=Database::connect();
    $s=$pdo->prepare('INSERT INTO assets(filename,mime_type,storage_uri) VALUES (:name,:mime,:uri) RETURNING id');
    if (mode()==='LOCAL' && !move_uploaded_file($f['tmp_name'],$uri)) throw new RuntimeException('Cannot save upload');
    $s->execute(['name'=>$name,'mime'=>$mime,'uri'=>$uri]); $id=$s->fetchColumn();
    if (mode()==='CLOUD') {
        $storage=new StorageClient(['projectId'=>getenv('GCP_PROJECT_ID')]);
        $storage->bucket(getenv('GCS_BUCKET_NAME'))->upload(fopen($f['tmp_name'],'rb'),['name'=>$object,'metadata'=>['contentType'=>$mime]]);
    }
    reply(['id'=>$id,'status'=>'PENDING'],202);
} catch (Throwable $e) {
    if (isset($pdo,$id)) { $s=$pdo->prepare("UPDATE assets SET status='FAILED',error_message='Upload failed' WHERE id=:id AND status='PENDING'"); $s->execute(['id'=>$id]); }
    error_log('Upload: '.$e->getMessage()); reply(['error'=>'Upload failed; inspect application logs'],500);
}
