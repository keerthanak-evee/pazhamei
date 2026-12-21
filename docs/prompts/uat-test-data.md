# UAT test data on STAGING (accounts + realistic scenarios)

Read PHASES.md, CHANGELOG.md, CLAUDE.md and docs/DATA-MODEL.md first. Check the time in IST with the CLAUDE.md rule.
Show me a short plan (command, accounts, scenarios, how removal works) and wait for my OK. Keep reports short.

## Goal
I want to log in on STAGING as a customer, a kitchen user and an admin and see real-looking data for everything we
built: the customer Dashboard and left-pane pages, the order builder, the kitchen Dashboard / Deliveries /
Allergies, and every /manage screen.

## Hard rules
- STAGING (and local) ONLY. The command must refuse to run on production (use the Env helper), and must never be run
  there. `wp pz seed` stays local-only as today; build a separate staging-safe command, e.g. `wp pz uat-data`.
- Every record it creates is tagged (e.g. meta _pz_uat = 1, names starting "UAT ", emails @example.test,
  pincodes clearly fake, e.g. 6009xx with areas "UAT Porur", "UAT Guindy").
- Idempotent: running it twice doesn't duplicate. `wp pz uat-data --remove` deletes ONLY tagged data (users, orders,
  packs, schedule rows, daily orders, notes, enquiries, tickets, coupons, delivery areas) and nothing else.
- Use the real services (order → packs, skip, pause, reflow, lock, delivery marking) wherever possible, so the data
  follows the business rules. Where past days must exist (history), write them consistently with what the engine
  would have produced, and say how in the plan.
- No real payments, no real emails to anyone (staging's email guard stays on). Database backup on staging first.
- Never print, set or paste passwords. I'll set passwords myself in staging wp-admin → Users → Edit.

## Accounts
- Keep uat_customer and uat_kitchen. Create uat_admin with the pz_admin role (not administrator).
- About 8 more UAT customers so the lists look real (names, phones, Landmarks, areas). One unverified sign-up.

## Scenarios to create
Customers (spread over the UAT areas, with delivery charges like ₹20, ₹30 and ₹0):
1. uat_customer: active 6-day plan with Veg 2 + Non-Veg 1 that started a few service days ago: some days delivered,
   one skipped (end date extended), tomorrow scheduled, plus a queued 26-day Mixed renewal after it.
2. Active 26-day Veg × 1, halfway through, with allergies (e.g. peanuts, dairy).
3. Paused open-ended (Resume state).
4. Paused with an end date in the next few days.
5. Plan starting in the future (queued only: "Your plan starts …").
6. Trial (1 day) delivered yesterday; trial switch behaviour visible on Meals for this customer.
7. Order with a coupon (create a UAT coupon, e.g. UAT10) and a delivery charge.
8. Customer with no plan (empty states).
9. Plan ending in the next 3 days (shows in "packs ending soon").
Plus the unverified sign-up.

Kitchen / deliveries:
- Today's deliveries with a mix of Delivered, Not delivered and Pending, plus last night's Unconfirmed rows, and a
  couple of admin follow-up notes. Tomorrow's lunches locked or scheduled so the kitchen counts and allergies show.

Admin:
- Orders: paid, refunded (if possible without a real refund) and cancelled examples, with receipts.
- Enquiries in every status (new, contacted, converted, closed) with notes.
- Support tickets: open (waiting), answered, closed, with a short thread each.
- Coupons: UAT10 active and one expired.
- Delivery areas: the UAT pincodes above, one inactive.

Menus (staging only):
- Publish the dated menus from the rotation for the current and next week so the Dashboard and kitchen show real
  dishes. Note in the report which weeks you published, so I know to review them again on production.

## Report
- Short table: account → what to look at (URL) → what I should see.
- Which data is tagged, and the exact remove command.
- Update CHANGELOG.md and PHASES.md, commit and push main and uat (deploy the command itself to staging over SSH,
  then run it on staging only).
