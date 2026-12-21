<?php
/* devlewa.online content system: paths and setup.
   Two layouts, found automatically:
   - Server: this folder is ~/devlewa-app, beside ~/public_html (web root) and ~/devlewa-data (private data).
   - Local repo: this folder is <repo>/app; the web root is the repo, content is content/site.json,
     private data (leads, password) is <repo>/.data, which git ignores. */
declare(strict_types=1);

const APP = __DIR__;
const SITE_URL = 'https://devlewa.online/';
date_default_timezone_set('Africa/Lagos');

$base = dirname(__DIR__);
if (is_dir($base . '/public_html')) {
    define('PUB', $base . '/public_html');
    define('DATA', $base . '/devlewa-data');
    define('CONTENT', DATA . '/site.json');
    define('SEED', APP . '/seed-site.json');
    define('IS_LOCAL', false);
} else {
    define('PUB', $base);
    define('DATA', $base . '/.data');
    define('CONTENT', $base . '/content/site.json');
    define('SEED', CONTENT);
    define('IS_LOCAL', true);
}
define('UPLOADS', PUB . '/assets/uploads');

if (!is_dir(DATA)) @mkdir(DATA, 0700, true);

require APP . '/lib.php';
