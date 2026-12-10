# Feedback fixes — site review of 10 Dec 2026

Read PHASES.md and CLAUDE.md, then read docs/feedback/review-2026-12-10.md (19 review points).
Work LOCALLY only. Do not deploy to staging or production.
First show me a short plan (files you'll touch, new settings, new pages, tests) and wait for my OK.

---

## Owner decisions (10 Dec 2026)

### 1. Prices and the Subscribe button — NO CHANGE
- Keep the existing behaviour exactly as it is: public pages are price-free for everyone; a logged-in
  customer sees "Subscribe", which opens the portal's buy page with the plan pre-selected, where prices show.
- Only VERIFY (don't change unless broken): the Store API (/wp-json/wc/store/...), WC REST, product URLs,
  feeds and page source don't expose plan prices to anonymous visitors. Report what you checked.
- Checkout requires a logged-in, verified customer (see decision 2): turn off guest checkout and
  "create account at checkout" if they're on.

### 2. Sign up with email verification
- New editable WordPress page /register with a register block: name, email, mobile, password.
  Honeypot + rate limit (same approach as the enquiry form). Use WordPress core password handling only.
- Account is created with the customer role but marked unverified. A verification email is sent with a
  signed, single-use link that expires in 24 hours. "Resend link" option on the sign-in page.
- Unverified accounts cannot sign in to the portal or check out; they see a clear message with "Resend link".
- Existing users (test users, my admin account) count as verified.
- Header: "Sign in · Sign up". Sign-in page links to Sign up and the reverse.
- Verification email goes through our existing email classes and the sent log.
  Locally, I must be able to see the link (sent log is fine).
  Note: email DNS isn't fixed on production yet, so this will not be usable on production until it is.

### 3. Enquiry popup (instead of sending people to About Us)
- Every "Enquire" button opens an enquiry POPUP on the same page, with the plan pre-selected.
  No more jumping to /about-us/#contact.
- Short form: name, mobile, email, pincode/area, plan (pre-selected, changeable), message.
  Same handler, honeypot, rate limit and enquiries table as today. Success message inside the popup.
- Shareable link: any page URL with ?enquire=trial | 6-day | 26-day (e.g. /?enquire=6-day) opens the popup
  on load with that plan pre-selected.
- Popup must be accessible: focus moves into it, focus stays inside, Esc and a close button close it,
  focus returns to the button; full-screen on phones.
- Without JavaScript, the button still works as a normal link to the existing About Us contact form
  with the plan pre-selected (current behaviour is the fallback).
- About Us keeps its contact form as it is.

### 4. Pincode checker
- New setting "Served pincodes" (comma-separated) in Pazhamei Settings. Leave it EMPTY; I'll fill it on production.
- Small checker near the hero: "Yes, we deliver to 600032" or
  "Not yet in your area — leave your details", which opens the enquiry popup with the pincode pre-filled.
- Register and checkout: if the pincode isn't served, block with a clear message.
- If the setting is empty, hide the checker and don't block anything.

### 5. Delivery window
- New setting "Delivery window", default "12:00–1:00 pm" (owner will confirm the real one).
  Use this one value everywhere it appears (hero, footer, FAQ, emails). Remove other wording like "before 12:30".

### 6. Spelling
- "Chapati" everywhere (patterns, page content, menu text, emails). No "chapathi"/"chapathis".

### 7. One domain, one email
- Only pazhamei.com. Support email: support@pazhamei.com.
- Replace every pazhamei.in and pazhameifuelmeals.in in theme, plugin, patterns, page installer content,
  email From / Reply-To.
- New setting "Support email" (default support@pazhamei.com). Footer text AND mailto both come from it.
- Site emails From and Reply-To: support@pazhamei.com.

---

## Other fixes from the review

- Footer settings in Pazhamei Settings (all optional, item hidden when empty):
  FSSAI licence number ("FSSAI Lic. No. ..."), phone, WhatsApp number, Instagram URL, Facebook URL.
  Social icons link to the real URLs, open in a new tab, have aria-labels; no more href="#".
- Floating WhatsApp button (wa.me link with a short pre-filled message), bottom right on storefront pages only
  (not kitchen/admin portals). Hidden if the number is empty. Tap-to-call icon in the mobile header.
- Comments: remove the Comments block from templates and close comments on pages and posts by default.
  On WordPress.com, Jetpack adds its own comment form — DON'T run anything on the servers; list the exact
  WP-CLI commands/settings for staging and production in your report.
- Veg / non-veg marks: standard square-dot icon as inline SVG (green = veg, brown/red = non-veg, both for Mixed)
  on the meal type cards, plan cards, menu items, and kitchen counts.
- Replace the text symbols ✧ and ❧ with inline SVG icons that look the same as the prototype.
- Alt text: meaningful alt on content images (the "What's cooking" day cards, "How the plans work" steps,
  dish images use the dish name). Empty alt only for purely decorative images.
- Share tags: title "Pazhamei — Tamil lunch delivery in Chennai", a proper description, and a share image
  (new setting, default = hero image). On WordPress.com, Jetpack outputs these tags — fix them through
  Jetpack's filters/settings so there are no duplicates. Locally Jetpack may not exist; handle both.
- "What's cooking" section: add a "View this week's menu" link to the Meals page. When a published menu
  exists, show dishes with calories/protein/carbs/fat; otherwise keep "Menu coming soon".
- Testimonials: hide the whole section automatically while any testimonial still contains "[EDIT".
  I'll put real ones in on production.
- Do NOT touch the noindex tag — it's there because the site is Private; it goes at go-live.
- List every other "[EDIT" / "[REPLACE" text a customer can still see, with the page name. Don't invent content.

---

## Rules
- Pages may already be edited on production: keep the installer's current behaviour (skip edited pages)
  and list any page that needs a manual change on production.
- Do not refresh the policy pages (terms, privacy-policy, refund-policy, delivery-policy).
- Tests: price check for anonymous (Store API + REST), the verification flow (link valid/expired/reused,
  unverified can't check out), pincode check, enquiry popup pre-fill (button and ?enquire= link),
  settings fallbacks when empty.
  All existing tests must still pass.
- Visual check at desktop and phone width against the prototype; screenshots in design/compare/feedback/.
- Update CLAUDE.md business rules: checkout needs a verified account; sign up with email verification;
  Enquire opens a popup with the plan pre-selected; one domain and one support email.
  Update docs/build-plan.md and PHASES.md.
- Commit and push to main. Don't touch uat. Don't deploy.

## Report
1. What changed, page by page.
2. Settings I need to fill on production (with where to find them).
3. Server commands for comments/Jetpack that I'll approve later.
4. Remaining [EDIT]/[REPLACE] text.
5. Anything you weren't sure about.
