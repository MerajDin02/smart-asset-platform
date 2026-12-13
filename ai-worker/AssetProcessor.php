<?php
require_once __DIR__.'/vendor/autoload.php';
require_once __DIR__.'/shared/Common.php';
require_once __DIR__.'/shared/Vertex.php';
final class AssetProcessor {
    public function __construct(private PDO $pdo) {}
    public function processAsset(string $id): bool {
        // Atomic claim; a stale claim can be recovered after ten minutes.
        $claim=$this->pdo->prepare("UPDATE assets SET status='PROCESSING',processing_started_at=now(),error_message=NULL WHERE id=:id AND (status='PENDING' OR (status='PROCESSING' AND processing_started_at<now()-interval '10 minutes')) RETURNING *");
        $claim->execute(['id'=>$id]); $a=$claim->fetch();
        if (!$a) {
            $s=$this->pdo->prepare('SELECT status FROM assets WHERE id=:id'); $s->execute(['id'=>$id]);
            return $s->fetchColumn()!=='PROCESSING';
        }
        error_log("Processing asset $id");
        try {
            if (!allowedMime($a['mime_type'])) throw new RuntimeException('Unsupported MIME');
            if (mode()==='LOCAL') {
                if (!is_file($a['storage_uri'])) throw new RuntimeException('Local file missing');
                sleep(4); // Make asynchronous status visible for the demonstration.
                $meta=['summary'=>'SIMULATED local summary for '.$a['filename'],'tags'=>['local-test','simulated'],'mode'=>'MOCK'];
                $text=mockVector($a['filename'],768); $multi=mockVector($a['filename'],1408);
            } else {
                $v=new Vertex(); $meta=$v->analyze($a['storage_uri'],$a['mime_type']); $meta['mode']='VERTEX_AI';
                $text=$v->textEmbedding($meta['summary'].' '.json_encode($meta));
                $multi=$v->multimodal(str_starts_with($a['mime_type'],'image/') ? ['image'=>['gcsUri'=>$a['storage_uri'],'mimeType'=>$a['mime_type']]] : ['text'=>$meta['summary']]);
            }
            $s=$this->pdo->prepare("UPDATE assets SET status='COMPLETED',summary=:summary,extracted_metadata=CAST(:meta AS jsonb),text_embedding=CAST(:text AS vector),multimodal_embedding=CAST(:multi AS vector),processing_started_at=NULL WHERE id=:id");
            $s->execute(['summary'=>$meta['summary'],'meta'=>json_encode($meta,JSON_THROW_ON_ERROR),'text'=>vectorString($text,768),'multi'=>vectorString($multi,1408),'id'=>$id]);
            error_log("Completed asset $id"); return true;
        } catch (RetryableAiException $e) {
            $s=$this->pdo->prepare("UPDATE assets SET status='PENDING',processing_started_at=NULL,error_message='Temporary AI failure; retry queued' WHERE id=:id"); $s->execute(['id'=>$id]); error_log($e->getMessage()); return false;
        } catch (Throwable $e) {
            if ($e instanceof PDOException) throw $e;
            $s=$this->pdo->prepare("UPDATE assets SET status='FAILED',processing_started_at=NULL,error_message=:err WHERE id=:id");
            $s->execute(['err'=>mode()==='LOCAL'?$e->getMessage():'Processing failed; inspect worker logs','id'=>$id]);
            error_log("Failed asset $id: ".$e->getMessage()); return true;
        }
    }
}
