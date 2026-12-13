<?php
function mode(): string { return getenv('ENV_MODE') === 'CLOUD' ? 'CLOUD' : 'LOCAL'; }
function allowedMime(string $mime): bool { return in_array($mime, ['image/jpeg','image/png','application/pdf','audio/mpeg','audio/wav','audio/x-wav'], true); }
function normalizedMime(string $mime): string { return $mime === 'audio/x-wav' ? 'audio/wav' : $mime; }
function reply(mixed $data, int $status=200): never {
    http_response_code($status); header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR); exit;
}
function requireDemoAccess(): void {
    $secret = getenv('DEMO_PASSWORD');
    if ($secret !== false && $secret !== '' && !hash_equals($secret, (string)($_SERVER['PHP_AUTH_PW'] ?? ''))) {
        header('WWW-Authenticate: Basic realm="Smart Assets"'); reply(['error'=>'Demo authentication required.'],401);
    }
}
function checkedUpload(string $field, bool $imageOnly=false): array {
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) reply(['error'=>'Select a valid file under 10 MB.'],400);
    if ($f['size'] < 1 || $f['size'] > 10*1024*1024) reply(['error'=>'File must be 1 byte to 10 MB.'],413);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!is_string($mime) || !allowedMime($mime) || ($imageOnly && !str_starts_with($mime,'image/'))) reply(['error'=>'Unsupported file type.'],415);
    return [$f,normalizedMime($mime)];
}
function mockVector(string $text,int $dimensions): array {
    $v = array_fill(0,$dimensions,0.0);
    preg_match_all('/[a-z0-9]+/i',$text,$m);
    foreach ($m[0] ?: ['empty'] as $token) { $i=hexdec(substr(hash('sha256',strtolower($token)),0,6)) % $dimensions; $v[$i]+=1; }
    return $v;
}
function vectorString(array $v,int $n): string {
    if (count($v)!==$n) throw new RuntimeException('Unexpected embedding dimension');
    foreach ($v as $x) if (!is_numeric($x) || !is_finite((float)$x)) throw new RuntimeException('Invalid embedding');
    return json_encode(array_map('floatval',$v),JSON_THROW_ON_ERROR);
}
function decodeRows(array $rows): array {
    foreach ($rows as &$row) $row['extracted_metadata'] = $row['extracted_metadata'] ? json_decode($row['extracted_metadata'],true) : null;
    return $rows;
}
