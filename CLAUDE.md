# Pazhamei — project rules for Claude

Pazhamei is a cloud kitchen. This repo is the WordPress web app: a storefront, a customer portal, a kitchen portal and an admin portal. Customers buy prepaid lunch packs (Trial, 6-day, 26-day) as Veg, Non-Veg or Mixed, and can skip days or pause.

## Session start

1. Read this file, `docs/PHASES.md`, and the current phase's section of `docs/build-plan.md`.
2. Check that `git status` is clean and that `wp db query "SELECT 1"` works (`wp db check` fails on LocalWP because of the MySQL port). If `wp db query` fails in Git Bash because the mysql path has a space, `wp option get siteurl` is enough to prove the database is up. If the database fails, ask the owner to start the site in LocalWP. Don't change `wp-config.php`.
3. Record every decision the owner makes in `docs/PHASES.md`, under its phase.

## Phases

0 Foundation · 1 Storefront · 2 Deployment setup · 3 Subscription engine · 4 Customer portal · 5 Actions and manual flows · 6 Notifications · 7 Kitchen portal · 8 Admin portal · 9 QA · 10 Go-live

- `docs/build-plan.md` is the plan (the source of truth; there is no PDF).
- `docs/PHASES.md` tracks progress and decisions.

## Environment

- Local site: LocalWP, site name `pazhamei`. Start Claude Code from LocalWP's **Open site shell** so `wp`, `php` and `mysql` work.
- Claude Code's shell is Git Bash. `MSYS_NO_PATHCONV=1` is set globally in the owner's Windows environment, so Git Bash leaves `/...` arguments alone. Never put environment-variable prefixes in front of commands; write plain `wp` commands. If `echo $MSYS_NO_PATHCONV` prints nothing, the shell was started before the variable was set: ask the owner to restart LocalWP and reopen the site shell.
- Avoid $variables, cd prefixes and long command chains in shell commands; use plain, simple commands.
- Claude Code already runs in wp-content. Never prefix commands with cd to the project path; use paths relative to wp-content. Prefer separate simple commands over long && chains.
- This repo's root is the site's `wp-content` folder. Only our own code is tracked (see `.gitignore`).
- WordPress 6.9+, WooCommerce, Razorpay for WooCommerce, FluentSMTP, Create Block Theme.
- Timezone: Asia/Kolkata (IST). Currency: INR. All date logic uses `wp_timezone()`, never server time or UTC.
- **Checking the time (IST).** The 19:45 to 20:15 IST window is checked against real India time every time, before any deploy and again before the first command on a server. On this Windows machine plain `date` already shows IST; never put a `TZ=...` prefix on `date` in Git Bash (it ignores the name and prints UTC, which once made 23:50 IST look like 18:20). Reliable ways: plain `date` locally; `php -r 'echo (new DateTime("now", new DateTimeZone("Asia/Kolkata")))->format("Y-m-d H:i T");'`; on a server `date -u` plus 5:30, or `TZ=Asia/Kolkata date` (Linux servers honour it). A time printed with "GMT" or "UTC" is not IST. Server logs and WP-CLI file times are UTC. Write times in docs as IST only after converting.
- Environments: `local` (LocalWP) → `staging` (UAT: the WordPress.com staging site) → `production` (WordPress.com Commerce plan, https://pazhamei.com). Hosting changed from Hostinger to WordPress.com in Phase 2; Hostinger now only registers the domain and hosts its DNS. Read the type with `wp_get_environment_type()`.

## Servers (WordPress.com, Phase 2)

- Production: https://pazhamei.com, `ssh cultshion.wordpress.com@ssh.wp.com` (WP-CLI on the server). Environment type `production`.
- Staging (UAT): https://staging-6adc-cultshion.wpcomstaging.com, `ssh staging-6adc-cultshion.wordpress.com@ssh.wp.com`. WordPress.com sets `WP_ENVIRONMENT_TYPE=staging` there.
- `wp-config.php` is managed by WordPress.com: never edit it, and never print it (`wp config list` shows secrets).
- Never print option values that can hold secrets (keys, tokens, passwords, salts), including `jetpack_private_options` and the Razorpay settings (`woocommerce_razorpay_settings`): list option names only. So no `wp option list` with values and no `wp option get` on such an option, locally or on a server.
- Until GitHub deployments are set up (Phase 2 step 7), code goes to a server only as `git archive` of committed code (theme and plugin; no tests, Composer files or `phpunit.xml.dist`) streamed over SSH into `/srv/htdocs/wp-content`. Use `git -c core.autocrlf=false archive` (LF endings) and `tar -x --no-overwrite-dir`.
- GitHub deployments (Phase 2 step 7): `.github/workflows/wpcom.yml` runs the tests, then builds the `wpcom` artifact of only the theme and plugin. Branch `main` → production (manual deploys), branch `uat` → staging (automatic). Destination `/wp-content`.
- **WordPress.com deploys never delete files** (they merge into `/wp-content`). When a file is deleted or renamed in the theme or plugin, Claude removes the old file from staging and production by hand over SSH after the deploy, and says so in the commit or PHASES.md.
- Never run `wp pz seed`, `wp db reset`, `wp db import` or any other destructive or dev command on a server without a CHECKPOINT with the owner. Prove dev tools are inert by reading their guard, not by running them.
- Data only goes production → staging (WordPress.com "Pull from production"). Never sync staging to production after launch.
- **After every production → staging refresh**, on staging: run `wp eval 'Pazhamei\Install\Roles::install();'` (the sync does not copy roles or capabilities), turn "Store open" on, set `woocommerce_store_pages_only` to `no` and `woocommerce_private_link` to `yes`, then check the email guard.
- On WordPress.com, WooCommerce's Coming soon is driven by the site's visibility setting in the WordPress.com dashboard; WP-CLI can't change it.

## What lives where

- `themes/pazhamei-theme/` — block theme, design only: `theme.json`, templates, template parts (`parts/header.html`, `parts/footer.html`), patterns. No business logic.
- `plugins/pazhamei-core/` — all logic, organised in modules:
  - `includes/Install/` — tables, page installer, roles
  - `includes/Domain/` — rules
  - `includes/Services/` — actions
  - `includes/Repositories/` — the only place SQL lives
  - `includes/Rest/` — `/wp-json/pz/v1`
  - `includes/Cron/` — scheduled jobs
  - `includes/Woo/` — WooCommerce hooks
  - `includes/Access/` — portal guard and capabilities
  - `includes/Emails/` — email classes
  - `includes/Manage/` — admin portal (/manage) helpers: left pane items, action forms (screens are `pz/manage-*` blocks; actions go through `Services/ManageActions` and `Rest/ManageController`)
  - `includes/Admin/` — wp-admin screens
  - `includes/Storefront/` — storefront extras: Enquire popup, WhatsApp button, share tags, settings-driven text, icons
  - `includes/Cli/` — `wp pz` commands
  - `blocks/` — one folder per `pz/*` block
  - `tests/` — PHPUnit tests
- `design/` — reference prototypes (HTML/CSS/JS from any tool). Tracked, never deployed. Convert them into `theme.json` settings, block patterns and `pz/*` blocks. Never copy raw prototype files or stylesheets into the theme or plugin.
- `docs/DATA-MODEL.md` — table reference. Update it in the same commit as any table change.
- `docs/prompts/` — the prompt used to start each phase.

## Portals, URLs and roles

| Portal | URL prefix | Roles allowed | Landing after sign-in |
|---|---|---|---|
| Storefront | top-level pages | everyone | — |
| Customer | `/account/...` | `customer` | `/account/dashboard` |
| Kitchen | `/kitchen/...` | `pz_kitchen`, `pz_admin`, `administrator` | `/kitchen` |
| Admin | `/manage/...` | `pz_admin`, `administrator` | `/manage` |

- Never use the slugs `/login` or `/admin`. WordPress redirects them to `wp-login.php` and `wp-admin`. Use `/sign-in` and `/manage`. Never use a slug that is a WooCommerce account endpoint (`orders`, `downloads`, `edit-address`, `payment-methods`, `lost-password`): WooCommerce adds those to every page and the page 404s (the admin Orders page is `/manage/order-list`).
- Each page stores its portal in the post meta `_pz_portal` (`storefront`, `customer`, `kitchen`, `admin`).
- The portal guard (`includes/Access`) checks every request.
- Every REST route must check both a capability and a nonce. The page guard alone is never enough.
- Custom capabilities (all prefixed `pz_`):
  - Customers: `pz_customer`
  - Kitchen: `pz_view_kitchen`, `pz_mark_delivery`
  - Admin: all `pz_*` capabilities, including `pz_manage_menu`, `pz_manage_customers`, `pz_manage_subscriptions`, `pz_view_reports`, `pz_manage_users`, `pz_manage_settings`
- Only `administrator` may open `wp-admin`. Hide the admin bar for everyone else.
- In V1 the owner is the only admin, as `administrator`. `pz_admin` staff accounts are created only after the `/manage` portal exists (Phase 8).

## Header, footer and pages

- One header and one footer for the whole site: the template parts `parts/header.html` and `parts/footer.html`, used by every template.
- Template parts use a plain `div`; the templates add the `header`/`footer` wrapper (`tagName` on the template-part block).
- The header contains the `pz/portal-nav` block. It renders the Navigation menu for the current page's portal. There are four menus: Storefront, Customer, Kitchen, Admin.
- Menus are `wp_navigation` posts, rendered by `pz/portal-nav` through a `core/navigation` block with `ref`. Never create classic `nav_menu` menus.
- Fonts and other assets are self-hosted in the theme. No Google Fonts or other external CDNs.
- Every page is a normal WordPress page, editable in the block editor. Pages are built from core blocks plus `pz/*` blocks. Never hard-code page HTML into PHP templates.
- Pages are created only through `wp pz install-pages`. The installer creates missing pages and never overwrites a page that already exists. Its only changes to existing pages: it sets a missing author (the first administrator); it refreshes starter content that nobody has edited (fingerprint in `_pz_starter_hash`), together with that page's template; and it renames or retires pages that moved, pointing old links at the new address (`Install/MovedPagesMigration`). Pages holding the owner's text (About Us, FAQ and the four policies, meta `_pz_owner_text`) are never touched by the installer; put new owner text on them with `wp pz owner-text <path> --apply` (never `wp post update <id> <file>`, which strips backslash escapes).
- Home, Plans, About Us, Contact and FAQ are built from theme patterns (`patterns/home-*.php`, `patterns/page-*.php`). Plans, About Us, Contact and FAQ use the `page-landing` template (full width, no title: each page's first section has the H1). After adding or removing a pattern file, bump the theme version in `style.css`, or WordPress keeps its cached pattern list.
- Storefront pages: `/` (Home), `/plans`, `/about-us` ("Our story": the owner's story only), `/contact`, `/faq`, `/sign-in` and the four policy pages. The Storefront menu is Home, The menu (`/plans/#menu`), Lunch plans, Our story, Contact (the prototype's menu). The header shows one "Sign in" button to visitors; signed-in users get their account link instead.
- `/sign-in` is one page with three tabs, each a plain link: `?view=login` (default), `?view=register` and `?view=reset` (`Domain/AuthView`, `pz/auth-tabs`). A maroon welcome panel and a white card, both editable core blocks; blocks with the class `pz-auth__only-<view>` (one dash: no `--` in block attributes) show only on that tab (the plugin leaves the others out of the page). On phones the panel is a short banner above the card.
- The full enquiry form (`pz/enquiry-form`) lives on `/contact/#contact`, with the contact details (all from Settings). Plan-card Enquire buttons link to `/contact/?plan=<plan>#contact` and "Talk to the kitchen" buttons to `/contact/#contact`; on every other storefront page these links open the Enquire popup (`Storefront/EnquiryPopup`: the same form with `variant: popup`, same handler, honeypot, rate limit and table) with the plan pre-selected. A plain `/contact/` link (the menu) opens the page. Without JavaScript they still go to the Contact form. `?enquire=trial|6-day|26-day` on any storefront page opens the popup on load.
- Contact details and the delivery window come only from Pazhamei → Settings (`Settings::site()`, `Domain/SiteInfo`). In content, write them as `<span data-pz="delivery_window|support_hours|cutoff_time|grievance_name|grievance_designation">…</span>` or `<a data-pz="support_email|phone|whatsapp|maps_url|instagram_url|facebook_url|grievance_email" …>`; `Storefront/SiteText` fills them in and removes links whose setting is empty. Words that only make sense with a value go in `<span data-pz-if="<setting>">…</span>`, and a whole block in the class `pz-if-<setting>` (also `pz-if-grievance`, `pz-if-social`); both are left out while the setting is empty. Never type the phone, email, cut-off time or delivery time into a page or pattern. Optional details (phone, WhatsApp, support hours, FSSAI, Instagram, Facebook, Google Maps link, grievance officer, served pincodes) are hidden while empty. Never publish the kitchen's street address or map; only its area (Porur) and the registered office (PAZHAMEI PRIVATE LIMITED, Anna Nagar).
- Old addresses redirect permanently (301, `Access/MovedPages`): `/about-contact` → `/about-us/`, `/enquire` → `/contact/#contact` and `/about-us/?plan=…` → `/contact/?plan=…#contact`, keeping any `?plan=`, and `/register` → `/sign-in/?view=register`. A bare `/about-us/#contact` is sent to `/contact/` by a small script. Never reuse those slugs.

## WooCommerce pages

- The My Account page is `/sign-in`. `/my-account` redirects to `/sign-in`.
- Logged-in users opening `/sign-in` itself go to their role's landing page; endpoints under `/sign-in/` keep working.
- Shop, product and category pages go to `/plans`. The cart goes to `/checkout`; an empty cart goes to `/plans`.
- The order-received page shows a "Go to my dashboard" button, with no automatic redirect.
- Store visibility: production is Public, with Store open off.

## Business rules (do not change without the owner's approval)

1. Service days are Monday to Saturday. Sunday is always off. Admin-declared holidays (`wp_pz_holidays`) are also off.
2. A plan is a pack of meals: Trial = 1, 6-day = 6, 26-day = 26. The meal type (VEG, NONVEG, MIXED) is fixed at purchase; only the admin can change it later (unlocked days only).
3. **Cutoff:** a change for date D is allowed until 20:00 IST on the calendar day before D. After that, D is locked. The 20:00 time comes from the `pz_settings` option. Monday follows the same rule: its cutoff is Sunday 20:00.
4. **Start date:** the customer picks it at checkout. It must be an unlocked service day within 30 days.
5. **One delivery per customer per day (owner, 21 Dec 2026):** one order has one plan length and 1–5 lunches (admin setting `max_lunches_per_order`), of any mix of types, all starting together and delivered together. Each order line is a pack (one meal type, `quantity` lunches a day); `wp_pz_schedule` has `UNIQUE (subscription_id, service_date)`. Orders never overlap: a renewal starts after the current plans end. Skip, pause, holidays and delivered/failed apply to the customer's whole day.
6. **Skip:** allowed on an unlocked scheduled day, and can be undone until the cutoff. The meal moves to the end of the plan. No limit on skips per pack.
7. **Pause:** from an unlocked date, either until a chosen date (the last paused day) or until Resume. No time limit and no auto-resume: an open-ended pause lasts until the customer or admin resumes. Paused days move to the end of the plan.
8. **End date:** always the date of the pack's last scheduled meal. It is recalculated only by `reflow()`.
9. **Renewal:** buying while a pack is active creates a `queued` pack. It starts on the next service day after the current pack ends. If the current pack is on an open-ended pause, the queued pack has no dates and waits until the customer resumes. A renewal may use a different meal type.
10. **Trial:** sold only when the admin switch (`trial_enabled`) is on, at the admin-set `trial_price` (can be 0), with no approval step, and once per customer. Checked by account; by mobile number, compared on its last 10 digits only, so +91 or a leading 0 makes no difference; and by address, compared on pincode plus house or flat number with punctuation and filler words ("no", "flat", "door") removed.
11. **Daily orders:** created only by the 20:00 lock job, for the next day, from locked schedule rows. The job must be safe to rerun.
12. **Reflow:** skip, pause, resume, holidays, renewals, cancellations and admin changes never edit dates directly. They record the change, then call `reflow()` for that customer inside a transaction.
13. **Cancel:** cancelling a pack (admin action, or a WooCommerce refund or cancellation) only removes its unlocked days, sets the status and logs it. Refunds are handled offline by the owner; the plugin never calculates a refund.
14. **Failed delivery:** a locked day can be marked `failed`. There is no automatic credit; the admin's "Credit meal" action adds one meal to the pack and reflows.
15. **Closing the day:** with the setting `auto_mark_delivered` on (default), locked days not marked failed by 23:30 count as delivered. With it off, they stay locked until someone marks them.
16. **Checkout needs a signed-in, verified customer.** Guest checkout and "create an account at checkout" stay off. Anonymous visitors see no prices anywhere: pages, feeds, WC REST and the Store API (`/wc/store` answers 401 to anonymous requests only; customers, kitchen, `pz_admin` and administrators are never blocked).
17. **Sign up with email verification:** the Register tab, `/sign-in/?view=register` (name, email, mobile, pincode, password, confirm password and a required "I accept the terms and privacy policy" tick, checked on the server too; honeypot and rate limit; WordPress core password handling). Reset (`?view=reset`) uses WooCommerce's reset flow and gives the same reply whether or not the email has an account. A new account is unverified (`_pz_email_verified` = 0) until it opens its confirmation link: signed, single use, valid 24 hours, sent through our email classes and the sent log. Unverified accounts can't sign in or check out and are offered "Resend link". Accounts made before this rule (no flag) count as verified. When "Served pincodes" is set, sign-up and checkout refuse other pincodes; while it is empty nothing is blocked and the pincode checker is hidden.
18. **Enquire popup:** every Enquire button opens the popup on the same page (see "Header, footer and pages"); the Contact page keeps its own form.
19. **One domain, one email:** the only domain is pazhamei.com and the support address is the "Support email" setting (default support@pazhamei.com), also the site's email From and Reply-To. Never use pazhamei.in or pazhameifuelmeals.in.

## Coding conventions

- Prefix everything `pz_` (functions, options, meta, tables `wp_pz_*`, hooks) or namespace `Pazhamei\`.
- SQL only in `includes/Repositories/`, always with `$wpdb->prepare()`.
- Escape all output (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`). Sanitise all input.
- Never edit WordPress core, WooCommerce or other plugins. Use hooks and filters.
- WooCommerce HPOS is on. Use `wc_get_order()`, `wc_get_orders()`, `$order->get_meta()`, and `$order->update_meta_data()` + `$order->save()`. Never use `get_post_meta()`, `WP_Query` or direct SQL on orders. Keep the HPOS compatibility declaration.
- Any meta edited in the block editor is registered with `register_post_meta` (`show_in_rest`, `auth_callback`).
- Display money as ₹ with Indian digit grouping (₹1,23,456) and dates like "26 Nov 2026". Store dates as `Y-m-d` in IST.
- Blocks use `block.json`, `render.php`, and the Interactivity API for anything that updates without a reload.
- Keep files small and readable. The owner is a Mendix developer learning PHP, so prefer clear code over clever code, and add a short comment above each class explaining what it is for.
- Bump the plugin version constant whenever the schema changes. The installer upgrades tables with `dbDelta` when the stored version is older.

## Testing

- Every business rule needs a PHPUnit test. Run the tests before every commit.
- Get the current time from `Pazhamei\Clock::now()`. To fake it for time-based rules, run `wp pz time 2026-11-29 20:01` (stored in the option `pz_fake_now`, lasts across commands; `wp pz time --clear` to stop), or define `PZ_FAKE_NOW` (`Y-m-d H:i:s`) in the local `wp-config.php`, which wins over the option.
- `wp pz seed`, `wp pz time`, the other local test helpers and any fake time work only when the environment type is `local`; they refuse or are ignored (with a warning) on staging and production.
- `wp pz uat-data` (UAT test data: accounts, orders, history, kitchen day, enquiries, tickets, coupons, areas, published menus) runs only on `staging` and `local`, never on production. Make a database backup first, run `--dry-run`, then run it; `--remove` deletes exactly what it made (tags: user, order and coupon meta `_pz_uat`, enquiry source `uat-data`, pincodes 6009xx, option `pz_uat_data`) and keeps `uat_customer`, `uat_kitchen` and `uat_admin`.
- Engine tests run on in-memory stores (`tests/Fakes`) that enforce the same UNIQUE keys as MySQL. Test the real database through the `wp pz` commands (`wp pz schedule <user>`, `wp pz simulate-order`, `wp pz run-lock`).
- After building a page or flow, open it in the browser and check it as the right test user.

## Workflow for each phase

1. Do the session-start steps.
2. Propose a plan, and wait for approval before writing code.
3. Build, run the tests, and check in the browser.
4. Summarise what changed and how to test it, then commit (see Git).

## Git

- One commit per logical change, with a clear message.
- Update `docs/CHANGELOG.md` in every session before committing: newest first, the date, what changed in plain words (what a visitor, customer, kitchen or admin would notice), where it is live (local / staging / production) and the commits. When something reaches staging or production later, update that entry's "Live" line.
- At the end of each phase, tag `phase-N-done` and push `main` and the tags.
- Never force-push, and never rewrite pushed history.

## Never

- Never commit secrets: no API keys, Razorpay keys or passwords. They belong in `wp-config.php` on each server.
- Never print or commit real customer data.
- Never edit code directly on UAT or production. Code only arrives through Git deploys.
- Never use WordPress.com's staging → production sync (or any "push staging to live") after launch. Code moves up through GitHub; data only moves down (production → staging).
- Never weaken a business rule to make a test pass. Ask the owner.
- Never run `wp pz seed` or `wp search-replace` on staging or production, including through `ssh`.
- Never run `wp pz uat-data` on production.
- Never force-push (`--force`, `-f`, `--force-with-lease` or a `+` refspec), to any remote or branch.
