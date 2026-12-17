# Answers to your content-pages plan (17 Dec 2026)

Go ahead with your plan, with your suggested answers to questions 2 (keep the route steps and green band as
design; drop the old philosophy tiles) and 3 (page titles without numbers).
The owner also sent a website information checklist: docs/content/website-information-checklist.pdf.
Apply everything below on top of the plan.

---

## A. Kitchen location (your question 1)
- The kitchen is in PORUR, not Guindy. Replace "Guindy" everywhere (About Us hero and route heading,
  sign-in panel, /account, anywhere else in theme, plugin, patterns and emails) with "Porur".
- Never publish the kitchen street address or a kitchen map link.
- Anna Nagar is the registered office only (as in the PDFs).

## B. Settings values
These are public details. Set them locally and on staging now; on production at the checkpoint.
- Phone: 9884210108
- WhatsApp: the owner gives a link, not a number: https://wa.me/message/G6LLF2WR5MEIC1
  Let the WhatsApp setting accept either a number or a wa.me link, and use it for the floating button and
  the contact rows.
- Instagram: https://www.instagram.com/pazhamei_/
- Facebook: https://www.facebook.com/share/19whTcw8KS/
- Delivery window: "by 11:30 AM" (Monday to Saturday). Check every sentence that uses the delivery-window
  span still reads naturally with this value; adjust the words around the span where needed.
- New setting "Support hours": 8:00 AM to 6:00 PM. Show it in the About Us contact row, the FAQ / 8 pm panel,
  and wherever the old hours [EDIT] was.
- Leave EMPTY (so they stay hidden): FSSAI number, Google Maps link, Served pincodes.

## C. Cut-off time
- Show the cut-off time from the cutoff_time setting (a data-pz span) instead of typing "8:00 PM", in all four
  replacements and in the 8 pm rule panel, so the text follows the setting.

## D. FAQ wording (match the app's existing logic)
1. Skip/pause answer (replacement 1): add at the end
   "You can undo a skip until the cut-off. A pause lasts until you resume it."
2. "Can I change my delivery address?" → replace the answer with:
   "Yes. Update your delivery address in your account. The change applies from the next day that isn't locked.
   Delivery is available only to serviceable PIN codes."
3. "Can I order a subscription for someone else?" → replace the answer with:
   "Yes. Set the delivery address and phone number in your account to the recipient's details."
4. New question "Do your foods contain allergens?" under "Orders and customer support", with the owner's
   allergen statement word for word (checklist PDF, section 7).

## E. Legal entity
- Legal entity: PAZHAMEI PRIVATE LIMITED, registered office Flat No. 2, Plot No. 1051, I Block, 35th Street,
  Anna Nagar, Chennai 600040.
- Add to the start of the Terms: "pazhamei.com is operated by PAZHAMEI PRIVATE LIMITED, a private limited
  company with its registered office at [address]." Add the same "who we are" line to the Privacy Policy.
- Footer copyright: "© 2026 PAZHAMEI PRIVATE LIMITED".
- No GSTIN anywhere (not registered).

## F. Privacy Policy
1. "Information we collect": add
   "If you tell us about allergies or dietary needs, we use them only to prepare your meals and share them
   only with our kitchen team."
2. New section "How long we keep information" with the owner's retention wording word for word
   (checklist PDF, section 10).
3. "Sharing information": name the providers:
   payment processing by Razorpay (we don't store card details); website hosting by WordPress.com (Automattic);
   emails sent through our hosting provider's mail service and our email provider (Titan).

## G. Grievance officer (not decided yet)
- Add Settings fields: grievance officer name, designation, email.
- Add a "Grievance officer" section at the end of the Terms and the Privacy Policy that appears ONLY when all
  three are filled. Never publish a placeholder.

## H. Deploying
- Local first; show me the pages (1440 and 375 px screenshots in design/compare/content/), tests pass,
  0 PHP errors, no [EDIT] / [REPLACE] / DRAFT / "Guindy" left on any page.
- After my OK: staging (code deploy, then the six pages with wp post update, settings values from B).
- Production first needs the pending deploy (03ef3ec plus this work, including removing page-register.php by
  hand). Do it together with these pages and the settings at the production CHECKPOINT with me.
- Production stays Private, Store open stays off. Avoid 19:45–20:15 IST.
- Update PHASES.md (owner text pages, new settings, Porur, still missing: FSSAI, pincodes, grievance officer),
  commit and push.
