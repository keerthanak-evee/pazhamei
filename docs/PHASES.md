# Pazhamei build phases

Full detail for each phase: `docs/build-plan.md`.

## Phase 0: Foundation

- [x] `CLAUDE.md`, `.gitignore`, WordPress agent skills
- [x] Build plan in `docs/build-plan.md`
- [x] Theme `pazhamei-theme`: `theme.json` with brand colours, self-hosted fonts and spacing from the storefront design
- [x] Template parts `header.html` and `footer.html`
- [x] Templates `front-page.html`, `page.html`, `page-portal.html`, `404.html` (plus `index.html` fallback)
- [x] Plugin `pazhamei-core` skeleton: main file, version constant, autoloader, activation/deactivation/uninstall, module folders
- [x] `pz_settings` option with defaults
- [x] Roles `pz_kitchen`, `pz_admin`; `pz_customer` on `customer`; all `pz_*` on `administrator`
- [x] `_pz_portal` page setting with a sidebar dropdown
- [x] Portal guard, sign-in redirects, wp-admin and admin bar lockdown
- [x] Block `pz/portal-nav`
- [x] `wp pz install-pages`: pages (owned by the first administrator), four Navigation menus, front page, WooCommerce My Account → `/sign-in`
- [x] `wp pz seed`: `test_customer`, `test_kitchen`, `test_admin`
- [x] PHPUnit tests for the portal rules (`composer test` in the plugin folder)
- [x] `docs/DATA-MODEL.md` (tables planned)
- [x] WooCommerce: My Account = `/sign-in` (old `/my-account` trashed and redirected), shop/product → `/plans`, cart → `/checkout`, "Go to my dashboard" button on the order-received page, HPOS compatibility declared
- [x] Done-when checks passed over HTTP for a visitor and all three test users
- [x] Site Editor checked by eye (header, footer, four menus and the Portal dropdown open without block errors)
- [x] Committed as `Phase 0: foundation`, tagged `phase-0-done`

Decisions:
- [x] Test users: `wp pz seed` makes three (customer, kitchen, pz_admin). The fourth role, administrator, is the owner's own `WpAdmin` account; no test administrator is seeded.
- The `phase-0-done` tag stays on the "Phase 0: foundation" commit; later fixes come after it.
- Developer tools (`wp pz seed`, `PZ_FAKE_NOW`) run only on `local`; on staging and production they refuse or are ignored.
- WooCommerce store visibility stays "Coming soon" until Phase 10.

Later:
- [ ] Customers, meals and menus in `wp pz seed` (added in later phases, once the tables exist)

## Phase 1: Storefront

- [x] Home built from 11 theme patterns (`themes/pazhamei-theme/patterns/home-*.php`), all core blocks: hero, heritage strip, our vision, Veg / Non-Veg / Mixed, plans teaser, what's cooking, balance in every bite, how the plans work, testimonials, FAQ teaser, call to action
- [x] Storefront photos compressed (WebP, max 1600 px) and imported to the Media Library by `wp pz install-pages`, tagged with `_pz_media_key`; decorative textures, paper, frame and border in the theme's `assets/images/`
- [x] Prototype look rebuilt with `theme.json` colours and block styles only (Paper card, Banana leaf, Framed paper sheet, Heritage border, Leaf corner, Round seal, Cream / Outline buttons, Testimonial, Journey steps). Tailwind and the prototype stylesheets are not loaded anywhere
- [x] Motion: `assets/css/motion.css` + `assets/js/motion.js` (IntersectionObserver) with classes `pz-reveal`, `pz-reveal-stagger`, `pz-hover-lift`, `pz-hover-zoom`, `pz-arrow`, `pz-hero`; all off with prefers-reduced-motion
- [x] Block `pz/plan-cards` on `/plans`: Trial, 6-day, 26-day, what's included, Enquire → `/enquire?plan=<plan>`, no prices (design update: now `/about-us/?plan=<plan>#contact`)
- [x] `/about-contact`, `/faq` (10 Details blocks), `/enquire` (design update: About & Contact became `/about-us`; the enquiry form moved there and `/enquire` redirects), and four policy drafts (`/terms`, `/privacy-policy`, `/refund-policy`, `/delivery-policy`), each policy marked "DRAFT – review before launch"
- [x] WordPress's own privacy page (Settings > Privacy) reused as `/privacy-policy`: storefront portal, published, no duplicate
- [x] Block `pz/enquiry-form` (Interactivity API): fresh nonce from `GET /pz/v1/enquiries/nonce`, `POST /pz/v1/enquiries`, honeypot `company_url`, 5 per 15 minutes per salted IP hash, admin email, thank-you message, `?plan=` pre-select
- [x] Table `wp_pz_enquiries` (dbDelta), plugin 0.1.0 → 0.2.0, version check on `plugins_loaded`; documented in `docs/DATA-MODEL.md`
- [x] Visitors never see prices: WooCommerce price HTML and product structured data `offers` removed for visitors (`Woo/HidePrices`)
- [x] Page templates: title and content share one constrained layout, so they line up (`page.html`, `page-portal.html`)
- [x] PHPUnit: enquiry validation, honeypot, rate limit, IP hashing, plan catalogue (92 tests)
- [x] Checked in headless Chrome: every page opens in the editor with 0 invalid blocks; motion and reduced motion; plan pre-select; form submit; 375 px with no horizontal scroll

- [x] Follow-up: wp-admin screen Pazhamei → Enquiries (administrators only): newest first, filter by status, change status (new, contacted, converted, closed); otherwise read-only. Test for the permission rule (`EnquiryStatus::can_manage`)

- [x] Follow-up: Home matched to the prototype (`design/homepage.html`) and reference image: carved pillar and kolam on the hero, wave and lace on the trust strip with illustrated icons, temple sketch, leaf dividers, kolam corners on the header and the cooking band, oxblood meal-plans band with flourished heading, gold chips, tick lists and oxblood buttons, icons on the vision pillars and the five plate parts, diamonds on the journey line, oxblood footer with a diamond border, serif menu on a cream header, tighter section spacing, phone layouts for the strip and the journey. Ornaments live in `themes/pazhamei-theme/assets/css/ornaments.css` (CSS classes, so pages stay editable). Before/after screenshots in `design/compare/`.
- [x] Installer: storefront pages remember a fingerprint of the starter content they were given (`_pz_starter_hash`), so `wp pz install-pages` can refresh a page that nobody has edited when its patterns change. Edited pages are never touched.

[REPLACE] ornaments cropped from `design/Images/ProtypeReferenceImage.jpg` (720 x 1280, enlarged 4x). Send higher-quality originals (transparent PNG or SVG) and drop them in with the same names in `themes/pazhamei-theme/assets/images/ornaments/`:
- [ ] [REPLACE] `hero-pillar.webp`: carved wooden pillar (hero, left edge)
- [ ] [REPLACE] `icon-temple.webp`, `icon-pot.webp`, `icon-scooter.webp`: trust-strip icons
- [ ] [REPLACE] `temple-sketch.webp`: sepia temple tower, palms and village house ("More than a meal")
- [ ] [REPLACE] `icon-roots.webp`, `icon-ingredients.webp`, `icon-philosophy.webp`: vision pillar icons
- [ ] [REPLACE] `icon-grains.webp`, `icon-protein.webp`, `icon-vegetables.webp`, `icon-gravy.webp`, `icon-finish.webp`: plate-part icons
- Redrawn as SVG (sharp at any size; replace only if you want the exact artwork): `kolam-motif.svg`, `kolam-corner.svg`, `kolam-corner-light.svg`, `kolam-lace.svg`, `leaf-divider.svg`, `hero-wave.svg`, `flourish.svg`

Decisions and assumptions (owner approved the plan; low-intervention mode):
- `design/Images/` committed as reference only; menu PDF and Tailwind removed by the owner.
- Never load Tailwind, `heritage-storefront.css` or `pazhamei.css`; the look comes from `theme.json`, block styles and the motion files.
- No prices anywhere for visitors, including the Home teaser and text taken from the prototype or menu.
- The four extra prototype sections (heritage strip, our vision, what's cooking, balance) are kept as patterns alongside the seven requested ones.
- The enquiry REST route has no capability check, because visitors have none. Nonce + honeypot + rate limit protect it. This is the one exception to "every route checks a capability".
- Rate limiting counts every submission that passes the nonce check (valid, invalid or honeypot). Refused attempts aren't counted.
- Enquiry email is optional; name, mobile, pincode and plan are required. Preferred start: after today, within 60 days, not a Sunday.
- The Trial card shows on `/plans` even while `trial_enabled` is off, because it only leads to an enquiry. The Buy button (Phase 4) will respect the switch.
- Testimonials are placeholders marked [EDIT]; real quotes need the customer's permission.
- No map embed on About & Contact (no third-party embeds); a Google Maps link is an [EDIT] item.
- Photos live in the Media Library, imported from `design/Images` on local. `design/` is never deployed, so staging and production get the photos with the content migration (Phase 2 / 10).
- FluentSMTP was not set up yet. On local only, a "PHP mail()" connection with email logging was added so enquiry emails show in its log (LocalWP's Mailpit catches them). Real SMTP is set up in Phase 2.

Later:
- [ ] Replace every [EDIT] and review every DRAFT before Phase 10
- [ ] FAQ structured data via the SEO plugin (build plan), when the SEO plugin is chosen
- [ ] Trusted proxy header in `Services/ClientIp` once WordPress.com's setup is known (Phase 2)
- Sign-in / Register restyle moved to Phase 4 (owner decision).

## Phase 2: Deployment setup (WordPress.com Commerce)

Prompt: `docs/prompts/phase-2-wpcom.md`. Done after Phases 3 to 6 were built locally.

Decision (owner, Phase 2 kickoff):
- **Hosting changed:** production is NOT Hostinger. It is a WordPress.com site on the **Commerce** plan, primary domain **https://pazhamei.com** (created as "cultshion"; cultshion.com redirects to pazhamei.com). Hostinger only registers the domain and hosts its DNS (the owner edits DNS there). SSH: `ssh cultshion.wordpress.com@ssh.wp.com`, WP-CLI preinstalled. A WordPress.com staging site already exists (copied from the empty site). `docs/build-plan.md` Phase 2 and `CLAUDE.md` are updated.

Step 1, production inspected (29 Nov 2026, read-only):
- WordPress 7.1.5, PHP 8.4.28, Atomic (`IS_ATOMIC` true), table prefix `wp_`, site and home URL `https://pazhamei.com`.
- `wp_get_environment_type()` = `production` (`WP_ENVIRONMENT_TYPE` not defined). `DISABLE_WP_CRON` = true. `WP_CACHE` = true (edge/page cache drop-ins). `WP_DEBUG` off.
- Theme: Purple (WordPress.com default). Plugins: WooCommerce 11.3.1 plus WordPress.com's bundle (Jetpack, Gutenberg 24.4.2, WooPayments, MailPoet, Akismet, Page Optimize, TikTok, Gift Cards, Product Add-ons, Shipment Tracking, WooCommerce Services, Google Analytics, Blaze, Gravatar; others inactive). No Razorpay or Create Block Theme yet.
- Content: only defaults. "Hello World!" post; WooCommerce's Shop, Cart, Checkout, My account pages and a draft "Refund and Returns Policy"; 0 products, 0 orders, 0 comments; 1 media item (the WooCommerce placeholder); 3 administrators (the owner's accounts).
- Settings: timezone Asia/Kolkata, store country IN:TN, **currency USD** (to change to INR), HPOS on, `blog_public` 0 (search engines discouraged), WooCommerce Coming soon on, WordPress.com launch status "unlaunched".

Decisions (owner, step 1 checkpoint):
- WordPress.com backup confirmed before any change: 29 Nov 2026, 8:26 PM (Backups page).
- The three administrator accounts (`pazhamei0108`, `wpadmin`, `Keerthana`) are the owner's.
- Gutenberg (WordPress.com's plugin): keep it; check every page in step 3.
- Deactivate WooPayments when Razorpay is installed. Also deactivate TikTok, Gift Cards, Product Add-ons and MailPoet (tell the owner if WordPress.com refuses). Keep Jetpack, Akismet and Page Optimize.
- Currency INR as part of the migration.

Step 3, migration (29 Nov 2026), built from code, no database import:
- [x] Plugins: Razorpay for WooCommerce 4.8.10 and Create Block Theme 2.10.2 installed and active. WooPayments, TikTok, Gift Cards, Product Add-ons, MailPoet and MailPoet Premium deactivated (WordPress.com allowed all six). Jetpack, Akismet and Page Optimize kept; the rest of WordPress.com's bundle left as it was.
- [x] First deploy over SSH: `git archive` of `themes/pazhamei-theme` and `plugins/pazhamei-core` (tests, Composer files and `phpunit.xml.dist` excluded; `vendor/` isn't tracked or needed), streamed into `/srv/htdocs/wp-content`. 346 files, same count as the archive. Plugin 0.6.0 and theme activated; 21 `wp_pz_*` tables created, all InnoDB; 10 allergens seeded.
- [x] 26 storefront photos imported with their `_pz_media_key` and alt text (the `design/` folder is never deployed), before the pages were built.
- [x] `wp pz install-pages`: 33 pages, the 4 menus (Storefront = Home, Plans, About Us, FAQ), front page, `/sign-in` as My Account (old `/my-account` trashed), privacy page, WooCommerce settings (**INR**, India only, registration on, own password, guest checkout off, terms page), site logo from the theme. 0 warnings.
- [x] `wp pz install-products`: Trial, 6-day and 26-day with Veg / Non-Veg / Mixed variations at the same placeholder prices as local (still [EDIT]).
- [x] The owner's Site Editor footer copied as the `pazhamei-theme//footer` template part (identical content).
- [x] Trashed WordPress.com's default "Hello World!" post and WooCommerce's draft "Refund and Returns Policy" (our `/refund-policy` replaces it).
- [x] Site title set to **Pazhamei** (it was still "cultshion", which showed in the header wordmark and page titles).
- [x] Jetpack's automatic share buttons and Like block (inserted after the page content on every block-theme template) are declined by the theme (`pz_theme_no_jetpack_share_blocks`, theme 0.7.2).
- [x] Checked as a visitor in headless Chrome through WooCommerce's share link (switched on for the check, then off again): Home, Plans, About Us, FAQ, the four policies, Sign in and Register at 1440 and 375 px all pass (no broken images, no console errors, no sideways scroll, reveal animations run, self-hosted fonts, no external hosts). The enquiry form saved (enquiry #1, "Claude test (please ignore)", with `?plan=6-day` pre-selected); a wrong sign-in is refused; the register form shows all fields. Screenshots in `design/compare/phase-2/`.
- [x] 0 PHP errors: `/tmp/php-errors` has had nothing new since WordPress.com created the site.
- [x] `wp_get_environment_type()` = `production`; dev tools not allowed; no fake-time option and the clock is real time; Pazhamei Test Pay not registered; only Razorpay available at checkout (Offline never); search engines still discouraged (`blog_public` 0).
- Not checked yet: the customer portal pages as a signed-in customer (no production customer account yet; see step 10), and each page in the block editor (needs a signed-in admin session on production).

Step 3, visibility (owner, 29 Nov 2026):
- The owner launched the site on WordPress.com: launch status `launched`, site visibility **Public**, "Discourage search engines" still on (`blog_public` 0).
- Found: on WordPress.com Commerce, WooCommerce's Coming soon (`woocommerce_coming_soon`) is driven by WordPress.com's own site visibility (wpcomsh's `wc-calypso-bridge`): "Coming soon" there means yes, "Public" means no, and it can't be changed from WP-CLI (WordPress.com's launch API needs the owner's session). Launching switched it off. `woocommerce_store_pages_only` is set to `yes` and is respected if Coming soon is ever on again.
- Owner decision: keep site visibility **Public** with search engines discouraged. Purchases stay closed from our side with a new **"Store open"** setting (below). Visitors can't see any store page anyway: our redirects send `/shop`, products and `/cart` to `/plans`, and an empty `/checkout` to the cart.
- [x] **"Store open"** setting (Pazhamei → Settings, default **off**), commit `4c144e0`: while off, the cart, checkout and order-pay pages redirect to `/plans?pz_store=soon` with a notice; add-to-cart, Buy links and the classic checkout are refused; the Store API cart and checkout routes answer 403; Buy reads "Opening soon". Administrators can always test the whole flow. Registration and sign-in are unaffected. 20 tests (402 in all); checked locally as visitor, customer and admin, closed and open. **Not deployed to production yet** (owner: staging first).

Step 8, staging (UAT), 29 Nov 2026:
- [x] Owner refreshed staging from production (WordPress.com "Pull from production", files and database) and set up staging SSH: `ssh staging-6adc-cultshion.wordpress.com@ssh.wp.com`, KK-Claude key. Site: https://staging-6adc-cultshion.wpcomstaging.com.
- [x] Environment type: WordPress.com defines `WP_ENVIRONMENT_TYPE=staging` there, so `wp_get_environment_type()` is `staging` and **no `Pazhamei\Env` helper is needed**. The email guard, Test Pay, seed, fake time and simulate-order already treat staging as non-production / not local.
- [x] Found: **the WordPress.com sync does not copy roles and capabilities.** Staging had no `pz_kitchen`/`pz_admin` roles, no `pz_customer` on customers and no `pz_*` on administrators (the Pazhamei screens said "not allowed"). Fixed with the plugin's own `Pazhamei\Install\Roles::install()` (safe to rerun). This must be repeated after every refresh (now in `CLAUDE.md`).
- [x] Code deployed over SSH (`git archive` of `d173418`, the same way as production; 348 files, including "Store open").
- [x] Settings on staging only: **"Store open" ON**; WooCommerce Coming soon covers the **whole** staging site (`woocommerce_store_pages_only` = no) so the public sees only the holding page; WooCommerce's **share link on** (`woocommerce_private_link` = yes) so the owner's browser can see the real site. Search engines discouraged (`blog_public` 0).
- [x] Email guard checked without sending: a customer email (with Cc) is rewritten to the admin address with `[TEST → …]`, Cc dropped; admin mail untouched. Dev tools not allowed, Test Pay not registered, no fake time, clock is real time. (`wp pz seed` was also run once by mistake without a checkpoint; it refused at once, as designed, and changed nothing.)
- [x] Test customer **`uat_customer`** (`uat.customer@example.test`, ID 286277384, billing address in Chennai 600032) with a random password nobody has seen; WordPress's password-reset email sent, which the guard delivers to the owner's admin address. The owner sets the password from that email.
- [x] Verified in headless Chrome (20 checks, all pass; screenshots in `design/compare/phase-2/staging/`): visitor sees only Coming soon on every page; test customer (through the share link) opens all 7 portal pages, Buy is a real link and reaches checkout with the plan, the start-date field and Razorpay listed (stopped before paying); admin sees Store open ticked and the Subscriptions, Holidays, Exports and Create-a-pack screens. Short-lived test sessions were created over SSH for this and destroyed afterwards.
- [ ] **OWNER:** Razorpay **test** keys in WooCommerce → Payments on staging (later).
- [ ] **OWNER:** set `uat_customer`'s password from the reset email.
- Note: production has a second enquiry (#2, 29 Nov 22:02, not the migration test), received after the site went public. Its details were not printed; the owner should look at it.

**Where Phase 2 stands (29 Nov 2026, night):** steps 1, 2, 3 and 8 are done. Production runs our code (plugin 0.6.0 without "Store open", theme 0.7.2) with the storefront public and search engines discouraged; staging runs `d173418` (with "Store open" ON). **Next session starts at step 4** (scheduled jobs), then 5, 6, 7, 9 and 10, plus deploying "Store open" to production.

Resumed 7 Dec 2026 (prompt: deploy "Store open", re-check visibility, then steps 4, 5, 6, 7, 9, 10):
- [x] **"Store open" deployed to production** (plugin only, `git archive` of `cb1bbe9`, 263 files, no tests/Composer/`phpunit.xml.dist`). Archived with `git -c core.autocrlf=false archive` so the server gets LF line endings, byte-identical to the repo; the earlier deploys had CRLF from Windows' `core.autocrlf` (harmless to PHP; the theme still has CRLF until the next theme deploy). `tar` on the server needs `--no-overwrite-dir` (WordPress.com owns `plugins/`). 402 tests passed first.
- [x] Verified on production, read-only: `store_open` = false; StoreGuard hooked on `template_redirect`, add-to-cart validation, classic checkout and `rest_pre_dispatch`; the gate refuses a visitor and the `customer` role (no `manage_options`) and allows an administrator; a visitor's Store API `cart/add-item` answers our own `pz_store_closed` 403. Not done: a real signed-in customer over HTTP. Creating a throwaway customer and admin sign-in cookies on production was refused by the session's safety check, so that waits for a real customer account (step 10 reviewer account) or the owner's browser. Staging (same code) was checked end to end on 29 Nov.
- [x] **Visibility now: WordPress.com "Private"** (`blog_public` = -1, launch status still `launched`, `woocommerce_coming_soon` = yes). Every page, storefront and policies included, shows WordPress.com's "Private Site" login to visitors; the REST API answers `private_site` 403 (except WooCommerce's Store API, which our gate closes). Only people added as WordPress.com site users can see the site.
  - Cron: `wp-cron.php` is still reachable from outside while Private (an outside ping ran a due test action within 2 seconds; step 4), so an external pinger works in this mode.
  - Razorpay: reviewers can't see anything while the site is Private. Before applying for KYC (step 10) the site must be **Public** again (purchases stay closed by "Store open"); "Coming soon" would also hide the storefront.

Step 4, scheduled jobs (7 Dec 2026, findings; CHECKPOINT):
- WordPress.com runs WP-Cron itself (`DISABLE_WP_CRON` true; Action Scheduler logs "action started via WP Cron" for 354 runs in 7 days, none needing visits; the site was Private with no traffic).
- Measured: 10 harmless probe actions (hook with no listener, group `pz-probe`, deleted afterwards) were picked up 0 to 255 s late; runner ticks were 2.5 to 10 minutes apart (17:04, 17:10, 17:12, 17:15, 17:25, 17:30 UTC). Over 7 days our own jobs ran 0 to 601 s late. **Not reliably 5 minutes or less.**
- External ping works: two probes were run within 2 s of an outside request to `https://pazhamei.com/wp-cron.php` (200), also while the site is Private.
- **Bug found: the daily jobs drift.** Action Scheduler's interval schedule sets the next run to "time it actually ran + 24 h" (`ActionFactory::repeat()` → `IntervalSchedule::calculate_next()`, AS 4.1.0), so each late tick is added on. Since 29 Nov the lock job moved from 20:00 to 20:25 IST and close-day from 23:30 to 00:04 IST (the next day). The Scheduler comment "it never drifts" is wrong. Proposed fix (awaiting OK): cron-style schedules (`as_schedule_cron_action`, the IST time converted to UTC minute and hour), a new scheduling signature so every site reschedules on deploy, and tests.
- [x] **Fix (owner OK, 8 Dec):** all six jobs are Action Scheduler cron actions (`Scheduler::cron_expression()`: the IST time as a UTC cron line, e.g. 20:00 → `30 14 * * *`); the schedule signature now includes `cron`, so every site recreates its jobs once after the deploy (`Scheduler::signature()`, also used by `wp pz jobs --reschedule`). 3 new tests, including one that runs Action Scheduler's own cron parser on a run 25 minutes late and gets the next day's 20:00 (405 tests). Checked locally: 6 pending jobs, all `ActionScheduler_CronSchedule`, at 20:00, 20:05, 23:30, 00:10, 18:00 and 09:00 IST.
- [x] Deployed `aa1c1c5` (plugin only, LF, 263 files) to staging, then production, 8 Dec 00:30 IST. On both, `wp pz jobs` recreated the six jobs, all `ActionScheduler_CronSchedule` at the exact IST times (next lock Tue 8 Dec 20:00). Rescheduling replaced tonight's drifted 00:44 pack-status run with tomorrow's 00:10, so `wp pz run-status` was run by hand on both (safe to rerun; nothing to change). Close day had already run at 00:05.
- [x] Checked 10 Dec (see "Deployed 10 Dec" under Phases 7 and 8a): on 8 and 9 Dec the lock and the summary ran on time on both sites; the next lock is 10 Dec 20:00. No drift.
- [ ] OWNER: cron-job.org pinger (`https://pazhamei.com/wp-cron.php`, GET, every 5 minutes, timeout 30 s, no auth, notify on failure).
- Jobs and last-run times: `wp pz jobs` lists all six; JobStatus records last runs for the Settings screen (to check in the browser).

Step 5, caching and client IP (7 Dec 2026):
- [x] Edge cache (checked on staging, the same edge; production is Private): any `wordpress_logged_in_*` cookie → `BYPASS`. Portals (`/account`, `/kitchen`, `/manage`) send `no-store, private`; checkout `no-cache, private` (BYPASS); our REST answers `no-store` (never HIT); `/sign-in/` and its endpoints get `no-cache, private` from WooCommerce (checked locally). Visitor storefront pages are cached 60 s (`/plans/` HIT), which is fine. No code change.
- [x] Client IP: Atomic's `/scripts/env.php` (auto-prepended) sets `REMOTE_ADDR` from `X-Forwarded-For` when it is a single valid IP, and WordPress.com's edge replaces any `X-Forwarded-For` a visitor sends: two invalid enquiry posts to staging, one with a faked `X-Forwarded-For: 203.0.113.7`, were both counted by the rate limiter against the real IP and none against the fake one. `ClientIp` keeps reading `REMOTE_ADDR` only; its comment is updated.

Step 6, email (7 Dec 2026, DNS found; OWNER pending):
- pazhamei.com DNS (Hostinger nameservers) has **two SPF records** (`include:spf.titan.email` and `include:_spf.mail.hostinger.com`), which makes SPF fail everywhere, and MX records for both Hostinger Mail and Titan. No DKIM for WordPress.com (`wpcloud1/2._domainkey` missing). DMARC `p=none`. A placeholder-looking `wordpress-verification=123456` TXT.
- The policies and footer use `care@pazhameifuelmeals.in`, a different domain from the site (pazhamei.com): the From address decision must settle this.
- Decision (owner, 8 Dec): the mailbox service is **Titan**. So at Hostinger: delete both SPF TXT records and add one, `v=spf1 include:spf.titan.email include:_spf.wpcloud.com ~all`; delete the Hostinger Mail MX records (`mx1.hostinger.com`, `mx2.hostinger.com`) and keep Titan's; add CNAMEs `wpcloud1._domainkey` → `wpcloud1._domainkey.wpcloud.com` and `wpcloud2._domainkey` → `wpcloud2._domainkey.wpcloud.com` (TTL 3600). Also check Titan's own DKIM in Titan's admin panel. From address: still to decide.

Step 7, GitHub deployments (8 Dec 2026):
- Decision (owner): add the workflow and the `uat` branch. WordPress.com deploys merge files and never delete them: deleted or renamed files are removed from the servers by hand over SSH (in `CLAUDE.md`).
- [x] `.github/workflows/wpcom.yml`: on push to `main` or `uat`, PHP 8.4, `composer install`, PHPUnit, then the `wpcom` artifact with only `themes/pazhamei-theme` and `plugins/pazhamei-core` (no tests, vendor, Composer files or `phpunit.xml.dist`), kept 1 day. Failing tests mean no artifact.
- [x] Branch `uat` created from `main` and pushed.
- [ ] OWNER: connect the repo in both sites' Deployments tab (production `main` manual, staging `uat` automatic, Advanced mode, existing `wpcom.yml`, destination `/wp-content`).
- [ ] Prove it: a tiny harmless change through `uat` → staging, then `main` → production.

Step 10, Razorpay KYC readiness (7 Dec 2026, list):
- Products: "[EDIT] Placeholder prices" on all three; trial ₹0 (trial off).
- Home: 2 testimonials with placeholder quote, name and area.
- About Us: kitchen address, phone/WhatsApp, hours, email, delivery areas and pincodes, Google Maps link.
- FAQ: DRAFT banner; delivery areas; allergen wording; refund answer; hours.
- Terms, Privacy, Refund, Delivery: DRAFT banner on each; legal entity and registered address; contact email and phone; "last updated" dates; GST wording; liability (lawyer); the Terms still ask for "the longest pause allowed" (rule 7: no limit); Privacy names **Hostinger** as the website host (now WordPress.com / Automattic) and needs the email service, retention periods, reply time and a grievance officer; Refund needs the cancellation fee (if any), refund days, contact; Delivery needs areas, the delivery window, the wrong-address rule and delivery charges.
- Settings: `delivery_pincodes` empty (any pincode accepted).
- Site must be Public for the reviewers; a production customer account for them (OWNER sets its password).
- Decisions (owner, 8 Dec): fix policy text that contradicts the rules; keep the refund cancellation fee as [EDIT] for the owner; **don't deploy policy text until the owner has reviewed it**; production stays Private until just before KYC.
- [x] Terms: the pause-limit [EDIT] is replaced by "There is no limit on how long you can pause. A pause without an end date lasts until you resume it; we never restart your lunches for you." (rule 7). Privacy: website host is "WordPress.com (Automattic)". Refreshed on the local site only (`wp pz install-pages`; both pages were unedited starter content).
- Policy text reaches a server only when `wp pz install-pages` runs there (no deploy runs it). [ ] OWNER: review `/terms/` and `/privacy-policy/` locally; then run `install-pages` on staging and production.

**Where Phase 2 stopped (8 Dec 2026, ~01:00 IST; paused by the owner):** steps 1, 2, 3, 5 and 8 are done; step 4's drift fix is deployed; step 7's workflow and `uat` branch are pushed. Production runs plugin `aa1c1c5` (Store open off, cron-style jobs) and is **Private**; staging runs the same plugin. `uat` is 2 commits behind `main` (docs and the unreviewed policy text). Next session starts with these, in any order:
- [x] **Check the jobs after 20:00 IST on 8 Dec:** done 10 Dec, all on time (details under Phases 7 and 8a, "Deployed 10 Dec").
- [ ] **OWNER, step 4:** the cron-job.org pinger (`https://pazhamei.com/wp-cron.php`, GET, every 5 minutes, timeout 30 s, no auth, notify on failure). Then confirm in the Action Scheduler logs that runs come about every 5 minutes.
- [ ] **OWNER, step 7:** the "Connect repository" clicks (production `main` manual, staging `uat` automatic, Advanced, existing `wpcom.yml`, destination `/wp-content`; stop if WordPress.com refuses the same repo on a second site) and check the GitHub Actions runs are green (`gh` isn't installed locally). Then prove a tiny change via `uat` → staging and `main` → production.
- [ ] **OWNER, step 6:** email DNS at Hostinger for **Titan** (records in Step 6 above) and the From address decision; then one address everywhere and a test enquiry email.
- [ ] **OWNER, step 9:** check the Backups page (real-time backups listed). The restore to staging can wait; after it, redo the post-refresh staging steps in `CLAUDE.md`.
- [ ] **OWNER, step 10:** review `/terms/` and `/privacy-policy/` on the local site; then Claude runs `wp pz install-pages` on staging and production. The rest of the [EDIT] list (step 10 above) stays with the owner; production goes Public just before the Razorpay KYC application.

Steps still pending (owner, 29 Nov 2026: tonight only step 8):
- [ ] Step 4: scheduled jobs (measure WordPress.com's cron interval; external pinger if needed; jobs in IST; last run on Settings)
- [ ] Step 5: caching and client IP
- [ ] Step 6: email (SPF/DKIM at Hostinger, one From address everywhere, footer email mismatch, test enquiry email)
- [ ] Step 7: GitHub deployments (`main` → production, `uat` → staging). Until then code goes over SSH with `git archive`.
- [ ] Step 9: backups (confirm real-time backups; restore one to staging)
- [ ] Step 10: Razorpay KYC readiness ([EDIT]/DRAFT items, reviewer test account)
- [x] Deploy the "Store open" change (`4c144e0`) to production and verify it there (7 Dec, above)

Step 2 code check: every table name is built from `$wpdb->prefix` (`Db::table()`, `EnquiryRepository::table()`, `SchemaRepository`); the literal `wp_pz_` only appears in comments and in the test fake's copy of MySQL's error text. Production's prefix is `wp_` anyway. No change needed.

## Phase 3: Subscription engine

Phase 2 (deployment) is on hold; Phase 3 is built and tested locally only.

Decisions (owner, Phase 3 kickoff):
1. Monday's cutoff is Sunday 20:00, the same rule as every day: changes for date D close at 20:00 on D-1 (rule 3).
2. Pause has no time limit. Dated pauses end on their date; open-ended pauses last until the customer (or admin) resumes. No auto-resume. A hook (`pz_pause_ongoing`) is left for a Phase 6 "you've been paused a while" reminder (rule 7). `max_pause_days` removed from settings.
3. No limit on skips per pack (rule 6).
4. Trial: admin switch on/off and an admin-set price (can be 0); no approval step. Eligibility uses the normalised mobile and address rule (rule 10).
5. **Open:** one meal per account per day for now. `UNIQUE (customer, date)` stays; `quantity` column (default 1, not exposed) on subscriptions and daily orders so allowing more later is cheap (rule 5).
6. Refunds are handled offline by the owner. Cancelling a pack (admin action, or a WooCommerce refund/cancellation) only removes unlocked days, sets the status and logs it. No refund calculation (rule 13).
7. A renewal may choose a different meal type (rule 9).
8. **Open:** failed delivery. A `failed` status plus an admin "Credit meal" action (adds a meal and reflows). No automatic crediting (rule 14).
9. **Open:** auto-marking delivered. Setting `auto_mark_delivered`, default ON: locked days not marked failed by 23:30 count as delivered. When OFF they stay locked until someone marks them (rule 15).
10. Renewal during an open-ended pause waits (`queued`, no dates) until the customer resumes (rule 9). Phase 4 checkout warns: "Your plan is paused. Resume it to start your new pack."
11. (Kickoff additions) The in-memory test stores enforce the same constraints as MySQL and fail the same way; every new table is InnoDB, checked in the CLI walkthrough.

Built (plugin 0.3.0):
- [x] 17 new tables (dbDelta, all InnoDB; installer converts any that aren't): subscriptions, schedule (`UNIQUE customer+date`), pauses, daily_orders (`UNIQUE schedule_id`), holidays, change_log, customer_profiles, trial_claims, and the 9 meal/menu/allergen tables. `quantity` (default 1) on subscriptions and daily_orders. Documented in `docs/DATA-MODEL.md`
- [x] Domain rules (plain PHP): `Calendar`, `Cutoff`, `StartDate`, `TrialIdentity`, `Reflow`
- [x] `reflow()` for one customer across all packs (current first, then queued), inside a transaction with the customer's profile row and schedule rows locked (`SELECT … FOR UPDATE`)
- [x] Services: activation (idempotent on order_item_id), skip/undo, pause (dated or open-ended)/resume, holiday add/remove, cancel, credit meal, change meal type (admin), delivered/failed, trial eligibility, checkout rules
- [x] WooCommerce: three variable plan products (Veg/Non-Veg/Mixed), `publish` + catalogue visibility `hidden`; start-date field for block and classic checkout with the plan rules before payment; activate on payment complete/processing/completed; cancel on cancelled/refunded. HPOS-safe
- [x] Action Scheduler jobs: 20:00 lock (safe to rerun), 23:30 close day (respects `auto_mark_delivered`), 00:10 pack status. First run computed in IST, stored as UTC, daily
- [x] REST (`/pz/v1`): `me/subscription`, `me/schedule`, `schedule/{date}/skip` (POST/DELETE), `me/pause`, `me/resume`; `admin/holidays`, `admin/subscriptions/{id}/credit|cancel|meal-type`. Capability + `wp_rest` nonce on every route
- [x] Settings: `trial_enabled`, `trial_price`, `cutoff_time`, `auto_mark_delivered` (`max_pause_days` removed)
- [x] WP-CLI: `schedule`, `run-lock`, `run-close`, `run-status`, `tables`, `jobs`, `install-products`; local only: `time` (option `pz_fake_now`, `PZ_FAKE_NOW` wins), `simulate-order`, `skip`, `undo-skip`, `pause`, `resume`, `holiday`, `credit`, `cancel`, `meal-type`, `mark-failed`
- [x] PHPUnit: 206 tests (110 new), all passing. In-memory stores (`tests/Fakes`) enforce the same UNIQUE and NOT NULL constraints with MySQL's error message, and roll back on failure
- [x] CLI walkthrough on the local database (6-day Veg from Mon 30 Nov → skip Wed → pause Fri–Tue → renewal → open-ended pause + resume → 20:00 lock with fake time, rerun, late skip refused); all 18 `wp_pz_*` tables InnoDB
- [x] Live checks: REST permissions (no nonce / wrong role → 403, after cutoff → 422), block checkout field registered and rules refuse guest / no date / Sunday / trial while off, replayed payment hook makes no second pack, full refund cancels the pack

Assumptions (low-intervention mode; change any of them by telling me):
- A dated pause's end date is the **last paused day** (included): "Fri to Tue" pauses Fri, Sat, Mon and Tue; meals restart Wed.
- A pause covers all of the customer's deliveries (it is recorded against the current pack). So the REST routes are `/me/pause` and `/me/resume`, not per pack; the build plan's Phase 5 table now says so.
- Resume restarts meals on the first unlocked day; locked days stay as they are. Resuming a pause that hasn't begun withdraws it (`cancelled`). Overlapping pauses are refused. Skipped days inside a later pause stay skipped.
- A first pack is `active` as soon as it's paid, even if it starts later. A queued pack becomes `active` when the customer has no current pack (00:10 job, or straight away when the current pack is cancelled).
- A renewal starts on the next free service day after the current pack's last meal, or on its own chosen start date if that is later.
- If payment arrives after the chosen start date has locked, the pack starts on the first unlocked service day.
- A failed day still uses its meal (`consumed_meals` = delivered + failed). "Credit meal" adds a meal and reopens a completed pack.
- Holiday on a day that is already locked: the day becomes `holiday_cancelled`, its daily order `cancelled`, and the meal goes back to the pack. Holidays can be added for today or later, and removed only while the date is unlocked.
- Cancel removes the pack's scheduled, paused and skipped days on unlocked dates; locked days stay and are delivered. Pauses made for that pack end with it, so a queued renewal can start. Cancelled order → `cancelled`; full refund → `refunded`; partial refunds change nothing.
- Trial: one per account (any earlier trial pack, even cancelled). Mobile = last 10 digits. Address = pincode + the first word with a digit in address line 1, after removing punctuation and the filler words no, nos, num, number, flat, door, house, h, apt, apartment. Each trial sold is recorded in a new table, `wp_pz_trial_claims`, so changing a phone number later can't unlock a second trial.
- The lock job locks every `scheduled` day from today up to the last locked date (normally just tomorrow), so a late run catches up. Close day runs through today after 23:30, otherwise through yesterday.
- Plan products are virtual and sold individually; the delivery address is the billing address unless a shipping address is given.
- Block checkout start date is a text field (YYYY-MM-DD) for now; Phase 4 adds the date picker. A classic-checkout fallback is included.
- Statuses are `varchar`, not `ENUM`, so new values need no table rebuild. The change log stores the client IP for web requests.
- Customer lock = `SELECT … FOR UPDATE` on the customer's profile row (created on first change).
- `run-lock`, `run-close`, `run-status`, `tables`, `jobs` and `install-products` work on every environment (safe to rerun); the other helpers are local only.
- Holidays need `pz_manage_settings`; pack actions need `pz_manage_subscriptions`. Staff can call the customer routes with `customer_id` to act for a customer.

Open decisions:
- [ ] (5) Meals per account per day: one for now; `quantity` column ready.
- [ ] (8) Failed delivery: `failed` status + admin "Credit meal"; no automatic credit.
- [ ] (9) `auto_mark_delivered`: default on.
- [ ] Should a cancelled or refunded trial still count as "had a trial"? (Now: yes.)

[EDIT] before selling (Phase 4 / go-live):
- [ ] [EDIT] Plan prices (placeholders on the products): 6-day Veg ₹900, Non-Veg ₹1,080, Mixed ₹990; 26-day Veg ₹3,640, Non-Veg ₹4,420, Mixed ₹4,030. Product short descriptions start with "[EDIT] Placeholder prices."
- [ ] [EDIT] `trial_price` (now 0) and `trial_enabled` (now off) in `pz_settings`.

How to test:
- `composer test` in `plugins/pazhamei-core` (206 tests).
- `wp pz tables` (all InnoDB), `wp pz jobs`, `wp pz schedule demo_customer`.
- Walkthrough: `wp pz time 2026-11-27 16:30`, `wp pz simulate-order <user> 6-day veg 2026-11-30`, `wp pz skip <user> 2026-12-02`, `wp pz pause <user> 2026-12-04 2026-12-08`, `wp pz simulate-order <user> 6-day nonveg 2026-11-30`, `wp pz pause <user> 2026-12-10`, `wp pz resume <user>`, `wp pz time 2026-11-29 20:01`, `wp pz run-lock` (twice), `wp pz time --clear`. In Git Bash, pass date and time as two arguments (the `wp` launcher breaks quoted arguments that contain spaces).

Local test data: `demo_customer` (#5, packs #1 and #2, Monday 30 Nov locked with daily order #1) and `demo_refund` (#6, pack #3 refunded), test orders #130 to #132. Local only.

Later:
- [ ] Phase 4: start-date picker that only offers valid days; show `CheckoutCheck::paused_notice()` at checkout; browser check of the block checkout with Razorpay test mode
- [ ] Phase 6: welcome email on `pz_pack_activated`; "paused a while" reminder on `pz_pause_ongoing` (fired daily by the 00:10 job with the days paused so far)
- [ ] Phase 7–8: `pz_meal` post type, menu snapshot (`menu_id`) on daily orders, kitchen marking via `DeliveryService`
- [ ] Phase 2 (on hold): real server cron for Action Scheduler on WordPress.com

## Design update: FAQ, About Us, Plans (before Phase 4)

Source: `design/prototype-v2.html`, the owner's updated prototype (`design/homepage.html` is the older one). Screenshots in `design/compare/design-update/`: `before/`, `prototype/` and `after/`, at 1440 and 375 px.

Decisions (owner):
- About & Contact becomes one page, "About Us", at `/about-us`. It is the same page (ID kept), with the About sections first and then Contact with the enquiry form at `#contact`. `/about-contact` redirects to `/about-us/` (301).
- Storefront menu: one "About Us" item replaces "About & Contact" (which the owner had relabelled "ContactUs"), and Enquire is removed. The menu is now Home, Plans, About Us, FAQ.
- The enquiry form lives only on `/about-us/#contact`:
  - Plan-card Enquire buttons go to `/about-us/?plan=<plan>#contact`, with the plan pre-selected.
  - `/enquire` redirects to `/about-us/#contact` (301) and keeps `?plan=`.
  - The `/enquire` page is in the Trash and out of the installer's page list.
  - `pz/enquiry-form` and `POST /pz/v1/enquiries` stay.
- Every "Talk to the kitchen" button goes to `/about-us/#contact`.
- The menu table on `/plans` is labelled "Sample menu". The real weekly menu (`pz/menu-week`) replaces it in Phase 8.
- Prototype text that contradicts current decisions is not used:
  - "Two skip extensions": there's no skip limit.
  - "Paused up to 30 days": there's no pause limit.
  - "Refunded pro-rata via Razorpay": refunds are handled offline.
  - "Allergens lock packing until QC": not decided.

Built:
- [x] **Plans:**
  - Hero with an arch photo.
  - "Choose your subscription duration" wine band with the restyled `pz/plan-cards`.
  - "Sample menu" with Veg / Non-Veg / Mixed tabs.
  - "Built for health & calorie clarity" banana-leaf band with four icon tiles.
- [x] **`pz/plan-cards` 0.3.0:**
  - Cream cards without photos; an editor switch "Show plan photos" brings them back.
  - Each card has a chip, a tick list and "Enquire ↗".
  - Slots for Phase 4: `.pz-plan-card__price` (empty for visitors) and `.pz-plan-card__actions` (Buy goes next to Enquire). The wrapper has `data-mode="enquire"`.
  - Card texts follow the current rules.
- [x] **About Us:**
  - Hero with a tall arch photo that hangs over the next band.
  - "The Pazhamei philosophy": still photo, kolam lace, three icon tiles.
  - "From our Guindy kitchen to your table" route.
  - Green "Experience a taste of tradition" band.
  - Contact (`#contact`): "Talk to our kitchen", a photo, address rows, and the enquiry form in a card.
- [x] **FAQ:**
  - Centred title with kolam corners.
  - 12 questions on a paper sheet with + / −.
  - "The 8 pm rule" panel with the clock and "Talk to the kitchen".
- [x] **Theme 0.4.0:**
  - Patterns `page-plans-*`, `page-about-*` and `page-faq`.
  - Template `page-landing` (full width, no title).
  - `assets/css/pages.css`.
  - `assets/js/tabs.js`, loaded only where a Tabs group is used.
  - New block styles: Tile, FAQ sheet, Wine panel with gold frame, Enquiry card and Tabs (group); Arch frame and Small round icon (image); Route steps (columns); Menu table and Address rows (table).
- [x] **Installer (`Install/MovedPagesMigration`):**
  - Renames `/about-contact`, trashes the untouched `/enquire`, and fixes the Storefront menu.
  - Points old links at the new addresses in Site Editor template parts, menus and edited pages.
  - Sets page templates together with the starter content.
  - Never falls back to the placeholder when a page's theme patterns are missing.
- [x] **Redirects:** `Access/MovedPages` (301), with `MovedPagesTest` (8 tests).
- [x] **Home:** only links changed ("Discover our story" → `/about-us/`, "Send an enquiry" → `/about-us/#contact`, plan Enquire buttons).
- [x] **Footer:** the About Us and Enquire links changed, in the theme file and in the owner's Site Editor copy. The owner's other footer edits are kept.
- [x] **Checked:**
  - Editor: 0 invalid blocks on Home, Plans, About Us and FAQ; the footer and Storefront menu parse cleanly.
  - 375 px: no sideways scroll.
  - Reduced motion: nothing animates and nothing stays hidden.
  - Tabs work by click and with the arrow keys.
  - `?plan=` pre-selects the plan; the 301s work; visitors see no prices.
  - 214 PHPUnit tests pass.

FAQ answers, re-checked against the current rules:
- **Cutoff:** 8 pm IST the evening before; Monday's lunch locks at 8 pm on Sunday.
- **Skip:** the lunch moves to the end of the plan. No limit; undo until the cutoff.
- **Pause:** until a chosen date or until Resume, with no time limit. A pack bought during a pause waits until the customer resumes.
- **Trial:** only when trials are open; one per customer, checked by account, mobile and address. No price shown.
- **Meal type:** fixed per pack, and the next pack can differ. Staff can switch unlocked days (rule 2).
- **Cancel and refund:** a locked lunch is still delivered and the rest are removed. The team settles refunds offline. Marked DRAFT, with a link to the refund policy.
- **Allergens:** the profile is shown to the kitchen with every order. Cross-contamination wording is [EDIT]. No QC packing lock.
- **Still DRAFT or [EDIT]:** delivery areas, allergen wording, refund terms, phone hours.

Assumptions:
- **Contact rows:** they keep the old About & Contact facts (delivery areas, hours, map link) with their [EDIT] markers. The old [EDIT] story paragraphs were dropped: the new design has no story block, and the hero and philosophy sections carry the story.
- **Contact details:** the prototype's address (Plot 42, SIDCO Industrial Estate, Guindy) and phone hours (Mon–Sat, 7 am–9 pm) are used, marked [EDIT] until the owner confirms them.
- **Enquiry form:** it keeps its own fields and REST submission (stored, emailed, rate-limited). The prototype's "Compose email" (mailto) button is not used.
- **Headings:** Contact is an H2 on About Us, because the page's H1 is the About hero. The page titles ("About Us", "Plans", "FAQ") aren't shown on the page; each hero holds the H1.
- **Footer:** the "Enquire" link stays, pointing to `/about-us/#contact`.
- **Unconfirmed tile texts:** "Separate veg and non-veg prep lines" and "calories … listed for each lunch" come from the prototype. Confirm them before launch.
- **Ornaments:** the FAQ's square kolam corner tiles are drawn with our `kolam-corner.svg` (a quarter lace), and the philosophy band uses `kolam-lace.svg`. Both are SVGs, so they stay sharp, but they don't match the prototype's artwork exactly.
- **Address changes:** the FAQ's "address changes" wording is kept. The 8 pm lock snapshots the address, so a later change applies from the next unlocked day.

[REPLACE] (weak images; drop better ones into `design/Images` with the same names, delete the Media Library item and run `wp pz install-pages`):
- [ ] [REPLACE] `plans-hero-tray.jpg` (Media Library `plans-hero`): 290×224, extracted from prototype-v2, shown up to 435 px wide.
- [ ] [REPLACE] `story-vessels.jpg` (`about-vessels`): 291×394, shown up to 392 px wide.
- [ ] [REPLACE] `story-spice-table.jpg` (`about-spices`): 299×185, shown up to 430 px wide.
- [ ] [REPLACE] `faq-clock.jpg` (`faq-clock`): 153×153; fine on normal screens, soft on retina.
- [ ] [REPLACE] Theme icons `assets/images/ornaments/icon-bowl.webp`, `icon-plate.webp`, `icon-stopwatch.webp`: 29×28 from prototype-v2. Send SVG or 2× PNG.
- `member-brass-tiffin.jpg` (173×379) is committed for the Phase 4 customer dashboard and isn't used yet.

Home differences in prototype-v2 (listed only, not changed):
- **Header:** logo only (no "PAZHAMEI" wordmark), menu "Home, Meal Plans, FAQ, About Us", no Sign in button.
- **Hero:** a different photo (rice and curries in brass bowls).
- **Vision:** a real photo (a pot on a wood fire) instead of the illustrated kitchen.
- **Removed sections:** no "Veg, Non-Veg or Mixed" section, and no "Questions, answered" FAQ teaser.
- **Meal plans band:** no "Compare all plans" link.
- **Balance section:** a different photo (bowls of grains and lentils).
- **Testimonials:** one quote with a "Read community stories" link.
- **Closing band:** a single "Explore Now" button (no "Send an enquiry").
- **Footer:**
  - Logo emblem and an italic tagline.
  - Columns are Contact the kitchen / Quick links / Accounts (Sign in, Customer portal, Kitchen, Admin) instead of Policies.
  - A "Photography" credits fold, and no copyright line.

Noticed (not changed):
- **Footer email:** in the owner's Site Editor footer, the email text says `support@pazhamei.in` but the link opens `care@pazhameifuelmeals.in`. Fix it in the Site Editor.
- **Razorpay warnings:** the Razorpay plugin prints "Undefined array key description" warnings above wp-admin pages (`woo-razorpay/checkout-block.php` line 42) until Razorpay is configured. That's a third-party plugin, so we leave it alone.

## Phase 4: Customer portal

Prompt: `docs/prompts/phase-4.md`. Phase 2 is still on hold; everything is local.

Decisions (owner, Phase 4 kickoff):
- Phase 3 assumptions accepted: a dated pause includes its end date; resume restarts on the first unlocked day; cancelling still delivers an already-locked meal; a cancelled or refunded trial still counts as "already had a trial".
- Prices are editable by the owner without code: wp-admin → Pazhamei → Plans & Prices. WooCommerce variation prices are the only source of prices.
- The trial price has one source: the Trial row of the Plans & Prices grid (the Trial variation prices). Only the on/off switch (`trial_enabled`) stays a setting; `trial_price` is removed.
- Register includes Delivery Pincode, below Phone Number.
- Sign in with "Email or phone number". Each mobile number belongs to one account, so Register refuses a mobile already in use.
- The Sign-in / Register restyle matches `design/Images/Login&RegisterPAgeReference.jpg`, with the same rules as the other prototype pages: core blocks, theme styles, no prototype CSS, weak image crops marked [REPLACE].
- A local-only "Pazhamei Test Pay" gateway is used for buy-flow testing. Razorpay is tested in Phase 2 on UAT.

Built (plugin 0.4.1, theme 0.5.9):
- [x] **WooCommerce settings** (installer): registration on My Account, customers choose their own password, guest checkout off, terms page = /terms, addresses India only (default Tamil Nadu), INR, site date format "26 Nov 2026".
- [x] **Pazhamei Test Pay** (local only): marks orders paid; classic and block checkout. Never registered unless the environment type is `local`.
- [x] **Checkout first:** block checkout checked in headless Chrome with Test Pay: the start date is validated (a Sunday is refused) and a paid order activates a pack.
- [x] **Plans & Prices** (wp-admin → Pazhamei → Plans & Prices, administrators only): 3×3 price grid in ₹, the trial switch, each plan's "what's included" lines. Saving checks the whole grid and writes the WooCommerce variation prices. The `trial_price` setting and its price filters are gone; the Trial row is the trial price.
- [x] **Sign in / Register** at /sign-in, matching `Login&RegisterPAgeReference.jpg`:
  - Theme pattern `page-sign-in` (core blocks): wine welcome panel and white form card for Sign in, the mirror for Register, a card for Forgot password, and WooCommerce's order pages for signed-in customers. One view shows at a time (body class `pz-auth-view--…`).
  - Block `pz/account-form` posts to WooCommerce's own handlers (WooCommerce still signs in, registers, emails, resets passwords).
  - Register: full name, email, phone (10 digits, unique), delivery pincode, password, confirm password. Sign in with email or phone.
  - New block styles: Wine welcome panel, White form card.
- [x] **Plan cards price mode** (/account/plans and /plans for signed-in customers): Veg / Non-Veg / Mixed choice, price from Plans & Prices, Buy next to Enquire. Buy empties the cart, adds the plan and goes to checkout (`Woo\BuyLink`, nonce-checked). The Trial card shows only when the trial is on and the customer is eligible. Visitors still see no prices.
- [x] **Checkout:** start-date picker greying out Sundays, holidays and locked days (`GET /pz/v1/checkout/start-dates`; the server re-checks), delivery pincode check, required allergen and terms checkboxes, paused-plan notice. Theme templates `page-checkout` and `order-confirmation` use our header and footer.
- [x] **/account** (`pz/customer-welcome`): greeting, pack in one line, tomorrow's lunch and whether it is locked, shortcuts; "Start with a trial" / "Choose a plan" for new customers.
- [x] **/account/dashboard** (`pz/subscription-summary` + `pz/schedule-calendar`, one Interactivity store): pack summary with queued renewals, calendar with Skip / Undo skip, Sundays and holidays greyed out, locked days with a lock and the reason, Pause "until a date" (label "Last day without meals", new end date shown first via `POST /me/pause/preview`) or "until I resume", Resume, live countdown, "Confirming your payment…" with a refresh every 5 seconds. Every change refetches `GET /me/dashboard`.
- [x] **/account/meals** (`pz/menu-week`): Monday-to-Saturday tabs; Veg / Non-Veg / Mixed side by side with photo, calories, protein, allergens; own type highlighted; "Menu coming soon" when nothing is published. New `pz_meal` post type (administrators only). `wp pz seed` adds local sample menus (`--only=menus` leaves the test users alone).
- [x] **/account/profile** (`pz/profile-form`): name, mobile, delivery address, dietary preference, allergens with severity, special instructions, password change. `GET/PUT /me/profile`, `POST /me/password`. 10 starter allergens seeded.
- [x] **/account/support** (`pz/support-tickets`): tables `wp_pz_support_tickets` / `wp_pz_support_messages` (0.4.1), `GET/POST /support/tickets`, admin email per ticket.
- [x] **/account/history** (`pz/order-history`): packs with delivered / not-delivered days, payments linking to the WooCommerce order pages.
- [x] Every REST route checks `pz_customer` and the `wp_rest` nonce. No business rule in JavaScript: the server decides and the page shows its answer.
- [x] PHPUnit: 290 tests (Plans & Prices with the price-consistency test, registration and phone sign-in, pincode, start date incl. the picker, paused notice, Test Pay guard, dashboard, welcome, pause preview, profile, tickets, history, menus, money format).
- [x] Browser checks (headless Chrome, 1440 and 375 px, a new customer each): register → sign in with phone → buy 6-day Veg with Test Pay → dashboard → skip and undo → pause until a date (preview = result) → resume → renewal (queued) → profile → ticket → history. 17/17 at both widths. Also: skip after the cutoff (`wp pz time`) shows "Changes for 30 Nov 2026 closed at 20:00 on 29 Nov 2026."; a Sunday is greyed out in the picker and refused by the server; password reset email in the FluentSMTP log / Mailpit, reset link works; "Confirming your payment…" clears itself; trial ₹0 flow; every page opens in the editor with 0 invalid blocks; nothing scrolls sideways at 375 px. Screenshots in `design/compare/phase-4/`.

Assumptions (low-intervention mode; change any by telling me):
- **Sign-in views** switch with a normal link (`/sign-in/?view=register`), not JavaScript, so they also work without scripts and after a failed submit.
- **Name** is split at the first space into first and last name.
- **Mobile** is unique across accounts through `wp_pz_customer_profiles.mobile`; older accounts without a profile mobile can't be found by phone until they save their profile.
- **Delivery address** is the WooCommerce billing address on the account (plans are virtual). The 20:00 lock job now copies the account's address (falling back to the order's), so profile changes apply from the next unlocked day.
- **Buy** goes through a nonce link that empties the cart first: one plan per order, and a second Buy replaces the first.
- **Prices** in WooCommerce screens show two decimals and Western grouping (₹1,080.00); our pages show ₹1,080 with Indian grouping.
- **"Confirming your payment…"** shows for plan orders with no pack yet: pending (last 20 minutes), on-hold or paid (last 3 hours).
- **Dashboard calendar** shows today to a little after the last lunch (at least two weeks, at most 70 days).
- **Meals** shows Monday to Saturday of the current week (the coming week on Sundays). `pz_meal` exists now (administrators only) so menus can be tested; real meals and menus come in Phase 8. Sample meals and numbers are marked [Sample].
- **Support:** at most 10 tickets a day per customer; admin answers by email until /manage replies exist (Phase 8).
- **Checkout preview locally:** WooCommerce's "Coming soon" mode stays on. Its private preview link (`woocommerce_private_link`) was switched on locally so the browser checks could open /checkout; it changes nothing for visitors.
- **Welcome greeting** is "Vanakkam, <first name>!".

[EDIT] before selling:
- [ ] [EDIT] Prices in Plans & Prices (still the Phase 3 placeholders: 6-day ₹900 / ₹1,080 / ₹990, 26-day ₹3,640 / ₹4,420 / ₹4,030; Trial ₹0) and the trial switch (off).
- [ ] [EDIT] `delivery_pincodes` (empty = every valid pincode accepted).
- [ ] [EDIT] Sign-in panel texts from the reference: "Freshly cooked in our Guindy kitchen", "Macro-calibrated lunches", "8:00 PM flexible cutoff". Confirm the claims.
- [ ] [EDIT] Checkbox wording at checkout ("I have added my food allergies…", "I accept the Terms & Conditions and the Refund & Cancellation Policy").

[REPLACE] (weak image crops):
- [ ] [REPLACE] `design/Images/signin-thali.jpg` (Media Library `signin-thali`): 250×216, cropped from the reference, shown up to ~290 px wide on the sign-in panels.
- `member-brass-tiffin.jpg` (173×379) is now used on /account at 96 px wide: fine, but a sharper copy would help on retina.

Try by hand:
- Pazhamei → Plans & Prices in wp-admin: change a price and the "what's included" lines; check /account/plans and the checkout.
- Pazhamei → Meals in wp-admin (sample meals) if you want to see the meal editor.
- Razorpay test keys: if you add them in WooCommerce → Payments, buy once with Razorpay test mode too (Phase 2 covers it on UAT).
- The site editor: the new `page-checkout` and `order-confirmation` templates.

Local test data (local only): customers `checkout_check`, `meena.r`, `ravi.k`, `anjali.s`, `karthik.v`, `priya.n`, `lakshmi.r`, `trial_tester` (all `@example.test`), orders #151–#190, tickets #1–#3, sample meals and menus.

Later:
- [x] Admin action "Allow another trial" for a customer who already had one (owner, Phase 4): built in Phase 5
- [ ] Phase 8: admin replies to support tickets; menu and meal screens (replace the sample meals); the real weekly menu on /plans
- [ ] Phase 6: welcome email on `pz_pack_activated`; a "ticket answered" email
- [ ] Phase 2: Razorpay on UAT; turn off `woocommerce_private_link` if it was copied there

## Phase 4 follow-up: customer portal matched to the prototype

Source: the customer portal in `design/prototype-v2.html`. Our rules win; only the look is copied.

Decisions (owner):
1. **Prototype-only features.** Shown now: the Razorpay payment reference on History (display-only, only when the order has one). Left out: coupons, GST invoice PDFs, the Week 1/2/3/4 menu rotation, "Preview checkout" and the cutoff preview toggle.
2. **Our rules win, copy the styling only.** The prototype's 1-day plan is our Trial (shown only when it is on). The calendar keeps a Sunday column for the look, greyed out and labelled "Kitchen closed".
3. **Left rail** on the dashboard, profile, history and support pages, with the menu toggle on mobile.
4. **/account/plans:** match the hero and the plan articles. No on-page booking form: Buy → WooCommerce checkout stays the only booking flow. The checkout page is styled to resemble the prototype's booking and order-summary panel (looks only).
5. **/account/meals:** match the hero, the three meal-type cards and the table style. The week switch shows this week and next week from real menu data ("Menu coming soon" when empty). Columns come from data that exists; a column with no data is left out, never invented.
6. **/account/history:** split into a subscriptions table (original → revised end date from the change log, delivered/total, status pill) and an invoices/payments card.

Built (plugin 0.4.1, theme 0.6.3):
- [x] **Left rail** (`pz/account-rail`, template `page-account`) on /account/dashboard, /profile, /history and /support: Overview & calendar, My profile, My subscriptions, Payments & invoices, Help & support, quick links. The current page is marked; on a phone it folds behind an "Account menu" button (Interactivity API).
- [x] **History:** "My subscriptions" table (pack, plan and meal type, original → revised end date from the first `reflow` entry in the change log, delivered / total, status pill, a fold with the delivered and not-delivered days) and a "Payments & invoices" card. The Razorpay payment reference shows when the order was paid with Razorpay and has one (a column only when some pack has one; also on the payment line). `HistoryView::original_end()` + 2 tests.
- [x] **/account/plans:** the Plans hero (same pattern as /plans) above the plan cards; `page-landing` template. Buy → checkout is unchanged.
- [x] **/account/meals:** hero; three meal-type cards that pick the table (own type marked and picked first); "This week" / "Next week" switch with the real dates; a table with a row per service day. `MenuWeek::table()` leaves out any column with no data (About, Calories, Protein, Allergens). "Menu coming soon" for a day, or for a whole table, with no published menu. 3 tests.
- [x] **Calendar:** Sunday tiles say "Kitchen closed" (greyed, in the Sunday column). Holidays still say "Kitchen holiday".
- [x] **Checkout:** WooCommerce block checkout styled like the prototype's booking panel: paper form with serif step titles, the order summary as the deep-green panel with gold headings, wine Place Order button. Looks only (`portal.css`).
- [x] Checked in headless Chrome as a customer at 1440 and 375 px: rail and its toggle, History, Meals (card, week switch, empty week), Plans, Dashboard, Checkout. Nothing scrolls sideways. Screenshots in `design/compare/portal-match/`. 295 PHPUnit tests pass.

Customer home /account (follow-up, owner request): matched to `cust-view-home` in the prototype. Theme 0.7.1.
- [x] **Hero:** eyebrow "Guindy Kitchen · Chennai Delivery", the green heading and paragraph, buttons, and the three feature chips between two rules. **Right side:** the tiffin photo in the wine arch with a gold border and four cream "Tier" cards. **Notes:** green "The weekly rotation", gold "Macro-calibrated portions", cream outlined "The 8 pm cutoff", with double-border frames and kolam icons; kolam ornaments at the page edges.
- [x] Everything static is editable core blocks in the pattern `account-home` (the tier labels are groups of two paragraphs). `/account` uses the `page-landing` template (the hero holds the H1).
- [x] **Personalised:** `pz/customer-welcome` (greeting + buttons): an active or queued pack gets "Go to my dashboard"; no pack gets "Start a 6-day plan" (→ /account/plans) and, only when the trial is on and they can have it, "Start with a trial"; everyone gets "Explore the menu". New block `pz/customer-delivery`: the "Your delivery & subscription" fold-out with the real next lunch and its lock status, the billing address (`WelcomeView::address_line`) and the pack line; open by default when the customer has a pack.
- [x] No Workspace / Storefront / Customer / Kitchen / Admin / Visitor switcher bar.
- [x] Checked as a customer with a pack and as a new customer (trial off and on) at 1440 and 375 px; 0 invalid blocks in the editor on /account and the other changed portal pages (this also closes the editor check listed below as not done); nothing scrolls sideways. Before/after in `design/compare/portal-match/home-*`. 297 tests pass.
- Assumption: the prototype's kolam was a 42 px PNG that blurs at 156 px, so the ornaments and note icons use the theme's `kolam-motif.svg`, tinted with a CSS mask. Send a better ornament if you want the exact artwork. The tiffin photo is still 173×379 ([REPLACE] under Phase 4).
- Assumption: "Vanakkam, <first name>!" (Phase 4 decision) is kept, as a small italic line above the buttons.

Assumptions (change any by telling me):
- **Sunday:** "This week" on Meals is the week shown now, which is the coming week on a Sunday (as in Phase 4); the date range is shown on each button, so it is never ambiguous.
- **Meals table columns** come from the sample/real meal fields: name (always), description ("About"), calories, protein and allergens. The prototype's Grain / Protein / Gravy / Vegetables / Fruit columns are left out: no such data exists. Phase 8 can add them if the meal editor gets those fields.
- **Meal-type card texts** reuse the Home page wording; their photos are the Home photos from the Media Library.
- **Revised end date** is shown only when it differs from the original; a pack with no log entry (older test data) shows its current end date alone.
- **Coupons:** WooCommerce's own "Add coupons" row still shows at checkout (it is WooCommerce's, not the prototype's form). Say if you want it hidden until coupons are decided.
- **Not checked:** each changed page opening in the block editor (0 invalid blocks); the checkout in classic (shortcode) mode.

Later:
- [ ] Coupons (Phase 8, with the admin screens)
- [ ] GST invoice PDFs (before go-live, once the tax details are known)
- [ ] Menu rotation (Week 1/2/3) (Phase 8, under the menu screens)
- [ ] "Preview checkout" and the cutoff preview toggle: not needed; the real checkout and `wp pz time` replace them

## Phase 5: Actions and manual flows (the owner's admin tools)

Prompt: `docs/prompts/phase-5-6.md`. Phase 2 is still on hold; everything is local. Plugin 0.6.0. Screenshots and the email previews are in `design/compare/phase-5-6/`.

Decisions (owner, with the file plan):
- The **Offline payment** method must never be available at customer checkout, and an order paid with it creates a pack only when `Woo\ManualOrder` made it for a user with `pz_manage_subscriptions`.
- When an admin override or a holiday touches an **already-locked day**, that day's kitchen order is cancelled and logged, and re-running the lock job never recreates it.

Built:
- [x] **Pazhamei → Subscriptions:** list with filters (status, meal type, plan, customer search by name, email, login, phone or ID) and a CSV export; the customer view with their packs (original → revised end), pause and resume, the calendar (same data as their dashboard), profile, allergens, email opt-ins and the change log (admin name, role, reason). Actions: skip, undo skip, pause (dated or open-ended), resume, credit one meal, change meal type (unlocked days), cancel (with "Refund the customer yourself"), allow another trial.
- [x] **Cutoff override:** `Domain\AdminAction`. Skipping a locked day as the admin needs a reason (refused without one; a customer can't use it). The skipped day's `daily_orders` row is cancelled and logged (`daily_order_cancelled`), the meal goes back to the pack and the end date moves. The same cancellation is logged for a holiday on a locked day (`Engine::cancel_daily_order`). The order row stays, so the `UNIQUE (schedule_id)` key stops the lock job from recreating it.
- [x] **Allow another trial:** `TrialAdminService`. The claim is kept and marked revoked (`revoked_at`, `revoked_by`, `revoke_reason` on `wp_pz_trial_claims`); revoked claims no longer count by account, mobile or address; logged as `trial_allowed_again`. A trial pack with no claim row (older data) gets a revoked claim recorded. Reason required; staff only.
- [x] **Create a pack** (Pazhamei → Create a pack): customer, plan, meal type, start date, amount (empty = the plan's price, a trial left empty is ₹0) and a payment note. `Woo\ManualOrder` makes a signed, paid order with the Offline method (`Woo\OfflineGateway`, never available; `Woo\OfflinePayment::filter_available()` removes it from every gateway list) and the normal activation runs once (checked by replaying the payment hooks).
- [x] **Pazhamei → Holidays:** "Preview the impact" (`Services\HolidayImpact`: customers with a lunch that day, the same customers whose end date really moves), a ticked confirmation for an already-locked date (`HolidayService::add( …, $confirm_locked )`, also a REST `confirm_locked` parameter and `wp pz holiday add --confirm-locked`), upcoming holidays and Remove (unlocked dates only).
- [x] **Pazhamei → Settings:** cutoff time, auto-mark delivered, delivery pincodes (empty = any valid pincode), the reminder numbers, **Run lock now** (safe to rerun), the last run of every scheduled job (`Cron\JobStatus`), a red warning when the lock job has not run in 24 hours, and a link to Plans & Prices for the trial switch.
- [x] **Pazhamei → Exports:** daily orders for a date (cancelled orders left out, because the file is for the kitchen), customers, enquiries, subscriptions. `Export\CsvWriter`: UTF-8 BOM, buffers cleared, streamed from `admin-post.php` before any HTML; text cells starting with `= + - @`, tab or carriage return get a leading `'`; number columns (IDs, counts) are untouched, but a "number" column holding text is neutralised too.
- [x] `PauseService::pause/resume` and the new `SkipService` parameters accept an optional note that is logged.
- [x] Every screen needs `pz_manage_subscriptions` and a nonce (`admin-post.php`).

## Phase 6: Notifications

Built:
- [x] **10 emails as WooCommerce email classes** (one class, `Emails\PazhameiEmail`, registered once per email; each is switched on and off and its subject, heading and extra text edited in WooCommerce → Settings → Emails): enquiry thank-you (visitor), pack activated (all dates), change confirmed (skip, undo, pause, resume, with the new end date; admin actions too), tomorrow's lunch (18:00), renewal (09:00), pack completed (00:10 job), holiday declared, paused a while, ticket reply (the hook `pz_ticket_replied` is ready; replies are built in Phase 8) and the kitchen summary (20:05). The two existing admin emails (enquiry, support ticket) are unchanged.
- [x] **Look:** `Emails\Template`: one 560 px column, 16 px text, inline styles only, oxblood header, gold rule, cream background, the customer's name, one big button and the kitchen's contact details. No horizontal scroll at 375 px; screenshots in `design/compare/phase-5-6/email-*.png`.
- [x] **Never twice:** `Emails\Notifications` claims each email in `wp_pz_email_log` (`UNIQUE (event_key, customer_id, ref)`) before sending. A rerun job or a repeated event finds the claim and sends nothing; a failed send releases it.
- [x] **Rules:** the 18:00 reminder only when tomorrow is `scheduled`, not locked and the customer opted in; the renewal reminder once per pack when 1–2 meals are left (setting), not when a next pack is queued, not for paused packs and not when switched off; paused-a-while after 14 days then every 30 (both settings; the 00:10 job's `pz_pause_ongoing`); the holiday email only to customers who lose a lunch that day; the kitchen summary counts tomorrow's orders without the cancelled ones and lists allergen alerts.
- [x] **Events:** `change_made` (after the transaction commits, so a rolled-back change never emails), `pack_completed` (after the commit in the 00:10 job), `holiday_added` (now with the affected customers and the name), `enquiry_saved`.
- [x] **Email guard:** `Emails\MailGuard`, one global `wp_mail` filter at priority 999. Off production, every recipient except the site admin address goes to the admin address, the subject starts with `[TEST → original@address]`, and Cc and Bcc are dropped. Admin mail is untouched, production is untouched. Checked with a real WordPress password reset.
- [x] **Profile opt-ins:** "Remind me at 6 PM about tomorrow's lunch" (default off) and "Remind me when my plan is about to end" (default on) in the profile block and `PUT /me/profile`; columns `remind_tomorrow` and `remind_renewal` on `wp_pz_customer_profiles`.
- [x] **Jobs:** 18:00, 09:00 and 20:05 added to `Cron\Scheduler` (IST), each recorded by `JobStatus`.
- [x] `wp_pz_email_log` and the new profile and trial-claim columns are in `docs/DATA-MODEL.md`; plugin 0.6.0.

Tests: 382 PHPUnit tests pass (297 before; 85 new): admin override and locked-day orders, allow another trial, offline payment rules, holiday impact and confirmation, CSV exports, job status, reminders and opt-ins, notifications, mail guard, email templates.

Browser checks (headless Chrome, as the administrator, Phase 5 steps 1 to 7, 20 checks, all pass): offline pack created; Monday skipped after the cutoff with a reason (the reason box is required, the kitchen order is cancelled, the log shows the admin and the reason); one meal credited (6 → 7); meal type changed to Mixed; holiday preview ("7 customers affected, end dates move by one service day"), saved, listed and removed; a locked date shows the warning and a required tick; a pack cancelled with the refund note; the four CSVs download (200, `text/csv`, BOM, no HTML). Also: Settings (a bad cutoff is refused, a save works, Run lock now clears the red warning), the customer profile opt-ins (defaults, save, reload), and the ten emails listed in WooCommerce → Settings → Emails. Mailpit received the right emails with no duplicates and every recipient rewritten to the admin address.

Assumptions (low-intervention mode; change any by telling me):
- **The cutoff override applies to skip.** Pause and resume already refuse locked dates (a pause starts on an unlocked day, a resume restarts on the first unlocked day), so for those the admin only adds a note. A locked skip can't be undone, even by the admin: its kitchen order is already cancelled.
- **The admin's name** is stored as the user ID in `change_log.actor_id` (with the role `admin`) and shown as that user's current display name.
- **Holidays on locked dates** need confirmation in the service itself, so the REST route and the CLI ask for it too.
- **Holiday emails** go to the customers who lose a lunch that day, once per customer and date. Removing a holiday and adding the same date again does not email the same customers a second time.
- **The daily-orders CSV leaves out cancelled orders.** The 20:05 summary does the same.
- **Offline payment:** the signature is an HMAC of the order and the admin with `wp_salt( 'auth' )`. WooCommerce still sends its own "new order" and "order received" emails for the recorded order.
- **A manual pack skips the trial checks.** The owner can grant a trial (₹0 by default) at any time, even with the trial switch off and even to a customer who already had one. Use "Allow another trial" to keep the record straight.
- **Renewal reminder:** once per pack when 1 to `renewal_reminder_meals` (default 2) meals are left. Meals count as used after the 23:30 close, so it can go out the morning after the second-to-last lunch.
- **Scheduled emails are not sent late.** If the 18:00 job is missed, the reminder is not sent later (tomorrow's lunch may be locked by then). If the lock job was missed, the 20:05 summary says 0 lunches; the red warning on Settings is the cue to press Run lock now.
- **A switched-off email** counts as "not sent": the claim is released, and the next run tries again (harmless).
- **MailGuard** treats `local`, `development` and `staging` as non-production. The admin address is the WordPress admin email (here `dev-email@wpengine.local`).
- **Kitchen contact in the emails** (`Emails\Messages::PHONE` and `EMAIL`) is [EDIT]: the footer's email text and link disagree (`support@pazhamei.in` and `care@pazhameifuelmeals.in`), so confirm which one to use.
- The 20:05 summary goes to the admin email only; the kitchen role gets it in Phase 7.
- The Subscriptions list shows at most 500 packs.

Open decisions:
- [ ] (8, still open) When to use "Credit one meal": the screen has the button with an optional reason; no automatic crediting.
- [ ] Should a manual pack be refused for a customer who already had a trial unless "Allow another trial" was used first? (Now: no, the owner may grant it.)
- [ ] Should removing a holiday and adding the same date again re-email the customers? (Now: no.)
- [ ] The kitchen email address for the 20:05 summary (Phase 7).

Not done here (later phases):
- [ ] Support ticket replies from the admin (Phase 8) and the "ticket reply" email's trigger; the `pz_ticket_replied` hook is ready.
- [ ] Real SMTP and the server cron for the scheduled emails (Phase 2, on hold). Locally, Mailpit catches everything.
- [ ] Browser check of the emails in a real inbox on a phone (Phase 2, once SMTP is set up).
## Phases 7 and 8a: Kitchen portal, menus and support replies (simplified)

Prompt: `docs/prompts/phase-7-8a.md`. Built locally; deployed to staging and production on 10 Dec 2026 (see "Deployed 10 Dec" below).

Decisions (owner, Phase 7/8a kickoff, 8 Dec 2026):
1. The kitchen does **not** need "what to cook", production quantities, ingredient totals or allergen-vs-menu conflicts. It needs only the **Veg / Non-Veg / Mixed counts** (today and tomorrow) and **a list of the orders with allergies**, showing the customer's allergies as entered in their profile. The kitchen staff handle allergies themselves; the system only shows the information.
2. Dropped from the plan ("Not needed (owner decision)"): ingredient management and grams per meal, the ingredient → allergen map, the allergen conflict service, production sheets, ingredient totals, the substitutions queue.
3. Menus are still needed, for customers only: the Meals page and the Plans page show the menu. The menu admin stays simple.
4. Menu rotation is a setting, `menu_rotation_weeks` (1 to 4, default 1), with a rotation anchor date.
5. Only the administrator uses wp-admin. Kitchen staff use the `/kitchen` portal pages.
6. Delivery status buttons (Packed / Out for delivery / Delivered / Failed) are left out for now (open decision, below). The 23:30 auto-mark-delivered setting keeps the counts right without them.
7. The file plan was approved ("OK"), with this left out of the prototype's Kitchen screens: meal-wise production quantities, the allergen "safety lock" with QC unlock, the Pending / Cooking / Packed figure and dispatch time, and the packing queue with Packed buttons.

Built (plugin 0.7.0, theme 0.8.0; deployed 10 Dec 2026):
- [x] **Schema 0.7.0:** `wp_pz_menu_templates` holds one meal per cell (`rotation_week`, `weekday`, `meal_type`, `slot`; UNIQUE `cell`; the old key is dropped by the installer); `wp_pz_menu_items.slot`. Settings `menu_rotation_weeks` (1–4, default 1) and `menu_rotation_anchor`. `docs/DATA-MODEL.md` updated.
- [x] **Rules (plain PHP, tested):** `MealSlots`, `MenuRotation`, `MenuDrafts` (template → drafts, never overwrites, skips Sundays and Unavailable meals), `MenuBoard` (customers see published only, plate order), `MealSwap` (same slot, suitable types, warnings for published and locked), `KitchenCounts` (confirmed from daily orders after the lock job, provisional from the schedule before it), `AllergyList` (only allergies or instructions, severity, severe flag, sorted), `MenuSample`, `PlanCardMode`.
- [x] **Services:** `MenuService` (drafts, template week and copy, edit a day, publish/unpublish, swap; every change in `change_log`), `MealCatalog`, `MenuDisplay`, `KitchenService`, `SupportService` (+ `SupportStore`/`SupportDbStore`).
- [x] **wp-admin (administrator only):** Meals with a "Meal details" box (slot, suitable types, nutrition, contains, Unavailable) and list columns; **Menus** (this week + 3, Generate drafts, edit a day, publish/unpublish a menu or week, latest changes); **Weekly menu** (template grid, Copy week); **Replace a meal**; **Support** (status filter, thread, reply, reply and close, status; open count in the menu); Settings: menu rotation.
- [x] **Saturday 10:00 IST job** `pz_menu_drafts_job` (cron `30 4 * * 6`): drafts for the next two weeks. Listed in Settings and `wp pz jobs`.
- [x] **Customer:** `pz/menu-week` shows Grain / Protein / Gravy / Vegetables / Finish columns, the day's nutrition and "contains" tags, the rotation week in the week switch; `pz/menu-sample` (new) puts the real published week in the Plans page tabs (same design, no prices; "Menu coming soon" when empty).
- [x] **Kitchen portal:** `/kitchen` (`pz/kitchen-counts`: today and the next service day, big Veg / Non-Veg / Mixed and total, Provisional / Confirmed, skipped and paused small, link to the allergy list) and `/kitchen/allergens` (`pz/kitchen-allergies`: Today / Tomorrow, customer, area, meal type, allergies with severity, instructions; severe highlighted; Print with an A4 print layout; cards on phones). Theme patterns `kitchen-dashboard` and `kitchen-allergens` (landing template, dark kitchen band). Production sheet and Dispatch pages trashed (untouched) and redirected to `/kitchen/` (301); the Kitchen menu is Dashboard and Allergies (installer migration).
- [x] **20:05 kitchen summary** uses `KitchenService`: all three counts and the total (provisional noted), the allergy list with severity and instructions, link to `/kitchen/allergens/?day=next`.
- [x] **Sample data:** `wp pz seed --only=menus` makes 31 South Indian dishes (slots, types, nutrition, contains), template week 1 (90 cells), and publishes this week and next week; the pre-8a sample meals are trashed.
- [x] **Tests:** 462 (56 new): `MenuRotationTest`, `MenuDraftsTest`, `MenuPublishTest`, `MealSwapTest`, `KitchenCountsTest`, `AllergyListTest`, `KitchenAccessTest`, `SupportReplyTest`, `PlansNoPriceTest`, plus Scheduler (weekly job), MenuWeek and kitchen summary updates.
- [x] **Browser checks** (headless Chrome, 56/56; screenshots in `design/compare/phase-7-8a/`): as admin, created a meal with its details, put it in the weekly template (only offered for Veg/Mixed), edited next Monday's Veg menu, unpublished and published next week (18 menus), the swap page lists its menus with warnings, replied to a ticket; as the customer at 1440 and 375, the Meals page shows the slot table with the new meal, nutrition and contains, and the reply on Support; as a visitor, Plans shows three real menu tables, tabs work, no ₹ anywhere; as `test_kitchen` at 1440 and 375, counts (today confirmed 3, tomorrow provisional 4), the allergy list (2 severe, highlighted), the print layout (only the list; PDF saved), the menu is Dashboard and Allergies, `/kitchen/production` redirects; a customer opening `/kitchen` is sent to their dashboard; 0 invalid blocks in the editor on Plans, Kitchen, Allergies and Meals; nothing scrolls sideways at 375 px; no console errors. Mailpit got one "Re: Delivery" email per reply (rewritten to the admin address by the local guard). The test meal was deleted and the sample menus re-seeded afterwards; the test tickets (#4–#7, "Browser check") stay in the local database.

Assumptions (change any by telling me):
- "Tomorrow" on the kitchen pages is the **next service day** (on a Saturday it shows Monday, labelled "Monday"). The 20:05 email stays "tomorrow" (the calendar day after the lock), like the lock job.
- A date counts as **confirmed** when its cutoff has passed and no schedule row is still `scheduled` (the lock job has run); between 20:00 and the job's run it stays provisional.
- Area = the delivery address's second line and pincode (frozen in the daily order after the lock).
- The kitchen sees the customer's name from the delivery (billing) address, which is what the rider uses.
- Generate drafts covers **next Monday and the week after** (2 weeks), never this week, and never overwrites an existing menu. Holidays get no draft.
- A meal is in exactly one plate slot; a menu holds at most one meal per slot. Old menu items without a slot still show (at the end).
- Editing a published menu keeps it published (customers see the change at once); editing a locked day only changes what customers read, with a warning.
- An empty menu can't be published. Unavailable meals stay on existing menus until swapped (the swap page links from the meal).
- The Plans page shows this week's published menu, or next week's if this week has none.
- Menu admin and support replies are wp-admin screens for now (owner = administrator); the `/manage` portal (Phase 8b) can reuse the same services.
- The `Meals` admin page under `/manage/meals` and `/manage/menu` (placeholders) are left for Phase 8b.
- Unused tables (ingredients, ingredient allergens, meal ingredients, substitutions) are kept, not dropped.
- Local data quirk: user `lakshmi.r` (#13) has the name "Anjali Srinivasan" in their profile and billing, so the allergy list shows that name twice. It's test data from an earlier phase, not a bug.

Left out of the prototype's Kitchen screens (owner decision): meal-wise production quantities (with kg/litres), the allergen "Safety Lock" and "Verify separate prep & unlock", the "Pending / Cooking / Packed" figure and target dispatch time, the customer-wise packing and fulfilment queue with Packed / Ready buttons, and order IDs. Kept: the Today / Tomorrow view, the count cards and the allergy list (as a plain, printable list).

Deployed 10 Dec 2026 (prompt: check last night's jobs, deploy 7/8a staging first, bring `uat` up to date; finish before 19:45 IST):

Decisions (owner, 10 Dec):
- Don't refresh the policy pages (terms, privacy-policy, refund-policy, delivery-policy) on the servers yet: the owner hasn't reviewed the text.
- Don't seed sample menus on staging or production.
- Production stays Private, with Store open off.

Jobs (checked 14:45 IST, read-only, `pz_job_runs` and Action Scheduler `last_attempt_gmt`):
- Production: lock 8 Dec 20:00:15 and 9 Dec 20:00:03; summary 8 Dec 20:05:09 and 9 Dec 20:05:02. All other jobs ran on time too (close day 23:30:00, pack status 00:15, reminders 18:00 and 09:05).
- Staging: lock 8 Dec 20:03:58 and 9 Dec 20:04:21; summary 8 Dec 20:09:30 and 9 Dec 20:09:19. These are inside the 20:00 to 20:10 window but up to 4.5 minutes late (no outside pinger on staging; production has none yet either, so its promptness is luck). The drift fix holds: each run is based on the 20:00 schedule, not on the last run.
- Both sites: the next lock is **Thu 10 Dec 20:00**, the summary 20:05.

Code deployed: `fc60178` (theme 0.8.0 and plugin 0.7.0, 387 files: 87 theme and 300 plugin; LF; no tests, Composer files or `phpunit.xml.dist`), the same `git archive` → `tar -x --no-overwrite-dir` method. No files were deleted or renamed since the last deploys, so nothing needs removing by hand. `tar` reports "Cannot change mode" on WordPress.com's own `plugins/` and `themes/` folders and exits 2; every file is written.
- [x] **New: `wp pz install-pages --skip=<paths>`** (commit `fc60178`, 4 tests, 466 in all): pages named there are left exactly as they are (no starter refresh, template change, retiring or relinking). This is how the kitchen and Plans changes went out without the unreviewed policy text. Run on both sites: `wp pz install-pages --skip=terms,privacy-policy,refund-policy,delivery-policy`.
- Staging, 14:47 to 15:00 IST:
  - [x] Version check upgraded the tables to 0.7.0: `wp_pz_menu_templates` has `rotation_week` and `slot`, UNIQUE `cell`, and the old `weekday_type_meal` key is dropped; `wp_pz_menu_items.slot` is added. The weekly `pz_menu_drafts_job` is scheduled (Sat 12 Dec 10:00); the six daily jobs are unchanged.
  - [x] `install-pages --skip=…`: `/kitchen/` and `/kitchen/allergens/` refreshed (template `page-landing`); Production sheet (66) and Dispatch (67) moved to Trash (301 to `/kitchen/`); Kitchen menu (78) is Dashboard and Allergies. The four policy pages: content hashes and modified dates unchanged.
  - Found: **staging's Plans page wasn't refreshed** because WordPress.com's "Pull from production" swaps `pazhamei.com` for the staging domain in page content, so the starter fingerprint no longer matched. Confirmed that the content with the production URL put back matched the stored fingerprint exactly (nobody had edited it), then set the fingerprint to the current content and reran the same command: Plans now has the three `pz/menu-sample` tabs. Any storefront page refreshed after a future pull will hit the same thing; the fix is the same check.
  - [x] Kitchen user **`uat_kitchen`** (`uat.kitchen@example.test`, ID 286277385, role `pz_kitchen`) with a random password nobody has seen; WordPress's reset email sent (the guard delivers it to the admin address). **[ ] OWNER:** set its password from that email.
  - [x] Browser checks (headless Chrome, short-lived sessions made over SSH and destroyed afterwards; 22/22; screenshots in `design/compare/phase-7-8a/staging/`): as `uat_kitchen` at 1440 and 375, `/kitchen/` shows Today (Confirmed) and Tomorrow (Provisional) with 8 count cards (all 0: no packs on staging), `/kitchen/allergens/` shows the empty message and the Print button, the menu is Dashboard and Allergies, `/kitchen/production/` and `/kitchen/dispatch/` redirect 301 to `/kitchen/`, and wp-admin and `/manage` send them to `/kitchen/`. As a visitor (share link), Plans at 1440 and 375 shows the three tabs with "Menu coming soon" (no menus published) and no old sample menu; `/kitchen` goes to sign-in. As `uat_customer`, `/account/meals/` shows "Menu coming soon" at 1440 and 375, and `/kitchen` goes to their dashboard. As the administrator, Meals, Menus, Weekly menu, Replace a meal, Support and Settings (with the "Draft menus" job) open, and the kitchen dashboard works. No console errors and no sideways scroll at 375 px.
  - [x] 0 PHP errors: `/tmp/php-errors` (the PHP `error_log`) unchanged, 47 lines, last written 29 Nov.
- Production, 15:00 to 15:05 IST:
  - [x] Tables upgraded to 0.7.0; `SHOW CREATE TABLE` for both menu tables is identical to staging. The weekly drafts job is scheduled; the daily jobs are unchanged (next lock 10 Dec 20:00).
  - Found: the 0.6.0 → 0.7.0 upgrade **ran twice at the same moment** (a web or cron request and a WP-CLI call both saw 0.6.0), so the second run's `ALTER TABLE`s logged 4 "Duplicate column/key" database notices in `/tmp/php-errors` (09:29:58 UTC). Harmless: the first run had already made the changes, and the end state matches staging. Possible later fix: a short lock (transient) around `Installer::maybe_upgrade()`.
  - [x] `install-pages --skip=…`: Plans refreshed (fingerprints matched on production), `/kitchen/` and `/kitchen/allergens/` refreshed, Production sheet and Dispatch trashed, Kitchen menu is Dashboard and Allergies. The four policy pages: hashes and modified dates unchanged.
  - [x] Checked on the server (the site is Private, and sign-in sessions on production are not made by Claude): rendered `/kitchen/`, `/kitchen/allergens/`, `/plans/` and `/account/meals/` as the administrator with a PHP error handler (no warnings; the kitchen counts, the Print button and "Menu coming soon" are present; no old sample menu); the Menus, Weekly menu, Replace a meal and Support screens and the `pz_meal` type are loaded. Store open is off, `blog_public` -1 (Private), environment `production`, 0 menus and 0 meals (not seeded). Visitors get WordPress.com's "Private Site" page.
  - [x] No PHP errors from our code: `/tmp/php-errors` gained only the 4 notices above and Claude's own mistaken `wp eval` at 09:14 UTC (an undefined constant typed in the CLI, not site code).
  - Not done on production: a browser check as a kitchen user (no kitchen account there; create one when the kitchen starts).
- [x] `uat` fast-forwarded to `main`, so both branches match what is on the servers.

Later / open decisions:
- [ ] **Open:** delivery status buttons on the kitchen portal (Packed / Out for delivery / Delivered / Failed). Left out for now; the 23:30 auto-mark-delivered setting keeps the counts right without them.
- [ ] Menu snapshot on daily orders (`menu_id`), if the kitchen or the history should show what was served.
- [ ] Phase 8b: the `/manage` portal pages (dashboard, customers, users) can reuse MenuService and SupportService.

## Feedback fixes (10 Dec 2026)

Prompt: `docs/prompts/feedback-fixes.md`. Built and checked **locally only**; not deployed.

Owner decisions (10 Dec 2026):
1. **Prices and Subscribe: no change.** Only check that nothing shows prices to anonymous visitors. Checkout needs a signed-in, verified customer; guest checkout and "create account at checkout" stay off.
   - Store API fix: block **anonymous visitors only** (`/wc/store` → 401). Customers, kitchen, `pz_admin` and administrators are never blocked; the buy page, cart and checkout must keep working for a signed-in customer.
2. **Sign up with email verification:** editable page `/register`; a signed, single-use, 24-hour link; "Resend link" on the sign-in page; unverified accounts can't sign in or check out; existing users count as verified; the header shows "Sign in · Sign up".
3. **Enquiry popup** for every Enquire button (plan pre-selected), `?enquire=` opens it, no-JS fallback to the About Us form, About Us keeps its own form. "Talk to the kitchen" buttons also open it, with no plan.
4. **Pincode checker** near the hero, driven by the new "Served pincodes" setting, left **empty** (checker hidden, nothing blocked). Sign-up and checkout refuse unserved pincodes once it is set.
5. **Delivery window** setting, default "12:00–1:00 pm", used everywhere.
6. Spelling: **Chapati**.
7. **One domain, one email:** pazhamei.com and support@pazhamei.com (the "Support email" setting); site email From and Reply-To use it.
- "View this week's menu" → `/account/meals/` for signed-in customers, `/plans/#menu` for visitors.
- Veg green `#1a7f37`, non-veg brown `#7b3f00` (square-dot marks).
- Don't touch the noindex tag. Don't refresh the four policy pages. Don't invent content.

Done:
- [x] **Prices check** (anonymous, local): `/wp-json/wc/store/*` 401 (was 200 with prices); `wp/v2/product` and product pages, RSS feeds, sitemaps and page source show no prices. Signed in: Store API 200 for customer, kitchen, `pz_admin` and administrator. `Domain/StoreApiAccess` + `Woo/HidePrices::guard_store_api`.
- [x] **Sign up** (`Woo/SignUp`, `Services/EmailVerificationService`, `Domain/EmailVerification`): `/register` page (pattern `page-register`), `?view=register` → 301 `/register/`. Link = `/sign-in/?pz_verify=<user>.<secret>`; only an HMAC of the secret is stored (user meta `_pz_email_verify`, flag `_pz_email_verified`). Email `verify_email` ("Confirm your email for Pazhamei") through `Emails/Notifications` and the sent log. WooCommerce's own "new account" email is not sent for these sign-ups. Locally the link is in Mailpit.
- [x] **Enquire popup** (`Storefront/EnquiryPopup`, `assets/js/enquiry-popup.js`, `Domain/EnquiryLink`): native `<dialog>`, focus kept inside, Esc and × close, focus returns to the button, full screen on phones. Short form: name, mobile, email, area, pincode, plan, message.
- [x] **Pincode checker** block `pz/pincode-check` on the Home hero; "Not yet in your area — leave your details" opens the popup with the pincode filled in.
- [x] **Settings** (Pazhamei → Settings → "Contact details and sharing"): delivery window, support email, phone, WhatsApp, FSSAI, Instagram, Facebook, share image ID, share description. Pages use `<span data-pz>` / `<a data-pz>` placeholders filled by `Storefront/SiteText`; footer uses the new `pz/site-contact` block (contact, social, FSSAI). Empty = hidden.
- [x] Floating WhatsApp button (storefront pages, when WhatsApp is set); tap-to-call icon in the phone header (when the phone is set). On screens under 420 px the text site title is hidden (the logo shows the name) so the header stays on one row.
- [x] Comments: closed by default (`default_comment_status`/`default_ping_status` = closed via the installer) and `comments_open` false for pages and posts (`Storefront/Comments`).
- [x] Diet marks (`Storefront/Icons::diet_mark`, block `pz/diet-mark`): Home meal-type cards, plan-card Veg/Non-Veg/Mixed choice, weekly menu cards and tables, menu sample, kitchen counts.
- [x] ✧ and ❧ replaced by SVG masks (`.pz-chip--sparkle`, `.pz-fleurons` in `ornaments.css`).
- [x] Alt text: day-card photos (dish name), journey illustrations (described); the installer sets them on already-imported photos only when the alt is empty or our old text.
- [x] Share tags (`Storefront/ShareTags`): Jetpack filters when Jetpack prints Open Graph tags, our own tags otherwise (no duplicates). Front page title "Pazhamei — Tamil lunch delivery in Chennai".
- [x] "What's cooking" is now block `pz/cooking-week`: published menu → dishes with kcal/protein/carbs/fat; otherwise the photo cards and "Menu coming soon"; always "View this week's menu".
- [x] Testimonials hidden while any contains "[EDIT" (`Storefront/Testimonials`).
- [x] Site Editor footer (`Install/FooterMigration`, run by `install-pages`): replaces only our exact old delivery line and Phone/Email paragraph; warns if old text remains.
- [x] Policy page **source** (`PolicyContent`) updated to the setting placeholders; the live policy pages were **not** refreshed.
- [x] Tests: 494 (466 + 28 new: Store API access, verification valid/expired/reused/replaced, unverified checkout, pincode check, popup pre-fill from buttons and `?enquire=`, settings fallbacks, Reply-To, diet marks, testimonials, footer migration).
- [x] Browser checks (headless Chrome, 1440 and 375 px; screenshots in `design/compare/feedback/`): visitor pages 36/38 (the 2 "fails" expected photo cards while a menu is published; alt text confirmed in the saved page), popup 16/16, sign-up and verification 10/10, signed-in 16/16 (Buy → checkout as `test_customer` with Store open switched on for the test). Editor: 0 invalid blocks on Home, Sign up, Sign in, Plans, About Us, FAQ and the footer. Test values in Settings were restored to empty afterwards.

To do on production (owner):
- [ ] Pazhamei → Settings: fill phone, WhatsApp, FSSAI, Instagram, Facebook; check the delivery window and support email; optionally a share image ID; served pincodes when ready.
- [ ] FluentSMTP: set the From email to support@pazhamei.com (FluentSMTP's connection overrides WordPress's From address).
- [ ] Policy pages (not refreshed): replace `care@pazhameifuelmeals.in` and "between noon and 1 pm" by hand, and fill their [EDIT] text.
- [ ] Email DNS for pazhamei.com (verification emails depend on it).

Follow-up (owner, 10 Dec evening):
- [x] About Us "Call or WhatsApp": a link removed because its setting is empty no longer leaves a stray "·" (`SiteText::tidy_separators()`, run only when a link was removed; 2 tests, 496 in all).
- [x] The Enquire popup has no Area field (Pincode stays). The About Us form keeps Area (optional).
- Jobs before the deploy (20:16 IST, read-only): 10 Dec lock and summary finished OK on both sites (production 20:01:59 / 20:09:54, staging 20:04:14 / 20:09:08); nothing in progress.
- Mail (read-only): production and staging have no FluentSMTP; they send through WordPress.com's own mail (core `wp_mail`). With plugin 0.8.0 the From is support@pazhamei.com, so the DNS that matters for site email is SPF `include:_spf.wpcloud.com` and the `wpcloud1`/`wpcloud2._domainkey` CNAMEs (both missing on 10 Dec), plus DMARC. Titan's SPF and MX are for the mailbox itself.

Deployed to staging only, 10 Dec ~20:20 IST: `f5c143b` (theme 0.9.0, plugin 0.8.0, 423 files: 88 theme, 335 plugin; same `git archive` → `tar -x --no-overwrite-dir` method; nothing deleted or renamed since `fc60178`). `uat` fast-forwarded to `f5c143b`.
- `wp pz install-pages --skip=terms,privacy-policy,refund-policy,delivery-policy`: `/register` created (ID 108); Home, Plans, About Us and FAQ refreshed (never edited); footer (ID 96) migrated to the settings; Woo email From = Pazhamei <support@pazhamei.com>.
- Comments: default comment and ping status already closed; no page or post had comments open. Jetpack `comments` and `likes` deactivated (`comment-likes` left on).
- Checks (headless Chrome, private-link cookie): sign-up form shown; unverified sign-in refused with Resend; Resend sends (sent log has both emails); link confirms once, then says "already confirmed"; the account signs in to `/account/dashboard`; Plans Enquire opens the popup with 6-day, focus inside, Esc closes, no Area; `/?enquire=6-day` opens it on load (375 px); About Us has no stray "·"; no JS errors. Store API `/wc/store` (products, cart, batch) and `/wc/v3/products` answer 401 to anonymous visitors. `/tmp/php-errors` unchanged since 29 Nov.
- Found: WordPress.com shows a CAPTCHA ("Confirm you are human") and its Akismet sign-up check refuses accounts from automated browsers, so the test account was made from WP-CLI the same way the form does (`wc_create_new_customer` + `EmailVerificationService::start`), and the link was taken from the Resend path with the email captured, not sent. The `/register` form submission itself still needs a person in a real browser.
- Found: staging's page cache can serve a cached "Coming soon" page to a visitor with the private-link cookie; adding any query string gets the real page.
- Test accounts left on staging: `staging.check.781385@example.test` (#286277386) and `staging.check.866972@example.test` (#286277387).

## Sign-in restyle: Login | Register | Reset tabs (10 Dec 2026)

Prototype: the "#login" view of `design/prototype-login-tabs.html` (copy of the owner's `Fuel-Meals-Premium-Prototype.html`; the "v3" copy throws a JS error before that view draws). Screenshots: `design/compare/sign-in/` (`prototype-*`, `site-*` = local, `staging-*`).

Owner decisions (10 Dec 2026):
1. **One page, `/sign-in/`, three tabs** as plain links: `?view=login` (default), `?view=register`, `?view=reset`. Each works without JavaScript and can be linked to. `/register` → 301 `/sign-in/?view=register` (query kept).
2. **Layout from the prototype**, same theme colours and fonts: left maroon panel (tag "Your lunch, on your terms", "Welcome back to better lunch days.", short line, food illustration), right white card ("Pazhamei account" label, heading per tab: "Sign in to continue" / "Create an account" / "Reset your password", the tabs). Both editable in the block editor. On phones the panel is a short banner above the card (no illustration).
3. **Same fields and logic**; no "Demo role" dropdown, no "simulated sign-in" note.
   - Login: email, password, Sign in, "Forgot password?" → Reset tab, "Didn't get the confirmation email? Resend" opens the resend form.
   - Register: name, email, mobile, pincode, password, confirm password, plus a **required "I accept the terms and privacy policy"** tick (links to `/terms/` and `/privacy-policy/`, checked on the server too), "Create account".
   - Reset: email, "Send reset link"; WooCommerce's reset flow; **the same reply whether or not the email has an account**.
   - Messages (wrong password, unverified, link sent, confirmed) show inside the card.
4. **Header: one "Sign in" button** for visitors ("Sign up" removed); signed-in users keep their account link.

Done:
- [x] `Domain/AuthView` (which tab, tab URLs, which blocks show), block `pz/auth-tabs`, `pz/account-form` 0.5.0 (new labels, terms tick, Reset form, generic reset reply), `Woo/AccountForms` (leaves the other tabs' blocks out of the page; unknown reset emails get the same "sent" page), `Domain/Registration` (terms required), `Access/MovedPages` (`/register`), `pz/portal-nav` 0.2.0 (one button). Pattern `page-sign-in` rewritten; `page-register` deleted; `/register` page retired by the installer (trashed; its URL redirects). Theme 0.10.0, plugin 0.8.0 (no schema change).
- [x] Blocks marked `pz-auth__only-<view>` (one dash) show only on that tab. **No `--` in block attributes:** the block editor stores `--` as `--`, and an unslashed save turns that into `u002du002d`.
- [x] **Installer fix** (`Install/ContentFingerprint`): new pages were created without `wp_slash()`, so `wp_insert_post()` stripped the backslash of `-`. Those pages never matched their starter fingerprint again (production `/sign-in` and staging `/register` were seen as "edited"). New pages are now slashed; the fingerprint check puts the backslash back before comparing, so such pages count as untouched and the next refresh saves them correctly. Read-only check on production: `/sign-in` now matches its fingerprint, so `install-pages` will refresh it.
- [x] Tests: 513 (AuthView 9, ContentFingerprint 5, `/register` redirect and link rewrite, terms required).
- [x] Local browser checks (1440 and 375 px): tabs, headings, fields, terms refused without the tick, errors in the card, sign-up → link sent → unverified refused with Resend → confirmed, reset reply identical for unknown and known email, signed-in customer goes to the dashboard, account pages have no tabs or panel, header one button, no JS errors, no sideways scroll. Editor: `/sign-in` 19 blocks, 0 invalid.

Deployed to staging only, 10 Dec ~21:40 IST: `524cf6d`, then `03ef3ec` (429 files; same `git archive` → `tar -x --no-overwrite-dir` method).
- `themes/pazhamei-theme/patterns/page-register.php` **removed by hand** over SSH (WordPress.com deploys don't delete). Remove it the same way on production after its deploy.
- `wp pz install-pages --skip=terms,privacy-policy,refund-policy,delivery-policy`: `/register` (ID 108) moved to Trash, its URL redirects.
- `/sign-in` (ID 49) did not match its stored fingerprint even with the escapes repaired (cause not found; production's copy does match), so it was refreshed **once by hand** with the current starter content (`wp_update_post`, staging-only guard, only if it still had the old `pz-auth__view` layout; a revision keeps the old content). It had been checked first: identical to the 27 Nov starter apart from the site address, media IDs and stripped escapes.
- Checks (headless Chrome, private-link cookie, 1440 and 375 px): 20/20. Login, Register and Reset tabs (one heading, right fields and buttons); header one "Sign in"; `/register/?utm_source=flyer` → 301 `/sign-in/?view=register&utm_source=flyer`; wrong password and unverified (with Resend link) in the card; terms not ticked refused; reset reply identical for unknown and known email; verified account signs in to `/account/dashboard`, header shows "My account, Sign out"; account pages "Your account" with no tabs or panel; no JS errors. `/tmp/php-errors`: nothing from the site since 29 Nov (6 warnings at 16:08 UTC came from a read-only check script of mine, not site code).
- Test account added on staging: `staging.unverified.919862@example.test` (#286277389, left unverified on purpose).
- Not changed (pre-existing): WooCommerce's own privacy text still shows under the Register form; a wrong password for a known email says so (WordPress core message), which tells whether an account exists. Real sign-up through the form still needs a person (WordPress.com CAPTCHA / Akismet sign-up check).

On production (when the owner says go):
- [ ] Deploy, remove `patterns/page-register.php` by hand, run `install-pages` with the same `--skip`. Production has no `/register` page; `/sign-in` should refresh by itself (fingerprint now matches).

## Content pages and UI fixes (17 Dec 2026)

Prompts: `docs/prompts/content-pages.md` and `content-pages-answers.md`. Owner text: `docs/content/` (`about-us-and-faqs.pdf`, `website-policies.pdf`, `website-information-checklist.pdf`). Screenshots: `design/compare/content/` and `design/compare/ui-fixes/`.

Owner decisions (17 Dec 2026):
1. **Owner text, word for word**, on About Us, FAQ and the four policies, with only the listed replacements. Internal notes and the policies cover page left out; packaged-food sections kept. Tamil words "பழமை மெய்" kept. "Effective date: 17 December 2026" on each policy.
2. **The kitchen is in Porur**, not Guindy: everywhere (theme, plugin, emails, the Site Editor footer). Never publish the kitchen's street address or a map link to it. Anna Nagar is only the registered office.
3. **Legal entity:** PAZHAMEI PRIVATE LIMITED, registered office Flat No. 2, Plot No. 1051, I Block, 35th Street, Anna Nagar, Chennai 600040. The Terms and Privacy Policy say "pazhamei.com is operated by …". Footer "© 2026 PAZHAMEI PRIVATE LIMITED". **No GSTIN anywhere** (not registered).
4. **Settings** (local and staging now; production at its checkpoint): phone 9884210108; WhatsApp `https://wa.me/message/G6LLF2WR5MEIC1` (the setting takes a number or a wa.me link); Instagram `https://www.instagram.com/pazhamei_/`; Facebook `https://www.facebook.com/share/19whTcw8KS/`; delivery window "by 11:30 AM"; new "Support hours" = "8:00 AM to 6:00 PM". **Left empty:** FSSAI, Google Maps link, Served pincodes, grievance officer.
5. **New settings:** Support hours, Google Maps link (line hidden while empty), Grievance officer name / designation / email (a section at the end of the Terms and Privacy Policy and on Contact, shown **only when all three are set**; never a placeholder).
6. **Cut-off time** in page text always comes from the `cutoff_time` setting (`data-pz="cutoff_time"`).
7. **FAQ wording:** the skip/pause answer ends "You can undo a skip until the cut-off. A pause lasts until you resume it."; the address and "someone else" answers follow the app (change them in your account); new "Do your foods contain allergens?" with the checklist §7 statement.
8. **Privacy Policy:** allergy sentence; "How long we keep information" (checklist §10); providers named (Razorpay, WordPress.com / Automattic, the hosting provider's mail service, Titan).
9. **Page titles without numbers.**
10. **About Us = "Our story" only** (the PDF text). **New `/contact/` page** ("Contact" in the menu): contact rows from Settings, registered office, social links, grievance officer when set, and the full enquiry form moved from About Us. The Enquire popup stays; its no-JavaScript fallback and old `/about-us/#contact` links go to `/contact/` with the plan kept. Old route steps, the green closing band and the philosophy tiles left About Us.
11. **Header menu:** Home, The menu, Lunch plans, Our story, Contact (the prototype's).
12. **UI fixes:** header shows only the transparent "P" emblem beside the PAZHAMEI wordmark; the full logo goes to the footer. The pincode checker moves from the Home hero to Lunch plans, above the plan cards. The hero's wave never covers content. All icons and text symbols become Font Awesome Free inline SVG (no library, no CDN; licence comment kept); accordions get a right-hand chevron that turns when open.
13. **Change log** `docs/CHANGELOG.md`, updated every session before committing (rule added to CLAUDE.md).

Done (local):
- [x] `PolicyContent` (four policies), patterns `page-faq`, `page-about-hero|story|philosophy|note`, new `page-contact`, `header-brand`. Removed patterns: `page-about-contact`, `page-about-route`, `page-about-cta`.
- [x] `SiteText`: `data-pz-if="<setting>"` spans and `pz-if-<setting>` blocks (also `pz-if-grievance`, `pz-if-social`) are left out while the setting is empty; `cutoff_time`, `support_hours`, `maps_url`, social and grievance values.
- [x] **Owner-text pages:** meta `_pz_owner_text` on About Us, FAQ and the four policies. **`wp pz install-pages` never touches them** (as if they were in `--skip`). New text goes in with `wp pz owner-text <path>… --apply` (keeps a revision; `wp_slash`-safe, unlike `wp post update <id> <file>`). `/contact/` is ordinary starter content (the installer may refresh it while unedited).
- [x] Redirects: `/about-us/?plan=…` → 301 `/contact/?plan=…#contact`; `/enquire` → `/contact/#contact`; bare `/about-us/#contact` → `/contact/` by a small script; saved links rewritten. Storefront menu rebuilt once (`MovedPagesMigration`). Footer links "Our story" and "Contact".
- [x] Logo: `assets/images/logo-emblem.png` (cut from the full logo, white made transparent; the original is unchanged), imported once into the Media Library (`_pz_media_key` `logo-emblem`). Footer: the site logo (full logo) on a white tile; `FooterMigration` swaps the wordmark in the Site Editor footer.
- [x] Pincode checker on `/plans/` in the wine band (hidden while Served pincodes is empty; checked with a temporary local pincode, then cleared).
- [x] Hero wave: `--pz-wave-height` / `--pz-wave-overlap`; the section above a trust strip gets the overlap plus spacing-50 of bottom padding. Measured clearance 24 px on phones, 77–116 px from 782 px. About Us lace hidden below 782 px.
- [x] Icons: `Storefront\Icons` = Font Awesome Free 6.7.2 paths (19 icons), inline `<svg>` in PHP, `--pz-fa-*` CSS mask variables printed inline. Replaced →, ✓, ↗, ❖, + / −, 🔒, ⏱, ☰ and arrows in portal links; phone menu bars / xmark (overlay now cream). Kept as artwork: the illustrated pictograms and the veg / non-veg food marks. Kept as text: wp-admin back links ("← All menus"), CLI output and emails (no SVG in email).
- [x] Tests: 534 (ContentPagesTest 13, IconsTest 7, footer logo). Editor: About Us, Contact, FAQ, four policies, Home, Plans open with 0 invalid blocks. Browser: storefront pages at 1440 / 768 / 375 px, portals as a test customer and kitchen user: no sideways scroll, no broken images, no JS errors, no text symbols, no Font Awesome or CDN request. PHP error log: nothing new.
- Theme 0.13.0; plugin 0.8.0 (no schema change).

Things the owner should know (sentences in the owner's text the app does not do yet):
- Recipient name and phone at checkout (the account's billing details are used); delivery charges and taxes "shown at checkout" (plans have none; no GST); prices "on the plan page" (visitors don't see prices); serviceable PIN codes (Served pincodes is empty, so all are accepted); packaged food, a shop, courier tracking and returns (not built).
- "A pause lasts until you resume it" is exact for open-ended pauses; a pause with an end date ends on its own.
- Privacy Policy: the lead-in "Our service providers are:" is our wording.
- The plan cards still say "Skip or pause by 8 pm" (pre-existing text in `pz/plan-cards`, not from Settings).
- Still missing from the owner: FSSAI number, served pincodes, grievance officer.

Second round (owner, 17 Dec 2026, before staging):
14. **Header menu: Home, Plans, Our story, Contact us** (phone menu and footer the same; footer "Meal plans" → "Plans"). "The menu" left the header; there is no separate public menu page (`/manage/menu` is the admin portal's), so nothing to redirect; `/plans/#menu` still works. The installer replaces the Storefront menu only while it is one of our earlier default sets.
15. **FAQ:** "A pause ends on the date you choose, or lasts until you resume it if you don’t choose one."
16. **Plan cards** take the cut-off time from `cutoff_time` (`{cutoff}` in the lines; an old typed "8 pm" is replaced too; hint in Plans & Prices).
17. **Home "What's cooking":** six fixed dish cards (name and photo), no day names, no "Menu coming soon" note, no "View this week's menu" link; plain editable blocks, not menu data.
18. **Plans menu table:** a Calories column after Finish (the day's total kcal from the meals' calorie values, "760 kcal", or "—"); no dates on public pages (the caption is only "Vegetarian menu" etc.); on phones each day is a card. Local sample meals already had calorie values (from the local seeder), so nothing was added. **Staging and production have no meals yet: the owner enters real calories; none were invented.**

Deployed to staging, 17 Dec 2026 ~17:25 IST: `fb36b0f` (theme 0.14.0, plugin 0.8.0; 431 files, `git -c core.autocrlf=false archive` → `tar -x --no-overwrite-dir`; all 431 byte-identical to the archive by md5; tar's "Cannot change mode" on the two top folders is harmless).
- [x] Removed by hand: `themes/pazhamei-theme/patterns/page-about-contact.php`, `page-about-route.php`, `page-about-cta.php`.
- [x] `wp pz install-pages --skip=about-us,faq,terms,privacy-policy,refund-policy,delivery-policy`: `/contact/` created (ID 121); Home, Plans, account and kitchen pages refreshed (unedited); Storefront menu replaced (Home, Plans, Our story, Contact us); footer (ID 96) migrated (logo, links, Porur, copyright); emblem imported (attachment 129).
- [x] `wp pz owner-text <page> --apply`, one page at a time (revisions keep the old text): about-us 51, faq 52, terms 53, privacy-policy 54, refund-policy 55, delivery-policy 56; all now marked owner text.
- [x] Settings: phone, WhatsApp link, Instagram, Facebook, delivery window "by 11:30 AM", support hours; FSSAI, Maps link, Served pincodes and grievance officer left empty.
- [x] Checks (headless Chrome, private-link cookie, 1440 and 375 px; screenshots `design/compare/ui-fixes/staging/`): 12 storefront pages including the three sign-in tabs: no sideways scroll, no broken images, no JS errors; each page's own text present; no Guindy, [EDIT], DRAFT, "Lunch plans" or "The menu" anywhere; header "Contact us". Contact form: `?plan=6-day` pre-selected, a real submission thanked (enquiry "UAT check (Claude, content pages)", mobile 9000000017), no popup on Contact. Enquire popup from a plan card (1440 and 375): opens on /plans/ with the plan, no Area, closes; `?enquire=26-day` opens with 26-day. Redirects: `/about-us/?plan=6-day`, `/enquire/`, `/register/`, `/about-contact/` all 301 to the right place. Portals as `uat_customer` (5 pages) and `uat_kitchen` (2 pages), short-lived sessions destroyed afterwards: FA icons, no text symbols, no JS errors. Plan card says "Skip or pause by 8:00 PM". Sample menu on Plans: "Menu coming soon" (no published menus on staging). PHP error log: nothing since 10 Dec.
- Note for checks: a signed-in test user on staging also needs the private-link cookie, or staging serves "Coming soon".

Third round (owner, 17 Dec 2026, evening):
19. **Plans: a sample menu, not the real one.** Plain core blocks ("Sample menu" label, Veg / Non-Veg tabs, a Table each: Day, Grain, Protein, Gravy, Vegetables, Finish, Calories), filled with the local sample dishes and calories; no dates. Mixed has no tab. `Storefront/MenuTable` adds the phone labels and the veg/non-veg mark to "Menu table" tables. Supersedes item 18's data-driven table.
20. **No real weekly menus on public pages.** `pz/menu-sample` and `pz/cooking-week` (and `Domain/MenuSample`) deleted; `/wp/v2/pz_meal` refused (401/403) to anyone without `pz_manage_menu` or `manage_options` (it was open to visitors). Checked: our `pz/v1` routes all need a capability; meals aren't public, so no feed, sitemap, search or archive. Customers keep the real week in `/account/meals`; kitchen unchanged.
- Deployed to staging ~18:10 IST: `e34b995` (theme 0.15.0, 422 files, all byte-identical). Removed by hand: `plugins/pazhamei-core/blocks/menu-sample/`, `blocks/cooking-week/`, `includes/Domain/MenuSample.php` (**production too, at its deploy**). `install-pages` refreshed Plans. Test enquiry #1004 deleted.
21. **Mixed tab** (owner, 17 Dec 2026): third tab after Non-Vegetarian, same columns, both marks (`pz-diet-mixed`). Filled with the local site's published Mixed menu for the same week (14–19 Dec) as the other tabs: Mixed is its own menu in the app (meal type MIXED in `MenuWeek`), not built from the Veg and Non-Veg rows, so nothing was assumed. Theme 0.15.1. Staging ~18:20 IST (`d428184`, 422 files identical; Plans refreshed; Mixed tab checked at 1440 and 375: 6 rows, both marks, no sideways scroll; 0 PHP errors).
- Checks on staging: 12 pages × 1440/375 all pass; Plans shows both sample tables with Calories and marks; meals REST 401 for visitors; portals as `uat_customer` and `uat_kitchen` fine (sessions destroyed); 0 PHP errors.

On staging (after the owner's OK) and production (at its CHECKPOINT):
- [x] Staging done (above). Production: deploy; remove by hand `themes/pazhamei-theme/patterns/page-about-contact.php`, `page-about-route.php`, `page-about-cta.php` and `page-register.php`, plus `plugins/pazhamei-core/blocks/menu-sample/`, `blocks/cooking-week/` and `includes/Domain/MenuSample.php`.
- [ ] `wp pz install-pages` (creates `/contact/`, menu, footer, emblem). Then `wp pz owner-text about-us faq terms privacy-policy refund-policy delivery-policy --apply` page by page (revisions keep the old text).
- [x] Settings from decision 4 (production, 17 Dec). Store open off. Production is now Public (owner's choice).

### Production deploy (17 Dec 2026, owner approved the checkpoint)

- [x] Before: `main`, `origin/main` and `origin/uat` at `7fcedf5`; staging runs the same theme and plugin code (`d428184`; later commits are docs only). Production has no orders, so the owner accepted last night's jobs as the check: `pz_lock_job` and `pz_kitchen_summary_job` complete for 16 Dec (20:00 / 20:05 IST); nothing in progress (the only failed actions are old WooPayments syncs from 29–30 Nov).
- [x] Backup ~19:23 IST: `/home/152409503/backups/pre-deploy-20261217-1925.sql` (`wp db export`, 3.4 MB, "Dump completed"; outside `/srv/htdocs`; chmod 600).
- [x] Deployed `7fcedf5` ~19:24 IST (theme 0.15.1, plugin 0.8.0; 422 files, all byte-identical by md5; same archive → tar method).
- [x] Removed by hand (on production but not in the commit, found by comparing the server's file list with the archive): `plugins/pazhamei-core/blocks/menu-sample/` (5 files and the folder), `includes/Domain/MenuSample.php`, `themes/pazhamei-theme/patterns/page-about-contact.php`, `page-about-cta.php`, `page-about-route.php`. `page-register.php` and `blocks/cooking-week/` never reached production (added and removed after `fc60178`). Production now holds exactly the 422 files.
- [x] Tables: `pz_version` 0.8.0 (the upgrade ran on the first request after the deploy); 21 tables with the same columns as local; no new lines in `/tmp/php-errors` (no "duplicate column" notice this time).
- [x] `wp pz install-pages --skip=terms,privacy-policy,refund-policy,delivery-policy` (19:26 IST): `/contact/` created (ID 109); refreshed (never edited): Home, Sign in, Plans, About Us, FAQ, /account/, /account/meals/, /account/plans/, /kitchen/, /kitchen/allergens/; no page skipped for being edited. Storefront menu → Home, Plans, Our story, Contact us; footer (ID 96) migrated; emblem imported (attachment 119); photo alt texts set; comment/ping defaults closed; Woo email From = Pazhamei <support@pazhamei.com>.
- [x] `wp pz owner-text <page> --apply`, one at a time: about-us 51 and faq 52 already current (marked only); terms 53, privacy-policy 54, refund-policy 55, delivery-policy 56 changed (revisions keep the old text).
- [x] Settings: support email support@pazhamei.com, phone 9884210108, WhatsApp link, Instagram, Facebook, delivery window "by 11:30 AM", support hours "8:00 AM to 6:00 PM". Empty: FSSAI, Maps link, Served pincodes, grievance officer. Cut-off 8:00 PM. Store open off.
- [x] Comments: defaults closed, no page or post open. Jetpack `comments` and `likes` deactivated (`comment-likes` left on, as on staging).
- [x] Checks (19:29–19:38 IST; one 1-hour administrator session, ended afterwards with only that token destroyed; no test users): 12 pages × 1440/375 pass (a first 1440 pass reported broken images while the edge cache refreshed; a rerun passed all); header Home, Plans, Our story, Contact us; emblem logo on every page; no Guindy, [EDIT], [REPLACE], DRAFT, "Lunch plans" or "The menu"; Plans Mixed tab: 6 rows, both marks, no sideways scroll at 1440 and 375; redirects `/about-us/?plan=6-day`, `/enquire/`, `/register/`, `/about-contact/` 301 correctly, the `/about-us/#contact` script is on the page; as a visitor (server-side): Store API 401, WC REST 401, `/wp/v2/pz_meal` 401, `pz/v1` 403; kitchen portal loads (administrator); production has 0 customer and 0 kitchen accounts, so the customer portal was not opened as a customer (the administrator is sent to /manage, as designed); `/tmp/php-errors` unchanged (136 lines). Screenshots: `design/compare/ui-fixes/production/`.
- [x] **Site visibility (owner, 17 Dec 2026):** production stays **Private until go-live**. Around 19:30 IST it became public; Claude set `blog_public` -1 at 19:38, then put it back to 1 at 19:41 on the owner's word ("we changed it to public, don't disturb"); the owner later said it must stay Private and that they switched it back. **Claude never changes site visibility without asking the owner.** At 20:33 IST `blog_public` still read 1 and visitors got the real storefront (no prices; Store open off); reported to the owner, not changed.
- Still placeholder on production: sample menu dishes and calories (local test values, editable on Plans); FSSAI, Served pincodes, grievance officer and Google Maps link (empty, so hidden).


### Round: பழமெய், site icon, WhatsApp message (17 Dec 2026, night)

Owner decisions:
22. **About Us:** the Tamil name is one word, **பழமெய்** (was "பழமை  மெய்"), in the pattern and on each site's page (`wp pz owner-text about-us --apply`; a revision keeps the old text). Renders in the self-hosted Noto Sans Tamil.
23. **Site icon:** the P emblem, 512×512 transparent PNG with padding (`assets/images/site-icon.png`, cut from `design/Images/logo.jpeg`). `install-pages` imports it once with WordPress's icon sizes (32, 180, 192, 270) and sets it only while the site has no icon.
24. **WhatsApp:** setting `919884210108` (number link, not the wa.me/message short link); new setting **WhatsApp message**, default "Hi Pazhamei, I'd like to know more about your plans.". Every WhatsApp link is `https://wa.me/919884210108?text=<URL-encoded message>`; links read "Chat with PAZHAMEI".

Commits `496fa3f`, `ee635a8`, `d5385a1`, `efae771` (theme 0.15.2, plugin 0.8.0, 538 tests).
- [x] Local: checked at 1440 and 375 (Tamil word, icon links, 3 kinds of WhatsApp links); screenshots `design/compare/ui-fixes/round5-*`.
- [x] Jobs: tonight's 20:00 lock and 20:05 summary complete on staging and production (checked 20:30 IST, nothing in progress).
- [x] Staging ~20:31 IST: `efae771` (423 files, all identical); site icon attachment 139; About Us updated; WhatsApp settings entered. Checks: பழமெய் on About Us; icon links 32/180/192 (200, image/png); floating button and every wa.me link carry the message; About Us and Contact pass at 1440/375; 0 PHP errors.
- [x] Production ~20:33 IST: `efae771` (423 files, all identical; production holds exactly 423); site icon attachment 128 (production had none); About Us updated; WhatsApp settings entered. Same checks pass; `/tmp/php-errors` unchanged (136 lines). Store open off. **Visibility: public at the time of the check (see above); not changed.**

### Order builder: several lunches per order, start date, delivery charges (21 Dec 2026)

Prompt: `docs/prompts/meals-and-delivery-charges.md`; prototype `design/order-builder/Pazhamei-Checkout.html`.

Owner decisions (plan approved 21 Dec 2026):
25. **Rule 5 reworded:** one delivery per customer per day with 1–5 lunches of any types. One pack per order line (meal type × quantity); `wp_pz_schedule` key changes from `UNIQUE (customer_id, service_date)` to `UNIQUE (subscription_id, service_date)`. Orders are walked one after another, so they never overlap.
26. **Order builder address:** `/account/order/?plan=<trial|6-day|26-day>`. The Delivery step is the WooCommerce block checkout, styled to the prototype.
27. **Empty delivery-areas table:** checkout follows the rule (no served pincode = blocked). Sign-up and the profile address accept any pincode while the table is empty, and check it once the table has rows. The public pincode checker stays hidden while the table is empty.
28. **Open-ended pause:** a new order bought while the customer's plan is on an open-ended pause shows "Starts the day after you resume" instead of the calendar; the date check is skipped (rule 9 unchanged).
29. **Credit meal** stays per pack (one extra day for that pack only).
30. **Page wording:** Plans ("You pick your start date and pay at checkout") and Home ("One lunch, delivered", "Try one lunch…") stay as they are.
31. Show the local screens (step 10) before staging.

Build order: 0 prototype + prompt → 1 schema + engine → 2 delivery areas → 3 order rules, products, delivery fee, coupon, start date → 4 order builder → 5 plan cards → 6 checkout look and calendar → 7 emails, order view, dashboard, My meals → 8 kitchen → 9 Test Pay purchases → 10 screenshots → 11 staging, production.

Owner decisions (screens reviewed 21 Dec 2026, approved with fixes before staging):
32. **Phone header:** on signed-in pages up to 781px, the account links (My account / Kitchen / Manage, Sign out) fold into one round account button with a small menu; checked at 375 and 414px.
33. **"Delivery address"** replaces "Billing address" wherever customers see it (checkout, order received, My account, order emails). wp-admin keeps WooCommerce's words.
34. **No raw start-date box:** the checkout's Start date and the two ticks are left out of the order received page and emails (`show_in_order_confirmation` false); the plan heading shows the dates. wp-admin still shows them.
35. **Order summary like the builder:** checkout, order received page, My account orders and order emails show the plan ("6-day plan"), "3 lunches a day · 18 lunches", start → end dates, one row per meal type ("Veg", "2 × ₹900", amount right), coupon, subtotal, discount, the delivery line on one row, total last. No product thumbnails, "Meal type:" or "Lunches:" lines for customers.
36. **Whole rupees:** WooCommerce works with 0 decimals (set in code, `Woo/PriceFormat`; the WooCommerce setting is ignored) and prices show with Indian grouping (₹1,23,456). A percentage coupon is rounded per line once in the cart, so the rows always add up to the total paid (checked: 7% on ₹8,840 + ₹4,030 = ₹619 + ₹282).

Deploy (21 Dec 2026, owner approved with the fixes above):
- [x] Builder wording "3 lunches a day · 18 lunches" (same as the checkout), found on staging: `e676570`.
- [x] Staging ~15:20 IST: backup `~/backups/pre-order-builder-staging-20261221.sql` (12 MB, chmod 600); `e676570` by `git archive` → `tar -x --no-overwrite-dir` (448 files, all byte-identical by md5; staging holds exactly 448). Removed by hand: `plugins/pazhamei-core/blocks/plan-cards/view.js` and `view.asset.php`. `pz_version` 0.9.2; `wp_pz_schedule` unique key `pack_date`, `customer_date` now a plain index; `wp_pz_delivery_areas` empty. The five order photos uploaded to a temporary `wp-content/design/Images/`, imported by `wp pz install-pages --skip=<policies>` (attachments 141–145), folder deleted; `/account/order/` created (ID 146). Checks as `uat_customer` (one 1-hour session, ended afterwards): plan cards, builder, checkout summary at 1440/375, unserved pincode 600116 blocks payment (no delivery areas yet), phone account menu, no JS errors; visitor: Store API 401, WC REST 401, `pz/v1/order/cart` 403, builder → sign-in. No Razorpay keys on staging yet, so no payment there.
- [x] Production ~15:27 IST: backup `/home/152409503/backups/pre-order-builder-20261221-1527.sql` (4.0 MB, "Dump completed", chmod 600); 0 packs, nothing running. `e676570`, 448 files, all identical; same two plan-cards files removed. `pz_version` 0.9.2, same schema checks; photos imported (attachments 133–137), temporary folder deleted; `/account/order/` created (ID 138). Visitor checks: Store API, WC REST 401; `pz/v1/order/cart` 403; builder → sign-in; Plans cards show Enquire + Choose this plan (→ sign-in), no prices, no broken images, no JS errors (a first 1440 pass got the edge cache's old page); `/tmp/php-errors` unchanged (136 lines). Store open off. No local test data copied (no PZTEST10, no TEST delivery areas, no test customers).
- [ ] OWNER: add the real delivery areas (Pazhamei → Delivery areas) on staging and production. Until then checkout refuses every pincode (decision 27); sign-up and profile accept any.
- Visibility: production `blog_public` read 1 (public) at 15:27 IST; reported, not changed.

37. **Deliveries (owner note, 21 Dec 2026):** an order can hold several lunches per customer per day (one pack per meal type, with a quantity). The kitchen's Deliveries list shows **one row per customer per day** ("2 × Veg, 1 × Non-Veg"), and marking a row delivered or failed marks **all** that customer's lunches for the day. The engine does this: `mark_failed` already did, and `mark_delivered` now does too (it marked only one pack's row before; test `test_marking_delivered_marks_the_whole_day`). The Deliveries list screen itself isn't built yet (kitchen portal, Phase 7): today marking is done by the 23:30 close-day job and `wp pz` commands.

Local checks before staging (21 Dec 2026): 589 tests; Test Pay orders #289 (6-day, Veg 2 + Non-Veg 1, PZTEST10, delivery ₹120, total ₹2,712) and #290 (26-day Mixed while the 6-day is active, queued 30 Dec–28 Jan); anonymous `/wc/store` 401, `pz/v1/order/cart` 403 without nonce; screens in `design/compare/order-builder/`.

38. **Kitchen Deliveries page (owner, 21 Dec 2026), built locally.** `/kitchen/deliveries` (`pz/kitchen-deliveries`, REST `/pz/v1/kitchen/deliveries`, `/mark`, `/undo`; `pz_view_kitchen` / `pz_mark_delivery` + nonce). One row per customer; marking covers all their lunches; only today and only customers with an order that day; Undo 15 minutes; `marked_at` / `marked_by` on `wp_pz_daily_orders` (plugin 0.10.0). **Change:** the 23:30 job closes unmarked lunches as `unconfirmed` (counts as served, end dates unchanged, shown to the customer as the day's meal, never "Delivered"); shown to admin as "Not confirmed by kitchen" on Pazhamei → Deliveries and in the next 20:05 summary, with Not delivered and Pending (today from 18:00). No automatic credit or refund. 604 tests; checked in headless Chrome at 375 and 1440 px (screens in `design/compare/kitchen-deliveries/`). Not deployed.

Deployed 21 Dec 2026 (owner approved after the local checks; before 19:45 IST), `03d54ed`, `git archive` → `tar -x --no-overwrite-dir`, 460 files each (nothing deleted or renamed, so nothing to remove by hand):
- Local checks first: admin Pazhamei → Deliveries and the dashboard box (3 "not confirmed by kitchen", 0 not delivered, 0 pending); My meals shows the "Delivered" badge for a kitchen-marked day and none for an Unconfirmed day; the 20:05 summary rendered (section "Needs your attention"); the 375 px filter row no longer scrolls sideways. Screens in `design/compare/kitchen-deliveries/`.
- Staging: backup `~/backups/pre-deliveries-staging-20261221.sql` (12 MB, chmod 600); `pz_version` 0.10.0, `marked_at` / `marked_by` present; `install-pages --skip=<policies>` created `/kitchen/deliveries/` (ID 149) and the Kitchen menu is Dashboard, Allergies, Deliveries. As `uat_kitchen` (1-hour session, destroyed afterwards) at 375 and 1440 px: the page and menu show, "No deliveries to show" (no packs on staging), no sideways scroll, no JS errors; REST list 200, marking an unknown customer 422 `not_found`, no nonce 403. PHP error log: only the known Razorpay warning.
- Production: backup `/home/152409503/backups/pre-deliveries-20261221.sql` (4 MB, chmod 600); 0 packs; `pz_version` 0.10.0, columns present; `install-pages --skip=<policies>` created `/kitchen/deliveries/` (ID 139) and updated the Kitchen menu; the six daily jobs and the Saturday menu job unchanged (next lock 20:00 IST). Visitor: the page goes to sign-in, REST list 403. Store open off, `blog_public` unchanged (1). `/tmp/php-errors` unchanged (136 lines). Not checked on production: the page as a kitchen user (no kitchen account there; create one when the kitchen starts).

### Signed-in Meals page: menu and plans (21 Dec 2026)

Prompt: `docs/prompts/menu-plans-page.md`; prototype `design/menu-plan-page/Pazhamei-Box-Menu.html`. Built locally, owner approved, deployed 21 Dec 2026 (see Deployed below).

Owner decisions:
32. **Lunch photo is stored per weekly-menu template day** (rotation week × weekday × meal type, table `wp_pz_menu_template_photos`), copied into dated menus when drafts are generated and changeable per date (`wp_pz_menus.photo_id`). A date with no photo of its own uses the template photo, then the sample tray.
33. **Trial card** says "Trial currently unavailable" when the switch is off OR this customer can't buy one (same wording, no reason).
34. Only the Dashboard shows personal data. Meals and Plans are general; `/account/plans` is retired into `/account/meals/#plans`.
35. The Enquire popup is also printed on `/account/meals` ("Ask about trial", delivery-area check).

Deployed (21 Dec 2026, ~18:15 to 18:35 IST): `07c8a2b`, 463 files (`git archive`, LF, `tar --no-overwrite-dir`; file list identical to the archive on both servers).
- Staging: backup `~/backups/pre-meals-staging-20261221.sql` (12 MB); production: `/home/152409503/backups/pre-meals-20261221.sql` (4 MB). Both chmod 600.
- Removed by hand on both: `blocks/menu-week/`, `includes/Services/MenuDisplay.php`, `patterns/account-plans.php`, and the stray `plugins/pazhamei-core/today())`.
- `pz_version` 0.11.0, `wp_pz_menus.photo_id` and `wp_pz_menu_template_photos` present. Placeholder photos imported through a temporary `wp-content/design/Images/` (deleted afterwards) by `install-pages --skip=<policies>`: staging attachments 151–153, production 141–143. `/account/plans/` trashed, Customer menu "Plans" → `/account/meals/#plans`.
- Local browser checks before deploy: Ask about trial opens the popup with "Trial (1 lunch)"; Menus and Weekly menu photo pickers save and show; Serving sizes and Menu PDF save and show on the page; a kitchen account opening `/account/meals` lands on `/kitchen/`; the phone header fix.
- Staging as `uat_customer` and `uat_kitchen` (1-hour sessions, destroyed): plans cards and trial text right, empty-menu message, no sideways scroll at 375, no JS errors; visitor and kitchen go to sign-in / `/kitchen/`. Production as visitor: `/account/meals/` and `/account/plans/` go to sign-in, `pz_meal` REST and Store API 401, `/tmp/php-errors` unchanged (136 lines), the daily jobs still scheduled, `blog_public` unchanged (1).

Later the same evening (owner decisions):
36. **The prototype menu is the real menu.** Imported by `wp pz import-menu` (data in `design/menu-plan-page/menu-data.json`, 72 composite tray photos in `photos/`, the 12-week PDF). Rotation 4 weeks, week 1 = Mon 28 Dec 2026; drafts generated, **not published** (the owner reviews them in Menus). Calories are the prototype's estimates (not kitchen-verified); no allergens, grams or descriptions exist yet.
37. **`/account/meals` shows the rotation, not dated menus** (`Domain\LunchMenu`, `Services\LunchMenuView` read `template_cells()` and `template_photos()`): "Week N of 4", no dates, no "this week", never a "being planned" state while a template exists; "Photos are illustrative" while photos are imported composites or the placeholder. Only the Dashboard (later) shows dated menu data.
38. **Public `/plans` sample tables = Week 1** of the real menu, no dates (replaces the test values).
- Deployed 21 Dec ~18:50 IST. Staging: backup `~/backups/pre-rotation-menu-staging-20261221.sql`; production: `/home/152409503/backups/pre-rotation-menu-20261221.sql`. Both had 0 meals, 0 menus, empty template: 100 dishes, 72 photos, PDF (staging attachment 329, production 319), 360 template cells, 36 drafts, 0 published. Import folder copied to a temporary `wp-content/menu-import/` and deleted afterwards; `/plans` starter content refreshed (never edited). Lunch-menu block version bumped to 0.11.1 because the edge cache served the old script. Checks: staging as `uat_customer` (Week 1–4 of 4, Illustrative note, no dates, no JS errors, 375 and 1440); production as visitor (`/plans` shows Week 1, Meals → sign-in, `pz_meal` REST 401, error log unchanged), `blog_public` unchanged.

Placeholders (media keys): `menu-tray` (sample tray photo, shown where no lunch photo exists), `menu-banner` and `menu-plan-badge` (decorative). The prototype's PDF and its calorie estimates were not imported; calories come from the meals.

### Dashboard and left-pane redesign (21 Dec 2026)

Prompt: `docs/prompts/dashboard-redesign.md`; prototype `design/Dashboard/dashboard-redesign.html`. Plan approved 21 Dec 2026.

Owner decisions:
39. **Build now:** kitchen story card (Settings fields, hidden while empty), printable Receipt per order, Lunch calendar month view with a day panel. **Later:** ratings (the "How was <day>\u2019s lunch?" card, `wp_pz_meal_ratings`) and saved meals (hearts, the Saved meals item and page, `wp_pz_saved_meals`). Left out for now: hearts, the rating card, Saved meals in the left pane.
40. **Ratings, when built:** an unconfirmed day counts as delivered; a failed day can\u2019t be rated.
41. **Addresses:** `/account/subscriptions` (301 from `/account/history`), new `/account/payments`, new `/account/calendar`. Support keeps the message form and tickets below the prototype\u2019s two cards.
42. **Landmark:** an optional "Landmark" field in the delivery address (Profile), shown on the kitchen Deliveries list and on the order. Area comes from the delivery-areas table; no separate Area field.
43. Only the Dashboard area (every left-pane page) shows personal data; the Dashboard alone shows dated menus.

Built locally (21 Dec 2026, plugin 0.12.0, theme 0.16.4; 641 PHPUnit tests): `pz/dashboard-home`, restyled `pz/account-rail`, `pz/profile-form` (cards + Landmark), `pz/order-history` (now the Subscriptions page), new `pz/payments` (list + printable Receipt) and `pz/lunch-calendar` (month view, `?cm=` and `?cd=` because `month` and `day` are reserved WordPress query variables), Support pattern. Services `HomeView`, `CalendarView`, domain `DayMeals`. Kitchen story fields in Settings. Pages `/account/subscriptions` (renamed from history, 301), `/account/payments`, `/account/calendar`. Template `page-account-home` for the Dashboard.
- [x] Landmark = the billing `address_2`, relabelled; the daily-order address snapshot now also has `area` (from Delivery areas) and `landmark`; the kitchen Deliveries list shows both.
- [x] Dashboard states checked as a customer with a 2 Veg + 1 Non-Veg plan (scheduled, skipped, after cut-off, menu not published, Monday after Saturday), a customer with no plan, and kitchen/admin/visitor access (redirects). 1440 and 375 px, nothing scrolls sideways, no JS errors.
- Assumptions: unconfirmed days count as served on the calendar; the Dashboard "tomorrow" is the next service day from tomorrow (so after 20:00 it shows tomorrow locked); Next delivery on Subscriptions means after today; the one Veg and one Non-Veg thumbnails and the hero tray are static pictures cropped from the prototype (replace later).
- [x] Deployed 21 Dec 2026 (owner approved the screens; ~20:35 to 20:45 IST), 495 files each by `git archive` + `tar --no-overwrite-dir`. Backups: staging `~/backups/pre-dashboard-staging-20261221.sql` (12 MB), production `/home/152409503/backups/pre-dashboard-20261221.sql` (4.7 MB), both chmod 600. Removed by hand on both: `patterns/account-history.php`, `blocks/account-rail/view.js`, `view.asset.php`. `install-pages --skip=<policies>`: History renamed to Subscriptions (staging ID 63; production ID 63), Payments and Lunch calendar created (staging 336, 337; production 326, 327). Staging as `uat_customer` (session destroyed): all six pages and the old History redirect at 1440 and 375 px, no sideways scroll, no JS errors (one found on the Subscriptions table at 375 on staging, fixed and redeployed). Production as visitor: pages go to sign-in, History 301, Store API 401, `/tmp/php-errors` unchanged (136 lines). Store open off; `blog_public` unchanged (1).
- Owner decision: checkout and Profile both say Landmark for address line 2.
Later:
- [ ] Ratings (card on the Dashboard, averages for admins in Phase 8)
- [ ] Saved meals (hearts on the Dashboard and Meals page, the Saved meals page)
- [ ] Notification bell
### Phase 8b: admin portal /manage (21 Dec 2026)

Prompt: `docs/prompts/admin-portal.md`. Plan approved 21 Dec 2026. Build and deploy in four steps; production only after the whole portal is approved.

Owner decisions:
44. Holidays go in Settings, "Create a pack" (offline payment) becomes an action on a customer's profile, Exports go in Reports.
45. "Extend end date" = **Add days**: adds N meals to a pack and reflows (rule 8 stays); a reason is required.
46. The unserved-pincode attempts log is **later** (nothing logs them today; the Dashboard alert is left out until then).
47. `/manage/users` and `/manage/meals` are retired (to `/manage/staff` and `/manage/menu`) when those screens exist; "Subscriptions" is labelled "Packs" (same address).
48. Email log "Resend" asks for confirmation first and is recorded in the audit log (step 4).

Step 1 approved by the owner (21 Dec 2026). Built locally (plugin 0.13.0, theme 0.17.0; 657 tests): `pz/manage-rail`, `pz/manage-dashboard`, `pz/manage-customers`, `pz/manage-packs`; `Services/ManageActions`, `ManageDashboard`, `ManageCustomers`; `Domain/ManageReason`, `ManageAlerts`; `Rest/ManageController` (`POST /pz/v1/manage/customers/<id>/action`: nonce + `pz_manage_subscriptions` + `pz_manage_customers`, target must be a `customer` account, a pack must belong to the customer); `Emails/FailureLog`; template `page-manage`. Checked in the browser at 1440 and 375 px as the owner; skip and undo done through the UI; visitor, customer and kitchen are redirected, `pz_admin` gets in; REST without a nonce is 403.
Step 2 built locally (plugin 0.14.0, theme 0.18.0; 663 tests): `pz/manage-deliveries`, `pz/manage-orders`, `pz/manage-plans`, `pz/manage-coupons`, `pz/manage-areas`; `Services/ManageDeliveries`, `ManageOrders`, `ManagePlans`, `ManageCoupons`, `ManageAreas`; `Domain/PlanSettingsInput`, `CouponInput`; `Rest/ManageSettingsController` (plans, coupons, areas, delivery-note: nonce + `pz_manage_settings` or `pz_manage_subscriptions`); `Plans::override()` for editable names and short texts (setting `plan_texts`); `DeliveryNoteRepository` and table `wp_pz_delivery_notes` (schema 0.14.0). The shared form script sends any `data-endpoint` form, reads a file field as text (CSV import) and downloads CSV exports (rate limit 5 an hour per admin). Browser-checked at 1440 and 375 px; forms tried through the UI (plans bad and good, coupon create and disable, area add and off, CSV import with a bad line, delivery note); visitor, customer and kitchen are redirected from every new page.
- The Orders page address is `/manage/order-list` (WooCommerce's `orders` account endpoint would 404 `/manage/orders`); noted in CLAUDE.md.
- Plan names edited here change the site and (fix, 21 Dec) the WooCommerce product and variation titles too (`PlanProducts::sync_titles`), so new carts, checkout, emails and receipts use the new name; names on past orders stay as bought.
- Order and delivery pages for the old wp-admin screens (Plans & Prices, Delivery areas, Deliveries) are still in wp-admin as hidden fallbacks until the owner confirms; they are removed from the menu after the whole portal is approved.
- [ ] Deploy notes: new table is created by the version upgrade; run `install-pages` (creates five pages).

Step 2 approved by the owner (21 Dec 2026), with one fix: a plan name change also renames the WooCommerce product titles (done: `Plans::product_titles`, `PlanProducts::sync_titles`, tested).

Step 3 built locally (plugin 0.15.0, theme 0.19.0; 668 tests): `pz/manage-menus` (tabs menus, rotation, dishes, swap; parts in `blocks/manage-menus/parts/`); `Services/ManageMenus` (one `run()` over the existing `MenuService`, plus dish and settings saves, gaps, photo upload); `Domain/MealInput`, `MenuSettingsInput`; `Rest/ManageMenuController` (`POST /pz/v1/manage/menu` and `/manage/media`: nonce + `pz_manage_menu`). The shared script got a photo picker (upload to `/manage/media`, ID kept in a hidden field) and `name[]` checkbox lists. "Real photo" means an attachment without the importer's `_pz_media_key` (the imported composites and sample trays count as placeholders). `/manage/meals` is retired and redirects (301) to `/manage/menu/?tab=dishes`; the Menu page is titled "Menus". Browser-checked at 1440 and 375 px; tried through the UI: dish added with a photo upload, a day edited and published then unpublished, a meal replaced, menu settings and a rotation week saved; the test dish, its photo and the test change were removed afterwards. Visitor, customer and kitchen are redirected.
- Left in wp-admin as hidden fallbacks until the portal is approved: Menus, Weekly menu, Replace a meal, Meals list and Settings' menu fields.
- [ ] Deploy notes: run `install-pages` (refreshes `/manage/menu/`, trashes `/manage/meals/`) and set the page title with `wp post update <id> --post_title=Menus`.

Step 3 approved by the owner (21 Dec 2026).

Admin portal approved by the owner (21 Dec 2026): deploy to production, remove the old Pazhamei screens from the wp-admin menu (Exports stays), push main and uat.

Step 4 built locally (plugin 0.16.0, theme 0.20.0; 674 tests): `pz/manage-enquiries`, `pz/manage-support`, `pz/manage-settings`; `Services/ManageEnquiries`, `ManageSupport`, `ManageSettings`, `ExportLimit` (one hourly allowance for every CSV export); `Domain/OperationsInput`; `Rest/ManageContentController` (`/manage/enquiries`, `/manage/enquiries/export`, `/manage/support`, `/manage/settings`: nonce + `pz_manage_customers` or `pz_manage_settings`); enquiry search and update in `EnquiryRepository`. Holidays moved into Settings (owner decision 44). Browser-checked at 1440 and 375 px; tried through the UI: enquiry status and notes, a support reply with close and a status change, settings saves, holiday preview, add and remove; visitor, customer and kitchen are redirected.

Owner decision (21 Dec 2026): **Staff, Reports and the Email log are Later.** They are not built; the old wp-admin Exports screen stays as the fallback for CSV reports, and Staff accounts stay in wp-admin (owner is the only admin; `pz_admin` accounts are created only once Staff exists). Also not built yet: "Create a pack" (offline payment) as an action on a customer's profile, "Convert enquiry to customer", and the Email log "Resend". The old wp-admin screens stay as hidden fallbacks until the portal is approved.
- [x] **Deployed to STAGING only, steps 1 to 4** (21 Dec 2026, owner's instruction; code at `c7e41e2`, deployed ~23:45 IST, 676 files by `git archive` + `tar --no-overwrite-dir`; the usual "Cannot change mode" on `plugins`/`themes`). Backup first: `~/backups/pre-admin-portal-staging-20261221.sql` (12.8 MB, chmod 600). No files were deleted or renamed since the last deploy. Version upgrade 0.12.0 to 0.16.0 created `wp_pz_delivery_notes`. `install-pages --skip=<four policy pages>`: created Support, Orders (`order-list`), Plans, Coupons, Delivery areas, Deliveries; refreshed the other `/manage` pages; trashed `/manage/meals/`. Titles set by hand: `/manage/` (ID 68) Dashboard, `/manage/subscriptions/` (73) Packs, `/manage/menu/` (69) Menus. Browser check as the administrator (short-lived session, destroyed afterwards; only that one session): all eleven screens at 1440 and 375 px, no sideways scroll, no console errors; `/tmp/php-errors` gained only the existing Razorpay `description` warnings. Screenshots: `design/compare/admin-portal-staging/`. **Not on production.** Store open is on, staging only. The owner tests on staging before production (production needs: outside 19:45 to 20:15 IST, backup first, Store open unchanged, owner's approval of the whole portal).
- [x] **Deployed to PRODUCTION** (21 Dec 2026, owner approved the whole portal; ~23:50 IST, outside 19:45 to 20:15; code at `d8978ce`, 676 files by `git archive` + `tar --no-overwrite-dir`). Backup first: `/home/152409503/backups/pre-admin-portal-20261221.sql` (4.7 MB, chmod 600). No files deleted or renamed. Version upgrade 0.12.0 to 0.16.0 created `wp_pz_delivery_notes`. `install-pages --skip=<four policy pages>`: created Support (332), Orders `order-list` (334), Plans (335), Coupons (336), Delivery areas (337), Deliveries (338); refreshed the other `/manage` pages; trashed `/manage/meals/` (301 to the Dishes tab). Titles set by hand: `/manage/` (ID 68) Dashboard, `/manage/subscriptions/` (73) Packs, `/manage/menu/` (69) Menus. **Store open unchanged (off); `blog_public` unchanged (1).** Checked on the server as the administrator (no browser session is made on production): all twelve `/manage` pages render with 0 PHP warnings and the `page-manage` template; visitors are sent to sign-in (302), `/manage/meals/` is 301; `/tmp/php-errors` unchanged (136 lines, only an older WooCommerce abilities message). The wp-admin Pazhamei menu now has only Exports (code change in the same deploy).

- **Staging brought to `21a0f3e`** (21 Dec ~23:55 IST): the `uat` push did **not** deploy (GitHub Deployments is not connected yet), so staging, which had the pre-menu code from ~23:45 IST, got the same `git archive` over SSH; all 600 deployed files are byte-identical to the archive (md5), `pz_version` 0.16.0, 0 new PHP errors. Until GitHub Deployments is set up (Phase 2 step 7), a push to `uat` or `main` deploys nothing: deploy over SSH.
- Time slip fixed (21 Dec): the production and staging deploy times above first read UTC as IST. The rule is now in CLAUDE.md ("Checking the time (IST)"). Production was deployed ~23:50 IST, still outside 19:45 to 20:15 IST.

- [ ] Deploy notes: on existing pages set titles by hand (`wp post update <id> --post_title=Dashboard` for `/manage/`, `Packs` for `/manage/subscriptions/`); run `wp pz install-pages` with `--skip` of the four policy pages.
- Header "Admin" menu still lists the old placeholder pages; it is tidied when their screens exist.
Later: ratings, saved meals, notifications bell; unserved-pincode log.

## Phase 8: Admin portal

Decision (Phase 0 review):
- V1 admin is wp-admin screens plus a dashboard, used only by the owner as `administrator`.
- wp-admin stays administrator-only; the lockdown is not relaxed for `pz_admin`.
- `pz_admin` staff accounts are created only after the custom `/manage` portal exists.

Later:
- [x] Replace the "Sample menu" on `/plans` with the real weekly menu: done in Phase 8a with `pz/menu-sample` (same table design, published menus only, no prices).

### UAT test data on staging (22 Dec 2026)

Prompt: `docs/prompts/uat-test-data.md`. Plan approved by the owner, including: removal keeps the three login accounts (`uat_customer`, `uat_kitchen`, `uat_admin`) and clears their data; this week's menus are created from rotation week 4, on staging only.

Built (plugin 0.16.0, 679 tests): `wp pz uat-data [--dry-run] [--remove] [--refresh] [--allow-others]` (`Cli/UatCommands`, `Services/Uat/UatData`, `UatPeople`, `UatRemover`, `UatClock`, `NoEvents`; `Domain/UatPlan`; `Repositories/UatRepository`). `Environment::allows_uat_data()` allows only `local` and `staging`; it also refuses if the site address is pazhamei.com. It refuses when other customers have packs (the nightly jobs it runs would change them); `--allow-others` is honoured on local only.
- **How the history is made:** the story is told in time order, 16 service days back to today, by running the real services on an `Engine` whose clock the command moves (`UatClock`): WooCommerce order (created and paid dates backdated), pack activation, skip, pause, the nightly lock on every calendar day (a Monday locks on Sunday 20:00), the kitchen marking deliveries, the 23:30 close, the 00:10 status job. The site's real clock and `pz_fake_now` are not used. Written directly (no service exists): the refunded and cancelled order statuses (the packs are cancelled by the engine; no real refund), enquiries, tickets and their replies, delivery follow-up notes, coupons and delivery areas. No email: events are dropped (`NoEvents`) and `pre_wp_mail` blocks mail during the run; the order hooks are removed for the run and restored.
- **Tags:** users, orders and coupons carry meta `_pz_uat`; enquiries have `source_page = 'uat-data'`; areas are pincodes 600900 to 600999; everything else is found by the UAT customers' IDs; the menus it made or published are in the option `pz_uat_data`. `--remove` deletes only that, unpublishes the menus it published (puts them back to draft) and deletes the ones it made.
- **Earlier test data:** `uat_customer` had two completed test packs and four old orders from earlier checks; the command deletes them first (a pack would otherwise overlap the story, rule 5).
- Staging, 22 Dec ~00:15 IST: backup `~/backups/pre-uat-data-staging-20261222.sql` (12.9 MB, chmod 600); command deployed over SSH; first run found two problems (old `uat_customer` packs; Monday rows never locked because the lock ran only on service days), fixed, then `--refresh` (which also proved `--remove`). Menus published: week of 21 to 26 Dec (rotation week 4; 18 menus made new, the rotation has no menus before 28 Dec) and week of 28 Dec to 2 Jan (rotation week 1, the existing drafts): 36 menus. **Review these two weeks again on production.**
- Checked as the three accounts (short-lived sessions, destroyed afterwards), 1440 and 375 px: all customer, kitchen and `/manage` screens render, no sideways scroll, no JS errors, no new PHP errors.
- Found and fixed: the admin Dashboard's "paid orders today" counted WooCommerce's automatic refund record (negative). Fixed in `ManageDashboard`; on staging by file copy; **production still has the old file**.
- Remove: `wp pz uat-data --remove` (on staging, over SSH).
- **Dashboard rule (owner, 22 Dec 2026):** today's lunch is the card until it is marked Delivered or Not delivered (also Unconfirmed after 23:30); then the next service day; with no lunch today because of a skip or pause, the next lunch shows with a "Today: skipped / paused" line. It was **not** implemented (the card always showed tomorrow), so `HomeView::build` now does it (`DayMeals::title` says "Today's lunch"; `hero.php` and `dialogs.php`; 5 new tests, 684 in all). Staging only; production still has the old behaviour until the next production deploy (together with the Dashboard "paid orders today" fix).
- **UAT data re-run (22 Dec ~01:05 IST):** deployed over SSH (608 files, md5-identical), `wp pz uat-data --refresh`. Today: `uat_customer` Pending, Meera Delivered, Anand Not delivered (with the follow-up note), Bala skipped; yesterday Meera and Bala Unconfirmed.
- **Staging "Coming soon" report (22 Dec ~01:00 IST), read-only:** `blog_public` 0, `wpcom_public_coming_soon` 1, `launch-status` launched, `woocommerce_coming_soon` yes, `woocommerce_store_pages_only` no, `woocommerce_private_link` yes. Nothing in our code writes these options and none of tonight's runs touched them; the Edge Cache is enabled (logged-out pages are cached up to 60 seconds).

### Timezone check (23 Dec 2026)

Owner instruction: check staging and production read-only, set staging to Asia/Kolkata if wrong, tell the owner before changing production or code; add a rule about secret option values; deploy.

- Both sites, 18:10 IST: `timezone_string` Asia/Kolkata, `wp_date()` and `current_time('mysql')` equal real IST; PHP and server default UTC (normal, left alone). Next lock 20:00, summary 20:05, close 23:30 IST. Cut-off computed as 23 Dec 20:00 +05:30, countdown seconds right. No setting needed changing.
- Code read for `date()` / `time()` / `strtotime()` and browser-side date JS: customer, kitchen and `/manage` pages and the emails use IST. The countdown counts down from seconds sent by the server, so the visitor's timezone doesn't matter.
- One bug found: the hidden wp-admin Menus screen (`includes/Admin/MenusPage.php`) showed the drafts job's "last run" 5 h 30 min late (`/manage/menu` was right). **Owner decision (23 Dec):** fix it, then deploy to staging and production.
- Seen: production's 20:00 lock ran at 20:09 on 22 Dec (no outside pinger yet; the cron-job.org item under Phase 2 is still open).
- `CLAUDE.md`: never print option values that can hold secrets; list option names only.
- [x] Deployed `9e6f384` (608 files, all identical by md5; `git archive` → `tar -x --no-overwrite-dir`; 684 tests): staging 18:15 IST, production 18:17 IST. Production backup first: `/home/152409503/backups/pre-timezone-fix-20261223.sql` (4.9 MB, chmod 600). Store open unchanged (production off, staging on). This also brought the 22 Dec Dashboard today's-lunch rule and the "paid orders today" fix to production. Home, Plans, Contact and Sign in answer 200; no new PHP error lines. Signed-in pages were not opened in a browser.
- Seen: production `blog_public` reads 1 (public), though the 17 Dec decision was Private until go-live. Reported, not changed.

## Phase 9: QA, security, performance
## Phase 10: Go-live
