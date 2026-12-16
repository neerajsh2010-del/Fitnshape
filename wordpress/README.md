# K Siddhartha – Premium WordPress Theme

Theme folder: `wp-content/themes/ksiddhartha-premium` — or upload the ready-made `ksiddhartha-premium.zip` in this folder (Appearance → Themes → Add New → Upload Theme).

## Install
1. Zip the `ksiddhartha-premium` folder, then WordPress Admin → Appearance → Themes → Add New → Upload Theme → Activate.
2. On activation the theme creates **Home**, **Journal** (blog) and **About** pages, sets them as front page / posts page, and builds the primary menu.
3. Appearance → Customize → **Site Details**: set contact email (receives enquiries), social links, optional newsletter form URL.
4. Add blog posts under Posts → Add New (featured image + category recommended). The Journal page shows a featured post, category chips, search, pagination; single posts have reading progress, share buttons, author box, related posts and comments.

## Import the 50 existing articles
1. Tools → Import → WordPress (install the importer), choose `import/ksiddhartha-posts.xml`, map the author.
2. Then go to **Tools → Attach article images** and click the button. This gives each article its optimised **WebP** featured image (about 36 KB each) from files bundled in the theme, so nothing is downloaded from the old site and no large JPEGs are imported. (You can also tick "Download and import file attachments" while importing, but the one-click tool is lighter and faster.)
Articles are sorted into 5 categories. To rebuild the file: `python3 tools/build_import.py posts.json out.xml`.

## SEO (built in, no plugin needed)
- Per-page titles and descriptions tuned for search (home, About, Books, Media, Mentorship, Projects, Videos, Gallery, Contact, Journal); per-post description box; canonical URLs; Open Graph and Twitter cards; rel prev/next on archives.
- Structured data (JSON-LD): Person, WebSite with search, FAQPage (homepage), Book list (Books page), AboutPage, ContactPage, Blog, Article and BreadcrumbList. Visible breadcrumbs on every inner page.
- Homepage FAQ with 5 real questions for rich-result eligibility. Hindi book titles are marked `lang="hi"`.
- XML sitemap at `/wp-sitemap.xml` (WordPress core, advertised in robots.txt); search, 404 and paginated pages are `noindex`.
- If you later install Yoast, Rank Math, All in One SEO or SEOPress, the theme automatically switches off its own meta tags and schema to avoid duplicates.
- After launch: add the site in Google Search Console and Bing Webmaster Tools, submit the sitemap, and set the Site Address to https.

## Plugins and scripts audit
- **Plugins required: none.** Delete the unused default plugins (Hello Dolly, Akismet if not needed). Recommended: one cache plugin (e.g. LiteSpeed Cache or WP Super Cache) and an SMTP plugin (e.g. WP Mail SMTP) so contact-form email is delivered.
- **Scripts loaded on every page: one** (`main.js`, deferred, 3 KB) plus a one-line inline flag. No jQuery, no third-party scripts, **no external requests** (fonts are self-hosted WOFF2). YouTube is loaded only when a visitor clicks play, using the privacy-enhanced domain.
- **Images:** all WebP (theme images and article images); lazy-loaded with width/height set; uploads you add later are converted to WebP automatically.

## Extra pages
Activation also creates **About**, **Contact**, **Videos** (186 YouTube videos from the old site, loaded only on click via privacy-enhanced embeds) and **Photo Gallery** (23 photos, keyboard-friendly lightbox). Both are linked from the Media page. Video titles could not be fetched from YouTube in my environment, so thumbnails carry generic labels; rename in `data/videos.json` if wanted.

## Content source
Copy, quotes, book covers and social links come from https://www.ksiddhartha.com/. Books (41 titles) are bundled in `data/books.json` with optimised covers.

## Notes
- No plugins required. **Forms work out of the box**: the contact/enquiry form and footer newsletter form validate on the server, block spam (honeypot, time token, rate limit — no nonce, so they work with page caching), and save every submission in wp-admin under **Enquiries** and **Subscribers** (Subscribers → Export CSV), so nothing is lost even if email fails. Each enquiry is also emailed to the Customizer email (Reply-To is the visitor); install an SMTP plugin (e.g. WP Mail SMTP) for reliable delivery.
- Post bodies in `import/ksiddhartha-posts.xml` are cleaned (no Elementor wrappers/inline styles); the whole site validates with 0 W3C errors and 0 axe-core violations in local tests.
- Fonts: Inter + Playfair Display via Google Fonts. Colours are CSS variables at the top of style.css.
- Tested locally on WordPress 6.9 with the 50 articles loaded; re-run Lighthouse on your live host (caching/CDN/hosting speed affect performance scores). Add a caching plugin or host-level cache and HTTPS in production.


## Three themes included
- **K Siddhartha Corporate** (`ksiddhartha-corporate`) – deep navy, steel and brass; utility bar with consultation CTA, advisory services with *Enquire* links, 4-step engagement process, trust bar. Recommended for a corporate/advisory presence.
- **K Siddhartha Premium** (`ksiddhartha-premium`) – dark navy and gold, bold hero with arch portrait.
- **K Siddhartha Editorial** (`ksiddhartha-editorial`) – light magazine look: warm paper, forest green and vermilion, rectangular portrait, flat cards, serif article text.
Both have identical features, pages, SEO and forms; install either zip (`ksiddhartha-premium.zip`, `ksiddhartha-editorial.zip`) and switch under Appearance → Themes.

## Images
- New high-resolution portraits (hero 840×1050, about 1000×1000) from the originals on the old site.
- Every article now has a designed 1200×675 WebP cover (category colour, motif, title; ~40 KB) instead of the old screenshots and low-resolution stock images. Use **Tools → Attach article images** (tick *Replace existing featured images* if the old ones are already attached).
- Crisp inline SVG icons replace emoji; video posters use a branded gradient if YouTube thumbnails are unavailable.

## Security
All themes send nosniff, X-Frame-Options, Referrer-Policy and Permissions-Policy headers, hide the WP version and disable XML-RPC. Add HSTS/CSP at Cloudflare or the host if not already set.
