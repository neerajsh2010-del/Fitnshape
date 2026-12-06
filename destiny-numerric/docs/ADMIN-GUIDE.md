# Destiny Numerric – installation & administrator guide

## 1. Install
1. Hosting: PHP 7.4+ (8.1+ preferred), MySQL/MariaDB, HTTPS, India-region or CDN-backed host. Fresh WordPress 6.2+.
2. Copy `plugins/destiny-numerric-core` → `wp-content/plugins/` and `themes/destiny-numerric` → `wp-content/themes/`. Activate the theme, then the plugin.
3. Install & activate: **Elementor** (+ Pro, licensed by you), **Rank Math SEO**, an SMTP plugin (e.g. FluentSMTP / WP Mail SMTP), **WP Rocket or LiteSpeed Cache** (caching, minify, WebP/lazy-load), **Wordfence or Solid Security**, **UpdraftPlus** (daily backups to cloud), a CAPTCHA plugin for login/comments (Cloudflare Turnstile / reCAPTCHA).
4. **Destiny Numerric → Site setup → Run**: creates all 29 pages (+ Calculation Methodology), menus, 12 blog categories, 6 services, 10 FAQs. Safe to re-run; it never overwrites.

## 2. Configure (Destiny Numerric → settings)
- Contact: WhatsApp `919212109360`, email, founder photo URL (homepage hides photo until set).
- **Services & Prices**: set the ₹ price on each service. Blank = "price on request" (booking is held, you confirm on WhatsApp); 0 = free (auto-confirmed).
- **Razorpay**: put keys in `wp-config.php` (preferred):
  ```php
  define('DN_RAZORPAY_KEY_ID','rzp_live_xxx'); define('DN_RAZORPAY_KEY_SECRET','xxx'); define('DN_RAZORPAY_WEBHOOK_SECRET','xxx');
  ```
  or paste in settings. In the Razorpay dashboard add webhook `https://www.destinynumerric.com/wp-json/dn/v1/razorpay-webhook` (event `payment.captured`). Test with `rzp_test_` keys first.
- Availability: days, hours, session length, buffer, notice, reminder timing (WP-Cron; on busy sites trigger it from a real cron: `*/15 * * * * curl -s https://www.destinynumerric.com/wp-cron.php`).
- Testimonials: add each one only with client consent (tick the box). The Testimonials section stays hidden until genuine ones exist.
- Calculator wording: **Interpretation overrides (JSON)**.
- SEO: Rank Math fields are pre-filled (title, description, focus keyword). Connect Search Console + GA4 inside Rank Math/Site Kit, or paste a GA4 ID in plugin settings (not both). Submit `/sitemap_index.xml`. Plugin emits Organization/Person/Article/Breadcrumb schema only when no SEO plugin is active; FAQ schema comes from the visible FAQ list.
- Images: upload WebP, always fill alt text. Logo is in `themes/destiny-numerric/assets/logo.png`.

## 3. Elementor
Every seeded page is plain HTML with classes from `dn.css` and shortcodes; open any page in Elementor and edit text/sections visually. Reusable shortcodes: `[dn_calculator module="all|driver|conductor|kua|name|loshu"]`, `[dn_booking]`, `[dn_services]`, `[dn_testimonials]`, `[dn_faq]`, `[dn_tools]`, `[dn_latest_posts]`, `[dn_newsletter]`, `[dn_contact_form kind="contact|enquiry"]`, `[dn_hero]`, `[dn_breadcrumbs]`. Save frequently-used sections as Elementor templates.

## 4. Security & performance checklist
HTTPS + HSTS; strong admin passwords + 2FA; limit login attempts; disable file editing (`define('DISALLOW_FILE_EDIT',true);`); keep core/plugins updated; daily off-site backups; cache + minify + WebP + lazy-load; Cloudflare (free) in front; test PageSpeed on mobile. The theme already sets security headers, hides the REST user list and the generator tag.
Privacy: calculators run in the browser (no DOB/name sent). Booking/leads store only what the forms ask; IPs are hashed for rate-limiting only. Add a cookie-consent banner if you use analytics for EU visitors.

## 5. Pre-launch checklist
- [ ] Review/lawyer-check Privacy, Terms, Disclaimer, Refund pages (drafts include assumptions: 24-hour cancellation, 5–7 working-day refunds, Delhi jurisdiction – change to your real policy).
- [ ] Set service prices; test a ₹ booking end-to-end in Razorpay test mode; confirm email + reminder arrive via SMTP.
- [ ] Add founder photo, credentials, real testimonials with consent.
- [ ] Review interpretation copy.
- [ ] Check every menu link, forms (contact/enquiry/newsletter), mobile layout, PageSpeed.
- [ ] Rank Math wizard, sitemap, robots.txt, Search Console, GA4.

## 6. Tests
`cd destiny-numerric && npm test` — Node tests (calculation engine) + PHP tests (slots, Razorpay signatures, validation).
