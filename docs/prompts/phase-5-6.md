# Phases 5 and 6 prompt — Admin actions and notifications

Phases 5 and 6: Admin actions and Notifications. Read CLAUDE.md, PHASES.md, and the Phase 5 and Phase 6 sections of docs/build-plan.md first. Phase 2 (deployment) is still on hold, so everything is local.

## Context

- The customer buttons (skip, undo, pause, resume, buy) were already built in Phase 4. Phase 5 is now only the owner's admin tools.
- V1 admin lives in wp-admin and is used only by the administrator (decision recorded in Phase 0). These are plain WordPress admin screens. The prototype's admin design comes later, in Phase 8 (/manage).
- Reuse the Phase 3 services and REST endpoints. Never duplicate business rules.

## Working mode

Show me a short file plan and wait for "OK". After that, don't stop for questions; list your assumptions at the end.

## Phase 5: Admin actions (wp-admin, administrator only)

1. **Pazhamei → Subscriptions**
   - A list of all packs, with filters (status, meal type, plan, customer search) and a CSV export.
   - A customer detail view showing their packs, the calendar (same data as the customer dashboard), profile, allergens and the change log.
   - Actions on behalf of the customer: skip, undo skip, pause (dated or open-ended), resume.
     - Admin may override the cutoff, but only with a required reason.
     - Every admin action is logged with the admin's name and the reason.
   - Credit one meal (used for failed deliveries; the decision about when to use it is still open).
   - Change meal type (applies to unlocked days only).
   - Cancel a pack. Refunds are handled offline, so show a note: "Refund the customer yourself".
   - Allow another trial, with a required reason. (This was listed under Later in PHASES.md; build it now.)
     - Don't delete the claim. Add revoked columns to wp_pz_trial_claims (revoked_at, revoked_by, revoke_reason).
     - Exclude revoked claims from the eligibility check, and log the action in change_log.
     - Bump the plugin version and update DATA-MODEL.md.

2. **Create a pack manually.** This covers offline payments (UPI to the owner's number, or cash) and trials the owner grants.
   - Pick a customer, plan, meal type, start date and payment note.
   - It creates a WooCommerce order with a manual "Offline payment" method and marks it paid, so the normal activation runs.
   - A ₹0 granted trial uses the same path.

3. **Pazhamei → Holidays**
   - Add or remove kitchen-closed dates.
   - Before saving, preview the impact: "N customers affected, end dates move by one service day".
   - Saving runs reflow for the affected customers and triggers the holiday email (Phase 6).
   - Holidays can't be added for already-locked dates without a warning and confirmation.

4. **Pazhamei → Settings**
   - Cutoff time.
   - auto_mark_delivered (on/off).
   - Delivery pincodes: a list, with an "accept any pincode while empty" note.
   - Reminder settings from Phase 6.
   - A "Run lock now" button that is safe to rerun.
   - The last run time of each scheduled job (lock, close day, pack status, reminders), with a red warning if the lock job hasn't run in the last 24 hours.
   - The trial switch stays on Plans & Prices; link to it from here.

5. **Exports (CSV)**
   - Daily orders for a chosen date (for the kitchen or delivery person).
   - Customers.
   - Enquiries.
   - Stream every export through admin-post.php before any HTML output (clear output buffers first), and start the file with a UTF-8 BOM so ₹ shows correctly in Excel.
   - Neutralise spreadsheet formulas: if a user-entered text cell starts with = + - @ (or a tab or carriage return), prefix it with '. Leave numeric columns (prices, counts, IDs) untouched.

## Phase 6: Notifications (WooCommerce email classes)

All emails can be edited in WooCommerce → Settings → Emails, and use brand colours (oxblood, cream, gold).

| Email | To | When |
|---|---|---|
| Enquiry received | Visitor (thank-you, if they gave an email) | Instantly. The admin email already exists; keep it |
| Pack activated, with all dates | Customer | After payment, or a manual pack |
| Change confirmed (skip, undo skip, pause, resume), with the new end date | Customer | Instantly, including admin actions on their behalf |
| Tomorrow's lunch and lock reminder | Customer, opt-in | 18:00 IST, only if tomorrow is scheduled and not yet locked |
| Renewal reminder ("2 meals left") | Customer, opt-out allowed | 09:00 IST |
| Pack completed, with a renew link | Customer | 00:10 job |
| Holiday declared, with the new end date | Affected customers | When the admin saves a holiday |
| Paused-a-while reminder | Customer | Uses the Phase 3 hook. Send after 14 days paused, then every 30 days. Both numbers are settings |
| New support ticket | Admin | Already exists; keep it |
| Ticket reply | Customer | Hook only; replies are built in Phase 8 |
| Tomorrow's kitchen summary (counts by meal type and allergen alerts) | Admin (and the kitchen role later) | 20:05 IST, after the lock |

### Rules

- Profile opt-ins: add two checkboxes to the Phase 4 profile block and the /pz/v1/me/profile endpoint, stored with the customer profile:
  - "Remind me at 6 PM about tomorrow's lunch" (default off)
  - "Remind me when my plan is about to end" (default on)
  Transactional emails (activation, change confirmations, holiday, completed) are always sent.
- Never send duplicates. Reruns of a job, or a repeated event, send nothing new; keep a sent log keyed by event and date.
- Scheduled emails use IST via the same scheduler as Phase 3.
- **Email guard.** Implement it once, as a global wp_mail filter (priority 999) in includes/Emails/, so it covers every email: WordPress password resets, WooCommerce emails and our own.
  - On any environment other than production, rewrite every recipient except the site admin address to the admin address, and put "[TEST → original@address]" in the subject.
  - On local, Mailpit also catches everything.
- Plain, short, mobile-friendly emails. Each one has the customer's name, the key dates, one clear button (e.g. "Open my dashboard") and the kitchen's contact details.

## Tests

PHPUnit:
- every admin action is logged with the admin's name and reason
- a cutoff override without a reason is refused
- a manual pack activates exactly once
- the holiday impact preview count is correct
- allowing another trial revokes the claim (the claim stays, with its audit fields)
- the profile toggles save and are respected
- each email fires once per event
- reminders respect IST, opt-outs and "already locked"
- no duplicates when a job is rerun
- the global email guard redirects on non-production (including a password-reset email) and leaves admin mail alone
- the CSV exports have the right columns, a BOM, and neutralised formulas in text cells only

Browser checks (headless Chrome), as admin:
1. Create an offline pack for a test customer.
2. Skip a day on their behalf after the cutoff, with a reason.
3. Add a holiday and check the preview.
4. Credit a meal.
5. Change the meal type.
6. Cancel a pack.
7. Download each CSV.

Then check in Mailpit that the right emails arrived. Save screenshots of each email to design/compare/phase-5-6/.

## Done when

- All tests pass.
- Every wp-admin screen works.
- The emails look right on a phone-width preview.

## Finish

1. List your assumptions and the open decisions.
2. Update PHASES.md (include this prompt file).
3. Commit in logical steps.
4. Tag phase-5-done and phase-6-done.
5. Push main and the tags.

## Additions (owner, after the file plan)

1. The Offline payment gateway must never be available at customer checkout (block or classic): filter it out of available gateways on the front end and allow it only for orders created by `Woo/ManualOrder` by a user with `pz_manage_subscriptions`. Add a test that a customer can't select it, and a test that an order with that gateway not created by an admin does not activate a pack.
2. When an admin override or a holiday touches an already-locked day, also cancel that day's `wp_pz_daily_orders` row (status cancelled, logged) so the kitchen counts and the 20:05 summary stay correct, and make sure re-running the lock job doesn't recreate it. Add tests for skip-override and holiday on a locked day.
