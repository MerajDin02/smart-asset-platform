<?php
require_once __DIR__.'/../shared/Common.php';
function check(bool $ok,string $label): void { if (!$ok) { fwrite(STDERR,"FAIL: $label\n"); exit(1); } echo "PASS: $label\n"; }
check(allowedMime('image/png'),'PNG accepted'); check(allowedMime('application/pdf'),'PDF accepted'); check(allowedMime('audio/mpeg'),'MP3 accepted'); check(!allowedMime('application/x-php'),'PHP rejected');
check(count(mockVector('cat',768))===768,'Text vector dimension'); check(count(mockVector('cat',1408))===1408,'Multimodal vector dimension'); check(mockVector('cat',768)===mockVector('cat',768),'Mock repeatability'); check(mockVector('cat',768)!==mockVector('dog',768),'Different tokens');
try { vectorString([1],768); check(false,'Bad vector rejected'); } catch (RuntimeException $e) { check(true,'Bad vector rejected'); }
echo "All helper tests passed.\n";
