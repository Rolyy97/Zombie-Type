<?php
// Zombie Type online scoreboard. GET ?lvl=1..3 -> top 10, POST {name,score,wave,lvl} -> save.
// Anyone not calling from the game (itch.io) gets a plain 404, so the address shows nothing.
define('ZT', 1);
$cfg = require __DIR__ . '/config.php';

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$ok = preg_match('~^https://([a-z0-9-]+\.)*(itch\.zone|itch\.io)$~i', $origin)
   || (!empty($cfg['dev']) && preg_match('~^http://(localhost|127\.0\.0\.1)(:\d+)?$~', $origin))
   || ($origin !== '' && in_array($origin, $cfg['origins'] ?? [], true));
// the self-hosted game calls from its own domain: browsers send no Origin on same-origin GET
$same = $origin === '' && ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'same-origin';
if (!$ok && !$same) { http_response_code(404); exit; }

if ($origin !== '') header('Access-Control-Allow-Origin: ' . $origin);
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Vary: Origin');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

function bad_name($name) { // rude names stay off the public board; the game checks the same list before saving
  $n = strtr(mb_strtolower($name, 'UTF-8'), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ö' => 'o', 'ő' => 'o', 'ú' => 'u', 'ü' => 'u', 'ű' => 'u', '0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '8' => 'b', '@' => 'a', '$' => 's', '!' => 'i']);
  $n = preg_replace('/(.)\1+/', '$1', preg_replace('/[^a-z]/', '', $n));
  foreach (['fasz', 'geci', 'kurv', 'picsa', 'punci', 'buzi', 'kocsog', 'basz', 'bazmeg', 'bazd', 'segfej', 'seglyuk', 'anyad', 'ribanc', 'nyomorek', 'csicska', 'hitler', 'nazi', 'fuck', 'shit', 'cunt', 'dick', 'pusy', 'bitch', 'whore', 'slut', 'niger', 'niga', 'fagot', 'retard', 'penis', 'porn'] as $w) if (str_contains($n, $w)) return true;
  foreach (['pina'] as $w) if (str_starts_with($n, $w)) return true;
  return false;
}
function out($data, $code = 200) { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }

try {
  $db = new PDO("mysql:host={$cfg['host']};dbname={$cfg['db']};charset=utf8mb4", $cfg['user'], $cfg['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
  $db->exec("CREATE TABLE IF NOT EXISTS zt_scores (
    id INT AUTO_INCREMENT PRIMARY KEY, lvl TINYINT NOT NULL, name VARCHAR(16) NOT NULL,
    score INT NOT NULL, wave SMALLINT NOT NULL, ip CHAR(64) NOT NULL, created DATETIME NOT NULL,
    UNIQUE KEY lvl_name (lvl, name), KEY lvl_score (lvl, score)) DEFAULT CHARSET=utf8mb4");
  try { $db->exec('ALTER TABLE zt_scores ADD COLUMN na TINYINT NOT NULL DEFAULT 0'); } catch (Exception $e) {} // played without accents; fails harmlessly once the column exists
} catch (Exception $e) { out(['error' => 'db'], 500); }

function top($db, $lvl) {
  $q = $db->prepare('SELECT name, score, wave, na, DATE(created) AS d FROM zt_scores WHERE lvl = ? ORDER BY score DESC, created ASC LIMIT 10');
  $q->execute([$lvl]);
  return array_map(fn($r) => ['name' => $r['name'], 'score' => (int)$r['score'], 'wave' => (int)$r['wave'], 'd' => $r['d'], 'na' => (int)$r['na'] === 1], $q->fetchAll());
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  $lvl = (int)($_GET['lvl'] ?? 0);
  if ($lvl < 1 || $lvl > 4) out(['error' => 'lvl'], 400);
  out(['top' => top($db, $lvl)]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['error' => 'method'], 405);

$in = json_decode(file_get_contents('php://input', false, null, 0, 2000), true);
if (!is_array($in)) out(['error' => 'input'], 400);
$lvl = (int)($in['lvl'] ?? 0); $score = (int)($in['score'] ?? -1); $wave = (int)($in['wave'] ?? 0); $na = empty($in['na']) ? 0 : 1;
$name = trim(preg_replace('/\s+/u', ' ', (string)($in['name'] ?? '')));
if ($lvl < 1 || $lvl > 4 || $wave < 1 || $wave > 999 || $score < 0) out(['error' => 'input'], 400);
if (!preg_match('/^[\p{L}\p{N} _.-]{2,16}$/u', $name) || bad_name($name)) out(['error' => 'name'], 400);
if ($score > $wave * $cfg['max_per_wave']) out(['error' => 'score'], 400); // impossible score for that many waves

$ip = hash('sha256', ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '') . $cfg['salt']); // behind the Cloudflare Tunnel every request comes from the tunnel: the player's address is in CF-Connecting-IP
$q = $db->prepare('SELECT COUNT(*) FROM zt_scores WHERE ip = ? AND created > NOW() - INTERVAL 1 MINUTE');
$q->execute([$ip]);
if ($q->fetchColumn() >= 3) out(['error' => 'slow'], 429);

// one row per name and level: only a better score replaces it
$db->prepare('INSERT INTO zt_scores (lvl, name, score, wave, na, ip, created) VALUES (?, ?, ?, ?, ?, ?, NOW())
  ON DUPLICATE KEY UPDATE wave = IF(VALUES(score) > score, VALUES(wave), wave), na = IF(VALUES(score) > score, VALUES(na), na), ip = VALUES(ip),
  created = IF(VALUES(score) > score, NOW(), created), score = GREATEST(score, VALUES(score))')
  ->execute([$lvl, $name, $score, $wave, $na, $ip]);
$q = $db->prepare('SELECT COUNT(*) + 1 FROM zt_scores WHERE lvl = ? AND score > (SELECT score FROM (SELECT score FROM zt_scores WHERE lvl = ? AND name = ?) t)');
$q->execute([$lvl, $lvl, $name]);
out(['rank' => (int)$q->fetchColumn(), 'top' => top($db, $lvl)]);
