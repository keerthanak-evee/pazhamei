# Pazhamei change log

Newest first. Each entry says what changed in plain words (what a visitor, customer,
kitchen or admin would notice), where it is live, and the commits.

**Where it is live:** `local` (LocalWP only), `staging` (https://staging-6adc-cultshion.wpcomstaging.com),
`production` (https://pazhamei.com). When something reaches staging or production later,
update that entry's line here.

Rule (CLAUDE.md): update this file in every session, before committing.

---

## 23 Dec 2026: Timezone check

**Live:** local, staging and production.

- Staging and production both run on Asia/Kolkata (IST); dates, the 8 pm cut-off, the countdown and the scheduled jobs are right.
- **Admin:** the old wp-admin Menus screen showed the menu drafts' "last run" 5 h 30 min late; it now shows the right time.
- Production also gets the two 22 Dec changes below (Dashboard today's lunch, "paid orders today").
- Project rule added: never print settings that can hold passwords or keys.
- Recorded the owner's decision of 17 Dec: production stays public, with Store open off (notes only; nothing changed on the sites).

---

## 22 Dec 2026 (01:15 IST): Dashboard shows today's lunch until it is marked

**Live:** local, staging (22 Dec ~01:10 IST, plugin 0.16.0) and production (23 Dec).

- **Customer Dashboard:** the green card now shows **Today's lunch** while today's lunch is still pending (the kitchen has not marked it Delivered or Not delivered; it says "Locked — on its way" after the cut-off). Once it is marked, the card shows the next service day as before. When there is no lunch today because you skipped or paused it, the next lunch shows with a small "Today: skipped" or "Today: paused" line. Before this, the card always showed tomorrow's lunch and never today's. Today's lunch has its own "View meals" popup.
- **UAT data on staging** re-run: `uat_customer`'s today is Pending (so Today's lunch shows), UAT Meera is Delivered, UAT Anand is Not delivered, and UAT Bala skipped today ("Today: skipped"). The follow-up note for today is on Anand.

---

## 22 Dec 2026 (00:30 IST): UAT test data on staging, `wp pz uat-data`

**Live:** staging (the command refuses to run on production; its code and the "paid orders today" fix reached production on 23 Dec). Screenshots: `design/compare/uat-data-staging/`.

- **New command** `wp pz uat-data` (staging and local only): makes ten test customers, the kitchen's day, orders, enquiries, support tickets, coupons, delivery areas and published menus, so every screen shows realistic data. `--dry-run` describes it, `--remove` deletes exactly it, `--refresh` does both. Everything is tagged, a second run changes nothing, and no email is sent.
- **Accounts:** `uat_customer`, `uat_kitchen` and new `uat_admin` (role `pz_admin`), plus eight UAT customers and one unverified sign-up. Passwords are random and unseen; the owner sets them in wp-admin.
- **Fix found by it:** the admin Dashboard's "paid orders today" counted WooCommerce's automatic refund record (a negative amount). It now counts real orders only. This fix is not on production yet.

---

## 21 Dec 2026 (evening): admin portal approved, old Pazhamei screens leave the wp-admin menu

**Live:** local and production (21 Dec ~23:50 IST, code at `d8978ce`, plugin 0.16.0, theme 0.20.0; Store open still off, site visibility unchanged). Staging got this menu change over SSH at ~23:55 IST (the `uat` push does not deploy).

- The whole `/manage` admin portal is approved. In wp-admin the **Pazhamei** menu now has only **Exports** (the fallback for CSV reports until Reports is built). Enquiries, Plans and Prices, Subscriptions, Create a pack, Holidays, Delivery areas, Deliveries, Settings, Menus, Weekly menu, Replace a meal, Support and the Meals list are no longer in the menu; they are still reachable by address as a fallback (for example `wp-admin/admin.php?page=pazhamei`).

---
## 21 Dec 2026 (night 6): admin portal /manage, step 4 (Enquiries, Support, Settings)

**Live:** local, staging (21 Dec ~23:45 IST) and production (21 Dec ~23:50 IST), plugin 0.16.0, theme 0.20.0. Steps 1 to 4 of the admin portal went to staging together. Screenshots: `design/compare/admin-portal-step4/`.

- **Enquiries** (`/manage/enquiries`): the storefront enquiries as cards (works on a phone): plan, pincode, message, tap-to-call, status (new, contacted, converted, closed) with filter counts, notes, search and paging, and a CSV export (5 exports an hour for all exports together).
- **Support** (`/manage/support`): tickets by status (open ones are waiting for a reply), the thread, a reply box with "Send and close" (the customer is emailed as before) and a manual status change.
- **Settings** (`/manage/settings`): Operations (cut-off time, Store open, Auto-mark delivered, reminder numbers, the overnight jobs' last runs), Contact (phone, WhatsApp number and message, support email and hours, delivery window, social links, FSSAI, grievance officer, Google Maps link), Sharing and story (link-preview description and image, Kitchen story), Holidays (preview the impact, add, remove) and Pages (links to edit the site's pages, administrators only). Each tab saves only its own settings.
- The Dashboard links to new enquiries and counts the support tickets waiting.
- Every change is in the change log. **Later:** Staff, Reports and the Email log (the wp-admin Exports screen stays as the fallback for CSV reports).

---
## 21 Dec 2026 (night 5): admin portal /manage, step 3 (Menus)

**Live:** local only (plugin 0.15.0, theme 0.19.0). Screenshots: `design/compare/admin-portal-step3/`. Not deployed.

- **Plan names:** changing a plan name in `/manage/plans` now also renames the WooCommerce plan product and its variations, so new carts, checkout, emails and receipts use the new name; past orders keep theirs.
- **Menus** (`/manage/menu`, four tabs): **Dated menus** (this week and the next three: generate drafts, review, publish or unpublish a day or a whole week, edit a day with its five dishes and Lunch photo, latest changes); **Rotation** (weeks in the rotation, which date starts week 1, Menu PDF, Serving sizes text, and the rotation for each week: 6 days x 3 meal types x 5 plate slots with the day's Lunch photo, copy week); **Dishes** (library with name, slot, meal types, calories and macros, allergens, photo, Unavailable; add and edit); **Replace a meal** (swap an unavailable dish on future menus).
- **Gaps are highlighted** at the top and in the lists: dishes with no allergens or no calories (111 of 125 today), and dated menus in the next two weeks whose photo is still a placeholder (18).
- Photos and the Menu PDF are uploaded straight from `/manage` (images up to 8 MB, JPG, PNG or WebP; PDF).
- `/manage/meals` goes to the Dishes tab (301). Every change is in the change log.

---
## 21 Dec 2026 (night 4): admin portal /manage, step 2 (Deliveries, Orders, Plans, Coupons, Delivery areas)

**Live:** local only (plugin 0.14.0, theme 0.18.0). Screenshots: `design/compare/admin-portal-step2/`. Not deployed.

- **Deliveries** (`/manage/deliveries`): the kitchen's list for any date (Delivered, Not delivered, Pending, Unconfirmed), area and status filters, "Needs follow-up" for the last 7 days, and your own **follow-up note** for each customer-day. An Allergies tab shows the day's allergy list. Works on a phone (one card per customer). Marking deliveries stays with the kitchen.
- **Orders** (`/manage/order-list`): every WooCommerce order read only: plan, lunches a day, start date, coupon, delivery charge, total, payment status, Razorpay reference, printable receipt; filters by date, status and plan. "Open in WooCommerce" for the owner. (The address is `order-list` because WooCommerce reserves `orders`.)
- **Plans** (`/manage/plans`): prices per meal type, plan names and short texts (new: editable; a changed name also renames the WooCommerce plan product, so new carts, emails and receipts use it; past orders keep theirs), what is included, trial switch, most lunches a day, latest start date. Nothing saves unless everything is valid.
- **Coupons** (`/manage/coupons`): create, edit, disable and enable coupons (percent or rupees off the meals, expiry, limits, which plans, times used).
- **Delivery areas** (`/manage/areas`): add, edit, turn off or on, with customers and open packs per pincode; CSV import and export (5 exports an hour).
- Every change above is in the change log (who, when, old and new). New table `wp_pz_delivery_notes`.

---
## 21 Dec 2026 (night 3): admin portal /manage, step 1 (Dashboard, Customers, Packs)

**Live:** local only (plugin 0.13.0, theme 0.17.0). Screenshots: `design/compare/admin-portal-step1/`. Not deployed: waiting for the owner's OK.

- **Admin:** new left pane and three screens for `pz_admin` and the owner. **Dashboard:** alerts (not delivered, pending after 6 pm, unconfirmed last night, failed jobs, failing emails), lunches today and tomorrow by type, delivery progress, jobs, sign-ups, paid orders today, new enquiries, packs ending in 3 days, queued renewals. **Customers:** search by name, email, mobile, pincode or number; a customer page with Overview (contact, address with Landmark, food, allergies, reminders, Mark as verified, Resend link, Allow another trial), Packs and calendar, Orders (read only), Support (read only) and Change log. **Packs:** all packs with filters.
- **Actions for a customer** (every one asks for a reason, saved in the change log): skip or undo a day, pause, resume, credit a day, **add days** (new: adds meals and reflows), change meal type, cancel. They use the same services as the customer's own buttons.
- Customers and kitchen users who open `/manage` go to their own portals; visitors go to sign-in.
- The wp-admin Subscriptions screen stays as a hidden fallback and now calls the same service.
- Failed email sends are remembered (option `pz_mail_failures`, last 50) for the Dashboard alert.
- Page titles: `/manage/` is "Dashboard", `/manage/subscriptions/` is "Packs" (set by hand with `wp post update` on existing pages).

---

## 21 Dec 2026 (night 2): customer Dashboard and left-pane pages redesigned

**Live:** local, staging and production (21 Dec ~20:40 IST, plugin 0.12.0, theme 0.16.4; Store open still off). Screenshots next to the prototype screens: `design/compare/dashboard/`.

- **Customers, Dashboard:** greeting with today's date and delivery area; **tomorrow's lunch** card (or Monday's when tomorrow is Sunday) with one row per meal type (count, main dish, ~kcal per box) from the published dated menu, "View N meals" popup with the five dishes, Skip / Undo skip before the cut-off, "Locked — on its way" after; **My plan** (days left, progress, meals left by type, last delivery, next plan, Manage plan, Pause / Resume); the **cut-off line** with live hours left; **Upcoming lunches** (next 3 service days, Sundays skipped); the **Kitchen story** card. States for no plan, paused and plan-starts-later. A day with no published menu says "Menu coming soon".
- **Left pane** on every customer page: initials, name, email, Dashboard, Profile, Subscriptions, Payments & invoices, Support, Quick access (Lunch calendar). On phones it is one row you scroll sideways.
- **Profile:** four cards (Your details, Delivery address, Food preferences, Email reminders) and the optional **Landmark**, which the kitchen's Deliveries list shows under the area.
- **Subscriptions** (was History, old link redirects 301): My plan, Every delivery, Next pack, history table.
- **Payments & invoices:** orders with amount, status and Razorpay reference; a printable **Receipt** per order (not a tax invoice).
- **Support:** contact details and common questions above the message form and tickets.
- **Lunch calendar:** month view with the chosen day's meals and Skip / Undo.
- **Admin:** Pazhamei → Settings → Kitchen story (title, text, link, picture).
- Left for later (owner): ratings, saved meals / hearts, notification bell.
- **Checkout and Profile** both call address line 2 "Landmark" (hint: Nearby landmark, e.g. Opposite Saravana Stores).
- Commits: `c3701a9`, `617cab2` and the Landmark and phone-overflow fixes after them.

---
## 21 Dec 2026 (late): the real 12-week menu, shown as a rotation

**Live:** local, staging and production (21 Dec ~18:50 IST, code at the latest `main`, plugin 0.11.0, theme 0.15.6).

- **Real menu imported** from the owner's prototype: 4 rotation weeks × Mon–Sat × Veg / Non-Veg / Mixed, five dishes each with calories as written (100 dishes created in Meals), a tray photo per day as the template Lunch photo (72; composites of the prototype's own dish pictures, so the page says "Photos are illustrative" until the owner uploads real ones), and the 12-week PDF as the Menu PDF. Rotation is 4 weeks, week 1 starting Mon 28 Dec 2026. 36 **draft** menus (28 Dec – 9 Jan) wait in Menus; nothing is published.
- **Customers:** `/account/meals` now shows the rotation ("Week 1 of 4" … "Week 4 of 4"), read from the weekly menu template. No dates, no "this week", and it works with no published menus. Dated menus stay for the kitchen, the lock job and (later) the Dashboard.
- **Public /plans:** the three sample tables show Week 1 (dishes and calories), headings Carbs / Protein / Gravy / Vegetables / Fruit / probiotic.
- New `wp pz import-menu --dir=<folder> [--start=<Monday>] [--dry-run]` (safe to rerun; never publishes).

---

## 21 Dec 2026 (night): signed-in Meals page with menu and plans

**Live:** local, staging and production (21 Dec ~18:30 IST, code at `07c8a2b`, plugin 0.11.0, theme 0.15.5). Screenshots: `design/compare/menu-plans/`. No menus are published on staging or production yet, so customers there see "This week's menu is being planned" until the owner publishes some.

- **Customers:** `/account/meals` is now the Lunch menu (Veg / Non-Veg / Mixed tabs, "Week N of M" selector over the published weeks, a tray photo with numbered 1–5 badges, dish names and calories, six day cards, "Week at a glance"), then **Choose your plan** (1, 6 and 26 days with the Veg "from" price and price per lunch; "Trial currently unavailable" + "Ask about trial" when the trial is off or they can't have it) and an "Ask the Porur kitchen" banner. It shows nothing personal: the "Your meal type" mark and the Delivered badges are gone from Meals (the Dashboard calendar already shows Delivered, Skip and Undo).
- **Plans link:** the header's "Plans" goes to `/account/meals/#plans` (smooth scroll). `/account/plans` is retired and redirects there (301); "Buy a plan" style links and the emails' plans link point to the same place.
- **Admin:** a **Lunch photo** per rotation week × weekday × meal type in Weekly menu (copied into drafts when they are generated) and per date in Menus; Settings has **Serving sizes** text and a **Menu PDF**. Both are hidden on the page while empty. Until real photos are uploaded, a sample tray photo (placeholder) is shown.
- Schema 0.11.0: `wp_pz_menus.photo_id`, new `wp_pz_menu_template_photos`.
- **Phone header:** on pages with a core Button block (Meals) the header's account buttons showed on phones and covered the wordmark, because core's button rule outweighed ours. Fixed in `portal-nav/style.css`; the round account button now works on every page.
- Removed (and deleted by hand on staging and production): `pz/menu-week` block, `MenuDisplay`, the `account-plans` pattern, and an empty stray file `plugins/pazhamei-core/today())`.

---

## 21 Dec 2026 (evening): kitchen Deliveries page, "Not confirmed by kitchen"

**Live:** local, staging (~17:45 IST) and production (~17:50 IST), code at `03d54ed` (plugin 0.10.0, theme 0.15.4). Store open stays off on production; no kitchen account exists there yet.

- **Kitchen:** new **Deliveries** page (`/kitchen/deliveries`, menu item after Allergies): one row per customer for today ("2 × Veg, 1 × Non-Veg"), area and status filters, done / remaining / not delivered counts, an allergy flag, big buttons for phones. Delivered / Not delivered per row, or tick rows (or Select all for the filter) and mark them together after a confirmation. Any mark can be undone for 15 minutes. Marking a row marks all that customer's lunches that day.
- **23:30 close:** lunches nobody marked are now closed as **Unconfirmed**, not Delivered. They still count as served (end dates do not change). The customer just sees the day's meal; only a kitchen mark shows "Delivered" (also a badge on My meals).
- **Admin:** Pazhamei → Deliveries (and a dashboard box) list Not delivered, Not confirmed by kitchen, and Pending (today from 18:00); the 20:05 summary email carries the same list. Nothing is credited or refunded automatically.
- Who marked and when is saved on each order (plugin 0.10.0, theme 0.15.4).

Commits: `03d54ed`.

---

## 21 Dec 2026: order builder, several lunches a day, delivery charges, start-date calendar

**Live:** local, staging (~15:20 IST) and production (~15:30 IST), code at `e676570`. Delivery areas are still empty on both servers, so checkout refuses every pincode until the owner adds them; Store open stays off on production.

- **Customers build an order** on /account/order/: one plan length (Trial, 6-day, 26-day), 1 to 5 lunches a day
  in any mix of Veg, Non-Veg and Mixed (the 5 is a setting), a coupon, and the meal total. Plan cards show
  "from ₹…" and **Choose this plan**; visitors sign in first and come back to the builder.
- **Delivery & payment** (the checkout): steps bar, Edit order, "Delivery address", a delivery line
  "Delivery to <area> · 26 days × ₹20" from the new **Delivery areas** table (Pazhamei → Delivery areas,
  replaces "Served pincodes"), an unserved pincode blocks payment, and a start-date calendar with the end date.
  Coupons never discount delivery.
- **All lunches of an order start and are delivered together**; skip, pause and holidays apply to the whole day.
  A renewal starts after the current plans end.
- **After purchase:** one email per order with every lunch, coupon, delivery and total; the order page, dashboard
  and kitchen allergy list show "2 × Veg, 1 × Non-Veg". Kitchen counts add up lunches.

- **Fixes after the owner's review:** on phones, signed-in pages show one round account button
  (My account, Sign out) instead of two buttons over the logo; "Delivery address" everywhere customers see it;
  the order summary at checkout, on the order page and in emails reads like the order builder (plan, lunches,
  dates, Veg / Non-Veg rows, coupon, delivery, total); prices in whole rupees (₹2,712, no ".00").

Commits: `1bfec73`, `4404a38` to `751d858`, screens `b8141f7`, fixes `92052fa`, `44838ec`, `e676570`.

---

## 17 Dec 2026 (late night): பழமெய், site icon, WhatsApp chat with a message

**Live:** local, staging (~20:31 IST) and production (~20:33 IST), code at `efae771`.

- **About Us:** the Tamil name now reads **பழமெய்** (one word).
- **Site icon:** the P emblem shows in the browser tab, bookmarks and on phone home screens.
- **WhatsApp:** the floating button and every WhatsApp link open a chat with 919884210108 with
  "Hi Pazhamei, I'd like to know more about your plans." already typed. Admins can change the message in
  Pazhamei → Settings (new "WhatsApp message" box).

Commits: `496fa3f`, `ee635a8`, `d5385a1`, `efae771`.

---

## 17 Dec 2026 (night): Everything above is on production

**Live:** production (17 Dec 2026, ~19:24–19:41 IST, `7fcedf5`).

- The pages: Home, Plans with the Veg / Non-Veg / Mixed sample menu, Our story, Contact us, FAQ, the four policies
  and Sign in. Prices stay hidden; buying stays off (Store open off). The site stays Private until go-live (owner).
- Owner text, the new Contact page, the new menu and logo, the contact settings and closed comments are live there.
- Still placeholders: the sample menu dishes and calories (local test values), and FSSAI, served pincodes, the
  grievance officer and the Google Maps link (empty, so hidden).

---

## 17 Dec 2026 (evening): Sample menu on Plans; real menus only for customers

**Live:** local, staging (17 Dec 2026, ~18:10 IST, code at `e34b995`; Mixed tab ~18:20 IST, `d428184`). Production: 17 Dec 2026, ~19:24–19:38 IST (`7fcedf5`).

- **Plans page:** the menu section is now a *sample* menu, written as ordinary tables the owner can edit
  in the block editor: a "Sample menu" label, Vegetarian and Non-Vegetarian tabs, and the columns Day,
  Grain, Protein, Gravy, Vegetables, Finish and Calories. No dates. The veg / non-veg mark sits under each
  table, and on phones each day shows as a small card.
- **Visitors never see the real weekly menus.** The two blocks that showed published menus on public
  pages were removed, and the dish list (with calories) is no longer readable by visitors through the
  WordPress REST API; only admins and menu managers get it.
- Customers still see the real week in My meals (`/account/meals`); the kitchen portal is unchanged.
- The test enquiry from the staging check was deleted.
- **Mixed tab** after Non-Vegetarian: the same table, with both marks (veg and non-veg) under it. Mixed is
  its own menu in the app, so the tab shows the local Mixed sample week (vegetarian and non-vegetarian
  mains through the week, e.g. egg roast on Monday, paneer on Wednesday).

Commits: `c104a5a`, `e34b995`, `c11557e`, `d428184`.

---

## 17 Dec 2026: Owner text on About Us, FAQ and policies; new Contact page; UI fixes

**Live:** local, staging (17 Dec 2026, ~17:25 IST, code at `fb36b0f`). Production: 17 Dec 2026, ~19:24–19:38 IST (`7fcedf5`).

What changed:
- **About Us** ("Our story" in the menu) holds only the owner's story: the opening, the meaning of the
  name (with the Tamil words), our story, tradition, the two ways to enjoy PAZHAMEI and a note from us.
- **New Contact page** (`/contact/`): phone, WhatsApp, email, support hours, lunch delivery time,
  the cut-off, the kitchen area (Porur), the registered office, Instagram and Facebook, and the full
  enquiry form. A grievance officer section appears only once all three of its settings are filled.
  Old links to the form on About Us now go to `/contact/`, with the plan still pre-selected.
- **Header menu:** Home, The menu, Lunch plans, Our story, Contact (as in the prototype).
- **FAQ:** the owner's questions in three groups (meal subscriptions, packaged food, orders and support),
  with the app's real skip, pause, address and allergen answers.
- **Terms, Privacy, Refund & Cancellation, Delivery:** the owner's text, effective 17 December 2026,
  with PAZHAMEI PRIVATE LIMITED and its registered office. No more DRAFT notes or [EDIT] text.
- **The kitchen is in Porur:** every "Guindy" on the site and in emails now says Porur.
- **New settings** (Pazhamei → Settings): support hours, Google Maps link, grievance officer
  (name, designation, email). WhatsApp now takes a chat link as well as a number.
  The delivery window reads "by 11:30 AM".
- The cut-off time in the page text follows the cut-off setting.
- Footer copyright: "© 2026 PAZHAMEI PRIVATE LIMITED".
- Admin: `wp pz owner-text <page>` puts the owner's text on a page and marks it, so
  `wp pz install-pages` never overwrites it again.

UI fixes:
- **Logo:** the header shows the "P" emblem (transparent, no white box) beside the PAZHAMEI
  name; the full logo is in the footer on a small white tile.
- **"Do we deliver to you?"** moved from the Home hero to Lunch plans, above the plan cards
  (still hidden until Served pincodes is filled in).
- **Home hero:** the wavy edge at the bottom no longer covers the buttons on phones and tablets.
- **Icons:** every icon is now a Font Awesome Free icon drawn in the page (phone, WhatsApp,
  email, Instagram, Facebook, menu, arrows, ticks, lock, clock, contact rows). FAQ and other
  fold-outs have a chevron on the right that turns when opened (no browser triangle).
  The phone menu opens on cream instead of plain white.
- This change log.

Second round (same day):
- **Menu:** Home, Plans, Our story, Contact us, in the header, the phone menu and the footer.
  "The menu" left the header; the menu table is still on Plans.
- **FAQ:** "A pause ends on the date you choose, or lasts until you resume it if you don't choose one."
- **Plan cards:** the cut-off time ("by 8:00 PM") now follows the cut-off setting.
- **Home "What's cooking":** six dish cards (name and photo) with no day names, no
  "Menu coming soon" note and no "View this week's menu" link; plain editable content.
- **Plans menu table:** a Calories column (the day's total, e.g. "760 kcal", or "—"); no dates on
  the page, only "Vegetarian menu" etc.; on phones each day is a small card.

Commits (second round): `4eb4278`, `5138e46`, `68e6d38`, `0c45c86`, `849fd83`, `161849a`.

Commits (first round): `51f1445` (content pages), `ad64b71` (logo), `13f3a85` (pincode checker),
`c12b7ce` (hero curve), `72c3c4b` (icons), `09f1b04` (screenshots), and the docs commit after them.

## 10 Dec 2026 (evening): Sign-in screen with Login | Register | Reset tabs

**Live:** staging (production waits for the owner's go).

- One sign-in page with three tabs, as in the prototype: a maroon welcome panel and a white card.
  Register needs a ticked "I accept the terms and privacy policy". Reset gives the same reply
  whether or not the email has an account. `/register` now opens the Register tab.
- The header shows one "Sign in" button to visitors.
- Fix: pages created by the installer keep escaped dashes, so they aren't later seen as "edited".

Commits: `524cf6d`, `03ef3ec`, `7bbf80f`.

## 10 Dec 2026: Feedback fixes

**Live:** staging (production waits for the owner's go).

- **Sign up with email confirmation:** new accounts must open a link in their email before they can
  sign in or buy; "Resend link" on the sign-in page.
- **Enquire popup:** every Enquire button opens a short enquiry form on the same page, plan pre-selected.
- **No prices for anonymous visitors anywhere,** including WooCommerce's Store API.
- **Pincode checker** on the Home hero (hidden while "Served pincodes" is empty).
- **Settings for contact details:** delivery window, support email, phone, WhatsApp, FSSAI, Instagram,
  Facebook, share image and text. Pages and the footer read them; empty ones are hidden.
  Floating WhatsApp button and a call icon on phones.
- Comments closed; veg and non-veg marks; better alt text; link previews for sharing;
  "What's cooking" shows the real menu; placeholder testimonials stay hidden.
- Fix: no stray "·" when a contact link is hidden; the popup has no Area field.

Commits: `f675afb`, `af397db`, `ae82c96`, `a587993`, `f5c143b`, `8737796`.

## 10 Dec 2026: Kitchen portal and menus deployed

**Live:** local, staging, production.

- `wp pz install-pages --skip=…` leaves named pages exactly as they are (used to keep the unreviewed
  policy pages unchanged on the servers).
- Phases 7 and 8a deployed to staging and production; jobs checked (no drift).

Commits: `fc60178`, `95d2ce8`.

## 8 Dec 2026: Phases 7 and 8a, kitchen portal, menus and support replies

**Live:** local, staging, production (deployed 10 Dec).

- **Kitchen** (`/kitchen`): today's and tomorrow's Veg / Non-Veg / Mixed counts, and a printable list of
  orders with allergies (cards on phones).
- **Menus (admin, wp-admin):** meals with details, weekly template with rotation, drafts every Saturday,
  edit and publish a day or week, replace a meal.
- **Customers** see the real published menu on Meals and on Plans.
- **Support:** the owner replies to tickets in wp-admin; the customer gets an email.

Commits: `620f11e`, `c303174`, `64403db`, `381312d`, `abea6d6`, `0664b85`, `4235554`.

## 8 Dec 2026: Daily jobs on time; deploy workflow; policy fixes

**Live:** cron fix on staging and production; workflow on GitHub; policy text local only (until 17 Dec).

- The 20:00 lock and the other daily jobs no longer drift later each day.
- GitHub workflow that tests and packages the theme and plugin for WordPress.com deploys.
- Terms: no limit on pauses; Privacy: WordPress.com named as the host.

Commits: `aa1c1c5`, `50060a9`, `c637042`, `b5b23e3`, `584b258`.

## 7 Dec 2026: Store open deployed; production made Private

**Live:** production, staging.

- The "Store open" switch (cart and checkout closed until go-live) reached production.
- Findings on cron, caching, client IP, email DNS and Razorpay KYC readiness.

Commits: `0de7c31`, `c1809b0`.

## 29 Nov 2026: Phase 2, production and staging on WordPress.com

**Live:** production, staging.

- Production (pazhamei.com on WordPress.com Commerce) built from our code: pages, menus, photos, plan
  products, INR. Staging refreshed from production and set up for testing.
- **Store open** setting: purchases stay closed until go-live; administrators can still test.
- Jetpack's automatic share and Like blocks are kept off our pages.

Commits: `7b2c876`, `001830a`, `f20586c`, `09bd2b9`, `4c144e0`, `d173418`, `cb1bbe9`.

## 29 Nov 2026: Phases 5 and 6, the owner's tools and emails

**Live:** local, staging, production.

- **wp-admin for the owner:** subscriptions (skip, pause, resume, credit a meal, change meal type,
  cancel, allow another trial), create a pack for an offline payment, holidays with an impact preview,
  settings with "Run lock now", CSV exports.
- **Emails:** pack confirmed, change confirmed, tomorrow's lunch, renewal, pack completed, holiday,
  paused a while, kitchen summary, enquiry thank-you. Never sent twice; off production, all mail goes
  to the admin.
- **Customer portal** matched to the prototype: left account menu, history table, meals page, home.

Commits: `28c92b9`, `dfa058b`, `96fbb46`, `a71268c`, `215c388`, `286b891`, `b6c77ba`, `61ebb8f`, `8de7c5c`.

## 27–28 Nov 2026: Phase 4, customer portal

**Live:** local, staging, production.

- Sign in / register, plan cards with prices and Buy for signed-in customers, checkout with a start-date
  picker, pincode check and allergen/terms boxes.
- `/account`: dashboard with calendar, skip, pause and resume; profile; support tickets; history; meals.
- Admin: Plans & Prices screen.

Commits: `4b59910` to `6cda514`.

## 27 Nov 2026: Phase 3, subscription engine; design update

**Live:** local, staging, production.

- The rules engine: service days, the 20:00 cut-off, start dates, trials, reflow of end dates, skip,
  pause, resume, holidays, renewals, cancellations, the nightly lock and close-day jobs.
- Plan products and the start-date field at checkout.
- Design update: Plans, About Us (with the contact form) and FAQ pages from the prototype.

Commits: `067641d` to `1418c76`, `45458ec`.

## 26–27 Nov 2026: Phases 0 and 1, foundation and storefront

**Live:** local, staging, production.

- Theme, plugin, roles, portals and the portal guard; `wp pz install-pages`; test users.
- Storefront: Home matched to the prototype, Plans, About & Contact, FAQ, four policy drafts,
  enquiry form and the admin Enquiries list. No prices for visitors.

Commits: `3943be9` to `5d24478`.
