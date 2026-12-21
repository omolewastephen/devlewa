<?php
/* devlewa.online admin panel: content, leads, media, history and settings.
   One owner account. Saving content rebuilds index.html as plain HTML. */
declare(strict_types=1);

$local = __DIR__ . '/../app/bootstrap.php';
require is_file($local) ? $local : dirname(__DIR__, 2) . '/devlewa-app/bootstrap.php';
require APP . '/schema.php';

/* ---------- Headers and session ---------- */

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self'; script-src 'self'; font-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");

$https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_name('dlw_admin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/admin/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
session_start();

const IDLE = 4 * 3600;
if (!empty($_SESSION['ok']) && time() - ($_SESSION['seen'] ?? 0) > IDLE) { $_SESSION = []; session_regenerate_id(true); }
if (!empty($_SESSION['ok'])) $_SESSION['seen'] = time();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));

function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }
function flash(string $msg, string $kind = 'ok'): void { $_SESSION['flash'] = [$msg, $kind]; }
function go(string $q = ''): void { header('Location: ./' . ($q ? '?' . $q : '')); exit; }
function q(array $params): string { return http_build_query($params); }

$cfg = get_config();
$authed = !empty($_SESSION['ok']);
$p = (string) ($_GET['p'] ?? 'home');

/* ---------- Actions (POST) ---------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = (string) ($_POST['a'] ?? '');
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) { flash('That form had expired. Please try again.', 'err'); go($authed ? q(['p' => $p]) : ''); }

    if ($a === 'setup' && empty($cfg['password_hash'])) {
        $code = (string) ($cfg['setup_code'] ?? '');
        if (!rate_ok('login', 8, 900)) { flash('Too many tries. Wait 15 minutes.', 'err'); go(); }
        if ($code === '' || !hash_equals($code, trim((string) ($_POST['code'] ?? '')))) { flash('That setup code isn’t right.', 'err'); go(); }
        $pw = (string) ($_POST['pw'] ?? '');
        if (mb_strlen($pw) < 10) { flash('Use at least 10 characters.', 'err'); go(); }
        if ($pw !== (string) ($_POST['pw2'] ?? '')) { flash('The two passwords don’t match.', 'err'); go(); }
        set_config(['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'setup_code' => null, 'secret' => $cfg['secret'] ?? bin2hex(random_bytes(16))]);
        session_regenerate_id(true);
        $_SESSION['ok'] = true; $_SESSION['seen'] = time();
        flash('Password set. Welcome to your admin panel.');
        go();
    }

    if ($a === 'login') {
        if (!rate_ok('login', 6, 900, false)) { flash('Too many tries. Wait 15 minutes and try again.', 'err'); go(); }
        if (!empty($cfg['password_hash']) && password_verify((string) ($_POST['pw'] ?? ''), $cfg['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['ok'] = true; $_SESSION['seen'] = time();
            if (password_needs_rehash($cfg['password_hash'], PASSWORD_DEFAULT)) set_config(['password_hash' => password_hash((string) $_POST['pw'], PASSWORD_DEFAULT)]);
            go();
        }
        rate_ok('login', 6, 900);
        usleep(400000);
        flash('That password isn’t right.', 'err');
        go();
    }

    if (!$authed) go();

    try {
        switch ($a) {
            case 'logout':
                $_SESSION = [];
                session_regenerate_id(true);
                go();

            case 'save':
                $s = (string) ($_POST['s'] ?? '');
                $sch = schema();
                if (!isset($sch[$s])) go();
                $c = load_content();
                $in = is_array($_POST['f'] ?? null) ? $_POST['f'] : [];
                foreach ($sch[$s][2] as $f) {
                    $k = $f[0];
                    $c[$s][$k] = clean_field($f, $in[$k] ?? null, $c[$s][$k] ?? null);
                }
                save_content($c, 'Edited ' . $sch[$s][0]);
                render_site($c);
                flash($sch[$s][0] . ' saved. The site is updated.');
                go(q(['p' => 'content', 's' => $s]));

            case 'rebuild':
                render_site(load_content());
                flash('The site was rebuilt from the current content.');
                go(q(['p' => $p]));

            case 'restore':
                $file = basename((string) ($_POST['v'] ?? ''));
                $path = DATA . '/history/' . $file;
                if (!preg_match('/^\d{8}-\d{6}-\d{6}\.json$/', $file) || !is_file($path)) go(q(['p' => 'history']));
                $c = json_decode((string) file_get_contents($path), true);
                if (!is_array($c) || !isset($c['hero'], $c['contact'])) { flash('That version couldn’t be read.', 'err'); go(q(['p' => 'history'])); }
                save_content($c, 'Restored the version from ' . date('j M Y, H:i', (int) strtotime(substr($file, 0, 8) . ' ' . substr($file, 9, 6))));
                render_site($c);
                flash('That version is restored and live. The version you replaced is in the history too.');
                go(q(['p' => 'history']));

            case 'lead':
                $id = (string) ($_POST['id'] ?? '');
                $status = (string) ($_POST['status'] ?? 'new');
                $notes = mb_substr(trim(str_replace("\r\n", "\n", (string) ($_POST['notes'] ?? ''))), 0, 4000);
                update_json(DATA . '/leads.json', function (&$leads) use ($id, $status, $notes) {
                    foreach ($leads as &$l) if (($l['id'] ?? '') === $id) {
                        if (isset(LEAD_STATUSES[$status])) $l['status'] = $status;
                        $l['notes'] = $notes;
                        $l['updated'] = date('c');
                    }
                });
                flash('Lead updated.');
                go(q(['p' => 'lead', 'id' => $id]));

            case 'lead_delete':
                $id = (string) ($_POST['id'] ?? '');
                update_json(DATA . '/leads.json', function (&$leads) use ($id) {
                    $leads = array_values(array_filter($leads, fn ($l) => ($l['id'] ?? '') !== $id));
                });
                flash('Lead deleted.');
                go(q(['p' => 'leads']));

            case 'upload':
                $msg = handle_upload($_FILES['img'] ?? null);
                flash($msg[0], $msg[1]);
                go(q(['p' => 'media']));

            case 'media_delete':
                $rel = (string) ($_POST['path'] ?? '');
                $abs = realpath(PUB . '/' . $rel);
                $up = realpath(UPLOADS);
                if (!$abs || !$up || strpos($abs, $up . DIRECTORY_SEPARATOR) !== 0) { flash('Only images you uploaded can be deleted.', 'err'); go(q(['p' => 'media'])); }
                if (in_use($rel)) { flash('That image is used on the site. Choose another image there first.', 'err'); go(q(['p' => 'media'])); }
                unlink($abs);
                flash('Image deleted.');
                go(q(['p' => 'media']));

            case 'password':
                if (!password_verify((string) ($_POST['cur'] ?? ''), $cfg['password_hash'] ?? '')) { flash('Your current password isn’t right.', 'err'); go(q(['p' => 'settings'])); }
                $pw = (string) ($_POST['pw'] ?? '');
                if (mb_strlen($pw) < 10) { flash('Use at least 10 characters.', 'err'); go(q(['p' => 'settings'])); }
                if ($pw !== (string) ($_POST['pw2'] ?? '')) { flash('The two new passwords don’t match.', 'err'); go(q(['p' => 'settings'])); }
                set_config(['password_hash' => password_hash($pw, PASSWORD_DEFAULT)]);
                session_regenerate_id(true);
                flash('Password changed.');
                go(q(['p' => 'settings']));

            case 'notify':
                $em = trim((string) ($_POST['notify_email'] ?? ''));
                if ($em !== '' && !filter_var($em, FILTER_VALIDATE_EMAIL)) { flash('That email address doesn’t look right.', 'err'); go(q(['p' => 'settings'])); }
                set_config(['notify_email' => $em]);
                flash($em ? "New leads will be emailed to $em." : 'Lead emails are off.');
                go(q(['p' => 'settings']));
        }
    } catch (Throwable $ex) {
        error_log('devlewa admin: ' . $ex->getMessage());
        flash('Something went wrong: ' . $ex->getMessage(), 'err');
        go(q(['p' => $p]));
    }
    go();
}

/* ---------- Helpers for actions and views ---------- */

function in_use(string $rel): bool
{
    return strpos((string) @file_get_contents(CONTENT), json_encode($rel, JSON_UNESCAPED_SLASHES)) !== false;
}

function handle_upload(?array $f): array
{
    if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK) {
        $big = in_array($f['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
        return [$big ? 'That file is too large for the server. Try one under 8 MB.' : 'Choose an image to upload.', 'err'];
    }
    if ($f['size'] > 12 * 1024 * 1024) return ['That file is over 12 MB. Try a smaller one.', 'err'];
    $info = @getimagesize($f['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($types[$info[2]])) return ['Only JPG, PNG, WebP and GIF images can be uploaded.', 'err'];

    if (!is_dir(UPLOADS)) mkdir(UPLOADS, 0755, true);
    $ht = UPLOADS . '/.htaccess';
    if (!is_file($ht)) file_put_contents($ht, "Options -Indexes\n<FilesMatch \"\\.(php\\d?|phtml|phar|pl|py|cgi|sh)$\">\n  Require all denied\n</FilesMatch>\n");

    $base = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', pathinfo((string) $f['name'], PATHINFO_FILENAME)) ?? 'image');
    $base = trim(substr($base, 0, 40), '-') ?: 'image';
    $name = $base . '-' . bin2hex(random_bytes(3));
    $ext = $types[$info[2]];

    // Convert to WebP and cap the width at 2000px when the server can (GIF stays as it is, for animation)
    if ($ext !== 'gif' && function_exists('imagewebp') && function_exists('imagecreatefromstring')) {
        $im = @imagecreatefromstring((string) file_get_contents($f['tmp_name']));
        if ($im) {
            if ($ext === 'jpg') {
                $deg = [3 => 180, 6 => -90, 8 => 90][jpeg_orientation($f['tmp_name'])] ?? 0;
                if ($deg) $im = imagerotate($im, $deg, 0);
            }
            imagepalettetotruecolor($im);
            imagealphablending($im, false);
            imagesavealpha($im, true);
            if (imagesx($im) > 2000) {
                $s = imagescale($im, 2000, -1, IMG_BICUBIC);
                if ($s) { $im = $s; imagealphablending($im, false); imagesavealpha($im, true); }
            }
            $dest = UPLOADS . "/$name.webp";
            if (imagewebp($im, $dest, 84)) {
                imagedestroy($im);
                return ['Uploaded and converted to WebP: assets/uploads/' . "$name.webp", 'ok'];
            }
            imagedestroy($im);
        }
    }
    $dest = UPLOADS . "/$name.$ext";
    if (!move_uploaded_file($f['tmp_name'], $dest)) return ['The upload couldn’t be saved.', 'err'];
    return ['Uploaded: assets/uploads/' . "$name.$ext", 'ok'];
}

/** Read the EXIF orientation of a JPEG without the exif extension (phones store photos sideways). */
function jpeg_orientation(string $path): int
{
    if (function_exists('exif_read_data')) return (int) (@exif_read_data($path)['Orientation'] ?? 1);
    $d = (string) @file_get_contents($path, false, null, 0, 131072);
    $i = 2;
    while ($i + 4 < strlen($d) && $d[$i] === "\xFF") {
        $marker = ord($d[$i + 1]);
        $len = unpack('n', substr($d, $i + 2, 2))[1];
        if ($marker === 0xE1 && substr($d, $i + 4, 6) === "Exif\0\0") {
            $t = $i + 10;
            $le = substr($d, $t, 2) === 'II';
            $u16 = fn ($o) => unpack($le ? 'v' : 'n', substr($d, $o, 2))[1];
            $u32 = fn ($o) => unpack($le ? 'V' : 'N', substr($d, $o, 4))[1];
            $ifd = $t + $u32($t + 4);
            $n = $u16($ifd);
            for ($k = 0; $k < $n; $k++) {
                $e = $ifd + 2 + $k * 12;
                if ($u16($e) === 0x0112) return $u16($e + 8);
            }
            return 1;
        }
        $i += 2 + $len;
    }
    return 1;
}

function ago(string $iso): string
{
    $t = strtotime($iso);
    if (!$t) return '';
    $d = time() - $t;
    if ($d < 60) return 'just now';
    if ($d < 3600) return floor($d / 60) . ' min ago';
    if ($d < 86400) return floor($d / 3600) . ' h ago';
    if ($d < 86400 * 7) return floor($d / 86400) . ' d ago';
    return date('j M Y', $t);
}

function icon(string $id): string { return '<svg class="i" aria-hidden="true"><use href="#i-' . e($id) . '"/></svg>'; }

function field_html(array $f, string $name, $val, int $depth = 0): string
{
    $f = fdef($f);
    $id = 'f' . substr(md5($name), 0, 10);
    $help = isset($f['help']) ? '<p class="help">' . e($f['help']) . '</p>' : '';
    $label = '<label for="' . $id . '">' . e($f['label']) . '</label>';
    $max = isset($f['max']) && in_array($f['type'], ['line', 'text', 'rich'], true) ? ' maxlength="' . (int) $f['max'] . '"' : '';
    $n = e($name);
    switch ($f['type']) {
        case 'line':
            return "<div class=\"fld\">$label<input id=\"$id\" type=\"text\" name=\"$n\" value=\"" . e((string) $val) . "\"$max>$help</div>";
        case 'digits':
            return "<div class=\"fld\">$label<input id=\"$id\" type=\"text\" inputmode=\"numeric\" pattern=\"[0-9 +]*\" name=\"$n\" value=\"" . e((string) $val) . "\">$help</div>";
        case 'email':
            return "<div class=\"fld\">$label<input id=\"$id\" type=\"email\" name=\"$n\" value=\"" . e((string) $val) . "\">$help</div>";
        case 'url':
            return "<div class=\"fld\">$label<input id=\"$id\" type=\"url\" placeholder=\"https://\" name=\"$n\" value=\"" . e((string) $val) . "\">$help</div>";
        case 'text':
        case 'rich':
            $rows = max(2, min(10, (int) ceil(mb_strlen((string) $val) / 70) + 1));
            return "<div class=\"fld" . ($f['type'] === 'rich' ? ' rich' : '') . "\">$label<textarea id=\"$id\" name=\"$n\" rows=\"$rows\"$max>" . e((string) $val) . "</textarea>$help</div>";
        case 'strings':
            $v = is_array($val) ? implode("\n", $val) : '';
            return "<div class=\"fld\">$label<textarea id=\"$id\" name=\"$n\" rows=\"" . max(3, count((array) $val) + 1) . "\">" . e($v) . "</textarea>$help</div>";
        case 'image':
            $opts = '';
            foreach (media_list() as $m) $opts .= '<option value="' . e($m) . '"' . ($m === $val ? ' selected' : '') . '>' . e($m) . '</option>';
            return "<div class=\"fld img-fld\">$label<div class=\"img-pick\"><img class=\"thumb\" src=\"../" . e((string) $val) . "\" alt=\"\"><div><select id=\"$id\" name=\"$n\" data-thumb>$opts</select><p class=\"help\">Upload new images under <a href=\"./?p=media\">Media</a>.</p>$help</div></div></div>";
        case 'icon':
            $opts = '';
            foreach (ICONS as $k => $l) $opts .= '<option value="' . e($k) . '"' . ($k === $val ? ' selected' : '') . '>' . e($l) . '</option>';
            return "<div class=\"fld fld-s\">$label<div class=\"icon-pick\"><svg class=\"i big\" aria-hidden=\"true\"><use href=\"#i-" . e((string) $val) . "\"/></svg><select id=\"$id\" name=\"$n\" data-icon>$opts</select></div></div>";
        case 'service':
            $opts = '';
            foreach (SERVICE_IDS as $k => $l) $opts .= '<option value="' . e($k) . '"' . ($k === $val ? ' selected' : '') . '>' . e($l) . '</option>';
            return "<div class=\"fld fld-s\">$label<div class=\"svc-pick\"><span class=\"swatch\" data-k=\"" . e((string) $val) . "\"></span><select id=\"$id\" name=\"$n\" data-swatch>$opts</select></div></div>";
        case 'list':
            $fixed = !empty($f['fixed']);
            $rows = is_array($val) ? array_values($val) : [];
            $ph = "__i{$depth}__";
            $item = function (array $row, string $idx, int $no) use ($f, $name, $depth, $fixed) {
                $title = trim((string) ($row[$f['item'] ?? ''] ?? '')) ?: 'New item';
                $h = '<li class="item"><details' . ($idx === "__i{$depth}__" ? ' open' : '') . '><summary><span class="no">' . $no . '</span><span class="sum-t">' . e(mb_strimwidth(plain($title), 0, 70, '…')) . '</span>';
                if (!$fixed) $h .= '<span class="ctl"><button type="button" class="ib" data-move="-1" aria-label="Move up">↑</button><button type="button" class="ib" data-move="1" aria-label="Move down">↓</button><button type="button" class="ib del" data-remove aria-label="Remove">×</button></span>';
                $h .= '</summary><div class="item-body">';
                foreach ($f['fields'] as $sub) $h .= field_html($sub, $name . '[' . $idx . '][' . $sub[0] . ']', $row[$sub[0]] ?? '', $depth + 1);
                return $h . '</div></details></li>';
            };
            $out = '<fieldset class="list' . ($depth ? ' nested' : '') . '"><legend>' . e($f['label']) . ($fixed ? ' <span class="fixed">' . count($rows) . ', fixed</span>' : '') . '</legend>' . $help . '<ol class="items" data-ph="' . $ph . '">';
            foreach ($rows as $i => $row) $out .= $item(is_array($row) ? $row : [], (string) $i, $i + 1);
            $out .= '</ol>';
            if (!$fixed) {
                $blank = [];
                foreach ($f['fields'] as $sub) $blank[$sub[0]] = fdef($sub)['type'] === 'list' ? [] : '';
                $out .= '<template>' . $item($blank, $ph, 0) . '</template><button type="button" class="btn ghost small" data-add' . (isset($f['max']) ? ' data-max="' . (int) $f['max'] . '"' : '') . '>+ Add ' . e(strtolower(rtrim($f['label'], 's'))) . '</button>';
            }
            return $out . '</fieldset>';
    }
    return '';
}

/* ---------- Views ---------- */

$sch = schema();
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function page(string $title, string $body, string $p = '', bool $chrome = true): void
{
    global $flash, $sch;
    $leads = $chrome ? leads_all() : [];
    $new = count(array_filter($leads, fn ($l) => ($l['status'] ?? 'new') === 'new'));
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · devlewa admin</title>
<link rel="icon" href="../assets/img/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="admin.css?v=<?= substr(md5_file(__DIR__ . '/admin.css'), 0, 8) ?>">
</head>
<body class="<?= $chrome ? 'app' : 'gate' ?>">
<?php readfile(APP . '/partials/defs.svg') ?>
<?php if ($chrome): ?>
<aside class="side">
  <a class="brand" href="./"><svg class="mark" aria-hidden="true"><use href="#logo-mark"/></svg><span>DEV<br>LEWA</span><small>admin</small></a>
  <nav>
    <a href="./"<?= $p === 'home' ? ' aria-current="page"' : '' ?>><?= icon('layers') ?>Dashboard</a>
    <a href="./?p=leads"<?= in_array($p, ['leads', 'lead'], true) ? ' aria-current="page"' : '' ?>><?= icon('chat') ?>Leads<?= $new ? '<b class="count">' . $new . '</b>' : '' ?></a>
    <p class="nav-h">Content</p>
<?php foreach ($sch as $k => $s): ?>
    <a class="sub" href="./?p=content&amp;s=<?= e($k) ?>"<?= $p === 'content:' . $k ? ' aria-current="page"' : '' ?>><?= e($s[0]) ?></a>
<?php endforeach ?>
    <p class="nav-h">Site</p>
    <a href="./?p=media"<?= $p === 'media' ? ' aria-current="page"' : '' ?>><?= icon('laptop') ?>Media</a>
    <a href="./?p=history"<?= $p === 'history' ? ' aria-current="page"' : '' ?>><?= icon('clock') ?>History</a>
    <a href="./?p=settings"<?= $p === 'settings' ? ' aria-current="page"' : '' ?>><?= icon('user') ?>Settings</a>
  </nav>
  <div class="side-foot">
    <a class="btn ghost small" href="../" target="_blank" rel="noopener"><?= icon('out') ?>View site</a>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="logout"><button class="btn ghost small">Sign out</button></form>
  </div>
</aside>
<?php endif ?>
<main class="main">
<?php if ($flash): ?><p class="flash <?= e($flash[1]) ?>" role="status"><?= e($flash[0]) ?></p><?php endif ?>
<?= $body ?>
</main>
<script src="admin.js?v=<?= substr(md5_file(__DIR__ . '/admin.js'), 0, 8) ?>"></script>
</body>
</html>
<?php
    exit;
}

/* Gate: first-time setup, then sign-in */
if (empty($cfg['password_hash'])) {
    $hasCode = !empty($cfg['setup_code']);
    ob_start(); ?>
<form class="card gate-card" method="post">
  <svg class="mark big" aria-hidden="true"><use href="#logo-mark"/></svg>
  <h1>Set up your admin panel</h1>
<?php if ($hasCode): ?>
  <p>Enter the setup code you were given, then choose a password. You’ll use the password to sign in from now on.</p>
  <?= csrf_field() ?><input type="hidden" name="a" value="setup">
  <div class="fld"><label for="code">Setup code</label><input id="code" name="code" autocomplete="one-time-code" required></div>
  <div class="fld"><label for="pw">New password</label><input id="pw" name="pw" type="password" minlength="10" autocomplete="new-password" required><p class="help">At least 10 characters. A short sentence works well.</p></div>
  <div class="fld"><label for="pw2">Repeat it</label><input id="pw2" name="pw2" type="password" minlength="10" autocomplete="new-password" required></div>
  <button class="btn">Set password</button>
<?php else: ?>
  <p>This panel has no password and no setup code yet, so nobody can sign in. Add a setup code to the private config file on the server to begin.</p>
<?php endif ?>
</form>
<?php page('Set up', (string) ob_get_clean(), '', false);
}

if (!$authed) {
    ob_start(); ?>
<form class="card gate-card" method="post">
  <svg class="mark big" aria-hidden="true"><use href="#logo-mark"/></svg>
  <h1>Sign in</h1>
  <?= csrf_field() ?><input type="hidden" name="a" value="login">
  <div class="fld"><label for="pw">Password</label><input id="pw" name="pw" type="password" autocomplete="current-password" required autofocus></div>
  <button class="btn">Sign in</button>
</form>
<?php page('Sign in', (string) ob_get_clean(), '', false);
}

/* Content editor */
if ($p === 'content') {
    $s = (string) ($_GET['s'] ?? '');
    if (!isset($sch[$s])) go();
    $c = load_content();
    [$label, $intro, $fields] = $sch[$s];
    ob_start(); ?>
<header class="head">
  <div><p class="eyebrow">Content</p><h1><?= e($label) ?></h1><?php if ($intro): ?><p class="intro"><?= e($intro) ?></p><?php endif ?></div>
  <a class="btn ghost small" href="../#<?= e(['hero' => 'top', 'restoration' => 'restoration', 'estimating' => 'estimating', 'meet' => 'meet', 'services' => 'services', 'builder' => 'build', 'ask' => 'ask', 'process' => 'process', 'about' => 'about', 'close' => 'contact', 'thanks' => 'thanks'][$s] ?? 'top') ?>" target="_blank" rel="noopener"><?= icon('out') ?>See it on the site</a>
</header>
<form method="post" class="editor" data-dirty-guard>
  <?= csrf_field() ?><input type="hidden" name="a" value="save"><input type="hidden" name="s" value="<?= e($s) ?>">
  <div class="card fields">
<?php foreach ($fields as $f) echo field_html($f, 'f[' . $f[0] . ']', $c[$s][$f[0]] ?? ''); ?>
  </div>
  <div class="savebar"><span class="dirty-note">Unsaved changes</span><button class="btn">Save and update the site</button></div>
</form>
<?php page($label, (string) ob_get_clean(), 'content:' . $s);
}

/* Leads list */
if ($p === 'leads') {
    $all = leads_all();
    $st = (string) ($_GET['status'] ?? '');
    $rows = $st && isset(LEAD_STATUSES[$st]) ? array_values(array_filter($all, fn ($l) => ($l['status'] ?? 'new') === $st)) : $all;
    $counts = array_count_values(array_map(fn ($l) => $l['status'] ?? 'new', $all));
    ob_start(); ?>
<header class="head">
  <div><p class="eyebrow">Inbox</p><h1>Leads</h1><p class="intro">Every brief sent or copied from the project builder. The visitor still lands in WhatsApp as before; this is your record of it.</p></div>
  <?php if ($all): ?><a class="btn ghost small" href="./?p=export">Download CSV</a><?php endif ?>
</header>
<nav class="tabs" aria-label="Filter by status">
  <a href="./?p=leads"<?= $st === '' ? ' aria-current="page"' : '' ?>>All <b><?= count($all) ?></b></a>
<?php foreach (LEAD_STATUSES as $k => $l): ?>
  <a href="./?p=leads&amp;status=<?= $k ?>"<?= $st === $k ? ' aria-current="page"' : '' ?>><?= $l ?> <b><?= $counts[$k] ?? 0 ?></b></a>
<?php endforeach ?>
</nav>
<?php if (!$rows): ?>
<div class="card empty"><p><?= $all ? 'No leads with this status.' : 'No leads yet. When someone sends a brief from the project builder, it appears here.' ?></p></div>
<?php else: ?>
<div class="card table-wrap"><table class="leads">
  <thead><tr><th>Received</th><th>From</th><th>Needs</th><th>Stage</th><th>Status</th></tr></thead>
  <tbody>
<?php foreach ($rows as $l): $from = trim(($l['name'] ?? '') . (($l['name'] ?? '') && ($l['contact'] ?? '') ? ' · ' : '') . ($l['contact'] ?? '')); ?>
    <tr><td><a href="./?p=lead&amp;id=<?= e($l['id']) ?>"><?= e(date('j M, H:i', strtotime($l['created']))) ?></a><small><?= e(ago($l['created'])) ?></small></td>
      <td><?= $from !== '' ? e($from) : '<span class="muted">Not given</span>' ?><small><?= ($l['channel'] ?? '') === 'copy' ? 'Copied the message' : 'Opened WhatsApp' ?></small></td>
      <td><?= e(implode(', ', $l['need'] ?? [])) ?: '<span class="muted">—</span>' ?></td>
      <td><?= e($l['stage'] ?? '') ?: '<span class="muted">—</span>' ?><small><?= e($l['when'] ?? '') ?></small></td>
      <td><span class="badge s-<?= e($l['status'] ?? 'new') ?>"><?= e(LEAD_STATUSES[$l['status'] ?? 'new'] ?? 'New') ?></span></td></tr>
<?php endforeach ?>
  </tbody>
</table></div>
<?php endif;
    page('Leads', (string) ob_get_clean(), 'leads');
}

/* One lead */
if ($p === 'lead') {
    $id = (string) ($_GET['id'] ?? '');
    $l = null;
    foreach (leads_all() as $x) if (($x['id'] ?? '') === $id) $l = $x;
    if (!$l) go(q(['p' => 'leads']));
    $contact = (string) ($l['contact'] ?? '');
    $digits = preg_replace('/\D/', '', $contact);
    ob_start(); ?>
<header class="head">
  <div><p class="eyebrow"><a href="./?p=leads">Leads</a></p><h1><?= e(($l['name'] ?? '') ?: 'Brief from ' . date('j M', strtotime($l['created']))) ?></h1>
  <p class="intro">Received <?= e(date('j F Y, H:i', strtotime($l['created']))) ?> (Lagos time) · <?= ($l['channel'] ?? '') === 'copy' ? 'copied the message' : 'opened WhatsApp' ?><?= !empty($l['updated']) ? ' · updated ' . e(ago($l['updated'])) : '' ?></p></div>
  <span class="badge big s-<?= e($l['status'] ?? 'new') ?>"><?= e(LEAD_STATUSES[$l['status'] ?? 'new']) ?></span>
</header>
<div class="lead-grid">
  <div class="card">
    <h2>Their message</h2>
    <p class="msg"><?= nl2br(e($l['message'] ?? '')) ?></p>
    <dl class="kv">
      <div><dt>Name</dt><dd><?= e(($l['name'] ?? '') ?: '—') ?></dd></div>
      <div><dt>Contact</dt><dd><?= e($contact ?: '—') ?></dd></div>
      <div><dt>Needs</dt><dd><?= e(implode(', ', $l['need'] ?? []) ?: '—') ?></dd></div>
      <div><dt>Today</dt><dd><?= e(($l['stage'] ?? '') ?: '—') ?></dd></div>
      <div><dt>Start</dt><dd><?= e(($l['when'] ?? '') ?: '—') ?></dd></div>
      <div><dt>Note</dt><dd><?= nl2br(e(($l['note'] ?? '') ?: '—')) ?></dd></div>
    </dl>
    <div class="row">
<?php if (filter_var($contact, FILTER_VALIDATE_EMAIL)): ?>
      <a class="btn small" href="mailto:<?= e($contact) ?>"><?= icon('mail') ?>Email them</a>
<?php elseif (strlen($digits) >= 8): ?>
      <a class="btn small wa" href="https://wa.me/<?= e($digits) ?>" target="_blank" rel="noopener"><?= icon('chat') ?>WhatsApp them</a>
<?php else: ?>
      <p class="help">No contact details were given; if they messaged you, the conversation is in your WhatsApp.</p>
<?php endif ?>
    </div>
  </div>
  <form class="card" method="post">
    <h2>Your notes</h2>
    <?= csrf_field() ?><input type="hidden" name="a" value="lead"><input type="hidden" name="id" value="<?= e($l['id']) ?>">
    <div class="fld"><label for="status">Status</label><select id="status" name="status">
<?php foreach (LEAD_STATUSES as $k => $lb): ?><option value="<?= $k ?>"<?= ($l['status'] ?? 'new') === $k ? ' selected' : '' ?>><?= $lb ?></option><?php endforeach ?>
    </select></div>
    <div class="fld"><label for="notes">Notes</label><textarea id="notes" name="notes" rows="8" placeholder="Budget, next step, follow-up date…"><?= e($l['notes'] ?? '') ?></textarea></div>
    <button class="btn">Save</button>
  </form>
</div>
<form method="post" class="danger" data-confirm="Delete this lead for good?"><?= csrf_field() ?><input type="hidden" name="a" value="lead_delete"><input type="hidden" name="id" value="<?= e($l['id']) ?>"><button class="btn ghost small del">Delete lead</button></form>
<?php page('Lead', (string) ob_get_clean(), 'lead');
}

/* CSV export */
if ($p === 'export') {
    $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="devlewa-leads-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Received', 'Status', 'Name', 'Contact', 'Needs', 'Today', 'Start', 'Note', 'Your notes', 'Message', 'Channel']);
    foreach (leads_all() as $l) {
        fputcsv($out, array_map($safe, [date('Y-m-d H:i', strtotime($l['created'])), LEAD_STATUSES[$l['status'] ?? 'new'] ?? '', $l['name'] ?? '', $l['contact'] ?? '',
            implode(', ', $l['need'] ?? []), $l['stage'] ?? '', $l['when'] ?? '', $l['note'] ?? '', $l['notes'] ?? '', $l['message'] ?? '', $l['channel'] ?? '']));
    }
    exit;
}

/* Media */
if ($p === 'media') {
    $items = media_list();
    $maxUp = ini_get('upload_max_filesize');
    ob_start(); ?>
<header class="head"><div><p class="eyebrow">Site</p><h1>Media</h1><p class="intro">Images the site can use. Uploads are converted to WebP and kept under 2000px wide when the server supports it. Choose where an image appears in the content sections.</p></div></header>
<form class="card upload" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="a" value="upload">
  <div class="fld"><label for="img">Upload an image</label><input id="img" name="img" type="file" accept="image/jpeg,image/png,image/webp,image/gif" required><p class="help">JPG, PNG, WebP or GIF, up to <?= e((string) $maxUp) ?>.</p></div>
  <button class="btn">Upload</button>
</form>
<ul class="media">
<?php foreach ($items as $m): [$w, $hh] = img_dims($m); $up = strpos($m, 'assets/uploads/') === 0; $used = in_use($m); ?>
  <li class="card">
    <div class="m-img"><img src="../<?= e($m) ?>" alt="" loading="lazy"></div>
    <p class="m-path"><?= e($m) ?></p>
    <p class="help"><?= $w ?> × <?= $hh ?> · <?= e(number_format(filesize(PUB . '/' . $m) / 1024)) ?> KB<?= $used ? ' · <b>in use</b>' : '' ?></p>
<?php if ($up && !$used): ?>
    <form method="post" data-confirm="Delete this image?"><?= csrf_field() ?><input type="hidden" name="a" value="media_delete"><input type="hidden" name="path" value="<?= e($m) ?>"><button class="btn ghost small del">Delete</button></form>
<?php endif ?>
  </li>
<?php endforeach ?>
</ul>
<?php page('Media', (string) ob_get_clean(), 'media');
}

/* History */
if ($p === 'history') {
    $vers = history_list();
    $log = read_json(DATA . '/log.json', []);
    ob_start(); ?>
<header class="head"><div><p class="eyebrow">Site</p><h1>History</h1><p class="intro">Every save keeps the version before it (the newest 40). Restoring a version makes it live straight away, and the version it replaces is kept too.</p></div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="rebuild"><button class="btn ghost small">Rebuild the page</button></form></header>
<div class="lead-grid">
  <div class="card">
    <h2>Recent changes</h2>
<?php if (!$log): ?><p class="muted">No changes yet.</p><?php else: ?>
    <ul class="log"><?php foreach (array_slice($log, 0, 25) as $x): ?><li><span><?= e($x['what']) ?></span><small><?= e(date('j M Y, H:i', strtotime($x['at']))) ?></small></li><?php endforeach ?></ul>
<?php endif ?>
  </div>
  <div class="card">
    <h2>Saved versions</h2>
<?php if (!$vers): ?><p class="muted">Versions appear here after your first save.</p><?php else: ?>
    <ul class="log"><?php foreach ($vers as $f): $b = basename($f); $t = strtotime(substr($b, 0, 8) . ' ' . substr($b, 9, 6)); ?>
      <li><span>Before the change at <?= e(date('j M Y, H:i:s', $t)) ?></span>
        <form method="post" data-confirm="Restore this version? It goes live straight away."><?= csrf_field() ?><input type="hidden" name="a" value="restore"><input type="hidden" name="v" value="<?= e($b) ?>"><button class="btn ghost small">Restore</button></form></li>
    <?php endforeach ?></ul>
<?php endif ?>
  </div>
</div>
<?php page('History', (string) ob_get_clean(), 'history');
}

/* Settings */
if ($p === 'settings') {
    ob_start(); ?>
<header class="head"><div><p class="eyebrow">Site</p><h1>Settings</h1></div></header>
<div class="lead-grid">
  <form class="card" method="post">
    <h2>Lead emails</h2>
    <p class="help">Get an email when a new lead arrives. Leave empty to turn emails off.</p>
    <?= csrf_field() ?><input type="hidden" name="a" value="notify">
    <div class="fld"><label for="ne">Send new leads to</label><input id="ne" name="notify_email" type="email" value="<?= e($cfg['notify_email'] ?? '') ?>" placeholder="hello@devlewa.online"></div>
    <button class="btn">Save</button>
  </form>
  <form class="card" method="post">
    <h2>Password</h2>
    <?= csrf_field() ?><input type="hidden" name="a" value="password">
    <div class="fld"><label for="cur">Current password</label><input id="cur" name="cur" type="password" autocomplete="current-password" required></div>
    <div class="fld"><label for="npw">New password</label><input id="npw" name="pw" type="password" minlength="10" autocomplete="new-password" required><p class="help">At least 10 characters.</p></div>
    <div class="fld"><label for="npw2">Repeat it</label><input id="npw2" name="pw2" type="password" minlength="10" autocomplete="new-password" required></div>
    <button class="btn">Change password</button>
  </form>
</div>
<?php page('Settings', (string) ob_get_clean(), 'settings');
}

/* Dashboard */
$all = leads_all();
$new = array_values(array_filter($all, fn ($l) => ($l['status'] ?? 'new') === 'new'));
$won = count(array_filter($all, fn ($l) => ($l['status'] ?? '') === 'won'));
$week = count(array_filter($all, fn ($l) => strtotime($l['created']) > time() - 7 * 86400));
$log = read_json(DATA . '/log.json', []);
ob_start(); ?>
<header class="head"><div><p class="eyebrow">Dashboard</p><h1>Hello, Lewa.</h1><p class="intro">Edit any part of the site from the menu. Each save updates devlewa.online straight away.</p></div>
<a class="btn ghost small" href="../" target="_blank" rel="noopener"><?= icon('out') ?>View site</a></header>
<ul class="stats">
  <li class="card"><a href="./?p=leads&amp;status=new"><b><?= count($new) ?></b><span>New leads</span></a></li>
  <li class="card"><a href="./?p=leads"><b><?= $week ?></b><span>Leads this week</span></a></li>
  <li class="card"><a href="./?p=leads&amp;status=won"><b><?= $won ?></b><span>Won</span></a></li>
  <li class="card"><a href="./?p=history"><b><?= $log ? e(ago($log[0]['at'])) : '—' ?></b><span>Last change</span></a></li>
</ul>
<div class="lead-grid">
  <div class="card">
    <h2>New leads</h2>
<?php if (!$new): ?><p class="muted">Nothing new. Leads from the project builder land here.</p><?php else: ?>
    <ul class="log"><?php foreach (array_slice($new, 0, 6) as $l): ?><li><a href="./?p=lead&amp;id=<?= e($l['id']) ?>"><?= e(($l['name'] ?? '') ?: (implode(', ', $l['need'] ?? []) ?: 'A brief')) ?></a><small><?= e(ago($l['created'])) ?></small></li><?php endforeach ?></ul>
<?php endif ?>
  </div>
  <div class="card">
    <h2>Edit the site</h2>
    <ul class="quick"><?php foreach ($sch as $k => $s): ?><li><a href="./?p=content&amp;s=<?= e($k) ?>"><?= e($s[0]) ?></a></li><?php endforeach ?></ul>
  </div>
</div>
<?php page('Dashboard', (string) ob_get_clean(), 'home');
