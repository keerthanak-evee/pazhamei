# Phases 7 and 8a prompt — Kitchen portal, menus and support replies

Phases 7 and 8a (simplified): kitchen portal, menus and support replies. Local only. Read CLAUDE.md, PHASES.md, and the Phase 7 and Phase 8 sections of docs/build-plan.md first.

Phase 2 (deployment) is paused. Build and test locally, and **don't deploy to staging or production**.

## Owner decisions (record them in PHASES.md and update docs/build-plan.md Phases 7 and 8 to match)

1. **The kitchen does NOT need "what to cook", production quantities, ingredient totals or allergen-vs-menu conflicts.** The kitchen only needs:
   - **counts of Veg, Non-Veg and Mixed** (today and tomorrow)
   - **a list of the orders that have allergies**, showing the customer's allergies as entered in their profile
   Allergy handling is done by the kitchen staff themselves; the system only shows the information.
2. **Drop from the plan:**
   - ingredient management and grams per meal
   - the ingredient → allergen mapping
   - the allergen conflict service
   - production sheets
   - ingredient totals
   - the substitutions queue
   Mark them "Not needed (owner decision)" in the build plan.
3. **Menus are still needed, for customers only:** the Meals page and the Plans page show the menu. Keep the menu admin simple.
4. **Menu rotation** is a setting, `menu_rotation_weeks`, from 1 to 4, default **1**, with a rotation anchor date.
5. **Only the administrator** uses wp-admin. Kitchen staff use the /kitchen portal pages.

## Working mode

Show me a short file plan and wait for "OK". After that, don't stop for questions; list your assumptions at the end. **The kitchen portal pages follow the prototype's Kitchen screens** in design/prototype-v2.html (find them, including hidden ones). Use only the parts that fit this simplified scope, and list what you left out. The admin screens are plain wp-admin.

## Part A: Menus (wp-admin)

1. **Meals (pz_meal):**
   - photo, short description
   - plate slot (grain, protein, gravy, vegetables, finish)
   - suitable meal types (Veg / Non-Veg / Mixed)
   - nutrition: kcal, protein, carbs, fat, fibre (all optional)
   - "contains" allergen tags, picked from the allergen list (for customer information only)
   - "Unavailable" switch
2. **Weekly template:** a grid of rotation week × Monday–Saturday × meal type × plate slot. Each cell holds a meal; only meals suitable for that meal type can be picked. Add a "copy week" helper.
3. **Dated menus:**
   - Generate drafts for the next weeks from the template, both with a button and with the existing Saturday 10:00 job.
   - Edit any date, then publish or unpublish it.
   - Customers see published menus only.
   - Every change is logged in change_log.
4. **Unavailable meal:** a simple helper that lists the future menus using the meal, and lets me swap in another meal of the same slot and type, with a warning for published or locked dates.

## Part B: Customer-facing menu

1. **Customer Meals page (pz/menu-week):** real published menus, showing the slot columns (Grain, Protein, Gravy, Vegetables, Finish), nutrition and the "contains" tags. The week switch follows the rotation. "Menu coming soon" when nothing is published.
2. **Plans page "Sample menu":** replace the static table with real published menu data. Visitors see no prices, and the design stays the same. "Menu coming soon" when empty.

## Part C: Kitchen portal (/kitchen, kitchen in-charge and admin)

1. **Dashboard:**
   - **Big counts for today and tomorrow:** Veg / Non-Veg / Mixed, plus the total. Tomorrow is shown as "provisional" before 20:00 and "confirmed" after the lock.
   - Small reference counts of skipped and paused days.
   - The data comes from wp_pz_daily_orders (after the lock) and wp_pz_schedule (before it).
2. **Allergy list (same page, or /kitchen/allergens):**
   - Every order for the chosen date (today or tomorrow) whose customer has allergies or special instructions.
   - Columns: customer name, area, meal type, allergies with severity, special instructions.
   - Severe allergies are highlighted.
   - Sorted by meal type, then name. Printable, with a clean print layout.
3. **Simplify the kitchen menu items:** Dashboard and Allergies only. Remove "Production sheet" and "Dispatch" from the Kitchen menu and the installer's page list. Trash those placeholder pages if they're still untouched.
4. **Delivery status buttons** (Packed / Out for delivery / Delivered / Failed): **leave them out for now.** List this in PHASES.md under Later as an open decision. The 23:30 auto-mark-delivered setting keeps the counts right without them.
5. **The 20:05 kitchen summary email** matches the dashboard: tomorrow's counts by meal type, plus the allergy list.

## Part D: Support ticket replies (wp-admin)

- A ticket list (filter by status), a ticket view, reply, and change status (open / answered / closed).
- A reply fires the existing Phase 6 ticket-reply email hook.
- The customer sees replies in /account/support.

## Local sample data

`wp pz seed --only=menus` creates realistic South Indian sample meals (with slots and "contains" tags) and one template week. Local only.

## Tests

PHPUnit:
- rotation week calculation
- template → draft generation
- publish visibility
- the unavailable-meal swap
- kitchen counts: before and after the lock, skipped and paused days excluded, today and tomorrow
- the allergy list includes only customers with allergies or instructions, and shows their severity
- kitchen access: kitchen role allowed, customer blocked
- ticket reply email fires once, and the reply is visible only to that customer
- the Plans page never shows prices

Browser checks at 1440 px and 375 px:
1. As admin: create a meal, fill a template week, publish next week.
2. As a customer: see the menu on the Meals and Plans pages.
3. As test_kitchen: see the counts and the allergy list; print preview.
4. As admin: reply to a ticket; the customer sees the reply, and the email arrives in Mailpit.

## Done when

- All tests pass.
- There are 0 block errors.
- Nothing scrolls sideways at 375 px.

## Finish

1. List your assumptions and what you left out of the prototype's kitchen screens.
2. Update PHASES.md, docs/build-plan.md and DATA-MODEL.md (include this prompt file).
3. Commit in logical steps.
4. Tag phase-7-done and phase-8a-done, and push main and the tags.
5. Don't deploy.
