{
  /* =========================================================
     Helpers (scroll math from the engine pattern)
     ========================================================= */
  const $ = (id) => document.getElementById(id);
  const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
  const range = (v, a, b) => clamp((v - a) / (b - a));
  const easeOut = (t) => 1 - (1 - t) ** 3;
  const smooth = (t) => t * t * (3 - 2 * t);
  const calm = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const hover = matchMedia("(hover: hover)").matches;
  const narrow = () => innerWidth <= 900;
  const WA = "2349132223179";

  /* =========================================================
     Content
     ========================================================= */

  // Five kinds of work. id, card title, card text, who it suits, drawing, viewBox, phrase for the message
  const SERVICES = [
    ["product", "Product development", "Turning an idea into a first version people can use, then making it better: scope, user flows, prototypes, the build and what comes after launch.", "For founders with an idea, a spreadsheet or a half-built app.", "s-prod", "0 0 250 182", "product development"],
    ["web", "Web development", "Fast websites and web apps, from company sites and online stores to dashboards and internal tools, built for phones first.", "For businesses that sell, book or serve customers online.", "s-web", "0 0 330 232", "a web app or website"],
    ["mobile", "Mobile apps", "Apps for iOS and Android with login, payments, notifications and offline states handled, taken all the way through the app stores.", "For products people use every day, away from a desk.", "s-mob", "0 0 160 302", "a mobile app"],
    ["seo", "SEO", "SEO built in from the start: page speed, clean structure, sitemaps and structured data, so search engines read every page properly.", "For sites that need visitors without paying for ads.", "s-seo", "0 0 330 182", "SEO"],
    ["ai", "AI engineering", "Assistants that answer from your own documents and data, document processing, and automations wired into the tools you already use.", "For teams answering the same questions every day.", "s-ai", "0 0 340 182", "AI features"],
    ["est", "Restoration estimating", "Multi-discipline estimates for US restoration: rebuild, water mitigation, structural cleanup, mold remediation, fire and contents, plus consulting on how your team estimates.", "For contractors and restoration companies across the US.", "s-est", "0 0 330 232", "a restoration estimate"]
  ];

  // Hero chapters: what was built for oddwrist.com, each under the service it belongs to (service id, title, text)
  const CHAPTERS = [
    ["web", "Web development", "A custom WordPress theme and core plugin for oddwrist.com, a luxury watch store, built for phones first."],
    ["product", "Product development", "Checkout with Paystack, and redesigned My Account and order-tracking pages, so buyers can follow their watch without asking."],
    ["ai", "Automation", "Order confirmation, delivery thank-you and a 24-hour follow-up email send themselves through Brevo. Nobody sends them by hand."],
    ["seo", "SEO", "An engineered XML sitemap and a full SEO clean-up, so search engines can read every watch in the store."]
  ];

  const STEPS = [
    ["Discover", "We agree what problem the product solves, for whom, and what to build first."],
    ["Design", "Flows and screens you can click through before any code is written."],
    ["Build", "Working software in short rounds, with a preview you can try along the way."],
    ["Launch", "Release to the web or the app stores, with SEO and analytics checked."],
    ["Improve", "Fix, measure and add what real users ask for."]
  ];

  const STAGES = [
    ["idea", "Just an idea", "Nothing built yet"],
    ["designs", "Designs or a plan", "Sketches, screens or a brief"],
    ["live", "A live product", "It exists and needs work"],
    ["job", "A job to estimate", "A loss, a claim or a scope to review"]
  ];
  const WHEN = [
    ["now", "This month", "Ready to start"],
    ["soon", "In the next three months", "Planning ahead"],
    ["exploring", "Just exploring", "Getting a feel for it"]
  ];

  // Estimating stage. Areas are [x, y, w, h] on the 600 × 360 plan; points are [x, y, label].
  // Scope lines are typical items for each loss type, with sample quantities. No prices: this is not a real claim.
  const LOSSES = [
    ["water", "Water mitigation", "water",
      [[262, 22, 316, 176], [22, 196, 236, 142]],
      [[300, 62, "32%"], [512, 172, "41%"], [56, 300, "28%"], [196, 236, "19%"]],
      [["Extract water from carpeted floor", "312 SF"], ["Tear out wet drywall, 2′ flood cut", "64 LF"], ["Remove wet carpet pad", "312 SF"], ["Apply antimicrobial agent", "312 SF"], ["Air movers, per 24 hours", "6 × 3 days"], ["Dehumidifier, large, per 24 hours", "2 × 3 days"], ["Moisture readings and monitoring", "3 days"]]],
    ["fire", "Fire", "fire",
      [[262, 22, 316, 176], [262, 202, 196, 136]],
      [[520, 58, "Char"], [330, 230, "Smoke"], [150, 90, "Soot"]],
      [["Remove charred drywall and insulation", "96 SF"], ["Clean soot from walls and ceiling", "640 SF"], ["Seal smoke-stained surfaces", "640 SF"], ["Hydroxyl generator, per 24 hours", "2 × 3 days"], ["Thermal fog deodorization", "1,760 CF"], ["Clean and deodorize HVAC", "1 EA"], ["Board up kitchen window", "1 EA"]]],
    ["mold", "Mold remediation", "mold",
      [[462, 202, 116, 136]],
      [[478, 228, "Growth"], [478, 296, "Vanity wall"]],
      [["Containment: poly walls and zipper door", "1 EA"], ["Negative air machine, per 24 hours", "1 × 4 days"], ["Remove mold-affected drywall", "48 SF"], ["HEPA vacuum all surfaces", "220 SF"], ["Apply antimicrobial agent", "220 SF"], ["Post-remediation clearance test", "1 EA"]]],
    ["cleanup", "Structural cleanup", "clean",
      [[22, 22, 236, 316], [262, 22, 316, 176]],
      [[90, 70, "Debris"], [200, 290, "Debris"], [500, 150, "Silt line"]],
      [["Haul debris, per pickup load", "2 EA"], ["Remove and bag loose debris", "8 HR"], ["Clean structural framing", "420 SF"], ["HEPA vacuum floors and walls", "720 SF"], ["Sanitize surfaces", "720 SF"], ["Dumpster, 20 yard", "1 EA"]]],
    ["contents", "Contents", "contents",
      [],
      [[80, 76, "Sofa"], [200, 270, "TV and stand"], [320, 236, "Bed"], [420, 300, "Dresser"], [330, 58, "Dishes, 6 boxes"]],
      [["Inventory and photograph contents", "3 rooms"], ["Pack-out, medium box", "24 EA"], ["Move furniture out to storage", "6 EA"], ["Clean electronics", "3 EA"], ["Storage vault, per month", "2 EA"], ["Pack-back and reset", "3 rooms"]]],
    ["rebuild", "Rebuild", "rebuild",
      [[262, 22, 316, 176], [22, 196, 236, 142]],
      [[420, 60, "New cabinets"], [140, 300, "New flooring"]],
      [["Hang, tape and finish drywall", "128 SF"], ["Texture drywall to match", "128 SF"], ["Paint walls, two coats", "860 SF"], ["Base cabinets, install", "14 LF"], ["Baseboard, install", "64 LF"], ["Carpet and pad, install", "312 SF"], ["Final cleaning, construction", "830 SF"]]]
  ];
  const EST_STEPS = [
    ["Sketch", "Every room measured and drawn: walls, openings and ceiling height. Quantities come from the sketch, not a guess.", "DocuSketch, Xactimate sketch"],
    ["Document", "Photos, readings and notes for every affected area, tied to the room they came from.", "Encircle, MICA / Mitigate"],
    ["Scope", "Every line item the job needs, nothing padded and nothing missed, priced in the platform the job calls for.", "Xactimate, Fire N Ice, Estimate US"],
    ["Deliver", "A clean estimate with its sketch and photo report, ready for the adjuster or the homeowner.", "Ready for review"]
  ];

  // Add a URL to show a link; empty ones stay hidden.
  // [name, url, handle]; an empty url hides the link
  const SOCIAL = [
    ["GitHub", "https://github.com/omolewastephen", "@omolewastephen"],
    ["LinkedIn", "", ""],
    ["X", "https://x.com/official__lewa", "@official__lewa"],
    ["Instagram", "https://www.instagram.com/official_lewa/", "@official_lewa"],
  ];

  /* =========================================================
     Engine: one rAF loop, Lenis advanced first
     ========================================================= */
  const subs = new Set();
  let lenis = null;
  if (!calm && window.Lenis) lenis = new window.Lenis({ lerp: 0.09, smoothWheel: true, wheelMultiplier: 0.9 });
  const onFrame = (fn) => subs.add(fn);
  const loop = (t) => { lenis?.raf(t); subs.forEach((fn) => fn(t)); requestAnimationFrame(loop); };
  requestAnimationFrame(loop);

  const pinProgress = (el) => {
    const r = el.getBoundingClientRect();
    return { p: clamp(-r.top / Math.max(1, r.height - innerHeight)), r };
  };
  const drive = (el, render) => {
    let last = -1;
    onFrame(() => {
      const { p, r } = pinProgress(el);
      if (r.bottom < 0 || r.top > innerHeight) return;
      if (Math.abs(p - last) < 0.00005) return;
      last = p;
      render(p, r);
    });
  };

  // In-page links glide through Lenis
  document.addEventListener("click", (e) => {
    const a = e.target.closest('a[href^="#"]');
    if (!a) return;
    const id = a.getAttribute("href");
    const target = id === "#top" ? 0 : document.querySelector(id);
    if (target == null) return;
    e.preventDefault();
    if (lenis) lenis.scrollTo(target, { duration: 1.6 });
    else if (typeof target === "number") scrollTo(0, 0);
    else target.scrollIntoView();
    if (typeof target === "number" || id === "#main") return;
    target.setAttribute("tabindex", "-1");
    target.focus({ preventScroll: true });
  });

  /* =========================================================
     Nav: hide going down, show going up, mark the section in view
     ========================================================= */
  const nav = $("nav");
  let lastY = scrollY;
  onFrame(() => {
    const y = scrollY;
    if (Math.abs(y - lastY) < 6) return;
    nav.classList.toggle("hide", y > lastY && y > 160);
    lastY = y;
  });
  nav.addEventListener("focusin", () => nav.classList.remove("hide"));
  // Phone menu: a button opens the links; a link, Escape or scrolling away closes it
  const menuBtn = $("menu-btn");
  const setMenu = (open) => { nav.classList.toggle("open", open); menuBtn.setAttribute("aria-expanded", open); menuBtn.setAttribute("aria-label", open ? "Close menu" : "Menu"); };
  menuBtn.addEventListener("click", () => setMenu(!nav.classList.contains("open")));
  $("menu").addEventListener("click", (e) => { if (e.target.closest("a")) setMenu(false); });
  addEventListener("keydown", (e) => { if (e.key === "Escape" && nav.classList.contains("open")) { setMenu(false); menuBtn.focus(); } });
  onFrame(() => { if (nav.classList.contains("hide") && nav.classList.contains("open")) setMenu(false); });
  const navLinks = [...nav.querySelectorAll("nav a")];
  const spy = new IntersectionObserver((list) => {
    list.forEach((e) => {
      if (!e.isIntersecting) return;
      navLinks.forEach((a) => a.toggleAttribute("aria-current", a.getAttribute("href") === "#" + e.target.id));
    });
  }, { rootMargin: "-45% 0px -50% 0px" });
  navLinks.forEach((a) => { const s = document.querySelector(a.getAttribute("href")); if (s) spy.observe(s); });

  /* =========================================================
     1. Hero stage
     0.00–0.12  headline lifts away
     0.03–0.26  the phone rises out of the dark showing oddwrist.com
     0.22–0.80  the site scrolls inside the phone while four chapters say what was built
     0.80–0.95  the phone steps aside and a laptop joins it with the desktop site
     ========================================================= */
  const hero = $("top"), copy = $("hero-copy"), phone = $("phone"), laptop = $("laptop"), glow = $("glow");
  const chapter = $("chapter"), finale = $("finale"), shot = $("site-shot");
  const chBars = [...chapter.querySelectorAll(".ch-bars i")];

  const tilt = { x: 0, y: 0, tx: 0, ty: 0 };
  if (hover && !calm) {
    hero.addEventListener("pointermove", (e) => {
      tilt.tx = (e.clientX / innerWidth - 0.5) * 2;
      tilt.ty = (e.clientY / innerHeight - 0.5) * 2;
    });
    hero.addEventListener("pointerleave", () => { tilt.tx = 0; tilt.ty = 0; });
  }

  let chapterNow = -1, heroP = 0;
  const showChapter = (i) => {
    if (i === chapterNow) return;
    chapterNow = i;
    chapter.classList.add("swap");
    $("ch-n").textContent = i + 1;
    hero.dataset.k = CHAPTERS[i][0];
    $("ch-title").textContent = CHAPTERS[i][1];
    $("ch-body").textContent = CHAPTERS[i][2];
    chBars.forEach((b, j) => { b.classList.toggle("on", j < i); b.classList.toggle("now", j === i); });
    requestAnimationFrame(() => requestAnimationFrame(() => chapter.classList.remove("swap")));
  };
  showChapter(0);

  const renderHero = () => {
    const p = heroP, vw = innerWidth, vh = innerHeight, small = narrow();
    const out = smooth(range(p, 0, 0.12));
    copy.style.opacity = String(1 - out);
    copy.style.transform = `translate3d(0, ${-out * 8}vh, 0) scale(${1 - out * 0.05})`;
    copy.style.visibility = out >= 1 ? "hidden" : "";

    const r = easeOut(range(p, 0.03, 0.26));
    const f = easeOut(range(p, 0.8, 0.95));
    const ty = (1 - r) * vh * 0.95;
    const rx = (1 - r) * 26 - tilt.y * 5 * r;
    const ry = tilt.x * 9 * r;
    // Desktop finale: the laptop settles just below the finale headline, shrinking if the window is short,
    // and the phone lines its bottom up with the laptop's.
    const fb = finale.offsetTop + finale.offsetHeight + 28;
    const lh = laptop.offsetHeight, ph = phone.offsetHeight;
    const fitL = Math.min(1, (vh - fb - 24) / lh);
    const lapTop = (vh - lh) / 2 + (lh * (1 - fitL)) / 2;
    const lapShift = Math.max(0, fb - lapTop);
    const lapBottom = lapTop + lapShift + lh * fitL;

    let x = 0, y = ty, s = 0.88 + 0.12 * r;
    if (small) {
      // Phones: the laptop sits at the top, the phone overlaps its corner and stops above the headline
      const rigTop = vh * 0.12, finTop = finale.offsetTop - 20;
      const sS = clamp((finTop - (rigTop + lh - 70)) / ph, 0.3, 0.58);
      const yS = finTop - ph * sS - (rigTop + (ph * (1 - sS)) / 2);
      x = f * vw * 0.26; y += f * yS; s = s * (1 - f) + sS * f;
    }
    else {
      s *= 1 - f * (1 - Math.min(0.8, ((lh * fitL) / ph) * 1.05));
      x = -f * vw * 0.27;
      y += f * (lapBottom - (ph * s) / 2 - vh / 2);
    }
    phone.style.transform = `translate3d(${x}px, ${y}px, 0) rotateX(${rx}deg) rotateY(${ry}deg) scale(${s})`;

    laptop.style.opacity = String(f);
    glow.style.opacity = String(0.5 * smooth(range(p, 0.06, 0.26)) * (1 - 0.6 * f));
    const lx = small ? 0 : (1 - f) * vw * 0.4 + f * vw * 0.06;
    const ly = small ? (1 - f) * vh * 0.2 : (1 - f) * vh * 0.06 + f * lapShift;
    const ls = (0.92 + 0.08 * f) * (small ? 1 : 1 - f * (1 - fitL));
    laptop.style.transform = `translate3d(${lx}px, ${ly}px, 0) scale(${ls})`;
    // The real site scrolls inside the phone as the chapters are told
    const travel = Math.max(0, shot.offsetHeight - shot.parentElement.clientHeight);
    shot.style.transform = `translate3d(0, ${-smooth(range(p, 0.22, 0.8)) * travel}px, 0)`;

    const vis = range(p, 0.24, 0.28) * (1 - range(p, 0.78, 0.82));
    chapter.style.opacity = String(vis);
    chapter.style.visibility = vis <= 0 ? "hidden" : "";
    const fin = range(p, 0.84, 0.94);
    finale.style.opacity = String(fin);
    finale.style.transform = `translate3d(0, ${(1 - fin) * 20}px, 0)`;

    const n = CHAPTERS.length;
    showChapter(Math.min(n - 1, Math.floor(range(p, 0.27, 0.79) * n)));
  };
  drive(hero, (p) => { heroP = p; renderHero(); });
  onFrame(() => {
    if (!hover || calm) return;
    const dx = tilt.tx - tilt.x, dy = tilt.ty - tilt.y;
    if (Math.abs(dx) + Math.abs(dy) < 0.001) return;
    tilt.x += dx * 0.08; tilt.y += dy * 0.08;
    const r = hero.getBoundingClientRect();
    if (r.bottom > 0 && r.top < innerHeight) renderHero();
  });
  addEventListener("resize", renderHero);
  shot.addEventListener("load", renderHero);
  renderHero();

  /* =========================================================
     2. Statement: words light up as you read
     ========================================================= */
  const words = $("words");
  const wordList = words.textContent.trim().split(/\s+/);
  words.innerHTML = wordList.map((w) => `<span>${w}</span> `).join("");
  const wordEls = [...words.children];
  let litNow = -1;
  if (calm) wordEls.forEach((w) => w.classList.add("lit"));
  else onFrame(() => {
    const r = words.getBoundingClientRect(), vh = innerHeight;
    if (r.bottom < -vh || r.top > vh * 1.5) return;
    const k = clamp((vh * 0.82 - r.top) / (r.height + vh * 0.25));
    const n = Math.round(k * wordEls.length);
    if (n === litNow) return;
    litNow = n;
    wordEls.forEach((w, i) => w.classList.toggle("lit", i < n));
  });

  /* =========================================================
     3. Estimating: the sketch draws, the damage is marked, the scope fills in
     0.04–0.30  walls draw, rooms and sizes appear       (Sketch)
     0.30–0.48  affected areas and readings are marked   (Document)
     0.48–0.84  line items arrive one by one              (Scope)
     0.86–0.94  ready for review                          (Deliver)
     ========================================================= */
  const est = $("estimating"), plan = $("plan"), bench = $("bench"), sheet = $("sheet");
  const walls = [...plan.querySelectorAll(".wall")];
  const damage = $("damage"), points = $("points"), discBox = $("disc");
  const estBox = $("est-title").parentElement, estBars = [...$("est-bars").children];
  discBox.innerHTML = LOSSES.map(([id, name], i) => `<button type="button" data-l="${id}" aria-pressed="${i === 0}">${name}</button>`).join("");
  let loss = LOSSES[0], estP = 0, estStep = -1;
  const svgNS = "http://www.w3.org/2000/svg";
  const drawLoss = () => {
    const [, name, tone, areas, pts, lines] = loss;
    $("bench-type").textContent = name;
    damage.innerHTML = areas.map(([x, y, w, h]) => `<rect class="area t-${tone}" x="${x}" y="${y}" width="${w}" height="${h}" rx="4"/>`).join("")
      + (tone === "mold" ? '<rect class="contain" x="452" y="194" width="134" height="152" rx="6"/>' : "");
    points.innerHTML = pts.map(([x, y, label], i) => `<g class="pt t-${tone}" style="--i:${i}"><circle cx="${x}" cy="${y}" r="7"/><text x="${x + 12}" y="${y + 4}">${label}</text></g>`).join("");
    sheet.innerHTML = lines.map(([what, qty], i) => `<li><i>${String(i + 1).padStart(2, "0")}</i><span>${what}</span><b>${qty}</b></li>`).join("");
    renderEst(true);
  };
  const renderEst = (force) => {
    const p = calm ? 1 : estP;
    const u1 = range(p, 0.04, 0.3), u2 = range(p, 0.3, 0.48), u3 = range(p, 0.48, 0.84), u4 = range(p, 0.86, 0.94);
    walls.forEach((w, i) => { w.style.strokeDashoffset = String(1 - clamp(u1 * walls.length - i)); });
    plan.classList.toggle("drawn", u1 >= 1);
    damage.style.opacity = String(u2 * 0.9);
    [...points.children].forEach((g, i) => g.classList.toggle("in", u2 >= (i + 1) / (points.children.length + 1)));
    const items = [...sheet.children], shown = Math.ceil(u3 * items.length - 0.001);
    items.forEach((li, i) => li.classList.toggle("in", i < shown));
    $("bench-count").textContent = `${Math.max(0, shown)} of ${items.length} line items`;
    bench.classList.toggle("done", u4 >= 1);
    const step = u4 > 0 ? 3 : u3 > 0 ? 2 : u2 > 0 ? 1 : 0;
    if (step !== estStep || force) {
      if (step !== estStep) estBox.classList.add("swap");
      estStep = step;
      $("est-n").textContent = step + 1;
      $("est-title").textContent = EST_STEPS[step][0];
      $("est-body").textContent = EST_STEPS[step][1];
      $("est-tool").textContent = EST_STEPS[step][2];
      estBars.forEach((b, j) => { b.classList.toggle("on", j < step); b.classList.toggle("now", j === step); });
      requestAnimationFrame(() => requestAnimationFrame(() => estBox.classList.remove("swap")));
    }
  };
  discBox.addEventListener("click", (e) => {
    const b = e.target.closest("button");
    if (!b) return;
    discBox.querySelectorAll("button").forEach((x) => x.setAttribute("aria-pressed", x === b));
    loss = LOSSES.find((l) => l[0] === b.dataset.l);
    drawLoss();
  });
  drive(est, (p) => { estP = p; renderEst(); });
  drawLoss();

  /* =========================================================
     3. Reel of services
     ========================================================= */
  const track = $("reel-track");
  track.innerHTML = SERVICES.map(([id, name, what, fit, sym, vb]) => `
    <li class="card" id="svc-${id}" data-k="${id}">
      <div class="card-in">
        <div class="art"><svg viewBox="${vb}" class="${sym === "s-mob" ? "tall" : ""}" aria-hidden="true"><use href="#${sym}"/></svg></div>
        <h3>${name}</h3>
        <p>${what}</p>
        <div class="card-foot">
          <span>${fit}</span>
          <button type="button" class="plus" data-k="${id}" aria-pressed="false" aria-label="Add ${name} to your project">
            <svg viewBox="0 0 20 20"><path d="M10 3v14M3 10h14"/></svg>
          </button>
        </div>
      </div>
    </li>`).join("");
  const reel = $("services");
  const cards = [...track.children];
  const reelBar = $("reel-bar"), reelN = $("reel-n");
  drive(reel, (p) => {
    const vw = innerWidth;
    const k = range(p, 0.05, 0.95);
    const travel = Math.max(0, track.offsetLeft + track.scrollWidth - vw * 0.94);
    track.style.transform = `translate3d(${-k * travel}px, 0, 0)`;
    const focus = narrow() ? 0.5 : 0.62;
    const rects = cards.map((c) => c.getBoundingClientRect());
    let near = 0, best = Infinity;
    rects.forEach((r, i) => {
      const off = (r.left + r.width / 2 - vw * focus) / vw;
      const a = clamp(Math.abs(off) * 1.5);
      cards[i].style.opacity = String(1 - a * 0.5);
      cards[i].style.transform = `scale(${1 - a * 0.06})`;
      if (Math.abs(off) < best) { best = Math.abs(off); near = i; }
    });
    reelBar.style.transform = `scaleX(${k})`;
    reelN.textContent = near + 1;
  });
  if (hover && !calm) {
    cards.forEach((c) => {
      const inner = c.firstElementChild;
      inner.addEventListener("pointermove", (e) => {
        const r = inner.getBoundingClientRect();
        inner.style.setProperty("--ry", `${((e.clientX - r.left) / r.width - 0.5) * 8}deg`);
        inner.style.setProperty("--rx", `${-((e.clientY - r.top) / r.height - 0.5) * 8}deg`);
      });
      inner.addEventListener("pointerleave", () => { inner.style.setProperty("--rx", "0deg"); inner.style.setProperty("--ry", "0deg"); });
    });
  }

  /* =========================================================
     4. Project builder (synced with the reel's + buttons)
     ========================================================= */
  const opt = (type, name, [id, title, small]) =>
    `<label class="opt"${name === "need" ? ` data-k="${id}"` : ""}><input type="${type}" name="${name}" id="${name}-${id}" value="${id}"><span><b>${title}</b><small>${small}</small></span></label>`;
  $("opt-need").innerHTML = SERVICES.map(([id, name, , fit]) => opt("checkbox", "need", [id, name, fit])).join("");
  $("opt-stage").innerHTML = STAGES.map((s) => opt("radio", "stage", s)).join("");
  $("opt-when").innerHTML = WHEN.map((s) => opt("radio", "when", s)).join("");

  const form = $("choices"), note = $("note"), list = $("sum-list"), empty = $("sum-empty");
  const preview = $("msg-preview"), send = $("send");
  const joinList = (a) => a.length < 2 ? a.join("") : a.slice(0, -1).join(", ") + " and " + a[a.length - 1];
  let message = "";

  const update = () => {
    const need = SERVICES.filter(([id]) => $("need-" + id).checked);
    const stage = STAGES.find(([id]) => $("stage-" + id).checked);
    const when = WHEN.find(([id]) => $("when-" + id).checked);
    document.querySelectorAll(".plus").forEach((b) => {
      const on = $("need-" + b.dataset.k).checked;
      const name = SERVICES.find((s) => s[0] === b.dataset.k)[1];
      b.setAttribute("aria-pressed", on);
      b.setAttribute("aria-label", on ? `Remove ${name} from your project` : `Add ${name} to your project`);
    });
    const items = [
      ...need.map(([, name]) => [name, ""]),
      ...(stage ? [[stage[1], "Today"]] : []),
      ...(when ? [[when[1], "Start"]] : [])
    ];
    const prev = [...list.children].map((li) => li.dataset.k);
    list.innerHTML = items.map(([t, tag]) => `<li data-k="${t}"${prev.includes(t) ? ' style="animation:none"' : ""}>${t}${tag ? `<small>${tag}</small>` : ""}</li>`).join("");
    empty.hidden = items.length > 0;

    const lines = ["Hi Lewa, I found your site."];
    if (need.length) lines.push(`I need help with ${joinList(need.map((s) => s[6]))}.`);
    if (stage) lines.push(`Where it is today: ${stage[1].toLowerCase()}.`);
    if (when) lines.push(`I’d like to start: ${when[1].toLowerCase()}.`);
    if (note.value.trim()) lines.push(note.value.trim());
    if (lines.length === 1) lines.push("I’d like to talk about a project.");
    message = lines.join("\n");
    preview.textContent = message;
    send.href = `https://wa.me/${WA}?text=${encodeURIComponent(message)}`;
  };
  form.addEventListener("change", update);
  note.addEventListener("input", update);
  track.addEventListener("click", (e) => {
    const b = e.target.closest(".plus");
    if (!b) return;
    const box = $("need-" + b.dataset.k);
    box.checked = !box.checked;
    update();
  });
  update();

  const flash = (el, text) => { el.textContent = text; clearTimeout(el._t); el._t = setTimeout(() => (el.textContent = ""), 2600); };
  $("copy").addEventListener("click", async () => {
    try { await navigator.clipboard.writeText(message); flash($("copy-note"), "Copied. Paste it into WhatsApp or an email."); }
    catch { flash($("copy-note"), "Couldn’t copy here. Select the message above instead."); }
  });

  /* =========================================================
     Lagos time, in the nav and the footer
     ========================================================= */
  const fmt = new Intl.DateTimeFormat("en-GB", { timeZone: "Africa/Lagos", hour: "numeric", minute: "2-digit", hour12: true });
  const gap = Math.round((-new Date().getTimezoneOffset() / 60 - 1) * 2) / 2; // Lagos is UTC+1 all year
  const hrs = (n) => `${Math.abs(n)} hour${Math.abs(n) === 1 ? "" : "s"}`;
  const diffText = gap === 0 ? ", the same time as you" : gap > 0 ? `, ${hrs(gap)} behind you` : `, ${hrs(gap)} ahead of you`;
  $("diff").textContent = diffText;
  let clockText = "";
  const tick = () => {
    clockText = fmt.format(new Date()).replace(/\s/g, "").toLowerCase();
    $("nav-time").textContent = clockText;
    $("foot-time").textContent = clockText;
  };
  tick();
  setInterval(tick, 15000);
  $("year").textContent = new Date().getFullYear();

  /* =========================================================
     6. Ask my assistant (scripted)
     ========================================================= */
  const log = $("log"), askForm = $("ask-form"), q = $("q"), sendBtn = askForm.querySelector(".send");
  const wa = (label) => ({ link: label, href: `https://wa.me/${WA}` });
  const REPLIES = [
    [/\b(human|real|talk|contact|whatsapp|email|call|reach|hire)\b/i, () => ["The real Lewa is one tap away.", wa("Message Lewa on WhatsApp")]],
    [/\b(price|cost|budget|how much|rate|charge|pay)\b/i, () => ["It depends on what you need. Build your project in the section above and send it, or describe it on WhatsApp, and Lewa will reply with questions and a next step.", { link: "Build your project", href: "#build" }]],
    [/\b(estimat\w*|xactimate|restoration|mitigation|mold|mould|fire|contents|claims?|adjusters?|insurance|docusketch|encircle|mica|mitigate|rebuild|sketch\w*)\b/i, () => ["Yes. Lewa is a multi-discipline estimator for the US restoration industry: rebuild, water mitigation, structural cleanup, mold remediation, fire and contents, working in Xactimate, MICA / Mitigate, Fire N Ice, Estimate US, Encircle and DocuSketch. Lewa also consults for restoration companies.", { link: "See an estimate come together", href: "#estimating" }]],
    [/\b(ai|chatbot|bot|assistant|gpt|llm|automat\w*|machine)\b/i, () => ["AI engineering is one of Lewa’s software services: assistants that answer from a business’s own documents and data, document processing, and automations. You’re talking to a tiny scripted example of one."]],
    [/\b(start|begin|process|how long|timeline|steps)\b/i, () => ["Projects run in five steps: discover, design, build, launch and improve. It starts with a message saying what you’re building and where it is today.", { link: "See the process", href: "#process" }]],
    [/\b(web|website|site|wordpress|woocommerce|store|shop|ecommerce)\b/i, () => ["Lewa builds fast websites and web apps, from company sites and online stores to dashboards and internal tools, built for phones first."]],
    [/\b(mobile|app|apps|ios|android|phone)\b/i, () => ["Lewa builds iOS and Android apps with login, payments, notifications and offline states handled, through to the app store releases."]],
    [/\b(seo|google|search|rank\w*)\b/i, () => ["SEO is built in from the start: page speed, clean structure, sitemaps and structured data. On ODDWRIST that included an engineered XML sitemap and an SEO clean-up."]],
    [/\b(work|portfolio|projects?|example|oddwrist|case|past)\b/i, () => ["One example is ODDWRIST, the luxury watch store at the top of this page. Every order sends its own confirmation, delivery thank-you and 24-hour follow-up automatically.", { link: "Visit oddwrist.com", href: "https://oddwrist.com" }]],
    [/\b(where|based|location|lagos|nigeria|time|timezone)\b/i, () => [`Lewa is in Lagos, Nigeria, where it’s ${clockText} right now${diffText}.`]],
    [/\b(build|do|offer|services?|make|skills?)\b/i, () => ["Two trades. Software: product development, web development, mobile apps, SEO and AI engineering. Restoration: multi-discipline estimating and consulting for US contractors. And software for restoration companies, where the two meet."]],
    [/\b(hi|hello|hey|good (morning|afternoon|evening))\b/i, () => ["Hello. Ask what Lewa builds, about restoration estimates, or where Lewa is based."]]
  ];
  const fallback = () => ["I’m a scripted demo, so I only know a little. The real Lewa can answer that properly.", wa("Ask Lewa on WhatsApp")];
  const SUGG = ["What do you build?", "Do you write estimates?", "Show me past work", "How does a project start?", "How much does it cost?", "Can I talk to Lewa?"];
  $("sugg").innerHTML = SUGG.map((s) => `<button type="button">${s}</button>`).join("");

  const toBottom = () => { log.scrollTop = log.scrollHeight; };
  const say = (who, text) => {
    const m = document.createElement("div");
    m.className = `msg ${who}`;
    m.textContent = text;
    log.append(m); toBottom();
  };
  const botSay = (pieces) => new Promise((done) => {
    const typing = document.createElement("div");
    typing.className = "msg bot typing";
    typing.setAttribute("aria-label", "Typing");
    typing.innerHTML = "<i></i><i></i><i></i>";
    log.append(typing); toBottom();
    setTimeout(() => {
      typing.remove();
      const m = document.createElement("div");
      m.className = "msg bot";
      log.append(m);
      let n = 0;
      pieces.forEach((p, i) => {
        if (i) m.append(document.createElement("br"));
        if (typeof p === "string") {
          p.split(" ").forEach((w, j) => {
            const s = document.createElement("span");
            s.className = "w";
            s.textContent = (j ? " " : "") + w;
            s.style.animationDelay = calm ? "0ms" : `${n++ * 26}ms`;
            m.append(s);
          });
        } else {
          const a = document.createElement("a");
          a.href = p.href; a.textContent = p.link;
          m.append(a);
        }
      });
      toBottom();
      setTimeout(done, calm ? 0 : n * 26);
    }, calm ? 0 : 650 + Math.random() * 450);
  });
  let busy = false;
  const ask = async (text) => {
    text = text.trim();
    if (!text || busy) return;
    busy = true; sendBtn.disabled = true;
    say("me", text);
    const hit = REPLIES.find(([re]) => re.test(text));
    await botSay(hit ? hit[1]() : fallback());
    busy = false; sendBtn.disabled = false;
  };
  askForm.addEventListener("submit", (e) => { e.preventDefault(); const t = q.value; q.value = ""; ask(t); });
  $("sugg").addEventListener("click", (e) => { const b = e.target.closest("button"); if (b) ask(b.textContent); });
  const greet = new IntersectionObserver(([e]) => {
    if (!e.isIntersecting) return;
    greet.disconnect();
    botSay(["Hi, I’m a small demo of the kind of assistant Lewa builds. Ask me anything about Lewa’s work, or tap a question below."]);
  }, { threshold: 0.5 });
  greet.observe(log);

  /* =========================================================
     7. Process: the line draws itself through five steps
     0.06–0.90  the line draws; each node lights as the rider reaches it
     ========================================================= */
  const route = $("process"), ink = $("route-ink"), rider = $("rider"), nodesG = $("route-nodes");
  const len = ink.getTotalLength();
  const FR = [0, 0.25, 0.5, 0.75, 1];
  nodesG.innerHTML = FR.map((f, i) => {
    const pt = ink.getPointAtLength(len * f);
    const up = i % 2 === 1 || i === 4;
    const anchor = i === 0 ? "start" : i === 4 ? "end" : "middle";
    return `<g class="rnode"><circle cx="${pt.x}" cy="${pt.y}" r="10"/><text x="${pt.x}" y="${pt.y + (up ? -26 : 46)}" text-anchor="${anchor}">${STEPS[i][0]}</text></g>`;
  }).join("");
  const rnodes = [...nodesG.children];
  const stepBox = $("step-title").parentElement, stepBars = [...$("step-bars").children];
  let stepNow = -1;
  drive(route, (p) => {
    const u = range(p, 0.06, 0.9);
    ink.style.strokeDashoffset = String(1 - u);
    const pt = ink.getPointAtLength(len * u);
    rider.setAttribute("transform", `translate(${pt.x} ${pt.y})`);
    let reached = 0;
    FR.forEach((f, i) => { const on = u >= f - 0.002; rnodes[i].classList.toggle("on", on); if (on) reached = i; });
    if (reached !== stepNow) {
      stepNow = reached;
      route.dataset.s = reached;
      stepBox.classList.add("swap");
      $("step-n").textContent = reached + 1;
      $("step-title").textContent = STEPS[reached][0];
      $("step-body").textContent = STEPS[reached][1];
      stepBars.forEach((b, j) => { b.classList.toggle("on", j < reached); b.classList.toggle("now", j === reached); });
      requestAnimationFrame(() => requestAnimationFrame(() => stepBox.classList.remove("swap")));
    }
  });

  /* =========================================================
     8. Close: a wordmark that fits exactly, share, social
     ========================================================= */
  const mark = $("close-h");
  const fit = () => {
    mark.style.fontSize = "100px";
    const natural = mark.offsetWidth;
    if (natural > 0) mark.style.fontSize = `${(100 * mark.parentElement.clientWidth) / natural}px`;
  };
  fit();
  document.fonts?.ready.then(fit);
  new ResizeObserver(fit).observe(mark.parentElement);

  $("social").innerHTML = SOCIAL.filter(([, u]) => u).map(([n, u, h]) => `<li><a href="${u}" rel="me noopener" target="_blank">${n}<span class="handle">${h}</span><svg class="i" aria-hidden="true"><use href="#i-out"/></svg></a></li>`).join("");
  $("share").addEventListener("click", async () => {
    const data = { title: "Dev. Lewa, software engineer", text: "Web, mobile, product, SEO and AI, from one engineer in Lagos.", url: "https://devlewa.online/" };
    try {
      if (navigator.share) { await navigator.share(data); return; }
      await navigator.clipboard.writeText(data.url);
      flash($("share-note"), "Link copied. Paste it anywhere.");
    } catch (err) {
      if (err && err.name === "AbortError") return;
      flash($("share-note"), "Copy this link: devlewa.online");
    }
  });

  /* =========================================================
     Reveals: once, never replayed; everything shows if the observer is missing
     ========================================================= */
  const targets = document.querySelectorAll("[data-reveal]");
  if (!("IntersectionObserver" in window) || calm) targets.forEach((el) => el.classList.add("is-in"));
  else {
    const io = new IntersectionObserver((entries) => entries.forEach((e) => {
      if (!e.isIntersecting) return;
      e.target.classList.add("is-in");
      io.unobserve(e.target);
    }), { rootMargin: "0px 0px -10% 0px" });
    targets.forEach((el) => io.observe(el));
    setTimeout(() => targets.forEach((el) => { if (el.getBoundingClientRect().top < innerHeight) el.classList.add("is-in"); }), 2000);
  }
}
