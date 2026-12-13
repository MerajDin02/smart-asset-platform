<?php
require_once __DIR__.'/../shared/Database.php';
require_once __DIR__.'/../shared/Common.php';
requireDemoAccess();
try { reply(decodeRows(Database::connect()->query('SELECT id,filename,mime_type,status,summary,extracted_metadata,error_message,created_at FROM assets ORDER BY created_at DESC LIMIT 50')->fetchAll())); }
catch (Throwable $e) { error_log($e->getMessage()); reply(['error'=>'Could not load assets'],500); }
