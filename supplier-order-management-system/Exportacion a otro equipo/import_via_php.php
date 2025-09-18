<?php
// Simple SQL importer using PDO (no external mysql client). Auto-crea la DB si no existe.
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
ini_set('display_errors', '1');

function read_env($path){ if (file_exists($path)) { foreach (file($path, FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $line){ $t=trim($line); if($t===''||$t[0]==='#') continue; [$k,$v]=array_map('trim', array_pad(explode('=', $line, 2),2,'')); if($k!==''){ $v=trim($v, " \t\n\r\0\x0B\"'" ); putenv("$k=$v"); $_ENV[$k]=$v; } } } }
read_env(__DIR__.'/.env');

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$db   = getenv('DB_DATABASE') ?: '';
$user = getenv('DB_USERNAME') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';
$charset = getenv('DB_CHARSET') ?: 'utf8mb4';

function pdo_connect_no_db($host,$port,$user,$pass,$charset){
  $dsn = "mysql:host={$host};port={$port};charset={$charset}";
  return new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
}
function pdo_connect_db($host,$port,$db,$user,$pass,$charset){
  $dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";
  return new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
}

try {
  try { $pdo = pdo_connect_db($host,$port,$db,$user,$pass,$charset); }
  catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Unknown database') !== false || $e->getCode() == '1049') {
      $pdo0 = pdo_connect_no_db($host,$port,$user,$pass,$charset);
      $dbq = str_replace('`','',$db);
      $pdo0->exec("CREATE DATABASE IF NOT EXISTS `{$dbq}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
      $pdo = pdo_connect_db($host,$port,$db,$user,$pass,$charset);
    } else { throw $e; }
  }
} catch (Throwable $e) {
  fwrite(STDERR, "DB error: ".$e->getMessage()."\n");
  exit(2);
}

$sqlFile = __DIR__ . '/database/dump.sql';
if (!file_exists($sqlFile)) { $sqlFile = __DIR__ . '/database/schema.sql'; }
if (!file_exists($sqlFile)) { fwrite(STDERR, "No se encontró dump.sql ni schema.sql\n"); exit(3); }

echo "Importando: $sqlFile\n";
$fh = fopen($sqlFile, 'r');
$buffer = '';
while (!feof($fh)) {
  $line = fgets($fh);
  if ($line === false) break;
  $trim = trim($line);
  if ($trim === '' || strpos($trim, '--') === 0) continue;
  if (strpos($trim, '/*') === 0) {
    if (substr($trim, -2) === '*/') continue;
    while (!feof($fh)) { $l = fgets($fh); if ($l !== false && strpos(trim($l), '*/') !== false) break; }
    continue;
  }
  if (stripos($trim, 'DELIMITER ') === 0) continue;
  if (preg_match('/^\\s*!\\d+.*$/', $trim)) continue;

  $buffer .= $line;
  if (substr(rtrim($line), -1) === ';') {
    $stmt = trim($buffer);
    $buffer = '';
    if ($stmt !== '') {
      try { $pdo->exec($stmt); }
      catch (Throwable $e) { fwrite(STDERR, "WARN: ".$e->getMessage()."\n"); }
    }
  }
}
$stmt = trim($buffer);
if ($stmt !== '') { try { $pdo->exec($stmt); } catch (Throwable $e) { fwrite(STDERR, "WARN: ".$e->getMessage()."\n"); } }

echo "Importación finalizada.\n";
