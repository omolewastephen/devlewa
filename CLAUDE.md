# devlewa.online

Portfolio for Dev. Lewa, who works in two trades: software engineer (web development, mobile apps, product development, SEO, AI engineering) and multi-discipline estimator for the US restoration industry (rebuild, water mitigation, structural cleanup, mold remediation, fire, contents; Xactimate, MICA / Mitigate, Fire N Ice, Estimate US, Encircle, DocuSketch, sketching; restoration consulting). Static HTML, CSS and JS (no build step). Brief: docs/DESIGN-BRIEF.md.

## Every piece of work follows UNVIBE.md

Read UNVIBE.md before any design, front-end or copy work, and structure the work the way it says:

1. Before designing: write the one-line quality definition, list what each section must do,
   and pick the look from the subject.
2. Build with the 11 house rules, the design principles and the finish standard.
   Authority: the user's brief > house rules > principles > finish defaults.
3. When reviewing existing work, use its audit mode (`where — rule — fix`), then fix.
4. Run the finish checklist before calling anything done.
5. Close by reporting: the quality line, the fonts and why, the colour tokens with
   calculated contrast ratios, and what was removed or fixed.

Project decisions under those rules:
- Quality line: "Feels like a product launch page for a person: calm, exact, and the scroll itself shows one person doing both trades properly: real software on real screens, and an estimate built line by line."
- Fonts (self-hosted in assets/fonts): Mona Sans 400/600 for everything, Newsreader italic for the one serif word per headline.
- Highlight idea (rule 3): the serif word (`.serif`), one per headline. Look: Apple-style dark ink (#05070c) and cool paper (#f5f5f7) bands, plus colour bands (yellow statement, lavender assistant, pink close).
- Colour scheme "Spectrum" (user override of the one-accent rule, 2026-12-18: "the whole website should be colorful"): one colour per service, used wherever that service appears (product orange, web blue, mobile green, search yellow, AI purple, restoration estimating mint), pink for actions and the brand, green for WhatsApp buttons. Bright tones on dark with ink text; deep tones (`--*-d`) for text and fills on light. Services map to colours through `[data-k=<id>]`. Ratios are listed at the top of style.css.
- Scroll system: Scrolltide AI Studio skill patterns (engine, reel, drawn path, reveals, fitted wordmark) on one rAF loop with self-hosted Lenis (assets/vendor). Two scroll moments: (1) hero, a phone rises showing the real oddwrist.com mobile site (assets/img/work/oddwrist-mobile.webp) scrolling inside it while four chapters say what was built, then a laptop joins with the desktop site; (2) estimating, a floor plan sketches itself, damage is marked and a sample scope fills in, with tabs for six loss types. The Kora sample product and the Work section were removed (user, 2026-12-18).
- Colours are tokens in assets/css/style.css; check contrast whenever one changes.
- Logo (redrawn 2026-12-18 from the user's T-shirt logo): curly brackets around a screen of ten tiles in the service colours, monitor stand, "DEV / LEWA" stacked. Files: assets/img/logo.svg (full, black), logo-mark.svg, favicon.svg; inline `#logo-mark` symbol in index.html uses currentColor for brackets and stand, so they are white on the dark nav. The service is called "SEO", not "Search".
- Never invent results, testimonials or credentials.
- Estimating content is sample scope only (typical line items with sample quantities, no prices, labelled "Sample job, not a real claim"). ODDWRIST chapters use only the facts the user gave (custom theme and core plugin, Paystack, Brevo emails, My Account and order tracking, XML sitemap and SEO clean-up). Screenshots of oddwrist.com were taken with only the essential cookie set; retake them if the store changes.
- Brief override (user, 2026-12-18): the site should be interactive, animated and fun enough to keep people on it. This overrides house rule 9 (subtle animation). Animation still has to show something real (a part doing its job, a choice being made), pause off screen, and switch off under prefers-reduced-motion.
- Interactive pieces: hero scroll film with pointer tilt, word-by-word statement, estimating bench with loss-type tabs, sideways service reel (six cards, estimating included) with + toggles, project builder that writes a WhatsApp message (has "Restoration estimating" and "A job to estimate"), scripted assistant in a phone (answers estimating questions), process line that draws itself, share button, social links (fill URLs in main.js), and a closing "Thank you for scrolling" ball drop (assets/js/thanks.js). Ball colours: ink letters on each fill, lowest 5.72:1.

## Repo and deploy
- GitHub: github.com/omolewastephen/devlewa, branch `main`, HTTPS (Git Credential Manager). No Claude co-author or mention in commit messages (user, 2026-12-20).
- Live: https://devlewa.online on Namecheap cPanel (user devlewa1, 163.61.237.11). SSH host `devlewa` in ~/.ssh/config (port 22, key ~/.ssh/devlewa_ed25519). Shell access is off; SFTP works.
- Deploy: commit, push, then `./deploy.sh` (uploads committed index.html, 404.html, assets/ to public_html; `--dry` lists files). Never deletes server files. Server .htaccess is cPanel's plus `ErrorDocument 404 /404.html` (original backed up as .htaccess.bak-20261220).
