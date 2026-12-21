# Pazhamei data model

Reference for every custom table and option. Update this file in the same commit as any table change (see `CLAUDE.md`).
Source: `docs/build-plan.md`, Phase 3 "Tables". The WordPress prefix is shown as `wp_`.

**Status (plugin 0.10.0, kitchen deliveries, 21 Dec 2026):** every table below **exists**. The installer creates them with `dbDelta`; it runs on `plugins_loaded` whenever `PZ_VERSION` is newer than the stored `pz_version`. Every table is **InnoDB**: transactions and `SELECT … FOR UPDATE` depend on it. The installer converts any `wp_pz_*` table that isn't InnoDB, and `wp pz tables` shows each table's engine.

Conventions: dates are `date` columns holding IST dates (`Y-m-d`); times are `datetime` in IST from `Clock::now()`. Statuses are `varchar` (not `ENUM`) so new values never need a table rebuild; the allowed values are listed here and in `includes/Domain/*Status.php`. All SQL lives in `includes/Repositories/`.

## Tables

| Table | Holds | Status | Definition |
|---|---|---|---|
| `wp_pz_subscriptions` | One row per purchased pack (one per order line: a meal type × lunches a day) | exists (0.3.0) | `SubscriptionRepository` |
| `wp_pz_schedule` | One row per pack per date (0.9.0; was one per customer per date) | exists (0.3.0) | `ScheduleRepository` |
| `wp_pz_pauses` | Pause ranges | exists (0.3.0) | `PauseRepository` |
| `wp_pz_daily_orders` | Frozen kitchen orders (made by the 20:00 lock job) | exists (0.3.0) | `DailyOrderRepository` |
| `wp_pz_holidays` | Kitchen closed dates | exists (0.3.0) | `HolidayRepository` |
| `wp_pz_change_log` | Every change, with before/after values | exists (0.3.0) | `ChangeLogRepository` |
| `wp_pz_customer_profiles` | Mobile, dietary preference, instructions, zone, and the two email opt-ins (0.6.0); also the per-customer lock row | exists (0.3.0), opt-ins 0.6.0 | `ProfileRepository` |
| `wp_pz_trial_claims` | Who has had a trial, by account, mobile and address (rule 10). A claim is never deleted: "Allow another trial" revokes it (0.5.0) | exists (0.3.0), revoke columns 0.5.0 | `TrialClaimRepository` |
| `wp_pz_email_log` | One row per email sent, UNIQUE per event, customer and reference, so reruns and repeated events never send twice (Phase 6) | exists (0.5.0) | `SentLogRepository` |
| `wp_pz_customer_allergens` | A customer's allergens, with severity (`mild`, `moderate`, `severe`), edited on /account/profile | exists (0.3.0), used from Phase 4 | `CatalogSchema`, `AllergenRepository` |
| `wp_pz_allergens` | Allergen list; the installer seeds 10 starter allergens (0.4.0) | exists (0.3.0), used from Phase 4 | `CatalogSchema`, `AllergenRepository` |
| `wp_pz_ingredients` | Ingredient list. **Not needed (owner decision, Phase 7):** kept empty, never read | exists (0.3.0), unused | `CatalogSchema` |
| `wp_pz_ingredient_allergens` | Ingredient → allergen map. **Not needed (owner decision, Phase 7):** a meal's "contains" tags are post meta now | exists (0.3.0), unused | `CatalogSchema` |
| `wp_pz_meal_ingredients` | Meal → ingredient, with grams. **Not needed (owner decision, Phase 7).** Older local sample rows may remain; nothing reads them | exists (0.3.0), unused | `CatalogSchema` |
| `wp_pz_menu_templates` | Weekly template: one meal per cell, rotation week × weekday × meal type × plate slot (0.7.0) | exists (0.3.0), reshaped and used 0.7.0 | `CatalogSchema`, `MenuRepository` |
| `wp_pz_menus`, `wp_pz_menu_items` | Menu for a real date × meal type, draft or published, one item per plate slot (`slot`, 0.7.0). Customers see published menus only (/account/meals, /plans). Entered in Pazhamei → Menus (Phase 8a; local sample data: `wp pz seed --only=menus`) | exists (0.3.0), slot 0.7.0 | `CatalogSchema`, `MenuRepository` |
| `wp_pz_menu_template_photos` | Lunch photo of a template day: rotation week × weekday × meal type → attachment ID (UNIQUE `day_type`). Copied into `wp_pz_menus.photo_id` when drafts are generated; also the fallback for dates without a photo (0.11.0) | 0.11.0 | `CatalogSchema`, `MenuRepository` |
| `wp_pz_substitutions` | Requested meal swaps and their approval. **Not needed (owner decision, Phase 7):** the owner swaps meals directly (Replace a meal) | exists (0.3.0), unused | `CatalogSchema` |
| `wp_pz_enquiries` | Storefront enquiries | exists (0.2.0) | `EnquiryRepository` |
| `wp_pz_delivery_notes` | The admin's follow-up note for one customer on one day, shown on /manage/deliveries (0.14.0): `customer_id`, `service_date`, `note` (500), `updated_by`, `updated_at`; UNIQUE `customer_day`; an empty note deletes the row | 0.14.0 | `DeliveryNoteRepository` |
| `wp_pz_delivery_areas` | Pincodes we deliver to: area name, delivery charge per day, active (0.9.0; replaces the "Served pincodes" setting) | exists (0.9.0) | `DeliveryAreaRepository` |
| `wp_pz_support_tickets`, `wp_pz_support_messages` | Customer support threads (raised on /account/support; the owner replies in Pazhamei → Support, Phase 8a) | exists (0.4.1) | `SupportRepository`, `SupportDbStore` |

## wp_pz_subscriptions (packs)

| Column | Type | Notes |
|---|---|---|
| `id` | bigint unsigned, auto increment | Primary key |
| `customer_id` | bigint unsigned | WordPress user ID |
| `order_id` | bigint unsigned | WooCommerce order (HPOS) |
| `order_item_id` | bigint unsigned, **UNIQUE** | The order line; a repeated payment webhook can't create a second pack. The packs of one `order_id` are one **order**: they start together and share every day (rule 5) |
| `product_id` | bigint unsigned | Variation ID |
| `plan_code` | varchar(10) | `TRIAL`, `D6`, `D26` |
| `meal_type` | varchar(10) | `VEG`, `NONVEG`, `MIXED`. Admin may change it (unlocked days only) |
| `quantity` | smallint unsigned, default 1 | Lunches of this meal type a day: the order line's quantity, 1–5 (setting `max_lunches_per_order`; 0.9.0). Packs from before 0.9.0 have 1 |
| `total_meals` | smallint unsigned | Delivery **days** of the pack: 1, 6 or 26, plus credited days. Each day brings `quantity` lunches |
| `consumed_meals` | smallint unsigned | Rows `delivered` or `failed`; recounted by the jobs |
| `requested_start` | date, NULL | Start date picked at checkout |
| `start_date`, `end_date` | date, NULL | First and last meal (rule 8). Set only by `reflow()`. NULL while the pack has no dates (queued behind an open-ended pause) |
| `status` | varchar(20) | `active`, `queued`, `paused`, `completed`, `cancelled`, `refunded` |
| `renewed_from_id` | bigint unsigned, NULL | The pack this one queued behind |
| `created_at`, `updated_at` | datetime | IST |

Indexes: `UNIQUE order_item_id`, `KEY customer_status (customer_id, status)`, `KEY order_id`.

## wp_pz_schedule (one row per pack per date)

| Column | Type | Notes |
|---|---|---|
| `id` | bigint unsigned, auto increment | Primary key |
| `customer_id` | bigint unsigned | |
| `service_date` | date | |
| `subscription_id` | bigint unsigned | Pack the day belongs to |
| `meal_type` | varchar(10) | Copied from the pack; frozen once locked |
| `status` | varchar(20) | `scheduled`, `skipped`, `paused`, `locked`, `delivered` (the kitchen marked it), `unconfirmed` (the 23:30 job closed it unmarked; 0.10.0), `failed`, `holiday_cancelled` |
| `source` | varchar(10) | `initial` (first reflow after purchase), `reflow`, `admin` |
| `created_at`, `updated_at` | datetime | IST |

Indexes: **`UNIQUE pack_date (subscription_id, service_date)`** (rule 5, 0.9.0), `KEY customer_date (customer_id, service_date)` (was UNIQUE before 0.9.0; the installer drops the unique index and dbDelta adds the plain one, no row changes), `KEY date_status (service_date, status)`, `KEY subscription_id`.

An order with Veg × 2 and Non-Veg × 1 has two rows on each of its days (one per pack). Skip, undo, pause, holidays and "failed" change every row of the customer on that date: the order's lunches arrive together. Orders never share a day: `reflow()` walks one order after another, and any kept row on a date (locked, skipped, delivered…) keeps every other order off it.

`reflow()` only deletes or rewrites `scheduled` and `paused` rows on unlocked dates; rows are matched by date and pack. Rows that use up a meal: `scheduled`, `locked`, `delivered`, `failed`. `holiday_cancelled` gives the meal back to the pack.

## wp_pz_pauses

| Column | Type | Notes |
|---|---|---|
| `id` | bigint unsigned, auto increment | Primary key |
| `subscription_id` | bigint unsigned | Pack that was current when the pause was made |
| `customer_id` | bigint unsigned | A pause blocks all of the customer's deliveries in its range |
| `start_date` | date | First paused day (unlocked when created) |
| `end_date` | date, NULL | Last paused day (included). NULL = open-ended: lasts until resumed, no auto-resume (rule 7) |
| `status` | varchar(20) | `active`, `ended` (resumed, or past its end date), `cancelled` (resumed before it began) |
| `created_by` | bigint unsigned | User who paused |
| `created_at` | datetime | IST |

Indexes: `KEY customer_id`, `KEY status`.

## wp_pz_daily_orders (frozen kitchen orders)

| Column | Type | Notes |
|---|---|---|
| `id` | bigint unsigned, auto increment | Primary key |
| `schedule_id` | bigint unsigned, **UNIQUE** | One order per locked schedule row, so the lock job is safe to rerun |
| `subscription_id`, `customer_id` | bigint unsigned | |
| `service_date` | date | |
| `meal_type` | varchar(10) | |
| `quantity` | smallint unsigned, default 1 | The pack's lunches a day, copied at lock time. Kitchen counts add these up |
| `menu_id` | bigint unsigned, NULL | Menu snapshot (Phase 7–8); NULL until menus exist |
| `address_json` | text | Delivery address snapshot: the customer's saved address (WooCommerce billing address, edited on /account/profile), or the pack's order if the account has none. Taken at 20:00, so a change applies from the next unlocked day From 0.12.0 it also holds `landmark` (the optional Landmark, the billing `address_2`) and `area` (the area name from Delivery areas for the pincode); the kitchen list shows the area and the landmark separately. Older snapshots have neither key, and their `address_2` is read as the locality. |
| `allergens_json` | text | Customer allergens at lock time |
| `instructions` | text | Delivery instructions at lock time |
| `status` | varchar(20) | `confirmed` (= pending), `delivered`, `unconfirmed` (closed at 23:30 without a kitchen mark), `failed` (shown as Not delivered), `cancelled` (holiday declared after the lock). `preparing`, `packed`, `out_for_delivery` are unused |
| `marked_at`, `marked_by` | datetime NULL, bigint unsigned | When and which kitchen user marked the order delivered or failed (0.10.0). Cleared by Undo (15 minutes). Unconfirmed closes leave them empty; the change log has the full trail |
| `generated_at`, `updated_at` | datetime | IST |

Indexes: `UNIQUE schedule_id`, `KEY date_meal (service_date, meal_type)`, `KEY customer_id`.

## wp_pz_holidays

`id`, `holiday_date` (date, **UNIQUE**), `label` (varchar 100), `created_by`, `created_at`.

## wp_pz_change_log

| Column | Type | Notes |
|---|---|---|
| `id` | bigint unsigned, auto increment | Primary key |
| `entity_type` | varchar(20) | `subscription`, `schedule`, `pause`, `holiday`, `customer`, `job` (later /manage steps add `setting`, `coupon`, `area`, `enquiry`, `staff`, `delivery_note`, `email`) |
| `entity_id` | bigint unsigned | ID of that thing (customer ID for `customer`, 0 for `job`) |
| `action` | varchar(40) | e.g. `activated`, `skipped`, `skip_undone`, `paused`, `resumed`, `reflow`, `locked`, `delivered`, `failed`, `meal_credited`, `meal_type_changed`, `cancelled`, `refunded`, `holiday_added`, `lock_run` |
| `old_json`, `new_json` | longtext, NULL | Values before and after |
| `actor_id` | bigint unsigned | User ID; 0 for the system |
| `actor_role` | varchar(20) | `customer`, `admin`, `kitchen`, `system`, `cli` |
| `reason` | varchar(255) | Free text |
| `ip` | varchar(45) | Client IP for web requests, empty otherwise |
| `created_at` | datetime | IST |

Indexes: `KEY entity (entity_type, entity_id)`, `KEY created_at`.

## wp_pz_customer_profiles

`id`, `customer_id` (**UNIQUE**), `mobile` (varchar 10, last 10 digits), `dietary_preference`, `instructions` (text), `zone`, `pincode` (varchar 6), `remind_tomorrow` (tinyint, default 0: the 6 PM reminder is opt-in), `remind_renewal` (tinyint, default 1: the "plan is about to end" reminder is opt-out), `created_at`, `updated_at`. Every schedule change first runs `SELECT … FOR UPDATE` on the customer's profile row, so changes for one customer (a skip at 19:59 and the 20:00 lock job) never interleave.

## wp_pz_trial_claims

`id`, `customer_id`, `subscription_id`, `mobile_key` (last 10 digits), `address_key` (`pincode|house` from `TrialIdentity`), `created_at`, and from 0.5.0 the audit fields `revoked_at` (NULL while live), `revoked_by` (admin user ID, 0 if not revoked) and `revoke_reason`. Indexes on `customer_id`, `mobile_key`, `address_key`. Written when a trial pack is activated; checked at checkout (rule 10). The admin action "Allow another trial" revokes the customer's live claims (the row stays); the eligibility check (account, mobile, address) ignores revoked claims. It is written to `wp_pz_change_log` as `trial_allowed_again`.



## Catalogue tables (created in 0.3.0; menus reshaped in 0.7.0)

```
wp_pz_allergens (id, name UNIQUE, created_at)
wp_pz_customer_allergens (id, customer_id, allergen_id, severity, created_at, UNIQUE (customer_id, allergen_id))
wp_pz_ingredients (id, name UNIQUE, unit, created_at)
wp_pz_ingredient_allergens (id, ingredient_id, allergen_id, UNIQUE (ingredient_id, allergen_id))
wp_pz_meal_ingredients (id, meal_id, ingredient_id, grams, UNIQUE (meal_id, ingredient_id))
wp_pz_menu_templates (id, rotation_week 1-4, weekday 1-6, meal_type, slot, meal_id, sort_order,
    UNIQUE cell (rotation_week, weekday, meal_type, slot))          -- 0.7.0; old key weekday_type_meal dropped
wp_pz_menus (id, menu_date, meal_type, status draft|published, version, published_by, published_at,
    photo_id (0.11.0, attachment ID, 0 = none), created_at, updated_at, UNIQUE (menu_date, meal_type))
wp_pz_menu_items (id, menu_id, meal_id, slot, sort_order, UNIQUE (menu_id, meal_id))   -- slot 0.7.0
wp_pz_substitutions (id, menu_id, original_meal_id, replacement_meal_id, reason, status pending|approved|rejected,
    requested_by, decided_by, decided_at, created_at)
```

Not needed (owner decision, Phase 7): `wp_pz_ingredients`, `wp_pz_ingredient_allergens`, `wp_pz_meal_ingredients` and `wp_pz_substitutions`. They stay (no destructive drop) but nothing writes or reads them.

Plate slots (`slot`): `grain`, `protein`, `gravy`, `vegetables`, `finish` (`Domain\MealSlots`). Menu status: `draft` or `published` (`Domain\MenuBoard`). Every menu and template change is logged in `wp_pz_change_log` (entity `menu` or `menu_template`; actions `menu_drafted`, `menu_created`, `menu_edited`, `menu_published`, `menu_unpublished`, `meal_swapped`, `template_saved`, `template_copied`, `menu_photo_changed`).

`meal_id` columns hold `pz_meal` post IDs. The `pz_meal` post type (`Admin\MealPostType`, administrators only, not public): title, excerpt (short description), featured image (photo), and meta `_pz_slot`, `_pz_meal_types` (array of VEG/NONVEG/MIXED), `_pz_kcal`, `_pz_protein_g`, `_pz_carbs_g`, `_pz_fat_g`, `_pz_fibre_g` (all optional), `_pz_contains` (array of `wp_pz_allergens` IDs, customer information only) and `_pz_unavailable` (0/1). Local sample meals carry `_pz_sample` (`dish-<key>`).

## wp_pz_enquiries (exists, Phase 1)

One row per enquiry from the enquiry form on `/about-us/#contact` (`pz/enquiry-form` → `POST /wp-json/pz/v1/enquiries`). Definition: `EnquiryRepository::schema()`.

| Column | Type | Notes |
|---|---|---|
| `id` | bigint unsigned, auto increment | Primary key |
| `name` | varchar(100) | Required |
| `mobile` | varchar(10) | Required. Stored as the last 10 digits (no +91 or leading 0), like the trial check (rule 10) |
| `email` | varchar(100) | Optional, `''` if not given |
| `area` | varchar(100) | Optional |
| `pincode` | varchar(6) | Required, 6 digits |
| `plan_interest` | varchar(20) | `trial`, `6-day`, `26-day` or `not-sure` |
| `meal_type` | varchar(10) | `VEG`, `NONVEG`, `MIXED`, or `''` (not sure) |
| `preferred_start` | date, NULL | Optional. After today, within 60 days, never a Sunday |
| `message` | text | Optional, up to 1000 characters, `''` if empty |
| `source_page` | varchar(255) | URL of the page the form was on |
| `status` | varchar(20) | `new` (default), later `contacted`, `converted`, `closed` (Phase 8) |
| `assigned_to` | bigint unsigned, NULL | Staff user ID (Phase 8) |
| `notes` | text, NULL | Staff notes (Phase 8) |
| `created_at` | datetime | IST, from `Clock::now()` |

Indexes: `PRIMARY KEY (id)`, `KEY status_created (status, created_at)`, `KEY mobile (mobile)`.

Not stored: the visitor's IP address. The rate limit (5 per 15 minutes) keeps only a salted hash of the IP, in a transient `pz_rl_enquiry_<hash>` that expires after 15 minutes.


## wp_pz_delivery_areas (0.9.0)

One row per pincode, managed in Pazhamei → Delivery areas (add, edit, turn off or on, CSV import and export; `Services\DeliveryAreaService`, rules in `Domain\DeliveryAreas`). Rows are never deleted: old orders name them.

| Column | Type | Notes |
|---|---|---|
| `id` | bigint unsigned, auto increment | Primary key |
| `pincode` | varchar(6), **UNIQUE** | 6 digits |
| `area` | varchar(100) | Area name shown to customers ("Yes, we deliver to Porur", "Delivery to Porur · 26 days × ₹20") |
| `charge_per_day` | int unsigned, default 0 | Whole rupees. Delivery = charge per day × plan days, once per order (not per lunch). 0 = free |
| `active` | tinyint, default 1 | Only active rows are served |
| `created_at`, `updated_at` | datetime | IST |

Indexes: `UNIQUE pincode`, `KEY active`.

Who uses it (owner, 21 Dec 2026): checkout delivers only to active pincodes (an empty table serves nobody). Sign-up and the profile address accept any pincode while there are no active rows, and check the table once there are. The public pincode checker is hidden while there are no active rows. The installer moved any old `delivery_pincodes` setting into the table once (area = the pincode, charge 0) and emptied the setting.

## Not tables

- **Meals** are a custom post type, `pz_meal` (Phase 4, details in Phase 8a), so photos and descriptions use the media library. Meta: see the catalogue tables above.
- **Support replies** are rows in `wp_pz_support_messages` with `author_role` = `staff` (the customer's own are `customer`).

## Options

| Option | Holds |
|---|---|
| `pz_settings` | `cutoff_time` (`20:00`), `trial_enabled` (false), `trial_price` (0, rupees), `auto_mark_delivered` (true), `service_days` (`mon`–`sat`), `delivery_pincodes` (before 0.9.0 the "Served pincodes"; moved into `wp_pz_delivery_areas` by the installer and kept empty), `max_lunches_per_order` (5: lunches a day in one order, 0.9.1), `start_max_days` (30: latest start date, days from today, 0.9.1), `store_open` (false), the contact and sharing settings `delivery_window` (`12:00–1:00 pm`), `support_email` (`support@pazhamei.com`), `phone`, `whatsapp`, `fssai`, `instagram_url`, `facebook_url`, `share_image_id` (0 = the hero photo) and `share_description` (empty = default; feedback fixes, 10 Dec 2026), the Phase 6 reminder numbers, `menu_rotation_weeks` (1, 1 to 4) and `menu_rotation_anchor` (a day in rotation week 1; 0.7.0), and the Kitchen story card on the customer Dashboard `story_title` (empty = card hidden), `story_text`, `story_link`, `story_image_id` (0.12.0), and `plan_texts` (plan code => name and short text typed in /manage/plans, empty = the names in Domain\Plans, 0.14.0). `max_pause_days` was removed in 0.3.0 (pauses have no limit) |
| `pz_version` | Plugin version last installed; the installer upgrades when `PZ_VERSION` is newer |
| `pz_nav_menus` | Portal → `wp_navigation` post ID for the four header menus |
| `_transient_pz_rl_enquiry_<hash>` | Enquiry rate limit: recent attempt times for one hashed IP. Expires after 15 minutes (Phase 1) |
| `pz_fake_now` | Fake IST time (`Y-m-d H:i:s`) set by `wp pz time` for testing. Used only when the environment type is `local` (a `PZ_FAKE_NOW` constant overrides it); ignored with a warning elsewhere (Phase 3) |
| `pz_mail_failures` | The last 50 failed email sends (time, subject, error; no recipient), written on `wp_mail_failed`, read by the admin Dashboard (0.13.0) |
| `pz_jobs_scheduled` | Signature of the jobs last scheduled in Action Scheduler: plugin version, schedule kind (`cron`, Phase 2), the daily IST times and the weekly Saturday 10:00 drafts job (0.7.0). A change reschedules them |

## Post meta

| Meta key | On | Holds |
|---|---|---|
| `_pz_portal` | pages | `storefront`, `customer`, `kitchen` or `admin`. Empty means "inherit from parent page". |
| `_pz_media_key` | attachments | Name of a storefront photo (e.g. `hero-lunch`), set by `wp pz install-pages`. Theme patterns and `pz/plan-cards` find photos by it (Phase 1). |
| `_pz_starter_hash` | storefront pages | Fingerprint of the starter content `wp pz install-pages` gave the page, so an unedited page can be refreshed (Phase 1). |

## User meta (sign-up verification, 10 Dec 2026)

| Meta key | Holds |
|---|---|
| `_pz_email_verified` | `0` for an account made at `/register` until its email is confirmed, then `1`. Missing (accounts made before this) counts as verified. |
| `_pz_email_verify` | The outstanding confirmation link: `hash` (HMAC-SHA256 of the secret; the secret itself is only in the email) and `expires` (Unix time, 24 hours). Deleted once used; replaced when a new link is sent. |

Transients `pz_rl_signup_<hash>` and `pz_rl_verify_<hash>` rate-limit sign-ups and "Resend link" requests.

## Product meta (plan products, Phase 3)

Plan products are normal WooCommerce products (posts), created by `wp pz install-products`.

| Meta key | On | Holds |
|---|---|---|
| `_pz_plan_code` | variable product | `TRIAL`, `D6` or `D26` |
| `_pz_meals` | variable product | 1, 6 or 26 |
| `_pz_meal_type` | variation | `VEG`, `NONVEG` or `MIXED` (the variation's "Meal type" attribute is Veg / Non-Veg / Mixed) |

"Sold individually" is **off** on the plan products from 0.9.1 (option `pz_plan_products_version` records that the one-time change ran), because the line quantity is lunches a day.

## Order meta (HPOS, Phase 3)

Read and written only through `$order->get_meta()` / `update_meta_data()`.

| Meta key | Holds |
|---|---|
| `_wc_other/pazhamei/start-date` | Start date from the block checkout's additional field `pazhamei/start-date` (written by WooCommerce) |
| `_pz_start_date` | Start date from the classic checkout (and `wp pz simulate-order`). Activation reads this first, then the block field. Empty when the customer's plan was on an open-ended pause at purchase (the new plan starts after they resume) |
| `_pz_delivery` | The delivery line, fixed at purchase (0.9.1): `pincode`, `area`, `per_day`, `days`, `total`, `label`. Also on the order as a fee line "Delivery to <area> · <days> days × ₹<per day>" (not taxable; coupons never discount it). Skips, pauses and address changes never change it |
| `_pz_lunches` | Lunches a day by meal type, e.g. `{"VEG":2,"NONVEG":1}` (0.9.1) |

Order lines: one line per meal type, **quantity = lunches a day** (1–5 in total, one plan length per order). Each line becomes a pack.
Each order line also carries the item meta "Lunches" ("2 a day · 12 in all"), shown only in wp-admin (customers see "Veg / 2 × ₹900"). Amounts are whole rupees: WooCommerce runs with 0 price decimals (set in code by `Woo/PriceFormat`, 0.9.2), so order totals, line totals and discounts are stored without paise. Orders before 0.9.2 keep their stored values.

## wp_pz_support_tickets and wp_pz_support_messages (0.4.1)

A ticket is a thread: the customer's first message, then replies.

```
wp_pz_support_tickets  (id, customer_id, topic, about_date DATE NULL, status, created_at, updated_at,
                        KEY (customer_id, created_at), KEY (status, created_at))
wp_pz_support_messages (id, ticket_id, author_id, author_role, body TEXT, created_at, KEY (ticket_id))
```

- `topic`: `delivery`, `meal`, `schedule`, `payment`, `account`, `other` (`Domain\TicketInput::TOPICS`).
- `status`: `open`, `answered`, `closed`. New tickets are `open`; admin replies (Phase 8) set `answered`.
- `author_role`: `customer` or `admin`.
- Each new ticket emails the site admin (`Emails\SupportAdminEmail`). A customer can raise at most 10 tickets in 24 hours.
