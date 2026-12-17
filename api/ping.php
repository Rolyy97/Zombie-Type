<?php
// Zombie Type daily player counter. POST {id} once a day per device when a run starts.
// Stores only the day and a hash of the device's random id: no name, no IP.
// The daily counts are read on the server by .github/workflows/player-stats.yml.
define('ZT', 1);
$cfg = require __DIR__ . '/config.php';

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$ok = preg_match('~^https://([a-z0-9-]+\.)*(itch\.zone|itch\.io)$~i', $origin)
   || (!empty($cfg['dev']) && preg_match('~^http://(localhost|127\.0\.0\.1)(:\d+)?$~', $origin))
   || ($origin !== '' && in_array($origin, $cfg['origins'] ?? [], true));
$same = ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'same-origin';
if (!$ok && !$same) { http_response_code(404); exit; }

if ($origin !== '') header('Access-Control-Allow-Origin: ' . $origin);
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Vary: Origin');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }

$in = json_decode(file_get_contents('php://input', false, null, 0, 500), true);
$id = is_array($in) ? (string)($in['id'] ?? '') : '';
if (!preg_match('/^[a-z0-9]{16,40}$/', $id)) { http_response_code(400); exit; }
$src = preg_match('~itch\.(zone|io)$~i', $origin) ? 'itch' : 'web';

try {
  $db = new PDO("mysql:host={$cfg['host']};dbname={$cfg['db']};charset=utf8mb4", $cfg['user'], $cfg['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
  $db->exec("CREATE TABLE IF NOT EXISTS zt_plays (
    day DATE NOT NULL, pid CHAR(64) NOT NULL, src VARCHAR(8) NOT NULL, runs INT NOT NULL DEFAULT 1,
    PRIMARY KEY (day, pid)) DEFAULT CHARSET=utf8mb4");
  $db->prepare('INSERT INTO zt_plays (day, pid, src) VALUES (CURDATE(), ?, ?) ON DUPLICATE KEY UPDATE runs = LEAST(runs + 1, 1000)')
    ->execute([hash('sha256', $id . $cfg['salt']), $src]);
} catch (Exception $e) { http_response_code(500); exit; }
http_response_code(204);
