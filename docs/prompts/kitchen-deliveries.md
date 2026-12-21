# Kitchen deliveries — mark delivered (owner decision, 21 Dec 2026)

Read PHASES.md, CHANGELOG.md and CLAUDE.md first. Show me a short plan, wait for my OK, then build LOCALLY.

## What to build
1. Kitchen portal: new "Deliveries" page (menu item after Allergies), default = today.
   - One row per order: customer name, area / pincode, meal type mark, meals count (×2 etc. once meals per day exists),
     allergies flag, status (Pending / Delivered / Not delivered).
   - Filter by area and by status; counts at the top: done / remaining / not delivered.
   - Designed for a phone first: large tap targets, readable at 375 px.
2. Status buttons:
   - Per row: "Delivered" and "Not delivered".
   - Multi-select: a checkbox on each row plus "Select all" (respects the current filter), then
     "Mark delivered" / "Mark not delivered" for the selected rows. Show how many will change and confirm.
   - Undo: any change can be undone for 15 minutes (single or bulk).
3. Recording: save status, time and the kitchen user for each order (audit trail).
   - The customer's "My meals" shows "Delivered" for that day.
   - "Not delivered" orders are flagged to admin (admin dashboard + the daily summary email) for OFFLINE handling.
     No automatic credit day, refund or extension.
   - Orders still Pending at 6:00 PM IST appear in the admin summary.
4. Access: only kitchen users and admins can see or change this. Customers can't. Server-side checks,
   nonces, no IDOR (a kitchen user can only change orders for the service date shown).

## Tests and checks
- Tests: single update, bulk update, select all with a filter, undo within/after 15 min, access for each role,
  "Not delivered" flag reaches the admin summary.
- Screenshots at 375 px and 1440 px in design/compare/kitchen-deliveries/.

## Deploy
Locally first and show me. After my OK: staging, then production. Never between 19:45 and 20:15 IST.
Update CHANGELOG.md and PHASES.md, commit, push main and uat.
