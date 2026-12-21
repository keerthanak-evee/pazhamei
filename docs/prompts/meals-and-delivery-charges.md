# Order builder: several meals per order, start date and delivery charges (FINAL, 21 Dec 2026)

This file replaces every earlier version of this prompt.

Read PHASES.md, CHANGELOG.md, CLAUDE.md and docs/DATA-MODEL.md first. Then open the owner's prototype:
design/order-builder/Pazhamei-Checkout.html (plus the images in that folder).

This changes the plan pages, cart, checkout, the engine, the kitchen and the customer account. First show me a plan:
data model change and migration, screens, checkout changes, engine changes, kitchen, tests, and the order you'll build
in. Wait for my OK. Build LOCALLY first.

---

## 1. The ordering rules (owner decisions)

- Prices: the owner sets one price per plan and meal type in Plans & Prices, as today
  (e.g. Veg 6-day = ₹X, Veg 26-day = ₹Y). Plan lengths stay Trial 1 day, 6 days, 26 days.
- ONE PLAN LENGTH PER ORDER. The customer picks the plan length, then how many lunches of each type per day:
  Veg, Non-Veg, Mixed (e.g. Veg 2, Non-Veg 1, Mixed 0). Types can be mixed in one order.
- At least 1 lunch, at most 5 lunches per order (admin setting, default 5).
- Trial (1 day): one per household (existing claim rules), exactly 1 lunch, bought on its own. If the trial switch is
  off or the customer has already had a trial, the 1-day card shows as unavailable with a short reason.
- All lunches in one order start together on the chosen start date and are delivered together each day
  (so Veg 2 + Non-Veg 1 = 3 lunches every day for the plan's days).
- A plan bought while the customer has active plans can't overlap them: its earliest start date is the day after
  the current plans end (renewal), as today.
- Skip and pause work on the whole DAY for the customer (all lunches that day), because they're delivered together.
  Each pack's end date extends by the skipped/paused days, as today.
- Coupons: use WooCommerce's own coupons (the admin creates them in WooCommerce). A coupon applies to the meals only,
  never to the delivery charge. Coupon rules (dates, limits, which plans) are set on the coupon itself.

## 2. Delivery charges by area / pincode

- Replace the "Served pincodes" comma setting with a "Delivery areas" table managed by admin:
  pincode, area name, delivery charge per day (₹, can be 0), active yes/no.
  Migrate existing served pincodes (if any) with charge 0.
- A pincode not in the table (or inactive) is not served: the pincode checker, sign-up and checkout behave as today
  for unserved pincodes.
- Delivery is charged ONCE PER DAY per order, however many lunches arrive together:
  delivery = charge per day × plan days (Trial 1, 6-day 6, 26-day 26).
  Examples at ₹20/day: 6-day with 1 lunch → ₹120. 6-day with Veg 2 + Non-Veg 1 → still ₹120.
  26-day with 2 lunches → ₹520. Trial → ₹20.
- The charge is fixed at purchase (stored on the order). Skips and pauses don't change it. A renewal order is
  charged on its own. If the customer changes address to another served pincode mid-plan, no re-charge; they can't
  change to an unserved pincode.
- The public pincode checker shows only "Yes, we deliver to <area>" or "Not yet". The delivery charge is shown on
  the Delivery page (checkout) only, to signed-in customers, consistent with prices being hidden from visitors.
- Temporary admin screen: "Delivery areas" under Pazhamei in wp-admin for now (add/edit/deactivate,
  CSV import/export). It moves into the admin portal later, so keep the logic in a service, not in the screen.
- Areas around Porur: Guindy, Vadapalani, Kundrathur, Poonamallee (spelling confirmed). Don't create real pincodes
  or charges; I'll enter them. Locally use clearly fake test rows.

## 3. Screens

### 3a. Plan cards (/plans/ and /account/plans/)
- Remove the Veg / Non-Veg / Mixed chips from the cards.
- Each card: plan name, length, short text, and one button "Choose this plan".
  Signed-in customers also see "from ₹<lowest price>". Visitors keep Enquire, and "Choose this plan" sends them to
  sign in, then straight back to the order builder with that plan selected.

### 3b. Order builder page — follow the owner's prototype
- Follow design/order-builder/Pazhamei-Checkout.html for the page body: layout, spacing, cards, steppers,
  the green order summary panel, typography and colours.
- Keep OUR theme header and footer (signed-in customer header), our fonts and colour tokens, our inline Font Awesome
  icons and our veg / non-veg / mixed diet marks. Import the prototype's food and tiffin images into the media library
  and use them; don't hotlink local files.
- Address: a page for signed-in customers, e.g. /account/order/?plan=6-day (propose the final URL in your plan).
- Left side, as in the prototype:
  - "Build your lunch plan" + "Choose one plan length for everyone in your order."
  - Three plan-length cards: 1 day Trial, 6 days Weekly, 26 days Monthly (radio cards with a tick on the selected one).
  - "Meals per day" with the "x of 5 selected" indicator.
  - Rows for Veg, Non-Veg, Mixed: photo, diet mark, name, one-line description, the plan price for the selected
    length (big) and the per-lunch price under it (plan price ÷ days, rounded to the rupee, display only),
    and − / + steppers. Start at 0 each, as in the prototype; show "Choose at least one meal to continue." until
    at least one is chosen; clear inline message at the maximum.
  - Changing the plan length keeps the chosen counts where allowed (Trial caps the total at 1).
  - Links: "View sample menu" (to /plans/#menu) and "Start over" (resets the builder).
- Right side: Order summary panel (green, as in the prototype). It covers the MEALS only:
  1. Plan line, e.g. "26-day plan".
  2. Meal lines, e.g. "Veg × 2 ₹7,280", "Non-Veg × 1 ₹4,680" (or "No meals selected").
  3. Apply coupon (collapsible, WooCommerce coupons, meals only).
  4. Subtotal and coupon discount if any, then "Meal total".
  5. One small line: "Delivery charge and start date are chosen on the next step." (replaces "Delivery charges are extra").
  6. Button "Continue to delivery" → the Delivery page (3c).
  - Under the panel: "Delivered by <delivery window>, Monday to Saturday in Chennai" using the Settings value.
- Everything updates live as they tap, and the server recalculates everything; nothing from the browser is trusted
  (prices, quantities, start date, delivery charge, coupon).
- Phone: the summary panel moves below the meal rows with a sticky bottom bar showing Meal total + "Continue".

### 3c. Delivery page = the checkout (WooCommerce, our theme)
- This is the second step ("Continue to delivery" lands here). If the owner's prototype has a delivery page/step,
  follow its layout for the body; keep our header and footer. Steps indicator at the top:
  1 Your meals → 2 Delivery & payment.
- Delivery address: the customer's saved address, editable here (name, phone, address, pincode).
- DELIVERY CHARGE (shown here, not on the builder): as soon as the pincode is known, show
  "Delivery to <area> · 26 days × ₹20  ₹520" in the summary. Recalculate live when the address/pincode changes.
  If the pincode isn't served, show a clear message ("We don't deliver to <pincode> yet") and block payment.
- START DATE (shown here, not on the builder): a "Start date" field with a calendar button.
  - The calendar opens on the earliest possible start date and greys out days that aren't allowed.
  - Earliest date = the engine's existing rule (the next service day whose 20:00 IST cut-off hasn't passed;
    Monday's cut-off is Sunday 20:00), and for renewals the day after the customer's current plans end.
  - Sundays and any closed days the engine already knows are not selectable. Latest = 30 days ahead
    (admin setting, default 30). Show the resulting end date under it ("Ends Sat, 24 Jan").
  - Keyboard and screen-reader accessible; works well on a phone. Reuse/replace the existing checkout start-date field.
  - Re-check the date on the server at payment (the cut-off may pass while they're on the page).
- Order summary on this page: plan, start → end date, "Veg × 2", "Non-Veg × 1", coupon, meal total, Delivery line,
  Total = meals − coupon + delivery, with an "Edit order" link back to the builder. No type or quantity controls here.
- Then payment (Razorpay) and "Place order".
- Give each plan a product image so the order summary doesn't show the grey placeholder.
- On staging, "There are no payment methods available" shows because the Razorpay test keys aren't entered yet.
  I'll type them in myself. Don't add or change any payment keys. Use Test Pay locally.

### 3d. After purchase
- Order emails, the WooCommerce order and the customer's account show: plan, start date, lunches per day by type,
  coupon, delivery line and total.
- Customer dashboard and My meals show all lunches per day (e.g. "2 × Veg, 1 × Non-Veg").

## 4. Engine and kitchen

- Today a customer can have only one daily order per date (UNIQUE customer_id + service_date). Change the model so a
  customer can have several lunches on the same date, with a migration that keeps all existing data. Propose the
  safest design in your plan (e.g. one pack per meal type with quantity, unique per pack + date) and explain how
  reflow, the 20:00 lock and the kitchen use it.
- Kitchen counts and the summary email add up all lunches (e.g. 2 Veg + 1 Non-Veg for one customer = 2 in Veg,
  1 in Non-Veg). Allergies stay per customer. The Deliveries list (if built) shows one row per customer per day
  with "2 × Veg, 1 × Non-Veg".

## 5. Pages and wording

- The FAQ / Terms / Delivery Policy already say delivery charges depend on location and are shown before
  confirming: no wording change needed. If any page says "one meal per day", "one plan at a time" or "pick your
  start date at checkout", list it; don't change owner-text pages without asking me.

## 6. Tests and checks

- Tests:
  - one plan length per order (cart and server); several lunches start together; renewal starts after current plans;
  - trial: alone, 1 lunch, once per household, unavailable when switched off;
  - lunch limit; per-lunch display rounding;
  - start date: earliest date before/after 20:00, Sunday blocked, Monday rule, renewal minimum, 30-day maximum,
    tampered date rejected;
  - delivery once per day (the examples above); unserved pincode blocked; address change at checkout recalculates;
    charge unchanged by skip/pause;
  - coupon applies to meals only;
  - skip/pause apply to the whole day; kitchen counts with several lunches;
  - migration keeps existing data; tampered price/quantity/charge rejected; Store API still refuses anonymous visitors.
- A full local purchase with Test Pay: 6-day, Veg 2 + Non-Veg 1, a chosen start date, a pincode with a charge,
  and a test coupon. Also try a 26-day after that while the 6-day is active (start date must be after it).
- Screenshots of plan cards, order builder (desktop and 375 px), calendar, checkout, order email, My meals and
  kitchen counts in design/compare/order-builder/, next to the prototype.

## 7. Deploy

- Locally first and show me the screens. After my OK: staging, then production (outside 19:45–20:15 IST).
- Take a database backup before the production migration. Store open stays OFF on production.
- Update DATA-MODEL.md, CHANGELOG.md and PHASES.md, commit, push main and uat.
