<?php
require_once __DIR__.'/shared/Database.php';
require_once __DIR__.'/AssetProcessor.php';
echo "Starting local AI worker poller...\n";
while (true) {
    try {
        $pdo=Database::connect();
        $id=$pdo->query("SELECT id FROM assets WHERE status='PENDING' OR (status='PROCESSING' AND processing_started_at<now()-interval '10 minutes') ORDER BY created_at LIMIT 1")->fetchColumn();
        if ($id) (new AssetProcessor($pdo))->processAsset($id); else sleep(2);
    } catch (Throwable $e) { error_log('Poller: '.$e->getMessage()); sleep(3); }
}
