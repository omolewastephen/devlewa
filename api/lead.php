<?php
/* Saves a project-builder brief as a lead. Called by the site when a visitor presses
   "Send on WhatsApp" or "Copy message". One lead per visit: a second send updates it. */
declare(strict_types=1);

$local = __DIR__ . '/../app/bootstrap.php';
require is_file($local) ? $local : dirname(__DIR__, 2) . '/devlewa-app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

function reply(int $code, array $body): void { http_response_code($code); echo json_encode($body); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(405, ['ok' => false]);

// Same-site only: browsers send Origin on these requests
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';
if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', $host)) reply(403, ['ok' => false]);

$raw = file_get_contents('php://input', false, null, 0, 16384);
$in = json_decode((string) $raw, true);
if (!is_array($in)) reply(400, ['ok' => false]);

// Bots fill every field; people never see this one
if (trim((string) ($in['website'] ?? '')) !== '') reply(200, ['ok' => true]);

$str = function ($v, int $max): string {
    $v = is_string($v) ? $v : '';
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', str_replace("\r", '', $v)) ?? '';
    return mb_substr(trim($v), 0, $max);
};
$cid = preg_replace('/[^a-z0-9]/', '', strtolower((string) ($in['cid'] ?? '')));
if (strlen($cid) < 8) reply(400, ['ok' => false]);

$lead = [
    'need' => array_slice(array_values(array_filter(array_map(fn ($x) => $str($x, 60), is_array($in['need'] ?? null) ? $in['need'] : []))), 0, 8),
    'stage' => $str($in['stage'] ?? '', 80),
    'when' => $str($in['when'] ?? '', 80),
    'note' => $str($in['note'] ?? '', 400),
    'name' => $str($in['name'] ?? '', 80),
    'contact' => $str($in['contact'] ?? '', 120),
    'message' => $str($in['message'] ?? '', 1500),
    'channel' => ($in['channel'] ?? '') === 'copy' ? 'copy' : 'whatsapp',
];
if ($lead['message'] === '') reply(400, ['ok' => false]);

$key = substr(hash('sha256', $cid), 0, 16);
$isNew = false;
$found = update_json(DATA . '/leads.json', function (&$leads) use ($key, $lead, &$isNew) {
    foreach ($leads as &$l) {
        if (($l['cid'] ?? '') === $key && strtotime($l['created']) > time() - 86400) {
            $l = array_merge($l, $lead, ['updated' => date('c')]);
            return true;
        }
    }
    unset($l);
    return false;
});

if (!$found) {
    if (!rate_ok('lead', 12, 3600)) reply(429, ['ok' => false]);
    update_json(DATA . '/leads.json', function (&$leads) use ($key, $lead) {
        $leads[] = ['id' => bin2hex(random_bytes(6)), 'cid' => $key, 'created' => date('c'), 'status' => 'new', 'notes' => ''] + $lead;
        if (count($leads) > 2000) $leads = array_slice($leads, -2000);
    });
    $isNew = true;
}

// Optional email alert for new leads (set in Admin > Settings)
$to = get_config()['notify_email'] ?? '';
if ($isNew && $to && filter_var($to, FILTER_VALIDATE_EMAIL)) {
    $who = $lead['name'] ?: 'Someone';
    $body = "$who sent a brief from devlewa.online.\n\n" . $lead['message']
        . "\n\nContact: " . ($lead['contact'] ?: 'not given (check WhatsApp)')
        . "\nOpen it: " . SITE_URL . "admin/?p=leads\n";
    $from = 'devlewa.online <hello@devlewa.online>';
    @mail($to, mb_encode_mimeheader('New lead: ' . mb_substr(implode(', ', $lead['need']) ?: 'a project', 0, 60), 'UTF-8'), $body,
        "From: $from\r\nContent-Type: text/plain; charset=utf-8\r\nX-Mailer: devlewa", '-fhello@devlewa.online');
}

reply(200, ['ok' => true]);
