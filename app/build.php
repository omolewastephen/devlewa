<?php
/* Local build: php app/build.php
   Renders index.html and assets/js/content.js from content/site.json (and tidies the JSON format). */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/bootstrap.php';
$c = load_content();
write_atomic(CONTENT, json_out($c));
$n = render_site($c);
echo "Built index.html (" . number_format($n) . " bytes) and assets/js/content.js from " . basename(CONTENT) . "\n";
