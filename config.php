<?php
declare(strict_types=1);

/**
 * Veritabanı bağlantı yapılandırması.
 * Ortam değişkenleri (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS) varsa onları,
 * yoksa yerel varsayılan değerleri kullanır.
 */

const APP_NAME = 'Benle Kal';
const APP_MAX_MESSAGE_LENGTH = 1000;

$dbHost = getenv('DB_HOST') !== false ? getenv('DB_HOST') : 'localhost';
$dbPort = getenv('DB_PORT') !== false ? getenv('DB_PORT') : '3306';
$dbName = getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'gizlikal';
$dbUser = getenv('DB_USER') !== false ? getenv('DB_USER') : 'root';
$dbPass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

try {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbName);
    $db = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    error_log('[BenleKal] Veritabanı bağlantı hatası: ' . $e->getMessage());
    http_response_code(503);
    echo '<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><title>Bağlantı Hatası</title>'
        . '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#09090b;color:#f4f4f5;font-family:system-ui,sans-serif;padding:24px;}'
        . '.box{max-width:420px;background:#111114;border:1px solid rgba(255,255,255,.08);border-radius:14px;padding:28px;}'
        . 'h1{margin:0 0 8px;font-size:1.1rem;}p{margin:0;color:#a1a1aa;font-size:.92rem;line-height:1.5;}</style></head>'
        . '<body><div class="box"><h1>Veritabanına bağlanılamadı</h1>'
        . '<p>Lütfen veritabanı sunucusunun çalıştığından ve <code>config.php</code> ayarlarının doğru olduğundan emin olun.</p>'
        . '</div></body></html>';
    exit;
}