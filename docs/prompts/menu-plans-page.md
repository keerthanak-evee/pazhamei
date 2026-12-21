# Signed-in "Meals" page redesign with menu and plans (owner prototype, 21 Dec 2026)

Read PHASES.md, CHANGELOG.md, CLAUDE.md and docs/DATA-MODEL.md first. Then open the owner's prototype in
design/menu-plans/ (HTML + images). Keep the plan and report short.

First show me a short plan: data/fields needed, page structure, where the old My meals features go, what's placeholder. Wait for my OK.
Build LOCALLY first.

## Scope
- This page is for SIGNED-IN customers only. Visitors keep the current public /plans/ page unchanged
  (we'll redesign that later).
- Follow the prototype for the page body (layout, cards, tray photo, day cards, plan cards, banner). Keep OUR theme
  header and footer, fonts, colour tokens, inline Font Awesome icons and our veg / non-veg / mixed diet marks.
- Phone first: check 375 px and 1440 px.

## Navigation (signed-in customers) — DON'T change the header
- The header stays exactly as it is: Home, Meals, Plans, Dashboard, Support (+ account button/menu).
- "Meals" (/account/meals/) becomes THIS new page (Lunch menu + Choose your plan + Ask the kitchen banner).
- "Plans" links to /account/meals/#plans: it opens the same page and scrolls to the "Choose your plan" section.
  No separate plans page. If already on the page, it just scrolls smoothly.
- Old signed-in links (/account/plans/) redirect to /account/meals/#plans.
- Owner rule: ONLY the Dashboard shows the customer's own data. Meals, Plans, Support and the other pages show
  general information only (menus, plans, help).
- So the Meals page shows nothing personal. Any customer-specific content currently on /account/meals/ (their
  scheduled lunches, skip/undo, Delivered badges, plan status) moves to the Dashboard. If the current Dashboard
  already has it, just remove it from Meals; if not, add it to the current Dashboard as a section for now (the full
  Dashboard redesign comes next). Tell me in your plan exactly what moves and where; nothing may be lost.
- Update any links, emails or buttons that point to /account/meals/ for personal content (e.g. "See my lunches",
  the Delivered badge text in emails) so they point to the Dashboard instead.

## Section 1 — Lunch menu
- Title "Lunch menu", meal-type tabs Veg / Non-Veg / Mixed, and a week selector ("Week 1 of N", previous/next,
  dropdown) that browses the PUBLISHED weekly menus (current week and upcoming published weeks; N = how many exist).
  Signed-in customers may see the real menus (visitors still never do).
- Day lunch card (as in the prototype): a big tray photo with numbered badges 1–5 on the compartments, previous/next
  arrows to move between days, and on the right "<Day>'s lunch", total "~680 kcal" chip and five rows:
  1 Carbs, 2 Protein, 3 Gravy, 4 Vegetables, 5 Fruit / probiotic — dish name and kcal each.
  - Map these to our existing menu fields (grain → Carbs, protein, gravy, vegetables, finish → Fruit / probiotic).
    Tell me if anything is missing (e.g. per-dish kcal) and add it to the Menus admin screen if needed.
  - Each day + meal type has its OWN photo (a day's lunch photo). Add a "Lunch photo" field per day and meal type in
    the Menus admin screen if it doesn't exist. Badge positions are fixed for our standard 5-compartment tray.
  - "Choose a plan" button with a small menu (1 day / 6 days / 26 days) → the order builder with that plan selected.
  - "Serving sizes" info: opens a small popover with text from a new Settings field (hidden while empty).
- "Week N lunches": six day cards (Monday–Saturday) with photo, main dish name and ~kcal; the selected day is
  highlighted and clicking a card shows it in the day card above. "Week at a glance" opens a compact table of all six
  days. "Calories are estimated per lunch" note.
- "All 12 weeks (PDF)": a download link to a PDF uploaded in Settings (new field); hidden while empty.
- If no menu is published for the chosen week/type: a friendly empty state ("This week's menu is being planned").

## Section 2 — Choose your plan (#plans)
- "Choose your plan" + "Lunch from Porur, delivered Monday to Saturday by <delivery window>." (Settings values).
- "Check delivery area" button → the pincode checker (popover); hidden while the delivery-areas table is empty.
- Three cards as in the prototype:
  - 1 day "The Tasting Experience": when the trial is unavailable, show "Trial currently unavailable" and
    "Ask about trial" (opens the enquiry popup with the trial pre-selected). When available: price and "Choose 1 day".
  - 6 days "The Weekly Table" (featured dark card) and 26 days "The Monthly Tradition": "from" price for Veg with the
    per-lunch price (plan price ÷ days, rounded), and "Choose 6 days" / "Choose 26 days" → order builder.
  - Plan names, short texts and prices come from Plans & Prices (no hard-coded prices).
- Note line: "Prices before delivery charges. Skip or pause by <cut-off> the evening before delivery." (settings).

## Section 3 — Ask the Porur kitchen banner
- "Ask the Porur kitchen" + "Check delivery, ingredients or allergies before ordering." with the phone number and a
  WhatsApp button (Settings values, our WhatsApp message). Hidden parts when settings are empty.

## Images
- Import the prototype's tray / day photos into the media library as PLACEHOLDERS (marked with _pz_media_key) so the
  page looks right locally and on staging. On production, use them only where a menu has no lunch photo yet; the owner
  will upload real photos per day and meal type in Menus. List which images are placeholders in your report.

## Rules
- Prices, menus and photos come from the database; nothing hard-coded except layout text.
- Visitors can't reach this page or its data (redirect to sign-in); menu REST data stays refused for visitors.
- Editable page shell in the block editor where sensible (headings, banner text), data parts as blocks.
- Tests: access (visitor / customer / kitchen / admin), week selector bounds, empty states, plan buttons go to the
  order builder with the right plan, trial unavailable state, settings fallbacks.

## Deploy
Locally first; show me screenshots (1440 and 375 px) in design/compare/menu-plans/ next to the prototype.
After my OK: staging, then production (outside 19:45–20:15 IST, backup first). Update CHANGELOG.md, PHASES.md
(and DATA-MODEL.md if fields change), push main and uat.
