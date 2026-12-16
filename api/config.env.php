<?php
// Docker config: copied into the image as config.php, every value comes from the container environment.
defined('ZT') or exit;
return [
  'host' => getenv('DB_HOST') ?: 'db',
  'db'   => getenv('DB_NAME') ?: 'zombie_type',
  'user' => getenv('DB_USER') ?: 'zombie',
  'pass' => getenv('DB_PASS') ?: '',
  'salt' => getenv('ZT_SALT') ?: '',
  'max_per_wave' => (int)(getenv('ZT_MAX_PER_WAVE') ?: 20000),
  'dev'  => false,
  // extra allowed origins, comma separated, e.g. https://zombie.example.com
  'origins' => array_values(array_filter(array_map('trim', explode(',', getenv('ZT_ORIGINS') ?: '')))),
];
