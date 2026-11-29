# Phase 2 prompt — Deployment setup on WordPress.com Commerce

Phase 2: Deployment setup. Read CLAUDE.md, PHASES.md and the Phase 2 section of docs/build-plan.md first. The hosting plan changed: production is NOT Hostinger. Record this in PHASES.md and CLAUDE.md, and update docs/build-plan.md Phase 2 to match.

## Facts

- **Production:** a WordPress.com site on the **Commerce** plan, primary domain **https://pazhamei.com**. The site was created as "cultshion", and its old address cultshion.com now redirects to pazhamei.com.
- **SSH:** `ssh cultshion.wordpress.com@ssh.wp.com`. The key is already set up on this laptop, and WP-CLI is preinstalled on the server.
- **Staging:** a staging site already exists (staging-6adc-cultshion….wpcomstaging.com), copied from the empty site. Leave it alone until step 8, then refresh it from production.
- **Domain:** pazhamei.com is registered at Hostinger and connected to WordPress.com. Its DNS records are edited at Hostinger by the owner.
- **GitHub:** the repo is keerthanak-evee/pazhamei, private. Its root is wp-content.

## Working mode

- Work through the steps in order.
- At each step marked **OWNER**, stop and give me exact click-by-click instructions, then wait for "done".
- At each step marked **CHECKPOINT**, show me what you found and wait for "OK".
- Never ask me to paste a password, private key or API key into this chat.
- Never run `wp pz seed`, `wp db reset`, `wp db import` or any destructive command on the server without a CHECKPOINT first.

## Steps

### 1. Inspect production (CHECKPOINT)

Over SSH, list what's on the site:
- WordPress version and PHP version
- active plugins and theme
- pages, posts, products and users
- the output of `wp_get_environment_type()`
- whether DISABLE_WP_CRON is set
- which wp-config constants can be changed on WordPress.com

If the site has any real content that isn't WordPress.com's defaults, **STOP**. It may be someone else's site.

Also confirm that a WordPress.com backup (Jetpack/VaultPress) exists before we change anything.

### 2. Plan the migration (CHECKPOINT)

**Don't import the local database.** That would overwrite WordPress.com's own settings (Jetpack, wpcomsh, users, site URL) and copy test data. Build production from code instead:

1. Install the same third-party plugins (WooCommerce, Razorpay for WooCommerce, Create Block Theme). FluentSMTP is only needed if step 6 shows WordPress.com mail isn't enough.
2. Deploy our theme and plugin (the first deploy can go over SSH; GitHub deployments take over in step 7). Activate them, and let the plugin's version check create all the tables.
   - First, check the site's table prefix (`wp db prefix`). WordPress.com may not use `wp_`.
   - Confirm every query, dbDelta schema and test uses `$wpdb->prefix . 'pz_…'`, never a hard-coded `wp_pz_`. Grep the code and fix any hard-coded prefix before deploying.
   - The docs can keep saying `wp_pz_*` as shorthand.
3. Run `wp pz install-pages`. It creates the pages, menus, templates, plan products and the allergen list, with no test data.
4. Copy across only what lives in the local database and isn't recreated by code. Export each from local, and import it on production by targeted commands (never a full database import):
   - the Site Editor edits (footer template part, navigation menus, including my "About Us" menu changes)
   - the Media Library photos the pages use
   - the Plans & Prices values
   - the WooCommerce settings
   - the pz_settings values
5. Show me the full list of what will be copied, what's recreated by code, and what's deliberately left behind: test users, orders, enquiries, sample meals, demo customers, fake time, the WooCommerce preview link, the local Test Pay gateway.

### 3. Run the migration

Then check every storefront page over https:
- design, images and animations load
- the enquiry form saves
- the sign-in and register pages work
- there are 0 PHP errors in the server log

Make sure:
- `wp_get_environment_type()` returns "production" on production
- seed, fake time, simulate-order and Test Pay are all inert there
- "Discourage search engines" stays on until launch

Coming soon and visibility:
- **WordPress.com site visibility:** check whether the site is still in WordPress.com's own "Coming soon / not launched" mode. Explain it to me (CHECKPOINT).
- **Razorpay's reviewers must be able to see the storefront and policy pages** before KYC (step 10). The target is: the storefront pages are public, and only the shop pages are hidden, using WooCommerce "Coming soon" in **store pages only** mode (cart, checkout, products) until go-live.
- **Testing as a visitor:** test the logged-out pages through the preview/share link, or switch Coming soon off briefly during the check and straight back on. Tell me when you do.

### 4. Scheduled jobs (CHECKPOINT)

Find out how WordPress.com runs WP-Cron and Action Scheduler: whether jobs run without site visits, and how often.
1. Schedule a harmless test action a few minutes ahead, with no visits, and confirm it runs on time.
2. WordPress.com's own system cron may only run every several minutes, which could delay the 20:00 lock and 20:05 summary.
   - Measure the real interval.
   - Unless it's reliably 5 minutes or less, set up an external pinger such as cron-job.org that calls https://pazhamei.com/wp-cron.php every 5 minutes. **OWNER** creates the free account; you give the exact settings.
   - Customers' cutoff is still enforced by the clock in skip/pause/resume, so a late job delays only order generation and the summary, never the cutoff.
3. Confirm the 20:00 lock, the 23:30 close day, the 00:10 pack status and the reminder jobs are all scheduled in IST.
4. Confirm the Settings screen shows their last run.

### 5. Caching and client IP

- **Caching:** check WordPress.com's edge cache. Signed-in users must never get cached pages. These are never cached: /account/*, /kitchen/*, /manage/*, /sign-in/*, cart, checkout and REST calls.
  - Verify with response headers.
  - If needed, send no-cache headers from our plugin for those routes.
- **Client IP:** check which header carries the real visitor IP on WordPress.com. Update ClientIp only with a header visitors can't fake.
- Explain what you found for both.

### 6. Email

WordPress.com sends site email itself, which is why its domain diagnostics asked for SPF and DKIM records.

1. **OWNER:** update the DNS at Hostinger. Give me the exact records:
   - one SPF TXT record including both Hostinger mail and WordPress.com (`_spf.wpcloud.com`). Edit the existing SPF; never add a second one.
   - two DKIM CNAME records: wpcloud1._domainkey and wpcloud2._domainkey.
2. Set the site's From address. **OWNER** decides which email the site uses (support@pazhamei.in, care@… or another). Then use that one address everywhere: footer, About Us, emails and policies. Fix the footer mismatch between the text and the link.
3. Send a test enquiry, and confirm the admin email arrives and isn't marked as spam.
4. FluentSMTP: keep it inactive on production unless WordPress.com mail fails.

### 7. GitHub deployments

1. **OWNER:** connect GitHub in the site's **Deployments** tab (I authorise WordPress.com for Developers).
2. Production deploys from the **main** branch. Deploy **only** themes/pazhamei-theme and plugins/pazhamei-core. Never deploy docs/, design/, tests/, .claude/ or dev dependencies.
   - Use WordPress.com's advanced deployment with a GitHub workflow that builds a clean artifact of just those two folders, if needed.
   - Production deploys manually or on merge, whichever WordPress.com offers. Staging deploys automatically.
3. After each deploy, the plugin's version check runs (upgrading tables when needed) and caches are cleared.
4. Prove it works: make a tiny harmless change on a branch, merge it to main, and confirm it appears on production.

### 8. Staging (UAT)

1. A staging site **already exists** (staging-6adc-cultshion….wpcomstaging.com), created from the empty site earlier. Don't delete it. Instead:
   - **OWNER:** refresh staging from the now-ready production site, using WordPress.com's sync of production → staging.
   - **OWNER:** on the staging site's Settings → SFTP/SSH, create its credentials, turn on SSH, and attach the existing KK-Claude key. Staging has its own SSH username; get it from that page.
   - Before syncing, check staging has nothing worth keeping (it should be empty).
2. Then on staging:
   - check the environment type with `wp eval 'echo wp_get_environment_type();'`.
     - wp-config.php is managed by WordPress.com, so don't edit it.
     - wp_get_environment_type() has no filter in WordPress core. If it returns "production" on staging, add our own helper, Pazhamei\Env::type(). It returns wp_get_environment_type(), except that a site whose host ends in .wpcomstaging.com counts as "staging".
     - Use that helper everywhere our code checks the environment: email guard, Test Pay, seed, fake time, simulate-order. Add a test.
     - Safety defaults: if the type can't be determined, the email guard treats it as non-production (redirects emails), and the test tools treat it as production (stay disabled).
   - the email guard redirects every customer email to the owner
   - "Discourage search engines" is on
   - Razorpay is in test mode (**OWNER** enters the test keys in WooCommerce → Payments directly, never in chat)
   - the scheduled jobs that email customers stay safe because of the guard
3. Connect the **uat** branch (create it from main) to staging with automatic deploys. Prove a push to uat appears on staging.
4. Add these rules to CLAUDE.md:
   - Never sync staging's database to production after launch.
   - Data only ever goes production → staging.
   - Code only goes through GitHub.

### 9. Backups

Confirm WordPress.com Commerce's real-time backups are on for production, and how a restore works. Restore one backup to staging to prove it. UpdraftPlus isn't needed unless backups are missing.

### 10. Razorpay KYC readiness

List every [EDIT] and DRAFT item on the live site that must be finished before applying for Razorpay KYC: About Us contact details, the four policies, prices, delivery areas. Razorpay's reviewers also need a test login, so plan a customer test account on production for them; **OWNER** creates its password.

## Finish

1. Update CLAUDE.md with the WordPress.com facts (SSH, deploy flow, cron, caching, environment types, the never-sync rule) and update PHASES.md.
2. List what's done and what's left for the owner.
3. Commit each step separately, tag phase-2-done, and push main, uat and the tags.
