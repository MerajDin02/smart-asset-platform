<?php
require_once __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/../shared/Database.php';
require_once __DIR__.'/../shared/Common.php';
require_once __DIR__.'/../shared/Vertex.php';
requireDemoAccess();
if ($_SERVER['REQUEST_METHOD']!=='POST') reply(['error'=>'POST required'],405);
$q=trim((string)($_POST['q']??'')); $kind=$_POST['kind']??'multi';
$image=isset($_FILES['query_image']) && $_FILES['query_image']['error']!==UPLOAD_ERR_NO_FILE;
if ($q==='' && !$image) reply(['error'=>'Enter text or select an image.'],400);
if (mb_strlen($q)>100) reply(['error'=>'Query must be 100 characters or less.'],400);
if ($image && mode()==='LOCAL') reply(['error'=>'Real image search requires CLOUD mode.'],400);
try {
    if ($image) {
        [$f,$mime]=checkedUpload('query_image',true);
        $kind='multi'; $v=(new Vertex())->multimodal(['image'=>['bytesBase64Encoded'=>base64_encode(file_get_contents($f['tmp_name'])),'mimeType'=>$mime]]);
    } else if ($kind==='text') { $v=mode()==='LOCAL'?mockVector($q,768):(new Vertex())->textEmbedding($q,true); }
    else { $kind='multi'; $v=mode()==='LOCAL'?mockVector($q,1408):(new Vertex())->multimodal(['text'=>$q]); }
    $column=$kind==='text'?'text_embedding':'multimodal_embedding'; $n=$kind==='text'?768:1408;
    $vec=vectorString($v,$n);
    // Separate parameters avoid duplicate native PDO placeholders.
    $sql="SELECT id,filename,mime_type,status,summary,extracted_metadata,error_message,1-($column <=> CAST(:v1 AS vector)) AS similarity FROM assets WHERE status='COMPLETED' AND $column IS NOT NULL ORDER BY $column <=> CAST(:v2 AS vector) LIMIT 10";
    $stmt=Database::connect()->prepare($sql); $stmt->execute(['v1'=>$vec,'v2'=>$vec]); reply(decodeRows($stmt->fetchAll()));
} catch (Throwable $e) { error_log('Search: '.$e->getMessage()); reply(['error'=>'Search failed; inspect application logs'],503); }
