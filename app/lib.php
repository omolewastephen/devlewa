<?php
/* Helpers shared by the page builder, the admin panel and the lead endpoint. */
declare(strict_types=1);

/* ---------- Text ---------- */

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Resolve the short link targets used in content: "whatsapp", "email", "#section", http(s), mailto, tel. */
function link_href(string $href, array $c): ?string
{
    $href = trim($href);
    if ($href === 'whatsapp') return 'https://wa.me/' . preg_replace('/\D/', '', $c['contact']['whatsapp'] ?? '');
    if ($href === 'email') return 'mailto:' . ($c['contact']['email'] ?? '');
    if (preg_match('~^(https?://|mailto:|tel:|#)~i', $href)) return $href;
    return null;
}

/** Escape, then allow two marks: *word* for the serif highlight and [text](link) for links. */
function rich(?string $s, array $c): string
{
    $out = e($s);
    $out = preg_replace_callback('~\[([^\]]+)\]\(([^)\s]+)\)~u', function ($m) use ($c) {
        $href = link_href(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'), $c);
        if ($href === null) return $m[1];
        $ext = preg_match('~^https?://~i', $href) && stripos($href, 'devlewa.online') === false;
        return '<a href="' . e($href) . '"' . ($ext ? ' rel="noopener"' : '') . '>' . $m[1] . '</a>';
    }, $out);
    return preg_replace('~\*([^*\n]+)\*~u', '<em class="serif">$1</em>', $out);
}

/** The same text with the marks removed, for titles, meta tags and labels. */
function plain(?string $s): string
{
    $s = preg_replace('~\[([^\]]+)\]\([^)\s]+\)~u', '$1', (string) $s);
    return str_replace('*', '', $s);
}

/* ---------- Files ---------- */

function write_atomic(string $path, string $data): void
{
    $dir = dirname($path);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $tmp = $path . '.tmp' . bin2hex(random_bytes(4));
    if (file_put_contents($tmp, $data, LOCK_EX) === false) throw new RuntimeException("Couldn’t write $path");
    if (!rename($tmp, $path)) { @unlink($tmp); throw new RuntimeException("Couldn’t replace $path"); }
}

function json_out($v): string
{
    return json_encode($v, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
}

function read_json(string $path, $default = [])
{
    if (!is_file($path)) return $default;
    $v = json_decode((string) file_get_contents($path), true);
    return is_array($v) ? $v : $default;
}

/** Read-modify-write a JSON file under an exclusive lock. */
function update_json(string $path, callable $fn)
{
    $dir = dirname($path);
    if (!is_dir($dir)) mkdir($dir, 0700, true);
    $fh = fopen($path, 'c+');
    if (!$fh) throw new RuntimeException("Couldn’t open $path");
    flock($fh, LOCK_EX);
    $raw = stream_get_contents($fh);
    $data = $raw ? json_decode($raw, true) : [];
    if (!is_array($data)) $data = [];
    $result = $fn($data);
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_out($data));
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    return $result;
}

/* ---------- Content ---------- */

function load_content(): array
{
    if (!is_file(CONTENT)) {
        if (!is_file(SEED)) throw new RuntimeException('No content file and no seed to start from.');
        write_atomic(CONTENT, (string) file_get_contents(SEED));
    }
    $c = json_decode((string) file_get_contents(CONTENT), true);
    if (!is_array($c)) throw new RuntimeException('The content file is not valid JSON.');
    return $c;
}

/** Save content, keeping the previous version in history (newest 40 kept). */
function save_content(array $c, string $note = ''): void
{
    $hist = DATA . '/history';
    if (!is_dir($hist)) mkdir($hist, 0700, true);
    if (is_file(CONTENT)) {
        copy(CONTENT, $hist . '/' . (new DateTime())->format('Ymd-His-u') . '.json');
        $old = glob($hist . '/*.json') ?: [];
        rsort($old);
        foreach (array_slice($old, 40) as $f) @unlink($f);
    }
    write_atomic(CONTENT, json_out($c));
    update_json(DATA . '/log.json', function (&$log) use ($note) {
        array_unshift($log, ['at' => date('c'), 'what' => $note ?: 'Saved content']);
        $log = array_slice($log, 0, 100);
    });
}

function history_list(): array
{
    $files = glob(DATA . '/history/*.json') ?: [];
    rsort($files);
    return $files;
}

/* ---------- Images ---------- */

const IMG_EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

/** Every image the site can use: assets/img (shipped with the site) and assets/uploads (added in the panel). */
function media_list(): array
{
    $out = [];
    foreach (['assets/img', 'assets/uploads'] as $dir) {
        $abs = PUB . '/' . $dir;
        if (!is_dir($abs)) continue;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($abs, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (!in_array(strtolower($f->getExtension()), IMG_EXT, true)) continue;
            $rel = $dir . substr(str_replace('\\', '/', $f->getPathname()), strlen($abs));
            $out[] = $rel;
        }
    }
    sort($out);
    return $out;
}

function img_dims(string $rel): array
{
    $abs = PUB . '/' . $rel;
    $d = is_file($abs) ? @getimagesize($abs) : false;
    return $d ? [$d[0], $d[1]] : [0, 0];
}

/** Cache-busting version for a file in the web root. */
function v(string $rel): string
{
    $abs = PUB . '/' . $rel;
    return $rel . (is_file($abs) ? '?v=' . substr(md5_file($abs), 0, 8) : '');
}

/* ---------- Building the page ---------- */

/** Render index.html and assets/js/content.js from the content. Returns the HTML size. */
function render_site(array $c): int
{
    $jsData = [
        'contact' => $c['contact'],
        'hero' => ['chapters' => $c['hero']['chapters']],
        'estimating' => ['steps' => $c['estimating']['steps'], 'losses' => $c['estimating']['losses']],
        'services' => $c['services']['items'],
        'builder' => ['stages' => $c['builder']['stages'], 'when' => $c['builder']['when'], 'greeting' => $c['builder']['greeting']],
        'ask' => $c['ask'],
        'process' => $c['process']['steps'],
        'leadUrl' => 'api/lead.php',
    ];
    write_atomic(PUB . '/assets/js/content.js',
        "/* Generated from the content file by the admin panel. Edit content at /admin, not here. */\nwindow.SITE = "
        . json_encode($jsData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . ";\n");

    ob_start();
    (function () use ($c) { require APP . '/page.php'; })();
    $html = (string) ob_get_clean();
    write_atomic(PUB . '/index.html', $html);
    return strlen($html);
}

/* ---------- Requests ---------- */

function client_key(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0';
    $salt = get_config()['secret'] ?? 'devlewa';
    return substr(hash('sha256', $salt . '|' . $ip), 0, 20);
}

/** Allow at most $max events per key in $window seconds. Returns false when over the limit. */
function rate_ok(string $bucket, int $max, int $window, bool $count = true): bool
{
    return update_json(DATA . "/rate-$bucket.json", function (&$all) use ($max, $window, $count) {
        $now = time();
        foreach ($all as $k => $times) {
            $all[$k] = array_values(array_filter($times, fn ($t) => $t > $now - $window));
            if (!$all[$k]) unset($all[$k]);
        }
        $key = client_key();
        $mine = $all[$key] ?? [];
        if (count($mine) >= $max) return false;
        if ($count) { $mine[] = $now; $all[$key] = $mine; }
        return true;
    });
}

/* ---------- Config (password, notifications) ---------- */

function get_config(): array
{
    static $cfg = null;
    if ($cfg === null) $cfg = read_json(DATA . '/config.json', []);
    return $cfg;
}

function set_config(array $changes): void
{
    update_json(DATA . '/config.json', function (&$cfg) use ($changes) {
        foreach ($changes as $k => $v) {
            if ($v === null) unset($cfg[$k]); else $cfg[$k] = $v;
        }
    });
}

/* ---------- Leads ---------- */

const LEAD_STATUSES = ['new' => 'New', 'replied' => 'Replied', 'won' => 'Won', 'lost' => 'Lost'];

function leads_all(): array
{
    $l = read_json(DATA . '/leads.json', []);
    usort($l, fn ($a, $b) => strcmp($b['created'] ?? '', $a['created'] ?? ''));
    return $l;
}
