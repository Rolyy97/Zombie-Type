<?php
// Copy to config.php and fill in the Websupport MySQL details.
defined('ZT') or exit;
return [
  'host' => 'localhost',
  'db'   => 'ADATBAZIS_NEVE',
  'user' => 'FELHASZNALO',
  'pass' => 'JELSZO',
  'salt' => 'ide-egy-hosszu-veletlen-szoveg',
  'max_per_wave' => 20000, // the most points a single wave can give
  'dev'  => false,         // true only on localhost: also allows http://localhost
];
