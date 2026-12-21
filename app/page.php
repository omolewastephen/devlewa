<?php
/* The site page. Built into index.html by render_site(); edit the content in /admin. $c is the content. */
declare(strict_types=1);

$m = $c['meta']; $ct = $c['contact']; $h = $c['hero']; $est = $c['estimating']; $rs = $c['restoration'];
$mt = $c['meet']; $sv = $c['services']; $bd = $c['builder']; $ak = $c['ask']; $pr = $c['process'];
$ab = $c['about']; $cl = $c['close'];
$wa = 'https://wa.me/' . preg_replace('/\D/', '', $ct['whatsapp']);
$icon = fn (string $id) => '<svg class="i" aria-hidden="true"><use href="#i-' . e($id) . '"/></svg>';
$bars = fn (int $n) => str_repeat('<i></i>', $n);
[$phW, $phH] = img_dims($h['phone_image']);
[$lpW, $lpH] = img_dims($h['laptop_image']);
[$abW, $abH] = img_dims($ab['photo']);
[$ogW, $ogH] = img_dims($m['og_image']);
$dColours = ['pink', 'blue', 'yellow', 'green', 'orange', 'purple'];
$count = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight'];
?><!DOCTYPE html>
<html lang="en">
<head>
<script>document.documentElement.classList.add('js')</script>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(plain($m['title'])) ?></title>
<meta name="description" content="<?= e(plain($m['description'])) ?>">
<meta name="theme-color" content="#05070c">
<meta property="og:site_name" content="<?= e(plain($m['title'])) ?>">
<meta property="og:title" content="<?= e(plain($m['og_title'])) ?>">
<meta property="og:description" content="<?= e(plain($m['og_description'])) ?>">
<meta property="og:url" content="<?= e(SITE_URL) ?>">
<meta property="og:type" content="website">
<meta property="og:image" content="<?= e(SITE_URL . $m['og_image']) ?>">
<?php if ($ogW): ?><meta property="og:image:width" content="<?= $ogW ?>">
<meta property="og:image:height" content="<?= $ogH ?>">
<?php endif ?><meta property="og:image:alt" content="<?= e(plain($m['og_image_alt'])) ?>">
<meta name="twitter:card" content="summary_large_image">
<?php if (trim($m['twitter'] ?? '') !== ''): ?><meta name="twitter:site" content="<?= e($m['twitter']) ?>">
<?php endif ?><link rel="canonical" href="<?= e(SITE_URL) ?>">
<link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
<link rel="preload" href="assets/fonts/mona-sans-latin-600-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="assets/fonts/mona-sans-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e($h['phone_image']) ?>" as="image">
<link rel="stylesheet" href="assets/vendor/lenis.css">
<link rel="stylesheet" href="<?= e(v('assets/css/style.css')) ?>">
</head>
<body>

<a class="skip" href="#main">Skip to content</a>

<?php readfile(APP . '/partials/defs.svg') ?>

<header class="nav" id="nav">
  <div class="nav-in">
    <a class="logo" href="#top" aria-label="Dev Lewa, back to top"><svg class="logo-mark" aria-hidden="true"><use href="#logo-mark"/></svg><span class="logo-word" aria-hidden="true">DEV<br>LEWA</span></a>
    <button type="button" class="menu-btn" id="menu-btn" aria-expanded="false" aria-controls="menu" aria-label="Menu"><?= $icon('menu') ?><?= $icon('close') ?></button>
    <nav aria-label="Main" id="menu">
      <a href="#services"><?= $icon('layers') ?>Services</a>
      <a href="#estimating"><?= $icon('clipboard') ?>Estimating</a>
      <a href="#ask"><?= $icon('chat') ?>Ask</a>
      <a href="#process"><?= $icon('route') ?>Process</a>
      <a href="#about"><?= $icon('user') ?>About</a>
    </nav>
    <p class="nav-time"><time id="nav-time">--:--</time> in Lagos</p>
    <a class="pill small" href="#build"><?= e($c['nav']['cta']) ?><?= $icon('arrow') ?></a>
  </div>
</header>

<main id="main">

<!-- 1. The scroll moment: a phone rises showing a real site, the site scrolls as the story is told, a laptop joins it -->
<section class="stage hero dark" id="top" aria-labelledby="hero-h">
  <div class="pin">
    <div class="hero-copy" id="hero-copy">
      <h1 id="hero-h"><?= rich($h['title'], $c) ?></h1>
      <p class="hero-sub"><?= rich($h['sub'], $c) ?></p>
      <p class="hint" aria-hidden="true"><span class="hint-line"></span><?= e($h['hint']) ?></p>
    </div>

    <div class="glow" id="glow" aria-hidden="true"></div>
    <div class="rig" id="rig" aria-hidden="true">
      <div class="laptop" id="laptop">
        <div class="lid">
          <div class="lap-screen"><img src="<?= e($h['laptop_image']) ?>" alt="" width="<?= $lpW ?>" height="<?= $lpH ?>" decoding="async"></div>
        </div>
        <div class="base"></div>
      </div>

      <div class="phone hero-phone" id="phone">
        <div class="island"></div>
        <div class="screen site-screen">
          <div class="sbar"><span>9:41</span><span class="sig"></span></div>
          <div class="site"><img id="site-shot" src="<?= e($h['phone_image']) ?>" alt="" width="<?= $phW ?>" height="<?= $phH ?>" decoding="async"></div>
        </div>
      </div>
    </div>

    <div class="chapter" id="chapter" aria-live="polite">
      <p class="ch-count" aria-hidden="true"><span id="ch-n">1</span> of <?= count($h['chapters']) ?>, <?= e($h['chapter_label']) ?></p>
      <h2 class="ch-title" id="ch-title"><?= e($h['chapters'][0]['title'] ?? '') ?></h2>
      <p class="ch-body" id="ch-body"></p>
      <div class="ch-bars" aria-hidden="true"><?= $bars(count($h['chapters'])) ?></div>
    </div>

    <div class="finale" id="finale">
      <h2><?= rich($h['finale_title'], $c) ?></h2>
      <p class="fine"><?= rich($h['finale_text'], $c) ?></p>
    </div>
  </div>
</section>

<!-- 2. Statement: words light up as you read -->
<section class="statement sun" aria-label="About my work">
  <p class="words" id="words"><?= e(plain($c['statement']['text'])) ?></p>
</section>

<!-- 3. Estimating: a floor plan sketches itself, the damage is marked, the estimate fills in -->
<section class="stage est dark" id="estimating" aria-labelledby="est-h">
  <div class="pin est-pin">
    <div class="est-copy">
      <h2 id="est-h"><?= rich($est['title'], $c) ?></h2>
      <p class="est-sub"><?= rich($est['sub'], $c) ?></p>
      <div class="disc" id="disc" role="group" aria-label="Choose a loss type"></div>
      <p class="route-count" aria-hidden="true">Step <span id="est-n">1</span> of <?= count($est['steps']) ?></p>
      <div class="step est-step" aria-live="polite"><h3 id="est-title"><?= e($est['steps'][0]['title'] ?? '') ?></h3><p id="est-body"></p><p class="est-tool" id="est-tool"></p></div>
      <div class="ch-bars" id="est-bars" aria-hidden="true"><?= $bars(count($est['steps'])) ?></div>
    </div>
    <div class="bench" id="bench" aria-hidden="true">
      <div class="bench-head"><b id="bench-type"><?= e($est['losses'][0]['name'] ?? '') ?></b><span>Sample job, not a real claim</span></div>
      <svg class="plan" id="plan" viewBox="0 0 600 360">
        <g id="damage"></g>
        <path class="wall" pathLength="1" d="M20 20 H580 V340 H20 Z"/>
        <path class="wall" pathLength="1" d="M260 20 V150 M260 190 V340"/>
        <path class="wall" pathLength="1" d="M260 200 H380 M420 200 H580"/>
        <path class="wall" pathLength="1" d="M460 200 V250 M460 290 V340"/>
        <path class="swing" d="M260 150 A40 40 0 0 0 220 190 M380 200 A40 40 0 0 1 420 160 M460 250 A40 40 0 0 1 500 290"/>
        <g class="room"><text x="140" y="172" text-anchor="middle">Living room</text><text class="dim" x="140" y="192" text-anchor="middle">14′ × 18′</text></g>
        <g class="room"><text x="420" y="102" text-anchor="middle">Kitchen</text><text class="dim" x="420" y="122" text-anchor="middle">13′ × 10′</text></g>
        <g class="room"><text x="360" y="262" text-anchor="middle">Bedroom</text><text class="dim" x="360" y="282" text-anchor="middle">12′ × 11′</text></g>
        <g class="room"><text x="520" y="312" text-anchor="middle">Bath</text><text class="dim" x="520" y="330" text-anchor="middle">8′ × 11′</text></g>
        <g id="points"></g>
      </svg>
      <ol class="sheet" id="sheet"></ol>
      <div class="bench-foot"><span id="bench-count">0 line items</span><span class="ready">Ready for review</span></div>
    </div>
  </div>
</section>

<!-- 4. Disciplines and tools -->
<section class="restore light" id="restoration" aria-labelledby="restore-h">
  <div class="wrap">
    <h2 id="restore-h" data-reveal><?= rich($rs['title'], $c) ?></h2>
    <p class="lead" data-reveal style="--i:1"><?= rich($rs['lead'], $c) ?></p>
    <ul class="disciplines">
<?php foreach ($rs['disciplines'] as $i => $d): ?>
      <li data-reveal style="<?= $i % 3 ? '--i:' . ($i % 3) . ';' : '' ?>--d:var(--<?= $dColours[$i % 6] ?>)"><h3><?= e($d['name']) ?></h3><p><?= rich($d['text'], $c) ?></p></li>
<?php endforeach ?>
    </ul>
    <div class="tools" data-reveal>
      <h3><?= e($rs['tools_title']) ?></h3>
      <ul class="chips">
        <?php foreach ($rs['tools'] as $t): ?><li><?= e($t) ?></li><?php endforeach ?>

      </ul>
      <p class="consult"><?= rich($rs['consult'], $c) ?></p>
    </div>
  </div>
</section>

<!-- 5. Where the two trades meet -->
<section class="meet mintband" id="meet" aria-labelledby="meet-h">
  <div class="wrap">
    <h2 id="meet-h" data-reveal><?= rich($mt['title'], $c) ?></h2>
    <p class="lead" data-reveal style="--i:1"><?= rich($mt['lead'], $c) ?></p>
    <ul class="meet-grid">
<?php foreach ($mt['cards'] as $i => $k): ?>
      <li data-k="<?= e($k['service']) ?>" data-reveal<?= $i ? ' style="--i:' . $i . '"' : '' ?>><span class="tag"><?= e($k['tag']) ?></span><h3><?= e($k['title']) ?></h3><p><?= rich($k['text'], $c) ?></p></li>
<?php endforeach ?>
    </ul>
    <a class="pill big" href="#build" data-reveal><?= e($mt['cta']) ?><?= $icon('arrow') ?></a>
  </div>
</section>

<!-- 6. Sideways reel of services -->
<section class="stage reel light" id="services" aria-labelledby="svc-h">
  <div class="pin reel-pin">
    <div class="reel-intro">
      <h2 id="svc-h"><?= rich($sv['title'], $c) ?></h2>
      <p class="reel-sub"><?= str_replace(' + ', ' <span class="plus-inline" aria-hidden="true">+</span> ', rich($sv['sub'], $c)) ?></p>
      <p class="reel-count" aria-hidden="true"><span id="reel-n">1</span> of <?= count($sv['items']) ?> <span class="bar"><span id="reel-bar"></span></span></p>
    </div>
    <ol class="rtrack" id="reel-track"></ol>
  </div>
</section>

<!-- 7. Project builder -->
<section class="build light" id="build" aria-labelledby="build-h">
  <div class="wrap">
    <h2 id="build-h" data-reveal><?= rich($bd['title'], $c) ?></h2>
    <p class="lead" data-reveal style="--i:1"><?= rich($bd['lead'], $c) ?></p>
    <div class="build-grid">
      <form class="choices" id="choices" onsubmit="return false">
        <fieldset data-reveal>
          <legend>What do you need?</legend>
          <p class="hint-s">Choose as many as you like.</p>
          <div class="opts" id="opt-need"></div>
        </fieldset>
        <fieldset data-reveal>
          <legend>Where is it today?</legend>
          <div class="opts" id="opt-stage"></div>
        </fieldset>
        <fieldset data-reveal>
          <legend>When would you like to start?</legend>
          <div class="opts" id="opt-when"></div>
        </fieldset>
        <div class="field" data-reveal>
          <label for="note">Anything else? <span>Optional</span></label>
          <textarea id="note" rows="3" maxlength="400" placeholder="A link, a deadline, who it’s for"></textarea>
        </div>
        <div class="field-row" data-reveal>
          <div class="field">
            <label for="lead-name">Your name <span>Optional</span></label>
            <input id="lead-name" type="text" maxlength="80" autocomplete="name">
          </div>
          <div class="field">
            <label for="lead-contact">Email or phone <span>Optional</span></label>
            <input id="lead-contact" type="text" maxlength="120" autocomplete="email">
          </div>
        </div>
        <div class="hp" aria-hidden="true"><label for="lead-web">Leave this empty</label><input id="lead-web" type="text" tabindex="-1" autocomplete="off"></div>
      </form>

      <aside class="summary" aria-labelledby="sum-h">
        <div class="sum-card dark">
          <h3 id="sum-h">Your project</h3>
          <ul class="sum-list" id="sum-list"></ul>
          <p class="sum-empty" id="sum-empty">Pick what you need and it will appear here.</p>
          <div class="sum-msg">
            <p class="sum-label">Your message</p>
            <p class="msg-preview" id="msg-preview"></p>
          </div>
          <a class="pill big wa" id="send" href="<?= e($wa) ?>"><?= $icon('chat') ?>Send on WhatsApp</a>
          <button type="button" class="pill ghost" id="copy"><?= $icon('copy') ?>Copy message</button>
          <p class="sum-note" id="copy-note" role="status"></p>
        </div>
      </aside>
    </div>
  </div>
</section>

<!-- 8. Ask: a scripted assistant in a phone -->
<section class="ask light lav" id="ask" aria-labelledby="ask-h">
  <div class="wrap ask-grid">
    <div class="ask-copy">
      <h2 id="ask-h" data-reveal><?= rich($ak['title'], $c) ?></h2>
      <p class="lead" data-reveal style="--i:1"><?= rich($ak['lead'], $c) ?></p>
      <p class="fine" data-reveal style="--i:2"><?= rich($ak['fine'], $c) ?></p>
    </div>
    <div class="phone chat-phone">
      <div class="island"></div>
      <div class="screen chat">
        <div class="sbar"><span>9:41</span><span class="sig"></span></div>
        <div class="chat-head"><span class="avatar">DL</span><b><?= e($ak['name']) ?></b><small>Usually answers in a second</small></div>
        <div class="log" id="log" role="log" aria-live="polite" data-lenis-prevent></div>
        <div class="sugg" id="sugg" data-lenis-prevent></div>
        <form class="ask-form" id="ask-form" autocomplete="off">
          <label class="sr" for="q">Your question</label>
          <input id="q" name="q" type="text" maxlength="200" enterkeyhint="send" placeholder="Message">
          <button type="submit" class="send" aria-label="Send"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg></button>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- 9. Process: a line that draws itself -->
<?php $stepNames = array_map(fn ($s) => strtolower($s['title']), $pr['steps']); ?>
<section class="stage route dark" id="process" aria-labelledby="proc-h">
  <div class="pin route-pin">
    <div class="route-copy">
      <h2 id="proc-h"><?= rich($pr['title'], $c) ?></h2>
      <p class="route-count" aria-hidden="true">Step <span id="step-n">1</span> of <?= count($pr['steps']) ?></p>
      <div class="step" aria-live="polite"><h3 id="step-title"><?= e($pr['steps'][0]['title'] ?? '') ?></h3><p id="step-body"></p></div>
      <div class="ch-bars" id="step-bars" aria-hidden="true"><?= $bars(count($pr['steps'])) ?></div>
    </div>
    <svg class="route-svg" viewBox="0 0 1200 520" role="img" aria-label="A line drawn through <?= strtolower($count[count($stepNames)] ?? (string) count($stepNames)) ?> steps: <?= e(implode(', ', $stepNames)) ?>.">
      <path class="ghost" d="M40 420 C 200 420, 220 150, 380 170 S 560 420, 720 360 S 900 110, 1040 140 S 1160 260, 1160 260"/>
      <path class="ink" id="route-ink" pathLength="1" d="M40 420 C 200 420, 220 150, 380 170 S 560 420, 720 360 S 900 110, 1040 140 S 1160 260, 1160 260"/>
      <g id="route-nodes"></g>
      <g class="rider" id="rider"><circle r="16" class="halo"/><circle r="6" class="dot"/></g>
    </svg>
  </div>
</section>

<!-- 10. About -->
<section class="about light" id="about" aria-labelledby="about-h">
  <div class="wrap about-grid">
    <div class="mono" data-reveal><img src="<?= e($ab['photo']) ?>" width="<?= $abW ?>" height="<?= $abH ?>" alt="<?= e($ab['photo_alt']) ?>"></div>
    <div>
      <h2 id="about-h" data-reveal><?= rich($ab['title'], $c) ?></h2>
      <p class="lead" data-reveal style="--i:1"><?= rich($ab['lead'], $c) ?></p>
<?php if (trim($ab['note']) !== ''): ?>
      <p data-reveal style="--i:2"><?= rich($ab['note'], $c) ?></p>
<?php endif ?>
      <dl class="spec" data-reveal style="--i:3">
<?php foreach ($ab['facts'] as $f): ?>
        <div><dt><?= $icon($f['icon']) ?><?= e($f['label']) ?></dt><dd><?= rich($f['value'], $c) ?></dd></div>
<?php endforeach ?>
      </dl>
    </div>
  </div>
</section>

<!-- 11. Close -->
<section class="close pinkband" id="contact" aria-labelledby="close-h">
  <div class="wrap">
    <div class="fit-box"><h2 class="wordmark" id="close-h"><?= e(plain($cl['title'])) ?></h2></div>
    <div class="close-row">
      <p class="lead"><?= rich($cl['lead'], $c) ?></p>
      <div class="close-actions">
        <a class="pill big" href="<?= e($wa) ?>"><?= $icon('chat') ?><?= e($cl['whatsapp_label']) ?></a>
<?php if (trim($ct['email']) !== ''): ?>
        <a class="pill ghost" href="mailto:<?= e($ct['email']) ?>"><?= $icon('mail') ?><?= e($ct['email']) ?></a>
<?php endif ?>
        <button type="button" class="pill ghost" id="share"><?= $icon('share') ?><?= e($cl['share_label']) ?></button>
      </div>
    </div>
    <p class="sum-note" id="share-note" role="status"></p>
    <ul class="social" id="social"></ul>
  </div>
</section>

<!-- 12. Thanks: the letters drop in as balls -->
<section class="thanks dark" id="thanks" aria-labelledby="thanks-h">
  <h2 class="sr" id="thanks-h">Thank you for scrolling.</h2>
  <div class="pit" id="pit">
    <canvas id="balls" aria-hidden="true"></canvas>
  </div>
  <div class="wrap thanks-row">
    <p class="fine" id="pit-hint"><?= e($c['thanks']['hint']) ?></p>
    <button type="button" class="pill ghost small" id="redrop"><?= $icon('redo') ?>Drop them again</button>
  </div>
</section>

</main>

<footer class="foot dark">
  <div class="wrap foot-row">
    <p>© <span id="year"><?= date('Y') ?></span> <?= e($c['footer']['text']) ?></p>
    <p>It’s <time id="foot-time">--:--</time> here<span id="diff"></span>.</p>
    <p><a href="#top">Back to top<?= $icon('arrow-up') ?></a></p>
  </div>
</footer>

<script src="assets/vendor/lenis.min.js"></script>
<script src="<?= e(v('assets/js/content.js')) ?>"></script>
<script src="<?= e(v('assets/js/main.js')) ?>"></script>
<script src="<?= e(v('assets/js/thanks.js')) ?>"></script>
</body>
</html>
