/* Thank you for scrolling: the letters drop in as coloured balls.
   Its own small loop, which runs only while the section is on screen and the balls are moving.
   Reduced motion: the pile is worked out in one go and drawn once, already settled. */
{
  const pit = document.getElementById("pit");
  const cv = document.getElementById("balls");
  const again = document.getElementById("redrop");
  const hint = document.getElementById("pit-hint");

  if (pit && cv && cv.getContext) {
    const ctx = cv.getContext("2d");
    const calm = matchMedia("(prefers-reduced-motion: reduce)").matches;
    const TEXT = "Thank you for scrolling";
    // Fills, each checked against the ink letters (lowest 5.72:1)
    const COLORS = ["#ff453a", "#ff9f0a", "#ffd60a", "#30d158", "#66d4cf", "#64d2ff", "#2997ff", "#bf5af2", "#ff375f"];
    const INK = "#05070c";
    const G = 2600, BOUNCE = 0.42, STEP = 1 / 120;

    let W = 0, H = 0, R = 30, balls = [], queue = [], clock = 0, acc = 0;
    let running = false, inView = false, started = false, still = 0, prev = 0, held = null, timer = 0;
    const ptr = { x: -1e4, y: -1e4, vx: 0, vy: 0, t: 0, mouse: false };

    const rand = (a, b) => a + Math.random() * (b - a);
    const clamp = (v, a, b) => Math.min(b, Math.max(a, v));

    function size() {
      const dpr = Math.min(2, devicePixelRatio || 1);
      W = pit.clientWidth; H = pit.clientHeight;
      cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      R = clamp(W / 22, 14, 44);
    }

    // Lay the words out in lines, then queue the balls: small colour pebbles first,
    // then the last line, so the sentence lands on top and reads from the top down.
    function plan() {
      const d = R * 2.1, gap = R * 0.9, max = W * 0.92;
      const lines = [[]];
      let lineW = 0;
      for (const word of TEXT.split(" ")) {
        const w = word.length * d;
        if (lines[lines.length - 1].length && lineW + gap + w > max) { lines.push([]); lineW = 0; }
        lineW += (lines[lines.length - 1].length ? gap : 0) + w;
        lines[lines.length - 1].push(word);
      }
      const order = [];
      const pebbles = Math.round(W / (R * 1.1));
      for (let i = 0; i < pebbles; i++) {
        order.push({ ch: "", r: R * rand(0.38, 0.7), hx: null, x: ((i + 0.5) / pebbles) * W + rand(-R * 0.3, R * 0.3) });
      }
      // Each letter gets a slot: rows stacked up from the pebble bed, last row lowest
      const bed = H - R * 1.55;
      lines.slice().reverse().forEach((words, row) => {
        const width = words.reduce((s, w) => s + w.length * d, 0) + gap * (words.length - 1);
        const hy = bed - R * 1.05 - row * R * 2.25;
        let x = (W - width) / 2 + d / 2;
        words.forEach((word) => {
          for (const ch of word) { order.push({ ch, r: R, hx: x, hy, x: x + rand(-3, 3) }); x += d; }
          x += gap;
        });
      });
      let t = 0;
      return order.map((b, i) => {
        t += b.ch ? 0.075 : 0.025;
        if (b.ch && i > 0 && !order[i - 1].ch) t += 0.35; // a breath between pebbles and letters
        return { ...b, at: t, color: COLORS[i % COLORS.length] };
      });
    }

    function drop() {
      size();
      balls = []; queue = plan(); clock = 0; acc = 0; still = 0; held = null;
      if (calm) { settle(); draw(); return; }
      draw();
      wake();
    }

    function spawn(q) {
      balls.push({ ch: q.ch, r: q.r, hx: q.hx, hy: q.hy, x: q.x, y: -q.r - rand(0, 40), vx: rand(-20, 20), vy: rand(0, 120), a: rand(-0.4, 0.4), color: q.color, m: q.r * q.r * (q.ch ? 4 : 1), free: 0, home: false });
    }

    function step(dt) {
      clock += dt;
      while (queue.length && queue[0].at <= clock) spawn(queue.shift());

      for (const b of balls) {
        if (b === held) {
          b.vx = ptr.vx; b.vy = ptr.vy;
          b.x = clamp(ptr.x, b.r, W - b.r); b.y = clamp(ptr.y, b.r, H - b.r);
          continue;
        }
        // Letters fall until they reach their slot, then a spring holds them there with a bounce.
        // A thrown letter flies free for a moment, then springs back into the sentence.
        if (b.hx != null) {
          b.free = Math.max(0, b.free - dt);
          if (!b.home && b.y >= b.hy) b.home = true;
          if (b.home && !b.free) {
            b.vx += ((b.hx - b.x) * 90 - b.vx * 7) * dt;
            b.vy += ((b.hy - b.y) * 90 - b.vy * 7) * dt;
          } else b.vy += G * dt;
        } else b.vy += G * dt;
        b.vx *= 0.996;
        b.x += b.vx * dt; b.y += b.vy * dt;
        if (b.x < b.r) { b.x = b.r; b.vx = Math.abs(b.vx) * BOUNCE; }
        if (b.x > W - b.r) { b.x = W - b.r; b.vx = -Math.abs(b.vx) * BOUNCE; }
        if (b.y > H - b.r) {
          b.y = H - b.r;
          b.vy = Math.abs(b.vy) < 40 ? 0 : -Math.abs(b.vy) * BOUNCE;
          b.vx *= 0.97;
        }
        b.a += (b.vx * dt) / b.r;
        if (Math.abs(b.vx) < 25) b.a *= 0.9; // letters roll upright again when they stop
      }

      // The mouse pushes balls aside as it moves through them
      if (ptr.mouse && !held) {
        const pr = R * 0.7;
        for (const b of balls) {
          const dx = b.x - ptr.x, dy = b.y - ptr.y, dist = Math.hypot(dx, dy), min = b.r + pr;
          if (dist > 0 && dist < min) {
            const nx = dx / dist, ny = dy / dist;
            b.x += nx * (min - dist); b.y += ny * (min - dist);
            b.vx += nx * 60 + ptr.vx * 0.25; b.vy += ny * 60 + ptr.vy * 0.25;
            if (b.hx != null) b.free = 0.6;
          }
        }
      }

      for (let pass = 0; pass < 3; pass++) {
        for (let i = 0; i < balls.length; i++) {
          const a = balls[i];
          for (let j = i + 1; j < balls.length; j++) {
            const b = balls[j];
            const dx = b.x - a.x, dy = b.y - a.y, min = a.r + b.r;
            if (Math.abs(dx) > min || Math.abs(dy) > min) continue;
            const dist = Math.hypot(dx, dy);
            if (dist >= min || dist === 0) continue;
            const nx = dx / dist, ny = dy / dist, over = min - dist;
            const ia = a === held ? 0 : 1 / a.m, ib = b === held ? 0 : 1 / b.m, sum = ia + ib;
            if (!sum) continue;
            a.x -= nx * over * (ia / sum); a.y -= ny * over * (ia / sum);
            b.x += nx * over * (ib / sum); b.y += ny * over * (ib / sum);
            const rv = (b.vx - a.vx) * nx + (b.vy - a.vy) * ny;
            if (rv < 0) {
              const imp = (-(1 + BOUNCE * 0.6) * rv) / sum;
              a.vx -= imp * nx * ia; a.vy -= imp * ny * ia;
              b.vx += imp * nx * ib; b.vy += imp * ny * ib;
            }
          }
        }
      }
    }

    function draw() {
      ctx.clearRect(0, 0, W, H);
      for (const b of balls) {
        ctx.beginPath();
        ctx.arc(b.x, b.y, b.r, 0, Math.PI * 2);
        ctx.fillStyle = b.color;
        ctx.fill();
        if (!b.ch) continue;
        ctx.save();
        ctx.translate(b.x, b.y);
        ctx.rotate(b.a);
        ctx.fillStyle = INK;
        ctx.font = `600 ${Math.round(b.r * 1.15)}px "Mona Sans", system-ui, sans-serif`;
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        ctx.fillText(b.ch, 0, b.r * 0.06);
        ctx.restore();
      }
    }

    // Reduced motion: run the fall without showing it
    function settle() {
      for (let t = 0; t < 9; t += STEP) step(STEP);
      for (const b of balls) b.a = 0;
    }

    function frame(now) {
      if (!running) return;
      const dt = Math.min(0.05, (now - (prev || now)) / 1000);
      prev = now; acc += dt;
      while (acc >= STEP) { step(STEP); acc -= STEP; }
      draw();
      const moving = balls.some((b) => Math.abs(b.vx) > 6 || Math.abs(b.vy) > 6);
      still = moving || queue.length || held || ptr.mouse ? 0 : still + 1;
      if (!inView || still > 45) { running = false; prev = 0; return; }
      requestAnimationFrame(frame);
    }
    function wake() {
      if (running || calm || !inView) return;
      running = true; prev = 0; still = 0;
      requestAnimationFrame(frame);
    }

    // Mouse grabs and throws; touch taps make a letter jump (vertical swipes still scroll)
    const local = (e) => { const r = cv.getBoundingClientRect(); return [e.clientX - r.left, e.clientY - r.top]; };
    const hit = (x, y) => {
      for (let i = balls.length - 1; i >= 0; i--) {
        const b = balls[i];
        if (Math.hypot(b.x - x, b.y - y) <= b.r + 6) return b;
      }
      return null;
    };
    cv.addEventListener("pointermove", (e) => {
      const [x, y] = local(e);
      const now = performance.now();
      if (ptr.x > -1e3) {
        const dt = Math.max(8, now - ptr.t) / 1000;
        ptr.vx = clamp(ptr.vx * 0.5 + ((x - ptr.x) / dt) * 0.5, -4000, 4000);
        ptr.vy = clamp(ptr.vy * 0.5 + ((y - ptr.y) / dt) * 0.5, -4000, 4000);
      }
      ptr.x = x; ptr.y = y; ptr.t = now;
      ptr.mouse = e.pointerType === "mouse";
      if (ptr.mouse) wake();
    });
    cv.addEventListener("pointerleave", () => { ptr.mouse = false; ptr.x = ptr.y = -1e4; ptr.vx = ptr.vy = 0; });
    cv.addEventListener("pointerdown", (e) => {
      if (calm) return;
      const [x, y] = local(e);
      const b = hit(x, y);
      if (!b) return;
      if (e.pointerType === "mouse") {
        held = b; ptr.x = x; ptr.y = y; ptr.vx = ptr.vy = 0; ptr.t = performance.now();
        b.free = 1.2;
        cv.setPointerCapture(e.pointerId);
        cv.classList.add("held");
      } else {
        b.vy = -rand(900, 1300); b.vx += rand(-260, 260); b.free = 1;
      }
      wake();
    });
    const release = () => {
      if (!held) return;
      held.vx = clamp(ptr.vx, -3000, 3000); held.vy = clamp(ptr.vy, -3000, 3000);
      held.free = 1.2; held = null;
      cv.classList.remove("held");
      wake();
    };
    cv.addEventListener("pointerup", release);
    cv.addEventListener("pointercancel", release);

    again?.addEventListener("click", drop);
    if (calm && hint) hint.textContent = "Thanks for reading all the way down.";

    // Start the first drop when the section is well into view; pause when it leaves
    new IntersectionObserver((entries) => {
      inView = entries[0].isIntersecting;
      if (!inView) return;
      if (!started) {
        started = true;
        const fonts = document.fonts ? document.fonts.load('600 40px "Mona Sans"').catch(() => {}) : Promise.resolve();
        fonts.then(drop);
      } else wake();
    }, { threshold: 0.4 }).observe(pit);

    let lastW = pit.clientWidth;
    addEventListener("resize", () => {
      if (!started || pit.clientWidth === lastW) return;
      lastW = pit.clientWidth;
      clearTimeout(timer);
      timer = setTimeout(drop, 200);
    });
  }
}
