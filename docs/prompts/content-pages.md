# Content pages — About Us, FAQ and the four policies (owner text, 17 Dec 2026)

Read PHASES.md and CLAUDE.md first. Then read the two PDFs in docs/content/:
- docs/content/about-us-and-faqs.pdf  → About Us page (pages 1–2) and FAQ page (pages 3–5)
- docs/content/website-policies.pdf   → Terms & Conditions, Privacy Policy, Refund & Cancellation Policy, Delivery Policy

First show me a short plan (which page gets which section, any new setting, the replacements below in place),
then wait for my OK. Work LOCALLY first.

---

## Rules for the text
- Use the owner's text EXACTLY as written, except for the replacements listed below. Don't reword, shorten or "improve".
- Keep everything in the PDFs, including the packaged food products sections (owner's decision).
- Leave out the internal notes, which are not for customers:
  - Policies PDF page 1: "This document is a simple customer-facing policy draft..." and the "IMPORTANT: The policies should be reviewed..." paragraph. The page 1 cover block (brand, website, support, address) is not a page either.
  - About/FAQ PDF last page: "Before publishing, keep product ingredients, allergen details..." note.
- Support email and phone/WhatsApp: wherever the text shows support@pazhamei.com or 9884210108, use the live
  Settings values (the data-pz spans you built), so they stay correct if they change.
  Do not change the Settings values yourself; I'll set them on each site.
- Keep the Tamil words in "The meaning behind our name" (பழமை  மெய்) exactly; make sure they display correctly (UTF-8, our font fallback).
- Keep the "Effective date: 17 December 2026" lines as written.
- Address (registered office): Flat No. 2, Plot No. 1051, I Block, 35th Street, Anna Nagar, Chennai 600040 — use as written.
- "View PAZHAMEI location on Google Maps" / "Google Maps location": add an optional Settings field
  "Google Maps link". Show the link only when it's filled; otherwise hide the line. Don't invent a URL.

## Layout
- About Us: our existing About Us design and blocks (headings, sections, the contact block at the end).
  Keep the existing contact form on About Us. Replace any remaining [EDIT] text with the PDF content.
- FAQ: our existing FAQ accordion, grouped under the three headings: Meal subscriptions,
  Packaged food products, Orders and customer support. Intro paragraph at the top.
- Policies: one page each (terms, privacy-policy, refund-policy, delivery-policy), our policy page layout,
  numbered headings as in the PDF. Replace the old starter text and all [EDIT] placeholders completely.
- All pages stay editable in the block editor.

## Replacements (owner decision: describe the app's actual skip/pause logic)
Check the app's real rules first (cut-off time, how Monday's cut-off works with Sunday off,
pause until resume, end date extension) and make these sentences match the code exactly. Tell me if any
sentence below is wrong for the app.

1. FAQ, "Can I skip or pause a meal?" — replace the answer with:
   "Yes. You can skip a day or pause your plan from your account until 8:00 PM on the day before. The change
   shows in your account straight away. After the cut-off, the next day's meal is already being prepared and
   can't be changed. Skipped and paused days are added to the end of your plan, so you don't lose any meals."

2. Terms & Conditions, section "Skipping or pausing a subscription" — replace the paragraph with:
   "You can skip a scheduled meal or pause your subscription from your PAZHAMEI account until 8:00 PM on the
   previous day. Changes made before the cut-off take effect immediately and are shown in your account. After
   the cut-off, the next day's meal is already being prepared and can't be changed. Skipped and paused days
   are added to the end of your plan."

3. Refund & Cancellation, section "Meal subscriptions" — replace only the first two sentences with:
   "You can skip or pause a scheduled meal from your account until 8:00 PM on the previous day. Skipped and
   paused days are added to the end of your plan."
   Keep: "A skip or pause request is not the same as cancelling the full subscription. Subscription payments
   are not ordinarily refundable once the subscription is confirmed or commenced."

4. Delivery Policy, section "Subscription delivery changes" — replace with:
   "You can skip or pause a delivery from your account until 8:00 PM on the previous day. After the cut-off,
   the next day's meal is already being prepared and can't be changed. Skipped and paused days are added to
   the end of your plan."

Everything else (veg/non-veg wording, 1-day plan wording, delivery charges wording) stays exactly as in the PDF.

## Check and report (don't fix these yourself; list them)
- Any other sentence in the PDFs that the app doesn't support, for example: ordering for someone else
  (separate recipient name/phone at checkout?), changing the delivery address (can customers do it in their
  account?), payment methods, order tracking, packaged products (no shop exists yet).
- Any remaining [EDIT] / [REPLACE] text on these six pages.
- Links: FAQ "Where can I read your website policies?" and Refund/Delivery mentions should link to the real pages.

## Deploying
- Locally: update the six pages, check at 1440 and 375 px, 0 PHP errors, tests pass.
  Screenshots in design/compare/content/.
- After my OK: staging, then production. These pages are content, so on staging and production update them
  with WP-CLI (wp post update with the new content), page by page, after a CHECKPOINT with me before production.
  Keep the old content in revisions. Don't run install-pages for these pages.
- Production stays Private, Store open stays off. Avoid 19:45–20:15 IST.
- Update PHASES.md (policy pages now hold owner text; installer must keep skipping them), commit and push.
