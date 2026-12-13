<?php
final class Database {
    public static function connect(): PDO {
        $host = getenv('DB_HOST') ?: 'postgres-db';
        $db = getenv('DB_NAME') ?: 'smart_assets';
        $port = getenv('DB_PORT') ?: '5432';
        $user = getenv('DB_USER') ?: 'admin';
        $pass = getenv('DB_PASS');
        if ($pass === false) throw new RuntimeException('DB_PASS not configured');
        $dsn = str_starts_with($host, '/') ? "pgsql:host=$host;dbname=$db" : "pgsql:host=$host;port=$port;dbname=$db";
        return new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
    }
}
