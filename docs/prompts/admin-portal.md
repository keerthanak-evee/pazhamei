# Phase 8b — Pazhamei admin portal (/manage), replacing the Pazhamei screens in wp-admin (rewritten 21 Dec 2026)

Read PHASES.md, CHANGELOG.md, CLAUDE.md, docs/DATA-MODEL.md and docs/build-plan.md (Phase 8) first.
If design/ has an admin prototype, follow it; otherwise use the same look as the new customer portal
(left pane, cards, our theme header/footer, fonts, colours, inline Font Awesome icons, diet marks).

This is a big phase. First show me a short plan: the screen list, what each screen reuses, what moves out of
wp-admin, what stays, new data (if any), and the build order in steps. Mark anything NEW (not existing logic) so I can
choose now or later. Wait for my OK. Build LOCALLY first, step by step. Keep reports short.

## Goal
Every day-to-day Pazhamei admin task happens in /manage, phone-friendly. wp-admin is only for WordPress itself.

## Who
- pz_admin and administrator can use /manage. Kitchen users and customers can't (send them to their own portals).
- wp-admin stays administrator-only (as today).

## Screens (everything Pazhamei-related moves into /manage)

1. Dashboard
   - Today and tomorrow: lunches by type (counts include several lunches per order), deliveries status
     (Delivered / Not delivered / Pending / Unconfirmed), the 20:00 lock and 20:05 summary status.
   - Alerts: Not delivered today, Pending after 18:00, Unconfirmed from last night, failed jobs, failing emails,
     unserved-pincode attempts (if logged).
   - New: enquiries, sign-ups (verified / unverified), orders today, packs ending in the next 3 days, queued renewals.

2. Customers
   - List and search (name, email, phone, pincode/area). Profile: contact, delivery address with Landmark, allergies,
     food preference, email reminders, verified status ("Mark as verified", "Resend link"), trial claim (revoke as today).
   - Their packs and the next lunches (same data as their Dashboard), orders and receipts, support messages.

3. Packs and daily lunches
   - Packs per order (one pack per meal type with quantity). Act on the customer's behalf: skip / undo skip a day
     (whole day), pause / resume, extend end date, credit a day per pack (for offline failed-delivery handling),
     change meal type, cancel. Every action asks for a reason and goes in the audit log.
   - The customer's calendar view (same month grid as their Lunch calendar).

4. Orders and payments
   - WooCommerce orders (read view): plan, lunches per day by type, start date, coupon, delivery charge line, total,
     payment status, Razorpay reference, receipt link. Filters by date, status, plan.
   - Refunds stay in WooCommerce: "Open in WooCommerce" link (administrator only).

5. Plans, prices and order rules
   - Plan prices per meal type (updates the WooCommerce variations), plan names and short texts.
   - Trial on/off switch, max lunches per order (default 5), latest start date (start_max_days, default 30).

6. Coupons
   - List, create, edit, disable WooCommerce coupons (percent or fixed, expiry, usage limits, which plans).
     Coupons apply to meals only (they never discount the delivery fee). Usage counts per coupon.

7. Delivery areas
   - The pincode / area / charge-per-day / active table with CSV import/export (moved from wp-admin).
     Show how many customers and active packs each pincode has.

8. Deliveries (admin view)
   - The kitchen Deliveries list for any date, with Delivered / Not delivered / Pending / Unconfirmed, area filter,
     and the admin's own follow-up note per customer-day (offline handling). Moved from the temporary wp-admin screen.
   - The Allergies view for admins.

9. Menus
   - Rotation templates: 4 weeks × 6 days × 3 types, five slots each (Carbs, Protein, Gravy, Vegetables,
     Fruit / probiotic), dishes with kcal and allergens, template Lunch photos.
   - Dishes (meals) library: name, slot, meal types, kcal, macros, allergens, photo.
   - Dated menus: generate drafts, review, publish (single day or whole week), change a day's photo, "Replace a meal".
   - Rotation start (which date is Week 1), Menu PDF, Serving sizes text.
   - Highlight gaps: dishes without allergens or kcal, days without a real photo (still a placeholder/composite).

10. Enquiries
    - List with plan, pincode, message; status (new / contacted / converted / closed), notes, CSV export.

11. Support
    - Customer messages and replies (as today), status, unread count.

12. Content and settings
    - Contact details (phone, WhatsApp number and message, support email, support hours), delivery window, cut-off
      time, social links, FSSAI number, grievance officer (name, designation, email), Google Maps link, share
      image/description, Kitchen story (title, text, image, link), Store open switch, email options.
    - Links "Edit page" to the block editor for Home, Plans, Our story, Contact us, FAQ and the policies
      (administrator only).

13. Staff (administrator only)
    - Create, edit and deactivate kitchen users and pz_admin users (name, email, role). Password via WordPress's
      own reset email; never show or set passwords in /manage.

14. Reports and exports
    - Sales by plan / period, lunches by day and type, delivery charges collected, coupon usage, packs started/ended,
      not-delivered and unconfirmed counts. CSV exports (rate-limited).

15. Email log
    - Sent emails and failures, resend.

## Later (don't build now; keep room for them)
- Ratings (average stars per dish, comments) and Saved meals counts.
- Notifications bell.

## Stays in wp-admin (administrator only)
- Page and content editing (block editor), WooCommerce payment settings (Razorpay keys), refunds, plugins, themes,
  WordPress settings and roles.
- Remove the Pazhamei menu items from wp-admin (Settings, Delivery areas, Deliveries, Menus, Enquiries, Support)
  once each is in /manage. Keep a hidden fallback route for administrators until I confirm, then remove.

## Rules
- Same business logic as today: /manage calls the existing services; no logic duplicated in screens.
- Security: capability check on every screen and REST route, nonces, no IDOR, escaping, rate limits on exports,
  audit log for every change (who, when, what, old → new). Never show full payment details or passwords.
- Phone-friendly: Dashboard, Deliveries, Customer lookup and Enquiries must work well at 375 px.
- Tests for access per role (visitor, customer, kitchen, pz_admin, administrator) and every write action;
  existing tests keep passing.

## Build and deploy
- Build in steps and show me screenshots after each: (1) Dashboard + Customers + Packs, (2) Orders, Plans, Coupons,
  Delivery areas, Deliveries, (3) Menus, (4) Enquiries, Support, Settings, Staff, Reports, Email log.
- After my OK on each step: staging. Production only after I approve the whole portal (outside 19:45–20:15 IST,
  backup first, Store open unchanged).
- Update build-plan.md, DATA-MODEL.md (if anything changes), CHANGELOG.md and PHASES.md; push main and uat.
