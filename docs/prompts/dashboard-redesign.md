# Customer Dashboard + all left-pane pages redesign (owner prototype, 21 Dec 2026)

Read PHASES.md, CHANGELOG.md, CLAUDE.md and docs/DATA-MODEL.md first. Then open the owner's prototype in
design/dashboard/ (HTML + images). Keep the plan and report short.

First show me a short plan: page structure, which existing pages/features each left-pane item uses, new data
(ratings, saved meals), states, what's placeholder. Wait for my OK. Build LOCALLY first.

## Rules
- The Dashboard is the ONLY page that shows the customer's own data and the actual DATED menus (published menus).
  Meals, Plans and other pages stay general.
- Follow the prototype for the page body and left pane: layout, cards, colours, spacing. Keep OUR theme header and
  footer, fonts, colour tokens, inline Font Awesome icons and our veg / non-veg / mixed diet marks.
  Keep the phone header fix (round account button).
- Remove the prototype's demo bar at the bottom ("Demo / New customer / Subscriber / Reset demo", "Sample account").
- Everything comes from the database; nothing hard-coded except layout text. Reuse existing services for skip,
  undo, pause, resume and the cut-off; don't duplicate logic.
- Phone first: check 375 px and 1440 px. On phones the left pane becomes a compact menu (e.g. a horizontal scroll
  of the items or a drawer) above the content.

## Owner changes to the prototype
1. Upcoming lunches: show only the NEXT 3 SERVICE DAYS (Mon–Sat, skipping Sundays), not six. Remove the week
   range arrows ("21 Dec – 26 Dec"); keep "Full calendar".
2. Images: use just ONE sample image for Veg and ONE for Non-Veg for the meal thumbnails (Mixed uses the Veg or
   Non-Veg image depending on that day's Mixed meal). Take them from the prototype's images. No per-dish photos here.
3. Tomorrow's lunch hero: the tiffin/tray image on the right is STATIC (one image, no labels on it). Only the text
   content is dynamic, as per the customer's plan: one row per meal type with its count ("1 Veg", or "2 Veg" and
   "1 Non-Veg"), main dish name and "~kcal per box".

## Left pane (signed-in customer) and ALL its pages
- Top: avatar initials, name and email.
- Items: Dashboard, Profile, Subscriptions, Payments & invoices, Support; "Quick access": Lunch calendar, Saved meals.
  Highlight the current page. Keep the temple illustration at the bottom (decorative).
- The prototype in design/dashboard/ has a design for EVERY left-pane page (Profile, Subscriptions,
  Payments & invoices, Support, Lunch calendar, Saved meals) as well as the Dashboard. Redesign each of these pages
  to follow its prototype screen, with the same left pane on all of them so it feels like one portal.
- For each page, list in your plan: the prototype screen, the existing page/feature/data it uses, and anything in the
  prototype that doesn't exist yet (new feature). Reuse existing logic (profile/address/allergies, packs, pause/
  resume, WooCommerce orders, support messages, the calendar with skip/undo); don't build duplicates.
  Mark new features separately so I can choose what to build now and what later.
- These pages show the customer's own data, so they belong to the Dashboard area (the rule "only the Dashboard area
  shows personal data" covers the whole left-pane portal).
- Payments & invoices: WooCommerce orders with amount, status, Razorpay reference and a printable receipt.
  We're not GST registered, so call it "Receipt", not "Tax invoice". Refunds stay offline / in WooCommerce.
- Keep anything the prototype shows as demo-only out (sample accounts, reset buttons, fake data).
- Build order: Dashboard first, then the other pages one by one; show me screenshots after the Dashboard and again
  after the rest.

## Dashboard content
1. Greeting: "Vanakkam, <first name>!" with today's date and the delivery area (from the delivery address).
   Notification bell: NOT now — leave it out (later feature).
2. Tomorrow's lunch card (next service day):
   - "<Day date> · By <delivery window>", title "Tomorrow's lunch" (or "Monday's lunch" when tomorrow is Sunday).
   - Rows per meal type with count, main dish and ~kcal (from the published dated menu). If that day's menu isn't
     published yet: "Menu coming soon".
   - "View N meals": a popover/drawer listing the five dishes (Carbs, Protein, Gravy, Vegetables, Fruit / probiotic)
     with kcal for each meal type.
   - "Skip delivery": the existing skip for that day (all lunches that day), before the cut-off only; after the
     cut-off show "Locked — on its way" (no button). Undo skip shows when skipped.
   - States: no active plan → "No lunches scheduled" + "Choose a plan" (/account/meals/#plans); paused → "Paused"
     + Resume; queued plan only → "Your plan starts <date>".
3. My plan card:
   - Status chip (Active / Paused / Starts <date>), "<N>-day plan · <X> lunches per day".
   - "<n> days left", "<used> of <total> used" with a progress bar; "<meals> meals left" with "24 Veg + 12 Non-Veg";
     "Last delivery on <date>".
   - "Manage plan" (→ Subscriptions) and "Pause" / "Resume" (existing pause flow with its options).
   - If a renewal is queued: a small line "Next plan starts <date>".
4. Cut-off banner: "Changes close at <cut-off> today · <h> hours left" (live countdown), or after the cut-off
   "Changes for <day> are closed. Next changes close <day> at <cut-off>". "Manage dates" → Lunch calendar.
5. Upcoming lunches (next 3 service days): date, status chip (Scheduled / Skipped / Paused / Locked / Delivered /
   Not delivered), rows per meal type with thumbnail (sample image), main dish, "2 Veg · ~680 kcal", and a heart
   (Saved meals). Click a day → the same five-dish popover. Subtitle: "Menu week <n> of 4 · Estimated kcal per box".
   Note: "Delivered by <delivery window>, Monday to Saturday".
6. Kitchen stories card: simple editable content (title, short text, image, link) managed in the block editor or a
   Settings field — no new content system. Hidden while empty.
7. "How was <day>'s lunch?" rating card: 1–5 stars for each main dish of the customer's last delivered day, plus
   "View <day>'s meals". Store ratings (customer, date, dish, stars, time); one rating per customer per dish per date,
   changeable. Show averages to admins later (admin portal). Hidden when there's no delivered day to rate.

## Saved meals
- Heart on dishes (Dashboard and the Meals page dish rows if easy) saves a dish for the customer.
- "Saved meals" page in the left pane lists them with diet mark, kcal and which rotation week/day they appear on
  (general rotation info, no dates).

## Tests and checks
- Access: only the signed-in customer sees their own data (visitor / other customer / kitchen / admin).
- States: active, paused, queued, no plan, after cut-off, Sunday handling, menu not published.
- Skip/undo/pause/resume from the dashboard use the existing services; the 3-day list; ratings and saved meals
  (create, change, one per dish per date, can't rate an undelivered day).
- Each left-pane page: correct data, empty states, works at 375 px.
- Screenshots (1440 and 375 px) of every page in design/compare/dashboard/ next to its prototype screen.

## Deploy
Locally first; show me the screenshots. After my OK: staging, then production (outside 19:45–20:15 IST, backup
first, Store open stays OFF). Update DATA-MODEL.md, CHANGELOG.md and PHASES.md, push main and uat.
