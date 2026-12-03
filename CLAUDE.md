# Cairns Stingers — Project Notes

> Running sheet for Claude Code. Future sessions read this first. **Update this file at the end of every session.**

## Project

Cairns Stingers AFL Masters club website. Far North Queensland.

## Stack

- WordPress + **ACF Pro** (theme `style.css` declares Pro as required, not just regular ACF)
- Hosted on SiteGround
- Domain: `cairnsstingers.com.au`
- Active theme folder name on server: **`cairns-stingers 11`** — note the trailing space and number, not bare `cairns-stingers`. Theme's canonical name (from `style.css`) is "Cairns Stingers", text domain `stingers`, version 1.0.
- Note: there are 12+ theme folders on the server (`cairns-stingers`, `cairns-stingers 3` through `12`, plus default WP themes). `11` is the active. **`cairns-stingers 12` already exists** but is older than 11 — it's an earlier experiment, not a successor. Don't reuse that name when cloning.

## Project layout

This project lives at `~/Sites/stingers-site/` (fresh clone, 2026-11-26). The old `~/Dropbox/StingersSite/` copy is online-only Dropbox placeholders (0-byte files, broken `.git`) — don't work there.

| Path | Purpose |
| --- | --- |
| `working/` | Live in-progress HTML (`v11-work.html`), companion asset folder, scrubbed local copy of `_deploy.php`. `working/archive/` keeps recent HTML snapshots for diffing. |
| `theme/` | WordPress theme files. `theme/live-current/` holds a pull of `cairns-stingers 11` from production (3.9 MB, 27 files, pulled 2026-05-02 — see Sec. layout below). |
| `notes/` | Running sheet (`stingers-running-sheet.md`), Style Guide, reference docs. |
| `.env` | Gitignored. Holds `X_AUTH_SECRET` for the deploy endpoint. |
| `CLAUDE.md` | This file. |

## Current state

- Project initialised as a git repo on `main` branch (2026-05-02). One commit so far (initial baseline).
- Standalone HTML lives at `https://cairnsstingers.com.au/sting/index.html` — a static preview served from the `/sting/` folder, **separate from WordPress**. Used for testing only — the eventual home is the actual root domain on WordPress.
- **9 mobile patches landed in `working/v11-work.html`** and deployed to `/sting/index.html` on **2026-05-02 12:49 AEST** (UTC 02:49:35). Re-deployed at **13:04 AEST** (UTC 03:04:38) with two follow-up fixes: (a) `.about__body` mobile override (`font-size:15px; max-width:none` at ≤680px) to stop body text overflowing the frame on phones; (b) `<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">` etc. in `<head>` as belt-and-braces against aggressive caching. Patches: (1) bring-card num align-self:start; (2) About mobile top-padding reduced; (3) About photo clip-path mask reveal + ±24px parallax; (4) moment-card hover/active uses `--ord` + mobile IO active-state class; (5) about__cards converted to scroll-snap horizontal slider on ≤560px with vanilla clone-edges infinite loop; (6) hero `.recruit__title` `<br>` drop on mobile — already pre-applied (no-op); (7) recruit mobile padding-top tightened to `clamp(40,8vw,80)`; (8) eyebrow row dot alignment — target markup absent (no-op); (9) moment caption text `Watson's Oval #2 ● Wed 5pm`. Verification: HTTP 200 from deploy endpoint, sha256 matched, "Wed 5pm" marker present on live.
- **Asset references rewritten** in `v11-work.html` to match live convention: CDN URLs for fonts (Google Fonts), Lenis (`unpkg`), Swiper (`jsdelivr`); flat filenames (`stingers-logo-transparent.png`, `stingers-moment.jpg`) for images already in `/sting/` root; `STINGERSLOGO.-2png.webp` references the WP media URL. Then a second pass converted ALL remaining flat asset paths (videos + posters + the two flat images) to absolute URLs back to `https://cairnsstingers.com.au/sting/{file}` so the HTML is fully portable — works from any host.
- **Mobile slider follow-up fixes (post-deploy iteration on the tunnel preview):** the original 78%-width-with-peek slider design was reversed at the user's request to **full-width cards** (`flex:0 0 100%`). To keep the swipe affordance, an animated "Swipe →" hint was added below the slider (mobile-only, mono caption + dashes pattern matching the existing design). To fix iOS Safari swiping both axes, added `touch-action:pan-x`, `overscroll-behavior-x:contain`, `overflow-y:hidden` to the slider. To fix cards flickering off as they scroll past the viewport edge, branched the existing `inView` reveal handler so on mobile the cards just get `opacity:1` (no entrance/exit animation that would re-fire as the slider is swiped). Photo aspect ratio dropped from 4/5 to 4/3 on mobile so cards aren't a screen-and-a-half tall. Loop logic now toggles `scroll-snap-type:none` during the instant scrollLeft jump so iOS doesn't ping-pong against snap.
- **About-section text overflow fix:** the canonical fix was `min-width:0` on `.about__copy` and `.about__split` (grid/flex children default to content-sized min-width, which causes text to push past the parent). Plus `.about{overflow-x:hidden}` as a defensive clamp, `overflow-wrap:break-word` on title and body, and tighter title clamp on mobile.
- **Re-deploy 2026-05-04 (root-cause fix for mobile overflow chain):** the slider was widening the entire page beyond 100vw because no ancestor was clipping horizontal overflow. Cascade of fixes:
  - `html,body{ overflow-x:clip; max-width:100vw }` — definitive horizontal clamp at the document root.
  - `.about__cards` on mobile gets `max-width:100vw; width:100vw; margin-left/right:calc(-1 * clamp(24px,4vw,72px))` — slider goes edge-to-edge on mobile by extending OUT of `.about__inner`'s padding (instead of pushing parent wider).
  - Cards switched to `flex:0 0 100vw; width:100vw` so each card is exactly one viewport (was `flex:0 0 100%` which inherited from now-100vw parent — cleaner to be explicit).
  - `.moment-card__photo` mobile: `aspect-ratio:4/5` (back to portrait), `max-height:60vh`, `overflow:hidden`. Image inside also capped at `max-height:60vh` with `object-fit:cover`. Prevents single card dominating the viewport while keeping portrait-style framing.
  - Hero `.card__wordmark` font shrunk from `clamp(56,18vw,96)` to `clamp(44,13vw,88)` (uppercase "THE WORK" was overrunning card padding).
  - Hero `.card__tagline` refactored from `display:inline-flex` to standard block flow with absolutely-positioned dot pseudo-element — anonymous text inside flex containers wasn't wrapping reliably.
- **Cascade-order bug discovered 2026-05-04:** earlier `@media` overrides for `.about__body`, `.about__title`, etc. were placed *above* their base rules in the file, so the base rules (later in cascade, same specificity) silently overrode the overrides. Lesson: when adding a mobile override, place it AFTER the base rule the override targets, OR use a higher-specificity selector. The about-section overrides have now been moved to follow the relevant base rules.
- **Next**: port `v11-work.html` design into a cloned WP theme (`cairns-stingers-NN`, not `12` — that name is taken by an older experiment) as `front-page.php` + section partials. Inventory active plugins / ACF field groups before starting.
- Live theme at `theme/live-current/`: top-level templates are `front-page.php` (12 KB), `header.php`, `footer.php`, `functions.php` (26 KB), and page templates `page-club-song`, `page-gallery`, `page-games`, `page-players` (20 KB), `page-sponsors`. Subdirs: `assets/{css,images,js}`, `inc/` (demo-content, design-controls, player-frontend, sponsor-enquiries), `template-parts/player-card.php`. Asset images include `logo.png`, `logo-alt.png`, `logo.webp`, `player-action.png`, `player-dark.webp`, `player-portrait.webp`.
- **Migration approach (agreed 2026-05-02):**
  - Clone current theme `cairns-stingers 11` → new theme name (e.g. `cairns-stingers-12`). Old stays installed-but-inactive as instant rollback.
  - Inventory active plugins + dynamic features on current site BEFORE rebuilding pages, so we don't silently drop features.
  - Build shared components first (`header.php`, `footer.php`, nav, CSS tokens, asset bundle), then per-page port: home → about → fixtures → ...
  - Page-by-page, content/functionality similar to current, design from v11 HTML.

## SFTP / hosting

- Host: `ssh.cairnsstingers.com.au`
- Port: `18765`
- User: `u264-nwje2medwyga`
- Auth: SSH key at `~/.ssh/cairns_stingers_ed25519` (private key NEVER opened in chat).
- Convenience: SSH config alias `stingers` is set up — `sftp stingers` works from any terminal.
- Server layout: docroot is `~/www/cairnsstingers.com.au/public_html/`. WordPress is in there. Static preview at `public_html/sting/`. Active theme at `public_html/wp-content/themes/cairns-stingers 11/`.

## Deploy mechanism

`POST https://cairnsstingers.com.au/sting/_deploy.php`

- Header `X-Auth:` — value from `.env` (`X_AUTH_SECRET`)
- Header `X-Target:` — destination filename, **flat into `/sting/` only** (no subpaths, no `/` or `\`, regex `^[A-Za-z0-9._-]+$`)
- Body: raw file content (binary safe, streamed)
- Health check: `GET` with same `X-Auth` header → returns `{ok, health, allowed_exts, max_bytes, time}`.
- Allowed extensions whitelist (no PHP uploads): `html htm css js mjs json xml txt map svg jpg jpeg png gif webp avif ico mp4 webm mov m4v mp3 wav ogg woff woff2 ttf otf`.
- Max body 128 MB.
- The actual server-side script enforces the secret. Local copy at `working/_deploy.php` has the secret replaced with `__REPLACE_ON_SERVER__` placeholder.

## Workflow rules

- **Edit in place.** No `v12-work.html`, `v13-work.html`, etc. Keep one live HTML file. Use git for history (once initialised).
- **Grep before patching.** Before modifying any selector / function / string, search across the project to find every place it appears.
- **Update this file at the end of every session.** Record current state, blockers, what's next.

## Design tokens

- `--or` orange: `#F47920`
- `--ord` deep orange: `#FF5A1F`
- Navy background: `#0A1628`
- Body font: **Plus Jakarta Sans**
- Mono font: **JetBrains Mono**

## Inclusivity language rule

The Stingers welcomes everyone — including women in AFL Masters. Avoid:

- ❌ "blokes", "brotherhood", "lads"

Use instead:

- ✅ "locals", "mateship", "men and women", "everyone"

## Security / exposure log

- **2026-05-02** — previous SSH key burned via chat-log exposure. Rotated to fresh `ed25519` keypair (`~/.ssh/cairns_stingers_ed25519`).
- **2026-05-02** — previous X-Auth deploy secret (`dc5b4f5f...`) burned via chat-log exposure. Rotated. Old secret now rejected by server (verified HTTP 401). New secret only lives in `~/Dropbox/StingersSite/.env`.

**Rule:** never `cat`/`Read` `_deploy.php` from the live server in chat. The local `working/_deploy.php` is safe — secret is `__REPLACE_ON_SERVER__`.

## Public preview URLs

- **Persistent (recommended for sharing)**: `https://designgururyan-code.github.io/stingers-site/` — GitHub Pages, deployed by `.github/workflows/pages.yml` on every push to `main`. Public repo at `github.com/designgururyan-code/stingers-site`. Cache headers are GH-Pages defaults (~10 min revalidation). Each commit triggers a fresh build that's live within ~30–60 sec.
- **Live preview on the real domain**: `https://cairnsstingers.com.au/sting/index.html` — pushed via `_deploy.php` (X-Auth from `.env`). Subject to SiteGround NGINX caching (180-day, requires manual flush per deploy unless `/sting/` is excluded from Dynamic Cache in Site Tools).
- **Ephemeral local-tunnel** (for active iteration on a Mac with Python http.server + cloudflared): URL is regenerated each session. Used during pair-debugging when neither of the above is responsive enough.

Workflow for ongoing work: edit `working/v11-work.html` → `git push` (Pages auto-deploys) → optionally also `_deploy.php` push to `/sting/` for the canonical live preview.

## Footer mobile (2026-05-05)

After several rounds of iteration the footer landed in a clean 2×2-below-brand
layout with these specifics:

- Section padding: `clamp(72px,14vw,120px) 24px` on mobile (matches Recruit/About).
- Brand block: spans both columns; logo→name 24px, name→tag 12px, brand→cols 48px.
- 4 link/info columns in 2×2:
  - Row 1: Navigation (Players/Games/Gallery/Club Song — Home dropped) | Training (Wed 5pm / Watson's Oval #2, Manunda / Check socials).
  - Row 2: Get Involved (Registration / Sponsorship) | Contact (President Greg Lees / "Email us").
  - Heading→first item 16px, item→item 12px (uniform across nav `<ul>` gap and `p + p` margin).
  - Tick marks ONLY on `.footer__col-head` — never on `<a>` or `<p>` (orange dash on hovered nav links was sticking on iOS Safari, making "Games" look permanently active).
- Bottom row: social icons LEFT, © RIGHT, single row. `.footer__bottom { flex-direction:row-reverse; justify-content:space-between }`. `<360px` fallback to `flex-wrap:wrap`.
- Section divider above bottom row: `1px rgba(0,180,230,0.12)` cyan (matching all major section dividers; was white at 8%).
- Email link: brand cyan `var(--cy)` at `(0,2,1)` specificity (`.footer__col a.footer__col__email`) so it beats the more-specific generic `.footer__col a` color rule.

## Caching gotcha

`/sting/.htaccess` is correctly configured (`Cache-Control "public, max-age=0, must-revalidate"` for `.html`), but **SiteGround's NGINX Direct Delivery / Dynamic Cache layer overrides it** — confirmed via `x-proxy-cache-info: DT:1` header on responses, and the live response sending `cache-control: max-age=15552000` despite the `.htaccess`. NGINX serves static HTML directly without going through Apache, so `.htaccess` `Header` directives don't reach the response.

Implications:
- After every deploy, the cached HTML lingers up to 180 days from a browser's perspective.
- **Manual fix per deploy**: SiteGround Site Tools → Speed → Caching → Dynamic Cache → kebab → Flush Cache.
- **Permanent fix (recommended)**: in Site Tools, add `/sting/*` (or the full URL) as a Dynamic Cache exclusion. After that, `/sting/*` always hits Apache, `.htaccess` rules apply, and deploys are instantly visible.
- Until the exclusion is set up, append a unique query string to test fresh deploys: `?cb=YYYYMMDD-HHMM`.

## One-page refresh (2026-11-26) — NOT yet committed or deployed

`working/v11-work.html` reworked into a one-pager (file dropped from 1.4 MB to ~450 KB; photos are now separate files).

- **Nav** (desktop + drawer): Home `#top`, Training `#training`, Sponsors `#sponsors`, Connect `#connect` (footer), Register `#register`. Section ids renamed: `recruit` → `training`, `join` → `register`. A delegated click handler scrolls via Lenis and sets `currentSnapIdx`/`snapAnimating` so the hero soft-snap doesn't pull the page back.
- **Hero headlines**: "Your midweek footy fix" / "Still got the sting" / "Stay for the mates". `CHAPTERS` now has a `line` field and `#line1` swaps with `#emWord`. Match pill is now "Training · Every Wednesday · 5 PM".
- **Copy** rewritten in Training, About ("Serious about footy. Not ourselves."), Register ("Your jumper's waiting.") and Sponsors ("Backed by locals.").
- **About**: `.about__photo` replaced by `.about__bg` (`about-bg.jpg`, cropped from `03background.jpeg` in the Dropbox folder) masked to fade out to the right (fades downward on mobile). "View the squad" link removed.
- **Stinger Life** photos are frames from the club videos: `life-training.jpg`, `life-contest.jpg`, `life-mateship.jpg`, `life-travel.jpg`.
- **Sponsors**: "Back the Stingers" moved out of Register into `.backer` under the logo strip. "Become a sponsor" opens `#sponsorModal`. The form POSTs `sponsor_enquiry_submit` to `https://cairnsstingers.com.au/` (handled by the WP theme's `inc/sponsor-enquiries.php`), falls back to `mailto:`, and sends nothing on localhost. If WordPress is removed from the root, this needs a new endpoint.
- **Footer** simplified to brand / Training / Connect + bottom row. Old footer CSS removed.
- **`CLUB` config object** (in the main script, just above the nav code) holds `phone`, `facebook`, `playhq`. Phone and Facebook are EMPTY, so those links stay hidden until filled in. PlayHQ is still the generic homepage.
- New CSS lives in one block at the end of the `<style>` tag ("ONE-PAGE REFRESH").
- To deploy to `/sting/`: upload the five new `.jpg` files as well as the HTML.

### Round 2 (same day) — also not committed or deployed

- **Hero**: headlines now "Get your / footy fix", "Still got / the sting", "Stay for / the mates" (`#line1`, then `.line2` holding `#preWord` + `#emWord`; `CHAPTERS` has `line`/`pre`/`em`). Subheads are two lines (`<br>` in `CHAPTERS.tag`, set with `innerHTML`); hero meta links sit lower (`.center .meta` margin-top).
- **Hero videos**: desktop clips re-encoded from the originals as `hero-train.mp4`, `hero-play.mp4`, `hero-mates.mp4` (60fps motion-interpolated, CRF 23, far lighter than the 15 Mbps originals) and referenced by relative path. JS now pauses any video that is hidden or not the active chapter (previously all six desktop + mobile clips decoded at once). Mobile clips are unchanged.
- **Copy** leans on training: games are "a handful a season" plus scratch matches at training; Mateship card mentions weekend hikes, futsal and get-togethers. Watson's Oval removed from the Stinger Life training card.
- **Nav Connect** is back to the cyan Facebook-icon style (`.nav__connect`); it scrolls to `#connect` until `CLUB.facebook` is set, then opens Facebook.
- **About fade** starts at the left edge and falls off gradually to 82%.
- Deploying to `/sting/` now also needs the three `hero-*.mp4` files.
- Preview gotcha: the Browser pane caches `v11-work.html`; add a `?r=N` query after edits.

### Round 3 (same day) — also not committed or deployed

- **Facebook**: `CLUB.facebook` = `https://www.facebook.com/groups/216604571744458`. Header Connect, the Training card "Find us on Facebook" button and the footer Facebook link all use it.
- **Stinger Life cards 01–03 rotate photos** supplied by Ryan (originals are the 800x1000 PNGs in `~/Dropbox/StingersSite/`): `life-train-1..2.jpg` (only Ryan's own photos — he rejected video frames I added; do not add images he has not supplied), `life-contest-1..5.jpg` (5 is the whiteboard huddle), `life-mateship-1..3.jpg`. Markup is `.life-slides[data-slides][data-wipe][data-delay]`; a clock-driven ticker in the main script toggles `.is-on`/`.is-prev` (stateless so the mobile slider's cloned cards stay in step). Wipe direction differs per card (up / side / diagonal) with a slow zoom. To add a photo, add another `<img>` to the card.
- **Card 04** still shows `life-travel.jpg`; Ryan is supplying a looping video. Swap the `<img>` for `<video src="life-travel.mp4" poster="life-travel.jpg" loop muted playsinline preload="metadata">` — CSS and play-when-visible JS for `.moment-card__photo video` are already in place.

### Round 4 (same day) — also not committed or deployed

- **About background** is `about-bg.jpg` (cropped from `03background.jpeg`). Stinger Life photos no longer zoom — they hold still and wipe only (Ryan found the zoom jolting).
- **Register is "coming soon"**: the header Register button, the drawer Register link and "Register on PlayHQ" all carry `data-open-register` and open `#registerModal` ("Registrations coming soon", 2027 season) instead of going anywhere. When PlayHQ opens: remove `data-open-register` from those three, set the real link, and restore `data-link="playhq"` on `.join__primary`.
- **Moment section removed** (the full-width "Watson's Oval #2" photo break rendered blank). Its CSS/JS remain but are inert. Sections are now 01 Hero, 02 Training, 03 About, 04 Register, 05 Sponsors.
- **Get directions** (Training card) opens `#mapModal`: an embedded Google map of 91–97 Macnamara St, Manunda (iframe `src` is set on first open, no API key) plus a "Get directions in Google Maps" button. "Find us on Facebook" goes to the Facebook group via `CLUB.facebook`.
- **Card 04 video is in**: `life-travel.mp4` (cropped to 4:5 from the `hf_20261126_…mp4` in the Dropbox folder, no audio) with `life-travel.jpg` as its poster.

### Round 5 (same day) — upload pending

- **Photos added**: `life-contest-6.jpg` (kick in a game, from `marky.webp`), `life-mateship-4.jpg` (futsal), `life-mateship-5.jpg` (picnic-table catch-up). Cards now: Training 2, Contest 6, Mateship 5.
- **Card 04 is a two-clip reel** (`.life-reel[data-reel]`): `life-travel.mp4` (van) then `life-travel-2.mp4` (packing the suitcase), alternating via a capture-phase `ended` listener; plays only while on screen.
- **Sponsor form endpoint** is now `https://cairnsstingers.com.au/sponsors/` (a WordPress URL) so it keeps working if a static `index.html` sits at the site root.
- **Responsive audit** at 360 / 375 / 768 / 1024 / 1440: no horizontal overflow; two small tap targets enlarged.
- **Upload bundle** (gitignored): `upload/site/` holds `index.html` + every local asset; `upload/cairns-stingers-onepage.zip` is the same (25 MB). Rebuild it after any edit (copy `working/v11-work.html` to `upload/site/index.html` plus changed assets). The page still loads the mobile hero clips, posters and logos from `https://cairnsstingers.com.au/sting/…` and `/wp-content/uploads/…`, so those must stay on the server.
- **Uploading**: this Mac (iMac) has no `~/.ssh` and the Dropbox `.env` is an online-only placeholder. Ryan has an FTP login (`admin@cairnsstingers.com.au`). `upload/upload.sh` uploads over FTPS and prompts Ryan for the password in the terminal — Claude does not handle the password. `./upload.sh list` first (read-only), then `./upload.sh put <folder>`.

### LIVE at the site root (2026-11-26, evening)

- The one-pager was uploaded by FTP into `cairnsstingers.com.au/public_html/` as `index.html` plus assets (`about-bg.jpg`, `hero-*.mp4`, `life-*.jpg`, `life-travel*.mp4`). The server serves `index.html` ahead of WordPress's `index.php`; WordPress and its other pages (`/players/`, `/games/`, `/sponsors/` …) are untouched and still reachable by URL. **Undo:** delete `index.html` from `public_html`.
- FTP: host `gsydm1082.siteground.biz` (the certificate is in this name, not the domain's), user `admin@cairnsstingers.com.au`, home is one level above `cairnsstingers.com.au/public_html`. `upload/upload.sh` has `list`, `homepage`, `retry <files>` and `put <folder>` modes; Ryan types the password each run.
- First upload left six files incomplete (FTP 451 errors: `life-contest-1/3/4/5.jpg`, `life-train-4.jpg`, `life-travel.jpg`) — re-sent with `retry`; verify sizes over HTTP before assuming they are right.
- SiteGround's cache kept serving the old WordPress homepage at `https://cairnsstingers.com.au/` (cache HIT) while `https://www.…` showed the new page. Needs a Dynamic Cache flush in Site Tools after each upload.
- Open question from Ryan: "it needs to replace the WordPress site that's currently there too" — clarify whether the old WordPress pages should be redirected/removed, or whether he was just seeing the cached homepage.
- **Stinger Life phone slider**: auto-advance removed (manual swipe only); cards are 86vw so only a sliver of the next card shows.
- **FTP trouble**: six photo files (`life-contest-1/3/4/5`, `life-train-4`, `life-travel` poster) were repeatedly refused by the server (451, cut off at 0 or 32768 bytes) as JPG, under temp names, and as WebP — cause not established. In `working/` they are now `.webp`. The upload bundle is built with those six **embedded as base64 inside `upload/site/index.html`** so only the page has to upload. `upload/upload.sh sync` is the current uploader: temp name → size check → rename, and it prints the server's error on failure. Junk partial files (`life-contest-*.jpg`, `*.up`) may remain in `public_html`.
- **2026-11-26 late**: `upload.sh sync` succeeded — `public_html/index.html` on the server is byte-identical to `upload/site/index.html` (1,164,642 bytes, five photos embedded). SiteGround's Dynamic Cache was still serving stale copies afterwards (`https://cairnsstingers.com.au/` → old WordPress homepage; `https://www.…/` → first upload) until Ryan flushes it in Site Tools. Verify with a `?cb=` query string.
- **Publishing routine** (after any edit to `working/v11-work.html`): `python3 upload/build.py` rebuilds `upload/site/` (embeds the `.webp` photos), then Ryan runs `upload/upload.sh sync` and types the FTP password, then flushes SiteGround's Dynamic Cache. `.br-mob` is a line break that only applies at ≤680px.
- The uploader is now just `upload/upload.sh` (login check first, temp-name upload, size check, rename). Earlier `upload2.sh`/`upload3.sh` copies were folded into it.

## Quick wins (2026-11-27) — built, NOT yet uploaded

Ryan's direction: the one-pager stays the front door; fixtures/honour roll are not wanted yet (few games). Make it socially engaging and funny. Running gags to thread through copy: **hamstrings, soft tissue injuries, excuses not to train**. Only use images Ryan supplies.

- **Back end**: `wp/stingers-onepage.php`, a single-file WordPress *must-use* plugin (goes in `wp-content/mu-plugins/`, loads automatically, delete to remove). REST under `/wp-json/stingers/v1/`: `im-in` (GET/POST headcount for the coming Wednesday, stored in option `stg_imin`, resets after Wed 6pm Brisbane), `interest` (POST, saved as `stg_interest` posts + emails admin), `stinger-of-the-week` (GET newest `stg_sotw` post: title = name, content = line, featured image = photo). Rate-limited per visitor, honeypot field `website`. Linted with Local's PHP 8.2 but **never run on the server yet**. Install with `upload/upload.sh backend`.
- **Front end** (`working/v11-work.html`, CSS block "QUICK WINS", JS just above the register-modal code): `API` is `/wp-json/stingers/v1/` only on the real domain; elsewhere features fall back to this browser (`?demo=1` shows a sample Stinger of the Week).
  - **Countdown** to Wednesday 5pm Cairns time (UTC+10) in the hero pill (`[data-countdown]`, desktop only) and in the Training card (`[data-countdown-long]`); switches to "On now" 5–6pm Wednesday.
  - **I'm in this week** (`#imin`) in the Training card: name → shared headcount and name chips; "I'm out (tight hammy)" to withdraw. Identity is a random id in `localStorage` (`stg_id`, `stg_in`).
  - **Excuses ticker** (`.excuses`) between Training and About.
  - **Stinger of the Week** (`#sotw`) after the ticker; hidden until a `stg_sotw` post exists.
  - **FAQ** (`#faq`, section 04) with joke answers; Register is now 05, Sponsors 06.
  - **Register**: button reads "Tell me when rego opens"; `#registerModal` now holds `#interestForm` (name + mobile or email).
  - **Sponsors**: placeholder boxes replaced by dashed "Your logo here" tiles that open the sponsor enquiry modal.
- **Next: players page.** Spec from Ryan: grid, 3 per row; each card has up to 3 photos you can scroll through, with a placeholder image by default; fields: age bracket (30s / 40s / 50s / 60s / Pension-Level), name, nickname(s), previous clubs, awards, "position I think I play", "position I actually play", bio. Players submit changes without an account; Ryan approves; **also wanted: a one-time emailed link so a player can edit their own card directly** (no passwords). Build it on the same mu-plugin. The old theme already has `inc/player-frontend.php` and a `stingers_player` post type — read those first.

## Publishing is now one command (2026-11-27)

- **`./publish.sh`** builds the bundle, uploads page + assets by rsync, installs the WordPress add-on (linted on the server, rolled back automatically if WordPress stops loading), runs `wp sg purge`, then checks both `https://cairnsstingers.com.au/` and the www address match the bundle byte-for-byte. No passwords. Ryan has asked that Claude does the upload and flush itself — he found the FTP-and-paste routine too much manual work.
- **SSH**: key `~/.ssh/cairns_stingers_ed25519` on this iMac (created 2026-11-27, no passphrase), registered in SiteGround → Devs → SSH Keys Manager as `imac-2026-11-27`. Alias `stingers` in `~/.ssh/config`. WP-CLI 2.12 is on the server; active plugins include `advanced-custom-fields-pro`, `sg-cachepress` (Speed Optimizer), `sg-security`, `sg-ai-studio`.
- The FTP scripts in `upload/` (`upload.sh`) still work but are no longer needed. The FTP 451 trouble with six photos never applied to SSH; the bundle still embeds the `.webp` photos, which is fine.
- **Live as of 2026-11-27**: quick wins published; add-on installed at `wp-content/mu-plugins/stingers-onepage.php`. Verified live: `im-in` GET/POST/withdraw, `stinger-of-the-week` (returns `found:false` until Ryan adds one), `interest` route (honeypot path only — a real sign-up has not been tested because it emails the site admin). Leftover partial files from the FTP attempts were deleted from `public_html`.

## Players page (2026-11-27) — LIVE

- **Page**: `working/players/index.html` → `https://cairnsstingers.com.au/players/` (a real folder, so it now shadows the old WordPress `/players/` page). Standalone file with its own CSS/JS, same tokens as the one-pager. "Players" link added to the one-pager header and phone menu. Off the real domain it shows three sample cards.
- **Cards**: 3 per row (2 under 1020px, 1 under 640px). Photo area 4:5 with a swipeable rail of up to 3 photos, dots and arrows; club-logo placeholder with a joke caption when there are none; age-bracket tag; name; nickname(s); "Thinks they play / Actually plays"; previous clubs; awards; bio with Read more. Nickname ticker appears once there are 3+ nicknames.
- **Back end**: `wp/stingers-players.php` (second mu-plugin; loads after `stingers-onepage.php`, whose helpers it uses). Post type `stg_player` ("Player Cards" in wp-admin). Meta: `stg_nick`, `stg_age` (30s/40s/50s/60s/Pension-Level), `stg_clubs`, `stg_awards`, `stg_pos_think`, `stg_pos_actual`, `stg_bio`, `_stg_photos` (attachment ids, max 3), `_stg_email` (private), `_stg_pending` (a waiting edit), `_stg_tok`/`_stg_tok_exp` (hashed edit token, 7 days). Uploaded photos are tagged `_stg_owned` and only those are ever deleted.
- **REST** (`/wp-json/stingers/v1/`): `players` GET (published cards, never the email); `players/submit` POST multipart (new card → `pending` post, needs email; change to an existing card → `_stg_pending`; both email the admin); `players/link` POST (emails an edit link if the address is on a card; always answers ok); `players/mine` GET and `players/save` POST (need `id` + `token`; save goes live immediately). Photos arrive as `photo0..2`, existing ones kept via `keep=<ids>`; real JPG/PNG/WebP only, 6 MB cap; the browser shrinks them to 1500px first.
- **Approving**: wp-admin → Player Cards → Approvals. Approve publishes (or applies the edit) and emails the player their edit link; Reject bins it. Cards can also be edited by hand in wp-admin.
- **Tested live 2026-11-27** with a throwaway card (since deleted): submit with photos, hidden while pending, HTML stripped, edit-link load and save, keep/replace photos, fake image rejected, suggested edit queued and applied, approvals screen renders. **Not tested**: clicking Approve/Reject in wp-admin as a logged-in user, and whether emails from the server actually arrive.
- **Imported** the six real players from the old `stingers_player` data (Adam Ewart, Bryce Notman, David Boyles, Greg Lees, Ricky Nelson, Ryan Jackson): nickname, clubs, awards, bio, email; old "position" went into "Thinks they play", "Actually plays" left blank for them. Old photos are reused, not copied. Skipped the theme's demo entries (Tom Burke, Michael Barnes, and the "… Name" placeholders).
- `publish.sh` now installs every `wp/*.php` and also verifies the players page.

## Old WordPress pages redirect to the home page (2026-11-27) — LIVE, not committed

- `wp/stingers-onepage.php` ends with a `template_redirect` block that sends every old front-end WordPress URL (`/games/`, `/gallery/`, `/club-song/`, `/sponsors/`, `/home/`, `/player/…`, anything unknown) to `/` with a **temporary 302**. Not affected: the static home page, `/players/`, `/sting/`, wp-admin, wp-login, `/wp-json`. Logged-in admins can still view an old page by adding `?old=1`. Delete that block to switch it off.
- Because `/sponsors/` now redirects, the sponsor form no longer posts there. It uses the new `sponsor-enquiry` REST route in the same file, which saves to the old theme's Enquiries list (`stingers_enquiry`, same `_enquiry_*` meta) and emails the admin. Only the validation and bot-trap paths were tested live; a real enquiry was not sent.
- `curl` to `/wp-admin/` returns 403 with or without the add-ons (SiteGround blocks non-browser clients); a browser user agent gets the normal login redirect.

## Player card security, removal and nav (2026-11-27) — LIVE, not committed

- **Who can edit a card**: the edit link is only ever emailed to the address already stored on the card (`_stg_email`), never to an address typed into the form, so entering someone else's email sends the link to *them* and entering your own does nothing. Links last **3 days** (`STG_LINK_DAYS`) and a new request replaces the old link.
- **Emails are only attached by the admin**: a suggested edit can carry an email, but it is shown on the Approvals screen as a claim and is only saved to the card if the admin ticks "I know this is really them". New cards do store the submitted email, so the Approvals screen tells the admin to check it before approving.
- **Every direct (edit-link) save emails the admin** a was/now list of what changed, with a link to fix it.
- **Removal**: `players/remove` POST. With a valid token the card goes to the bin immediately (admin is emailed); without one it sets `_stg_remove` and shows as "Removal requested" on the Approvals screen (approve = bin, reject = keep). UI is a "Want off the site?" row in the card form.
- **Players page nav** now uses the home page's nav and drawer CSS (copied verbatim from `v11-work.html` at build of that change) and the same items: Home, Training, Players, Sponsors, Connect (Facebook), Register. If the home nav changes, update `working/players/index.html` to match.
- **Subhead** on the players page: "Every card here was written by the player on it. If not, the admin wrote it for them, which explains a lot."
- Tested live with a throwaway card (deleted): stranger's email not attached, removal request leaves the card up and appears in Approvals, wrong token cannot remove, valid token removes at once.

## 2026 roster cards + featured player (2026-11-27, late) — LIVE, not committed

- **Roster**: the 37 active 2026 players (PlayHQ → Competitions → Completed → AFL Masters Queensland Inc. 2026 → Participants; emails are only on each participant's own page) now each have a `stg_player` card with their PlayHQ email in `_stg_email`. The six existing cards already matched. The other 31 were created as **`draft`** (hidden from the site) with meta `_stg_roster` = `2026`. Nobody was emailed. Emails are not stored in the repo.
- **Self-serve**: `players/link`, `players/mine` and `players/save` now accept `draft` cards. A player taps "Email me my edit link", enters their PlayHQ email, fills the card in, and the first save publishes it and emails the admin ("New player card is up"). No admin step needed. Cancelled registrations, volunteers and the duplicate coach row were left out.
- **Not tested**: the draft → link → first-save path on the live server (it would email a real player), and whether server emails arrive at all.
- **Home page featured player**: when there is no Stinger of the Week post, `#sotw` shows a "Featured Stinger" from the published player cards (ones with a photo first, a different one each day) with a "Meet the rest of the squad" link. A Stinger of the Week post takes over as soon as one exists.
- **Player-card notices** (new card, suggested edit, removal, direct edit) go to the address in the WordPress option `stg_notify_email` (set to Ryan's own Gmail on the server, not stored in the repo); falls back to the site admin email. Rego-interest and sponsor-enquiry emails still go to the site admin (club Gmail).
- **2026-11-27 (later)**: at Ryan's request the 31 roster cards were switched from `draft` to **published** so he can review the list; they show the club-logo placeholder and the registered name only (still tagged `_stg_roster` = `2026`). He will say who to take off. Not committed (CLAUDE.md only).
- **Taken off the players page (2026-11-27)** at Ryan's request: Clint Nieuwendaal, Christian Stewart, Daniel Dell'Anno, Luciano Castro, Mick Wild, Neil White, Rebecca Brooker, Sean Garvey. Their cards are set to `private` (hidden, cannot request an edit link, can be restored by setting back to `publish`). 29 cards are public. Note: WP-CLI reported `stg_player` posts "do not support being sent to trash" on this server, so the plugin's `wp_trash_post` removals may delete outright rather than go to a bin — check before relying on "recoverable for 30 days".
- **Players page nickname bar** now shows one entry per card, written exactly as on the card (e.g. “Leesy, Pinky, Pookie”, quotes and original capitals). It is rebuilt from the live card data on every page load and after any save, appears with one or more nicknames and hides when there are none. Published, not committed.
- **Featured Stinger restyle (home, `#sotw`)**: nickname is the big orange headline (`#sotwNick`, first nickname in quotes), full name smaller underneath (`#sotwName`), other nicknames in `#sotwAka` ("Also answers to …"). Badge is now a navy seal with a rotating orange text ring and star (`.sotw__ring`, `#sotwRingText`), text switches between "Stinger of the week" and "Featured Stinger". `?demo=2` previews the featured layout locally with a sample player. Published, not committed.

## Featured rotation, admin editing, card names (2026-11-27, night) — LIVE, not committed

- **Featured Stinger** (home): only cards with a photo AND "thinks they play" AND a bio qualify; sorted by id and rotated daily (changes at midnight Cairns time). Description is the first sentence only (plus the second if the first is under 25 characters), max 150 characters, then "…". Photo, name and "See the full card" link go to `players/#p-<id>`; the players page gives each card `id="p-<id>"`, scrolls to it and outlines it for 5 seconds.
- **Admin editing on the live players page**: a logged-in WordPress editor/admin sees an "Admin mode" banner and an "Admin: edit this card" button on every card (mode `admin` in `openCard`). The page gets a REST nonce from `admin-ajax.php?action=stg_admin_pass` (returns `{admin:false}` to everyone else) and sends it as `X-WP-Nonce` with `players/save` and `players/remove`, which accept `stg_player_is_admin()` in place of an edit token. Admin saves send no notice email; admin removal puts the card in the wp-admin bin. Emails on cards are still only editable in wp-admin. **Not tested logged in** (the Chrome session was not logged into WordPress).
- **Card names**: big white line is the nickname in quotes, or the first name when there is no nickname; the full name is the small orange line under it.
- **Nickname bar**: solid white and orange alternating, no outlined text.
- Correction: the "do not support being sent to trash" message was WP-CLI's own rule for custom post types, not WordPress. `wp_trash_post` in the plugin does use the bin.
- **Player cards are a set height**: details (positions, clubs, awards, bio) sit in `.pc__scroll` (176px tall) and scroll inside the card with a thin lighter-blue scrollbar when they run over; "Read more" is gone. Big name line is one line (`.pc__name--long` shrinks nicknames over 15 characters, ellipsis beyond that). Empty cards show a "Nothing on the card yet" line. Published, not committed.
- **Photo sharpness (2026-11-27)**: `players` REST now returns the `full` attachment (the uploaded file) instead of WordPress's `large` copy (max 1024px, recompressed). Browser-side shrink before upload raised to 2000px longest side at JPEG 0.93. The four photos imported from the old theme are small originals (Ace, Leesy and Rhino 600x500 landscape, Notty 355x640) and will stay soft until replaced with bigger files. Published, not committed.
- Players page headline is "Meet the Stingers." (was "hamstrings"); subhead uses `text-wrap:balance` so its lines are near-equal. Published, not committed.
- **Players page on phones (≤640px)**: the grid is two small cards a row (photo, big name, full name, "View card"). Tapping one opens `#viewModal`, which holds the whole card (`buildCard(p, i, true)`) in `.view__scroll` with a lighter-blue scrollbar when it runs past the screen; the edit buttons inside close it and open the card form. Arriving from the home page's featured player (`#p-<id>`) opens that card's pop-up on a phone. Desktop is unchanged. Note the pop-up's panel rules use `.modal__panel.view__panel` because they sit above the base `.modal__panel` rule. Published, not committed.
- **Home page on phones (≤680px)**: the "Excuses we've heard" orange label is a small tab sitting above the scrolling text (was a full-height block on the left). Featured Stinger sits in one panel (`.sotw__inner` gets background, border and padding): portrait 210px wide and centred, badge 86px, text centred underneath. Desktop unchanged. Published, not committed.
- **Player cards: jumper number and first season (2026-11-27)**: two new fields, `number` (meta `stg_number`, digits, max 3) and `since` (meta `stg_since`, a year 1980–next year). Both are in `stg_player_fields()`, so they flow through the REST routes, the card form, suggested edits, approvals and the wp-admin box automatically. The card shows the number big on the photo (top right; bottom right in the phone pop-up) and an "At the Stingers: Since 2021 · season 6" row (season count is worked out from the year, so it never goes stale). All existing cards are blank for both until filled in. Published, not committed.
- **Training section layout (2026-11-27, late)**: the headline ("Haven't kicked / in years? / Perfect.", three lines) now lives inside the left column (`.recruit__bring`) so the Wednesday card's top lines up with it; the "Find us" label is gone. "I'm in this week" (`#imin`) moved to the top of the card, right under the countdown, with an orange-tinted border. Two square training photos (`.recruit__shots`: `life-train-1.jpg`, `life-train-2.jpg`, Ryan's own) sit under the what-to-bring cards. New rules are in the QUICK WINS block after the `.imin` rules. Published, not committed.
- **Hero training panel (2026-11-27, late)**: the hero's top-right countdown pill is now a squared panel (`.heropanel`) holding the countdown and the "in for Wednesday" box (`#imin`: count, names, I'm in / I'm out). A small script moves `#imin` between `#iminHero` (desktop) and `#iminCard` in the Wednesday card (≤768px, where the desktop hero is hidden). The two training photos added to the Training section earlier the same night were a misread and are removed again (`.recruit__shots`/`.when-card__shot` CSS is inert). Training section on desktop is now headline + what-to-bring on the left, Wednesday card on the right, fitting one screen. Published, not committed.
- **"I'm in this week" removed (2026-11-27, late)** at Ryan's request, because anyone could type any name. The `#imin` box and the hero panel are gone from the page; the hero's top right is back to the small "Training in …" countdown pill. The `.imin`/`.heropanel` CSS and the two scripts are still in the file but do nothing without the markup, and the `im-in` REST route is still in `wp/stingers-onepage.php` (nothing on the site uses it). Published, not committed.
- **Player card number tag and hover (2026-11-27, late)**: the jumper number is a small tag top right of the photo ("#26", white mono text on a semi-transparent navy square, same size as the orange age tag on the left). With a mouse, hovering a card lifts it 8px with an orange border and glow, eases the photo in to 1.06 (the whole `.pc__rail` is scaled so swiping still works) and sweeps a light across the photo (`.pc__photos::after`). No hover effect on touch screens or with reduced motion. Published, not committed.
- **Jumper number is now a watermark** (replaces the small tag tried just before): `.pc__num` is a big bold white number at about 34% opacity in the photo's bottom-right corner, pushed past the edge so the photo crops it. No "#". 74px on the two-up phone grid, 130px in the phone pop-up. Published, not committed.
- **Jumper number is off the photo** (Ryan tried the tag and the watermark and removed both): it now shows only as a "Jumper number: #26" row in the card details. `.pc__num` CSS is unused.
- **Featured Stinger positions line (2026-11-28)**: "Thinks they play: …" and "Actually plays: …" are now on separate lines with no dot between (joined with a newline, `.sotw__date` is `white-space:pre-line; line-height:2`). Centred on phones with the rest of the panel. Published, not committed.
- **Featured Stinger panel (2026-11-28)**: Ryan picked "footy-card panel" from four previewed options. `.sotw__inner` is one panel on desktop and phones: slightly-lighter-than-page navy gradient, 3px orange line across the top, faint club logo watermark bottom right behind the text, **no border and no shadow** (his call). Rules sit after the phone `.sotw` block. Published, not committed.
- Featured Stinger panel tweaks (2026-11-28): the orange top line is removed (Ryan does not want it on desktop or phones); the logo watermark is bigger and pushed past the bottom-right corner so the panel crops it (`overflow:hidden` on `.sotw__inner`); "Also answers to" has line-height 1.9 on phones. Published, not committed.
- Featured Stinger panel backdrop (2026-11-28): on desktop the panel's watermark is now the player's own photo (CSS variable `--ghost`, set in `show()` when a photo exists), filling the right 62% of the panel at 26% opacity and masked to fade out to the left. Phones keep the big club-logo watermark in the corner. Published, not committed.
- Featured panel backdrop photo is tinted navy-blue monochrome (`background-blend-mode:luminosity` over a muted navy `#3d5380`, opacity .16), not full colour. Published, not committed.
- About headline (2026-11-28): Ryan chose three stacked lines on screens wider than 680px: "Serious" / "about footy." / "Not ourselves." (orange), via `<br>`s in the markup and `white-space:nowrap`. Phones hide the breaks (`.about__title br{display:none}`) and let it flow. A wide two-line version was tried first and rejected as too long. Published, not committed.
- **First real sponsor logo (2026-11-28)**: Trinity Beach Chiropractic. `working/sponsor-trinity-beach-chiropractic.png` is an all-white transparent version made from the colour logo Ryan supplied (web address cropped off). It replaces the first "Your logo here" tile in both halves of the scrolling strip as `a.sponsor-logo.sponsor-logo--real`, linking to `https://www.trinity-beach-chiropractic.com/` (the address printed on their logo; Ryan has not confirmed the link). To add another sponsor: white PNG in `working/`, copy that `<a>` in both halves in place of an empty tile. Published, not committed.
- **Second sponsor logo (2026-11-28)**: Cazalys Cairns, `working/sponsor-cazalys-cairns.png` (white, transparent, from the brown-on-white JPG Ryan supplied), second tile in the strip, links to `https://cazalys.com.au/`. Wide logos add the class `sponsor-logo--wide`. Six "empty" tiles remain. Published, not committed.
- Sponsors intro reworded now there are real sponsors: "The Far North Queensland businesses that keep the lights on and the boots laced. There's room for a few more, and the strapping tape budget isn't going to fund itself." Published, not committed.
- Sponsor tiles with real logos have no border or background, at rest or on hover (they still brighten and lift on hover); the Cazalys logo is smaller (wide tiles have 38px side padding). Published, not committed.
- **Eight more sponsor logos (2026-11-28)** from PNGs Ryan exported to Downloads: Wholesale Paint Group, Willmot Smash Repair Specialist, Edmonton and South Cairns Chiropractic, Opal Speech Pathology, Access by TCASS, QVAC, Anno Studios, The Brass Bookie (`working/sponsor-*.png`). Four were already white; Access was flattened to white; Wholesale, Edmonton and Opal are a navy-to-white tint that keeps their shading (flat white lost too much). These eight are `div.sponsor-logo--real.sponsor-logo--fit` with `--w` setting each logo's width, and have **no links** (websites not supplied). Strip is now 10 logos + 2 empty enquiry tiles per half; scroll time raised to 90s (48s on phones) to keep the same speed. The source PNGs are small (130–290px wide). Published, not committed.
- **Training section copy and layout (2026-11-28)**: intro line under the headline ("No fitness test. No experience needed. Just turn up.", `.recruit__intro`, no `data-reveal` because nothing reveals it); label is "All you need"; the three items are numbered rows with dividers at every screen size (was three columns on desktop). Copy: "Boots or runners / Whatever's at the back of the cupboard. Runners are fine if the boots have perished." (**the club has no spare boots — do not say it does**), "Water. More than you think. / It's Cairns. You'll sweat walking from the car.", "Stories about how good you were / Nobody can check. That's the beauty of it." (Ryan chose this over the ice pack line) Card note is now "No booking needed. …". "Back the Stingers" ends "Enquire about our packages." Published, not committed.
- Subheads and short supporting lines on the home page use `text-wrap:balance` (one rule in the QUICK WINS block listing `.bring-card p`, `.recruit__intro`, `.sponsors__sub`, `.faq__sub`, `.join__*`, `.sotw__line`, `.when-card__note`, `.about__body`, `.modal__lead`) so wrapped lines come out near-equal. Published, not committed.
- Sponsor logo sharpness (2026-11-28): the eight small exported PNGs were rebuilt at 3x with tightened edges (upscale, then a levels curve on the alpha) so they stay crisp on high-resolution screens. Real fix if any still look soft: larger or vector originals from the sponsors.
- **One subhead style (2026-11-28)**: the paragraph under every section headline except the hero (`.recruit__intro`, `.about__body`, `.faq__sub`, `.join__body`, `.sponsors__sub`, `.sotw__line`) is 18px / 1.6 / `--dim`, 16px on phones, set by one `body …` rule in the QUICK WINS block. They were 16–21px before. Widths (`max-width`) still differ per section. Published, not committed.
- Sponsor logo sharpness, round 2 (2026-11-28): logos from small source files are shown smaller (`--w`: QVAC 92, Brass Bookie 98, Access 128, Willmot 132, Wholesale/Edmonton/Anno 150, Opal 168) so none is drawn larger than about two-thirds of its original width. Real-logo tiles use plain `opacity` instead of a CSS `filter` and no longer lift on hover (both soften bitmaps). Published, not committed.
- **Wednesday card rebuilt (2026-11-28)** to cut six text styles down to two: small mono labels (`.wc-label`) and plain sans values. Rows: WHEN "Wednesdays, 5–6pm" on one line (`.wc-big`), WHERE venue + address (`.wc-val`, `.wc-sub`), NEXT SESSION countdown in an orange-tinted strip (`.wc-next`, `[data-countdown-long]` now writes "In 4 days 8 hrs"), then a plain note (`.wc-note`) and the two buttons. The old `.when-card__day/time/count/sep/venue/addr/note` rules are unused. Published, not committed.
- Sponsor logos Opal, Edmonton and Wholesale Paint Group are now **flat white** like the rest (Ryan did not want the blue tint): Opal's dome is white with the word "Opal" cut out; Edmonton's disc is white with the hill cut out and a thin ring keeping the circle closed; Wholesale's splash and lettering are white with a clear gap around the letters. Built at 4x from the small exports.
- Training section: "Men & women · every skill level" now follows the "02 Come and Train" label on the left in grey (`--dim`) with a short rule before it, instead of sitting top right in cyan. Published, not committed.
- Sponsor logos, final white versions (2026-11-28, Ryan's spec): **Wholesale** = splash filled white, lettering white, the logo's own stroke around the lettering cleared to the background; **Opal** = white dome with the word cut out; **Edmonton** = white peak inside an empty circle with a thin white ring. The eight exported logos now have `-v2` file names (`sponsor-*-v2.png`): **rename the file whenever a logo image changes**, because browsers and SiteGround cache images by name and Ryan was still seeing old versions. Published, not committed.
- **Hero line texture (2026-11-28, a trial)**: `.hero__lines` (desktop hero) and `.card__overlay::after` (phone hero cards) lay a 4px-repeat, 1px diagonal pixel-line pattern (inline SVG) over the video with `mix-blend-mode:soft-light` at 55% opacity. Ryan asked to "see how it looks"; remove the CSS block and the div if he does not keep it.
- Sponsor logos again: Wholesale Paint Group is now one solid white shape (splash plus a margin) with the lettering cut out of it (`-v3`); the white-letters-with-cleared-stroke version looked messy at this size. Opal's cut-out word is slightly heavier and smoothed so its hairline strokes do not break up (`-v3`). Published, not committed.
- **Featured Stinger right side simplified (2026-11-28)**: the "Featured Stinger" label is hidden (the badge on the photo says it), then nickname + full name, one line of description in the standard subhead style, a row of square-cornered tags (Ryan does not want rounded pills; `#sotwTags` / `.sotw__tag`: "Thinks they play", "Actually plays", "Also answers to", built in `featured()`), and "See the full card" as an orange button (`.sotw__more`). `#sotwAka` and `#sotwDate` are no longer filled for a featured player (Stinger of the Week posts still use `#sotwDate`). Published, not committed.
- **Featured Stinger extras (2026-11-28)**: club logo in the middle of the seal (`.sotw__crest`) instead of the star; a heading row above the panel (`.sotw__head`: "Featured Stinger" + "A different player every day", `#sotwEyebrow` moved there, `#sotwHeadSub`); the "Actually plays" tag is orange (`.sotw__tag--truth`); portrait is larger (470px desktop, 230px phones) with age bracket and jumper number tags on it (`#sotwPTags`); a quiet "Meet the squad" link (`#sotwSquad`) sits beside the orange button. Published, not committed.
- **Stinger Life photos (2026-11-28)**: every card now uses the same crossfade (`lifeFade`, `data-wipe` is ignored). Tapping or clicking a photo shows the next one and stops that card auto-rotating (`manual` map keyed by the first image's `src`, so the phone slider's cloned cards stay in step); dots (`.life-dots`, built by the ticker) show the count and position. Swiping on phones still moves between cards. Card 04 (video reel) is unchanged. Published, not committed.
- **Stinger Life card 04 has a third clip (2026-11-28)**: `life-travel-3.mp4` (players piling out of the van and running to the beach; cropped to 4:5 from the `hf_20261127_231233…mp4` Ryan put in `~/Dropbox/StingersSite/`, no audio, 1.8 MB). Order: van → suitcase → beach arrival → loop. Clips now **crossfade**: the next clip starts fading in 0.9s before the current one ends (`reelNext`, `timeupdate` listener, `.is-prev` keeps the old clip visible underneath), so the beach clip comes up over the suitcase clip's shocked-face ending. Published, not committed.
- **Turning jumper in Register (2026-11-28)**: `.join__jumper` sits between the "Your jumper's waiting." headline and the sign-up text (stacked between them on phones). It is a canvas (`#jumperSpin`) drawing `working/guernsey-spin.webp`, a 61-frame sprite sheet (cells 280x470, 9 per row) made from Ryan's guernsey video (`hf_20261127_232820…mp4` in `~/Dropbox/StingersSite/`): every 2nd frame, background removed with macOS Vision subject lifting (a small Swift tool, no downloads), each frame rescaled and re-centred so the jersey no longer grows or drifts. The video only turns front-to-back (180 degrees), so the script plays frames 0–50 forwards then backwards with holds on each face: a seamless loop with no jump. `guernsey-front.webp` is the still shown before load and for reduced motion. The sheet loads only when the section is near. `upload/build.py` (gitignored) now copies `guernsey-*.webp`. Published, not committed.
- Waiting on Ryan: the photo of the player pointing at the sponsors on his back (for the "For business" box, cut out and cropped at the waist) was pasted into chat and never reached disk; he needs to save it to Downloads or the Stingers Dropbox folder.
- **Jumper is now real 3D (2026-11-28)**: Ryan rejected the sprite version (low-res, only a half turn). `#jumperSpin` is a WebGL scene (three.js 0.160 from jsDelivr, loaded only when the Register section is near): `guernsey-front.webp` and `guernsey-back.webp` (cut from the flat artwork Ryan supplied, 720x1024) are mapped onto two bulged surfaces shaped by `guernsey-front-depth.png` / `guernsey-back-depth.png`, spinning a continuous 360 every 9s at screen resolution. Falls back to the front still if WebGL or the CDN fails, and for reduced motion. `guernsey-spin.webp` is deleted. Ryan also offered Higgsfield to regenerate a video; not used.
- **Player in the "For business" box**: `backer-player.webp` (Ryan's photo `imagey.webp`, background removed, cropped at the waist) stands in the middle column of `.backer`, popping out above the box and cut off by its bottom edge; on phones it sits under the button. `upload/build.py` now also copies `.webp` and all `guernsey-*` files.
- **Featured Stinger entrance animation**: on first view (`#sotw.anim` → `.is-seen`, set in `show()`), the heading, photo (slides in and settles to its tilt), seal (pops in with a spin), name, description, tags and buttons arrive in sequence, and the backdrop photo fades in. Skipped for reduced motion. Published, not committed.
- **Jumper is a Higgsfield video (2026-11-28, final)**: Ryan rejected both the sprite and the WebGL model. Now: GPT Image 2.6 made a 3D ghost-mannequin front view from the flat artwork (2 credits), then Seedance 2.5 (`omni_reference`, 8s, 1080p, 3:4, that image as both start and end frame, flat back artwork as a reference, 128 credits) made a full 360 turn that ends where it starts. The 192 frames were cut out with macOS Vision, the stand pole trimmed, edges defringed, and encoded as transparent video: `guernsey-360.webm` (VP9 alpha, 2.3 MB) and `guernsey-360.mov` (HEVC alpha for Safari and all iOS browsers, 4.3 MB), plus `guernsey-360-still.webp`. `#jumperSpin` is a `<video>`; a script picks the file by browser, loads it when the section is near and pauses it off screen. The source video is saved as `~/Dropbox/StingersSite/guernsey-360-higgsfield.mp4`. three.js and the `guernsey-front/back/depth` files are gone.
- Player in the business box is now `backer-player-v2.webp` (960px wide, pale fringe removed, smooth edge) and about 45% larger on the page.
- **Players page (2026-11-28)**: the button on every card is now "This is me. Email me my edit link" and opens the edit-link form (PlayHQ email); the old "suggest a change" form is no longer reachable from cards (`openCard('suggest')` is unused; "Add your card" and admin edit are unchanged). Card details order is positions, then one label/value table (`.pc__facts`: Number, Stinger since, Past clubs, Awards, Bio last; values 13px in a softer white `#c3cfe2`, continuous divider lines). Inner scrollbar is orange. "Swipe the photos" hint removed (phones still say "Tap a card"). With a mouse, small photo arrows are always visible on cards with more than one photo. Published, not committed.
- **Business box is a photo banner (2026-11-28)**: `backer-sponsors-wide.webp` (Ryan's `greg2.webp`, a player on the oval pointing with both hands at the sponsors on his back) fills the whole `.backer` box with the player on the right; a navy gradient covers the left ~45% so the heading, text and "Become a sponsor" button sit together on solid colour. On phones the photo is a band across the top fading into the text. Earlier tries (waist-cropped cut-out popping out of the box; photo floating in the middle with faded edges) were rejected. Published, not committed.
- Jumper video v2 (2026-11-28): Ryan saw grey inside the armholes, edge flicker and a pale artefact at the hem. Rebuilt as `guernsey-360-v2.webm` / `.mov` / `-still.webp`: motion-interpolated to 60fps (ffmpeg `minterpolate`, 478 frames), outline taken from colour difference against the grey backdrop (steady frame to frame) with the Vision mask only as a guide, backdrop seen through armholes and collar keyed out, everything below the hem removed, alpha averaged across neighbouring frames. Script kept in the session scratchpad only.
- Business box: Ryan compared three layouts and kept the full-photo banner, with the photo moved further right (`right:-13%`).
- Stinger Life photo dots have no outline.
- **Players page hero and desktop pop-up (2026-11-28)**: `.head` content is vertically centred (equal gap above and below, about 96px at 1440 wide) with the squad photo (`working/players/squad-hero.webp`, from Ryan's `fade.png`) on the right fading out to the left and bottom (`.head::before`; faint and behind the text on phones). On screens wider than 640px, clicking a card's photo or name opens the same `#viewModal`, laid out wide: photo on the left, every detail on the right with no inner scroll box. Phones unchanged (tap anywhere on the small card). Published, not committed.
- Business banner photo fades with a mask on the image itself (its left ~48%), so its edge never shows as a straight line whatever the box width.
- Players desktop pop-up: capped at 640px tall (Greg Lees's card, the longest, measures 638px and fits exactly with no scrollbar); anything longer scrolls inside the right-hand side with an orange scrollbar. The details table has a closing line under the last row (bio), and the big nickname line has more line spacing when it wraps.
- Jumper loop: `#jumperSpin` and `#jumperSpinB` are two copies of the same video that take turns (the second starts 0.05s before the first ends and is swapped in), because a single looping `<video>` stalls briefly on every restart. Live with the v2 files; v3 files (grey gaps and pole stub removed) are being built and the page's local copy already points at `guernsey-360-v3.*`.
- **Jumper video v3 (2026-11-28, live)**: `guernsey-360-v3.webm` / `.mov` / `-still.webp`, 485 frames at 60fps (8.08s). Fixes over v2: (1) the Seedance clip stopped about 5 degrees short of a full turn and snapped on its last frame, so seven bridging frames were interpolated between the last good frame and the first, making frame-to-frame movement even across the loop; (2) plain mid-grey areas inside the outline are keyed out in the top half only (armholes, collar), because shaded white fabric at the hem is the same grey; (3) the stand pole is cleared up to the fabric and any speck under the hem narrower than 31px is removed. v2 files deleted.
- **Bios**: Ryan gave notes for about 20 players' bios and positions (see chat of 2026-11-28); drafts were written for his review. Not saved to any card until he says so. Leave out health details and anything about partners; he asked for nothing about commentary or The Jack for Greg, and nothing about Ace's hairline.
- **Bios loaded (2026-11-28)**: 21 cards got the bios Ryan approved (written from his notes), via a one-off `wp eval-file` script. Bio was replaced on every one; a position only filled an empty "thinks they play" (or, failing that, an empty "actually plays") field, so Greg, Milky, Hutchy and Navy kept their own positions. D-Mac also got awards. Previous values are saved on the server in the WordPress option `stg_bio_backup_20261128` (id → name, bio, positions, awards) for restoring. Cards still without a bio: Paul Bills, Robert Kingdom, Ryan Richardson, Sammy Kris, Stephen Turner, Trent Taylor (Ricky Nelson and Ryan Jackson kept their own).
- Register: "2027 registrations opening soon" has line-height 1.75 and its orange stroke stays level with the first line when the text wraps.
- Bios for the last six cards (Ryan Richardson, Sammy Kris, Stephen Turner, Trent Taylor, Robert Kingdom, Paul Bills) loaded the same way from Ryan's notes; all 29 cards now have a bio.
- Players pop-up has previous/next arrows (`#viewPrev`, `#viewNext`, plus the left/right keys) that step through the squad and wrap round; beside the panel on desktop, at the screen edges beside the photo on phones. "Since 2020 · season 7" never wraps (`flex-wrap:nowrap`).
- Positions for 23 cards set from Ryan's list on 2026-11-28 ("thinks they play" / "actually plays"); previous values in the WordPress option `stg_pos_backup_20261128`. Ryan's own card got the drafted bio.
- Players pop-up: stepping to another player slides the old card out and the new one in from that direction (Web Animations in `showView(i, dir)`; skipped for reduced motion). Edit-link pop-up has 26px under its text before the email box.
- Hero line texture on phones: now `.mob .card::after` with `mix-blend-mode:overlay` at 30% (the earlier `.card__overlay::after` could not blend with the video because that layer is isolated). Desktop unchanged (soft-light 55%).
- Featured Stinger on phones (2026-11-28): the heading has no rule before "A different player every day"; under the description, the facts (Thinks they play, Actually plays, Also answers to) are a left column of label-over-value with no boxes, and "See the full card" and "Meet the squad" are stacked in a right column. Desktop keeps the boxed tags.
- Players pop-up on phones/touch: the arrow buttons are hidden; swiping left or right on the pop-up moves to the next or previous player (a multi-photo strip keeps its own swipe), and a "Swipe for the next player" hint shows for about 3s the first time per visit. Desktop keeps the arrows and arrow keys.
- Players grid on desktop (2026-12-03): cards show photo, name and the two positions only, then a "View card" line; number, seasons, clubs, awards, bio are in the pop-up, which opens when you click anywhere on a card. The "This is me. Email me my edit link" button shows on both the grid card and the pop-up (Ryan asked for it back on the grid). The admin edit button still shows on grid cards for a logged-in admin.
- Players desktop pop-up is a fixed 520px tall (2026-12-03), the height Adam Hutchins's card needs (it measured 518px). Shorter cards fill the same panel; longer ones (Greg Lees, Aiden Hobson) scroll inside the right-hand side. This replaces the earlier 640px cap sized to Greg's card.
- Players pop-up: close button is 32px (was 40px); scrollbars on the players page are a blue a little lighter than the background (`#35527f`), not orange.
